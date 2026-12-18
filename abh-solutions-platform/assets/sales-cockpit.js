(function(){
'use strict';
const KEY='abh_sales_cockpit_v1';
function clean(data,steps,modules){
  const valid=(v,allowed)=>Array.isArray(v)?[...new Set(v.filter(x=>typeof x==='string'&&allowed.includes(x)))]:[];
  return {steps:valid(data&&data.steps,steps),pins:valid(data&&data.pins,modules)};
}
function nextStep(ordered,done){return ordered.find(s=>!done.includes(s))||null;}
function matches(text,query){return query.trim().toLocaleLowerCase('de-DE').split(/\s+/).every(term=>text.toLocaleLowerCase('de-DE').includes(term));}
if(typeof module!=='undefined'&&module.exports)module.exports={clean,nextStep,matches};
if(typeof document==='undefined')return;
function init(root){
  const $=s=>root.querySelector(s), $$=s=>Array.from(root.querySelectorAll(s));
  const checks=$$('[data-abhcp-step]'),cards=$$('[data-abhcp-module]'),buttons=$$('[data-abhcp-pin]');
  const stepIds=checks.map(x=>x.dataset.abhcpStep),moduleIds=cards.map(x=>x.dataset.abhcpModule);
  const save=$('[data-abhcp-save]'),status=$('[data-abhcp-status]');
  let state={steps:[],pins:[]};
  try{const raw=localStorage.getItem(KEY);if(raw!==null){state=clean(JSON.parse(raw),stepIds,moduleIds);save.checked=true;}}catch(e){status.textContent='Lokale Speicherung ist nicht verfügbar.';}
  function persist(){
    if(!save.checked)return;
    try{localStorage.setItem(KEY,JSON.stringify(state));status.textContent='Auf diesem Gerät gespeichert.';}catch(e){status.textContent='Speicherung fehlgeschlagen; Ihre Auswahl gilt nur hier.';save.checked=false;}
  }
  function draw(){
    for(const c of checks)c.checked=state.steps.includes(c.dataset.abhcpStep);
    $('[data-abhcp-count]').textContent=state.steps.length+' / '+checks.length;
    $('[data-abhcp-progress]').value=state.steps.length;
    const next=nextStep(stepIds,state.steps);
    $('[data-abhcp-next]').textContent=next?'Nächster Schritt: '+checks.find(c=>c.dataset.abhcpStep===next).closest('label').querySelector('strong').textContent:'Alle Beratungsschritte abgehakt. Prüfen Sie offene Punkte vor der Übergabe.';
    const list=$('[data-abhcp-pins]');list.replaceChildren();
    for(const b of buttons){const pinned=state.pins.includes(b.dataset.abhcpPin),card=cards.find(c=>c.dataset.abhcpModule===b.dataset.abhcpPin),name=card.querySelector('h3').textContent;b.setAttribute('aria-pressed',String(pinned));b.setAttribute('aria-label',name+(pinned?' aus Favoriten entfernen':' als Favorit markieren'));b.textContent=pinned?'★':'☆';if(pinned){const li=document.createElement('li'),a=document.createElement('a');a.href=card.querySelector('[data-abhcp-link]').href;a.textContent=name;li.append(a);list.append(li);}}
    $('[data-abhcp-empty]').hidden=state.pins.length>0;
  }
  checks.forEach(c=>c.addEventListener('change',()=>{state.steps=checks.filter(x=>x.checked).map(x=>x.dataset.abhcpStep);draw();persist();}));
  buttons.forEach(b=>b.addEventListener('click',()=>{const id=b.dataset.abhcpPin;state.pins=state.pins.includes(id)?state.pins.filter(x=>x!==id):[...state.pins,id];draw();persist();}));
  save.addEventListener('change',()=>{if(save.checked)persist();else{try{localStorage.removeItem(KEY);status.textContent='Lokale Speicherung gelöscht.';}catch(e){status.textContent='Gespeicherte Daten konnten nicht gelöscht werden.';}}});
  $('[data-abhcp-reset]').addEventListener('click',()=>{state.steps=[];draw();persist();});
  $('[data-abhcp-search]').addEventListener('input',e=>{let count=0;cards.forEach(c=>{c.hidden=!matches(c.textContent,e.target.value);if(!c.hidden)count++;});$('[data-abhcp-noresults]').hidden=count!==0;});
  draw();
}
document.querySelectorAll('[data-abhcp]').forEach(init);
})();
