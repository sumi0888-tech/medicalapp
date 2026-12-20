class Api{
 constructor(config){this.url=config.apiUrl;this.key=config.apiKey;}
 async request(op,payload){const u=new URL(this.url);u.searchParams.set('op',op);const r=await fetch(u,{method:payload===undefined?'GET':'POST',headers:{Authorization:'Bearer '+this.key,'Content-Type':'application/json'},body:payload===undefined?undefined:JSON.stringify(payload),signal:AbortSignal.timeout(20000)});const j=await r.json();if(!r.ok||!j.success)throw Error('Sync API '+op+' failed ('+r.status+')');return j.data;}
}
class Synchronizer{
 constructor(repository,api,log){this.repository=repository;this.api=api;this.log=log;}
 async appointments(){let failed=0;if(this.repository.pendingTokens){for(const e of await this.repository.pendingTokens()){try{await this.api.request('update-token',e.payload);await this.repository.acknowledgeToken(e.event_id);}catch{failed++;this.log('error','Local token outbox retained','appointment');}}}const events=await this.api.request('pull');const newlyRegistered=new Set();for(const e of events){try{if(e.kind==='registration'){await this.repository.register(e.payload);await this.api.request('push',await this.repository.masters());newlyRegistered.add(e.payload.id);}else if(e.kind==='appointment'){if(newlyRegistered.has(e.payload.patient_id)&&e.payload.clinic_patient_id==null)continue;const result=await this.repository.appointment(e.payload);await this.api.request('update-token',result);if(this.repository.acknowledgeToken)await this.repository.acknowledgeToken(result.id);}else if(e.kind==='cancel'){await this.repository.cancel(e.payload);}else throw Error('Unsupported event');await this.api.request('ack',{event_id:e.event_id});this.log('info','Event acknowledged',e.kind);}catch(err){failed++;this.log('error','Event retained for retry',e.kind);}}return {failed};}
 async tokens(){await this.api.request('push',{tokens:await this.repository.tokens(),appointments:this.repository.appointmentStatuses?await this.repository.appointmentStatuses():[]});}
 async masters(){await this.api.request('push',await this.repository.masters());}
 async heartbeat(){await this.api.request('heartbeat',{});}
}
module.exports={Api,Synchronizer};


