const {test}=require('node:test');
const assert=require('node:assert/strict');
const fs=require('node:fs');
const p=fs.readFileSync('abh-solutions-platform/includes/content-readiness.php','utf8');
const main=fs.readFileSync('abh-solutions-platform/abh-solutions-platform.php','utf8');
const nav=fs.readFileSync('abh-solutions-platform/includes/platform-readiness.php','utf8');
test('beta 2 loads module and adds backend navigation',()=>{
 assert.match(main,/Version: 0\.9\.(?:16-(?:beta\.[23]|rc\.1)|17|18)/);
 assert.match(main,/includes\/content-readiness\.php/);
 assert.match(nav,/admin\.php\?page=abhd-cockpit/);
 assert.match(p,/add_submenu_page\('abhe-cockpit'.*'manage_options','abhd-cockpit'/);
});
test('all data, rendering and export require administrator capability',()=>{
 for(const fn of ['abhd_data','abhd_export','abhd_admin'])assert.match(p,new RegExp('function '+fn+'\\(\\)\\{\\s*if\\(!current_user_can\\(\'manage_options\'\\)\\)'));
 assert.match(p,/check_admin_referer\('abhd_export'\)/);
 assert.match(p,/wp_nonce_url\(/);
});
test('read-only: no database writes, external requests or anonymous endpoints',()=>{
 assert.doesNotMatch(p,/wp_(?:insert|update|delete)_post\(|(?:add|update|delete)_post_meta\(|(?:add|update|delete)_option\(|wp_remote_|wp_safe_remote_|admin_post_nopriv|register_rest_route/);
});
test('scan has deterministic bounded coverage and explicit incomplete status',()=>{
 assert.match(p,/ABHD_LIMIT=500/);
 assert.match(p,/'numberposts'=>ABHD_LIMIT\+1,'orderby'=>'ID','order'=>'ASC'/);
 assert.match(p,/array_slice\(\$posts,0,ABHD_LIMIT\)/);
 assert.match(p,/\$audit\['limited'\]/);
 assert.match(p,/Unvollständige Prüfung/);
});
test('public product count checks real partner and supported product worlds',()=>{
 assert.match(p,/abhsc_public_partner\(abhsc_meta\(\$id,'partner'\)\)/);
 assert.match(p,/array_intersect\(\$worlds,\(array\)\$terms\)/);
 assert.match(p,/elseif\(abhsc_public_product\(\$id\)\)\$publicProducts\+\+/);
 assert.match(p,/Systempartnerrolle und Zuordnung separat bestätigen/);
 assert.match(p,/Fahrzeugzuordnung ohne vollständigen Beleg/);
});
test('knowledge uses existing validation and test-domain sources, without automatic correction',()=>{
 assert.match(p,/abhk_audit\(\)/);
 assert.match(p,/abhkv_assess\(\$r,home_url\('\/'\)\)/);
 assert.match(p,/abhkv_state\(\$p,\$today\)/);
 assert.match(p,/abhd_source_is_test\(\$r\['source_url'\]\)/);
});
test('checks training archive, registration, quiz, news provenance',()=>{
 for(const text of ['Jahresrückblick fehlt','Anmeldung noch nicht geöffnet','abhpta_questions','Originalquelle des Imports fehlt'])assert.ok(p.includes(text));
});
test('CSV is filtered, no raw source URLs or body, formula neutralization, escaped render',()=>{
 assert.match(p,/abhd_filter\(\$d\['rows'\],\$a\['type'\],\$a\['priority'\],\$a\['q'\]\)/);
 assert.match(p,/array_map\('abhd_csv_cell'/);
 assert.match(p,/\[=\+@-\]/);
 assert.match(p,/esc_html\(\$r\['title'\]/);
 assert.match(p,/esc_url\(\$r\['target'\]\)/);
 assert.match(p,/array_slice\(\$rows,\(\$page-1\)\*40,40\)/);
});
