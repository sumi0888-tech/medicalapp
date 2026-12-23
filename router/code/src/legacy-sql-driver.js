'use strict';
// Adapter over the Windows .NET Framework SqlClient helper. Only local LPC
// connections are allowed; no TCP fallback and no global TLS changes.
const path=require('node:path'),os=require('node:os'),fs=require('node:fs');
function helperPath(){const packaged=path.join(__dirname,'legacy-sql-client.exe');return fs.existsSync(packaged)?packaged:path.join(__dirname,'..','installer','runtime','legacy-sql-client.exe');}
const {spawn}=require('node:child_process');
const MAX_OUTPUT=64*1024*1024;
function invalid(code){const error=new Error(code);error.code=code;return error;}
function localServer(host,machine=os.hostname()){
    const value=String(host||'').trim().toLowerCase();
    const local=['localhost','127.0.0.1','::1','.',String(machine).toLowerCase()];
    if(!local.includes(value))throw invalid('SQL_LEGACY_LOCAL_SERVER_ONLY');
    // The helper independently forces lpc:<local machine name>.
    return 'localhost';
}
function invokeHelper(payload,{platform=process.platform,launch=spawn,executable=helperPath(),timeout=90000}={}){
    if(platform!=='win32')return Promise.reject(invalid('SQL_LEGACY_WINDOWS_ONLY'));
    return new Promise((resolve,reject)=>{
        let child,done=false,timer,total=0;const chunks=[];
        const finish=(err,result)=>{
            if(done)return;done=true;clearTimeout(timer);
            if(err)reject(err);else resolve(result);
        };
        try{child=launch(executable,[],{windowsHide:true,stdio:['pipe','pipe','pipe'],shell:false});}
        catch{return finish(invalid('SQL_LEGACY_HELPER_UNAVAILABLE'));}
        child.once('error',()=>finish(invalid('SQL_LEGACY_HELPER_UNAVAILABLE')));
        child.stderr.on('data',()=>{}); // never record raw driver stderr or patient data
        child.stdout.on('data',chunk=>{
            total+=chunk.length;
            if(total>MAX_OUTPUT){finish(invalid('SQL_LEGACY_RESULT_TOO_LARGE'));child.kill();return;}
            chunks.push(chunk);
        });
        child.stdin.on('error',()=>{});
        child.once('close',()=>{
            if(done)return;
            let response;
            try{response=JSON.parse(Buffer.concat(chunks).toString('utf8').replace(/^\uFEFF/,''));}
            catch{return finish(invalid('SQL_LEGACY_INVALID_RESPONSE'));}
            if(response?.ok!==true){
                const code=typeof response?.code==='string'&&/^SQL_LEGACY_[A-Z0-9_]{1,48}$/.test(response.code)?response.code:'SQL_LEGACY_FAILED';
                return finish(invalid(code));
            }
            if(!Array.isArray(response.recordset))return finish(invalid('SQL_LEGACY_INVALID_RESPONSE'));
            finish(null,{recordset:response.recordset});
        });
        timer=setTimeout(()=>{finish(invalid('SQL_LEGACY_TIMEOUT'));child.kill();},timeout);
        try{child.stdin.end(JSON.stringify(payload),'utf8');}
        catch{finish(invalid('SQL_LEGACY_INVALID_REQUEST'));child.kill();}
    });
}
class ConnectionPool{
    constructor(opts,invoke=invokeHelper){
        localServer(opts.server);
        this.opts=opts;
        this.invoke=invoke;
        this.closed=false;
    }
    async connect(){this.closed=false;return this;}
    async close(){this.closed=true;}
    request(){
        if(this.closed)throw invalid('SQL_LEGACY_CONNECTION_CLOSED');
        const params=Object.create(null);
        const run=(mode,statement)=>{
            if(this.closed)throw invalid('SQL_LEGACY_CONNECTION_CLOSED');
            if(typeof statement!=='string'||!statement.trim())throw invalid('SQL_LEGACY_INVALID_REQUEST');
            return this.invoke({mode,statement,params:{...params},database:this.opts.database,user:this.opts.user,password:this.opts.password});
        };
        return {input(name,value){
            if(!/^[A-Za-z_][A-Za-z0-9_]{0,127}$/.test(name))throw invalid('SQL_LEGACY_INVALID_PARAMETER');
            if(value!==null&&typeof value!=='string'&&typeof value!=='boolean'&&!(typeof value==='number'&&Number.isFinite(value)))throw invalid('SQL_LEGACY_INVALID_PARAMETER');
            params[name]=value;return this;
        },query:sql=>run('query',sql),execute:proc=>run('procedure',proc)};
    }
}
module.exports={ConnectionPool,localServer,invokeHelper};
