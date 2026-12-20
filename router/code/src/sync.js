class Api{
 constructor(config){this.url=config.apiUrl;this.key=config.apiKey;}
 async request(op,payload){const u=new URL(this.url);u.searchParams.set('op',op);const r=await fetch(u,{method:payload===undefined?'GET':'POST',headers:{Authorization:'Bearer '+this.key,'Content-Type':'application/json'},body:payload===undefined?undefined:JSON.stringify(payload),signal:AbortSignal.timeout(20000)});const j=await r.json();if(!r.ok||!j.success){const e=Error('Sync API '+op+' failed ('+r.status+')');e.code='SYNC_API_HTTP_'+r.status;throw e;}return j.data;}
}
class Synchronizer{
 constructor(repository,api,log){this.repository=repository;this.api=api;this.log=log;this.masterCursor=0;this.paymentCursor={year:'0000',bill:0};this.qrCursor=0;this.qrQueue=[];this.qrBatchMore=false;}
 appointmentIdentity(result,request={}){
   const provider=this.repository.clinicProvider;
   if(!provider)return result; // compatibility for custom/test adapters
   const raw=result.clinic_appointment_id??result.clinic_id;
   if((typeof raw!=='string'&&typeof raw!=='number')||String(raw).length===0)throw Error('Invalid clinic appointment identity');
   const id=String(raw);
   return {...result,clinic_id:id,clinic_appointment_id:id,clinic_provider:provider,
     clinic_patient_id:result.clinic_patient_id??request.clinic_patient_id??null,
     clinic_doctor_id:result.clinic_doctor_id??request.clinic_doctor_id??null};
 }
 async appointments(){let failed=0;if(this.repository.pendingTokens){for(const e of await this.repository.pendingTokens()){try{await this.api.request('update-token',this.appointmentIdentity(e.payload));await this.repository.acknowledgeToken(e.event_id);}catch{failed++;this.log('error','Local token outbox retained','appointment');}}}const events=await this.api.request('pull');const newlyRegistered=new Set();for(const e of events){try{if(e.kind==='registration'){await this.repository.register(e.payload);const registered=this.repository.registeredPatient?await this.repository.registeredPatient(e.payload.id):(await this.repository.masters()).patients.filter(p=>String(p.id)===String(e.payload.id));if(registered.length!==1||!registered[0].registration&&!registered[0].clinic_patient_id)throw Error('Registered patient master not found');await this.api.request('push',{patients:registered});newlyRegistered.add(e.payload.id);}else if(e.kind==='appointment'){if(e.payload.clinic_provider&&this.repository.clinicProvider&&e.payload.clinic_provider!==this.repository.clinicProvider)throw Error('Clinic provider mismatch');if(newlyRegistered.has(e.payload.patient_id)&&e.payload.clinic_patient_id==null)continue;const result=await this.repository.appointment(e.payload);await this.api.request('update-token',this.appointmentIdentity(result,e.payload));if(this.repository.acknowledgeToken)await this.repository.acknowledgeToken(result.id);}else if(e.kind==='cancel'){if(e.payload.clinic_provider&&this.repository.clinicProvider&&e.payload.clinic_provider!==this.repository.clinicProvider)throw Error('Clinic provider mismatch');await this.repository.cancel(e.payload);}else throw Error('Unsupported event');await this.api.request('ack',{event_id:e.event_id});this.log('info','Event acknowledged',e.kind);}catch(err){failed++;this.log('error','Event retained for retry',e.kind);}}return {failed};}
 async tokens(){await this.api.request('push',{tokens:await this.repository.tokens(),appointments:this.repository.appointmentStatuses?await this.repository.appointmentStatuses():[]});}
 async masters(){
   if(this.repository.pagedPatients?.()){
      if(this.masterCursor===0){
         await this.pushMasterRecords({doctors:await this.repository.doctorMasters()});
      }
      const page=await this.repository.patientPage(this.masterCursor,250);
      await this.pushMasterRecords({patients:page.patients});
      await this.pushClinicHistory(page.patients);
      // Advance only after all records in the page were accepted.
      this.masterCursor=page.more?page.cursor:0;
      return {more:page.more};
   }
   await this.pushMasterRecords(await this.repository.masters());
 }
 async pushMasterRecords(records){
   // Hosted PHP limits each JSON request to 1 MiB. Large clinic masters must be chunked.
   for(const kind of ['doctors','patients']){
     let batch=[],bytes=32;
     for(const row of records[kind]||[]){
       const size=Buffer.byteLength(JSON.stringify(row),'utf8')+1;
       if(size>512*1024-32)throw Error('Master row too large');
       if(batch.length>=250||bytes+size>512*1024){
         await this.api.request('push',{[kind]:batch});batch=[];bytes=32;
       }
       batch.push(row);bytes+=size;
     }
     if(batch.length)await this.api.request('push',{[kind]:batch});
   }
 }
 async pushClinicHistory(patients){
   if(!this.repository.hasClinicHistory?.()||!patients.length)return;
   const records=await this.repository.clinicHistory(patients);
   for(let i=0;i<records.length;i+=250)await this.api.request('push',{clinic_appointments:records.slice(i,i+250).map(row=>({...row,appointment_source:"CLINIC"}))});
   await this.api.request('push',{history_synced_patient_ids:patients.map(p=>p.clinic_patient_id)});
 }
 async syncQRKey(p,hash){
   const result=await this.api.request('issue-patient-qr',{clinic_patient_id:p.clinic_patient_id,registration_no:p.registration,phone:p.mobile,qr_key:hash});
   if(result?.accepted!==true)throw Error('QR key not accepted');
   await this.repository.qrKeyAck(p,hash);
 }
 async qrKeys(){
   if(!this.repository.hasQR?.())return {more:false};
   const records=await this.repository.qrKeyPending(this.qrKeyCursor||0);
   this.qrKeyCursor=records.length===100?Number(records.at(-1).registration):0;
   if(records.length){await this.pushMasterRecords({patients:records.map(({qr_key,...p})=>p)});await this.pushClinicHistory(records);}
   let failed=0;
   for(const p of records){try{await this.syncQRKey(p,p.qr_key);}catch{failed++;this.log('error','QR key pending retry','qrKeys');}}
   return {failed,more:records.length===100,progress:await this.repository.qrProgress()};
 }
 async qr(directory,apiUrl,generate=require('./qr-generator').generatePatientQR,reserve=()=>true){
   if(!this.repository.hasQR?.())return {more:false};
   if(!this.qrQueue.length){
      const patients=await this.repository.qrPending(this.qrCursor);
      if(!patients.length){this.qrCursor=0;return {more:false,progress:await this.repository.qrProgress()};}
      await this.pushMasterRecords({doctors:await this.repository.doctorMasters(),patients});
      await this.pushClinicHistory(patients);
      this.qrQueue=patients.slice();
      this.qrBatchMore=patients.length===100;
      this.qrCursor=this.qrBatchMore?Number(patients.at(-1).registration):0;
   }
   let failed=0,blocked=false;
   for(let i=0;i<10&&this.qrQueue.length;i++){
      if(!reserve()){blocked=true;break;}
      const p=this.qrQueue.shift();
      try{
         const crypto=require('node:crypto'),token=crypto.randomBytes(32).toString('hex');
         const hash=crypto.createHash('sha256').update(token).digest('hex');
         const file=await generate(directory,p.registration,token,apiUrl);
         await this.repository.qrMark(p,file,hash);
         // The local database is the retry queue. A failed network call
         // cannot cause the image to be regenerated or lose its key.
         try{await this.syncQRKey(p,hash);}catch{this.log('error','QR key pending retry','qrKeys');}
      }catch{failed++;this.log('error','QR retained for retry','qr');}
   }
   return {failed,more:!blocked&&(this.qrQueue.length>0||this.qrBatchMore),progress:await this.repository.qrProgress()};
 }
 async payments(){
   if(!this.repository.hasPaymentHistory?.())return {more:false};
   const page=await this.repository.paymentPage(this.paymentCursor,250);
   if(page.records.length)await this.api.request('push',{clinic_payments:page.records});
   this.paymentCursor=page.more?page.cursor:{year:'0000',bill:0};
   return {more:page.more};
 }
 async heartbeat(){await this.api.request('heartbeat',{});}
}
module.exports={Api,Synchronizer};






