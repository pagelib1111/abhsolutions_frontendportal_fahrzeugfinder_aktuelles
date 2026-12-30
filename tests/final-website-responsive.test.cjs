/** Simulate matchMedia at desktop/tablet/mobile widths; no browser/pixel claim. */
const assert=require('node:assert/strict');
const fs=require('node:fs');const vm=require('node:vm');
const script=fs.readFileSync('abh-solutions-platform/assets/final-website.js','utf8');
for(const width of [320,390,768,1024,1363]){
  let handler;const menu={open:true},button={hidden:true,addEventListener:(type,fn)=>button.fn=fn},modal={hidden:true};
  const action={click:()=>{modal.hidden=false;}};
  const root={querySelector:s=>s.includes('request')?action:modal};
  const q={matches:width<=760,addEventListener:(type,fn)=>handler=fn};
  const doc={readyState:'complete',querySelectorAll:s=>s==='[data-abhf-menu]'?[menu]:s==='[data-abhsa-widget]'?[root]:s==='[data-abhf-contact]'?[button]:[]};
  vm.runInNewContext(script,{window:{matchMedia:()=>q},document:doc});
  assert.equal(menu.open,width>760);assert.equal(button.hidden,false);
  button.fn();assert.equal(modal.hidden,false);
  q.matches=!q.matches;handler();assert.equal(menu.open,width<=760);
  console.log('PASS simulated menu and contact behavior at '+width+'px');
}
const css=fs.readFileSync('abh-solutions-platform/assets/final-website.css','utf8');
assert.match(css,/@media\(max-width:850px\)\{\.abhf-grid\{grid-template-columns:repeat\(2,minmax\(0,1fr\)\)/);
assert.match(css,/@media\(max-width:540px\).*?\.abhf-grid\{grid-template-columns:minmax\(0,1fr\)/);
console.log('PASS responsive 3/2/1 grid CSS contract (not visual)');
