const fs=require('node:fs');const assert=require('node:assert/strict');
const css=fs.readFileSync('abh-solutions-platform/assets/customer-experience.css','utf8');
assert.match(css,/@media \(max-width:1024px\)\{\s*\.abhcx-dock\{bottom:calc\(90px \+ env\(safe-area-inset-bottom,0px\)\)\}/);
assert.match(css,/body:has\(\.abhcx-dock:not\(\[hidden\]\)\) #wrapper\{padding-bottom:calc\(158px/);
assert.match(css,/\.abhsp-mobile-contact\{bottom:calc\(158px/);
console.log('PASS responsive dock vertical clearance contract (browser geometry verified separately)');
