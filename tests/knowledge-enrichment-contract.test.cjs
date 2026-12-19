const {test}=require('node:test');
const assert=require('node:assert/strict');
const fs=require('node:fs');
const p=fs.readFileSync('abh-solutions-platform/includes/knowledge-enrichment.php','utf8');
test('enrichment uses official references as candidates, no outbound calls',()=>{
  assert.match(p,/gesetze-im-internet\.de/); assert.match(p,/man\.eu\/bodybuilder/);
  assert.doesNotMatch(p,/wp_remote_|update_option\(|wp_update_post\(|wp_delete_post\(|wp_trash_post\(/);
});
test('new knowledge requires admin, explicit nonce and draft only, no fake review date',()=>{
  assert.match(p,/current_user_can\('manage_options'\)/);assert.match(p,/check_admin_referer\('abhke_draft'\)/);assert.match(p,/abhke_post\('confirm'\)==='1'/);
  assert.match(p,/!\$audit\['limited'\]&&!\$exists/);assert.match(p,/'post_status'=>'draft'/);assert.doesNotMatch(p,/_abhn_source_date/);
});
test('duplicate recommendations require same source and normalized title, not destructive',()=>{
  assert.match(p,/\$other\['source_url'\]!==\$row\['source_url'\]/);assert.match(p,/abhk_normalize\(\$other\['title'\]\)/);
  assert.match(p,/count\(\$row\['blocking'\]\)<=count\(\$other\['blocking'\]\)/);
});
test('admin queue and scenarios are escaped, bounded and local',()=>{
  assert.match(p,/array_slice\(\$filtered,\(\$page-1\)\*20,20\)/);assert.match(p,/esc_html\(\$s\['answer'\]\)/);
  assert.match(p,/abhk_nutzi_answer\(\$c\[1\]\)/);assert.match(p,/abhe_nutzi_answer\(\$c\[1\]\)/);assert.match(p,/empty\(\$r\['sources'\]\)/);
});
