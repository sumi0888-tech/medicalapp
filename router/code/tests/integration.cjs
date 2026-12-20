const assert=require('node:assert/strict'),Repo=require('../src/mysql-repository'),{Api,Synchronizer}=require('../src/sync');
const root='http://127.0.0.1:8080';
function browser(area='patient'){let cookie='',csrf='';return async function web(op,body,expected=200){const r=await fetch(root+'/api/v1/index.php?area='+area+'&op='+op,{method:body===undefined?'GET':'POST',headers:{Cookie:cookie,'Content-Type':'application/json','X-CSRF-Token':csrf},body:body===undefined?undefined:JSON.stringify(body)});const c=r.headers.get('set-cookie');if(c)cookie=c.split(';')[0];const j=await r.json();assert.equal(r.status,expected,JSON.stringify(j));assert.equal(j.success,expected<400,JSON.stringify(j));if(j.data?.csrf)csrf=j.data.csrf;return j.data;}}
(async()=>{const repo=new Repo({host:'127.0.0.1',user:'root',password:'test-only-password',database:'clinic_mock_db',allowPublicKeyRetrieval:true});try{
 const api=new Api({apiUrl:root+'/data/sync-service/v1/index.php',apiKey:process.env.SYNC_API_KEY}),sync=new Synchronizer(repo,api,()=>{});await sync.masters();
 const masters=await repo.masters();assert.equal(masters.patients[0].clinic_patient_id,masters.patients[0].id);assert.equal(masters.doctors[0].clinic_doctor_id,masters.doctors[0].id);
 // A router master can use a different web reference for an already-linked clinic doctor.
 const originalDoctor=masters.doctors.find(d=>d.id==='deepak');
 await api.request('push',{doctors:[{...originalDoctor,id:'other-doctor-reference',fee_paise:0,active:0,details:{}}]});
 await assert.rejects(api.request('push',{doctors:[{...originalDoctor,clinic_doctor_id:'conflict-id'}]}),/Sync API push failed/);
 const web=browser();await web('state');await web('login',{registration:'ANH45218',mobile:'9999999999'},401);await web('login',{registration:'ANH45218',mobile:'9000000000'});
 const parts=Object.fromEntries(new Intl.DateTimeFormat('en-CA',{timeZone:'Asia/Kolkata',year:'numeric',month:'2-digit',day:'2-digit'}).formatToParts(new Date()).map(p=>[p.type,p.value]));const date=parts.year+'-'+parts.month+'-'+parts.day;
 await api.request('push',{tokens:[{doctor_id:'deepak',clinic_doctor_id:'deepak',visit_date:date,token:7}]});
 assert.ok((await web('state')).tokens.some(t=>t.doctor_id==='deepak'&&Number(t.token)===7));
 await api.request('push',{tokens:[{doctor_id:'deepak',clinic_doctor_id:'deepak',visit_date:date,token:null}]});
 assert.equal((await web('state')).tokens.some(t=>t.doctor_id==='deepak'&&t.visit_date===date),false);
 const a=await web('book',{doctor:'deepak',date},201);assert.equal((await web('state')).appointments.find(x=>x.id===a.id).amount,500,'website fee preserved after clinic master refresh');await web('book',{doctor:'deepak',date},409);await web('test-payment',{id:a.id});
 const queued=(await api.request('pull')).find(e=>e.kind==='appointment'&&e.payload.id===a.id);
 assert.equal(queued.payload.clinic_patient_id,'p1');assert.equal(queued.payload.clinic_doctor_id,'deepak');
 await sync.appointments();
 const confirmed=(await web('state')).appointments.find(x=>x.id===a.id);assert.equal(confirmed.status,'Confirmed');assert.ok(confirmed.token);await sync.appointments();assert.equal((await web('state')).appointments.find(x=>x.id===a.id).token,confirmed.token);
 const second=browser();await second('state');await second('login',{registration:'ANH45219',mobile:'9000000000'});assert.equal((await second('state')).appointments.some(x=>x.id===a.id),false);
 const b=await second('book',{doctor:'deepak',date},201);await second('test-payment',{id:b.id});await sync.appointments();
 const secondConfirmed=(await second('state')).appointments.find(x=>x.id===b.id);assert.equal(secondConfirmed.status,'Confirmed');assert.equal(secondConfirmed.token,confirmed.token+1,'same doctor/date must allocate a distinct sequential token');
 await sync.appointments();assert.equal((await second('state')).appointments.find(x=>x.id===b.id).token,secondConfirmed.token,'retry must retain the allocated token');
 const registration=browser();await registration('state');await registration('otp-request',{mobile:'9000000011'});const p={mobile:'9000000011',name:'New Demo Patient'};await registration('signup',{patient:p,otp:'111111'},400);const person=await registration('signup',{patient:p,otp:'123456'});assert.equal((await registration('state')).patients[0].registration,null);await sync.appointments();assert.equal((await registration('state')).patients[0].registration,'MOCK-'+person.id);
 await web('cancel',{id:a.id});await sync.appointments();const [[local]]=await repo.pool.execute('SELECT status FROM appointments WHERE booking_id=?',[a.id]);assert.equal(local.status,'CANCELLATION_REQUESTED');await repo.pool.execute("UPDATE appointments SET status='CANCELLED' WHERE booking_id=?",[a.id]);await sync.tokens();assert.equal((await web('state')).appointments.find(x=>x.id===a.id).status,'Cancelled');
 const localOnly=await repo.appointment({id:'separate-id-demo',patient_id:'other-web-p',doctor_id:'other-web-d',clinic_patient_id:'p1',clinic_doctor_id:'deepak',date,amount_paise:0,payment_id:null});
 assert.ok(localOnly.token);
 const [[mapped]]=await repo.pool.execute('SELECT patient_id,doctor_id FROM appointments WHERE booking_id=?',['separate-id-demo']);assert.deepEqual(mapped,{patient_id:'p1',doctor_id:'deepak'});
 console.log('Mock booking/payment/token, duplicate protection, patient isolation, OTP/registration, cancellation passed');
 }finally{await repo.close()}})().catch(e=>{console.error(e);process.exitCode=1});


