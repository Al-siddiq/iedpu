'use strict';
const $=id=>document.getElementById(id),base=document.documentElement.dataset.baseUrl;
let directory=null,preview=null;
function say(s,t=''){ $('notice').textContent=s;$('notice').className=t; }
async function api(path,method='GET',body){
 const headers={Accept:'application/json'};
 if(body!==undefined){const r=await fetch(new URL('api/v1/auth/csrf',base),{credentials:'same-origin',cache:'no-store'});const j=await r.json();if(!r.ok||!j.success||!j.data?.header||!j.data?.token)throw Error('Security token unavailable.');headers[j.data.header]=j.data.token;headers['Content-Type']='application/json';}
 const r=await fetch(new URL('api/v1/administration/organisation/'+path,base),{method,headers,credentials:'same-origin',cache:'no-store',body:body===undefined?undefined:JSON.stringify(body)});
 const j=await r.json();if(!r.ok||!j.success)throw Error(j.error?.message||'Request denied.');return j.data;
}
function options(el,rows,label){el.replaceChildren(new Option('Select…',''),...rows.map(r=>new Option(r[label],String(r.id))));}
function row(kind,r,values){const tr=document.createElement('tr');for(const value of values){const td=document.createElement('td');td.textContent=value??'—';tr.append(td);}const action=document.createElement('td');if(directory.can_manage){const button=document.createElement('button');button.type='button';button.textContent='Edit';button.addEventListener('click',()=>edit(kind,r));action.append(button);}tr.append(action);$(kind+'-list').append(tr);}
function edit(kind,r){const form=$(kind);form.reset();for(const [k,v] of Object.entries(r))if(form.elements[k])form.elements[k].value=v??'';form.elements.reason.value='';if(kind==='zones')form.elements.approval_reference.value='';form.scrollIntoView();}
const eligible=r=>r.coverage_status==='active'&&Number(r.state_active)===1&&r.zone_status==='active'&&Number(r.is_project_scope)===1&&r.effective_from<=directory.today&&(!r.effective_to||r.effective_to>=directory.today)&&r.approved_by_user_id!=null&&!!r.approval_reference;
async function load(){
 directory=await api('data');document.querySelectorAll('.write-form').forEach(el=>el.hidden=!directory.can_manage);
 options($('coverage').elements.zone_id,directory.zones.filter(z=>Number(z.is_project_scope)===1),'zone_name');options($('coverage').elements.state_id,directory.states,'state_name');
 for(const k of ['zones','states','coverage'])$(k+'-list').replaceChildren();
 for(const z of directory.zones)row('zones',z,[z.zone_name,z.zone_code,Number(z.is_project_scope)?'Project':'Reference',z.status]);
 for(const s of directory.states)row('states',s,[s.state_name,s.state_code,s.geo_type,Number(s.is_active)?'Active':'Inactive']);
 for(const c of directory.coverage)row('coverage',c,[c.state_name,c.zone_name,c.coverage_status+' / '+(eligible(c)?'Eligible':'Unavailable'),c.effective_from+' – '+(c.effective_to||'Open'),c.branch_count,c.approval_reference]);
 const active=directory.coverage.filter(eligible);$('summary').textContent=active.filter(c=>c.geo_type==='state').length+' of 19 states currently covered; FCT '+(active.some(c=>c.geo_type==='fct')?'covered':'not covered')+'. '+directory.states.filter(s=>!active.some(c=>String(c.state_id)===String(s.id))).length+' reference areas without current coverage.';
 say(directory.can_manage?'Directory loaded.':'Read-only access.','success');
}
for(const k of ['zones','states','coverage']){const form=$(k);form.addEventListener('reset',()=>{form.elements.id.value='';});form.addEventListener('submit',async e=>{e.preventDefault();const b=form.querySelector('[type=submit]');if(b.disabled)return;b.disabled=true;try{const d=Object.fromEntries(new FormData(form)),id=d.id;delete d.id;await api(k+(id?'/'+id:''),id?'PUT':'POST',d);form.reset();await load();say('Record saved.','success');}catch(x){say(x.message,'error');}finally{b.disabled=false;}});}
const imp=$('import-form');function clearPreview(){preview=null;$('confirm-import').disabled=true;$('preview-output').textContent='';}imp.addEventListener('input',clearPreview);
$('preview').addEventListener('click',()=>{clearPreview();try{const rows=imp.elements.rows.value.trim().split(/\r?\n/).filter(x=>x.trim()).map(line=>{const parts=line.split(',').map(x=>x.trim());if(parts.length!==3||!parts[0]||!parts[1]||!['state','fct'].includes(parts[2]))throw Error('Each line must be code,name,state or fct.');return {state_code:parts[0],state_name:parts[1],geo_type:parts[2],is_active:1};});if(!rows.length||rows.length>37)throw Error('Import 1–37 reference records.');const codes=new Set(),names=new Set();for(const r of rows){const c=r.state_code.toLowerCase(),n=r.state_name.toLowerCase();if(codes.has(c)||names.has(n)||directory.states.some(s=>s.state_code.toLowerCase()===c||s.state_name.toLowerCase()===n))throw Error('Duplicate reference: '+r.state_name);codes.add(c);names.add(n);}preview=rows;$('preview-output').textContent=rows.map(r=>r.state_code+' — '+r.state_name+' ('+r.geo_type+')').join('\n');$('confirm-import').disabled=false;}catch(e){say(e.message,'error');}});
imp.addEventListener('submit',async e=>{e.preventDefault();if(!preview)return;const b=$('confirm-import');b.disabled=true;try{await api('import','POST',{rows:preview,reason:imp.elements.reason.value});imp.reset();clearPreview();await load();say('References imported; coverage unchanged.','success');}catch(x){say(x.message,'error');b.disabled=false;}});
load().catch(e=>say(e.message,'error'));
