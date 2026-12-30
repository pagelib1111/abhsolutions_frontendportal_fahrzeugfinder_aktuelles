const {test}=require('node:test');
const assert=require('node:assert/strict');
const fs=require('node:fs');
const n=fs.readFileSync('abh-solutions-platform/includes/intelligent-news.php','utf8');
const main=fs.readFileSync('abh-solutions-platform/abh-solutions-platform.php','utf8');
const cockpit=fs.readFileSync('abh-solutions-platform/includes/sales-cockpit.php','utf8');
const tests={
 'isolated module and version':()=>{assert.match(main,/0\.9\.(?:14-alpha\.2\.1|15-alpha\.[12345]|16-(?:beta\.[123]|rc\.1)|17|18)/);assert.match(main,/includes\/intelligent-news\.php/);},
 'source management admin capability and nonce':()=>{assert.match(n,/current_user_can\('manage_options'\)/);assert.match(n,/check_admin_referer\('abhnc_sources'\)/);assert.match(n,/ABHNC_MAX_SOURCES=24/);},
 'source changes pause activation':()=>{assert.match(n,/\$old\['url'\]!==\$url\)\{\$rights=false;\$enabled=false;/);},
 'safe remote with DNS validation, no redirect, bounds':()=>{assert.match(n,/wp_safe_remote_get/);assert.match(n,/FILTER_FLAG_NO_PRIV_RANGE\|FILTER_FLAG_NO_RES_RANGE/);assert.match(n,/DNS_A\|DNS_AAAA/);assert.match(n,/'redirection'=>0/);assert.match(n,/limit_response_size/);},
 'robots and page directives':()=>{assert.match(n,/abhnc_robots_allowed\(\$rules/);assert.match(n,/x-robots-tag/);assert.match(n,/noindex\|noarchive\|nosnippet\|nofollow\|none/);},
 'XML parser forbids entities':()=>{assert.match(n,/DOCTYPE\|ENTITY/);assert.match(n,/LIBXML_NONET/);assert.match(n,/getName\(\)\)==='feed'/);assert.match(n,/getName\(\)\)==='rss'/);},
 'HTML parser does not fetch linked articles':()=>{assert.match(n,/function abhnc_html/);const f=n.slice(n.indexOf('function abhnc_html'),n.indexOf('function abhnc_robots_allowed'));assert.doesNotMatch(f,/wp_remote_|abhnc_fetch/);},
 'deduplication canonical URL, normalized title and existing manual title':()=>{assert.match(n,/_abhnc_hash/);assert.match(n,/_abhnc_title_hash/);assert.match(n,/'title'=>\$row\['title'\]/);assert.match(n,/utm_/);},
 'imports pending and NUTZI disabled':()=>{assert.match(n,/'post_status'=>'pending'/);assert.match(n,/'_abhsp_news_no_assist'=>'1'/);assert.doesNotMatch(n.slice(n.indexOf('function abhnc_import_row'),n.indexOf('function abhnc_lock')),/'post_status'=>'publish'/);},
 'publication gate checks nonce, editor cap, manual review':()=>{assert.match(n,/wp_insert_post_data','abhnc_review_allowed',99,2/);assert.match(n,/current_user_can\('publish_posts'\)/);assert.match(n,/wp_verify_nonce\(\$review,'abhnc_review_'/);assert.match(n,/\$data\['post_status'\]='pending'/);},
 'no source or schedule activated by default':()=>{assert.match(n,/get_option\(ABHNC_SOURCES,array\(\)\)/);assert.match(n,/foreach\(abhnc_sources\(\) as \$s\)if\(!empty\(\$s\['enabled'\]\)&&!empty\(\$s\['rights'\]\)&&!empty\(\$s\['period'\]\)\)/);},
 'AI explicitly configured, bounded and opt-in':()=>{assert.match(n,/ABH_NUTZI_API_KEY/);assert.match(n,/\['ai_enabled'\]/);assert.match(n,/\$allow_ai&&!empty\(\$s\['ai'\]\)/);assert.match(n,/'store'=>false/);assert.match(n,/'max_output_tokens'=>240/);assert.match(n,/\$ai_budget=1/);},
 'no AI overwrite on edited pending item':()=>{assert.match(n,/trim\(\$p->post_content\)!==''\|\|trim\(\$p->post_excerpt\)!==''/);assert.match(n,/Zwischenzeitlich bearbeitet/);},
 'public source provenance and cockpit integration':()=>{assert.match(n,/get_post_status\(\$id\)!=='publish'/);assert.match(n,/function abhnc_cockpit_news/);assert.match(cockpit,/abhnc_cockpit_news\(\)/);assert.match(n,/abhsp_news_posts\(\)/);},
};
for(const [name,fn] of Object.entries(tests))test(name,fn);
