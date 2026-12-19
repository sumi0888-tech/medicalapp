'use strict';
const PROCEDURES = ['patients','doctors','register','appointment','cancel','tokens','appointmentStatuses'];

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
function details(v) {
    if (v==null) return {};
    const parsed=typeof v==='string'?JSON.parse(v):v;
    if (!parsed || typeof parsed!=='object' || Array.isArray(parsed)) throw invalid('INVALID_SQL_DETAILS');
    return parsed;
}

// This adapter calls only explicitly approved clinic procedures. The clinic DBA owns their SQL.
class SqlServerRepository {
    constructor(config, driver) {
        this.config=config;
        this.driver=driver;
        this.pool=null;
    }
    async test() {
        const c=this.config;
        if (c.schemaApproved!==true || !PROCEDURES.every(k=>typeof c.procedures?.[k]==='string' && /^[A-Za-z_][\w]*\.[A-Za-z_][\w]*$/.test(c.procedures[k]))) {
            throw invalid('SQL_MAPPING_NOT_APPROVED');
        }
        if(!this.pool) {
            const sql=this.driver || require('mssql');
            this.pool=new sql.ConnectionPool({
                server:c.host, port:Number(c.port||1433), database:c.database, user:c.user,password:c.password,
                connectionTimeout:15000,requestTimeout:20000,
                options:{ encrypt:true,trustServerCertificate:false,...c.options }
            });
            await this.pool.connect();
        }
        for (const name of PROCEDURES) {
            const result=await this.pool.request().input('procedure',c.procedures[name]).query("SELECT HAS_PERMS_BY_NAME(@procedure, 'OBJECT', 'EXECUTE') AS allowed");
            if(Number(result.recordset?.[0]?.allowed)!==1) throw invalid('SQL_PROCEDURE_PERMISSION_MISSING');
        }
    }
    async execute(name, params={}) {
        if(!this.pool || !this.config.procedures?.[name]) throw invalid('SQL_MAPPING_NOT_APPROVED');
        const request=this.pool.request();
        for(const [key,value] of Object.entries(params)) request.input(key,value);
        const result=await request.execute(this.config.procedures[name]);
        if(!Array.isArray(result.recordset)) throw invalid('SQL_RESULTSET_MISSING');
        return result.recordset;
    }
    async register(p) {
        const rows=await this.execute('register',{web_patient_id:p.id,patient_name:p.name,mobile:p.mobile,details_json:JSON.stringify(p.details||{})});
        if(identifier(rows[0]?.id)!==String(p.id) || !rows[0]?.registration) throw invalid('REGISTRATION_NOT_CONFIRMED');
        return p.id;
    }
    async appointment(p) {
        const rows=await this.execute('appointment',{web_booking_id:p.id,patient_id:p.patient_id,doctor_id:p.doctor_id,visit_date:asDate(p.date),amount_paise:integer(p.amount_paise),payment_id:p.payment_id??null});
        const row=rows[0];
        if(identifier(row?.id)!==String(p.id)) throw invalid('BOOKING_REFERENCE_MISMATCH');
        return {id:p.id,clinic_id:identifier(row.clinic_id),token:integer(row.token,1)};
    }
    async cancel(p) {
        const rows=await this.execute('cancel',{web_booking_id:p.id});
        if(Number(rows[0]?.accepted)!==1) throw invalid('CANCELLATION_NOT_ACCEPTED');
    }
    async masters() {
        const patients=(await this.execute('patients')).map(p=>({id:identifier(p.id),registration:identifier(p.registration),mobile:identifier(p.mobile),name:identifier(p.name),details:details(p.details)}));
        const doctors=(await this.execute('doctors')).map(d=>({id:identifier(d.id),name:identifier(d.name),fee_paise:integer(d.fee_paise),active:integer(Number(d.active),0)===1?1:0,details:details(d.details)}));
        return {patients,doctors};
    }
    async tokens() {
        return (await this.execute('tokens')).map(t=>({doctor_id:identifier(t.doctor_id),visit_date:asDate(t.visit_date),token:integer(t.token,1)}));
    }
    async appointmentStatuses() {
        return (await this.execute('appointmentStatuses')).map(a=>{
            if(!['COMPLETED','CANCELLED'].includes(a.status)) throw invalid('INVALID_SQL_APPOINTMENT_STATUS');
            return {id:identifier(a.id),status:a.status};
        });
    }
    async close() { if(this.pool) { const pool=this.pool;this.pool=null;await pool.close(); } }
}
module.exports=SqlServerRepository;
