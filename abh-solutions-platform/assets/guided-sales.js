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
t('craft_tools','Welche Werkzeuge und Maschinen sind täglich dabei?','Gewicht, Zugriff und sichere Befestigung beim Kunden erfragen.',is('industry','Handwerk / Service')),
t('build_material','Welche Maschinen oder Baustoffe werden bewegt?','Lastspitzen und Entladeort konkret erfassen.',is('industry','Bau / GaLaBau')),
t('logistics_route','Wie läuft die Tour vom Depot bis zur letzten Zustellung?','Zeitfenster, Stopps und tägliche Mengen erfassen.',is('industry','Logistik / Zustellung')),
t('cold_process','Welche Waren werden transportiert und wie wird die Temperatur dokumentiert?','Anforderungen mit dem Kunden und Fachpartner besprechen.',is('industry','Lebensmittel / Kühltransport')),
t('municipal_work','Welche saisonalen Aufgaben und Geräte sind vorgesehen?','Sommer- und Wintereinsätze sowie Schnittstellen unterscheiden.',is('industry','Kommunal / Entsorgung')),
t('event_work','Welche Waren und Ausrüstung werden vor Ort benötigt?','Ladeweg und Vor-Ort-Aufbau mitdenken.',is('industry','Handel / Event')),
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
if(a.temperature==='Nein'&&hasCold(a))add('Klärungsbedarf: Temperaturanforderung','Branche oder Transportgut weist auf Kühlbedarf hin, obwohl keine Temperaturanforderung angegeben ist. Mit dem Kunden klären.');
if(kg(a.weight)&&a.class==='Bis 3,5 t'&&kg(a.weight)>=3500)add('Klärungsbedarf: Ladungsgewicht','Das angegebene Ladungsgewicht lässt keinen Spielraum für Fahrzeug, Aufbau oder Personen in dieser Gesamtgewichtsklasse.');
if(a.tow==='Ja')add('Anhängerkombination prüfen','Zuggesamtmasse, Anhänge- und Stützlast sowie Fahrerlaubnis bestätigen.');
if(a.timing==='Sofort / kurzfristig')add('Verfügbarkeit priorisieren','Im Fahrzeugfinder sofort verfügbare Fahrzeuge prüfen und den Liefertermin beim Anbieter bestätigen.');
add('Technische Auslegung final bestätigen','Nutzlast nach Aufbau, Einbauten, Personen und Ladung, Achslasten, Abmessungen und Aufbauherstellerfreigaben mit konkreten Fahrzeugdaten prüfen.');
return out;}
const coach={
 'Handwerk / Service':['Werkstatt vor Ort','Welche Werkzeuge, Ersatzteile und Maschinen müssen mit?','Arbeitsplatz, Regale, Strom und Lastverteilung prüfen.'],
 'Bau / GaLaBau':['Baustelle und Material','Wie kommen Material, Maschinen und Schüttgut zur Baustelle?','Nutzlast, Entladetechnik und Anhängerbetrieb klären.'],
 'Logistik / Zustellung':['Tour und Ladeprozess','Wie viele Stopps und welche Ladeeinheiten fallen täglich an?','Ladevolumen, Ladebordwand und Umschlagzeiten klären.'],
 'Lebensmittel / Kühltransport':['Kühlkette','Welche Temperatur muss während der gesamten Tour eingehalten werden?','Thermische Anforderungen, Reinigung und Türöffnungen klären.'],
 'Kommunal / Entsorgung':['Wechselnde Einsätze','Welche saisonalen und speziellen Aufgaben gibt es?','Schnittstellen, Geräte und wechselnde Lasten klären.'],
 'Handel / Event':['Material und Aufbau','Welche Ware wird transportiert und vor Ort aufgebaut?','Ladewege, Schutz und Strombedarf klären.'],
 'Andere Branche':['Anwendung verstehen','Wie sieht ein typischer Arbeitstag aus?','Anforderungen aufnehmen, bevor ein Fahrzeug festgelegt wird.']
};
const glossary={weight:'Nutzlast: Gewicht, das nach Abzug des tatsächlichen Fahrzeuggewichts von der zulässigen Gesamtmasse übrig bleibt; Personen und Einbauten berücksichtigen.',class:'Zulässige Gesamtmasse: Obergrenze für Fahrzeug plus Insassen, Aufbau und Ladung.',dock:'Ladekante: Höhe der Ladefläche über dem Boden; relevant für Rampen und Hubwagen.',lift_load:'Lastschwerpunkt: Abstand des Lastmittelpunkts zum Lastaufnahmepunkt; beeinflusst die zulässige Tragfähigkeit.',tow:'Stützlast: senkrechte Kraft des Anhängers auf die Kupplung. Sie muss zur konkreten Kombination passen.',secure:'Formschluss: Ladung wird durch geeignete Begrenzungen gegen Verschieben gehalten.',temp_range:'Kühlkette: Einhaltung der geforderten Temperatur über die gesamte Transportdauer.',trailer_body:'Nebenantrieb: Schnittstelle, die Leistung des Fahrzeugs für Zusatzaggregate bereitstellt.',drive:'Reichweite: abhängig vom tatsächlichen Fahrprofil, Gewicht, Wetter und Zusatzverbrauch.'};
const kg=x=>{if(typeof x==='number')return Number.isFinite(x)&&x>0?x:null;const s=String(x??'').trim().replace(/\s*kg$/i,'');const normalized=/^\d{1,3}(?:\.\d{3})+(?:,\d+)?$/.test(s)?s.replace(/\./g,'').replace(',','.'):s.replace(',','.');return /^\d+(?:\.\d+)?$/.test(normalized)&&Number(normalized)>0&&Number.isFinite(Number(normalized))?Number(normalized):null;};
const hasCold=a=>a.temperature==='Ja'||a.cargo==='Lebensmittel / Kühlware'||a.purpose==='Temperaturgeführte Waren'||a.industry==='Lebensmittel / Kühltransport';
const norm=v=>String(v??'').toLocaleLowerCase('de-DE');
function systemNeeds(a){let out=[];const add=(id,label,why)=>out.push({id,label,why});if(a.storage==='Ja'||a.workplace==='Ja'||a.industry==='Handwerk / Service')add('storage','Fahrzeugeinrichtung','Arbeitsplätze und sichere Befestigung prüfen.');if(a.secure&&a.secure!==UNKNOWN&&a.secure!=='Noch zu ermitteln')add('secure','Ladungssicherung','Sicherungskonzept fachlich auslegen.');if(hasCold(a))add('cooling','Kühltechnik','Temperaturanforderungen separat bestätigen.');if(['Ladebordwand','Hubwagen','Kran'].includes(a.loading))add('loading','Verladetechnik','Tragfähigkeit und Schnittstellen prüfen.');if(a.power==='Ja')add('power','Energieversorgung','Verbrauch und Laufzeit klären.');if(a.security==='Ja')add('security','Zugangsschutz','Schutzkonzept abstimmen.');if(a.lighting==='Ja')add('lighting','Beleuchtung','Arbeits- und Sichtbereiche klären.');return out;}
// Product worlds indicate consultation relevance, never technical compatibility.
function systemCandidates(a,products){const needs=systemNeeds(a),out=[];if(!Array.isArray(products))return out;const seen=new Set();for(const product of products){if(!product||!Number.isSafeInteger(Number(product.id))||Number(product.id)<=0||typeof product.title!=='string'||!Array.isArray(product.worlds)||seen.has(String(product.id)))continue;seen.add(String(product.id));const reasons=needs.filter(n=>product.worlds.includes(n.id));if(reasons.length)out.push({product,reasons});}return out.sort((x,y)=>y.reasons.length-x.reasons.length||x.product.title.localeCompare(y.product.title,'de'));}
function selectedSystems(ids,products){if(!Array.isArray(ids)||!Array.isArray(products))return [];const seen=new Set();return ids.slice(0,12).flatMap(id=>{const key=String(id);if(seen.has(key)||!/^\d+$/.test(key))return [];seen.add(key);const p=products.find(x=>x&&String(x.id)===key&&typeof x.title==='string');return p?[p]:[];});}
function systemReport(a,ids,products){const candidates=systemCandidates(a,products);return selectedSystems(ids,products).flatMap(p=>{const c=candidates.find(x=>String(x.product.id)===String(p.id));return [p.title+' | '+p.partner+(p.sku?' | '+p.sku:''),c?'Bedarf: '+c.reasons.map(x=>x.label).join(', '):'Manuell ausgewählt – Bedarf gesondert prüfen.',p.application?'Dokumentierter Einsatzbereich: '+p.application:'Einsatzbereich nicht dokumentiert.',p.source?'Quelle: '+p.source+(p.source_date?' (Stand '+p.source_date+')':''):'Keine Quellenangabe vorhanden.', 'Fahrzeugzuordnung, Gewicht, Schnittstellen und Einbau durch Fachpartner bestätigen lassen.'];});}
function matchCatalog(a,vehicles){
 const bodyTokens={'Kastenwagen':['kastenwagen'],'Koffer':['koffer'],'Kühlkoffer':['kühl','kuhl'],'Pritsche':['pritsche'],'Kipper':['kipper']};
 const industries={'Handwerk / Service':['handwerk','dienstleistung','service','werkstatt','kundendienst'],'Bau / GaLaBau':['bau','kipper','pritsche','landwirtschaft'],'Logistik / Zustellung':['logistik','transport','paket'],'Lebensmittel / Kühltransport':['lebensmittel','kühl','pharma','frischdienst'],'Kommunal / Entsorgung':['kommun'],'Handel / Event':['handel','event']};
 const result=[],excluded=[];for(const v of (Array.isArray(vehicles)?vehicles:[])){
 if(!v||!['available','on_request','preparing'].includes(v.status))continue;
 const hits=[],unknowns=[],conflicts=[];const check=(label,known,pass,detail)=>{if(!known)unknowns.push(label);else if(pass)hits.push(label+(detail?' ('+detail+')':''));else conflicts.push(label+(detail?' ('+detail+')':''));};
 const body=norm(v.body_type+' '+v.vehicle_type),industry=norm([v.application,...(Array.isArray(v.zielbranche)?v.zielbranche:[]),v.body_type].join(' '));
 if(industries[a.industry]){if(industries[a.industry].some(t=>industry.includes(t)))hits.push('Branchenbezug laut Katalog');else unknowns.push('Branchenbezug prüfen');}
 if(bodyTokens[a.body])check('Aufbauwunsch',!!(v.body_type||v.vehicle_type),bodyTokens[a.body].some(t=>body.includes(t)),v.body_type||v.vehicle_type);
 if(hasCold(a)){const cold=Array.isArray(v.kuehltechnik)&&v.kuehltechnik.length>0||/kühl|kuhl/.test(body);if(cold)hits.push('Kühlaufbau/Kühltechnik dokumentiert');else unknowns.push('Kühltechnik nicht bestätigt');unknowns.push('Konkreten Temperaturbereich bestätigen');}
 if(a.drive==='Diesel'||a.drive==='Elektro')check('Antrieb',!!v.antriebsart,a.drive===v.antriebsart,v.antriebsart);
 const payload=kg(v.nutzlast),required=kg(a.weight);if(required)check('Katalognutzlast mindestens '+required+' kg',payload!==null,payload>=required,payload?payload+' kg':'');else if(a.weight&&a.weight!==UNKNOWN)unknowns.push('Ladungsgewicht nicht eindeutig numerisch');
 const mass=kg(v.zulaessiges_gesamtgewicht);if(['Bis 3,5 t','Über 3,5 t bis 7,5 t','Über 7,5 t'].includes(a.class)){const pass=a.class==='Bis 3,5 t'?mass<=3500:a.class==='Über 3,5 t bis 7,5 t'?mass>3500&&mass<=7500:mass>7500;check('Gewichtsklasse',mass!==null,pass,mass?mass+' kg':'');}
 if(a.license==='Nur Klasse B'){check('Dokumentierte Fahrerlaubnisklasse B',!!v.fuehrerscheinklasse,v.fuehrerscheinklasse==='B',v.fuehrerscheinklasse);}
 if(a.loading==='Ladebordwand')check('Ladebordwand', ['yes','no'].includes(v.ladebordwand_vorhanden),v.ladebordwand_vorhanden==='yes');
 if(a.tow==='Ja'){check('Anhängerkupplung',['yes','no'].includes(v.anhaengerkupplung),v.anhaengerkupplung==='yes');unknowns.push('Anhänge- und Stützlast der Kombination bestätigen');}
 if(a.people&&a.people!==UNKNOWN){let req=a.people==='Mehr als 3'?4:Number(a.people),seats=kg(v.anzahl_sitzplaetze);if(Number.isFinite(req))check('Sitzplätze',seats!==null,seats>=req,seats?String(seats):'');}
 if(a.condition==='Nein')check('Kein Gebrauchtfahrzeug',['Neufahrzeug','Gebrauchtfahrzeug'].includes(v.fahrzeugzustand),v.fahrzeugzustand==='Neufahrzeug',v.fahrzeugzustand);
 if(a.timing==='Sofort / kurzfristig'&&v.status==='available')hits.push('Laut Katalog sofort verfügbar');else if(a.timing==='Sofort / kurzfristig')unknowns.push('Kurzfristige Verfügbarkeit bestätigen');
 const item={vehicle:v,hits,unknowns,conflicts};if(conflicts.length)excluded.push(item);else if(hits.length)result.push(item);
 }result.sort((a,b)=>b.hits.length-a.hits.length||a.unknowns.length-b.unknowns.length||a.vehicle.id-b.vehicle.id);return {result,excluded};
}
function finderParams(a,matching){const p={};if(['Diesel','Elektro'].includes(a.drive))p.abh_x_antriebsart=a.drive;const weight=kg(a.weight);if(weight)p.abh_xmin_nutzlast=String(weight);if(a.timing==='Sofort / kurzfristig')p.abh_sort='available';if(['Kastenwagen','Koffer','Kühlkoffer','Pritsche','Kipper'].includes(a.body)&&matching.length&&matching.every(x=>x.vehicle.body_type===matching[0].vehicle.body_type)&&matching[0].vehicle.body_type)p.abh_body_type=matching[0].vehicle.body_type;return p;}
function pdfBytes(lines,title="ABH Solutions | Beratungsprotokoll"){
 // WinAnsi PDF core fonts; all document strings encoded as hex, never executable PDF syntax.
 const chars={'€':128,'–':150,'—':151,'‘':145,'’':146,'“':147,'”':148,'…':133,'✓':43,'→':62,'×':215,'·':183};
 const hex=s=>Array.from(String(s),c=>{const n=chars[c]??c.charCodeAt(0);return (n>=32&&n<=255?n:63).toString(16).padStart(2,'0');}).join('');
 // Conservative Helvetica glyph estimates, using the available page width.
 const wrap=(s,size)=>{const width=t=>Array.from(t,c=>/[ilI.,:;!|\s]/.test(c)?0.35:/[MW@%]/.test(c)?1:/[A-ZÄÖÜ]/.test(c)?0.82:0.68).reduce((a,b)=>a+b,0)*size;let out=[],row='';for(let word of String(s).replace(/[\r\n\t]+/g,' ').split(/\s+/)){while(width(word)>480){if(row){out.push(row);row='';}let n=1;while(n<word.length&&width(word.slice(0,n+1))<=480)n++;out.push(word.slice(0,n));word=word.slice(n);}if(row&&width(row+' '+word)>480){out.push(row);row=word;}else row+=(row?' ':'')+word;}if(row)out.push(row);return out.length?out:[''];};
 const pages=[];let page=[],y=730;const flush=()=>{pages.push(page);page=[];y=730;};
 for(const item of lines){const heading=item.kind==='heading',size=heading?13:10,rows=wrap(item.text,size),height=heading?21:15;if(heading&&y<95)flush();for(const line of rows){if(y<60)flush();page.push('BT /'+(heading?'F2':'F1')+' '+size+' Tf 0.079 0.137 0.247 rg 42 '+y+' Td <'+hex(line)+'> Tj ET');y-=height;}if(heading)y-=4;}if(page.length||!pages.length)flush();
 const objects=['','<< /Type /Catalog /Pages 2 0 R >>','', '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>','<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>'];let kids=[];
 pages.forEach((commands,i)=>{const pageId=objects.length,streamId=pageId+1;kids.push(pageId+' 0 R');const header='0.063 0.145 0.267 rg 0 760 595 82 re f\nBT /F2 22 Tf 1 1 1 rg 42 790 Td <'+hex(title)+'> Tj ET\n';const footer='BT /F1 9 Tf 0.32 0.39 0.47 rg 42 32 Td <'+hex('Keine technische Freigabe | Seite '+(i+1)+' von '+pages.length)+'> Tj ET';const stream=header+commands.join('\n')+'\n'+footer;objects.push('<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents '+streamId+' 0 R >>','<< /Length '+stream.length+' >>\nstream\n'+stream+'\nendstream');});objects[2]='<< /Type /Pages /Kids ['+kids.join(' ')+'] /Count '+pages.length+' >>';let pdf='%PDF-1.4\n',offset=[0];for(let i=1;i<objects.length;i++){offset[i]=pdf.length;pdf+=i+' 0 obj\n'+objects[i]+'\nendobj\n';}const xref=pdf.length;pdf+='xref\n0 '+objects.length+'\n0000000000 65535 f \n';for(let i=1;i<objects.length;i++)pdf+=String(offset[i]).padStart(10,'0')+' 00000 n \n';pdf+='trailer\n<< /Size '+objects.length+' /Root 1 0 R >>\nstartxref\n'+xref+'\n%%EOF\n';return new Uint8Array(Array.from(pdf,c=>c.charCodeAt(0)));
}

