'use strict';
const $=id=>document.getElementById(id),base=document.documentElement.dataset.baseUrl;
let data;
const notice=$('notice-form'),form=$('form-form'),transition=$('transition-form');
function say(s,t=''){ $('notice').textContent=s;$('notice').className=t; }
async function api(path,method='GET',body){
 const headers={Accept:'application/json'};
 if(body!==undefined){const r=await fetch(new URL('api/v1/auth/csrf',base),{credentials:'same-origin',cache:'no-store'}),j=await r.json();if(!r.ok||!j.success||!j.data?.header||!j.data?.token)throw Error('Security token unavailable.');headers[j.data.header]=j.data.token;headers['Content-Type']='application/json';}
 const r=await fetch(new URL('api/v1/administration/registration-configuration/'+path,base),{method,headers,credentials:'same-origin',cache:'no-store',body:body===undefined?undefined:JSON.stringify(body)}),j=await r.json();if(!r.ok||!j.success)throw Error(j.error?.message||'Request denied.');return j.data;
}
function el(tag,text){const x=document.createElement(tag);if(text!==undefined)x.textContent=text;return x;}
function button(label,fn){const b=el('button',label);b.type='button';b.addEventListener('click',fn);return b;}
function buildRules(saved=[]){
 $('rules').replaceChildren();
 const prior=new Map(saved.map(r=>[r.field_code,r]));
 const max=Math.max(0,...saved.map(r=>Number(r.sequence_number)));let next=max+1;
 for(const [i,c] of data.catalogue.entries()){
  const r=prior.get(c.field_code),tr=el('tr');tr.dataset.code=c.field_code;
  tr.append(el('td',c.field_code+' ('+c.data_type+')'));
  const label=el('input');label.value=r?.field_label??c.field_label;label.maxLength=160;label.required=true;label.dataset.rule='field_label';label.setAttribute('aria-label',c.field_code+' label');
  let td=el('td');td.append(label);tr.append(td);
  for(const k of ['is_active','is_required','counts_for_completeness']){
   const x=el('input');x.type='checkbox';x.dataset.rule=k;x.checked=r?Number(r[k])===1:c.mandatory;
   if(c.mandatory&&k!=='counts_for_completeness'){x.checked=true;x.disabled=true;}
   if(c.optional_consent_type&&k!=='is_active'){x.checked=false;x.disabled=true;}
   x.setAttribute('aria-label',c.field_code+' '+k);td=el('td');td.append(x);tr.append(td);
  }
  const order=el('input');order.type='number';order.min=1;order.max=65535;order.required=true;order.value=r?.sequence_number??(saved.length?next++:i+1);order.dataset.rule='sequence_number';order.setAttribute('aria-label',c.field_code+' order');td=el('td');td.append(order);tr.append(td);
  const active=tr.querySelector('[data-rule=is_active]'),required=tr.querySelector('[data-rule=is_required]'),complete=tr.querySelector('[data-rule=counts_for_completeness]');
  active.addEventListener('change',()=>{if(!active.checked){required.checked=false;complete.checked=false;}});
  for(const x of [required,complete])x.addEventListener('change',()=>{if(x.checked)active.checked=true;});
  $('rules').append(tr);
 }
}
function collect(){return [...$('rules').rows].map(tr=>{const r={field_code:tr.dataset.code};for(const x of tr.querySelectorAll('[data-rule]'))r[x.dataset.rule]=x.type==='checkbox'?Number(x.checked):x.value;return r;});}
function edit(kind,r){const target=kind==='notice'?notice:form;target.reset();for(const [k,v] of Object.entries(r))if(target.elements[k])target.elements[k].value=v??'';target.elements.reason.value='';if(kind==='form')buildRules(data.rules.filter(x=>String(x.form_version_id)===String(r.id)));target.scrollIntoView();}
function detail(kind,r){$('detail').hidden=false;$('detail-title').textContent=r.title+' ('+r.version_code+')';const rules=data.rules.filter(x=>String(x.form_version_id)===String(r.id)&&Number(x.is_active)===1);$('detail-content').textContent=kind==='notice'?r.notice_text+'\n\nOptional consent: '+(r.professional_consent_text||'None'):rules.map(x=>x.sequence_number+'. '+x.field_label+' — '+x.data_type+(Number(x.is_required)?' (required)':' (optional)')).join('\n');$('detail').scrollIntoView();}
function promptTransition(kind,r,a){transition.reset();transition.elements.id.value=r.id;transition.elements.kind.value=kind;transition.elements.action.value=a;$('transition-title').textContent=a+' '+r.version_code;$('reference-label').hidden=a!=='approve';transition.elements.approval_reference.required=a==='approve';$('transition-panel').hidden=false;transition.scrollIntoView();}
function render(kind,rows){const out=$(kind==='notice'?'notices':'forms');out.replaceChildren();let prefix=kind==='notice'?'privacy':'registration';for(const r of rows){const status=r[kind==='notice'?'notice_status':'form_status'],div=el('div');div.className='history-item';div.append(el('h3',r.title+' — '+r.version_code),el('p',status+(r.reviewed_at?' · reviewed':'')+(r.approval_reference?' · '+r.approval_reference:'')),button('View',()=>detail(kind,r)));
 if(data.permissions[prefix+'.manage']&&status==='draft'){div.append(button('Edit draft',()=>edit(kind,r)),button('Mark reviewed',()=>promptTransition(kind,r,'review')));}
 if(data.permissions[prefix+'.approve']&&status==='draft'&&r.reviewed_at)div.append(button('Approve',()=>promptTransition(kind,r,'approve')));
 if(kind==='form'&&status==='approved'&&data.permissions['registration.approve']&&data.permissions['privacy.approve'])div.append(button('Activate for development',()=>promptTransition(kind,r,'activate')));
 if(data.permissions[prefix+'.approve']&&['approved','active'].includes(status))div.append(button('Retire',()=>promptTransition(kind,r,'retire')));
 out.append(div);}if(!rows.length)out.append(el('p','No versions yet.'));}
async function load(){data=await api('data');notice.hidden=!data.permissions['privacy.manage'];form.hidden=!data.permissions['registration.manage'];form.elements.privacy_notice_version_id.replaceChildren(new Option('Select notice',''),...data.notices.filter(r=>r.notice_status!=='retired').map(r=>new Option(r.title+' ('+r.notice_status+')',r.id)));buildRules();render('notice',data.notices);render('form',data.forms);say('Configuration loaded. Live registration remains disabled.','success');}
for(const target of [notice,form])target.addEventListener('reset',()=>{target.elements.id.value='';if(target===form&&data)buildRules();});
function submit(target,handler){target.addEventListener('submit',async e=>{e.preventDefault();const b=target.querySelector('[type=submit]');if(b.disabled)return;b.disabled=true;try{await handler(Object.fromEntries(new FormData(target)));}catch(x){say(x.message,'error');}finally{b.disabled=false;}});}
submit(notice,async d=>{const id=d.id;delete d.id;await api('notice'+(id?'/'+id:''),id?'PUT':'POST',d);notice.reset();await load();say('Notice draft saved.','success');});
submit(form,async d=>{const id=d.id;delete d.id;d.rules=collect();await api('form'+(id?'/'+id:''),id?'PUT':'POST',d);form.reset();await load();say('Form draft saved.','success');});
submit(transition,async d=>{const {kind,id,...body}=d;await api(kind+'/'+id+'/transition','POST',body);$('transition-panel').hidden=true;await load();say('Version status updated.','success');});
$('cancel').addEventListener('click',()=>$('transition-panel').hidden=true);load().catch(e=>say(e.message,'error'));
