const assert = require('node:assert/strict');
const fs = require('node:fs');
for (const [file, scope, btn] of [['profitraining','abhpt','abhpt-btn'], ['systempartner-center','abhsc','abhsc-btn']]) {
  const css = fs.readFileSync('abh-solutions-platform/assets/'+file+'.css','utf8');
  const selector='.'+scope+' .'+btn;
  assert.ok(css.includes(selector+'.primary{background-color:var(--accent);border-color:var(--accent);color:#fff}'));
  for(const state of [':hover',':focus-visible',':active']) assert.ok(css.includes(selector+'.primary'+state));
  assert.ok(css.includes(selector+'.secondary{background-color:#fff;color:var(--ink)}'));
  // Three class selectors outrank Flatsome a.primary:not(.button) (two classes and one element).
  assert.equal((selector+'.primary').match(/\./g).length,3);
  const lum = h => { const c = h.match(/../g).map(x=>parseInt(x,16)/255).map(v=>v<=0.04045?v/12.92:((v+0.055)/1.055)**2.4);return c[0]*0.2126+c[1]*0.7152+c[2]*0.0722; };
  for (const bg of ['005eab','004b89']) assert.ok(1.05/(lum(bg)+.05)>=4.5);
  console.log('PASS '+file+' primary and secondary selectors, interactive state and color contrast');
}
