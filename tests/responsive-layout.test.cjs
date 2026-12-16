/** Browser layout regression against local fixtures, never a production site. */
const assert=require('node:assert/strict');
const fs=require('node:fs');
const path=require('node:path');
const {chromium}=require('playwright');
const root=path.join(__dirname,'..','abh-solutions-platform');
const css=name=>fs.readFileSync(path.join(root,'assets',name+'.css'),'utf8');
const js=fs.readFileSync(path.join(root,'assets','guided-sales.js'),'utf8');
const pageHtml=(body,styles)=>'<!doctype html><html lang="de"><head><meta name="viewport" content="width=device-width, initial-scale=1"><style>body{margin:0;padding:16px;font:16px Arial;box-sizing:border-box} .nutzi-fixture{position:fixed;bottom:16px;right:16px;width:150px;height:56px;background:#005eab;border-radius:30px;color:white;display:grid;place-items:center;z-index:99}'+styles+'</style></head><body>'+body+'<div class="nutzi-fixture">ABH Assist</div></body></html>';
const wizard='<section class="abhgs" data-catalog=\'{"vehicles":[],"limited":false}\' data-systemcenter="https://example.test/systempartner-center/" data-finder="https://example.test/fahrzeugfinder/"><div class="abhgs-header"><div><p class="abhgs-brand">ABH Sales Wizard</p><h2>Ihr digitaler Verkaufscoach.</h2><p>Vom ersten Kundengespräch bis zur begründeten Fahrzeugauswahl.</p></div><div class="abhgs-progress"></div></div><div class="abhgs-layout"><nav class="abhgs-nav"></nav><div class="abhgs-main"></div><aside class="abhgs-aside"></aside></div><p class="abhgs-privacy">Keine Anmeldung. Keine Übertragung Ihrer Antworten.</p></section>';
const worldNames=['Fahrzeugeinrichtungen','Ladungssicherung','Kühltechnik','Energieversorgung','Be- und Entladehilfen','Sicherheit & Zubehör','Beleuchtung & Sicht'];
const center='<section class="abhsc"><div class="abhsc-hero"><div><h2>Systempartner Center</h2><p>Finden Sie Fahrzeugeinrichtungen, Zubehör und Systemlösungen für den konkreten Beratungsbedarf.</p></div><div class="abhsc-hero-actions"><a class="abhsc-btn primary">Produktkatalog</a><a class="abhsc-btn light">Systempartner</a></div></div><section class="abhsc-world-section"><h2>Produktwelten</h2><div class="abhsc-world-grid">'+worldNames.map(x=>'<a class="abhsc-world"><span class="abhsc-world-icon">▤</span><div><strong>'+x+'</strong><small>Technische Komponenten und Systemlösungen für die Beratung.</small></div><span>→</span></a>').join('')+'</div></section><section class="abhsc-catalog"><h2>Produktkatalog</h2><form class="abhsc-filters"><label>Suchbegriff<input type="search"></label><label>Produktwelt<select><option>Alle Produktwelten</option></select></label><button class="abhsc-btn primary">Suchen</button><a class="abhsc-link">Filter zurücksetzen</a></form><div class="abhsc-card-grid">'+Array.from({length:3},()=>'<article class="abhsc-card"><div class="abhsc-photo abhsc-placeholder">Kein Bild hinterlegt</div><div class="abhsc-card-body"><h3>Testprodukt mit längerer Modellbezeichnung</h3><div class="abhsc-tags"><span>Ladungssicherung</span></div><p>Nur lokaler Layout-Test, kein Katalogprodukt.</p><a class="abhsc-link">Produkt ansehen</a></div></article>').join('')+'</div></section></section>';
(async()=>{
const browser=await chromium.launch({executablePath:process.env.CHROMIUM_PATH||'/usr/bin/chromium',headless:true,args:['--no-sandbox']});
try {
 for(const width of [320,375,390,768,1024,1363]){
  const context=await browser.newContext({viewport:{width,height:900}});
  const page=await context.newPage();
  await page.route('https://example.test/**',r=>r.fulfill({contentType:'text/html',body:pageHtml(wizard,css('guided-sales'))}));
  await page.goto('https://example.test/wizard');
  await page.addScriptTag({content:js});
  const noOverflow=()=>page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth);
  assert(await noOverflow(),'Wizard overflows at '+width);
  assert(await page.locator('.abhgs-reset button').count()===1);
  assert(await page.locator('.abhgs-aside button').count()===0);
  await page.getByText('Lebensmittel / Kühltransport',{exact:true}).click();
  assert(await page.getByRole('textbox',{name:'Welche Waren werden transportiert und wie wird die Temperatur dokumentiert?'}).isVisible());
  await page.getByRole('button',{name:'9. Beratungsergebnis'}).click();
  assert(await noOverflow(),'Report overflows at '+width);
  const link=page.getByRole('link',{name:'Produktwelt ansehen'});
  assert.equal(await link.getAttribute('href'),'https://example.test/systempartner-center/?abhsc_world=cooling');
  await page.locator('.abhgs-reset button').scrollIntoViewIfNeeded();
  const b=await page.locator('.abhgs-reset button').boundingBox(), f=await page.locator('.nutzi-fixture').boundingBox();
  assert(b.x+b.width<=f.x||b.x>=f.x+f.width||b.y+b.height<=f.y||b.y>=f.y+f.height,'reset overlaps float at '+width);
  await page.setContent(pageHtml(center,css('systempartner-center')));
  assert(await noOverflow(),'Center overflows at '+width);
  assert.equal(await page.locator('.abhsc-world').count(),7);
  const columns=await page.locator('.abhsc-card-grid').evaluate(el=>getComputedStyle(el).gridTemplateColumns.split(' ').length);
  assert.equal(columns,width<=650?1:width<=1024?2:3);
  await context.close();
  console.log('PASS Wizard and Center layout '+width+'px');
 }
} finally {await browser.close();}
})().catch(err=>{console.error(err);process.exit(1)});
