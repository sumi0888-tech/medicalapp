const fs=require('node:fs'),path=require('node:path'),{dir,load,createRepository}=require('./config'),{Api,Synchronizer}=require('./sync');
fs.mkdirSync(dir,{recursive:true});const logFile=path.join(dir,'router.log');
function log(level,message,operation=''){try{if(fs.existsSync(logFile)&&fs.statSync(logFile).size>2e6){fs.rmSync(logFile+'.1',{force:true});fs.renameSync(logFile,logFile+'.1');}fs.appendFileSync(logFile,JSON.stringify({time:new Date().toISOString(),level,message,operation})+'\n');}catch{}}
let stage='LOAD_CONFIG', repository, provider, phase='starting', activeOperation=null;
const qrControl=require('./qr-control');
const streams={};let qrProgress=null;
function publish(){
    try{
        fs.writeFileSync(path.join(dir,'status.tmp'),JSON.stringify({provider,phase,activeOperation,updated:new Date().toISOString(),streams,qrProgress,qrControl:qrControl.command(dir),qrTestUsed:qrControl.progress(dir)}));
        fs.renameSync(path.join(dir,'status.tmp'),path.join(dir,'status.json'));
    }catch{/* temporary status-file lock must not stop sync */}
}
async function run(){
    publish();
    const c=load();provider=c.provider;publish();
    stage='LOAD_DATABASE_ADAPTER';const repo=repository=createRepository(c);
    stage='CONNECT_LOCAL_DATABASE';const sync=new Synchronizer(repo,new Api(c),log);await repo.test();
    stage='RUN_SYNC';phase='running';publish();
    console.log('Clinic router started; local database connection verified. Press Ctrl+C to stop.');
    log('info','Router started; local database connection verified');
    let stopped=false;process.on('SIGTERM',()=>{stopped=true});process.on('SIGINT',()=>{stopped=true});
    const intervals={appointments:15,tokens:10,masters:300,heartbeat:60,...(repo.hasPaymentHistory?.()?{payments:3600}:{}),...(repo.hasQR?.()?{qr:5,qrKeys:15}:{}),...c.intervals};const next={};
    while(!stopped){
        for(const k of Object.keys(intervals)){
            if(stopped||!['appointments','tokens','masters','heartbeat','payments','qr','qrKeys'].includes(k)||Date.now()<(next[k]||0))continue;
            activeOperation=k;publish();let hasMore=false;
            try{
                let result;
                if(k==='qr'){const cmd=qrControl.command(dir);const allowed=cmd.mode==='run'||(cmd.mode==='test'&&qrControl.progress(dir,cmd)<cmd.limit);result=allowed?await sync.qr(c.qrDirectory||'C:\\Project\\Data\\QR',c.apiUrl,undefined,()=>qrControl.reserve(dir,cmd.id)):{progress:qrProgress??await repo.qrProgress()};}
                else result=await sync[k]();
                if(['qr','qrKeys'].includes(k)&&result?.progress)qrProgress=result.progress;hasMore=result?.more===true;
                if(result?.failed>0){
                    streams[k]={ok:false,last:new Date().toISOString(),code:'EVENTS_PENDING_RETRY'};
                    log('error','Some events retained for retry',k);
                }else{
                    streams[k]={ok:true,last:new Date().toISOString()};log('info','Sync completed',k);
                }
            }catch(e){
                const code=typeof e?.code==='string'&&/^[A-Z0-9_]{1,64}$/.test(e.code)?e.code:'UNKNOWN';
                streams[k]={ok:false,last:new Date().toISOString(),code};
                log('error','Sync failed; will retry ('+code+')',k);
            }
            activeOperation=null;publish();
            next[k]=Date.now()+(hasMore&&['masters','payments','qr','qrKeys'].includes(k)?1000:Math.max(5,Number(intervals[k])||60)*1000);
        }
        publish();await new Promise(r=>setTimeout(r,1000));
    }
    await repo.close();phase='stopped';publish();
}
run().catch(async e=>{
    const safeCode=typeof e?.code==='string'&&/^[A-Z0-9_]{1,64}$/.test(e.code)?e.code:'UNKNOWN';
    const kind=e instanceof SyntaxError?'SYNTAX_ERROR':e instanceof TypeError?'TYPE_ERROR':'ERROR';
    const message='Router failed at '+stage+' ('+kind+' / '+safeCode+')';
    console.error(message+'; check router configuration and logs.');log('error',message);
    phase='failed';activeOperation=null;publish();process.exitCode=1;
    if(repository)try{await repository.close();}catch{/* no raw driver error */}
});




