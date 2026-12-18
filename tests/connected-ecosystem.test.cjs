const {test}=require('node:test');
const assert=require('node:assert/strict');
const fs=require('node:fs');
const {normalize,rank,recommendations,safeUrl}=require('../abh-solutions-platform/assets/connected-ecosystem.js');
const rows=[
 {type:'vehicle',id:'1',title:'Kühltransporter',detail:'Lebensmittel'},
 {type:'product',id:'2',title:'Regalsystem',detail:'Fahrzeugeinrichtung Kühltechnik'},
 {type:'news',id:'3',title:'Kühltechnik Neuigkeiten',detail:'Branche'},
 {type:'lesson',id:'4',title:'Bedarf ermitteln',detail:'beratung'},
 {type:'module',id:'wizard',title:'Sales Wizard',detail:'Beratung'}
];
test('German normalization and all search terms',()=>{assert.equal(normalize('KÜHLUNG, Straße'),'kuehlung strasse');assert.deepEqual(rank(rows,'kühl lebensmittel').map(x=>x.id),['1']);});
test('title outranks description; category filter',()=>{assert.deepEqual(rank(rows,'kühl').map(x=>x.id),['1','3','2']);assert.deepEqual(rank(rows,'kühl','product').map(x=>x.id),['2']);});
test('no fabricated matches, stop-only or unknown query',()=>{assert.deepEqual(rank(rows,'unbekannt'),[]);assert.deepEqual(rank(rows,'und die'),[]);assert.equal(rank(rows,'').length,5);});
test('context uses only the explicit selections and largest learning gap',()=>{assert.deepEqual(recommendations(rows,{present:true,vehicle:'1',systems:['2','99'],gaps:{beratung:3,fahrzeug:1}}).map(x=>x.id),['wizard','4','1','2']);assert.deepEqual(recommendations(rows,{present:false}),[]);});
test('untrusted URLs cannot escape origin',()=>{assert.equal(safeUrl('javascript:alert(1)','https://example.test'),'');assert.equal(safeUrl('https://else.test','https://example.test'),'');assert.equal(safeUrl('/abc','https://example.test'),'https://example.test/abc');});
test('public boundaries and admin protection',()=>{const php=fs.readFileSync('abh-solutions-platform/includes/connected-ecosystem.php','utf8');for(const s of ['abhsc_public_partner','has_password','post_password','manage_options','post_password_required','abhcp_catalog','abhpt_collect','abhe_nutzi_answer'])assert.ok(php.includes(s));assert.doesNotMatch(php,/update_option\(|wp_insert_post\(|wp_remote_|\$_POST/);});
test('integration and no customer-data transfer',()=>{const cockpit=fs.readFileSync('abh-solutions-platform/includes/sales-cockpit.php','utf8');const coach=fs.readFileSync('abh-solutions-platform/includes/profitraining-coach.php','utf8');const js=fs.readFileSync('abh-solutions-platform/assets/connected-ecosystem.js','utf8');assert.match(cockpit,/abhe_render\(\$catalog\)/);assert.match(coach,/abhe_nutzi_answer\(\$q\)/);assert.doesNotMatch(js,/fetch\(|XMLHttpRequest|sendBeacon|localStorage\.setItem/);});
