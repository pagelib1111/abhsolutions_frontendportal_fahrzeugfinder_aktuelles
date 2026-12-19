const {test}=require('node:test');
const assert=require('node:assert/strict');
const fs=require('node:fs');
const p=fs.readFileSync('abh-solutions-platform/includes/knowledge-validation.php','utf8');
const k=fs.readFileSync('abh-solutions-platform/includes/intelligent-knowledge.php','utf8');
test('validation distinguishes host exactly, HTTPS, guidance versus technical and unfinished text',()=>{
 assert.match(p,/wp_parse_url\(\$url,PHP_URL_HOST\)/);assert.match(p,/\$scheme!=='https'/);assert.match(p,/redaktioneller\\s\+prüfhilfe/);assert.match(p,/\$scope==='technical'&&\$class==='internal'/);
});
test('reviewing requires admin, nonce, current hash, notes, data origin and rights confirmation',()=>{
 assert.match(p,/check_admin_referer\('abhkv_review'\)/);assert.match(p,/hash_equals\(\$hash,abhk_hash\(\$p,abhk_meta\(\$p\)\)\)/);assert.match(p,/strlen\(trim\(\$note\)\)>=15/);
 assert.match(p,/abhke_post\('content'\)==='1'&&abhke_post\('source'\)==='1'&&abhke_post\('rights'\)==='1'/);
 assert.match(p,/!\$assessment\['reasons'\]/);assert.match(p,/abhk_date_state\(\$review\['date'\]/);
});
test('existing cockpit publishing requires current validated review and leaves existing content untouched',()=>{
 assert.match(k,/abhk_review_allowed\(\$r,\$audit\['limited'\],\$confirmed,\$hash\)&&abhkv_release_allowed\(\$r\)/);
 assert.match(p,/abhkv_state\(\$p,current_time\('Y-m-d'\)\)==='accepted'/);assert.doesNotMatch(p,/wp_update_post\(|wp_delete_post\(|wp_trash_post\(|wp_remote_/);
});
test('six manufacturer product candidates only become drafts with explicit permission and duplicate checks',()=>{
 assert.match(p,/check_admin_referer\('abhkv_product'\)/);assert.match(p,/abhke_post\('confirm'\)==='1'\?abhkv_product_draft/);
 assert.match(p,/'post_type'=>'abh_systemproduct','post_status'=>'draft'/);assert.match(p,/_abhkv_research_key/);
 assert.doesNotMatch(p,/'_abhsc_partner'\s*=>|'_abhsc_compatibility'\s*=>|'_abhsc_source_date'\s*=>/);
 for(const x of ['sortimo-pro','sortimo-max','flexmo','kress','hahlbrock','ackermann'])assert.ok(p.includes("'"+x+"'=>"));
});
test('bounded local scenario and review UI never automatically imports or publishes',()=>{
 assert.match(p,/\(\$page-1\)\*20,20/);assert.match(p,/esc_html\(\$s\['answer'\]\)/);
 assert.match(p,/abhptc_nutzi_answer\(\$q,\[\]\)/);assert.match(p,/abhn_expert_answer\(\$q,\[\]\)/);
 assert.doesNotMatch(p,/wp_remote_|update_option\(/);
});
test('unfinished known FAQs have specific alternative drafts without replacing existing content',()=>{
 assert.match(p,/function abhkv_revision_suggestions\(/);assert.match(p,/Redaktioneller Antwortvorschlag \(nicht übernommen\)/);
 assert.match(p,/Was bedeutet Achslast in der Fahrzeugkonfiguration\?/);
 assert.match(p,/Was ist die Stützlast im Anhängerbetrieb\?/);
});
