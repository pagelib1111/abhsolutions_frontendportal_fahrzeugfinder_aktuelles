const {test}=require('node:test');
const assert=require('node:assert/strict');
const fs=require('node:fs');
const read=f=>fs.readFileSync('abh-solutions-platform/'+f,'utf8');
const main=read('abh-solutions-platform.php'),rc=read('includes/go-live-readiness.php'),reg=read('includes/profitraining-registration.php'),p=read('includes/platform-readiness.php');
test('RC 1 loads gate, preserves previous UX and registers admin-only navigation',()=>{
 assert.match(main,/Version: 0\.9\.(?:16-rc\.1|17|18)/);assert.match(main,/includes\/ux-acceptance\.php/);assert.match(main,/includes\/go-live-readiness\.php/);
 assert.match(p,/admin\.php\?page=abhrc-cockpit/);assert.match(rc,/add_submenu_page\('abhe-cockpit'.*'manage_options','abhrc-cockpit'/);
 for(const fn of ['abhrc_migration_inventory','abhrc_data','abhrc_admin'])assert.match(rc,new RegExp('function '+fn+'\\(\\)\\{\\s*if\\(!current_user_can\\(\'manage_options\'\\)\\)'));
});
test('migration inventory counts broader fields without exposing values or modifying data',()=>{
 assert.match(rc,/post_content LIKE %s OR post_excerpt LIKE %s/);assert.match(rc,/COUNT\(\*\) FROM \{\$wpdb->postmeta\}/);assert.match(rc,/COUNT\(\*\) FROM \{\$wpdb->options\}/);
 assert.match(rc,/esc_like\(ABHR_TEST_HOST\)/);assert.match(rc,/esc_like\('_transient_'\)/);assert.match(rc,/in_array\(null,\$inventory,true\)/);
 assert.doesNotMatch(rc,/wp_remote_|wp_mail\(|update_option\(|wp_insert_post\(|wp_update_post\(|\$wpdb->(?:query|insert|update|delete)\(/);
});
test('manual release never automatically passes; high priority content or limited scan blocks',()=>{
 assert.match(rc,/Produktionsfreigabe nicht erteilt/);assert.match(rc,/\$high\|\|\$content\['limited'\]\?'blocked'/);assert.match(rc,/Manuelle Abnahme \(immer offen\)/);
 assert.match(rc,/get_privacy_policy_url\(\)\?'review':'blocked'/);
});
test('training dispatch requires explicit opt-in on protected or non-production domains independent of plugin status',()=>{
 assert.match(reg,/function abhptr_mail_allowed/);assert.match(reg,/\$host==='abhsolutions\.mast-ueberrascht\.de'/);assert.match(reg,/\$protected\|\|\$environment!=='production'/);assert.match(reg,/return !\$test\|\|\$explicit==='1'/);assert.match(reg,/abhptr_mail_allowed\(wp_parse_url\(home_url/);
 assert.match(reg,/abhptr_get\(\$event,'mail'\)!=='1'/);
});
test('diagnostic recognizes content hook without claiming browser completion and fails closed on default debug display',()=>{
 assert.match(p,/has_filter\('the_content','abhpt_page_content'\)!==false/);assert.match(p,/Theme-Ausgabe im Browser prüfen/);assert.match(p,/!defined\('WP_DEBUG_DISPLAY'\)\|\|WP_DEBUG_DISPLAY/);
});
