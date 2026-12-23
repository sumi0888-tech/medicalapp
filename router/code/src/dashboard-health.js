'use strict';
const defaults={appointments:15,tokens:5,masters:300,heartbeat:60};
const age=(value,now)=>{const ms=Date.parse(value);return Number.isFinite(ms)&&ms<=now+5000?Math.max(0,now-ms):Infinity;};
function dashboardHealth(service,snapshot={},configured=false,intervals={},now=Date.now()){
    const recent=age(snapshot.updated,now)<=90000;
    const source=configured&&service.state==='not-installed'&&snapshot.phase!=='stopped'&&snapshot.phase!=='failed'&&recent;
    const workerRunning=service.state==='running'||source;
    const streams={};
    for(const key of Object.keys(defaults)){
        const entry=snapshot.streams?.[key];
        const maxAge=Math.max(30000,(Math.max(5,Number(intervals[key])||defaults[key])*2+20)*1000);
        let state='pending',label='Waiting for first sync';
        if(!configured){state='pending';label='Not configured';}
        else if(snapshot.phase==='failed'&&workerRunning){state='offline';label='Startup failed';}
        else if(!workerRunning||snapshot.phase==='stopped'){state='offline';label='Router not running';}
        else if(snapshot.activeOperation===key&&recent){state='pending';label='Synchronizing';}
        else if(!recent){state='stale';label='No recent worker update';}
        else if(entry?.ok===false){state='offline';label='Sync failed';}
        else if(entry?.ok===true&&age(entry.last,now)<=maxAge){state='online';label='Online';}
        else if(entry){state='stale';label='Status overdue';}
        streams[key]={state,label,last:entry?.last||null,code:entry?.ok===false?entry.code:null};
    }
    let state='pending',label='Waiting';
    if(service.state==='running'){
        if(!configured){label='Configuration required';}
        else if(snapshot.phase==='failed'){state='offline';label='Worker startup failed';}
        else if(!recent){state='stale';label='Worker status unavailable';}
        else if(snapshot.phase==='starting'){label='Starting worker';}
        else if(snapshot.phase==='stopped'){state='offline';label='Worker stopped';}
        else if(Object.values(streams).some(x=>x.state==='offline')){state='offline';label='Sync needs attention';}
        else if(Object.values(streams).every(x=>x.state==='online')){state='online';label='All services online';}
        else {label='Service running';}
    }else if(source){
        state=Object.values(streams).every(x=>x.state==='online')?'online':Object.values(streams).some(x=>x.state==='offline')?'offline':'pending';
        label='Source-mode worker running';
    }else if(['starting','stopping','resuming','pausing'].includes(service.state)){label='Service '+service.state;}
    else if(service.state==='not-installed'){state='offline';label='Service not installed';}
    else if(service.state==='stopped'){state='offline';label='Service stopped';}
    else {state='stale';label='Service status unavailable';}
    return {state,label,streams,source};
}
module.exports={dashboardHealth};
