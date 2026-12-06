'use strict';
const $=id=>document.getElementById(id),base=document.documentElement.dataset.baseUrl,assisted=document.documentElement.dataset.channel==='assisted',root=assisted?'enumerator/registration/':'registration/';
let config,key,pending=null;
const form=$('registration-form'),consent=$('professional-consent');
function say(s,t=''){ $('notice').textContent=s;$('notice').className=t; }
function newKey(){return Array.from(crypto.getRandomValues(new Uint8Array(32)),x=>x.toString(16).padStart(2,'0')).join('');}
async function api(path,method='GET',body){
 const headers={Accept:'application/json'};
 if(body!==undefined){const r=await fetch(new URL('api/v1/auth/csrf',base),{credentials:'same-origin',cache:'no-store'}),j=await r.json();if(!r.ok||!j.success||!j.data?.header||!j.data?.token)throw Error('Security token unavailable.');headers[j.data.header]=j.data.token;headers['Content-Type']='application/json';}
 const r=await fetch(new URL('api/v1/'+root+path,base),{method,headers,credentials:'same-origin',cache:'no-store',body:body===undefined?undefined:JSON.stringify(body)}),j=await r.json();if(!r.ok||!j.success){const e=Error(j.error?.message||'Request failed.');e.definitive=r.status===422||r.status===401||r.status===403;throw e;}return j.data;
}
function field(r){
 const label=document.createElement('label');label.textContent=r.field_label+(r.is_required?' *':'');let x;
 if(['branch','state','ancestral_area'].includes(r.data_type)){
 x=document.createElement('select');const list=r.data_type==='branch'?config.branches:r.data_type==='state'?config.states:config.ancestral_areas,display=r.data_type==='branch'?'branch_name':r.data_type==='state'?'state_name':'area_name';
 x.append(new Option('Select…',''),...list.map(a=>new Option(a[display],a.id)));
 }else if(r.data_type==='text'&&r.max_length>500){x=document.createElement('textarea');x.maxLength=r.max_length;}
 else{x=document.createElement('input');x.type={confirmation:'checkbox',phone:'tel',email:'email',date:'date'}[r.data_type]||'text';if(r.max_length)x.maxLength=r.max_length;}
 x.name=r.field_code;x.required=Boolean(r.is_required);x.autocomplete='off';label.append(x);return label;
}
function updateConsent(){const enabled=consent.checked;$('professional-fields').hidden=!enabled;for(const x of $('professional-fields').querySelectorAll('input,select,textarea')){x.disabled=!enabled;if(!enabled)x.value='';}}
consent.addEventListener('change',updateConsent);
async function load(){config=await api('form');key=newKey();pending=null;form.reset();$('receipt').hidden=true;form.hidden=true;$('basic-fields').replaceChildren();$('professional-fields').replaceChildren();$('form-title').textContent=config.form_title;$('notice-title').textContent=config.notice_title;$('notice-text').textContent=config.notice_text;$('consent-text').textContent=config.professional_consent_text||'';
 for(const r of config.rules)$(r.optional_consent_type?'professional-fields':'basic-fields').append(field(r));
 $('professional-panel').hidden=!config.rules.some(r=>r.optional_consent_type);updateConsent();
 if(!config.branches.length){say('No eligible branch is currently available.','error');return;}
 form.hidden=false;for(const x of form.elements)x.disabled=false;updateConsent();say('Ready. Enter fictitious details only.','success');}
form.addEventListener('submit',async e=>{e.preventDefault();const b=form.querySelector('[type=submit]');if(b.disabled)return;b.disabled=true;try{
 if(!pending){const fields={};for(const r of config.rules){const x=form.elements[r.field_code];if(x.disabled)continue;if(x.type==='checkbox')fields[r.field_code]=x.checked;else if(x.value!=='')fields[r.field_code]=x.value;}
 pending={request_key:key,form_id:config.form_id,notice_id:config.notice_id,acknowledged:$('acknowledged').checked,professional_consent:consent.checked,fields};}
 const d=await api('submit','POST',pending);pending=null;form.reset();form.hidden=true;$('reference').textContent=d.reference;$('receipt').hidden=false;say('Submission received.','success');
 }catch(x){if(x.definitive){pending=null;for(const v of form.elements)v.disabled=false;updateConsent();say(x.message,'error');}else{for(const v of form.elements)if(v!==b)v.disabled=true;say(x.message+' Retry the same submission; do not reload.','error');}}finally{b.disabled=false;}});
$('another').addEventListener('click',()=>load().catch(e=>say(e.message,'error')));load().catch(e=>say(e.message,'error'));
