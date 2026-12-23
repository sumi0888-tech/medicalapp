'use strict';
const fs = require('node:fs');
const path = require('node:path');
const crypto = require('node:crypto');
const PROCEDURES = ['patients','doctors','register','appointment','cancel','tokens','appointmentStatuses'];
const REQUIRED_QUERY_FILES = ['patients','doctors','register','appointment'];

function invalid(code) { const error = new Error(code); error.code = code; return error; }
function asDate(value) {
    if (value instanceof Date) value = value.toISOString().slice(0,10);
    if (typeof value !== 'string' || !/^\d{4}-\d{2}-\d{2}$/.test(value)) throw invalid('INVALID_SQL_DATE');
    return value;
}
function integer(v, min=0) {
    if ((typeof v !== 'number' && typeof v !== 'string') || v==='' || !Number.isSafeInteger(Number(v)) || Number(v)<min) throw invalid('INVALID_SQL_NUMBER');
    return Number(v);
}
function identifier(v) {
    if ((typeof v !== 'string' && typeof v !== 'number') || String(v).length===0) throw invalid('MISSING_SQL_IDENTIFIER');
    return String(v);
}
function clinicIdentifier(v) {
    if(v==null)return null;
    const id=identifier(v);
    if(!/^[^\x00-\x20\x7f]{1,64}$/u.test(id))throw invalid('INVALID_CLINIC_IDENTIFIER');
    return id;
}
function optionalText(v, max) {
    if(v==null||v==='')return null;
    if(typeof v!=='string'||v.length>max||/[\x00-\x1f]/.test(v))throw invalid('INVALID_SQL_PROFILE_FIELD');
    return v;
}
function optionalDate(v) {
    if(v==null||v==='')return null;
    const date=asDate(v);
    const parsed=new Date(date+'T00:00:00Z');
    if(!Number.isFinite(+parsed)||parsed.toISOString().slice(0,10)!==date)throw invalid('INVALID_SQL_DATE');
    return date;
}
function details(v) {
    if (v==null) return {};
    const parsed=typeof v==='string'?JSON.parse(v):v;
    if (!parsed || typeof parsed!=='object' || Array.isArray(parsed)) throw invalid('INVALID_SQL_DETAILS');
    return parsed;
}