function draftSummary(raw){
 const a=clean(raw&&raw.answers),remaining=open(a),total=active(a).filter(x=>!optional.has(x.id)).length;
 const validId=x=>/^\d{1,15}$/.test(String(x??''))&&Number.isSafeInteger(Number(x))&&Number(x)>0;
 const systems=[...new Set((Array.isArray(raw?.systems)?raw.systems:[]).filter(validId).map(String))].slice(0,12);
 const vehicle=validId(raw?.vehicleChoice)?String(raw.vehicleChoice):'';
 const phase=Number.isInteger(raw?.step)?Math.max(0,Math.min(8,raw.step)):0;
 const present=Object.values(a).some(v=>v!=='')||systems.length>0||!!vehicle||(Number.isInteger(raw?.step)&&raw.step>0&&raw.step<=8);
 const topics=['beratung','beratung','fahrzeug','fahrzeug','fahrzeug','loesung','loesung','praxis'];
 const gaps={beratung:0,fahrzeug:0,loesung:0,praxis:0};
 for(const question of remaining){const i=steps.findIndex(s=>s.questions.includes(question));if(topics[i])gaps[topics[i]]++;}
 return {present,phase,phaseTitle:steps[phase].title,done:total-remaining.length,total,remaining:remaining.map(x=>x.label),gaps,systems,vehicle,industry:a.industry&&a.industry!==UNKNOWN?a.industry:'',warnings:present?findings(a).filter(x=>x.heading!=='Technische Auslegung final bestätigen').map(x=>x.heading):[]};
}
function workflowContext(raw,vehicles,products){
 const a=clean(raw&&raw.answers), summary=draftSummary(raw), matching=matchCatalog(a,vehicles);
 return {summary,needs:summary.present?systemNeeds(a):[],matches:summary.present?matching.result.map(x=>({id:String(x.vehicle.id),hits:x.hits,unknowns:x.unknowns})):[],conflicts:summary.present?matching.excluded.map(x=>({id:String(x.vehicle.id),conflicts:x.conflicts,hits:x.hits,unknowns:x.unknowns})):[],products:summary.present?systemCandidates(a,products).map(x=>({id:String(x.product.id),reasons:x.reasons.map(r=>r.label)})):[]};
}
const api={workflowContext,steps,active,clean,open,findings,UNKNOWN,matchCatalog,finderParams,systemNeeds,systemCandidates,selectedSystems,systemReport,pdfBytes,kg,draftSummary};
if(typeof module!=='undefined'&&module.exports){module.exports=api;return;}
window.ABHGuidedSales=Object.freeze({draftSummary,workflowContext,pdfBytes});
const key='abhgs-draft-v1';
function node(tag,text,cls){const e=document.createElement(tag);if(text)e.textContent=text;if(cls)e.className=cls;return e;}
function mount(root){
 const nav=root.querySelector('.abhgs-nav'),main=root.querySelector('.abhgs-main'),side=root.querySelector('.abhgs-aside'),progress=root.querySelector('.abhgs-progress');
 let saved;try{saved=JSON.parse(localStorage.getItem(key)||'null');}catch(e){}
 const mode=new URLSearchParams(location.search).get('abhgs_mode');
 if(mode==='new'||mode==='report'){
  if(mode==='new'&&(!draftSummary(saved).present||window.confirm('Eine neue Beratung beginnen? Der aktuelle lokale Beratungsentwurf wird dabei gelöscht.'))){saved=null;try{localStorage.removeItem(key);}catch(e){}}
  else if(mode==='report'&&draftSummary(saved).present){saved={...saved,step:8};}
  try{const u=new URL(location.href);u.searchParams.delete('abhgs_mode');history.replaceState(null,'',u.href);}catch(e){}
 }
 let a=clean(saved&&saved.answers),step=Number.isInteger(saved&&saved.step)?Math.max(0,Math.min(8,saved.step)):0,storage=true;
 let catalog={vehicles:[],limited:false};try{catalog=JSON.parse(root.dataset.catalog||'{}');}catch(e){}
 const params=new URLSearchParams(location.search),vehicle=params.get('vehicle');
 if(!Array.isArray(catalog.vehicles))catalog.vehicles=[];
 const context=vehicle&&/^\d{1,10}$/.test(vehicle)&&catalog.vehicles.some(v=>String(v.id)===vehicle)?vehicle:'';
 const products=Array.isArray(catalog.systems?.products)?catalog.systems.products:[];
 let chosen=selectedSystems(saved?.systems,products).map(p=>String(p.id)),vehicleChoice=String(context||saved?.vehicleChoice||'');
 const incoming=params.get('system_product');if(incoming&&products.some(p=>String(p.id)===incoming)&&!chosen.includes(incoming)&&chosen.length<12)chosen.push(incoming);
 if(incoming){try{const u=new URL(location.href);u.searchParams.delete('system_product');history.replaceState(null,'',u.href);}catch(e){}}
 function chosenVehicle(){return matchCatalog(a,catalog.vehicles).result.find(x=>String(x.vehicle.id)===vehicleChoice);}
 function vehicleReport(){const match=chosenVehicle();return match?[match.vehicle.title+' | '+match.vehicle.status_label,'Dokumentiert: '+match.hits.join('; '),'Offene Eignungsprüfung: '+(match.unknowns.join('; ')||'Technische Freigabe erforderlich')]:['Kein Fahrzeug aus der aktuellen Vorauswahl ausgewählt.'];}
 function toggleSystem(id){id=String(id);if(chosen.includes(id))chosen=chosen.filter(x=>x!==id);else if(chosen.length<12)chosen=[...chosen,id];save();render();const el=main.querySelector('[data-system-choice="'+id+'"]');if(el)el.focus();}

 const save=()=>{try{localStorage.setItem(key,JSON.stringify({answers:a,step,systems:chosen,vehicleChoice}));}catch(e){storage=false;}};
 function button(label,fn,cls){let b=node('button',label,cls);b.type='button';b.addEventListener('click',fn);return b;}
 function jump(i){step=i;save();render();main.querySelector('h3').focus();}
 function update(){save();renderSide();renderNav();}
 function renderNav(){nav.replaceChildren();steps.forEach((s,i)=>{const qs=s.questions.filter(x=>!x.when||x.when(a));const done=qs.length&&qs.filter(x=>!optional.has(x.id)).every(x=>a[x.id]&&a[x.id]!==UNKNOWN&&a[x.id]!=='Noch zu ermitteln'&&a[x.id]!=='Offen');let b=button((i+1)+'. '+s.title+(done?' ✓':''),()=>jump(i),'abhgs-step');if(i===step)b.setAttribute('aria-current','step');nav.append(b);});const total=active(a).filter(x=>!optional.has(x.id)).length,done=total-open(a).length;progress.replaceChildren(node('strong','Phase '+(step+1)+' von '+steps.length),node('span',done+' von '+total+' geklärt'));const bar=node('progress');bar.max=total;bar.value=done;bar.setAttribute('aria-label','Geklärte Fragen');progress.append(bar);}
 function renderSide(){side.replaceChildren(node('h4','Verkaufscoach'));const c=coach[a.industry];if(c){side.append(node('strong',c[0]),node('p',c[1]),node('p',c[2],'abhgs-coach-tip'));}const warnings=findings(a).filter(x=>x.heading.startsWith('Klärungsbedarf')||x.heading==='Fachprüfung erforderlich');if(warnings.length){side.append(node('h4','Jetzt beachten'));warnings.forEach(w=>side.append(node('strong',w.heading),node('p',w.detail)));}const qs=steps[step].questions.filter(x=>!x.when||x.when(a));const next=qs.find(x=>!optional.has(x.id)&&(!a[x.id]||a[x.id]===UNKNOWN));if(next)side.append(node('strong',next.label),node('p',next.tip));else side.append(node('p','Sie können jederzeit zurückgehen und Antworten korrigieren.'));
 side.append(node('h4','Offene Fragen: '+open(a).length));side.append(node('p',storage?'Entwurf wird lokal gespeichert.':'Lokale Speicherung nicht verfügbar. Bitte Ergebnis vor dem Schließen sichern.'));
 if(context)side.append(node('p','Einstieg über Fahrzeug-ID '+context+'. Eignung anhand der Beratung prüfen.'));if(incoming&&products.some(p=>String(p.id)===incoming)&&!chosen.includes(incoming)&&chosen.length>=12)side.append(node('p','Die Beratung enthält bereits 12 Systemprodukte. Bitte zuerst eine Auswahl entfernen.'));}
 function reportLines(){const lines=[{kind:'heading',text:'Beratung vom '+new Date().toLocaleDateString('de-DE')},{text:open(a).length+' offene Fragen. Keine verbindliche technische Freigabe.'}];if(context)lines.push({text:'Fahrzeugbezug: ID '+context});const section=(heading,items)=>{lines.push({kind:'heading',text:heading});items.forEach(text=>lines.push({text}));};section('Empfehlungen und Klärungsbedarf',findings(a).flatMap(x=>[x.heading,x.detail]));const m=matchCatalog(a,catalog.vehicles);section('Vorauswahl aus dem Fahrzeugbestand',m.result.length?m.result.slice(0,6).flatMap(x=>[x.vehicle.title+' | '+x.vehicle.status_label,'Dokumentiert: '+x.hits.join('; '),'Offene Eignungsprüfung: '+(x.unknowns.join('; ')||'Technische Freigabe erforderlich')]):['Keine belastbare Vorauswahl aus den vorliegenden Angaben.']);section('Ausgewähltes Fahrzeug – Eignung offen',vehicleReport());section('Systemlösungen – zu prüfen',systemNeeds(a).map(x=>x.label+': '+x.why));section('Ausgewählte Systemprodukte – keine technische Freigabe',systemReport(a,chosen,products).length?systemReport(a,chosen,products):['Keine Systemprodukte ausgewählt.']);section('Offene Fragen',open(a).map(x=>x.label));steps.slice(0,-1).forEach(s=>section(s.title,s.questions.filter(x=>!x.when||x.when(a)).map(x=>x.label+': '+(a[x.id]||(optional.has(x.id)?'Nicht angegeben':UNKNOWN)))));return lines;}
 function downloadPdf(){const blob=new Blob([pdfBytes(reportLines())],{type:'application/pdf'}),url=URL.createObjectURL(blob),link=node('a');link.href=url;link.download='ABH-Beratung-'+new Date().toISOString().slice(0,10)+'.pdf';document.body.append(link);link.click();link.remove();setTimeout(()=>URL.revokeObjectURL(url),30000);}
 function catalogPanel(){const m=matchCatalog(a,catalog.vehicles),sec=node('section',null,'abhgs-matches');sec.append(node('h4','Fahrzeuge zur näheren Prüfung'),node('p','Abgleich mit veröffentlichten Katalogdaten. Keine bestätigte technische Eignung. '+m.excluded.length+' Fahrzeuge mit dokumentiertem Widerspruch ausgeblendet.'));if(catalog.limited)sec.append(node('p','Die Vorauswahl berücksichtigt bis zu 200 aktuelle Einträge.'));if(!m.result.length)sec.append(node('p','Keine belastbare Vorauswahl. Ergänzen Sie weitere Angaben oder öffnen Sie den Fahrzeugfinder.'));m.result.slice(0,6).forEach(x=>{const v=x.vehicle,card=node('article',null,'abhgs-match');if(v.image){const img=node('img');img.src=v.image;img.alt='';img.loading='lazy';card.append(img);}const info=node('div');info.append(node('strong',v.title),node('p',v.status_label),node('p','Dokumentiert: '+x.hits.join('; ')),node('p','Zu prüfen: '+(x.unknowns.join('; ')||'Technische Freigabe erforderlich')));const link=node('a','Fahrzeug ansehen');link.href=v.url;info.append(link);const pick=button(vehicleChoice===String(v.id)?'Fahrzeug ausgewählt ✓':'Fahrzeug zur Beratung auswählen',()=>{vehicleChoice=vehicleChoice===String(v.id)?'':String(v.id);save();render();main.querySelector('[data-vehicle-choice="'+v.id+'"]')?.focus();},'abhgs-secondary');pick.dataset.vehicleChoice=v.id;pick.setAttribute('aria-pressed',String(vehicleChoice===String(v.id)));info.append(pick);card.append(info);sec.append(card);});const sys=node('section');sys.append(node('h4','Systemlösungen für die weitere Beratung'),node('p','Vorschläge nach Produktwelt, nicht nach technischer Kompatibilität. Einbau, Nutzlast und Schnittstellen müssen geprüft werden.'));const needs=systemNeeds(a);if(needs.length){const ul=node('ul');needs.forEach(x=>{const li=node('li',x.label+': '+x.why);if(root.dataset.systemcenter){const link=node('a','Produktwelt ansehen');const u=new URL(root.dataset.systemcenter,location.href);u.searchParams.set('abhsc_world',x.id);link.href=u.href;li.append(document.createTextNode(' '),link);}ul.append(li);});sys.append(ul);}else sys.append(node('p','Noch kein konkreter Zubehörbedarf ermittelt.'));if(root.dataset.systemcenter){const link=node('a','Systempartner Center öffnen','abhgs-secondary');link.href=root.dataset.systemcenter;sys.append(link);}const candidates=systemCandidates(a,products),picked=selectedSystems(chosen,products);
 const shown=[...picked,...candidates.map(x=>x.product).filter(p=>!chosen.includes(String(p.id)))].slice(0,24);
 sys.append(node('h4','Systemprodukte zur Beratung'),node('p',chosen.length+' von maximal 12 ausgewählt.'));
 if(catalog.systems?.limited)sys.append(node('p','Die Vorauswahl enthält bis zu 200 aktuelle Katalogeinträge. Weitere Produkte im Katalog prüfen.'));
 if(!shown.length)sys.append(node('p','Keine veröffentlichten Produkte für diesen Bedarf vorhanden. Die Produktwelten bleiben als Prüfhinweise erhalten.'));
 shown.forEach(p=>{const info=node('article',null,'abhgs-system-card'),c=candidates.find(x=>String(x.product.id)===String(p.id)),isChosen=chosen.includes(String(p.id));
 info.append(node('strong',p.title),node('p',p.partner+(p.sku?' · '+p.sku:'')),node('p',c?'Bedarf: '+c.reasons.map(n=>n.label).join(', '):'Manuell ausgewählt – Bedarf prüfen.'),node('p',p.application||'Einsatzbereich nicht dokumentiert.'));
 const row=node('div',null,'abhgs-system-actions'),link=node('a','Produktdetails');link.href=p.url;row.append(link);
 const select=button(isChosen?'Aus Beratung entfernen':'In Beratung übernehmen',()=>toggleSystem(p.id),'abhgs-secondary');select.dataset.systemChoice=p.id;select.setAttribute('aria-pressed',String(isChosen));select.disabled=!isChosen&&chosen.length>=12;row.append(select);info.append(row);sys.append(info);
 });sec.append(sys);return sec;}
 function report(){let r=node('div',null,'abhgs-report');r.append(node('h4','ABH Beratungsprotokoll'));if(context)r.append(node('p','Fahrzeugbezug: ID '+context+' (Eignung nicht bestätigt)'));r.append(node('p','Erstellt: '+new Date().toLocaleDateString('de-DE')+' · '+open(a).length+' offene Fragen. Keine verbindliche technische Freigabe.'));
 let f=node('section');f.append(node('h4','Empfehlungen und Klärungsbedarf'));findings(a).forEach(item=>{f.append(node('strong',item.heading),node('p',item.detail));});r.append(f);
 const combined=node('section');combined.append(node('h4','Ausgewähltes Fahrzeug – Eignung offen'));vehicleReport().forEach(x=>combined.append(node('p',x)));combined.append(node('h4','Ausgewählte Systemprodukte – keine technische Freigabe'));const sy=systemReport(a,chosen,products);(sy.length?sy:['Keine Systemprodukte ausgewählt.']).forEach(x=>combined.append(node('p',x)));r.append(combined);
 const o=open(a);if(o.length){let s=node('section');s.append(node('h4','Offene Fragen'));let ul=node('ul');o.forEach(x=>ul.append(node('li',x.label)));s.append(ul);r.append(s);}
 steps.slice(0,-1).forEach(s=>{let sec=node('section');sec.append(node('h4',s.title));let dl=node('dl');s.questions.filter(x=>!x.when||x.when(a)).forEach(x=>{dl.append(node('dt',x.label),node('dd',a[x.id]||(optional.has(x.id)?'Nicht angegeben':UNKNOWN)));});sec.append(dl);r.append(sec);});return r;}
 function printReport(){const w=window.open('','_blank');if(!w){alert('Bitte erlauben Sie das Öffnen des Druckfensters.');return;}w.opener=null;w.document.title='ABH Beratungsprotokoll';let style=w.document.createElement('style');style.textContent='body{font:12pt Arial,sans-serif;color:#14233f;margin:24px}h4{font-size:15pt;margin:20px 0 8px}dt{font-weight:bold}dd{margin:0 0 8px}p,dd{overflow-wrap:anywhere}strong{display:block}dt, h4{break-after:avoid}dd{break-before:avoid}section{margin-bottom:20px}@page{margin:15mm}';w.document.head.append(style);w.document.body.append(w.document.importNode(report(),true));w.focus();w.print();}
 function render(){main.replaceChildren();const s=steps[step];let title=node('h3',s.title);title.tabIndex=-1;main.append(title,node('p',s.intro,'abhgs-intro'));
 if(step===8){main.append(catalogPanel(),report());main.append(button('PDF herunterladen',downloadPdf,'abhgs-primary'),button('Drucken',printReport,'abhgs-secondary'));if(root.dataset.finder){let link=node('a','Im Fahrzeugfinder weiterarbeiten','abhgs-secondary');const u=new URL(root.dataset.finder,location.href);Object.entries(finderParams(a,matchCatalog(a,catalog.vehicles).result)).forEach(([k,v])=>u.searchParams.set(k,v));link.href=u.href;main.append(link);}}
 else{s.questions.filter(x=>!x.when||x.when(a)).forEach(x=>{let wrap=node(x.options?'fieldset':'div',null,'abhgs-question');let label=node(x.options?'legend':'label',x.label);const id='abhgs-'+x.id+'-'+root.dataset.instance;const help=node('p',x.tip,'abhgs-tip');help.id=id+'-help';wrap.append(label);if(x.options){const options=node('div',null,'abhgs-options');const icons={'Handwerk / Service':'⚒','Bau / GaLaBau':'▰','Logistik / Zustellung':'▣','Lebensmittel / Kühltransport':'❄','Kommunal / Entsorgung':'⌂','Handel / Event':'▤','Andere Branche':'＋','Elektro':'ϟ','Diesel':'⛽','Ja':'✓','Nein':'×'};[...x.options,UNKNOWN].forEach((v,i)=>{const l=node('label',null,'abhgs-choice');const input=node('input');input.type='radio';input.name=id;input.value=v;input.id=id+'-'+i;input.checked=a[x.id]===v;input.setAttribute('aria-describedby',help.id);const icon=node('span',icons[v]||'○','abhgs-choice-icon');icon.setAttribute('aria-hidden','true');l.append(input,icon,node('span',v));input.addEventListener('change',()=>{a[x.id]=v;save();render();const e=document.getElementById(id+'-'+i);if(e)e.focus();});options.append(l);});wrap.append(options);}else{let control=node('textarea');control.rows=2;control.maxLength=500;control.placeholder='Antwort oder offen lassen';control.id=id;label.htmlFor=id;control.value=a[x.id]||'';control.setAttribute('aria-describedby',help.id);control.addEventListener('input',()=>{a[x.id]=control.value;update();});wrap.append(control);}wrap.append(help);if(glossary[x.id]){let d=node('details',null,'abhgs-glossary');d.append(node('summary','Fachbegriff erklärt'),node('p',glossary[x.id]));wrap.append(d);}main.append(wrap);});}
 let actions=node('div',null,'abhgs-actions');if(step>0)actions.append(button('Zurück',()=>jump(step-1),'abhgs-secondary'));if(step<8)actions.append(button(step===7?'Beratung auswerten':'Weiter',()=>jump(step+1),'abhgs-primary'));main.append(actions);const reset=node('div',null,'abhgs-reset');reset.append(button('Beratung zurücksetzen',()=>{if(confirm('Alle gespeicherten Antworten dieser Beratung löschen?')){a={};step=0;chosen=[];vehicleChoice='';try{localStorage.removeItem(key);}catch(e){}render();}},'abhgs-secondary'));main.append(reset);renderNav();renderSide();}
 save();render();
}
function boot(){document.querySelectorAll('.abhgs').forEach((el,i)=>{el.dataset.instance=i;mount(el);});}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',boot);else boot();
})();
