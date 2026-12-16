(function(){
'use strict';
const UNKNOWN='Noch offen', NA='Nicht relevant';
const optional=new Set(['budget','notes']);
const q=(id,label,options,tip,when=null)=>({id,label,options,tip,when});
const t=(id,label,tip,when=null)=>({id,label,options:null,tip,when});
const is=(id,...values)=>a=>values.includes(a[id]);
const steps=[
{title:'Kunde & Einsatz',intro:'Verstehen Sie zuerst die Aufgabe, bevor Sie ein Fahrzeug auswählen.',questions:[
q('industry','In welcher Branche wird das Fahrzeug eingesetzt?',['Handwerk / Service','Bau / GaLaBau','Logistik / Zustellung','Lebensmittel / Kühltransport','Kommunal / Entsorgung','Handel / Event','Andere Branche'], 'Die Branche bestimmt wichtige Folgefragen zu Ladung, Aufbau und Ausstattung.'),
q('purpose','Was ist die Hauptaufgabe?',['Werkzeug und Material mitführen','Waren ausliefern','Schüttgut / Baustoffe','Temperaturgeführte Waren','Personen und Material','Spezialaufgabe'],'Fragen Sie nach dem typischen Arbeitstag, nicht nur nach dem gewünschten Fahrzeug.'),
t('work','Welche besondere Aufgabe oder Arbeitsabläufe gibt es?','Beispiel: tägliche Touren, viele Stopps, Arbeiten direkt aus dem Fahrzeug. Keine Kundennamen eingeben.'),
q('fleet','Wird ein vorhandenes Fahrzeug ersetzt oder ergänzt?',['Ersatz','Erweiterung','Erstfahrzeug'],'Bei einem Ersatz: Was war bisher gut, was hat gestört?'),
t('previous','Was soll sich gegenüber dem bisherigen Fahrzeug verbessern?','Erfragen Sie auch wiederkehrende Schäden, Engpässe und Standzeiten.',is('fleet','Ersatz','Erweiterung'))]},
{title:'Fahrprofil',intro:'Klären Sie Strecken, Einsatzorte und Rahmenbedingungen.',questions:[
q('route','Wo fährt das Fahrzeug überwiegend?',['Stadt / Nahverkehr','Regional','Fernverkehr','Baustelle / Gelände','Gemischt'],'Stadtverkehr und Fernverkehr haben unterschiedliche Anforderungen an Reichweite, Wendigkeit und Ladezugang.'),
q('distance','Welche Tagesfahrleistung ist typisch?',['Unter 50 km','50–150 km','150–300 km','Über 300 km','Stark wechselnd'],'Auch Spitzenfahrleistungen und Rückkehr zum Betrieb erfragen.'),
q('stops','Wie viele Stopps gibt es pro Tag?',['Wenige','Viele','Stark wechselnd'],'Viele Stopps erhöhen die Bedeutung einfacher Zugänge und Ergonomie.'),
q('parking','Wo steht das Fahrzeug nachts?',['Betriebshof','Öffentlicher Raum','Privat / wechselnd'],'Relevant für Laden, Diebstahlschutz und Abmessungen.'),
q('access','Gibt es Höhen-, Breiten- oder Zufahrtsbeschränkungen?',['Ja','Nein'],'Auch Garagen, Tore, Tiefgaragen, Innenstädte und Baustellen beachten.'),
t('access_detail','Welche konkreten Zufahrtsmaße gelten?','Höhe/Breite in Metern und Einfahrtssituation notieren.',is('access','Ja'))]},
{title:'Transportgut & Nutzlast',intro:'Das Transportgut bestimmt die benötigte Ladefläche und die tatsächliche Nutzlast.',questions:[
q('cargo','Was wird hauptsächlich transportiert?',['Paletten / Stückgut','Pakete / Kleinteile','Werkzeug / Material','Schüttgut','Lebensmittel / Kühlware','Sperrgut / Langgut','Gemischt'],'Erfragen Sie auch die größte und schwerste Einzelladung.'),
t('weight','Maximales Gesamtgewicht der Ladung in kg','Bitte tatsächliche Spitzenladung erfragen; Fahrzeug, Aufbau, Personen und Einbauten reduzieren die verbleibende Nutzlast.'),
t('dimensions','Größte Ladeeinheit: Länge × Breite × Höhe','Maße inklusive Verpackung und Paletten erfassen.'),
q('pallets','Werden Paletten transportiert?',['Ja','Nein'],'Anzahl, Typ und Stapelbarkeit bestimmen die benötigte Fläche.'),
t('pallet_count','Wie viele Paletten und welcher Typ?','Euro-, Industrie- oder Sonderpaletten nicht ungeprüft gleichsetzen.',is('pallets','Ja')),
q('temperature','Sind bestimmte Temperaturen erforderlich?',['Ja','Nein'],'Temperaturbereich und Nachweispflichten müssen konkret mit Fachpartnern geklärt werden.'),
t('temp_range','Solltemperatur, Toleranz und Transportdauer','Kühlung nicht allein anhand der Produktkategorie wählen.',a=>a.temperature==='Ja'||a.industry==='Lebensmittel / Kühltransport'||a.purpose==='Temperaturgeführte Waren'||a.cargo==='Lebensmittel / Kühlware'),
q('special','Gibt es besondere Güter oder Schutzanforderungen?',['Gefahrgut / regulierte Güter','Empfindliche Güter','Diebstahlgefährdete Güter','Keine besonderen Anforderungen'],'Für Gefahrgut oder regulierte Transporte fachkundige Prüfung einplanen; dieser Wizard ersetzt keine Vorschriftenprüfung.')]},
{title:'Be- & Entladung',intro:'Wie kommt die Ladung hinein und wieder heraus?',questions:[
q('loading','Wie wird überwiegend be- und entladen?',['Manuell','Gabelstapler','Hubwagen','Ladebordwand','Kran','Gemischt'],'Erfragen Sie Lastgewicht, Ladeort und verfügbare Hilfsmittel.'),
q('loading_side','Von welcher Seite soll geladen werden?',['Heck','Seite','Beide Seiten','Oben'],'Zugänge und Aufbauform müssen die Ladewege ermöglichen.'),
q('dock','Gibt es eine feste Rampe oder definierte Ladekantenhöhe?',['Ja','Nein','Unterschiedliche Ladeorte'],'Die Höhe im beladenen und unbeladenen Zustand berücksichtigen.'),
t('dock_height','Benötigte Ladekantenhöhe in mm','Nicht aus einem Fahrzeugprospekt ableiten; vor Ort messen.',is('dock','Ja')),
t('lift_load','Schwerste Last inkl. Ladehilfe und Plattformbedarf','Tragfähigkeit und tatsächlicher Lastschwerpunkt müssen vom Anbieter bestätigt werden.',is('loading','Ladebordwand','Hubwagen','Kran')),
q('people','Wie viele Personen fahren üblicherweise mit?',['1','2','3','Mehr als 3'],'Personenzahl beeinflusst Sitzplätze, Kabine und verbleibende Nutzlast.')]},
{title:'Basisfahrzeug',intro:'Wählen Sie erst jetzt passende Rahmenbedingungen für das Basisfahrzeug.',questions:[
q('class','Welche Gewichtsklasse kommt infrage?',['Bis 3,5 t','Über 3,5 t bis 7,5 t','Über 7,5 t','Noch zu ermitteln'],'Zulässige Gesamtmasse, Fahrerlaubnis, Achslasten und Nutzlast müssen zusammenpassen.'),
q('license','Welche Fahrerlaubnis ist im Betrieb vorhanden?',['Nur Klasse B','Auch höhere Klassen','Unterschiedlich'],'Die im Einzelfall zulässige Kombination muss geprüft werden; keine pauschale Freigabe.'),
q('drive','Welcher Antrieb kommt infrage?',['Diesel','Elektro','Andere / flexibel'],'Berücksichtigen Sie Strecke, verfügbare Ladeinfrastruktur und Betriebsbedingungen.'),
q('charge','Ist eine geeignete Lademöglichkeit vorhanden?',['Ja','Nein','Geplant'],'Bei elektrischen Fahrzeugen Tagesprofil, Ladezeit, Aufbauverbrauch und reale Reichweite prüfen.',is('drive','Elektro')),
q('tow','Wird regelmäßig ein Anhänger genutzt?',['Ja','Nein'],'Anhänge- und Stützlast, Zuggesamtmasse und Fahrerlaubnis prüfen.'),
t('tow_load','Anhängertyp und beladene Masse','Auf Basis der tatsächlichen Fahrzeugkombination klären.',is('tow','Ja'))]},
{title:'Aufbau & Fahrzeugkonzept',intro:'Die Aufgabe entscheidet, welche Aufbaulösung näher geprüft werden sollte.',questions:[
q('body','Welches Aufbaukonzept wird bevorzugt?',['Kastenwagen','Koffer','Kühlkoffer','Pritsche','Kipper','Spezialaufbau','Noch zu ermitteln'],'Ein Aufbauwunsch ist keine bestätigte technische Kompatibilität.'),
q('weather','Muss die Ladung vor Witterung geschützt werden?',['Ja','Nein','Teilweise'],'Bei offenen Aufbauten Wetterschutz, Abdeckung und Ladungssicherung mitdenken.'),
q('workplace','Wird im oder aus dem Fahrzeug gearbeitet?',['Ja','Nein'],'Ergonomie, Beleuchtung, Belüftung und Energieversorgung können entscheidend sein.'),
t('workspace','Welche Arbeitsplätze und Einbauten sind nötig?','Zum Beispiel Werkbank, Schubladen, Stromversorgung oder Werkzeughalter.',is('workplace','Ja')),
q('trailer_body','Sind besondere mechanische oder elektrische Schnittstellen nötig?',['Ja','Nein'],'Nebenantrieb, Aufbauhersteller-Richtlinien und Schnittstellen prüfen.'),
t('interfaces','Welche Schnittstellen werden benötigt?','Vom Aufbaupartner konkret bestätigen lassen.',is('trailer_body','Ja'))]},
{title:'Ausstattung & Sicherheit',intro:'Verhindern Sie, dass notwendige Zubehör- und Sicherheitslösungen übersehen werden.',questions:[
q('secure','Wie soll die Ladung gesichert werden?',['Zurrpunkte / Schienen','Formschluss / Trennsystem','Spezielle Halterungen','Noch zu ermitteln'],'Sicherungskonzept, zulässige Belastungen und Untergrund mit Fachpartner prüfen.'),
q('storage','Wird eine Fahrzeugeinrichtung benötigt?',['Ja','Nein'],'Gewicht der Einrichtung, sichere Befestigung und Zugriff im Alltag berücksichtigen.'),
q('power','Ist zusätzliche Energieversorgung nötig?',['Ja','Nein'],'Verbraucher, Einschaltdauer und Energiequelle ermitteln.'),
t('power_detail','Welche Verbraucher und Laufzeiten?','Nicht ohne belastbare Lastdaten dimensionieren.',is('power','Ja')),
q('security','Ist besonderer Diebstahl- oder Zugangsschutz gewünscht?',['Ja','Nein'],'Wert der Ladung, Standorte und Zugriff im Betrieb erfragen.'),
q('lighting','Sind zusätzliche Beleuchtungs- oder Sichtsysteme nötig?',['Ja','Nein'],'Arbeitsbereich, Rückwärtsfahrten und Zugänge berücksichtigen.'),
q('cleaning','Gibt es Reinigungs- oder Hygieneanforderungen?',['Ja','Nein'],'Material, Oberflächen, Wasserablauf und Reinigungsvorgaben mit Fachpartner klären.')]},
{title:'Beschaffung & Verfügbarkeit',intro:'Erfassen Sie wirtschaftliche und zeitliche Eckdaten, ohne Preise zu erfinden.',questions:[
q('purchase','Welche Beschaffungsform ist geplant?',['Kauf','Leasing','Miete','Offen'],'Vergleichen Sie Laufzeit, Nutzung und kalkulierte Gesamtkosten erst mit konkreten Angeboten.'),
t('budget','Budgetrahmen (optional, EUR netto)','Nur vom Kunden genannte Werte; keine Schätzung durch den Wizard.'),
q('timing','Wann wird das Fahrzeug benötigt?',['Sofort / kurzfristig','1–3 Monate','3–6 Monate','Später / flexibel'],'Liefertermin unbedingt beim Anbieter bestätigen lassen.'),
q('condition','Gebrauchtfahrzeug ebenfalls möglich?',['Ja','Nein'],'Verfügbarkeit und Zustand separat prüfen.'),
q('service','Welche Serviceanforderungen bestehen?',['Vor-Ort / kurze Standzeiten','Regelmäßige Wartung','Keine besonderen Anforderungen'],'Servicezugang und Ausfallzeiten mit dem Kunden abstimmen.'),
t('notes','Weitere offene Anforderungen (optional)','Keine personenbezogenen Daten; nur fahrzeugbezogene Notizen.')]},
{title:'Beratungsergebnis',intro:'Prüfen Sie die Vollständigkeit und nehmen Sie die nächsten Schritte mit.',questions:[]}
];
function active(a){return steps.flatMap(s=>s.questions.filter(x=>!x.when||x.when(a)));}
function clean(raw){const a={};if(!raw||typeof raw!=='object')return a;for(const x of steps.flatMap(s=>s.questions)){const v=raw[x.id];if(typeof v!=='string')continue;if(x.options){if([...x.options,UNKNOWN].includes(v))a[x.id]=v;}else a[x.id]=v.slice(0,500).trim();}return a;}
function open(a){return active(a).filter(x=>!optional.has(x.id)&&(!a[x.id]||a[x.id]===UNKNOWN||a[x.id]==='Noch zu ermitteln'||a[x.id]==='Offen'));}
function findings(a){const out=[];const add=(heading,detail)=>out.push({heading,detail});
if(a.temperature==='Ja'||a.cargo==='Lebensmittel / Kühlware'||a.industry==='Lebensmittel / Kühltransport'||a.purpose==='Temperaturgeführte Waren')add('Kühl- und Hygienekonzept prüfen','Temperaturbereich, Aufrechterhaltung bei Stopps und Reinigung mit Fachpartner klären. Ein Kühlaufbau kann infrage kommen.');
if(a.cargo==='Schüttgut'||a.purpose==='Schüttgut / Baustoffe')add('Kipper oder Pritsche prüfen','Entladeort, Lastverteilung und Aufbaugewicht bestätigen.');
if(a.industry==='Handwerk / Service'||a.cargo==='Werkzeug / Material'||a.storage==='Ja')add('Fahrzeugeinrichtung prüfen','Werkzeughalter, Regale, Ladungssicherung, ergonomischer Zugriff und Einbaugewicht erfassen.');
if(a.cargo==='Paletten / Stückgut'||a.pallets==='Ja')add('Palettentauglichen Koffer oder Pritsche prüfen','Palettenmaße, Bodenbelastung, Ladewege und tatsächliche Nutzlast verifizieren.');
if(['Ladebordwand','Hubwagen','Kran'].includes(a.loading))add('Verladetechnik abstimmen','Tragfähigkeit, Lastschwerpunkt, Plattformmaße, Einbaugewicht und Schnittstellen vom Fachanbieter bestätigen lassen.');
if(a.drive==='Elektro')add('Elektro-Einsatzprofil prüfen','Reichweite unter realer Beladung, Zusatzverbrauch, Ladezeit und Infrastruktur abgleichen.');
if(a.drive==='Elektro'&&a.charge==='Nein')add('Klärungsbedarf: keine Lademöglichkeit','Vor einer Empfehlung Ladeinfrastruktur und alternative Antriebe besprechen.');
if(a.license==='Nur Klasse B'&&['Über 3,5 t bis 7,5 t','Über 7,5 t'].includes(a.class))add('Klärungsbedarf: Gewichtsklasse und Fahrerlaubnis','Die tatsächlich zulässige Fahrerlaubnis ist vor der Auswahl fachlich zu bestätigen.');
if(a.body==='Pritsche'&&a.weather==='Ja')add('Klärungsbedarf: Witterungsschutz','Geschlossenen Aufbau oder geeignete Abdeckung prüfen.');
if(a.temperature==='Ja'&&['Pritsche','Kipper','Kastenwagen','Koffer'].includes(a.body))add('Klärungsbedarf: Temperaturführung','Spezifische Temperaturausstattung und Aufbaukompatibilität bestätigen.');
if(a.special==='Gefahrgut / regulierte Güter')add('Fachprüfung erforderlich','Regelkonformität, Dokumentation und Eignung durch zuständige Fachleute klären.');
if(a.tow==='Ja')add('Anhängerkombination prüfen','Zuggesamtmasse, Anhänge- und Stützlast sowie Fahrerlaubnis bestätigen.');
if(a.timing==='Sofort / kurzfristig')add('Verfügbarkeit priorisieren','Im Fahrzeugfinder sofort verfügbare Fahrzeuge prüfen und den Liefertermin beim Anbieter bestätigen.');
add('Technische Auslegung final bestätigen','Nutzlast nach Aufbau, Einbauten, Personen und Ladung, Achslasten, Abmessungen und Aufbauherstellerfreigaben mit konkreten Fahrzeugdaten prüfen.');
return out;}
const api={steps,active,clean,open,findings,UNKNOWN};
if(typeof module!=='undefined'&&module.exports){module.exports=api;return;}
const key='abhgs-draft-v1';
function node(tag,text,cls){const e=document.createElement(tag);if(text)e.textContent=text;if(cls)e.className=cls;return e;}
function mount(root){
 const nav=root.querySelector('.abhgs-nav'),main=root.querySelector('.abhgs-main'),side=root.querySelector('.abhgs-aside'),progress=root.querySelector('.abhgs-progress');
 let saved;try{saved=JSON.parse(localStorage.getItem(key)||'null');}catch(e){}
 let a=clean(saved&&saved.answers),step=Number.isInteger(saved&&saved.step)?Math.max(0,Math.min(8,saved.step)):0,storage=true;
 const vehicle=new URLSearchParams(location.search).get('vehicle'); const context=vehicle&&/^\d{1,10}$/.test(vehicle)?vehicle:'';
 const save=()=>{try{localStorage.setItem(key,JSON.stringify({answers:a,step}));}catch(e){storage=false;}};
 function button(label,fn,cls){let b=node('button',label,cls);b.type='button';b.addEventListener('click',fn);return b;}
 function jump(i){step=i;save();render();main.querySelector('h3').focus();}
 function update(){save();renderSide();renderNav();}
 function renderNav(){nav.replaceChildren();steps.forEach((s,i)=>{const qs=s.questions.filter(x=>!x.when||x.when(a));const done=qs.length&&qs.filter(x=>!optional.has(x.id)).every(x=>a[x.id]&&a[x.id]!==UNKNOWN&&a[x.id]!=='Noch zu ermitteln'&&a[x.id]!=='Offen');let b=button((i+1)+'. '+s.title+(done?' ✓':''),()=>jump(i),'abhgs-step');if(i===step)b.setAttribute('aria-current','step');nav.append(b);});progress.textContent='Phase '+(step+1)+' von '+steps.length+' · '+(active(a).filter(x=>!optional.has(x.id)).length-open(a).length)+' von '+active(a).filter(x=>!optional.has(x.id)).length+' geklärt';}
 function renderSide(){side.replaceChildren(node('h4','Beratungshilfe'));const qs=steps[step].questions.filter(x=>!x.when||x.when(a));const next=qs.find(x=>!optional.has(x.id)&&(!a[x.id]||a[x.id]===UNKNOWN));if(next)side.append(node('strong',next.label),node('p',next.tip));else side.append(node('p','Sie können jederzeit zurückgehen und Antworten korrigieren.'));
 side.append(node('h4','Offene Fragen: '+open(a).length));side.append(node('p',storage?'Entwurf wird lokal gespeichert.':'Lokale Speicherung nicht verfügbar. Bitte Ergebnis vor dem Schließen sichern.'));
 if(context)side.append(node('p','Einstieg über Fahrzeug-ID '+context+'. Eignung anhand der Beratung prüfen.'));side.append(button('Beratung zurücksetzen',()=>{if(confirm('Alle gespeicherten Antworten dieser Beratung löschen?')){a={};step=0;try{localStorage.removeItem(key);}catch(e){}render();}},'abhgs-secondary'));}
 function report(){let r=node('div',null,'abhgs-report');r.append(node('h4','ABH Beratungsprotokoll'));if(context)r.append(node('p','Fahrzeugbezug: ID '+context+' (Eignung nicht bestätigt)'));r.append(node('p','Erstellt: '+new Date().toLocaleDateString('de-DE')+' · '+open(a).length+' offene Fragen. Keine verbindliche technische Freigabe.'));
 let f=node('section');f.append(node('h4','Empfehlungen und Klärungsbedarf'));findings(a).forEach(item=>{f.append(node('strong',item.heading),node('p',item.detail));});r.append(f);
 const o=open(a);if(o.length){let s=node('section');s.append(node('h4','Offene Fragen'));let ul=node('ul');o.forEach(x=>ul.append(node('li',x.label)));s.append(ul);r.append(s);}
 steps.slice(0,-1).forEach(s=>{let sec=node('section');sec.append(node('h4',s.title));let dl=node('dl');s.questions.filter(x=>!x.when||x.when(a)).forEach(x=>{dl.append(node('dt',x.label),node('dd',a[x.id]||(optional.has(x.id)?'Nicht angegeben':UNKNOWN)));});sec.append(dl);r.append(sec);});return r;}
 function printReport(){const w=window.open('','_blank');if(!w){alert('Bitte erlauben Sie das Öffnen des Druckfensters.');return;}w.opener=null;w.document.title='ABH Beratungsprotokoll';let style=w.document.createElement('style');style.textContent='body{font:12pt Arial,sans-serif;color:#14233f;margin:24px}h4{font-size:15pt;margin:20px 0 8px}dt{font-weight:bold}dd{margin:0 0 8px}p,dd{overflow-wrap:anywhere}strong{display:block}dt, h4{break-after:avoid}dd{break-before:avoid}section{margin-bottom:20px}@page{margin:15mm}';w.document.head.append(style);w.document.body.append(w.document.importNode(report(),true));w.focus();w.print();}
 function render(){main.replaceChildren();const s=steps[step];let title=node('h3',s.title);title.tabIndex=-1;main.append(title,node('p',s.intro,'abhgs-intro'));
 if(step===8){main.append(report());main.append(button('Drucken / als PDF speichern',printReport,'abhgs-primary'));if(root.dataset.finder){let link=node('a','Im Fahrzeugfinder weiterarbeiten','abhgs-secondary');link.href=root.dataset.finder;main.append(link);}}
 else{s.questions.filter(x=>!x.when||x.when(a)).forEach(x=>{let wrap=node('div',null,'abhgs-question');let label=node('label',x.label);const id='abhgs-'+x.id+'-'+root.dataset.instance;label.htmlFor=id;let control;if(x.options){control=node('select');let blank=node('option','Bitte auswählen');blank.value='';control.append(blank);[...x.options,UNKNOWN].forEach(v=>{let o=node('option',v);o.value=v;control.append(o);});}else{control=node('textarea');control.rows=2;control.maxLength=500;control.placeholder='Antwort oder offen lassen';}control.id=id;control.value=a[x.id]||'';const help=node('p',x.tip,'abhgs-tip');help.id=id+'-help';control.setAttribute('aria-describedby',help.id);control.addEventListener('input',()=>{a[x.id]=control.value;update();});if(x.options)control.addEventListener('change',()=>{const focused=x.id;render();const e=document.getElementById('abhgs-'+focused+'-'+root.dataset.instance);if(e)e.focus();});wrap.append(label,control,help);main.append(wrap);});}
 let actions=node('div',null,'abhgs-actions');if(step>0)actions.append(button('Zurück',()=>jump(step-1),'abhgs-secondary'));if(step<8)actions.append(button(step===7?'Beratung auswerten':'Weiter',()=>jump(step+1),'abhgs-primary'));main.append(actions);renderNav();renderSide();}
 render();
}
function boot(){document.querySelectorAll('.abhgs').forEach((el,i)=>{el.dataset.instance=i;mount(el);});}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',boot);else boot();
})();
