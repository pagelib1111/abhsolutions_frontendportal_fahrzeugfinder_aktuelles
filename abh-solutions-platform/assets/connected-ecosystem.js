(function(){
'use strict';
const types={module:'Werkzeug',vehicle:'Fahrzeug',product:'Systemprodukt',partner:'Systempartner',news:'Nachricht',lesson:'Lernmodul',event:'Veranstaltung'};
const normalize=v=>String(v??'').toLowerCase().replace(/ä/g,'ae').replace(/ö/g,'oe').replace(/ü/g,'ue').replace(/ß/g,'ss').normalize('NFD').replace(/[\u0300-\u036f]/g,'').replace(/[^a-z0-9]+/g,' ').trim();
const terms=v=>[...new Set(normalize(v).split(' ').filter(t=>t.length>=2&&!['die','der','das','und','mit','fuer','von','nach','suche','finden','bitte','abh'].includes(t)))].slice(0,12);
function rank(rows,q,type=''){
 const words=terms(q);if(q.trim()&&!words.length)return [];
 return rows.filter(r=>!type||r.type===type).map(r=>{let score=0;for(const w of words){if(normalize(r.title).includes(w))score+=5;else if(normalize(r.detail).includes(w))score++;else return null;}return {r,score};}).filter(Boolean).sort((a,b)=>b.score-a.score).map(x=>x.r);
}
function recommendations(rows,s){
 if(!s?.present)return [];
 const selected=rows.filter(r=>(r.type==='vehicle'&&s.vehicle&&String(r.id)===String(s.vehicle))||(r.type==='product'&&Array.isArray(s.systems)&&s.systems.map(String).includes(String(r.id))));
 const topic=Object.entries(s.gaps||{}).filter(x=>x[1]>0).sort((a,b)=>b[1]-a[1])[0]?.[0];
 const lesson=rows.find(r=>r.type==='lesson'&&r.detail===topic);
 const key={beratung:'wizard',fahrzeug:'finder',loesung:'systems',praxis:'coach'}[topic];
 const tool=rows.find(r=>r.type==='module'&&r.id===key);
 return [...(tool?[tool]:[]),...(lesson?[lesson]:[]),...selected.slice(0,5)];
}
function safeUrl(s,origin){try{const u=new URL(s,origin);return u.origin===origin&&!u.username&&!u.password&&['https:','http:'].includes(u.protocol)?u.href:'';}catch(e){return '';}}
if(typeof module!=='undefined'&&module.exports){module.exports={normalize,terms,rank,recommendations,safeUrl};return;}
function mount(root){
 let rows;try{rows=JSON.parse(root.dataset.index);}catch(e){return;}if(!Array.isArray(rows))return;
 const query=root.querySelector('[data-abhe-query]'),type=root.querySelector('[data-abhe-type]'),list=root.querySelector('[data-abhe-results]'),status=root.querySelector('[data-abhe-status]'),more=root.querySelector('[data-abhe-more]');
 rows=rows.filter(r=>r&&types[r.type]&&safeUrl(r.url,location.origin));let limit=12;
 function item(r){const li=document.createElement('li'),a=document.createElement('a'),small=document.createElement('small');a.href=safeUrl(r.url,location.origin);a.textContent=r.title;small.textContent=(r.type==='partner'&&r.detail==='Fahrzeughersteller'?'Aufbauhersteller':types[r.type])+(r.detail?' · '+r.detail:'');li.append(a,small);return li;}
 function render(){const result=rank(rows,query.value.slice(0,120),type.value);list.replaceChildren(...result.slice(0,limit).map(item));status.textContent=result.length?result.length+' Treffer im Suchindex':'Keine passenden Einträge gefunden.';more.hidden=result.length<=limit;if(result.length>limit)status.textContent+=' · '+limit+' angezeigt';}
 const form=root.querySelector('[data-abhe-form]');form.addEventListener('submit',e=>{e.preventDefault();limit=12;render();});form.addEventListener('reset',e=>{e.preventDefault();query.value='';type.value='';limit=12;render();query.focus();});type.addEventListener('change',()=>{limit=12;render();});query.addEventListener('input',()=>{limit=12;render();});more.addEventListener('click',()=>{const previous=limit;limit+=12;render();const next=list.children[previous]?.querySelector('a');if(next)next.focus();});
 try{const s=window.ABHGuidedSales?.draftSummary(JSON.parse(localStorage.getItem('abhgs-draft-v1')||'null'));const rec=recommendations(rows,s);if(rec.length){const target=root.querySelector('[data-abhe-recommend]');const ul=document.createElement('ul');ul.className='abhe-results';ul.append(...rec.map(item));target.append(ul);root.querySelector('[data-abhe-context]').hidden=false;}}catch(e){}
 render();
}
document.querySelectorAll('[data-abhe]').forEach(mount);
})();
