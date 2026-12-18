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
const NEWS_TOPICS=Object.freeze({
 'Handwerk / Service':['Handwerk & Service'], 'Bau / GaLaBau':['Bau & Kommunal'], 'Kommunal / Entsorgung':['Bau & Kommunal'],
 'Logistik / Zustellung':['Logistik & Zustellung'], 'Lebensmittel / Kühltransport':['Kühltransport'], 'Handel / Event':['Weiterbildung & Messe']
});
function prioritizeNews(news,industry){
 const wanted=NEWS_TOPICS[industry]||[];
 return (Array.isArray(news)?news:[]).filter(n=>n&&typeof n.title==='string'&&typeof n.url==='string').slice(0,15)
 .map((n,i)=>({n,i,score:Array.isArray(n.topics)?n.topics.filter(t=>wanted.includes(t)).length:0}))
 .sort((a,b)=>b.score-a.score||a.i-b.i).slice(0,3).map(x=>({...x.n,related:x.score>0}));
}
const COMPARE_FIELDS=[['status_label','Verfügbarkeit laut Katalog'],['base_vehicle','Basisfahrzeug'],['body_type','Aufbau'],['antriebsart','Antrieb'],['zulaessiges_gesamtgewicht','Zulässiges Gesamtgewicht'],['nutzlast','Nutzlast'],['fahrzeughoehe','Fahrzeughöhe'],['laderaumlaenge','Laderaumlänge'],['anzahl_sitzplaetze','Sitzplätze'],['fuehrerscheinklasse','Fahrerlaubnisklasse']];
function displayValue(value){if(Array.isArray(value))return value.filter(x=>typeof x==='string'&&x.trim()).join(', ')||'Nicht angegeben';return (typeof value==='string'&&value.trim())||(typeof value==='number'&&Number.isFinite(value))?String(value):'Nicht angegeben';}
function comparisonRows(catalog,selection,ctx){
 return ids(selection,3).flatMap(id=>{const v=(catalog||[]).find(x=>x&&String(x.id)===id);if(!v)return [];const match=ctx?.matches?.find(x=>x.id===id),conflict=ctx?.conflicts?.find(x=>x.id===id);return [{id,title:v.title,url:v.url,fields:COMPARE_FIELDS.map(([key,label])=>({label,value:displayValue(v[key])})),hits:match?.hits||conflict?.hits||[],unknowns:match?.unknowns||conflict?.unknowns||[],conflicts:conflict?.conflicts||[]}];});
}
function workflowTasks(ctx){
 const s=ctx?.summary||{},tasks=[
 {id:'goal',group:'pre',text:'Gesprächsziel und typischen Arbeitstag erfragen',tool:'wizard'},
 {id:'requirements',group:'pre',text:'Ladung, Maße, Nutzlast und Einsatzprofil zusammentragen',tool:'wizard'},
 {id:'alternatives',group:'pre',text:'Fahrzeugalternativen anhand dokumentierter Angaben vergleichen',tool:'finder'},
 ];
 for(const n of ctx?.needs||[])tasks.push({id:'need-'+n.id,group:'pre',text:n.label+': '+n.why,tool:'systems'});
 if(s.warnings?.length)tasks.push({id:'warnings',group:'pre',text:'Beratungshinweise und technische Risiken fachlich klären',tool:'nutzi'});
 tasks.push({id:'report',group:'post',text:'Offene Fragen im Beratungsprotokoll dokumentieren',tool:'wizard'},
 {id:'technical',group:'post',text:'Eignung, Achslasten, Schnittstellen und Einbau bestätigen lassen',tool:'systems'},
 {id:'commercial',group:'post',text:'Konkrete Preise, Liefertermin und Leistungsumfang beim Anbieter erfragen',tool:'finder'},
 {id:'next',group:'post',text:'Weiteres Vorgehen und Rückmeldung mit dem Kunden vereinbaren',tool:'wizard'});
 return tasks;
}
function recommendations(ctx,rows,products,done,tasks){
 const s=ctx?.summary||{},out=[];
 if(!s.present)out.push({title:'Kundenberatung beginnen',reason:'Es liegt noch kein Beratungsentwurf vor.',tool:'wizard'});
 else{
  if(s.remaining.length)out.push({title:'Offene Anforderungen klären',reason:s.remaining.length+' offene Pflichtfragen. Zuerst: '+s.remaining[0],tool:'wizard'});
  if(s.warnings.length)out.push({title:'Fachfragen klären',reason:s.warnings[0]+' – fachliche Prüfung erforderlich.',tool:'nutzi'});
  if(rows.some(r=>r.conflicts.length))out.push({title:'Widersprüche im Fahrzeugvergleich prüfen',reason:'Mindestens eine Auswahl widerspricht dokumentierten Anforderungen.',tool:'finder'});
  else if(rows.length<2)out.push({title:'Fahrzeugalternativen vergleichen',reason:ctx.matches.length?ctx.matches.length+' Katalogtreffer mit dokumentierten Übereinstimmungen; keine bestätigte Eignung.':'Keine belastbare automatische Vorauswahl; Katalogdaten prüfen.',tool:'finder'});
  if(ctx.needs.length)out.push({title:'Systemlösungen prüfen',reason:products.length?products.length+' Produktkandidaten nach Produktwelt, keine Kompatibilitätszusage.':'Keine veröffentlichten passenden Produktkandidaten; beim Fachpartner klären.',tool:'systems'});
 }
 const next=tasks.find(t=>!done.includes(t.id));if(next)out.push({title:'Nächste Arbeitsaufgabe',reason:next.text,tool:next.tool});
 else out.push({title:'Nachbereitung überprüfen',reason:'Alle Arbeitsaufgaben abgehakt. Offene Pflichtfragen und technische Freigaben bleiben separat zu klären.',tool:'wizard'});
 return out.slice(0,5);
}
function offerLines(ctx,rows,products,tasks,done){
 const s=ctx?.summary||{},lines=[{kind:'heading',text:'Interne Angebotsvorbereitung'},{text:'Arbeitsunterlage – kein Angebot, keine Preis-, Liefer- oder technische Zusage.'},{text:s.present?'Beratungsstand: '+s.done+' / '+s.total+' Pflichtfragen geklärt.':'Kein gespeicherter Beratungsentwurf.'}];
 const section=(title,items)=>{lines.push({kind:'heading',text:title});items.forEach(text=>lines.push({text}));};
 section('Offene Pflichtfragen',s.present?(s.remaining.length?s.remaining:['Alle Pflichtfragen beantwortet.']):['Kein Beratungsentwurf; Anforderungen erst ermitteln.']);
 if(s.warnings?.length)section('Fachliche Hinweise',s.warnings);
 section('Fahrzeugvergleich',rows.length?rows.flatMap(r=>[r.title,...r.fields.map(f=>f.label+': '+f.value),...r.hits.map(x=>'Dokumentiert: '+x),...r.conflicts.map(x=>'Widerspruch: '+x),...r.unknowns.map(x=>'Zu klären: '+x),'Eignung verbindlich prüfen.']):['Keine Fahrzeuge verglichen.']);
 section('Systemprodukt-Kandidaten',products.length?products.map(p=>p.title+' – '+p.reasons.join(', ')+'; Eignung offen.'):['Keine passenden veröffentlichten Produktkandidaten.']);
 section('Arbeitsaufgaben',tasks.map(t=>(done.includes(t.id)?'[Erledigt] ':'[Offen] ')+t.text));
 section('Vor einer Angebotsabgabe',['Preis und Leistungsumfang schriftlich klären.','Verfügbarkeit, Liefertermin und technische Auslegung bestätigen lassen.']);
 return lines;
}
if(typeof module!=='undefined'&&module.exports)module.exports={clean,nextStep,matches,ids,unionSelection,prioritizeLessons,prioritizeNews,comparisonRows,workflowTasks,recommendations,offerLines};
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
  let summary=null,workflow=null,compared=[],workDone=[];
  const vehicles=Array.isArray(catalog.comparison)?catalog.comparison:[];
  const productCatalog=Array.isArray(catalog.product_candidates)?catalog.product_candidates:[];
  function moduleLink(tool,title){const card=cards.find(c=>c.dataset.abhcpModule===tool);const a=card?.querySelector('[data-abhcp-link]');const out=a?link(title||card.querySelector('h3').textContent+' →',a.href):el('span','Werkzeug derzeit nicht verfügbar');if(tool==='nutzi'&&a)out.addEventListener('click',e=>{const action=document.querySelector('[data-action=knowledge]');if(action){e.preventDefault();action.click();}});return out;}
  function workflowDraw(){
    if(!workflow)return;
    const rows=comparisonRows(vehicles,compared,workflow),products=(workflow.products||[]).flatMap(c=>{const p=productCatalog.find(x=>String(x.id)===c.id);return p?[{...p,reasons:c.reasons}]:[];});
    const tasks=workflowTasks(workflow);
    const rec=$('[data-abhcp-recommend]');rec.replaceChildren();
    recommendations(workflow,rows,products,workDone,tasks).forEach((r,i)=>{const item=el('div');item.append(el('h3',r.title),el('p',r.reason),moduleLink(r.tool,'Zum Werkzeug →'));rec.append(item);});
    for(const [group,sel] of [['pre','preparation'],['post','followup']]){
      const list=$('[data-abhcp-'+sel+']');list.replaceChildren();
      for(const task of tasks.filter(t=>t.group===group)){const label=el('label'),check=el('input');check.type='checkbox';check.checked=workDone.includes(task.id);check.dataset.task=task.id;check.addEventListener('change',()=>{workDone=check.checked?[...new Set([...workDone,task.id])]:workDone.filter(x=>x!==task.id);workflowDraw();const next=list.querySelector('[data-task="'+task.id+'"]');if(next)next.focus();});label.append(check,el('span',task.text));list.append(label);}
    }
    const grid=$('[data-abhcp-comparison]');grid.replaceChildren();
    if(!rows.length)grid.append(el('p','Wählen Sie Fahrzeuge aus dem veröffentlichten Bestand.'));
    for(const r of rows){const a=el('article');a.append(el('h3',r.title),link('Fahrzeugdetails →',r.url));const dl=el('dl');for(const f of r.fields){dl.append(el('dt',f.label),el('dd',f.value));}a.append(dl);
      for(const [heading,items] of [['Dokumentierte Übereinstimmungen',r.hits],['Widersprüche',r.conflicts],['Offene Prüfungen',r.unknowns]])if(items.length){a.append(el('h4',heading));const ul=el('ul');for(const x of items)ul.append(el('li',x));a.append(ul);}
      a.append(el('p','Keine bestätigte Eignung.'));grid.append(a);}
    const box=$('[data-abhcp-offer-summary]');box.replaceChildren(el('p',rows.length+' Fahrzeuge im Vergleich · '+products.length+' Produktkandidaten · '+tasks.filter(t=>!workDone.includes(t.id)).length+' offene Arbeitsaufgaben'));
    if(products.length){const ul=el('ul');for(const p of products){const li=el('li');li.append(link(p.title,p.url),el('span',' – '+p.reasons.join(', ')+'; Eignung offen.'));ul.append(li);}box.append(ul);}
    else box.append(el('p','Keine passenden veröffentlichten Produktkandidaten; keine Kompatibilität ableitbar.'));
    $('[data-abhcp-offer-pdf]').onclick=()=>{try{const bytes=window.ABHGuidedSales.pdfBytes(offerLines(workflow,rows,products,tasks,workDone),'ABH Solutions | Arbeitsunterlage');const url=URL.createObjectURL(new Blob([bytes],{type:'application/pdf'}));const a=el('a');a.href=url;a.download='ABH-Angebotsvorbereitung.pdf';document.body.append(a);a.click();a.remove();setTimeout(()=>URL.revokeObjectURL(url),30000);$('[data-abhcp-offer-status]').textContent='PDF-Download gestartet.';}catch(e){$('[data-abhcp-offer-status]').textContent='PDF konnte nicht erstellt werden.';}};
  }
  function comparisonControls(){
    const area=$('[data-abhcp-compare-controls]');area.replaceChildren();
    for(let i=0;i<3;i++){const label=el('label','Fahrzeug '+(i+1)),select=el('select');select.dataset.slot=String(i);const empty=el('option','Kein Fahrzeug');empty.value='';select.append(empty);
      for(const v of vehicles){const o=el('option',v.title);o.value=String(v.id);select.append(o);}select.value=compared[i]||'';select.disabled=!vehicles.length;label.append(select);area.append(label);
      select.addEventListener('change',()=>{const selected=Array.from(area.querySelectorAll('select')).map(x=>x.value);const unique=ids(selected,3);$('[data-abhcp-compare-status]').textContent=selected.filter(Boolean).length!==unique.length?'Doppelte Fahrzeuge werden nur einmal verglichen.':'';compared=unique;comparisonControls();workflowDraw();area.querySelectorAll('select')[i].focus();});
    }
  }
  $('[data-abhcp-compare-import]').addEventListener('click',()=>{
    const choices=ids([summary?.vehicle,...ids(read('abhcx-v1')?.saved)]).filter(id=>vehicles.some(v=>String(v.id)===id));
    compared=choices.slice(0,3);comparisonControls();workflowDraw();
    $('[data-abhcp-compare-status]').textContent=compared.length?compared.length+' Fahrzeuge aus Beratung und Merkliste übernommen.':'Keine verfügbaren Fahrzeuge in Beratung und Merkliste.';
  });
  $('[data-abhcp-work-reset]').addEventListener('click',()=>{workDone=[];workflowDraw();});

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
    const draft=read('abhgs-draft-v1');
    summary=window.ABHGuidedSales?.draftSummary(draft)||null;
    workflow=window.ABHGuidedSales?.workflowContext(draft,vehicles,productCatalog)||null;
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
    const newsList=$('[data-abhcp-news-list]'),newsHint=$('[data-abhcp-news-hint]');
    if(newsList&&Array.isArray(catalog.news)&&catalog.news.length){
      const chosen=prioritizeNews(catalog.news,summary?.industry);
      newsList.replaceChildren(...chosen.map(n=>{const li=el('li');li.append(link(n.title,n.url),el('small',' · '+(n.date||'')+(n.related?' · Themenbezug':'')));return li;}));
      if(newsHint){newsHint.hidden=!chosen.some(n=>n.related);newsHint.textContent='Nach Themen Ihrer lokalen Beratung sortiert; keine technische Eignungsaussage.';}
    }
    showLessons();showMakers();workflowDraw();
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
  comparisonControls();draw();showContext();
}
document.querySelectorAll('[data-abhcp]').forEach(init);
})();
