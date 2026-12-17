(function(){
'use strict';
const limits={favorites:20,compare:3};
function normalize(values,limit){return Array.from(new Set((Array.isArray(values)?values:[]).map(String).filter(x=>/^\d{1,15}$/.test(x)&&Number(x)>0).map(x=>String(Number(x))))).slice(0,limit);}
function toggle(values,id,limit){const list=normalize(values,limit);id=String(id);if(list.includes(id))return {list:list.filter(x=>x!==id),full:false};if(list.length>=limit)return {list,full:true};return {list:normalize([...list,id],limit),full:false};}
if(typeof module!=='undefined'&&module.exports){module.exports={normalize,toggle};return;}
function start(){
 document.querySelectorAll('.abhscp-form').forEach(form=>{
  const steps=[...form.querySelectorAll('.abhscp-step')],actions=form.querySelector('.abhscp-actions');if(steps.length<2||!actions)return;
  let index=0;const controls=document.createElement('div');controls.className='abhscp-actions';const status=document.createElement('span');status.setAttribute('role','status');
  const back=document.createElement('button'),next=document.createElement('button');[back,next].forEach(b=>{b.type='button';b.className='abhsc-btn secondary';});back.textContent='Zurück';next.textContent='Weiter';controls.append(back,status,next);form.insertBefore(controls,steps[0]);
  const submit=actions.querySelector('[value=submit]');
  function show(){steps.forEach((s,i)=>s.hidden=i!==index);back.disabled=index===0;next.disabled=index===steps.length-1;status.textContent='Schritt '+(index+1)+' von '+steps.length+' · '+steps[index].querySelector('legend').textContent;if(submit)submit.hidden=index!==steps.length-1;}
  back.addEventListener('click',()=>{if(index>0){index--;show();}});next.addEventListener('click',()=>{if(index<steps.length-1){index++;show();}});
  form.addEventListener('invalid',e=>{const step=e.target.closest('.abhscp-step'),i=steps.indexOf(step);if(i>=0){index=i;show();}},true);show();
 });

 let state={favorites:[],compare:[]};try{Object.keys(limits).forEach(k=>{state[k]=normalize(JSON.parse(localStorage.getItem('abhscp-'+k)||'[]'),limits[k]);});}catch(e){}
 function render(){document.querySelectorAll('[data-abhscp-product]').forEach(box=>{const id=box.dataset.abhscpProduct;box.querySelectorAll('[data-abhscp-toggle]').forEach(button=>{const k=button.dataset.abhscpToggle,active=state[k].includes(id);button.setAttribute('aria-pressed',String(active));button.textContent=k==='favorites'?(active?'Gemerkt ✓':'Merken'):(active?'Im Vergleich ✓':'Vergleichen');});});document.querySelectorAll('[data-abhscp-view]').forEach(link=>{const k=link.dataset.abhscpView;const url=new URL(link.closest('[data-abhscp-base]').dataset.abhscpBase,location.href);url.searchParams.set('abhsc_view',k);url.searchParams.set('abhsc_ids',state[k].join(','));link.href=url.href;link.textContent=(k==='favorites'?'Merkliste':'Vergleich')+' ('+state[k].length+')';});}
 document.addEventListener('click',e=>{const button=e.target.closest('[data-abhscp-toggle]');if(!button)return;const k=button.dataset.abhscpToggle;const box=button.closest('[data-abhscp-product]');if(!box||!limits[k])return;const result=toggle(state[k],box.dataset.abhscpProduct,limits[k]);state[k]=result.list;let message=result.full?'Maximal '+limits[k]+' Produkte auswählbar.':'Auswahl aktualisiert.';try{localStorage.setItem('abhscp-'+k,JSON.stringify(state[k]));}catch(e){message='Auswahl nur für diese Seite verfügbar.';}document.querySelectorAll('[data-abhscp-status]').forEach(el=>{el.textContent=message;});render();});render();
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start);else start();
})();
