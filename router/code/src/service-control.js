'use strict';
const {setTimeout: sleep}=require('node:timers/promises');
const name='AnujClinicSyncRouter';
const states={1:'stopped',2:'starting',3:'stopping',4:'running',5:'resuming',6:'pausing',7:'paused'};

async function queryService(exec,platform=process.platform){
    if(platform!=='win32')return {state:'unavailable',installed:false,message:'Windows service is available only on Windows.'};
    try{
        const {stdout}=await exec('sc.exe',['query',name],{timeout:10000,windowsHide:true});
        const match=String(stdout).match(/\bSTATE\s*:\s*([1-7])\b/i);
        return {state:states[match?.[1]]||'unknown',installed:true,message:match?'':'Unable to determine service state.'};
    }catch(e){
        if(Number(e.code)===1060||/\b1060\b/.test(String(e.stdout||'')))
            return {state:'not-installed',installed:false,message:'Source mode: use npm start / Ctrl+C.'};
        return {state:'unavailable',installed:null,message:'Windows service inaccessible. Run as administrator.'};
    }
}

function controller(exec,{platform=process.platform,wait=sleep,now=Date.now,timeout=45000}={}){
    const query=()=>queryService(exec,platform);
    let busy=false;
    const ensure=s=>{
        if(s.installed===false)throw Error('Windows service not installed. In source mode use npm start / Ctrl+C.');
        if(!s.installed||s.state==='unknown')throw Error('Cannot determine service state. Run the router as administrator.');
        return s;
    };
    async function until(target){
        const deadline=now()+timeout;
        do{
            const s=ensure(await query());
            if(s.state===target)return;
            if(target==='running'&&s.state==='stopped')throw Error('Service stopped before startup completed. Check the router logs.');
            await wait(500);
        }while(now()<deadline);
        throw Error('Service did not reach '+target+' before timeout. Check router logs.');
    }
    async function command(action){
        try{await exec('sc.exe',[action,name],{timeout:15000,windowsHide:true});}
        catch{throw Error('Unable to '+action+' the Windows service. Run as administrator and check the service logs.');}
    }
    async function run(action){
        if(!['start','stop','restart'].includes(action))throw Error('Unsupported action');
        if(busy)throw Error('A service operation is already in progress.');
        busy=true;
        try{
            let s=ensure(await query());
            if(action==='stop'||action==='restart'){
                if(s.state==='stopping')await until('stopped');
                else if(s.state!=='stopped'){
                    if(s.state==='starting'||s.state==='resuming')await until('running');
                    await command('stop');await until('stopped');
                }
            }
            if(action==='start'||action==='restart'){
                s=ensure(await query());
                if(s.state==='stopping'){await until('stopped');s=ensure(await query());}
                if(s.state==='starting'||s.state==='resuming')await until('running');
                else if(s.state==='stopped'){await command('start');await until('running');}
                else if(s.state!=='running')throw Error('Service is not in a startable state. Stop it first.');
            }
            return ensure(await query());
        }finally{busy=false;}
    }
    return {query,run};
}
module.exports={queryService,controller};
