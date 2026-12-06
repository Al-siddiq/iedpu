'use strict';
const $=id=>document.getElementById(id),base=document.documentElement.dataset.baseUrl;
const assisted=document.documentElement.dataset.channel==='assisted',root=assisted?'enumerator/registration/':'registration/';
const form=$('registration-form'),consent=$('professional-consent'),ack=$('acknowledged');
const sections=[...form.querySelectorAll('[data-step]')],markers=[...form.querySelectorAll('.registration-steps li')];
const back=$('back'),next=$('next'),submit=$('submit-registration'),retry=$('retry-load');
let config,key,pending=null,step=0,busy=false,uncertain=false;
function say(s,t=''){ $('notice').textContent=s;$('notice').className=t; }
function feedback(message=''){const box=$('step-feedback');box.textContent=message;box.hidden=!message;}
function newKey(){return Array.from(crypto.getRandomValues(new Uint8Array(32)),x=>x.toString(16).padStart(2,'0')).join('');}
async function api(path,method='GET',body){
 const headers={Accept:'application/json'};
 if(body!==undefined){const r=await fetch(new URL('api/v1/auth/csrf',base),{credentials:'same-origin',cache:'no-store'}),j=await r.json();if(!r.ok||!j.success||!j.data?.header||!j.data?.token)throw Error('Security token unavailable.');headers[j.data.header]=j.data.token;headers['Content-Type']='application/json';}
 const r=await fetch(new URL('api/v1/'+root+path,base),{method,headers,credentials:'same-origin',cache:'no-store',body:body===undefined?undefined:JSON.stringify(body)}),j=await r.json();if(!r.ok||!j.success){const e=Error(j.error?.message||'Request failed.');e.definitive=r.status===422||r.status===401||r.status===403;throw e;}return j.data;
}

