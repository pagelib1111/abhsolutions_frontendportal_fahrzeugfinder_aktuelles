const assert=require('node:assert/strict'),fs=require('node:fs');
const root='abh-solution-assist/';
const main=fs.readFileSync(root+'abh-solution-assist.php','utf8'),js=fs.readFileSync(root+'assets/assist.js','utf8'),engine=fs.readFileSync(root+'includes/expert-engine.php','utf8'),local=fs.readFileSync(root+'includes/local-engine.php','utf8'),seed=fs.readFileSync(root+'includes/expert-knowledge.php','utf8');
const cases=[
['existing AJAX endpoint',main.includes('wp_ajax_nopriv_abhsa_ask')],
['existing request untouched',main.includes('wp_ajax_nopriv_abhsa_submit_request')],
['server verifies nonce',main.includes("check_ajax_referer('abhsa_assist','nonce',false)")],
['AI requires consent',main.includes("$_POST['ai_consent'] !== '1'")],
['context disallows external AI',main.includes("$context['kind']!=='general'")],
['public vehicle checks',engine.includes("post_password===''")&&engine.includes('abhsp_detail_public_vehicle')],
['public product checks',engine.includes('abhsc_public_product')],
['FAQ excludes password protected',local.includes("'has_password'=>false")&&local.includes("post_password!==''")],
['scope only two context values',js.includes("data.set('context_kind'")&&js.includes("data.set('context_id'")&&!js.includes('abhgs-state')&&!js.includes('localStorage')],
['plain-text source rendering',js.includes('a.textContent=item.label')&&js.includes("['http:','https:'].includes(u.protocol)")],
['no automatic seed',!seed.includes("add_action('init'")&&!seed.includes('register_activation_hook')],
['seed 20 published, 10 drafts',(seed.match(/^    \['publish',/gm)||[]).length===20&&(seed.match(/^    \['draft',/gm)||[]).length===10],
['seed admin guard and source',seed.includes("current_user_can('manage_options')")&&seed.includes('_abhn_source_url')],
['no compatibility assertion',engine.includes('keine technische Fahrzeugfreigabe')&&engine.includes('nicht nach nachgewiesener Fahrzeugkompatibilität')],
['unknown field explicit',engine.includes('Nicht öffentlich dokumentiert')]
];for(const [name,ok] of cases){assert.ok(ok,name);console.log('PASS '+name);} console.log(cases.length+' static contract checks passed');
