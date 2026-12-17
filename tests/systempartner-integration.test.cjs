const assert=require('node:assert/strict');
const fs=require('node:fs');
const {systemCandidates,selectedSystems,systemReport,pdfBytes}=require('../abh-solutions-platform/assets/guided-sales.js');
const products=[{id:1,title:'Prüfmuster Kühlbox',partner:'Testpartner',sku:'K1',worlds:['cooling'],application:'Temperierte Ware',source:'https://example.invalid/datenblatt',source_date:'2026-12'},{id:2,title:'Prüfmuster Arbeitsregal',partner:'Testpartner',worlds:['storage','power']},{id:3,title:'Prüfmuster Leuchte',partner:'Testpartner',worlds:['lighting']}];
const tests=[
()=>assert.deepEqual(systemCandidates({},products),[]),
()=>assert.deepEqual(systemCandidates({industry:'Lebensmittel / Kühltransport'},products).map(x=>x.product.id),[1]),
()=>assert.deepEqual(systemCandidates({storage:'Ja',power:'Ja',lighting:'Ja'},products).map(x=>x.product.id),[2,3]),
()=>assert.equal(systemCandidates({lighting:'Ja'},[null,{},products[2],products[2]]).length,1),
()=>assert.deepEqual(selectedSystems(['3','3','99','1'],products).map(p=>p.id),[3,1]),
()=>assert.equal(selectedSystems(['1'],[]).length,0),
()=>assert.equal(selectedSystems(Array.from({length:15},(_,i)=>i+1),Array.from({length:15},(_,i)=>({id:i+1,title:'Test'}))).length,12),
()=>assert.match(systemReport({lighting:'Ja'},['3'],products).join(' '),/Bedarf: Beleuchtung/),
()=>assert.match(systemReport({},['1'],products).join(' '),/Manuell ausgewählt/),
()=>assert.match(systemReport({},['1'],products).join(' '),/https:\/\/example.invalid\/datenblatt/),
()=>assert.match(systemReport({},['1'],products).join(' '),/durch Fachpartner bestätigen/),
()=>assert.deepEqual(systemReport({},['99'],products),[]),
()=>{const bytes=pdfBytes([{kind:'heading',text:'Systemprodukte'},...systemReport({},['1'],products).map(text=>({text}))]);assert.equal(Buffer.from(bytes).subarray(0,8).toString(),'%PDF-1.4');fs.writeFileSync('/tmp/abh-a3-test.pdf',bytes);}
];
tests.forEach((f,i)=>{f();console.log('PASS integration '+(i+1))});
console.log(tests.length+' integration tests passed');
