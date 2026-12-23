const {test}=require('node:test'),assert=require('node:assert/strict');
const {composeConfig,testConnectivity}=require('../src/setup');
const SqlServerRepository=require('../src/mssql-repository');
const base={provider:'mssql',apiUrl:'https://example.com/sync',apiKey:'a'.repeat(64),database:{host:'127.0.0.1',port:'1433',database:'Anuj',user:'clinic_router',password:'test-only'}};
test('fresh SQL Server config saves without mapping approval and defaults to files',()=>{
 const cfg=composeConfig(base,{});
 assert.equal(cfg.database.schemaApproved,false);
 assert.equal(cfg.database.queryMode,'files');
 assert.deepEqual(cfg.database.options,{encrypt:true,trustServerCertificate:false});
});
test('connection test does not invoke mapping approval and closes repository',async()=>{
 const calls=[];
 await testConnectivity(composeConfig(base),{testConnection:async()=>calls.push('connect'),test:async()=>{throw Error('mapping should not run')},close:async()=>calls.push('close')},{request:async op=>calls.push(op)});
 assert.deepEqual(calls,['connect','heartbeat','close']);
});
test('MySQL still uses the existing connection test',async()=>{
 const calls=[];
 await testConnectivity({provider:'mysql'},{test:async()=>calls.push('mysql'),close:async()=>calls.push('close')},{request:async op=>calls.push(op)});
 assert.deepEqual(calls,['mysql','heartbeat','close']);
});
test('updates retain credentials and existing approval only on unchanged connection',()=>{
 const prior=composeConfig(base);prior.database.schemaApproved=true;
 const next=composeConfig({...base,apiKey:'',database:{...base.database,password:''}},prior);
 assert.equal(next.database.password,'test-only');assert.equal(next.database.schemaApproved,true);
 const changed=composeConfig({...base,database:{...base.database,database:'Other'}},prior);
 assert.equal(changed.database.schemaApproved,false);
});
test('SQL local certificate override is restricted to loopback development',()=>{
 assert.throws(()=>composeConfig({...base,trustLocalCertificate:true}),/restricted/);
 assert.equal(composeConfig({...base,development:true,trustLocalCertificate:true}).database.options.trustServerCertificate,true);
 assert.throws(()=>composeConfig({...base,development:true,trustLocalCertificate:true,database:{...base.database,host:'remote'}}),/restricted/);
});
test('shipped SQL drafts cannot be activated even if schemaApproved is true',()=>{
 const path=require('node:path');
 const repo=new SqlServerRepository({...composeConfig(base).database,schemaApproved:true},undefined,path.resolve(__dirname,'..'));
 assert.throws(()=>repo.loadQueries(),/SQL_QUERY_DRAFT_NOT_APPROVED/);
});
