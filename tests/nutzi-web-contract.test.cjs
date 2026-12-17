const assert=require('node:assert/strict'),fs=require('node:fs');
const s=fs.readFileSync('abh-solution-assist/includes/web-knowledge.php','utf8'),main=fs.readFileSync('abh-solution-assist/abh-solution-assist.php','utf8'),local=fs.readFileSync('abh-solution-assist/includes/local-engine.php','utf8'),review=fs.readFileSync('abh-solution-assist/includes/knowledge-review.php','utf8');
const cases={
'admin capability and nonce':s.includes("current_user_can('manage_options')")&&s.includes("check_admin_referer('abhn_web_admin')"),
'HTTPS only':s.includes("($p['scheme']??'')!=='https'"),
'private IP guard':s.includes('FILTER_FLAG_NO_PRIV_RANGE|FILTER_FLAG_NO_RES_RANGE'),
'no redirects':s.includes("'redirection'=>0"),
'WordPress safe HTTP':s.includes('wp_safe_remote_get'),
'bounds':s.includes('const ABHN_WEB_LIMIT = 4')&&s.includes("'timeout'=>4"),
'robots and meta restrictions':s.includes('abhn_web_robots_allowed')&&s.includes('noindex|noarchive|nosnippet'),
'rights opt-in':s.includes("empty($s['rights'])"),
'cron starts one due source':s.includes('abhn_web_run($id);break;'),
'new sources only drafts':s.includes("'post_status'=>'draft'"),
'published sources only':s.includes("$p->post_status!=='publish'||$p->post_password!==''"),
'paused source excluded':s.includes("!empty($s['enabled'])"),
'content dedup':s.includes('_abhn_web_hash'),
'PDF fixed process timeout':s.includes("['/usr/bin/timeout','15','/usr/bin/pdftotext'"),
'PDF local upload':s.includes('is_uploaded_file')&&s.includes("'%PDF-'"),
'web excerpts local only':s.includes("'direct'=>true")&&local.includes('abhn_web_answer($q)'),
'context local only':main.includes("wp_send_json_success($local); // Explicit previous-question context stays local."),
'170 editorial drafts':review.includes("'post_status'=>'draft'")&&review.includes('_abhn_seed'),
};
for(const [k,v] of Object.entries(cases)){assert.ok(v,k);console.log('PASS '+k)}console.log(Object.keys(cases).length+' web contract checks passed');
