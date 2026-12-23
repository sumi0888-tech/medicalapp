const {app,BrowserWindow,ipcMain,shell}=require('electron'),fs=require('node:fs'),path=require('node:path'),{execFile}=require('node:child_process'),{promisify}=require('node:util'),{dir,validate,createRepository}=require('../src/config');
const {controller}=require('../src/service-control'),{dashboardHealth}=require('../src/dashboard-health');
const control=controller(promisify(execFile));
const qrControl=require('../src/qr-control');
ipcMain.handle('router:qr-control',(_,mode,limit)=>qrControl.setCommand(dir,mode,limit));
const safeRead=(file,fallback)=>{try{return fs.readFileSync(path.join(dir,file),'utf8')}catch{return fallback}};
function parse(file){try{const v=JSON.parse(safeRead(file,'{}').replace(/^\uFEFF/,''));return v&&typeof v==='object'&&!Array.isArray(v)?v:{}}catch{return {}}}
function make(){const w=new BrowserWindow({width:1200,height:850,minWidth:860,minHeight:640,backgroundColor:'#f4f7fa',icon:path.join(__dirname,'logo.ico'),webPreferences:{preload:path.join(__dirname,'preload.cjs'),contextIsolation:true,nodeIntegration:false,sandbox:true}});w.loadFile(path.join(__dirname,'index.html'));w.webContents.setWindowOpenHandler(()=>({action:'deny'}));w.webContents.on('will-navigate',e=>e.preventDefault());}
ipcMain.handle('router:status',async()=>{
    const windows=await control.query(),status=parse('status.json'),config=parse('config.json');
    const configured=!!(config.apiUrl&&config.apiKey&&config.database?.host&&config.database?.database&&config.database?.user);
    return {windows,status,qrControl:qrControl.command(dir),qrTestUsed:qrControl.progress(dir),health:dashboardHealth(windows,status,configured,config.intervals),provider:config.provider||'',configured,logs:safeRead('router.log','').split('\n').slice(-100).join('\n')};
});
const {composeConfig,testConnectivity}=require('../src/setup');
const {Api}=require('../src/sync');
let setupBusy=false;
async function withSetup(fn){
    if(setupBusy)throw Error('Another setup operation is running');
    setupBusy=true;
    try{return await fn();}finally{setupBusy=false;}
}
async function ensureStopped(){
    const s=await control.query();
    if(s.installed!==false && s.state!=='stopped')throw Error('Stop the Windows service before saving or validating settings.');
}
function saveConfig(cfg){
    fs.mkdirSync(dir,{recursive:true});
    const tmp=path.join(dir,'config.'+process.pid+'.tmp');
    try{
        fs.writeFileSync(tmp,JSON.stringify(cfg,null,2),{mode:0o600,flag:'wx'});
        fs.renameSync(tmp,path.join(dir,'config.json'));
    }finally{fs.rmSync(tmp,{force:true});}
}
ipcMain.handle('router:service',async(_,action)=>{
    if(setupBusy)throw Error('Wait for configuration to finish.');
    if(action!=='stop'){
        const cfg=validate(parse('config.json'));
        if(cfg.provider!=='mysql'&&cfg.database.schemaApproved!==true)throw Error('SQL mappings are not approved. Validate them in Connection settings.');
    }
    return control.run(action);
});
ipcMain.handle('router:config',()=>{
    const c=parse('config.json');
    return {qrDirectory:c.qrDirectory||'C:\\Project\\Data\\QR',provider:c.provider||'mysql',apiUrl:c.apiUrl||'',development:!!c.development,
        queryMode:c.database?.queryMode||(c.database?.procedures?'procedures':'files'),
        schemaApproved:c.database?.schemaApproved===true,trustLocalCertificate:c.database?.options?.trustServerCertificate===true,
        database:{host:c.database?.host||'localhost',port:c.database?.port||3306,database:c.database?.database||'',user:c.database?.user||''},intervals:c.intervals||{}};
});
ipcMain.handle('router:save',async(_,c)=>withSetup(async()=>{
    await ensureStopped();
    const cfg=composeConfig(c,parse('config.json'));
    await testConnectivity(cfg,createRepository(cfg),new Api(cfg));
    saveConfig(cfg);
    // An explicitly confirmed, already tested mapping can be validated in this same save.
    const approved=cfg.provider!=='mysql'&&c.mappingConfirmed===true?await approveMappings(cfg):cfg.database.schemaApproved===true;
    return {schemaApproved:approved,provider:cfg.provider};
}));
async function approveMappings(current){
    if(current.provider==='mysql')throw Error('Mapping validation is only for SQL Server.');
    const unapproved={...current,database:{...current.database,schemaApproved:false}};
    delete unapproved.database.queryFingerprint;
    saveConfig(unapproved);
    const cfg={...unapproved,database:{...unapproved.database,schemaApproved:true}};
    const repo=createRepository(cfg);
    try{
        await repo.test();
        await repo.validateMasters();
        const fingerprint=repo.queryFingerprint();
        if(fingerprint)cfg.database.queryFingerprint=fingerprint;
        saveConfig(cfg);
        return true;
    }finally{await repo.close();}
}
ipcMain.handle('router:validate-mapping',async(_,confirmed)=>withSetup(async()=>{
    if(confirmed!==true)throw Error('DBA review of the SQL mappings is required.');
    await ensureStopped();
    return approveMappings(validate(parse('config.json')));
}));
ipcMain.handle('router:open-queries',async()=>{
    const folder=path.join(dir,'sql-queries');
    fs.mkdirSync(folder,{recursive:true});
    const error=await shell.openPath(folder);if(error)throw Error('Could not open SQL query folder.');
});
app.whenReady().then(make);app.on('window-all-closed',()=>app.quit());




