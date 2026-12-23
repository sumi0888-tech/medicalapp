const {test}=require('node:test'),assert=require('node:assert/strict');
const {EventEmitter}=require('node:events');
const {PassThrough}=require('node:stream');
const {ConnectionPool,localServer,invokeHelper}=require('../src/legacy-sql-driver');
const {composeConfig,testConnectivity}=require('../src/setup');
const {createRepository,validate}=require('../src/config');
const cfg={provider:'mssql-legacy',apiUrl:'https://example.com/api',apiKey:'x'.repeat(64),database:{host:'localhost',database:'sample',user:'router',password:'test-only'}};
test('legacy connection is local only and ignores TCP ports',()=>{
 assert.equal(localServer('LOCALHOST','MYPC'),'localhost');
 assert.equal(localServer('mypc','MYPC'),'localhost');
 assert.throws(()=>localServer('remote','MYPC'),/SQL_LEGACY_LOCAL_SERVER_ONLY/);
 const saved=composeConfig(cfg);
 assert.equal(saved.database.schemaApproved,false);assert.equal(saved.database.queryMode,'files');
 assert.equal(saved.database.port,1433);
 assert.equal(saved.database.options,undefined);
 assert.throws(()=>validate({...saved,database:{...saved.database,host:'remote'}}),/SQL_LEGACY_LOCAL_SERVER_ONLY/);
 assert.throws(()=>composeConfig({...cfg,trustLocalCertificate:true}),/Certificate override/);
 assert.ok(createRepository(saved).driver.ConnectionPool===ConnectionPool);
});
test('legacy connectivity does not approve or invoke mappings',async()=>{
 const calls=[];
 await testConnectivity(composeConfig(cfg),{testConnection:async()=>calls.push('connect'),test:async()=>{throw Error('unexpected mapping test')},close:async()=>calls.push('close')},{request:async op=>calls.push(op)});
 assert.deepEqual(calls,['connect','heartbeat','close']);
});
test('native legacy driver binds values without interpolating SQL or losing nulls',async()=>{
 const calls=[];
 const pool=new ConnectionPool({server:'localhost',database:'sample',user:'router',password:'test-only'},async p=>{calls.push(p);return {recordset:[{id:'x'}]};});
 await pool.connect();
 const value="x' OR 1=1 --";
 await pool.request().input('id',value).input('payment_id',null).query('SELECT @id');
 await pool.request().input('amount',500).execute('dbo.Approved');
 assert.deepEqual(calls[0].params,{id:value,payment_id:null});assert.equal(calls[0].statement,'SELECT @id');
 assert.equal(calls[1].mode,'procedure');assert.equal(calls[1].params.amount,500);
 assert.throws(()=>pool.request().input('bad-name','x'),/SQL_LEGACY_INVALID_PARAMETER/);
 await pool.close();assert.throws(()=>pool.request(),/SQL_LEGACY_CONNECTION_CLOSED/);
});
function fakeLaunch(reply,observe){
 return (exe,args,opts)=>{
    const child=new EventEmitter();child.stdout=new PassThrough();child.stderr=new PassThrough();child.stdin=new PassThrough();child.kill=()=>{};
    const chunks=[];child.stdin.on('data',c=>chunks.push(c));
    child.stdin.on('end',()=>{observe?.(exe,args,opts,JSON.parse(Buffer.concat(chunks).toString()));child.stdout.end(JSON.stringify(reply));child.emit('close',reply.ok?0:1);});
    return child;
 };
}
test('helper credentials travel only through stdin, errors are sanitized',async()=>{
 const payload={password:'test-only',statement:'SELECT 1',params:{}};
 const response=await invokeHelper(payload,{platform:'win32',launch:fakeLaunch({ok:true,recordset:[{connected:1}]},(exe,args,opts,p)=>{assert.deepEqual(args,[]);assert.equal(opts.shell,false);assert.equal(p.password,'test-only');})});
 assert.deepEqual(response.recordset,[{connected:1}]);
 await assert.rejects(invokeHelper(payload,{platform:'win32',launch:fakeLaunch({ok:false,code:'SQL_LEGACY_LOGIN_FAILED'})}),/SQL_LEGACY_LOGIN_FAILED/);
 await assert.rejects(invokeHelper(payload,{platform:'win32',launch:fakeLaunch({ok:false,code:'secret text'})}),/SQL_LEGACY_FAILED/);
 await assert.rejects(invokeHelper(payload,{platform:'linux'}),/SQL_LEGACY_WINDOWS_ONLY/);
});
