const $=id=>document.getElementById(id),form=$('settings'),message=$('message');
async function refresh(){try{const r=await window.router.status();$('status').textContent=r.windows+'\n'+JSON.stringify(r.status,null,2);$('logs').textContent=r.logs||'No logs yet.'}catch{message.textContent='Unable to read service status.'}}
async function init(){const c=await window.router.config();for(const [k,v] of Object.entries({...c,...c.database,database:c.database.database})){if(form.elements[k]&&k!=='development')form.elements[k].value=v;}form.elements.development.checked=c.development;refresh();}
form.addEventListener('submit',async e=>{e.preventDefault();const v=Object.fromEntries(new FormData(form));try{await window.router.save({provider:v.provider,apiUrl:v.apiUrl,apiKey:v.apiKey,development:form.elements.development.checked,database:{host:v.host,port:v.port,database:v.database,user:v.user,password:v.password}});message.textContent='Connections verified. Settings saved. Restart service to apply.';form.elements.password.value='';form.elements.apiKey.value='';}catch(err){message.textContent=err.message;}});
for(const action of ['start','stop'])$(action).onclick=async()=>{try{await window.router.service(action);refresh()}catch(err){message.textContent=err.message;}};
$('refresh').onclick=refresh;init();setInterval(refresh,5000);

