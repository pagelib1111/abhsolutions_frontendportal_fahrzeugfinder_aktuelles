(()=>{'use strict';
const cfg=window.abhspAdvisor;if(!cfg)return;
const keys=Object.keys(cfg.catalog);
const make=(tag,text,cls)=>{const n=document.createElement(tag);if(text!==undefined)n.textContent=text;if(cls)n.className=cls;return n;};
const button=(text,fn,cls)=>{const b=make('button',text,cls||'abhadv-button');b.type='button';b.addEventListener('click',fn);return b;};
const link=(text,url)=>{const a=make('a',text,'abhadv-link');try{const u=new URL(url,location.href);if(u.origin===location.origin)a.href=u.href;}catch(e){}return a;};
document.querySelectorAll('[data-abh-advisor]').forEach((root,index)=>{
const start=root.querySelector('[data-abhadv-start]'),panel=root.querySelector('.abhadv-panel');if(!start||!panel)return;
let step=0,answers={},generation=0;
function focusHeading(h){h.tabIndex=-1;h.focus({preventScroll:true});}
function render(){generation++;panel.hidden=false;start.hidden=true;panel.replaceChildren();
const key=keys[step],group=cfg.catalog[key],progress=make('progress');progress.max=keys.length;progress.value=step+1;progress.setAttribute('aria-label','Fortschritt');panel.append(make('p','Schritt '+(step+1)+' von '+keys.length,'abhadv-step'),progress);const h=make('h3',group.label);panel.append(h);
const choices=make('div',undefined,'abhadv-choices');choices.setAttribute('role','group');choices.setAttribute('aria-label',group.label);
for(const [value,option] of Object.entries(group.options)){const b=button(option[0],()=>{answers[key]=value;render();},'abhadv-choice');b.setAttribute('aria-pressed',String(answers[key]===value));choices.append(b);}panel.append(choices);
const nav=make('div',undefined,'abhadv-nav');if(step>0)nav.append(button('← Zurück',()=>{step--;render();}));else nav.append(button('Abbrechen',()=>{generation++;panel.hidden=true;start.hidden=false;start.focus();}));const next=button(step===keys.length-1?'Fahrzeuge empfehlen →':'Weiter →',()=>{if(!answers[key])return;if(step<keys.length-1){step++;render();}else results();},'abhsp-button');next.disabled=!answers[key];nav.append(next);panel.append(nav);focusHeading(h);}
async function results(){const ticket=++generation;panel.replaceChildren();const h=make('h3','Ihre Fahrzeugempfehlungen');panel.append(h);focusHeading(h);const summary=make('p',keys.map(k=>cfg.catalog[k].options[answers[k]][0]).join(' · '),'abhadv-step');panel.append(summary);const status=make('p','Passende Fahrzeuge werden gesucht …');status.setAttribute('role','status');panel.append(status);const body=make('div');panel.append(body);
const nav=make('div',undefined,'abhadv-nav');nav.append(button('← Angaben ändern',()=>{step=keys.length-1;render();}),button('Neu starten',()=>{step=0;answers={};render();}));panel.append(nav);
try{const url=new URL(cfg.endpoint,location.href);for(const k of keys)url.searchParams.set(k,answers[k]);const response=await fetch(url,{credentials:'same-origin',cache:'no-store'});if(!response.ok)throw Error('HTTP');const data=await response.json();if(ticket!==generation)return;if(!Array.isArray(data.vehicles))throw Error('data');status.textContent=data.total?data.total+' passende Angebote gefunden.':'Aktuell kein Angebot zu allen ausgewählten Kriterien gefunden.';
const grid=make('div',undefined,'abhadv-results');for(const v of data.vehicles){const card=make('article',undefined,'abhadv-result');if(v.image){try{const u=new URL(v.image,location.href);if(['http:','https:'].includes(u.protocol)){const img=make('img');img.src=u.href;img.alt='';img.loading='lazy';card.append(img);}}catch(e){}}card.append(make('p',v.manufacturer||'ABH Fahrzeuglösung','abhadv-step'),make('h4',v.title),make('p',v.status));if(v.matched.length)card.append(make('p','Passende Merkmale: '+v.matched.join(' · ')));card.append(link('Fahrzeug ansehen →',v.url));grid.append(card);}body.append(grid);
body.append(make('p',data.total?'Die Empfehlungen basieren auf den vorhandenen Fahrzeugangaben. Bitte lassen Sie die technische Eignung individuell bestätigen.':'Unser Team unterstützt Sie gerne bei einer individuellen Aufbaulösung.'));body.append(link('Individuelle Beratung anfragen →',cfg.contact),link('Alle Fahrzeuge entdecken →',cfg.finder));}
catch(e){if(ticket===generation){status.textContent='Empfehlungen konnten nicht geladen werden.';body.append(button('Erneut versuchen',results),link('Zum Fahrzeugfinder',cfg.finder));}}}
start.hidden=false;start.addEventListener('click',()=>{step=0;render();});
});
})();