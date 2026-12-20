const {test}=require('node:test'),assert=require('node:assert/strict');
const SqlServerRepository=require('../src/mssql-repository'),{validate}=require('../src/config');
const {Synchronizer}=require('../src/sync');
const procedures={patients:'dbo.Patients',doctors:'dbo.Doctors',register:'dbo.Register',appointment:'dbo.Appointment',cancel:'dbo.Cancel',tokens:'dbo.Tokens',appointmentStatuses:'dbo.Statuses'};
const sqlConfig={host:'clinic',port:1433,database:'test',user:'router',password:'test-only',schemaApproved:true,procedures};
function fakeDriver(allowed=1, token=2){
    const calls=[],bookings=new Map();let next=1;
    class Pool{
        constructor(opts){calls.push(['connect-options',opts.options]);}
        async connect(){}
        async close(){}
        request(){
            const params={};
            return {input(k,v){params[k]=v;return this;},async query(sql){calls.push(['query',sql,{...params}]);return {recordset:[{allowed,connected:1}]};},async execute(name){
                calls.push([name,{...params}]);
                const data={
                    [procedures.patients]:[{id:'p1',clinic_patient_id:101,registration:'R1',mobile:'9000000000',name:'Demo',details:'{}'}],
                    [procedures.doctors]:[{id:'d1',clinic_doctor_id:42,name:'Demo Doctor',fee_paise:50000,active:true,details:'{"off":[]}'}],
                    [procedures.register]:[{id:params.web_patient_id,registration:'R2'}],
                    [procedures.cancel]:[{accepted:1}],
                    [procedures.tokens]:[{doctor_id:'d1',visit_date:new Date('2026-12-20T00:00:00Z'),token}],
                    [procedures.appointmentStatuses]:[{id:'b1',status:'COMPLETED'}]
                };
                if(name===procedures.appointment){
                    const id=params.web_booking_id;
                    if(!bookings.has(id))bookings.set(id,{id,clinic_id:next,token:next++});
                    return {recordset:[bookings.get(id)]};
                }
                return {recordset:data[name]};
            }};
        }
    }
    return {driver:{ConnectionPool:Pool},calls};
}
test('SQL mapping verifies all procedure permissions and defaults to encrypted transport',async()=>{
    const {driver,calls}=fakeDriver();const repo=new SqlServerRepository(sqlConfig,driver);
    try{await repo.test();assert.equal(calls.filter(c=>c[0]==='query').length,8);
    assert.deepEqual(calls[0][1],{encrypt:true,trustServerCertificate:false});
    const masters=await repo.masters();assert.equal(masters.patients[0].registration,'R1');assert.equal(masters.doctors[0].active,1);assert.equal(masters.patients[0].clinic_patient_id,'101');assert.equal(masters.doctors[0].clinic_doctor_id,'42');
    await repo.register({id:'p2',name:'Demo2',mobile:'9000000001'});await repo.cancel({id:'b1'});
    assert.deepEqual(await repo.tokens(),[{doctor_id:'d1',visit_date:'2026-12-20',token:2}]);
    assert.deepEqual(await repo.appointmentStatuses(),[{id:'b1',status:'COMPLETED'}]);
    }finally{await repo.close();}
});
test('SQL adapter returns approved write results, retry preserves token and hosted ACK follows token update',async()=>{
    const {driver,calls}=fakeDriver();const repo=new SqlServerRepository(sqlConfig,driver);
    const p={id:'b1',patient_id:'p1',doctor_id:'d1',clinic_patient_id:'101',clinic_doctor_id:'42',date:'2026-12-20',amount_paise:50000,payment_id:'pay_test'};
    try{await repo.test();
    const first=await repo.appointment(p),second=await repo.appointment({...p,id:'b2'});assert.equal(first.token,1);assert.equal(second.token,2);assert.deepEqual(await repo.appointment(p),first);
    assert.equal(calls.find(c=>c[0]===procedures.appointment)[1].web_booking_id,'b1');assert.equal('clinic_doctor_id' in calls.find(c=>c[0]===procedures.appointment)[1],false);
    let fail=true,ops=[];const api={request:async(op,v)=>{ops.push(op);if(op==='pull')return [{event_id:'e1',kind:'appointment',payload:p}];if(op==='update-token'){assert.deepEqual(v,{...first,clinic_appointment_id:first.clinic_id,clinic_provider:"mssql",clinic_patient_id:"101",clinic_doctor_id:"42"});if(fail)throw Error('offline')}}};
    const sync=new Synchronizer(repo,api,()=>{});await sync.appointments();assert.deepEqual(ops,['pull','update-token']);fail=false;ops=[];await sync.appointments();assert.deepEqual(ops,['pull','update-token','ack']);
    }finally{await repo.close();}
});
test('SQL adapter rejects denied permissions',async()=>{
    const {driver}=fakeDriver(0);const repo=new SqlServerRepository(sqlConfig,driver);
    try{await assert.rejects(repo.test(),/SQL_PROCEDURE_PERMISSION_MISSING/);}finally{await repo.close();}
});
test('MySQL public key retrieval option is explicit and limited to development loopback',()=>{
    const c={provider:'mysql',development:true,apiUrl:'https://test.example.com/sync',apiKey:'x'.repeat(32),database:{host:'127.0.0.1',database:'mock',user:'router',allowPublicKeyRetrieval:true}};
    assert.equal(validate(c),c);assert.throws(()=>validate({...c,development:false}),/MYSQL_PUBLIC_KEY_RETRIEVAL_LOCAL_ONLY/);
    assert.throws(()=>validate({...c,database:{...c.database,host:'remote.example.com'}}),/MYSQL_PUBLIC_KEY_RETRIEVAL_LOCAL_ONLY/);
});