function field(r){
 const label=document.createElement('label'),caption=document.createElement('span');caption.textContent=r.field_label+(r.is_required?' *':'');let x;
 if(['branch','state','ancestral_area'].includes(r.data_type)){
  x=document.createElement('select');
  const list=r.data_type==='branch'?config.branches:r.data_type==='state'?config.states:config.ancestral_areas;
  const display=r.data_type==='branch'?'branch_name':r.data_type==='state'?'state_name':'area_name';
  x.append(new Option('Select…',''),...list.map(a=>new Option(a[display],a.id)));
  if(assisted&&r.data_type==='branch'&&list.length===1)x.value=String(list[0].id);
 }else if(r.data_type==='text'&&r.max_length>500){x=document.createElement('textarea');x.maxLength=r.max_length;}
 else{x=document.createElement('input');x.type={confirmation:'checkbox',phone:'tel',email:'email',date:'date'}[r.data_type]||'text';if(r.max_length)x.maxLength=r.max_length;}
 x.name=r.field_code;x.required=Boolean(r.is_required);x.autocomplete='off';
 if(x.type==='checkbox'){label.className='registration-check wide';label.append(x,caption);}
 else label.append(caption,x);
 if(x.tagName==='TEXTAREA')label.classList.add('wide');
 return label;
}
function updateConsent(){
 const enabled=consent.checked;
 $('professional-fields').hidden=!enabled;
 for(const x of $('professional-fields').querySelectorAll('input,select,textarea')){
  x.disabled=!enabled;
  if(!enabled){if(x.type==='checkbox')x.checked=false;else x.value='';}
 }
}
consent.addEventListener('change',updateConsent);
function showStep(n,focus=true){
 step=n;sections.forEach((section,i)=>section.hidden=i!==n);
 markers.forEach((marker,i)=>{marker.classList.toggle('complete',i<n);if(i===n)marker.setAttribute('aria-current','step');else marker.removeAttribute('aria-current');});
 back.hidden=n===0;next.hidden=n===3;submit.hidden=n!==3;feedback();
 if(n===3)renderReview();
 if(focus)sections[n].querySelector('h2').focus();
}
function validStep(n){
 const invalid=[...sections[n].querySelectorAll('input,select,textarea')].find(x=>!x.disabled&&!x.checkValidity());
 if(invalid){showStep(n,false);feedback('Complete the highlighted required or invalid field before continuing.');invalid.reportValidity();invalid.focus();return false;}
 return true;
}
function renderReview(){
 const list=$('review-fields');list.replaceChildren();
 for(const r of config.rules){
  const x=form.elements[r.field_code];if(x.disabled)continue;
  const dt=document.createElement('dt'),dd=document.createElement('dd');dt.textContent=r.field_label;
  dd.textContent=x.type==='checkbox'?(x.checked?'Confirmed':'Not confirmed'):x.tagName==='SELECT'?(x.value?x.selectedOptions[0].textContent:'Not provided'):(x.value||'Not provided');
  list.append(dt,dd);
 }
 $('review-consent').textContent='Privacy notice: '+(ack.checked?'Acknowledged':'Not acknowledged')+' · Optional professional consent: '+(consent.checked?'Granted':'Not granted');
}
function payload(){
 const fields={};
 for(const r of config.rules){
  const x=form.elements[r.field_code];if(x.disabled)continue;
  if(x.type==='checkbox')fields[r.field_code]=x.checked;else if(x.value!=='')fields[r.field_code]=x.value;
 }
 return {request_key:key,form_id:config.form_id,notice_id:config.notice_id,acknowledged:ack.checked,professional_consent:consent.checked,fields};
}
function lock(locked){
 for(const x of form.elements)x.disabled=locked;
 submit.disabled=busy;
 if(!locked)updateConsent();
}
async function load(){
 if(busy||pending)return;
 busy=true;retry.hidden=true;form.hidden=true;$('receipt').hidden=true;$('reference').textContent='';$('review-fields').replaceChildren();$('review-consent').textContent='';
 say('Loading approved form…');
 try{
  config=await api('form');key=newKey();uncertain=false;form.reset();
  $('basic-fields').replaceChildren();$('professional-fields').replaceChildren();
  $('form-title').textContent=config.form_title;$('notice-title').textContent=config.notice_title;$('notice-text').textContent=config.notice_text;$('consent-text').textContent=config.professional_consent_text||'';
  for(const r of config.rules)$(r.optional_consent_type?'professional-fields':'basic-fields').append(field(r));
  const professional=config.rules.some(r=>r.optional_consent_type);$('professional-panel').hidden=!professional;$('professional-unavailable').hidden=professional;
  if(!config.branches.length){say('No eligible branch is currently available.','error');retry.hidden=false;return;}
  form.hidden=false;lock(false);showStep(0,false);say('Approved form loaded. Begin by reading the privacy notice.');
 }catch(e){say(e.message,'error');retry.hidden=false;}
 finally{busy=false;submit.disabled=false;}
}
next.addEventListener('click',()=>{if(!busy&&!pending&&step<3&&validStep(step))showStep(step+1);});
back.addEventListener('click',()=>{if(!busy&&!pending&&step>0)showStep(step-1);});
form.addEventListener('submit',async e=>{
 e.preventDefault();if(busy||form.hidden||step!==3)return;
 if(!pending){
  for(let i=0;i<3;i++)if(!validStep(i))return;
  pending=payload();
 }
 busy=true;lock(true);submit.textContent='Submitting…';feedback();say('Submitting registration for branch verification…');
 try{
  const d=await api('submit','POST',pending);
  pending=null;uncertain=false;form.reset();$('basic-fields').replaceChildren();$('professional-fields').replaceChildren();$('review-fields').replaceChildren();$('review-consent').textContent='';
  form.hidden=true;$('reference').textContent=d.reference;$('receipt').hidden=false;say('Submission received.','success');$('receipt-heading').focus();
 }catch(x){
  if(x.definitive&&!uncertain){pending=null;lock(false);say(x.message,'error');feedback('Review the message above. Use Back to correct your details if needed.');}
  else{uncertain=true;say(x.message+' Retry the same submission; do not reload or start another registration.','error');feedback('The submission outcome may be unknown. Your details are locked for a safe retry.');}
 }finally{busy=false;submit.disabled=false;submit.textContent=pending?'Retry same submission':'Submit for branch verification';}
});
$('another').addEventListener('click',load);retry.addEventListener('click',load);
window.addEventListener('beforeunload',e=>{if(pending){e.preventDefault();e.returnValue='';}});
window.addEventListener('pageshow',e=>{if(e.persisted)window.location.reload();});
load();
