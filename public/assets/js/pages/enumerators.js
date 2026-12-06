'use strict';
const $=id=>document.getElementById(id),base=document.documentElement.dataset.baseUrl;
const profile=$('profile-form'),allocate=$('allocate-form'),status=$('status-form');
function say(s,t=''){ $('notice').textContent=s;$('notice').className=t; }
async function api(path,method='GET',body){
 const headers={Accept:'application/json'};
 if(body!==undefined){const r=await fetch(new URL('api/v1/auth/csrf',base),{credentials:'same-origin',cache:'no-store'});const j=await r.json();if(!r.ok||!j.success||!j.data?.header||!j.data?.token)throw Error('Security token unavailable.');headers[j.data.header]=j.data.token;headers['Content-Type']='application/json';}
 const r=await fetch(new URL('api/v1/administration/enumerators/'+path,base),{method,headers,credentials:'same-origin',cache:'no-store',body:body===undefined?undefined:JSON.stringify(body)});
 const j=await r.json();if(!r.ok||!j.success)throw Error(j.error?.message||'Request denied.');return j.data;
}
function options(el,rows,label){el.replaceChildren(new Option('Select…',''),...rows.map(r=>new Option(r[label],String(r.id))));}
function row(container,values,actions=[]){const tr=document.createElement('tr');for(const v of values){const td=document.createElement('td');td.textContent=v??'—';tr.append(td);}if(actions.length||container.id==='assignments'){const td=document.createElement('td');for(const [label,fn] of actions){const b=document.createElement('button');b.type='button';b.textContent=label;b.addEventListener('click',fn);td.append(b);}tr.append(td);}container.append(tr);}
function local(v){if(!v)return '—';const date=new Date(v.replace(' ','T').replace(/\.\d+$/,'')+'Z');return Number.isNaN(date.valueOf())?'—':date.toLocaleString('en-GB',{timeZone:'Africa/Lagos'});}
function openStatus(a,s){status.reset();status.elements.id.value=a.id;status.elements.status.value=s;$('status-title').textContent=(s==='revoked'?'Revoke':'Suspend')+' allocation '+a.id;$('status-panel').hidden=false;status.scrollIntoView();}
async function load(){const d=await api('data');options(allocate.elements.role_id,d.roles,'role_name');options(allocate.elements.branch_id,d.branches,'branch_name');$('profiles').replaceChildren();$('assignments').replaceChildren();for(const r of d.roles)row($('profiles'),[r.role_code,r.role_name]);for(const a of d.assignments){let actions=[];if(a.assignment_status==='active')actions.push(['Suspend',()=>openStatus(a,'suspended')]);if(['active','suspended'].includes(a.assignment_status))actions.push(['Revoke',()=>openStatus(a,'revoked')]);row($('assignments'),[a.user_id,a.role_name,a.branch_name,local(a.starts_at)+' – '+local(a.expires_at),a.effective_status,a.assignment_reason],actions);}say('Enumerator directory loaded.','success');}
function submit(form,fn){form.addEventListener('submit',async e=>{e.preventDefault();const b=form.querySelector('[type=submit]');if(b.disabled)return;b.disabled=true;try{await fn(Object.fromEntries(new FormData(form)));}catch(err){say(err.message,'error');}finally{b.disabled=false;}});}
submit(profile,async d=>{await api('profiles','POST',d);profile.reset();await load();say('Profile created.','success');});
submit(allocate,async d=>{await api('allocations','POST',d);allocate.reset();await load();say('Enumerator allocated. The account must complete MFA on sign-in.','success');});
submit(status,async d=>{const id=d.id;delete d.id;await api('allocations/'+id+'/status','POST',d);$('status-panel').hidden=true;await load();say('Allocation updated.','success');});
$('cancel').addEventListener('click',()=>$('status-panel').hidden=true);load().catch(e=>say(e.message,'error'));
