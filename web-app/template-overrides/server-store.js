/* Server-authoritative adapter for existing template. Bootstrap synchronously for legacy renderers. */
window.ANH=(()=>{
 const area=document.body.dataset.area||'public', page=document.body.dataset.page||'';
 const base=area==='patient'||area==='admin'?'../api/v1/index.php':'api/v1/index.php';
 function api(op,body){const x=new XMLHttpRequest();x.open(body===undefined?'GET':'POST',base+'?op='+encodeURIComponent(op)+'&area='+area,false);if(body!==undefined){x.setRequestHeader('Content-Type','application/json');x.setRequestHeader('X-CSRF-Token',data.csrf);}x.send(body===undefined?null:JSON.stringify(body));let r;try{r=JSON.parse(x.responseText)}catch{throw Error('Service unavailable. Please retry.')};if(!r.success)throw Error(r.error?.message||'Request failed');return r.data;}
 let raw;try{raw=api('state')}catch(e){document.addEventListener('DOMContentLoaded',()=>{document.body.insertAdjacentHTML('afterbegin','<div role="alert" style="padding:16px;color:#a00">Service unavailable. Please retry later.</div>')});raw={patients:[],doctors:[],appointments:[],tokens:[],router:[],authenticated:false};}
 const key='anh-booking-draft';let draft=null;try{draft=JSON.parse(sessionStorage.getItem(key)||'null')}catch{}
 const data={...raw,draft,notifications:[],widgets:raw.widgets||{},content:raw.content||{},settings:{},menus:raw.menus||null};
 if((area==='patient'&&!['login','register','otp'].includes(page)||area==='admin'&&page!=='login')&&!data.authenticated){location.replace('login.html');throw Error('Authentication required');}
 const date=(offset=0)=>{const p=Object.fromEntries(new Intl.DateTimeFormat('en-CA',{timeZone:'Asia/Kolkata',year:'numeric',month:'2-digit',day:'2-digit'}).formatToParts(new Date()).map(x=>[x.type,x.value]));const d=new Date(p.year+'-'+p.month+'-'+p.day+'T12:00:00Z');d.setUTCDate(d.getUTCDate()+offset);return d.toISOString().slice(0,10)};
 const dayGap=(a,b)=>Math.round((new Date(a+'T12:00:00Z')-new Date(b+'T12:00:00Z'))/86400000);
 const getPatient=id=>data.patients.find(p=>p.id===id),getDoctor=id=>data.doctors.find(d=>d.id===id);
 const quote=(p,d,day)=>{const a=data.appointments.find(a=>a.patient===p&&a.doctor===d&&a.amount>0&&a.payment==='Paid'&&['Completed','Confirmed'].includes(a.status)&&dayGap(day,a.date)>=0&&dayGap(day,a.date)<5);return{amount:a?0:getDoctor(d)?.fee||0,origin:a?.id||null}};
 const available=(d,day)=>!!getDoctor(d)?.active&&[date(),date(1)].includes(day)&&!getDoctor(d).off?.some(o=>o.date===day);
 const duplicate=(p,d,day)=>data.appointments.some(a=>a.patient===p&&a.doctor===d&&a.date===day&&!['Cancelled','Completed'].includes(a.status));
 const save=()=>sessionStorage.setItem(key,JSON.stringify(data.draft));
 const book=(d)=>{const a=api('book',d);data.appointments.unshift(a);data.draft=null;save();return a};
 const notify=()=>{};
 const sync=()=>{throw Error('Only the clinic router can assign tokens.')};
 document.addEventListener('click',e=>{const a=e.target.closest('[data-action="logout"],a[href$="logout.html"]');if(a){e.preventDefault();e.stopImmediatePropagation();try{api('logout',{});sessionStorage.removeItem(key);location.href='login.html'}catch(err){alert(err.message)}}},true);
 return{data,api,date,dayGap,getPatient,getDoctor,quote,available,duplicate,save,book,notify,sync,key};
})();
