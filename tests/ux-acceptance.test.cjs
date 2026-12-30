const {test}=require('node:test');
const assert=require('node:assert/strict');
const fs=require('node:fs');
const {safeUrl,rank}=require('../abh-solutions-platform/assets/connected-ecosystem.js');
const {pdfBytes}=require('../abh-solutions-platform/assets/guided-sales.js');
const root='abh-solutions-platform/';
const read=f=>fs.readFileSync(root+f,'utf8');
test('Beta 3 version and admin-only manual acceptance checklist',()=>{
 assert.match(read('abh-solutions-platform.php'),/Version: 0\.9\.(?:16-(?:beta\.3|rc\.1)|17|18)/);
 const p=read('includes/ux-acceptance.php');assert.match(p,/current_user_can\('manage_options'\)/);assert.match(p,/Abnahme offen/);assert.doesNotMatch(p,/update_option\(|wp_insert_post\(|wp_remote_|\$_POST/);
});
test('cockpit section links point to actual unique targets',()=>{
 const p=read('includes/sales-cockpit.php');const n=p.match(/<nav class="abhcp-section-nav"[\s\S]*?<\/nav>/)[0];
 for(const [,id] of n.matchAll(/href="#([^"]+)"/g)){const source=id==='abh-ecosystem'?read('includes/connected-ecosystem.php'):p;assert.equal((source.match(new RegExp('id="'+id+'"','g'))||[]).length,1);}
 assert.match(p,/post_password_required\(\)/);
});
test('search reset clears query and type, pagination focuses first added result',()=>{
 const p=read('includes/connected-ecosystem.php'),js=read('assets/connected-ecosystem.js');assert.match(p,/type="reset"/);assert.match(js,/query.value='';type.value='';limit=12;render\(\);query.focus\(\)/);assert.match(js,/list.children\[previous\]/);
});
test('search stays same origin and rejects credentials; whitespace returns all',()=>{
 assert.equal(safeUrl('https://user:pass@example.test/a','https://example.test'),'');assert.equal(safeUrl('https://example.test/a','https://example.test'),'https://example.test/a');assert.equal(rank([{title:'a',detail:'b'}],'  ').length,1);
});
test('wizard phase and reset return focus to heading; PDF status is announced',()=>{
 const s=read('assets/guided-sales.js');assert.match(s,/heading.focus\(\{preventScroll:true\}\)/);assert.match(s,/render\(\);focusPhase\(\)/);assert.match(s,/pdfStatus.setAttribute\('role','status'\)/);assert.match(s,/PDF konnte nicht erstellt werden/);
});
test('PDF is multipage with intact xref, page objects and ASCII syntax even with long German input',()=>{
 const bytes=pdfBytes(Array.from({length:110},(_,i)=>({text:'Überprüfung: Kühltransport – Gewichte offen. '+i+' '+ 'W'.repeat(90)})),'ABH Solutions | Arbeitsunterlage');
 const s=Buffer.from(bytes).toString('ascii');const x=Number(s.match(/startxref\n(\d+)/)[1]);assert.equal(s.slice(x,x+4),'xref');const offsets=[...s.matchAll(/^(\d{10}) 00000 n /gm)];offsets.forEach((m,i)=>assert.ok(s.slice(Number(m[1])).startsWith((i+1)+' 0 obj')));assert.ok(Number(s.match(/\/Count (\d+)/)[1])>1);fs.writeFileSync('/tmp/abh-beta3-acceptance.pdf',bytes);
});
test('responsive additions are scoped and preserve accessible controls',()=>{
 const c=read('assets/sales-cockpit.css'),g=read('assets/guided-sales.css'),e=read('assets/connected-ecosystem.css');assert.match(c,/\.abhcp-section-nav\{display:grid/);assert.match(c,/scroll-margin-top:120px/);assert.match(g,/\.abhgs-main>h3:focus/);assert.match(e,/\.abhe-form-actions\{display:grid/);
});
