'use strict';
const notice=document.getElementById('notice'),list=document.getElementById('branches');
const start=document.getElementById('start-registration'),empty=document.getElementById('allocation-empty');
fetch(new URL('api/v1/enumerator/assignment',document.documentElement.dataset.baseUrl),{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}})
.then(async r=>{
 const j=await r.json();if(!r.ok||!j.success)throw Error(j.error?.message||'Access unavailable.');
 for(const b of j.data.branches){
  const li=document.createElement('li'),name=document.createElement('strong'),status=document.createElement('span');
  name.textContent=b.branch_name;status.textContent='Current authorised allocation';li.append(name,status);list.append(li);
 }
 const available=j.data.branches.length>0;
 notice.textContent=available?'Your current authorised branch allocation is available.':'No current authorised branch allocation.';
 empty.hidden=available;if(start)start.hidden=!available;
}).catch(e=>{notice.textContent=e.message;notice.className='error';});
