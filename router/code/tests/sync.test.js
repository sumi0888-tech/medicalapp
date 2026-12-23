const {test}=require('node:test'),assert=require('node:assert/strict'),{Synchronizer}=require('../src/sync');
test('commit before immediate token update and ack',async()=>{const calls=[];const repo={appointment:async()=>{calls.push('commit');return{id:'b',clinic_id:'1',token:7}}};const api={request:async(op)=>{calls.push(op);if(op==='pull')return[{event_id:'e',kind:'appointment',payload:{id:'b'}}]}};await new Synchronizer(repo,api,()=>{}).appointments();assert.deepEqual(calls,['pull','commit','update-token','ack']);});
test('failed token post never acknowledges and retry reuses same local result',async()=>{let fail=true,creates=0,acks=0;const repo={appointment:async()=>{creates++;return{id:'b',clinic_id:'1',token:7}}};const api={request:async(op)=>{if(op==='pull')return[{event_id:'e',kind:'appointment',payload:{id:'b'}}];if(op==='update-token'&&fail)throw Error('offline');if(op==='ack')acks++}};const s=new Synchronizer(repo,api,()=>{});assert.equal((await s.appointments()).failed,1);assert.equal(acks,0);fail=false;assert.equal((await s.appointments()).failed,0);assert.equal(creates,2);assert.equal(acks,1);});
test('SQL Server adapter fails closed without approved procedures',async()=>{const Repo=require('../src/mssql-repository');await assert.rejects(new Repo({}).test(),/SQL_MAPPING_NOT_APPROVED/);});



test('registration and booking in one pull refresh clinic patient ID before booking',async()=>{
    let registered=false, booked=false, registrationAck=false;
    const repo={register:async()=>{registered=true;},masters:async()=>({patients:[{id:'web-p',clinic_patient_id:'100'}]}),appointment:async(p)=>{assert.equal(p.clinic_patient_id,'100');assert.equal(p.clinic_doctor_id,'42');booked=true;return{id:'b',clinic_id:'c',token:1}}};
    const api={request:async(op,v)=>{
        if(op==='pull')return [...(!registrationAck?[{event_id:'r',kind:'registration',payload:{id:'web-p'}}]:[]),{event_id:'b',kind:'appointment',payload:{id:'b',patient_id:'web-p',doctor_id:'web-d',clinic_patient_id:registrationAck?'100':null,clinic_doctor_id:'42'}}];
        if(op==='push')assert.equal(v.patients[0].clinic_patient_id,'100');
        if(op==='ack'&&v.event_id==='r')registrationAck=true;
    }};
    const sync=new Synchronizer(repo,api,()=>{});
    await sync.appointments();assert.equal(registered,true);assert.equal(registrationAck,true);assert.equal(booked,false);
    await sync.appointments();assert.equal(booked,true);
});

test('large master synchronization is split into bounded batches',async()=>{
    const patients=Array.from({length:620},(_,i)=>({id:String(i),details:{notes:'x'.repeat(3000)}}));
    const batches=[];
    const sync=new Synchronizer({masters:async()=>({patients,doctors:[{id:'d'}]})},{request:async(op,p)=>{assert.equal(op,'push');assert.ok(Buffer.byteLength(JSON.stringify(p))<=512*1024);batches.push(p);}},()=>{});
    await sync.masters();assert.deepEqual(batches[0],{doctors:[{id:'d'}]});
    assert.equal(batches.flatMap(p=>p.patients||[]).length,620);
});
test('paged masters yield after each page and retry failed pages without advancing',async()=>{
 const calls=[];let fail=true;
 const repo={pagedPatients:()=>true,doctorMasters:async()=>[{id:'d'}],patientPage:async(cursor,limit)=>{calls.push(['page',cursor,limit]);return {patients:[{id:'p'+cursor}],cursor:cursor+250,more:cursor===0};}};
 const api={request:async(op,p)=>{if(p.patients&&fail){fail=false;throw Error('offline');}calls.push(['push',p]);}};
 const sync=new Synchronizer(repo,api,()=>{});
 await assert.rejects(sync.masters(),/offline/);
 assert.equal(sync.masterCursor,0);
 assert.deepEqual(await sync.masters(),{more:true});assert.equal(sync.masterCursor,250);
 assert.deepEqual(await sync.masters(),{more:false});assert.equal(sync.masterCursor,0);
 assert.deepEqual(calls.filter(c=>c[0]==='page'),[['page',0,250],['page',0,250],['page',250,250]]);
});

