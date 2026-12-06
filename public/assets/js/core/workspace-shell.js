import { PortalAuthClient } from './auth-client.js';
const base=document.documentElement.dataset.baseUrl,client=new PortalAuthClient(base);
const connection=document.getElementById('workspace-connection'),signout=document.getElementById('workspace-signout'),feedback=document.getElementById('workspace-feedback');
const more=document.getElementById('workspace-more'),panel=document.getElementById('workspace-more-panel'),close=document.getElementById('workspace-more-close');
function showMore(open){panel.hidden=!open;more.setAttribute('aria-expanded',String(open));if(open)close.focus();else more.focus();}
more.addEventListener('click',()=>showMore(panel.hidden));close.addEventListener('click',()=>showMore(false));document.addEventListener('keydown',e=>{if(e.key==='Escape'&&!panel.hidden)showMore(false);});
let checking=false;
async function check(){if(checking)return;checking=true;connection.disabled=true;connection.textContent='Checking connection';const ctrl=new AbortController();const timer=setTimeout(()=>ctrl.abort(),5000);try{if(!navigator.onLine){connection.textContent='Waiting for internet';return;}const r=await fetch(new URL('api/v1/health',base),{credentials:'same-origin',cache:'no-store',signal:ctrl.signal});const j=await r.json();connection.textContent=r.ok&&j.success===true?'Connected':'Connection unavailable';}catch{connection.textContent='Connection unavailable';}finally{clearTimeout(timer);checking=false;connection.disabled=false;}}
connection.addEventListener('click',check);window.addEventListener('online',check);window.addEventListener('offline',()=>{connection.textContent='Waiting for internet';});check();
signout.addEventListener('click',async()=>{signout.disabled=true;feedback.hidden=true;try{const r=await client.logout();if(!r.success)throw Error('Sign out could not be completed. Try again.');window.location.replace(client.url('sign-in'));}catch{feedback.hidden=false;feedback.className='error';feedback.textContent='Sign out could not be completed. Check your connection and retry.';signout.disabled=false;}});
// Never restore a protected page from the browser's back-forward cache after logout.
window.addEventListener('pageshow',e=>{if(e.persisted)window.location.reload();});

// Opt-in tables receive labels after dynamic record rendering without changing their controls.
for (const wrapper of document.querySelectorAll('.auto-label-records')) {
 const labelRows = () => {
  const table = wrapper.querySelector('table');
  if (!table) return;
  table.setAttribute('role', 'table');
  for (const group of table.querySelectorAll('thead, tbody')) group.setAttribute('role', 'rowgroup');
  for (const row of table.querySelectorAll('tr')) row.setAttribute('role', 'row');
  for (const th of table.querySelectorAll('thead th')) { th.setAttribute('role', 'columnheader'); th.scope = 'col'; }
  const labels = [...table.querySelectorAll('thead th')].map(th => th.textContent.trim());
  for (const row of table.querySelectorAll('tbody tr')) {
   [...row.cells].forEach((cell, index) => {
    cell.setAttribute('role', 'cell');
    if (cell.colSpan === 1) cell.dataset.label = labels[index] || '';
   });
  }
 };
 new MutationObserver(labelRows).observe(wrapper, {childList:true,subtree:true});
 labelRows();
}
