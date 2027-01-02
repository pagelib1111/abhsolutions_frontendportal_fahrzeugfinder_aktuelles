const {test}=require('node:test'),assert=require('node:assert/strict'),fs=require('node:fs');
const read=f=>fs.readFileSync(f,'utf8'), core='abh-solutions-platform/', nutzi='abh-solution-assist/';
test('visual polish keeps builder assets and targets only legacy banners',()=>{
 const p=read(core+'includes/visual-polish.php');
 assert.match(p,/is_front_page\(\) && abhvp_legacy_banner/);
 assert.match(p,/ABH Hero Mobile Fallback/);
 assert.doesNotMatch(p,/wp_update_post|delete_post|update_option/);
 assert.match(p,/wp_date\('Y'\)/);
 assert.match(p,/if\(preg_match\('\/<h1/);
});
test('mobile phase selector maps every existing phase and retains desktop nav',()=>{
 const j=read(core+'assets/guided-sales.js'), css=read(core+'assets/visual-polish.css');
 assert.match(j,/select\.value=String\(step\)/);
 assert.match(j,/select\.addEventListener\('change',\(\)=>jump\(Number\(select\.value\)\)\)/);
 assert.match(css,/\.abhgs-phase-select\{display:none\}/);
 assert.match(css,/@media\(max-width:700px\)[\s\S]*?\.abhgs-nav>\.abhgs-step\{display:none\}/);
});
test('dealer wording distinguishes role without modifying registration or permission logic',()=>{
 const p=read(core+'includes/class-abhsp-platform.php');
 assert.match(p,/is_page\('haendlerportal'\)/);
 assert.match(p,/Willkommen im Händlerportal/);
 assert.match(p,/abhsp_partner_register/);
 assert.match(p,/abhsp-honeypot" aria-hidden="true"/);
 assert.match(p,/company_website" tabindex="-1"/);
});
test('mobile NUTZI question access and exact citation label are present',()=>{
 const j=read(nutzi+'assets/assist.js'),css=read(nutzi+'assets/assist.css');
 assert.match(j,/questionJump\.addEventListener\('click'/);
 assert.match(j,/StVZO § 34 – Achslast und Gesamtgewicht/);
 assert.match(css,/\.abhsa .abhsa-question-jump/);
 assert.match(read(nutzi+'abh-solution-assist.php'),/abhsa-honeypot" aria-hidden="true"/);
});
test('news singular, canonical legacy paths and non destructive disclosures',()=>{
 assert.match(read(core+'includes/news.php'),/\$count===1\?' Meldung':' Meldungen'/);
 assert.match(read(core+'includes/final-website.php'),/\$path==='\/abh-fahrzeuge\/'/);
 assert.match(read(core+'includes/sales-cockpit.php'),/Weitere Nachrichten/);
 assert.match(read(core+'includes/sales-cockpit.php'),/data-abhcp-offer-pdf/);
});
