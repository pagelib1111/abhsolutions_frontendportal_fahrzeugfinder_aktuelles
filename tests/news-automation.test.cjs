const {test}=require('node:test');
const assert=require('node:assert/strict');
const fs=require('node:fs');
const {prioritizeNews}=require('../abh-solutions-platform/assets/sales-cockpit.js');
const n=fs.readFileSync('abh-solutions-platform/includes/intelligent-news.php','utf8');
test('relevance ranks matching public news without requiring a profile',()=>{
 const rows=[{title:'A',url:'/a',topics:['Bau & Kommunal']},{title:'B',url:'/b',topics:['Kühltransport']},{title:'C',url:'/c',topics:[]}];
 assert.equal(prioritizeNews(rows,'Lebensmittel / Kühltransport')[0].title,'B');
 assert.equal(prioritizeNews(rows,null)[0].title,'A');
 assert.equal(prioritizeNews(rows,'Lebensmittel / Kühltransport')[0].related,true);
 assert.equal(prioritizeNews(rows,'unbekannt')[0].related,false);
});
test('preview shares conservative fetch validation; does not create posts',()=>{
 const preview=n.slice(n.indexOf('function abhnc_preview'),n.indexOf('function abhnc_run'));
 assert.match(preview,/abhnc_read_candidates\(\$s\)/);assert.match(preview,/abhnc_duplicate/);
 assert.doesNotMatch(preview,/wp_insert_post|abhnc_import_row|abhnc_ai_summary/);
 assert.match(preview,/get_current_user_id/);assert.match(preview,/300\)/);
});
test('heading extraction excludes navigation, generic page fallback disabled',()=>{
 assert.match(n,/ancestor::nav\|ancestor::header/);assert.match(n,/og:type/);assert.match(n,/nodeValue\)!=='article'/);
});
test('public news catalog does not expose import metadata or private excerpts',()=>{
 const c=n.slice(n.indexOf('function abhnc_public_news_catalog'),n.indexOf('function abhnc_cockpit_news'));
 assert.match(c,/post_status!==\x27publish\x27/);assert.match(c,/post_password/);assert.doesNotMatch(c,/get_post_meta|_abhnc_snippet/);
});
test('import log bounded; relations remain editorial suggestions',()=>{
 assert.match(n,/array_slice\(\$log,0,50\)/);assert.match(n,/abhnc_catalog_mentions/);assert.match(n,/keine Kompatibilitätsaussage/);
});
