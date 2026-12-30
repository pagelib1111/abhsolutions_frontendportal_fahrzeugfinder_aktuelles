const {test}=require('node:test');
const assert=require('node:assert/strict');
const fs=require('node:fs');
const {day,radar,insights,sameUrl}=require('../abh-solutions-platform/assets/intelligent-insights.js');
const url='https://example.test/';
const data={modules:{wizard:{url:url+'wizard'},finder:{url:url+'finder'},nutzi:{url:url+'#nutzi'},systems:{url:url+'systems'}},news:[
{title:'Messe',url:url+'messe',date:'18.12.2026',topics:['Weiterbildung & Messe']},
{title:'Kühlung',url:url+'cold',date:'01.12.2026',topics:['Kühltransport']},
{title:'Werkstatt',url:url+'work',date:'19.12.2026',topics:['Handwerk & Service']}],
lessons:[{title:'Bedarf',url:url+'bedarf',topic:'beratung'},{title:'System',url:url+'system',topic:'loesung'}]};
const cat={vehicles:[{id:1,title:'A',url:url+'a'},{id:2,title:'B',url:url+'b'},{id:3,title:'C',url:url+'c'}],products:[{id:4,title:'D',url:url+'d'}]};
const ctx={summary:{present:true,industry:'Lebensmittel / Kühltransport',gaps:{loesung:4,beratung:1},remaining:['Frage'],warnings:['Prüfen']},needs:[{id:'cooling'}],matches:[{id:'1',hits:['Kühltechnik'],unknowns:['Gewicht']},{id:'2',hits:[]},{id:'3',hits:['Treffer']}],conflicts:[{id:'3'}],products:[{id:'4',reasons:['Kühltechnik']},{id:'5',reasons:['Fiktiv']}]};
test('German dates strictly validated',()=>{assert.equal(day('31.02.2026'),0);assert.ok(day('19.12.2026')>day('01.12.2026'));});
test('news context first, recency second, precise theme labels',()=>{const r=radar(data.news,ctx);assert.deepEqual(r.items.map(n=>n.title),['Kühlung','Werkstatt','Messe']);assert.deepEqual(r.items[0].related,['Kühltransport']);assert.deepEqual(r.items[1].related,[]);});
test('without draft, no invented relevance or candidates',()=>{const r=insights(data,cat,null);assert.equal(r.actions[0].title,'Neue Beratung starten');assert.equal(r.vehicles.length,0);assert.equal(r.products.length,0);assert.equal(r.radar.related,false);assert.equal(r.radar.items[0].title,'Werkstatt');});
test('documented matches only, conflicts excluded, no imaginary product',()=>{const r=insights(data,cat,ctx);assert.deepEqual(r.vehicles.map(v=>v.id),[1]);assert.deepEqual(r.products.map(v=>v.id),[4]);assert.match(r.vehicles[0].detail,/1 offene Prüfmerkmale/);assert.match(r.products[0].detail,/Produktwelt/);});
test('learning gap prioritization, open actions, no missing route',()=>{const r=insights(data,cat,ctx);assert.equal(r.lessons[0].title,'System');assert.match(r.actions[0].detail,/1 offene/);assert.ok(r.actions.some(r=>r.title==='Fachfragen klären'));assert.deepEqual(insights({...data,modules:{}},cat,ctx).actions,[]);});
test('same origin only; credentials rejected',()=>{assert.equal(sameUrl('https://else.test','https://example.test'),'');assert.equal(sameUrl('https://user:pass@example.test/a','https://example.test'),'');assert.equal(sameUrl('/a','https://example.test'),url+'a');});
test('read-only diagnostics, admin gate, no tracking, no public diagnostics payload',()=>{const php=fs.readFileSync('abh-solutions-platform/includes/intelligent-insights.php','utf8');const js=fs.readFileSync('abh-solutions-platform/assets/intelligent-insights.js','utf8');assert.match(php,/current_user_can\('manage_options'\)/);assert.match(php,/abhin_source_health/);assert.doesNotMatch(php,/wp_remote_|update_option\(|wp_insert_post\(|\$_POST/);assert.doesNotMatch(js,/fetch\(|XMLHttpRequest|sendBeacon|localStorage\.setItem/);assert.match(php,/data-daily=".*wp_json_encode\(\$data\)/);});
test('scoped module wired into Alpha 2 and system cockpit',()=>{const main=fs.readFileSync('abh-solutions-platform/abh-solutions-platform.php','utf8'),cockpit=fs.readFileSync('abh-solutions-platform/includes/sales-cockpit.php','utf8'),admin=fs.readFileSync('abh-solutions-platform/includes/connected-ecosystem.php','utf8');assert.match(main,/0\.9\.(?:15-alpha\.[2345]|16-(?:beta\.[123]|rc\.1)|17|18)/);assert.match(cockpit,/abhin_render\(\$catalog,\$event\)/);assert.match(admin,/abhin_admin_panel\(\)/);});
