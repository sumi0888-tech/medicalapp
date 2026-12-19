const {app,BrowserWindow,ipcMain}=require('electron'),fs=require('node:fs'),path=require('node:path'),{execFile}=require('node:child_process'),{promisify}=require('node:util'),{dir,validate,createRepository}=require('../src/config');
const {controller}=require('../src/service-control'),{dashboardHealth}=require('../src/dashboard-health');
const control=controller(promisify(execFile));
const safeRead=(file,fallback)=>{try{return fs.readFileSync(path.join(dir,file),'utf8')}catch{return fallback}};
function parse(file){try{const v=JSON.parse(safeRead(file,'{}').replace(/^\uFEFF/,''));return v&&typeof v==='object'&&!Array.isArray(v)?v:{}}catch{return {}}}
function make(){const w=new BrowserWindow({width:1200,height:850,minWidth:860,minHeight:640,backgroundColor:'#f4f7fa',webPreferences:{preload:path.join(__dirname,'preload.cjs'),contextIsolation:true,nodeIntegration:false,sandbox:true}});w.loadFile(path.join(__dirname,'index.html'));w.webContents.setWindowOpenHandler(()=>({action:'deny'}));w.webContents.on('will-navigate',e=>e.preventDefault());}
ipcMain.handle('router:status',async()=>{
    const windows=await control.query(),status=parse('status.json'),config=parse('config.json');
    const configured=!!(config.apiUrl&&config.apiKey&&config.database?.host&&config.database?.database&&config.database?.user);
    return {windows,status,health:dashboardHealth(windows,status,configured,config.intervals),provider:config.provider||'',configured,logs:safeRead('router.log','').split('\n').slice(-100).join('\n')};
});
ipcMain.handle('router:service',async(_,action)=>control.run(action));
ipcMain.handle('router:config',()=>{let c={};try{c=JSON.parse(safeRead('config.json','{}').replace(/^\uFEFF/,''))}catch{}return{provider:c.provider||'mysql',apiUrl:c.apiUrl||'',development:!!c.development,database:{host:c.database?.host||'localhost',port:c.database?.port||3306,database:c.database?.database||'',user:c.database?.user||''},intervals:c.intervals||{}};});
ipcMain.handle('router:save',async(_,c)=>{if(!['mysql','mssql'].includes(c.provider)||typeof c.apiUrl!=='string'||!c.database?.host||!c.database?.database||!c.database?.user)throw Error('Complete configuration required');const prior=JSON.parse(safeRead('config.json','{}').replace(/^\uFEFF/,''));const u=new URL(c.apiUrl);if(u.protocol!=='https:'&&!(c.development&&['localhost','127.0.0.1'].includes(u.hostname)))throw Error('HTTPS required');const key=c.apiKey||prior.apiKey;if(!key||key.length<32)throw Error('API key must be at least 32 characters');const same=prior.provider===c.provider;
const sameConnection=same&&prior.database?.host===c.database.host&&Number(prior.database?.port)===Number(c.database.port)&&prior.database?.database===c.database.database&&prior.database?.user===c.database.user;
const database={...(same?prior.database:{}),host:c.database.host,port:Number(c.database.port),database:c.database.database,user:c.database.user,password:c.database.password||(sameConnection?prior.database?.password:'')||''};
if(!sameConnection&&c.provider==='mssql')database.schemaApproved=false;
const cfg=validate({provider:c.provider,development:!!c.development,apiUrl:c.apiUrl,apiKey:key,database,intervals:{appointments:15,tokens:5,masters:300,heartbeat:60,...(prior.intervals||{})}});
const r=createRepository(cfg);try{await r.test();await new (require('../src/sync').Api)(cfg).request('heartbeat',{});}finally{await r.close();}fs.mkdirSync(dir,{recursive:true});fs.writeFileSync(path.join(dir,'config.tmp'),JSON.stringify(cfg,null,2),{mode:0o600});fs.renameSync(path.join(dir,'config.tmp'),path.join(dir,'config.json'));return true;});
app.whenReady().then(make);app.on('window-all-closed',()=>app.quit());

