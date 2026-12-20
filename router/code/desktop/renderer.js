const $=id=>document.getElementById(id),form=$('settings');
const cards=Array.from(document.querySelectorAll('[data-operation]'));
let reading=false,actionPending=false,savePending=false,lastService=null;
function mappingVisibility(){
    const provider=form.elements.provider.value,legacy=provider==='mssql-legacy';
    $('sql-mapping').hidden=provider==='mysql';
    $('port-field').hidden=legacy;
    $('legacy-hint').hidden=!legacy;
    $('certificate-field').hidden=legacy;
    form.elements.port.disabled=legacy;
    if(legacy)form.elements.trustLocalCertificate.checked=false;
}
function mappingStatus(approved){ $('mapping-status').textContent=approved?'SQL mappings approved. Changed query files must be revalidated.':'Connection can be saved now. SQL sync is blocked until DBA-approved mappings pass validation.'; }
function say(id,value,type=''){const el=$(id);el.textContent=value;el.className='action-message '+type;}
function show(tab){
    for(const button of document.querySelectorAll('[data-tab]')){
        const active=button.dataset.tab===tab;
        if(active)button.setAttribute('aria-current','page');else button.removeAttribute('aria-current');
        $('panel-'+button.dataset.tab).hidden=!active;
    }
}
for(const button of document.querySelectorAll('[data-tab]'))button.onclick=()=>show(button.dataset.tab);
$('configure').onclick=()=>show('settings');$('open-logs').onclick=()=>show('logs');
function controls(){
    const state=lastService?.state,installed=lastService?.installed===true;
    const stable=['running','stopped','paused'].includes(state);
    $('start').disabled=actionPending||!installed||state!=='stopped';
    $('stop').disabled=actionPending||!installed||!['running','paused'].includes(state);
    $('restart').disabled=actionPending||!installed||!stable;
    $('restart').textContent=actionPending?'Working…':'Restart router';
}
function formatTime(v){const d=new Date(v||'');return Number.isNaN(d.getTime())?'—':d.toLocaleString();}
function render(r){
    lastService=r.windows;
    $('provider-label').textContent=r.provider==='mssql-legacy'?'SQL Server Legacy':r.provider==='mssql'?'SQL Server':r.provider==='mysql'?'MySQL':'Not configured';
    $('configure-banner').hidden=r.configured;
    $('service-banner').dataset.state=r.health.state;
    $('service-title').textContent=r.health.label;
    $('service-detail').textContent=r.windows.message||(r.windows.installed?'Windows service: '+r.windows.state:'');
    $('last-refresh').textContent='Updated '+new Date().toLocaleTimeString();
    $('logs').textContent=r.logs||'No logs yet.';
    for(const card of cards){
        const state=r.health.streams[card.dataset.operation];
        card.dataset.state=state.state;
        card.querySelector('.stream-status').textContent=state.label;
        card.querySelector('.stream-last').textContent=formatTime(state.last);
        const error=card.querySelector('.stream-error');
        error.textContent=state.code?'Error: '+state.code:'';
        error.hidden=!state.code;
    }
    const qr=r.status?.qrProgress;
    const percent=qr&&qr.total?Math.min(100,Math.round(qr.completed*1000/qr.total)/10):0;
    $('qr-count').textContent=qr?qr.completed.toLocaleString()+' / '+qr.total.toLocaleString()+' completed':'Not yet synchronized';
    $('qr-percent').textContent=qr?percent+'% completed':'—';
    $('qr-progress').value=percent;
    const cmd=r.qrControl||{mode:'paused'},used=r.qrTestUsed||0;
    $('qr-state').textContent=r.windows?.state!=='running'?'Service stopped — last recorded progress':cmd.mode==='paused'?'QR generation paused':cmd.mode==='test'?'Test: '+used+' / '+cmd.limit+' attempted'+(used>=cmd.limit?' — complete':''):r.status?.streams?.qr?.ok===false?'Retrying failed QR records':'QR generation enabled';
    $('qr-keys').textContent=qr?(qr.keySynced||0).toLocaleString()+' / '+(qr.keyTotal||0).toLocaleString()+' keys synced'+(r.status?.streams?.qrKeys?.ok===false?' — retrying':''):'Waiting for status';
    $('qr-pending').textContent=qr?Math.max(0,qr.total-qr.completed).toLocaleString()+' pending':'—';
    controls();
}
async function refresh(){
    if(reading)return;
    reading=true;
    try{render(await window.router.status());}
    catch{
        lastService=null;controls();
        $('service-banner').dataset.state='stale';$('service-title').textContent='Status unavailable';
        $('service-detail').textContent='Unable to read the local router status.';
        for(const card of cards){card.dataset.state='stale';card.querySelector('.stream-status').textContent='Unavailable';}
    }finally{reading=false;}
}
async function init(){
    try{
        const c=await window.router.config();
        for(const [k,v] of Object.entries({...c,...c.database,database:c.database.database})){
            if(form.elements[k]&&!['development','trustLocalCertificate','schemaApproved'].includes(k))form.elements[k].value=v;
        }
        form.elements.development.checked=c.development;
        form.elements.trustLocalCertificate.checked=!!c.trustLocalCertificate;
        mappingVisibility();mappingStatus(c.schemaApproved);
    }catch{say('message','Unable to read saved configuration.');}
    await refresh();
}
form.elements.provider.addEventListener('change',()=>{form.elements.port.value=form.elements.provider.value==='mysql'?3306:1433;if(form.elements.provider.value==='mssql-legacy')form.elements.host.value='localhost';mappingVisibility();mappingStatus(false);});
form.addEventListener('submit',async e=>{
    e.preventDefault();if(savePending)return;savePending=true;$('save').disabled=true;
    say('message','Testing connections…','info');
    const v=Object.fromEntries(new FormData(form));
    try{
        const result=await window.router.save({mappingConfirmed:$('mapping-confirm').checked,queryMode:v.queryMode,trustLocalCertificate:form.elements.trustLocalCertificate.checked,provider:v.provider,qrDirectory:v.qrDirectory,apiUrl:v.apiUrl,apiKey:v.apiKey,development:form.elements.development.checked,database:{host:v.host,port:v.port,database:v.database,user:v.user,password:v.password}});
        mappingStatus(result.schemaApproved);
        say('message',result.provider!=='mysql'&&!result.schemaApproved?'Connections verified and saved. Validate the SQL mappings before starting the service.':'Connections verified. Settings saved. Restart the service to apply.','success');
        form.elements.password.value='';form.elements.apiKey.value='';await refresh();
    }catch(err){say('message',err.message);}
    finally{savePending=false;$('save').disabled=false;}
});
$('open-queries').onclick=async()=>{try{await window.router.openQueries();}catch(err){say('mapping-message',err.message);}};
$('validate-mapping').onclick=async()=>{
    if(savePending)return;
    if(!$('mapping-confirm').checked){say('mapping-message','Confirm DBA approval of the saved mappings first.');return;}
    savePending=true;$('save').disabled=true;$('validate-mapping').disabled=true;
    say('mapping-message','Validating the saved configuration…','info');
    try{await window.router.validateMapping(true);mappingStatus(true);say('mapping-message','Mapping checks passed. You can start the service.','success');}
    catch(err){mappingStatus(false);say('mapping-message',err.message);}
    finally{savePending=false;$('save').disabled=false;$('validate-mapping').disabled=false;$('mapping-confirm').checked=false;await refresh();}
};
for(const action of ['start','stop','restart'])$(action).onclick=async()=>{
    if(actionPending)return;
    actionPending=true;controls();
    say('action-message',action==='restart'?'Restarting the Windows service…':action==='start'?'Starting the Windows service…':'Stopping the Windows service…','info');
    try{
        const result=await window.router.service(action);
        say('action-message','Windows service is '+result.state+'. Synchronization status updates independently.','success');
    }catch(err){say('action-message',err.message);}
    finally{actionPending=false;await refresh();controls();}
};
$('refresh').onclick=refresh;$('logs-refresh').onclick=refresh;
controls();init();setInterval(refresh,5000);




async function qrAction(mode){
    try{const count=Number($('qr-test-count').value);await window.router.qrControl(mode,count);$('qr-control-message').textContent=mode==='paused'?'Generation paused; QR-key retries remain enabled.':mode==='test'?'Test limit saved.':'QR generation enabled.';await refresh();}
    catch(e){$('qr-control-message').textContent=e.message;}
}
$('qr-start').onclick=()=>qrAction('run');$('qr-pause').onclick=()=>qrAction('paused');$('qr-test').onclick=()=>qrAction('test');
