(function(){
'use strict';
const topicMap={
 'Handwerk / Service':['Handwerk & Service'],'Bau / GaLaBau':['Bau & Kommunal'],'Kommunal / Entsorgung':['Bau & Kommunal'],
 'Logistik / Zustellung':['Logistik & Zustellung'],'Lebensmittel / Kühltransport':['Kühltransport'],'Handel / Event':['Weiterbildung & Messe']
};
const needTopics={storage:'Handwerk & Service',secure:'Logistik & Zustellung',cooling:'Kühltransport',loading:'Logistik & Zustellung'};
const asArray=v=>Array.isArray(v)?v:[];
function day(v){if(typeof v!=='string')return 0;const m=/^(\d{2})\.(\d{2})\.(\d{4})$/.exec(v);if(!m)return 0;const t=Date.UTC(+m[3],+m[2]-1,+m[1]);const d=new Date(t);return d.getUTCFullYear()===+m[3]&&d.getUTCMonth()===+m[2]-1&&d.getUTCDate()===+m[1]?t:0;}
function radar(news,ctx){
 const s=ctx?.summary||{},wanted=new Set(s.present?[...(topicMap[s.industry]||[]),...asArray(ctx.needs).map(n=>needTopics[n.id]).filter(Boolean)]:[]);
 const ranked=asArray(news).filter(n=>n&&typeof n.title==='string'&&typeof n.url==='string').map((n,i)=>({...n,related:asArray(n.topics).filter(t=>wanted.has(t)),i})).sort((a,b)=>b.related.length-a.related.length||day(b.date)-day(a.date)||a.i-b.i);
 return {items:ranked.slice(0,3),related:ranked.some(n=>n.related.length)};
}
function insights(data,cat,ctx){
 const s=ctx?.summary||{},m=data.modules||{},actions=[],add=(key,title,detail)=>{if(m[key])actions.push({title,url:m[key].url,detail});};
 if(!s.present)add('wizard','Neue Beratung starten','Bedarf des Kunden gemeinsam ermitteln.');
 else {if(s.remaining?.length)add('wizard','Offene Anforderungen klären',s.remaining.length+' offene Pflichtfragen.');if(s.warnings?.length)add('nutzi','Fachfragen klären',s.warnings[0]);if(asArray(ctx.matches).some(v=>asArray(v.hits).length))add('finder','Kandidaten vergleichen','Dokumentierte Übereinstimmungen prüfen.');if(asArray(ctx.needs).length)add('systems','Systembedarf vertiefen','Produktwelt und technische Schnittstellen klären.');if(!actions.length)add('wizard','Beratung dokumentieren','Ergebnis und offene Punkte gemeinsam prüfen.');}
 const lessons=asArray(data.lessons).filter(l=>l&&l.title&&l.url).map((l,i)=>({l,i,score:s.present?Math.max(0,Number(s.gaps?.[l.topic])||0):0})).sort((a,b)=>b.score-a.score||a.i-b.i).slice(0,2).map(x=>({...x.l,detail:x.score?x.score+' offene Fragen im Themenbereich':'Veröffentlichtes Lernmodul'}));
 const vehicles=s.present?asArray(ctx.matches).filter(v=>v&&asArray(v.hits).length&&!asArray(ctx.conflicts).some(c=>String(c.id)===String(v.id))).slice(0,3).flatMap(v=>{const r=asArray(cat.vehicles).find(c=>String(c.id)===String(v.id));return r?[{...r,detail:asArray(v.hits).join(' · ')+' · '+asArray(v.unknowns).length+' offene Prüfmerkmale'}]:[];}):[];
 const products=s.present?asArray(ctx.products).filter(v=>v&&asArray(v.reasons).length).slice(0,3).flatMap(v=>{const r=asArray(cat.products).find(c=>String(c.id)===String(v.id));return r?[{...r,detail:'Produktwelt: '+asArray(v.reasons).join(' · ')}]:[];}):[];
 return {actions:actions.slice(0,3),lessons,vehicles,products,radar:radar(data.news,ctx)};
}
function sameUrl(v,origin){try{const u=new URL(v,origin);return u.origin===origin&&['http:','https:'].includes(u.protocol)&&!u.username&&!u.password?u.href:'';}catch(e){return '';}}
if(typeof module!=='undefined'&&module.exports){module.exports={day,radar,insights,sameUrl};return;}
function mount(root){
 let data,cat;try{data=JSON.parse(root.dataset.daily);cat=JSON.parse(root.closest('[data-abhcp]').dataset.catalog);}catch(e){return;}
 let ctx=null;try{const raw=JSON.parse(localStorage.getItem('abhgs-draft-v1')||'null');ctx=window.ABHGuidedSales?.workflowContext(raw,cat.comparison,cat.product_candidates);}catch(e){}
 const out=insights(data,cat,ctx),q=s=>root.querySelector('[data-abhin-'+s+']');
 function render(where,items,empty){const parent=q(where);if(!parent)return;const ul=document.createElement('ul');for(const r of items){const url=sameUrl(r.url,location.origin);if(!url)continue;const li=document.createElement('li'),a=document.createElement('a'),small=document.createElement('small');a.href=url;a.textContent=r.title;li.append(a);if(r.detail){small.textContent=r.detail;li.append(small);}ul.append(li);}if(!ul.childElementCount){const p=document.createElement('p');p.textContent=empty;parent.replaceChildren(p);}else parent.replaceChildren(ul);}
 q('context').textContent=ctx?.summary?.present?'Aus Ihrem lokalen Beratungsentwurf · '+(ctx.summary.industry||'Branche noch offen'):'Allgemeiner Überblick · keine lokale Beratung aktiv.';
 q('news-label').textContent=out.radar.related?'Themenbezug zur Beratung; weitere Meldungen nach Datum.':'Aktuelle veröffentlichte Meldungen ohne bestätigten Themenbezug.';
 render('actions',out.actions,'Kein veröffentlichtes Beratungswerkzeug vorhanden.');
 render('news',out.radar.items.map(n=>({...n,detail:[n.date,...n.related].filter(Boolean).join(' · ')})),'Keine veröffentlichten Meldungen.');
 render('learn',out.lessons,'Keine veröffentlichten Lernmodule.');
 render('vehicles',out.vehicles,ctx?.summary?.present?'Keine Fahrzeugkandidaten mit dokumentierter Übereinstimmung im Suchbestand.':'Starten Sie eine Beratung zur Eingrenzung der Fahrzeugkandidaten.');
 render('products',out.products,ctx?.summary?.present?'Keine veröffentlichten Kandidaten mit passender Produktwelt.':'Starten Sie eine Beratung zur Recherche nach Systemlösungen.');
}
document.querySelectorAll('[data-abhin]').forEach(mount);
})();