test('SQL file mode loads local approved batches, binds parameters and skips unconfigured read-only features',async()=>{
    const fs=require('node:fs'),os=require('node:os'),path=require('node:path');
    const root=fs.mkdtempSync(path.join(os.tmpdir(),'router-query-test-'));
    const dir=path.join(root,'sql-queries');fs.mkdirSync(dir);
    const sqls={patients:'SELECT patient',doctors:'SELECT doctor',register:'SELECT @web_patient_id',appointment:'SELECT @web_booking_id'};
    for(const [name,sql] of Object.entries(sqls))fs.writeFileSync(path.join(dir,name+'.sql'),sql);
    const calls=[];
    class Pool{
        async connect(){}
        async close(){}
        request(){
            const params={};
            return {input(k,v){params[k]=v;return this;},async query(sql){
                calls.push({sql,params:{...params}});
                if(sql===sqls.register)return {recordset:[{id:params.web_patient_id,registration:'101'}]};
                if(sql===sqls.appointment) return {recordset:[{id:params.web_booking_id,clinic_id:'c1',token:4}]};
                return {recordset:[{connected:1}]};
            }};
        }
    }
    const repo=new SqlServerRepository({...sqlConfig,queryMode:'files'},{ConnectionPool:Pool},root);
    try{
        await repo.test();
        const id="b1' OR 1=1 --";
        assert.deepEqual(await repo.appointment({id,patient_id:'p1',doctor_id:'d1',clinic_patient_id:'101',clinic_doctor_id:'42',date:'2026-12-20',amount_paise:40000}),{id,clinic_id:'c1',token:4});
        assert.equal(calls[1].sql,sqls.appointment);
        assert.equal(calls[1].params.web_booking_id,id);
        assert.equal(calls[1].params.patient_id,'p1');
        assert.equal(calls[1].params.doctor_id,'d1');
        assert.equal(calls[1].params.clinic_patient_id,'101');
        assert.equal(calls[1].params.clinic_doctor_id,'42');
        await repo.appointment({id:'b2',patient_id:'p1',doctor_id:'d1',date:'2026-12-20',amount_paise:0});
        assert.equal(calls[2].params.clinic_patient_id,null);
        await repo.register({id:'profile',name:'Demo Person',mobile:'9000000000',details:{dob:'2000-01-01',gender:'Male',address:'Test address'}});
        assert.equal(calls[3].params.patient_dob,'2000-01-01');assert.equal(calls[3].params.patient_gender,'Male');
        assert.equal(calls[3].params.patient_address,'Test address');assert.equal(calls[3].params.patient_title,null);
        await assert.rejects(repo.register({id:'profile',name:'Demo',mobile:'9000000000',details:{dob:'2026-02-30'}}),/INVALID_SQL_DATE/);
        await repo.appointment({id:'paid',patient_id:'p1',doctor_id:'d1',clinic_patient_id:'101',clinic_doctor_id:'42',date:'2026-12-20',amount_paise:40000,payment_id:'example-payment',payment_method:'upi',payment_recorded_date:'2026-12-19'});
        assert.equal(calls[4].params.payment_method,'upi');assert.equal(calls[4].params.payment_recorded_date,'2026-12-19');
        await assert.rejects(repo.tokens(),/SQL_RUNNING_TOKEN_NOT_CONFIGURED/);
        assert.deepEqual(await repo.appointmentStatuses(),[]);
        await assert.rejects(repo.cancel({id}),/SQL_QUERY_NOT_CONFIGURED/);
        fs.unlinkSync(path.join(dir,'register.sql'));
        await assert.rejects(repo.test(),/SQL_QUERY_FILE_MISSING/);
    }finally{await repo.close();fs.rmSync(root,{recursive:true,force:true});}
});


