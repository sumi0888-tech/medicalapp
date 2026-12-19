const fs=require('node:fs'),path=require('node:path'),{dir,load,createRepository}=require('./config'),{Api,Synchronizer}=require('./sync');
fs.mkdirSync(dir,{recursive:true});const logFile=path.join(dir,'router.log');
function log(level,message,operation=''){try{if(fs.existsSync(logFile)&&fs.statSync(logFile).size>2e6){fs.rmSync(logFile+'.1',{force:true});fs.renameSync(logFile,logFile+'.1');}fs.appendFileSync(logFile,JSON.stringify({time:new Date().toISOString(),level,message,operation})+'\n');}catch{}}
let stage='LOAD_CONFIG', repository;
async function run(){const c=load();stage='LOAD_DATABASE_ADAPTER';const repo=repository=createRepository(c);stage='CONNECT_LOCAL_DATABASE';const sync=new Synchronizer(repo,new Api(c),log);await repo.test();stage='RUN_SYNC';console.log('Clinic router started; local database connection verified. Press Ctrl+C to stop.');log('info','Router started; local database connection verified');let stopped=false;process.on('SIGTERM',()=>{stopped=true});process.on('SIGINT',()=>{stopped=true});const intervals={appointments:15,tokens:10,masters:300,heartbeat:60,...c.intervals};const next={},status={};while(!stopped){for(const k of Object.keys(intervals)){if(!['appointments','tokens','masters','heartbeat'].includes(k)||Date.now()<(next[k]||0))continue;try{await sync[k]();status[k]={ok:true,last:new Date().toISOString()};log('info','Sync completed',k);}catch(e){const code=typeof e?.code==='string'&&/^[A-Z0-9_]{1,64}$/.test(e.code)?e.code:'UNKNOWN';status[k]={ok:false,last:new Date().toISOString(),code};log('error','Sync failed; will retry ('+code+')',k);}next[k]=Date.now()+Math.max(5,Number(intervals[k])||60)*1000;}fs.writeFileSync(path.join(dir,'status.tmp'),JSON.stringify({provider:c.provider,updated:new Date().toISOString(),streams:status}));fs.renameSync(path.join(dir,'status.tmp'),path.join(dir,'status.json'));await new Promise(r=>setTimeout(r,1000));}await repo.close();}
run().catch(async e=>{
    // Only allow standard error identifiers, never a raw message containing credentials or patient data.
    const safeCode=typeof e?.code==='string' && /^[A-Z0-9_]{1,64}$/.test(e.code)?e.code:'UNKNOWN';
    const kind=e instanceof SyntaxError?'SYNTAX_ERROR':e instanceof TypeError?'TYPE_ERROR':'ERROR';
    const message='Router failed at '+stage+' ('+kind+' / '+safeCode+')';
    console.error(message+'; check router configuration and logs.');
    log('error',message);
    process.exitCode=1;
    if(repository)try{await repository.close();}catch{/* no raw driver error */}
});

