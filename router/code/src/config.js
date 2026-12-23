const fs=require('node:fs'),path=require('node:path');
const dir=process.env.ROUTER_DATA_DIR||path.join(process.env.ProgramData||process.cwd(),'AnujClinicRouter');
function configError(code){const e=new Error(code);e.code=code;return e;}
function validate(c) {
    if(!['mysql','mssql','mssql-legacy'].includes(c?.provider)||!c.apiUrl||typeof c.apiKey!=='string'||c.apiKey.length<32||!c.database?.host||!c.database.database||!c.database.user)throw configError('ROUTER_CONFIGURATION_INCOMPLETE');
    if(c.provider==='mssql-legacy')require('./legacy-sql-driver').localServer(c.database.host);
    const url=new URL(c.apiUrl);
    if(url.protocol!=='https:'&&!(c.development===true&&['localhost','127.0.0.1'].includes(url.hostname)))throw configError('HTTPS_REQUIRED');
    if(c.provider==='mysql'&&c.database.allowPublicKeyRetrieval!==undefined&&c.database.allowPublicKeyRetrieval!==false) {
        if(c.database.allowPublicKeyRetrieval!==true||c.development!==true||!['127.0.0.1','localhost','::1'].includes(c.database.host))throw configError('MYSQL_PUBLIC_KEY_RETRIEVAL_LOCAL_ONLY');
    }
    return c;
}
function load(){return validate(JSON.parse(fs.readFileSync(path.join(dir,'config.json'),'utf8').replace(/^\uFEFF/,'')));}
function createRepository(c) {
    validate(c);
    const Repo=c.provider==='mysql'?require('./mysql-repository'):require('./mssql-repository');
    return c.provider==='mssql-legacy'?new Repo(c.database,require('./legacy-sql-driver')):new Repo(c.database);
}
module.exports={dir,load,validate,createRepository};

