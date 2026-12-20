'use strict';
const {validate}=require('./config');
const path=require('node:path');
function composeConfig(c,prior={}) {
    if(!['mysql','mssql','mssql-legacy'].includes(c?.provider)||typeof c.apiUrl!=='string'||!c.database?.host||!c.database?.database||!c.database?.user) throw Error('Complete configuration required');
    const port=c.provider==='mssql-legacy'?1433:Number(c.database.port);
    if(!Number.isInteger(port)||port<1||port>65535)throw Error('Invalid database port');
    const same=prior.provider===c.provider;
    const sameConnection=same&&prior.database?.host===c.database.host&&Number(prior.database?.port)===port&&prior.database?.database===c.database.database&&prior.database?.user===c.database.user;
    const database={...(same?prior.database:{}),host:c.database.host,port,database:c.database.database,user:c.database.user,password:c.database.password||(sameConnection?prior.database?.password:'')||''};
    if(c.provider!=='mysql'){
        if(!sameConnection){database.queryMode='files';database.schemaApproved=false;delete database.queryFingerprint;delete database.procedures;}
        database.queryMode??='files';
        if(c.queryMode&&c.queryMode!==database.queryMode){
            if(!['files','procedures'].includes(c.queryMode))throw Error('Invalid SQL mapping mode');
            database.queryMode=c.queryMode;database.schemaApproved=false;delete database.queryFingerprint;
        }
        if(c.provider==='mssql-legacy'){
            require('./legacy-sql-driver').localServer(database.host);
            if(c.trustLocalCertificate)throw Error('Certificate override is not used by local Shared Memory');
            delete database.options;
        }else{
        const local=['127.0.0.1','localhost','::1'].includes(database.host);
        if(c.trustLocalCertificate && !(c.development===true&&local))throw Error('Trusting an unverified SQL certificate is restricted to local development');
        const oldOptions=database.options||{};
        database.options={...oldOptions,encrypt:true,trustServerCertificate:!!(c.trustLocalCertificate&&local&&c.development)};
        if(oldOptions.trustServerCertificate!==database.options.trustServerCertificate){database.schemaApproved=false;delete database.queryFingerprint;}
        }
    }
    const apiKey=c.apiKey||prior.apiKey;
    const qrDirectory=c.qrDirectory||prior.qrDirectory||'C:\\Project\\Data\\QR';
    if(typeof qrDirectory!=='string'||!(/^[A-Za-z]:[\\/]/.test(qrDirectory)||path.isAbsolute(qrDirectory))||qrDirectory.length>400)throw Error('Enter an absolute local QR directory');
    return validate({provider:c.provider,development:!!c.development,apiUrl:c.apiUrl,apiKey,database,qrDirectory,intervals:{appointments:15,tokens:5,masters:300,heartbeat:60,...(prior.intervals||{})}});
}
async function testConnectivity(cfg,repo,api){
    try {
        if(cfg.provider!=='mysql')await repo.testConnection();
        else await repo.test();
        await api.request('heartbeat',{});
    }finally{await repo.close();}
}
module.exports={composeConfig,testConnectivity};