// DBA-approved stored procedures or local SQL batches. No SQL is accepted from API payloads.
class SqlServerRepository {
    constructor(config, driver, dataDir = require('./config').dir) {
        this.clinicProvider='mssql';
        this.config=config;
        this.driver=driver;
        this.pool=null;
        this.queryDirectory=path.join(dataDir,'sql-queries');
        this.queries=null;
        this.mappingReady=false;
    }
    loadQueries() {
        const queries=Object.create(null);
        for (const name of [...PROCEDURES,'paymentHistory','clinicAppointmentHistory','qrPending','qrMark','qrProgress','qrKeyPending','qrKeyAck']) {
            let sql;
            try {
                sql=fs.readFileSync(path.join(this.queryDirectory,name+'.sql'),'utf8').replace(/^\uFEFF/,'');
            } catch(e) {
                if(e.code==='ENOENT' && !REQUIRED_QUERY_FILES.includes(name)) continue;
                throw invalid('SQL_QUERY_FILE_MISSING');
            }
            if (/ROUTER_DRAFT/i.test(sql)) throw invalid('SQL_QUERY_DRAFT_NOT_APPROVED');
            if (!sql.trim() || /^\s*GO(?:\s+\d+)?\s*(?:--.*)?$/im.test(sql)) throw invalid('INVALID_SQL_QUERY_FILE');
            queries[name]=sql;
        }
        return queries;
    }
    queryFingerprint() {
        if(!this.queries) return null;
        return crypto.createHash('sha256').update(JSON.stringify(this.queries)).digest('hex');
    }
    async testConnection() {
        const c=this.config;
        if(!this.pool) {
            const sql=this.driver || require('mssql');
            this.pool=new sql.ConnectionPool({
                server:c.host, port:Number(c.port||1433), database:c.database, user:c.user,password:c.password,
                connectionTimeout:15000,requestTimeout:20000,
                options:{ encrypt:true,trustServerCertificate:false,...c.options }
            });
            await this.pool.connect();
        }
        const result=await this.pool.request().query('SELECT 1 AS connected');
        if(Number(result.recordset?.[0]?.connected)!==1) throw invalid('SQL_CONNECTION_TEST_FAILED');
    }
    async test() {
        this.mappingReady=false;
        const c=this.config;
        if (c.schemaApproved!==true) throw invalid('SQL_MAPPING_NOT_APPROVED');
        const mode=c.queryMode??'procedures';
        if (mode==='files') {
            this.queries=this.loadQueries();
        } else if (mode==='procedures') {
            this.queries=null;
            if (!PROCEDURES.every(k=>typeof c.procedures?.[k]==='string' && /^[A-Za-z_][\w]*\.[A-Za-z_][\w]*$/.test(c.procedures[k]))) {
                throw invalid('SQL_MAPPING_NOT_APPROVED');
            }
        } else {
            throw invalid('INVALID_SQL_QUERY_MODE');
        }
        if (this.queries && c.queryFingerprint && c.queryFingerprint!==this.queryFingerprint())
            throw invalid('SQL_QUERY_CHANGED_REVALIDATE');
        await this.testConnection();
        if (this.queries) {this.mappingReady=true;return;}
        for (const name of PROCEDURES) {
            const result=await this.pool.request().input('procedure',c.procedures[name]).query("SELECT HAS_PERMS_BY_NAME(@procedure, 'OBJECT', 'EXECUTE') AS allowed");
            if(Number(result.recordset?.[0]?.allowed)!==1) throw invalid('SQL_PROCEDURE_PERMISSION_MISSING');
        }
        this.mappingReady=true;
    }
    async execute(name, params={}) {
        if(!this.mappingReady || !this.pool || !([...PROCEDURES,'paymentHistory','clinicAppointmentHistory','qrPending','qrMark','qrProgress','qrKeyPending','qrKeyAck'].includes(name))) throw invalid('SQL_MAPPING_NOT_APPROVED');
        const statement=this.queries ? this.queries[name] : this.config.procedures?.[name];
        if(!statement) {
            if(this.queries && name==='appointmentStatuses') return [];
            if(this.queries && name==='tokens') throw invalid('SQL_RUNNING_TOKEN_NOT_CONFIGURED');
            throw invalid('SQL_QUERY_NOT_CONFIGURED');
        }
        const request=this.pool.request();
        for(const [key,value] of Object.entries(params)) request.input(key,value);
        const result=this.queries ? await request.query(statement) : await request.execute(statement);
        if(!Array.isArray(result.recordset)) throw invalid('SQL_RESULTSET_MISSING');
        return result.recordset;
    }
    async register(p) {
        const params={web_patient_id:p.id,patient_name:p.name,mobile:p.mobile,details_json:JSON.stringify(p.details||{})};
        // The Windows legacy database cannot parse JSON. Bind scalar profile inputs.
        if(this.queries){
            const d=p.details||{};
            Object.assign(params,{patient_title:optionalText(d.title,50),patient_gender:optionalText(d.gender,50),
                patient_dob:optionalDate(d.dob),patient_address:optionalText(d.address,200),
                patient_city:optionalText(d.city,50),patient_state:optionalText(d.state,50),patient_father:optionalText(d.father,50)});
        }
        const rows=await this.execute('register',params);
        if(identifier(rows[0]?.id)!==String(p.id) || !rows[0]?.registration) throw invalid('REGISTRATION_NOT_CONFIRMED');
        return p.id;
    }
    async appointment(p) {
        const params={web_booking_id:p.id,patient_id:p.patient_id,doctor_id:p.doctor_id,visit_date:asDate(p.date),amount_paise:integer(p.amount_paise),payment_id:p.payment_id??null};
        // File mappings and opted-in procedures receive separate clinic IDs; keep old procedure signatures working.
        if(this.queries||this.config.clinicIdentifiers===true){
            params.clinic_patient_id=clinicIdentifier(p.clinic_patient_id);
            params.clinic_doctor_id=clinicIdentifier(p.clinic_doctor_id);
        }
        if(this.queries){
            params.payment_method=optionalText(p.payment_method,32);
            params.payment_recorded_date=optionalDate(p.payment_recorded_date);
        }
        const rows=await this.execute('appointment',params);
        const row=rows[0];
        if(identifier(row?.id)!==String(p.id)) throw invalid('BOOKING_REFERENCE_MISMATCH');
        return {id:p.id,clinic_id:identifier(row.clinic_id),token:integer(row.token,1)};
    }
    async cancel(p) {
        const rows=await this.execute('cancel',{web_booking_id:p.id});
        if(Number(rows[0]?.accepted)!==1) throw invalid('CANCELLATION_NOT_ACCEPTED');
    }
    pagedPatients() { return !!this.queries && /ROUTER_PAGED_PATIENTS_V1/.test(this.queries.patients); }
    patientRow(p) {
        return {id:identifier(p.id),registration:identifier(p.registration),clinic_patient_id:clinicIdentifier(p.clinic_patient_id??p.registration),mobile:identifier(p.mobile),name:identifier(p.name),details:details(p.details)};
    }
    async patientPage(after=0,limit=250,webPatientId=null) {
        if(!this.pagedPatients())throw invalid('SQL_PATIENT_PAGING_NOT_CONFIGURED');
        after=integer(after);limit=integer(limit,1);
        if(limit>500)throw invalid('INVALID_SQL_PAGE_SIZE');
        const rows=await this.execute('patients',{after_registration:after,page_size:limit,web_patient_id:webPatientId});
        if(rows.length>limit)throw invalid('SQL_PATIENT_PAGE_TOO_LARGE');
        const patients=rows.map(p=>this.patientRow(p));
        let cursor=after;
        for(const p of patients){
            const next=integer(p.registration,1);
            if(next<=cursor)throw invalid('SQL_PATIENT_PAGE_ORDER_INVALID');
            cursor=next;
        }
        return {patients,cursor,more:patients.length===limit};
    }
    async registeredPatient(id) {
        if(!this.pagedPatients())return (await this.masters()).patients.filter(p=>p.id===String(id));
        return (await this.patientPage(0,2,String(id))).patients.filter(p=>p.id===String(id));
    }
    async doctorMasters() {
        return (await this.execute('doctors')).map(d=>{
            const sourceId=clinicIdentifier(d.clinic_doctor_id);
            if((this.queries||this.config.clinicIdentifiers===true)&&sourceId===null)throw invalid('SQL_CLINIC_DOCTOR_ID_MISSING');
            return {id:identifier(d.id),clinic_doctor_id:sourceId,name:identifier(d.name),fee_paise:integer(d.fee_paise),active:integer(Number(d.active),0)===1?1:0,details:details(d.details)};
        });
    }
    async validateMasters() {
        if(this.hasQR())await this.qrProgress();
        if(this.hasPaymentHistory())await this.paymentPage({year:'0000',bill:0},5);
        if(!this.pagedPatients())return this.masters();
        await this.doctorMasters();
        await this.patientPage(0,5);
    }
    async masters() {
        // Older approved files/procedures remain supported. Paged files are
        // streamed by the synchronizer, not read into one huge result.
        if(this.pagedPatients())throw invalid('SQL_PATIENT_PAGING_REQUIRED');
        return {patients:(await this.execute('patients')).map(p=>this.patientRow(p)),doctors:await this.doctorMasters()};
    }
    async tokens() {
        return (await this.execute('tokens')).map(t=>({doctor_id:identifier(t.doctor_id),...(t.clinic_doctor_id==null?{}:{clinic_doctor_id:clinicIdentifier(t.clinic_doctor_id)}),visit_date:asDate(t.visit_date),token:t.token===null?null:integer(t.token,1)}));
    }
    async appointmentStatuses() {
        return (await this.execute('appointmentStatuses')).map(a=>{
            if(!['COMPLETED','CANCELLED'].includes(a.status)) throw invalid('INVALID_SQL_APPOINTMENT_STATUS');
            return {id:identifier(a.id),status:a.status,...(a.clinic_appointment_id==null?{}:{clinic_appointment_id:clinicIdentifier(a.clinic_appointment_id),clinic_provider:this.clinicProvider})};
        });
    }
    hasPaymentHistory(){return !!this.queries?.paymentHistory;}
    async paymentPage(cursor={year:'0000',bill:0},limit=250){
        if(!this.hasPaymentHistory())return {records:[],cursor,more:false};
        if(!/^\d{4}$/.test(cursor.year)||integer(limit,1)>250)throw invalid('INVALID_SQL_PAYMENT_PAGE');
        const rows=await this.execute('paymentHistory',{after_year:cursor.year,after_bill_no:integer(cursor.bill),page_size:limit});
        if(rows.length>limit)throw invalid('SQL_PAYMENT_PAGE_TOO_LARGE');
        const records=rows.map(r=>{
            const year=identifier(r.financial_year),bill=integer(r.clinic_bill_no,1);
            if(!/^\d{4}$/.test(year)||year<cursor.year||(year===cursor.year&&bill<=cursor.bill))throw invalid('SQL_PAYMENT_PAGE_ORDER_INVALID');
            cursor={year,bill};
            const amount=r.amount_paid_paise==null?null:Number(r.amount_paid_paise);
            if(amount!==null&&!Number.isSafeInteger(amount))throw invalid('INVALID_SQL_PAYMENT_AMOUNT');
            return {clinic_provider:'mssql',financial_year:year,clinic_bill_no:bill,clinic_patient_id:clinicIdentifier(r.clinic_patient_id),
                amount_paid_paise:amount,payment_mode:optionalText(r.payment_mode,50),bill_status:optionalText(r.bill_status,50),
                billed_at:optionalText(r.billed_at,19),web_booking_id:clinicIdentifier(r.web_booking_id),payment_id:optionalText(r.payment_id,100)};
        });
        return {records,cursor,more:records.length===limit};
    }
    hasClinicHistory(){return !!this.queries?.clinicAppointmentHistory;}
    hasQR(){return this.hasClinicHistory()&&['qrPending','qrMark','qrProgress','qrKeyPending','qrKeyAck'].every(k=>!!this.queries?.[k]);}
    async clinicHistory(patients){
        if(!this.hasClinicHistory()||!patients.length)return [];
        const ids=patients.map(p=>String(p.clinic_patient_id));
        if(ids.length>250||ids.some(id=>!/^\d{1,10}$/.test(id)))throw invalid('INVALID_SQL_HISTORY_PATIENT');
        const rows=await this.execute('clinicAppointmentHistory',{registrations:','+ids.join(',')+','});
        return rows.map(r=>({clinic_provider:'mssql',clinic_appointment_id:identifier(r.clinic_appointment_id),clinic_patient_id:clinicIdentifier(r.clinic_patient_id),clinic_doctor_id:clinicIdentifier(r.clinic_doctor_id),visit_date:asDate(r.visit_date),token:integer(r.token,1),web_booking_id:clinicIdentifier(r.web_booking_id)}));
    }
    async qrPending(after=0){
        const rows=await this.execute('qrPending',{after_registration:integer(after)});
        if(rows.length>100)throw invalid('INVALID_QR_BATCH');
        return rows.map(r=>this.patientRow(r));
    }
    async qrMark(p,file,hash){
        if(typeof file!=='string'||file.length>500)throw invalid('INVALID_QR_PATH');
        if(!/^[a-f0-9]{64}$/.test(hash))throw invalid('INVALID_QR_KEY');
        const rows=await this.execute('qrMark',{registration:integer(p.registration,1),mobile:p.mobile,qr_path:file,qr_key:hash});
        if(Number(rows[0]?.accepted)!==1)throw invalid('QR_MARK_NOT_CONFIRMED');
    }
    async qrProgress(){
        const rows=await this.execute('qrProgress');
        return {total:integer(rows[0]?.total),completed:integer(rows[0]?.completed),keyTotal:integer(rows[0]?.key_total??0),keySynced:integer(rows[0]?.key_synced??0)};
    }
    async qrKeyPending(after=0){
        const rows=await this.execute('qrKeyPending',{after_registration:integer(after)});
        if(rows.length>100)throw invalid('INVALID_QR_KEY_BATCH');
        return rows.map(r=>{if(!/^[a-f0-9]{64}$/.test(r.qr_key))throw invalid('INVALID_QR_KEY');return {...this.patientRow(r),qr_key:r.qr_key};});
    }
    async qrKeyAck(p,hash){
        const rows=await this.execute('qrKeyAck',{registration:integer(p.registration,1),qr_key:hash});
        if(Number(rows[0]?.accepted)!==1)throw invalid('QR_KEY_ACK_NOT_CONFIRMED');
    }
    async close() { this.mappingReady=false; if(this.pool) { const pool=this.pool;this.pool=null;await pool.close(); } }
}
module.exports=SqlServerRepository;





