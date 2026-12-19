const {test}=require('node:test');
const assert=require('node:assert/strict');
const fs=require('node:fs');
const read=f=>fs.readFileSync('abh-solutions-platform/includes/'+f+'.php','utf8');
const p=read('platform-readiness'),c=read('sales-cockpit'),g=read('guided-sales'),e=read('connected-ecosystem'),i=read('intelligent-insights');
test('beta cache stays in PHP request, segregates blog and user and locale',()=>{
 assert.match(p,/get_current_blog_id\(\).*get_current_user_id\(\).*determine_locale\(\)/);
 assert.match(p,/unset\(\$GLOBALS\['abhr_request_cache'\]\)/);
 assert.doesNotMatch(p,/set_transient\(|wp_cache_set\(|update_option\(|update_post_meta\(/);
});
test('cache invalidation covers publication, metadata, taxonomy, options and site switches',()=>{
 for(const hook of ['clean_post_cache','added_post_meta','updated_post_meta','deleted_post_meta','set_object_terms','clean_term_cache','added_option','updated_option','deleted_option','switch_blog'])assert.ok(p.includes("'"+hook+"'"));
});
test('public catalog preserves existing query boundaries, memoizes only default index',()=>{
 assert.match(c,/abhr_cache_get\('catalog'\)/);assert.match(c,/abhr_cache_set\('catalog',\$out\)/);assert.match(g,/abhr_cache_get\('guided_catalog'\)/);
 assert.match(g,/'post_status'=>'publish','has_password'=>false/);
 assert.match(e,/\$cacheable=\$catalog===null/);assert.match(e,/\$cacheable\?abhr_cache_set\('index',\$result\):\$result/);
 assert.match(i,/abhe_diagnostics\(\$catalog\)/);
});
test('protected wizard or vehicle does not generate a guided consultation link',()=>{
 assert.match(g,/\$page->post_password === ''/);assert.match(g,/\$vehicle->post_password !== ''/);
});
test('readiness and migration are administrator only, read-only and use prepared count queries',()=>{
 assert.match(p,/function abhr_release_data\(\)\{\s*if\(!current_user_can\('manage_options'\)\)return \[\]/);
 assert.match(p,/function abhr_migration\(\$audit=null\)\{\s*if\(!current_user_can\('manage_options'\)\)return \[\]/);
 assert.match(p,/\$wpdb->prepare\("SELECT COUNT/);assert.match(p,/\$wpdb->esc_like\(ABHR_TEST_HOST\)/);
 assert.doesNotMatch(p,/wp_remote_|wp_insert_post\(|wp_update_post\(|wp_delete_post\(|\$wpdb->(?:query|insert|update|delete)\(/);
});
test('readiness distinguishes archive routes, private types, cron and empty published catalog',()=>{
 assert.match(p,/get_post_type_object\('abh_vehicle'\)/);assert.match(p,/!\$o->publicly_queryable&&!\$o->show_in_rest/);
 assert.match(p,/\$ts<\$now-3600/);assert.match(p,/\$d\['base'\]\['counts'\]\['product'\]>0/);assert.match(p,/kein vollständiger Penetrationstest/);
});
test('administration and migration readiness explicitly distinguish manual checks',()=>{
 assert.match(e,/abhr_nav\(\)/);assert.match(p,/add_submenu_page\('abhe-cockpit'/);assert.match(p,/UpdraftPlus-Backup/);
 assert.match(p,/Browser-lokale Merklisten/);assert.match(p,/Testschutz bis zur finalen Freigabe/);
});
