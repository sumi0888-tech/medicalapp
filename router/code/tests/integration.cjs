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
 const confirmed=(await web('state')).appointments.find(x=>x.id===a.id);assert.equal(confirmed.status,'Confirmed');assert.ok(confirmed.token);
 const [[identity]]=await repo.pool.execute('SELECT a.internal_id,a.patient_internal_id,a.doctor_internal_id,a.clinic_patient_id,a.clinic_doctor_id,a.clinic_appointment_id,a.clinic_provider,a.clinic_id,p.internal_id AS linked_patient,d.internal_id AS linked_doctor FROM medical_web.appointments a JOIN medical_web.patients p ON p.id=a.patient_id JOIN medical_web.doctors d ON d.id=a.doctor_id WHERE a.id=?',[a.id]);
 assert.ok(Number(identity.internal_id)>0);assert.equal(identity.patient_internal_id,identity.linked_patient);assert.equal(identity.doctor_internal_id,identity.linked_doctor);assert.equal(identity.clinic_patient_id,'p1');assert.equal(identity.clinic_doctor_id,'deepak');assert.equal(identity.clinic_appointment_id,identity.clinic_id);assert.equal(identity.clinic_provider,'mysql');
 await assert.rejects(api.request('update-token',{id:a.id,clinic_appointment_id:'wrong',clinic_provider:'mysql',token:confirmed.token}),/Sync API update-token failed/);
 await sync.appointments();assert.equal((await web('state')).appointments.find(x=>x.id===a.id).token,confirmed.token);
 const second=browser();await second('state');await second('login',{registration:'ANH45219',mobile:'9000000000'});assert.equal((await second('state')).appointments.some(x=>x.id===a.id),false);
 const b=await second('book',{doctor:'deepak',date},201);await second('test-payment',{id:b.id});await sync.appointments();
 const secondConfirmed=(await second('state')).appointments.find(x=>x.id===b.id);assert.equal(secondConfirmed.status,'Confirmed');assert.equal(secondConfirmed.token,confirmed.token+1,'same doctor/date must allocate a distinct sequential token');
 await sync.appointments();assert.equal((await second('state')).appointments.find(x=>x.id===b.id).token,secondConfirmed.token,'retry must retain the allocated token');
 const [[secondIdentity]]=await repo.pool.execute('SELECT clinic_appointment_id FROM medical_web.appointments WHERE id=?',[b.id]);
 await api.request('push',{appointments:[{clinic_appointment_id:secondIdentity.clinic_appointment_id,clinic_provider:'mysql',status:'COMPLETED'}]});
 assert.equal((await second('state')).appointments.find(x=>x.id===b.id).status,'Completed');
 const registration=browser();await registration('state');await registration('otp-request',{mobile:'9000000011'});const p={mobile:'9000000011',name:'New Demo Patient'};await registration('signup',{patient:p,otp:'111111'},400);const person=await registration('signup',{patient:p,otp:'123456'});assert.equal((await registration('state')).patients[0].registration,null);await sync.appointments();assert.equal((await registration('state')).patients[0].registration,'MOCK-'+person.id);
 await web('cancel',{id:a.id});await sync.appointments();const [[local]]=await repo.pool.execute('SELECT status FROM appointments WHERE booking_id=?',[a.id]);assert.equal(local.status,'CANCELLATION_REQUESTED');await repo.pool.execute("UPDATE appointments SET status='CANCELLED' WHERE booking_id=?",[a.id]);await sync.tokens();assert.equal((await web('state')).appointments.find(x=>x.id===a.id).status,'Cancelled');
 const localOnly=await repo.appointment({id:'separate-id-demo',patient_id:'other-web-p',doctor_id:'other-web-d',clinic_patient_id:'p1',clinic_doctor_id:'deepak',date,amount_paise:0,payment_id:null});
 assert.ok(localOnly.token);
 const [[mapped]]=await repo.pool.execute('SELECT patient_id,doctor_id FROM appointments WHERE booking_id=?',['separate-id-demo']);assert.deepEqual(mapped,{patient_id:'p1',doctor_id:'deepak'});
 // Real hosted PHP/MySQL API, with a mocked SQL Server mapping result.
 const SqlRepo=require('../src/mssql-repository');
 const legacy=new SqlRepo({});
 legacy.queries={patients:'SELECT synthetic patient',doctors:'SELECT synthetic doctor',appointment:'SELECT synthetic booking'};
 legacy.execute=async(name,params)=>{
   if(name==='patients')return [{id:'sql-web-patient',registration:'901001',clinic_patient_id:'901001',mobile:'9000000123',name:'Synthetic SQL Patient',details:'{}'}];
   if(name==='doctors')return [{id:'sql-web-doctor',clinic_doctor_id:'901',name:'Synthetic SQL Doctor',fee_paise:45000,active:1,details:'{}'}];
   if(name==='appointment'){
     assert.equal(params.clinic_patient_id,'901001');assert.equal(params.clinic_doctor_id,'901');
     return [{id:params.web_booking_id,clinic_id:params.web_booking_id,token:1}];
   }
   throw Error('Unexpected SQL call '+name);
 };
 const legacySync=new Synchronizer(legacy,api,()=>{});
 await legacySync.masters();
 const sqlWeb=browser();await sqlWeb('state');await sqlWeb('login',{registration:'901001',mobile:'9000000123'});
 const sqlBooking=await sqlWeb('book',{doctor:'sql-web-doctor',date},201);await sqlWeb('test-payment',{id:sqlBooking.id});
 assert.equal((await legacySync.appointments()).failed,0);
 const [[sqlIdentity]]=await repo.pool.execute('SELECT clinic_appointment_id,clinic_provider,clinic_patient_id,clinic_doctor_id,token FROM medical_web.appointments WHERE id=?',[sqlBooking.id]);
 assert.deepEqual(sqlIdentity,{clinic_appointment_id:sqlBooking.id,clinic_provider:'mssql',clinic_patient_id:'901001',clinic_doctor_id:'901',token:1});
 // Historical bills are independent; unknown methods stay NULL. A verified
 // online method on a mapped booking survives a historical page replay.
 await repo.pool.execute("UPDATE medical_web.appointments SET online_payment_mode='upi' WHERE id=?",[sqlBooking.id]);
 const oldBill={clinic_provider:'mssql',financial_year:'2018',clinic_bill_no:100,clinic_patient_id:'901001',amount_paid_paise:45000,payment_mode:'Online',bill_status:'OK',billed_at:'2026-08-10 12:30:00'};
 const mappedBill={...oldBill,financial_year:'2026',clinic_bill_no:101,web_booking_id:sqlBooking.id,payment_id:'test_'+sqlBooking.id};
 await api.request('push',{clinic_payments:[oldBill,mappedBill]});
 await api.request('push',{clinic_payments:[oldBill,{...mappedBill,online_payment_mode:null}]});
 const [bills]=await repo.pool.query('SELECT financial_year,clinic_bill_no,payment_mode,online_payment_mode,appointment_internal_id FROM medical_web.clinic_payment_records ORDER BY clinic_bill_no');
 assert.equal(bills.length,2);assert.equal(bills[0].online_payment_mode,null);assert.equal(bills[0].appointment_internal_id,null);assert.equal(bills[1].online_payment_mode,'upi');assert.ok(bills[1].appointment_internal_id);
 const [[preserved]]=await repo.pool.execute('SELECT payment_mode,online_payment_mode FROM medical_web.appointments WHERE id=?',[sqlBooking.id]);
 assert.deepEqual(preserved,{payment_mode:'Online',online_payment_mode:'upi'});

 await api.request('push',{appointments:[{clinic_appointment_id:sqlBooking.id,clinic_provider:'mssql',status:'COMPLETED'}]});
 assert.equal((await sqlWeb('state')).appointments.find(x=>x.id===sqlBooking.id).status,'Completed');
 // Historical appointment data is imported even before a patient logs in;
 // an explicitly mapped web booking is not duplicated in the read-only list.
 const history={clinic_provider:'mssql',clinic_appointment_id:'901-2026-01-01-9-901001',clinic_patient_id:'901001',clinic_doctor_id:'901',visit_date:'2026-01-01',token:9};
 const mappedHistory={...history,clinic_appointment_id:'mapped-history',visit_date:date,token:1,web_booking_id:sqlBooking.id};
 await api.request('push',{clinic_appointments:[history,mappedHistory]});
 await api.request('push',{clinic_appointments:[history,mappedHistory]});
 const [[n]]=await repo.pool.query("SELECT COUNT(*) AS n FROM medical_web.appointments WHERE clinic_appointment_id='901-2026-01-01-9-901001'");
 assert.equal(Number(n.n),1);
 const [[h]]=await repo.pool.query("SELECT id,appointment_source,amount_paise,status,payment_status,active_slot FROM medical_web.appointments WHERE clinic_appointment_id='901-2026-01-01-9-901001'");
 assert.equal(h.appointment_source,'CLINIC');assert.equal(h.amount_paise,null);assert.equal(h.status,'CLINIC_RECORDED');assert.equal(h.payment_status,'UNKNOWN');assert.equal(h.active_slot,null);
 const [[mappedCount]]=await repo.pool.query("SELECT COUNT(*) AS n FROM medical_web.appointments WHERE clinic_appointment_id='mapped-history'");assert.equal(Number(mappedCount.n),0);
 const historyState=await sqlWeb('state');const historyRow=historyState.appointments.find(x=>x.id===h.id);
 assert.equal(historyRow.source,'Clinic');assert.equal(historyRow.amount,null);assert.equal(historyRow.payment,'Not recorded');
 await sqlWeb('payment-order',{id:h.id},409);await sqlWeb('cancel',{id:h.id},409);
 assert.ok(!(await api.request('pull')).some(e=>e.payload.id===h.id),'clinic history must never enter online outbox');
 // Same patient/doctor/date, distinct token: imported history can coexist
 // with the original online booking and does not take an online active slot.
 await api.request('push',{clinic_appointments:[{...history,clinic_appointment_id:'same-day-local',visit_date:date,token:2}]});
 const [[sameDay]]=await repo.pool.query("SELECT COUNT(*) AS n FROM medical_web.appointments WHERE clinic_appointment_id='same-day-local' AND active_slot IS NULL");assert.equal(Number(sameDay.n),1);
 await assert.rejects(api.request('push',{clinic_appointments:[{...history,token:10}]}),/Sync API/);

 const token=require('node:crypto').randomBytes(32).toString('hex'),digest=require('node:crypto').createHash('sha256').update(token).digest('hex');
 const qrRequest={clinic_patient_id:'901001',registration_no:'901001',phone:'9000000123',qr_key:digest};
 await assert.rejects(api.request('issue-patient-qr',qrRequest),/Sync API/);
 await api.request('push',{history_synced_patient_ids:['901001']});
 assert.equal((await api.request('issue-patient-qr',qrRequest)).accepted,true);
 const [[key]]=await repo.pool.query("SELECT qr_key FROM medical_web.patients WHERE clinic_patient_id='901001'");assert.equal(key.qr_key,digest);assert.notEqual(key.qr_key,token);
 // Simulate fragment landing and POST redemption in a separate browser.
 const landing=await fetch(root+'/patient/scan-appointment.php');
 let qrCookie=landing.headers.get('set-cookie').split(';')[0];
 const html=await landing.text(),csrfToken=html.match(/name="_csrf" value="([^"]+)"/)[1];
 const scan=await fetch(root+'/patient/scan-appointment.php',{method:'POST',headers:{Cookie:qrCookie,'Content-Type':'application/x-www-form-urlencoded'},body:new URLSearchParams({_csrf:csrfToken,qr:token}),redirect:'manual'});
 assert.equal(scan.status,303);assert.match(scan.headers.get('location'),/appointments.php$/);
 const persistent=scan.headers.getSetCookie().find(c=>c.startsWith('clinic_qr_session=')&&!c.startsWith('clinic_qr_session=deleted')).split(';')[0];
 // No PHP session cookie: the browser credential alone restores full login.
 const view=await fetch(root+'/patient/appointments.php',{headers:{Cookie:persistent},redirect:'manual'});
 assert.equal(view.status,200);assert.match(await view.text(),/Synthetic SQL Doctor/);
 const state=await fetch(root+'/api/v1/index.php?area=patient&op=state',{headers:{Cookie:persistent}});
 const data=(await state.json()).data;assert.ok(data.appointments.some(x=>x.id===sqlBooking.id));
 const session=state.headers.getSetCookie().find(c=>c.startsWith('PHPSESSID=')).split(';')[0];
 const logout=await fetch(root+'/api/v1/index.php?area=patient&op=logout',{method:'POST',headers:{Cookie:persistent+'; '+session,'X-CSRF-Token':data.csrf,'Content-Type':'application/json'},body:'{}'});
 assert.equal(logout.status,200);
 assert.equal((await fetch(root+'/patient/appointments.php',{headers:{Cookie:persistent},redirect:'manual'})).status,302);
 const landing2=await fetch(root+'/patient/scan-appointment.php');const html2=await landing2.text();
 const scan2=await fetch(root+'/patient/scan-appointment.php',{method:'POST',headers:{Cookie:landing2.headers.get('set-cookie').split(';')[0],'Content-Type':'application/x-www-form-urlencoded'},body:new URLSearchParams({_csrf:html2.match(/name="_csrf" value="([^"]+)"/)[1],qr:token}),redirect:'manual'});
 assert.equal(scan2.status,303);
 const persistent2=scan2.headers.getSetCookie().find(c=>c.startsWith('clinic_qr_session=')).split(';')[0];
 await api.request('issue-patient-qr',{...qrRequest,qr_key:'b'.repeat(64)});
 assert.equal((await fetch(root+'/patient/appointments.php',{headers:{Cookie:persistent2},redirect:'manual'})).status,302,'rotated QR revokes old session');
 console.log('PHP/MySQL round trip with MySQL adapter and mocked SQL Server mappings passed');
 }finally{await repo.close()}})().catch(e=>{console.error(e);process.exitCode=1});





