(function(){
'use strict';
const KEY='abh_sales_cockpit_v1';
function clean(data,steps,modules){
  const valid=(v,allowed)=>Array.isArray(v)?[...new Set(v.filter(x=>typeof x==='string'&&allowed.includes(x)))]:[];
  return {steps:valid(data&&data.steps,steps),pins:valid(data&&data.pins,modules)};
}
function nextStep(ordered,done){return ordered.find(s=>!done.includes(s))||null;}
function matches(text,query){return query.trim().toLocaleLowerCase('de-DE').split(/\s+/).every(term=>text.toLocaleLowerCase('de-DE').includes(term));}
function ids(values,limit=20){
 return [...new Set((Array.isArray(values)?values:[]).filter(x=>['number','string'].includes(typeof x)&&/^\d{1,15}$/.test(String(x))&&Number.isSafeInteger(Number(x))&&Number(x)>0).map(x=>String(Number(x))))].slice(0,limit);
}
function unionSelection(saved,selected){
 const a=ids(saved),b=ids(selected,12);
 return [...new Set([...a,...b])].map(id=>({id,saved:a.includes(id),selected:b.includes(id)}));
}
function prioritizeLessons(lessons,gaps,progress){
 return (Array.isArray(lessons)?lessons:[]).filter(l=>l&&typeof l.title==='string'&&typeof l.key==='string'&&typeof l.url==='string').map((l,i)=>({lesson:l,index:i,score:(gaps?.[l.topic]||0)+(progress?.[l.key]?.passed===false?100:0)-(progress?.[l.key]?.passed===true?100:0)})).sort((a,b)=>b.score-a.score||a.index-b.index).slice(0,3).map(x=>x.lesson);
}
if(typeof module!=='undefined'&&module.exports)module.exports={clean,nextStep,matches,ids,unionSelection,prioritizeLessons};
if(typeof document==='undefined')return;
function init(root){
  const $=s=>root.querySelector(s), $$=s=>Array.from(root.querySelectorAll(s));
  const checks=$$('[data-abhcp-step]'),cards=$$('[data-abhcp-module]'),buttons=$$('[data-abhcp-pin]');
  const stepIds=checks.map(x=>x.dataset.abhcpStep),moduleIds=cards.map(x=>x.dataset.abhcpModule);
  const save=$('[data-abhcp-save]'),status=$('[data-abhcp-status]');
  let state={steps:[],pins:[]},makers=[];
  let catalog={};try{catalog=JSON.parse(root.dataset.catalog||'{}');}catch(e){}
  function read(key){try{return JSON.parse(localStorage.getItem(key)||'null');}catch(e){return null;}}
  function el(tag,text){const n=document.createElement(tag);if(text)n.textContent=text;return n;}
  function link(text,url){try{const u=new URL(url,location.href);if(u.origin!==location.origin||!['https:','http:'].includes(u.protocol))return el('span',text);const a=el('a',text);a.href=u.href;return a;}catch(e){return el('span',text);}}
  const lessons=Array.isArray(catalog.lessons)?catalog.lessons:[];
  let summary=null;
  function showLessons(){
    const opt=$('[data-abhcp-learning-opt]'),progress={};
    if(opt.checked)for(const l of lessons){const record=read('abhpta-progress-v1:'+l.key);if(record&&typeof record.passed==='boolean'&&Number.isInteger(record.percent)&&record.percent>=0&&record.percent<=100)progress[l.key]=record;}
    const list=$('[data-abhcp-lessons]');list.replaceChildren();
    const recommended=prioritizeLessons(lessons,summary?.present?summary.gaps:{},progress);
    for(const l of recommended){const li=el('li');li.append(link(l.title,l.url));if(progress[l.key])li.append(el('small',progress[l.key].passed?' · Wissenscheck bestanden':' · Wiederholung empfohlen'));list.append(li);}
    if(!recommended.length)list.append(el('li','Derzeit keine veröffentlichten Lernmodule.'));
    $('[data-abhcp-learning-intro]').textContent=summary?.present?'Basierend auf offenen Fragen in Ihrer aktuellen Beratung.':'Starten Sie mit diesen veröffentlichten Lernmodulen.';
  }
  function showList(kind,entries){
    const list=$('[data-abhcp-'+kind+']');list.replaceChildren();let unavailable=0;
    for(const entry of entries){const row=(catalog[kind]||[]).find(x=>String(x.id)===entry.id);if(!row){unavailable++;continue;}const li=el('li');li.append(link(row.title,row.url));li.append(el('small',entry.saved&&entry.selected?'Gemerkt · In Beratung ausgewählt':entry.selected?'In Beratung ausgewählt':'Gemerkt'));list.append(li);}
    if(unavailable)list.append(el('li',unavailable+' Eintrag/Einträge hier nicht aktuell verfügbar. Originalauswahl bleibt erhalten.'));
    $('[data-abhcp-'+kind+'-empty]').hidden=entries.length>0;
  }
  function showMakers(){
    const list=$('[data-abhcp-makers]');list.replaceChildren();
    for(const id of makers){const row=(catalog.makers||[]).find(x=>String(x.id)===id),li=el('li');li.append(row?link(row.title,row.url):el('span','Hersteller derzeit nicht verfügbar'));const b=el('button','Entfernen');b.type='button';b.className='abhcp-secondary';b.setAttribute('aria-label',(row?.title||'Hersteller')+' entfernen');b.addEventListener('click',()=>{makers=makers.filter(x=>x!==id);showMakers();persist();$('[data-abhcp-maker]').focus();});li.append(b);list.append(li);}
    $('[data-abhcp-makers-empty]').hidden=makers.length>0;
  }
  function showContext(){
    summary=window.ABHGuidedSales?.draftSummary(read('abhgs-draft-v1'))||null;
    const present=!!summary?.present;
    $('[data-abhcp-draft-status]').textContent=present?'Lokaler Beratungsentwurf vorhanden.':'Kein gespeicherter Beratungsentwurf auf diesem Gerät.';
    $('[data-abhcp-draft-detail]').hidden=!present;
    $('[data-abhcp-draft-count]').textContent=present?summary.done+' / '+summary.total:'';
    const resume=$('[data-abhcp-resume]'),report=$('[data-abhcp-report]');if(resume)resume.textContent=present?'Beratung fortsetzen':'Beratung öffnen';if(report)report.hidden=!present;
    if(present){const bar=$('[data-abhcp-draft-progress]');bar.max=summary.total||1;bar.value=summary.done;$('[data-abhcp-phase]').textContent='Phase '+(summary.phase+1)+' von 9: '+summary.phaseTitle;$('[data-abhcp-industry]').textContent=summary.industry?'Branche: '+summary.industry:'Branche noch offen';
      const gaps=$('[data-abhcp-gaps]');gaps.replaceChildren(...summary.remaining.slice(0,5).map(q=>el('li',q)));if(!summary.remaining.length)gaps.append(el('li','Alle Pflichtfragen beantwortet.'));
      $('[data-abhcp-more]').textContent=summary.remaining.length>5?'Weitere '+(summary.remaining.length-5)+' offene Fragen im Wizard.':'';
      const warnings=$('[data-abhcp-warnings]');warnings.replaceChildren(...summary.warnings.slice(0,5).map(w=>el('li',w)));if(!summary.warnings.length)warnings.append(el('li','Keine zusätzlichen regelbasierten Hinweise.'));
    }
    const savedVehicles=ids(read('abhcx-v1')?.saved),savedProducts=ids(read('abhscp-favorites'));
    showList('vehicles',unionSelection(savedVehicles,summary?.vehicle?[summary.vehicle]:[]));showList('products',unionSelection(savedProducts,summary?.systems));
    const productLink=$('[data-abhcp-product-link]');if(productLink){const u=new URL(productLink.href);u.searchParams.delete('abhsc_view');u.searchParams.delete('abhsc_ids');if(savedProducts.length){u.searchParams.set('abhsc_view','favorites');u.searchParams.set('abhsc_ids',savedProducts.join(','));}productLink.href=u.href;productLink.textContent=savedProducts.length?'Produktmerkliste öffnen →':'Systempartner Center öffnen →';}
    $('[data-abhcp-nutzi-tip]').textContent=present&&summary.warnings.length?'Mögliche Fachfrage: '+summary.warnings[0]+'. Prüfen Sie fachliche Anforderungen mit NUTZI oder dem zuständigen Fachpartner.':'Klärungsbedarf mit NUTZI besprechen – Ihre Frage geben Sie selbst ein.';
    showLessons();showMakers();
  }
  try{const raw=localStorage.getItem(KEY);if(raw!==null){const parsed=JSON.parse(raw);state=clean(parsed,stepIds,moduleIds);makers=ids(parsed?.makers);save.checked=true;}}catch(e){status.textContent='Lokale Speicherung ist nicht verfügbar.';}
  function persist(){
    if(!save.checked)return;
    try{localStorage.setItem(KEY,JSON.stringify({...state,makers}));status.textContent='Auf diesem Gerät gespeichert.';}catch(e){status.textContent='Speicherung fehlgeschlagen; Ihre Auswahl gilt nur hier.';save.checked=false;}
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
  $('[data-abhcp-maker-add]').addEventListener('click',()=>{const id=$('[data-abhcp-maker]').value;if(!id||!(catalog.makers||[]).some(x=>String(x.id)===id))return;if(makers.includes(id))return;if(makers.length>=20){status.textContent='Maximal 20 Hersteller merkbar.';return;}makers.push(id);showMakers();persist();});
  $('[data-abhcp-learning-opt]').addEventListener('change',showLessons);
  $('[data-abhcp-nutzi]').addEventListener('click',e=>{const action=document.querySelector('[data-action="knowledge"]');if(action){e.preventDefault();action.click();}});
  window.addEventListener('pageshow',showContext);
  window.addEventListener('storage',e=>{if(e.key===null||['abhgs-draft-v1','abhcx-v1','abhscp-favorites'].includes(e.key))showContext();});
  draw();showContext();
}
document.querySelectorAll('[data-abhcp]').forEach(init);
})();
