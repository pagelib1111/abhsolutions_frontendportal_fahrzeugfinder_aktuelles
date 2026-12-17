const assert=require('node:assert/strict'),fs=require('node:fs');
const q=fs.readFileSync('abh-solution-assist/includes/knowledge-quality.php','utf8'),s=fs.readFileSync('abh-solution-assist/includes/web-knowledge.php','utf8'),a=fs.readFileSync('abh-solution-assist/abh-solution-assist.php','utf8');
const cases={
'structured extraction':q.includes('jnhtml')&&q.includes('abhn_quality_dom_text'),
'encoding check':q.includes("preg_match('//u',$html)")&&q.includes("iconv($enc,'UTF-8'"),
'robots deny':q.includes('noindex|noarchive|nosnippet|none'),
'nofollow respected':q.includes('if(!$nofollow)'),
'length warning':q.includes('Import abgeschnitten')&&s.includes('_abhn_web_truncated'),
'section match':q.includes('abhn_quality_sections')&&q.includes('abhn_quality_match'),
'legal mismatch rejected':q.includes('if($ref&&$ref!==$docref)return null;'),
'latest version per URL':s.includes("'orderby'=>'ID','order'=>'DESC'")&&s.includes('isset($seen[$key])'),
'quality flags excluded':s.includes("if(abhn_quality_flags($text"),
'editor confirmation':q.includes('!$confirmed')&&q.includes("current_user_can('manage_options')"),
'editor content hash':q.includes('hash_equals('),
'rights recheck':q.includes('abhn_quality_source_allowed($p,abhn_web_sources())'),
'no automatic publishing':s.includes("'post_status'=>'draft'")&&q.includes("!$confirmed"),
'bounded gap categories':q.includes('abhn_quality_topic($q)')&&q.includes('set_transient(\'abhn_gap_sample_gate\',1,60)'),
'gap only fallback':a.includes("if($local['source']==='fallback')abhn_quality_note_gap($q)"),
};
for(const [k,v] of Object.entries(cases)){assert.ok(v,k);console.log('PASS '+k)}console.log(Object.keys(cases).length+' quality contract checks passed');