test('clinic identity envelope preserves opaque IDs and outbox data for both providers',async()=>{
 for(const provider of ['mysql','mssql']){
   const reference=provider==='mysql'?'123':'WEB-BOOKING-REFERENCE';
   const repo={clinicProvider:provider,appointment:async()=>({id:'web-booking',clinic_id:reference,token:1,clinic_patient_id:'100',clinic_doctor_id:'2'})};
   const posted=[];
   const api={request:async(op,p)=>{if(op==='pull')return [{event_id:'e',kind:'appointment',payload:{id:'web-booking',clinic_patient_id:'100',clinic_doctor_id:'2'}}];if(op==='update-token')posted.push(p);}};
   await new Synchronizer(repo,api,()=>{}).appointments();
   assert.deepEqual(posted,[{id:'web-booking',clinic_id:reference,clinic_appointment_id:reference,clinic_provider:provider,token:1,clinic_patient_id:'100',clinic_doctor_id:'2'}]);
 }
});
test('wrong provider cancellation and booking never reach local adapter',async()=>{
 const repo={clinicProvider:'mssql',appointment:async()=>assert.fail('wrong clinic'),cancel:async()=>assert.fail('wrong clinic')};
 const api={request:async(op)=>{if(op==='pull')return ['appointment','cancel'].map(kind=>({event_id:kind,kind,payload:{id:'b',clinic_provider:'mysql'}}));assert.fail('must not ack');}};
 assert.equal((await new Synchronizer(repo,api,()=>{}).appointments()).failed,2);
});


test('clinic payment paging retries the same cursor and restarts after a complete scan',async()=>{
 const cursors=[];let fail=true;
 const repo={hasPaymentHistory:()=>true,paymentPage:async(cursor,limit)=>{
  cursors.push(cursor);assert.equal(limit,250);
  return {records:[{clinic_bill_no:1}],cursor:{year:'2026',bill:1},more:cursor.year==='0000'};
 }};
 const api={request:async(op,p)=>{assert.equal(op,'push');assert.ok(p.clinic_payments);if(fail){fail=false;throw Error('offline');}}};
 const sync=new Synchronizer(repo,api,()=>{});
 await assert.rejects(sync.payments(),/offline/);
 assert.deepEqual(await sync.payments(),{more:true});assert.deepEqual(await sync.payments(),{more:false});
 assert.deepEqual(cursors,[{year:'0000',bill:0},{year:'0000',bill:0},{year:'2026',bill:1}]);
 assert.deepEqual(sync.paymentCursor,{year:'0000',bill:0});
});

