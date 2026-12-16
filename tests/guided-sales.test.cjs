const assert=require('node:assert/strict');
const {steps,active,clean,open,findings,UNKNOWN}=require('../abh-solutions-platform/assets/guided-sales.js');
let count=0; function test(name,fn){fn();count++;console.log('PASS '+name);}
const ids=steps.flatMap(s=>s.questions.map(q=>q.id)); 
test('nine phases and unique IDs',()=>{assert.equal(steps.length,9);assert.equal(ids.length,new Set(ids).size);assert.ok(ids.length>=40)});
test('cargo conditional',()=>{assert(!active({}).some(q=>q.id==='temp_range'));assert(active({cargo:'Lebensmittel / Kühlware'}).some(q=>q.id==='temp_range'))});
test('electric follow-up',()=>{assert(active({drive:'Elektro'}).some(q=>q.id==='charge'));assert(!active({drive:'Diesel'}).some(q=>q.id==='charge'))});
test('ramp follow-up',()=>assert(active({dock:'Ja'}).some(q=>q.id==='dock_height')));
test('trailer follow-up',()=>assert(active({tow:'Ja'}).some(q=>q.id==='tow_load')));
test('workbench follow-up',()=>assert(active({workplace:'Ja'}).some(q=>q.id==='workspace')));
test('unknown is open',()=>assert(open({industry:UNKNOWN}).some(q=>q.id==='industry')));
test('optional fields excluded',()=>assert(!open({}).some(q=>['budget','notes'].includes(q.id))));
test('stale hidden answer excluded',()=>assert(!active({drive:'Diesel',charge:'Ja'}).some(q=>q.id==='charge')));
test('invalid input ignored',()=>assert.deepEqual(clean({industry:'bad',route:[],__proto__:null,notes:' x '}),{notes:'x'}));
test('stored text constrained',()=>assert.equal(clean({notes:'a'.repeat(800)}).notes.length,500));
test('nonobject storage safe',()=>assert.deepEqual(clean(null),{}));
test('license conflict',()=>assert(findings({license:'Nur Klasse B',class:'Über 7,5 t'}).some(x=>x.heading.includes('Fahrerlaubnis'))));
test('electric no charging',()=>assert(findings({drive:'Elektro',charge:'Nein'}).some(x=>x.heading.includes('keine Lademöglichkeit'))));
test('cooling and inappropriate body',()=>assert(findings({temperature:'Ja',body:'Pritsche'}).some(x=>x.heading.includes('Temperaturführung'))));
test('regulated cargo requires expertise',()=>assert(findings({special:'Gefahrgut / regulierte Güter'}).some(x=>x.heading.includes('Fachprüfung'))));
test('urgent availability',()=>assert(findings({timing:'Sofort / kurzfristig'}).some(x=>x.heading.includes('Verfügbarkeit'))));
test('all paths preserve technical verification',()=>assert(findings({}).some(x=>x.heading.includes('final bestätigen'))));
console.log(count+' logic tests passed; '+ids.length+' defined questions.');
const {matchCatalog,finderParams,systemNeeds,pdfBytes,kg}=require('../abh-solutions-platform/assets/guided-sales.js');
const vehicles=[
{id:1,title:'Service',status:'on_request',body_type:'Werkstattausbau',vehicle_type:'Kastenwagen',application:'Handwerk und Service',antriebsart:'Diesel',nutzlast:'850',zulaessiges_gesamtgewicht:'3500',fuehrerscheinklasse:'B',anhaengerkupplung:'yes',anzahl_sitzplaetze:'3',fahrzeugzustand:'Neufahrzeug'},
{id:2,title:'Kühlfahrzeug',status:'available',body_type:'Kühlausbau',vehicle_type:'Kastenwagen',application:'Lebensmittel und Logistik',antriebsart:'Diesel',nutzlast:'950',zulaessiges_gesamtgewicht:'3500',fuehrerscheinklasse:'B',kuehltechnik:['Frischdienst']},
{id:3,title:'Elektro',status:'available',body_type:'Serviceausbau',vehicle_type:'Kastenwagen',application:'Industrie und Kundendienst',antriebsart:'Elektro',nutzlast:'750',zulaessiges_gesamtgewicht:'4000',fuehrerscheinklasse:'C1'},
{id:4,title:'Sold',status:'sold',body_type:'Kühlausbau',antriebsart:'Diesel'},
{id:5,title:'Kühlwagen unvollständig',status:'available',body_type:'Kühlwagen',application:'Pharmatransporte'}];
test('industry branching',()=>{assert(active({industry:'Handwerk / Service'}).some(x=>x.id==='craft_tools'));assert(!active({industry:'Logistik / Zustellung'}).some(x=>x.id==='craft_tools'))});
test('existing draft keys survive',()=>assert.deepEqual(clean({industry:'Handwerk / Service',cargo:'Werkzeug / Material'}),{industry:'Handwerk / Service',cargo:'Werkzeug / Material'}));
test('no requirement no pseudo-match',()=>assert.equal(matchCatalog({},vehicles).result.length,0));
test('sold never offered',()=>assert(!matchCatalog({body:'Kühlkoffer'},vehicles).result.some(x=>x.vehicle.id===4)));
test('known payload conflict excluded',()=>assert(matchCatalog({weight:'900',drive:'Diesel'},vehicles).excluded.some(x=>x.vehicle.id===1)));
test('missing data remains unknown',()=>{const r=matchCatalog({body:'Kühlkoffer',weight:'900',drive:'Diesel'},vehicles).result.find(x=>x.vehicle.id===5);assert(r&&r.unknowns.some(x=>x.includes('Katalognutzlast')));});
test('drive, license and class conflicts',()=>assert(matchCatalog({drive:'Diesel',license:'Nur Klasse B',class:'Bis 3,5 t'},vehicles).excluded.some(x=>x.vehicle.id===3)));
test('cold candidate not technical approval',()=>assert(matchCatalog({body:'Kühlkoffer',temperature:'Ja'},vehicles).result[0].unknowns.includes('Konkreten Temperaturbereich bestätigen')));
test('German thousand delimiter',()=>assert.equal(kg('1.100 kg'),1100));
test('invalid weight not guessed',()=>assert.equal(kg('ca. 800–1200 kg'),null));
test('finder parameters',()=>assert.deepEqual(finderParams({drive:'Diesel',weight:'900',timing:'Sofort / kurzfristig'},[]),{abh_x_antriebsart:'Diesel',abh_xmin_nutzlast:'900',abh_sort:'available'}));
test('system needs no vendor claims',()=>assert(systemNeeds({storage:'Ja',temperature:'Ja'}).some(x=>x.id==='cooling')));
test('new contradictory temperature warning',()=>assert(findings({industry:'Lebensmittel / Kühltransport',temperature:'Nein'}).some(x=>x.heading.includes('Temperaturanforderung'))));
test('PDF pages and valid signature',()=>{const out=pdfBytes(Array.from({length:100},(_,i)=>({text:'Test Kühltransport '+i})));const str=Buffer.from(out).toString('ascii');assert(str.startsWith('%PDF-1.4'));assert(str.includes('xref'));assert(/\/Count [2-9]/.test(str));require('node:fs').writeFileSync('/tmp/abh-alpha2-test.pdf',out);});
console.log(count+' total tests passed.');
