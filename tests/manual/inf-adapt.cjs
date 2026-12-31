/* Run locally with node tests/manual/inf-adapt.cjs from the repository root. */
'use strict';
const fs = require('node:fs');
const assert = require('node:assert/strict');
const script = name => fs.readFileSync('site-internals/assets/js/' + name + '.js', 'utf8');
const fragment = (src, start, end) => {
    const index = src.indexOf(start), last = src.indexOf(end, index);
    assert(index >= 0 && last > index);
    return src.slice(index, last);
};
const nav = script('navigation');
const restore = new Function('root', 'infrastructureSnapshot', 'runtimeSnapshot',
    fragment(nav, "const infra=root.querySelector('[data-overview-card", '\n    }\n'));
const cache = new Function('$', 'runtime', 'op', fragment(script('php-performance'), 'const cacheCard=', 'if(opMeter)'));
for (const value of [null, 0, 42, 100]) {
    const bar = {dataset:{overviewResource:'cpu'},hidden:true,querySelector:()=>({style:{}})};
    const row = {hidden:true};
    const card = {hasAttribute:()=>true,querySelectorAll:()=>[bar],querySelector:()=>({parentElement:row}),dataset:{}};
    restore({querySelector:()=>card}, {cpu:{percent:value}}, {hits:value});
    assert.equal(bar.hidden, value === null);
    assert.equal(row.hidden, value === null);
    const kpi = {hidden:true};
    cache(()=>kpi, {}, value !== null);
    assert.equal(kpi.hidden, value === null);
}
console.log('12 visibility assertions passed');