test('QR is issued only after patient and history sync; marks only written images',async()=>{
 const calls=[],p={id:'web-p',registration:'12',clinic_patient_id:'12',mobile:'9000000000'};
 const repo={hasQR:()=>true,hasClinicHistory:()=>true,qrPending:async()=>[p],doctorMasters:async()=>[{id:'d'}],
  clinicHistory:async()=>[{clinic_appointment_id:'historic-1'}],qrMark:async(patient,file,hash)=>{assert.equal(file,'12.png');assert.equal(hash,digest);calls.push('mark');},qrKeyAck:async()=>calls.push('ack'),
  qrProgress:async()=>({total:1,completed:1})};
 let digest;
 const api={request:async(op,body)=>{if(op==='push'){if(body.clinic_appointments)assert.equal(body.clinic_appointments[0].appointment_source,'CLINIC');calls.push(Object.keys(body)[0]);return true;}
  assert.equal(op,'issue-patient-qr');assert.equal(body.qr_key,digest);assert.match(digest,/^[a-f0-9]{64}$/);calls.push('issue');return {accepted:true};}};
 const sync=new Synchronizer(repo,api,()=>{});
 const result=await sync.qr('/tmp/qr','https://example.com/sync',async(dir,reg,token)=>{
  digest=require('node:crypto').createHash('sha256').update(token).digest('hex');
  assert.notEqual(token,digest);calls.push('png');return '12.png';
 });
 assert.deepEqual(calls,['doctors','patients','clinic_appointments','history_synced_patient_ids','png','mark','issue','ack']);
 assert.equal(result.progress.completed,1);
});
test('failed history upload or PNG never advances QR completion',async()=>{
 let historyFailed=true,marked=0,issued=0;
 const p={registration:'1',clinic_patient_id:'1',mobile:'9000000000'};
 const repo={hasQR:()=>true,hasClinicHistory:()=>true,qrPending:async()=>[p],doctorMasters:async()=>[],clinicHistory:async()=>[{id:'h'}],qrMark:async()=>marked++,qrProgress:async()=>({total:1,completed:marked})};
 const api={request:async(op,p)=>{if(p.clinic_appointments&&historyFailed)throw Error('offline');if(op==='issue-patient-qr'){issued++;return {accepted:true};}}};
 const s=new Synchronizer(repo,api,()=>{});
 await assert.rejects(s.qr('/tmp','https://example.com',async()=>{throw Error('failed');}),/offline/);
 assert.equal(issued,0);historyFailed=false;
 const r=await s.qr('/tmp','https://example.com',async()=>{throw Error('disk unavailable');});
 assert.equal(r.failed,1);assert.equal(marked,0);
});


test('failed key sync retries existing saved digest without generating another image',async()=>{
 const p={registration:'1',clinic_patient_id:'1',mobile:'9000000000'};
 let local=null,accepted=0,images=0,offline=true;
 const repo={hasQR:()=>true,hasClinicHistory:()=>true,qrPending:async()=>[p],doctorMasters:async()=>[],clinicHistory:async()=>[],
 qrMark:async(_,file,hash)=>{local={...p,qr_key:hash};},qrKeyPending:async()=>local?[local]:[],qrKeyAck:async(_,hash)=>{assert.equal(hash,local.qr_key);local=null;accepted++;},qrProgress:async()=>({total:1,completed:images,keySynced:accepted})};
 const api={request:async(op,b)=>{if(op==='push'){assert.ok(!(b.patients||[]).some(p=>p.qr_key));return true;}if(offline)throw Error('offline');assert.equal(b.qr_key,local.qr_key);return {accepted:true};}};
 const sync=new Synchronizer(repo,api,()=>{});
 await sync.qr('/tmp','https://example.com',async()=>{images++;return '1.png';});
 assert.equal(images,1);assert.ok(local);assert.equal(accepted,0);
 offline=false;await sync.qrKeys();assert.equal(accepted,1);assert.equal(local,null);assert.equal(images,1);
});
test('QR test limit persists; pause and new command invalidate previous run',()=>{
 const fs=require('node:fs'),path=require('node:path'),os=require('node:os'),c=require('../src/qr-control');
 const dir=fs.mkdtempSync(path.join(os.tmpdir(),'qr-test-'));
 try{assert.equal(c.command(dir).mode,'paused');const t=c.setCommand(dir,'test',5);
 for(let i=0;i<5;i++)assert.equal(c.reserve(dir,t.id),true);
 assert.equal(c.reserve(dir,t.id),false);assert.equal(c.progress(dir),5);
 const run=c.setCommand(dir,'run');assert.equal(c.reserve(dir,t.id),false);assert.equal(c.reserve(dir,run.id),true);
 c.setCommand(dir,'paused');assert.equal(c.reserve(dir,run.id),false);
 }finally{fs.rmSync(dir,{recursive:true,force:true});}
});
