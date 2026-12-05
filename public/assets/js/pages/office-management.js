'use strict';
const base=document.documentElement.dataset.baseUrl;
const $=id=>document.getElementById(id);
const office=$('office-form'), term=$('term-form'), close=$('close-form');
let records=[],zones=[],branches=[],selected=null,page=1;
const url=p=>new URL(p,base);
function say(message,type=''){ $('notice').textContent=message;$('notice').className=type; }
async function api(path,method='GET',body){
 const headers={Accept:'application/json'};
 if(body!==undefined){
  const r=await fetch(url('api/v1/auth/csrf'),{credentials:'same-origin',cache:'no-store'});
  const t=await r.json();if(!r.ok||!t.success||!t.data?.header||!t.data?.token)throw Error('Security token unavailable.');
  headers[t.data.header]=t.data.token;headers['Content-Type']='application/json';
 }
 const r=await fetch(url('api/v1/administration/offices'+path),{method,headers,credentials:'same-origin',cache:'no-store',body:body===undefined?undefined:JSON.stringify(body)});
 const j=await r.json();if(!r.ok||!j.success)throw Error(j.error?.message||'Request denied.');return j.data;
}
function options(el,rows,label){el.replaceChildren(new Option('Select…',''),...rows.map(x=>new Option(x[label],String(x.id))));}
function row(container,values,buttons=[]){
 const tr=document.createElement('tr');for(const value of values){const td=document.createElement('td');td.textContent=value??'—';tr.append(td);}
 const action=document.createElement('td');for(const [label,fn] of buttons){const b=document.createElement('button');b.type='button';b.textContent=label;b.addEventListener('click',()=>Promise.resolve().then(fn).catch(e=>say(e.message,'error')));action.append(b);}tr.append(action);container.append(tr);
}
function scope(){const o=records.find(x=>String(x.id)===term.elements.office_id.value);const branch=o?.organisational_level==='branch';options(term.elements.branch_id,branches.filter(x=>String(x.zone_id)===term.elements.zone_id.value),'branch_name');term.elements.branch_id.disabled=!branch;term.elements.branch_id.required=branch;}
term.elements.office_id.addEventListener('change',scope);term.elements.zone_id.addEventListener('change',scope);
office.addEventListener('reset',()=>{setTimeout(()=>{office.elements.id.value='';office.elements.office_code.readOnly=false;office.elements.organisational_level.disabled=false;$('office-heading').textContent='Add office type';},0);});
function edit(o){for(const [k,v] of Object.entries(o))if(office.elements[k])office.elements[k].value=v??'';office.elements.reason.value='';office.elements.office_code.readOnly=true;office.elements.organisational_level.disabled=true;$('office-heading').textContent='Edit office type';office.scrollIntoView();}
async function load(){
 const d=await api('/data');records=d.offices;zones=d.zones;branches=d.branches;
 options(term.elements.office_id,records.filter(x=>Number(x.is_active)===1&&x.organisational_level!=='national'),'office_name');
 options(term.elements.zone_id,zones,'zone_name');scope();$('offices').replaceChildren();
 for(const o of records)row($('offices'),[o.office_name+' ('+o.office_code+')',o.organisational_level,Number(o.is_active)?'Active':'Inactive'],[['Edit',()=>edit(o)],['Terms',()=>history(o,1)]]);
 if(!records.length)say('No office types yet. Add an approved office type.');else say('Office directory loaded.','success');
}
async function history(o,p){
 const d=await api('/'+o.id+'/terms?page='+p);selected=o;page=p;$('history-heading').textContent='Term history: '+o.office_name;$('terms').replaceChildren();
 for(const t of d.items)row($('terms'),[t.holder_name_snapshot,[t.zone_name,t.branch_name].filter(Boolean).join(' / '),t.term_start_date+' – '+(t.term_end_date??'Open'),t.assignment_status],['current','suspended'].includes(t.assignment_status)?[['Close',()=>{close.reset();close.elements.id.value=t.id;$('close-panel').hidden=false;close.scrollIntoView();}]]:[]);
 if(!d.items.length)row($('terms'),['No terms recorded.','','','']);
 $('previous').disabled=p<=1;$('next').disabled=!d.has_more;
}
$('previous').addEventListener('click',()=>history(selected,page-1).catch(e=>say(e.message,'error')));
$('next').addEventListener('click',()=>history(selected,page+1).catch(e=>say(e.message,'error')));
function submit(form,fn){form.addEventListener('submit',async e=>{e.preventDefault();const button=form.querySelector('[type=submit]');if(button.disabled)return;button.disabled=true;try{await fn(Object.fromEntries(new FormData(form)));}catch(x){say(x.message,'error');}finally{button.disabled=false;}});}
submit(office,async d=>{const id=d.id;delete d.id;d.organisational_level=office.elements.organisational_level.value;await api(id?'/'+id:'',id?'PUT':'POST',d);office.reset();await load();say('Office saved.','success');});
submit(term,async d=>{d.branch_id=d.branch_id||null;await api('/terms','POST',d);const o=records.find(x=>String(x.id)===d.office_id);term.reset();scope();await history(o,1);say('Term recorded. No login or role was created.','success');});
submit(close,async d=>{const id=d.id;delete d.id;await api('/terms/'+id+'/close','POST',d);$('close-panel').hidden=true;await history(selected,page);say('Term closed. History retained.','success');});
load().catch(e=>say(e.message,'error'));