test('SQL connectivity can be checked without schema approval; sync still fails closed',async()=>{
    const {driver,calls}=fakeDriver();const repo=new SqlServerRepository({...sqlConfig,schemaApproved:false},driver);
    try{await repo.testConnection();assert.equal(calls.length,2);assert.match(calls[1][1],/SELECT 1/);
        await assert.rejects(repo.test(),/SQL_MAPPING_NOT_APPROVED/);
    }finally{await repo.close();}
});


test('opted-in procedures receive clinic IDs separately from web IDs',async()=>{
    const {driver,calls}=fakeDriver();const repo=new SqlServerRepository({...sqlConfig,clinicIdentifiers:true},driver);
    try{await repo.test();await repo.appointment({id:'b1',patient_id:'web-p',doctor_id:'web-d',clinic_patient_id:101,clinic_doctor_id:42,date:'2026-12-20',amount_paise:0});
        const params=calls.find(c=>c[0]===procedures.appointment)[1];
        assert.equal(params.patient_id,'web-p');assert.equal(params.clinic_patient_id,'101');
        assert.equal(params.doctor_id,'web-d');assert.equal(params.clinic_doctor_id,'42');
    }finally{await repo.close();}
});

test('SQL next-token feed explicitly clears idle queues and rejects missing values',async()=>{
    const {driver}=fakeDriver(1,null);const repo=new SqlServerRepository(sqlConfig,driver);
    try{await repo.test();assert.deepEqual(await repo.tokens(),[{doctor_id:'d1',visit_date:'2026-12-20',token:null}]);}finally{await repo.close();}
    const {driver:badDriver}=fakeDriver(1,0);const bad=new SqlServerRepository(sqlConfig,badDriver);
    try{await bad.test();await assert.rejects(bad.tokens(),/INVALID_SQL_NUMBER/);}finally{await bad.close();}
});
test('paged mapping validation samples five patients and targeted registration lookup uses two',async()=>{
 const repo=new SqlServerRepository({});
 repo.queries={patients:'-- ROUTER_PAGED_PATIENTS_V1'};
 const calls=[];
 repo.execute=async(name,params)=>{
   calls.push([name,params]);
   if(name==='doctors')return [{id:'d',clinic_doctor_id:'1',name:'Doctor',fee_paise:100,active:1,details:'{}'}];
   return [{id:params.web_patient_id||'p',registration:'101',clinic_patient_id:'101',mobile:'9000000000',name:'Test',details:'{}'}];
 };
 await repo.validateMasters();
 assert.equal(calls[1][1].page_size,5);
 assert.equal((await repo.registeredPatient('web-id'))[0].id,'web-id');
 assert.equal(calls[2][1].page_size,2);
 assert.equal(calls[2][1].web_patient_id,'web-id');
 await assert.rejects(repo.patientPage(101,5),/SQL_PATIENT_PAGE_ORDER_INVALID/);
});
