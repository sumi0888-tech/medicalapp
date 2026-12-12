/* Shared UI helpers. No real API, OTP, payment or credentials are used. */
window.UI = (()=>{
 const esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
 const money=v=>'₹'+Number(v||0).toLocaleString('en-IN');
 const date=v=>v?new Date(v+'T12:00:00Z').toLocaleDateString('en-IN',{day:'numeric',month:'short',year:'numeric'}):'Pending';
 const badge=(t)=>{let c=['Confirmed','Completed','Paid','Synced','Refunded','Not Required'].includes(t)?'success':['Failed','Cancelled'].includes(t)?'danger':'warning';return `<span class="badge ${c}">${esc(t)}</span>`};
 const link=(u,t,c='')=>`<a class="${c}" href="${esc(u)}">${t}</a>`;
 const details=rows=>'<dl class="detail-list">'+rows.map(([k,v])=>`<div><dt>${esc(k)}</dt><dd>${v}</dd></div>`).join('')+'</dl>';
 const table=(heads,rows,empty='No records found.')=>rows.length?'<div class="tablewrap"><table><thead><tr>'+heads.map(h=>'<th scope="col">'+esc(h)+'</th>').join('')+'</tr></thead><tbody>'+rows.map(r=>'<tr>'+r.map(c=>'<td>'+c+'</td>').join('')+'</tr>').join('')+'</tbody></table></div>':`<div class="empty-state">${esc(empty)}</div>`;
 const toast=message=>{const el=document.getElementById('toast');el.textContent=message;el.classList.add('show');clearTimeout(window.toastTimer);window.toastTimer=setTimeout(()=>el.classList.remove('show'),4000)};
 const modal=(title,body)=>{document.querySelector('#dialog-content').innerHTML='<h2>'+esc(title)+'</h2>'+body;document.querySelector('#app-dialog').showModal()};
 const error=(f,msg)=>{let el=f.querySelector('.form-status');if(!el){el=document.createElement('p');el.className='form-status';el.setAttribute('role','alert');f.append(el)}el.textContent=msg;el.classList.add('form-error');el.scrollIntoView({block:'nearest'})};
 const set=(id,html)=>{const el=document.getElementById(id);if(el)el.innerHTML=html};
 const patient=id=>esc(ANH.getPatient(id)?.name||'Unknown patient'),doctor=id=>esc(ANH.getDoctor(id)?.name||'Unknown physician');
 const action=(name,label,extra='',cls='secondary')=>`<button type="button" class="btn ${cls}" data-action="${name}" ${extra}>${label}</button>`;
 const appointmentRows=(items,prefix='')=>items.map(a=>[link(prefix+'appointment-details.html?id='+a.id,`<strong>${esc(a.id)}</strong>`),patient(a.patient)+'<br><span class="sub">'+doctor(a.doctor)+'</span>',date(a.date),badge(a.status),a.token?String(a.token):'Pending',badge(a.payment),link(prefix+'appointment-details.html?id='+a.id,'Details →')]);
 document.addEventListener('click',e=>{const b=e.target.closest('[data-action]');if(!b)return;const action=b.dataset.action;if(action==='print')window.print();if(action==='close-dialog')document.querySelector('#app-dialog').close();if(action==='demo-toast')toast('Demo action completed.');if(action==='demo-dialog')modal('Shared dialog','<p>This reusable dialog is ready for confirmation and detail screens.</p>');if(action==='reset-demo')modal('Reset demo data?','<p>Restore the sample patients, appointments and CMS edits in this browser session.</p>'+UI.action('confirm-reset','Reset demo','','danger'));if(action==='confirm-reset'){sessionStorage.removeItem(ANH.key);sessionStorage.removeItem('anh-auth-flow');location.reload()}});
 document.querySelector('.menu')?.addEventListener('click',e=>{const menu=document.querySelector('#main-menu');const open=menu.classList.toggle('open');e.currentTarget.setAttribute('aria-expanded',String(open))});
 window.addEventListener('demo-storage-error',()=>toast('Session storage unavailable. Changes may not persist between pages.'));
 // These CMS bindings demonstrate the future generated HTML segment content.
 document.querySelectorAll('[data-content]').forEach(el=>{const key=el.dataset.content;const value=ANH.data.widgets[key];if(value)el.textContent=value});
 const current=ANH.getPatient(ANH.data.activePatient);document.querySelectorAll('[data-patient-identity]').forEach(el=>{el.innerHTML='<strong>'+esc(current?.name||'Patient')+'</strong><small>'+esc(current?.registration||'Registration pending')+'</small>'});
 const menuConfig=ANH.data.menus;if(menuConfig)document.querySelectorAll('#main-menu a').forEach(a=>{const row=menuConfig.find(x=>x.path===a.getAttribute('href')?.split('/').pop());if(row){a.textContent=row.label;a.hidden=!row.visible}});
 document.querySelector('form[data-form="component-demo"]')?.addEventListener('submit',e=>{e.preventDefault();toast('Shared form validated.')});
 return {esc,money,date,badge,link,details,table,toast,modal,error,set,patient,doctor,action,appointmentRows};
})();
