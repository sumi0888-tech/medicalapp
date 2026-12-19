const $=id=>document.getElementById(id),form=$('settings');
const cards=Array.from(document.querySelectorAll('[data-operation]'));
let reading=false,actionPending=false,savePending=false,lastService=null;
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
    $('provider-label').textContent=r.provider==='mssql'?'SQL Server':r.provider==='mysql'?'MySQL':'Not configured';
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
            if(form.elements[k]&&k!=='development')form.elements[k].value=v;
        }
        form.elements.development.checked=c.development;
    }catch{say('message','Unable to read saved configuration.');}
    await refresh();
}
form.elements.provider.addEventListener('change',()=>{form.elements.port.value=form.elements.provider.value==='mssql'?1433:3306;});
form.addEventListener('submit',async e=>{
    e.preventDefault();if(savePending)return;savePending=true;$('save').disabled=true;
    say('message','Testing connections…','info');
    const v=Object.fromEntries(new FormData(form));
    try{
        await window.router.save({provider:v.provider,apiUrl:v.apiUrl,apiKey:v.apiKey,development:form.elements.development.checked,database:{host:v.host,port:v.port,database:v.database,user:v.user,password:v.password}});
        say('message','Connections verified. Settings saved. Restart the service to apply.','success');
        form.elements.password.value='';form.elements.apiKey.value='';await refresh();
    }catch(err){say('message',err.message);}
    finally{savePending=false;$('save').disabled=false;}
});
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
