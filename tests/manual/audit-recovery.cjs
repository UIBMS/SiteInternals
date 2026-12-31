/* Local, isolated checks. Run node tests/manual/audit-recovery.cjs from the repository root. */
'use strict';
const fs = require('node:fs');
const assert = require('node:assert/strict');
const script = name => fs.readFileSync('site-internals/assets/js/' + name + '.js', 'utf8');
function section(source, from, to) {
    const start = source.indexOf(from), end = source.indexOf(to, start);
    assert(start >= 0 && end > start);
    return source.slice(start, end);
}
const php = script('php-performance');
const reasons = new Function('r','worker','op','opOcc','opWastedPct','queue','rate','runtime','finite','$',
    section(php, 'const reasons=[];', "ring('workers',ratio") + ';return reasons');
for (const [occupancy,waste,expected] of [[49.1,15,1],[80,9,1],[80,10,2],[0,0,0],[79,9,0]]) {
    for (const [worker,support] of [[false,false],[true,true],[false,true],[true,false]]) {
        const card = {};
        const result = reasons({fpm_supported:support},worker,true,occupancy,waste,false,false,true,Number.isFinite,()=>card);
        assert.equal(result.length,expected);
        assert.equal(card.hidden,!(worker||support));
    }
}

const db = script('database-page');
const draw = new Function('$','counts',
    section(db, 'function fmtBytes(', '\n\t}') + '\n}\n' +
    section(db, 'function updateCleanKpis()', 'function renderCleanup()') +
    section(db, 'function renderAutoloadBudget()', 'function renderAutoload()') +
    'updateCleanKpis(); renderAutoloadBudget();');
const cells = {};
const cell = key => cells[key] ||= {style:{}};
for (const value of [0, 900000, null, 0]) {
    draw(cell, {total_cleanable:value,autoload_bytes:value});
    assert.equal(cell('[data-d-kpi-cleanable]').textContent,value === null ? '—' : value.toLocaleString());
    assert.equal(cell('[data-d-kpi-autoload]').textContent,value === null ? '—' : value === 0 ? '0 B' : '878.9 KiB');
    assert.equal(cell('[data-d-auto-status]').textContent,value === null ? 'Unavailable' : 'Exact');
    assert.equal(cell('[data-d-kpi-autoload-sub]').textContent.startsWith('Healthy'),value === 0);
}

const fast = new Function('document','parseMarkup',
    section(script('infrastructure'),'function mergeFast(data)','async function run(manual)') + 'return mergeFast;');
const gauges = {cpu:null,memory:null,swap:null};
const mount = {
    importNode:node=>node,
    querySelectorAll:selector=>[{replaceWith:node=>{ gauges[selector.split('"')[1]]=node; }}]
};
for (const value of [0,42]) {
    fast(mount, item=>({querySelector:()=>item}))({gauges:{cpu:{value},memory:{value},swap:{value}}});
    for (const item of Object.values(gauges)) assert.equal(item.value,value);
}
const nav = script('navigation');
const code = nav.slice(nav.lastIndexOf("root.addEventListener('click'",nav.indexOf('button[data-discover]')),nav.indexOf('    async function navigate('));
assert(!code.includes('navigate('));
async function exercise(scenario) {
    const posts = [], status = {};
    let listener, swaps=0;
    const panel = {querySelector:()=>status,replaceWith:()=>++swaps};
    const button = {dataset:{discover:scenario==='wrongOrigin'?'https://other.invalid/admin-post.php':'/wp-admin/admin-post.php',token:'abc'},closest:()=>panel};
    const current = {dataset:{infraGauge:'cpu',infraMissing:'0'},hidden:false};
    const missing = {dataset:{infraGauge:'memory',infraMissing:'1'},hidden:false};
    const root = {
        addEventListener:(key,fn)=>{listener=fn;},
        contains:()=>scenario!=='leave' && !(scenario==='lateLeave' && posts.length===2),
        querySelector:()=>null,
        querySelectorAll:s=>s.includes('infra-gauge')?[current,missing]:[]
    };
    const fetch = async (url,opt)=>{
        posts.push(opt.body.get('wpi_infra_sample'));
        assert.equal(opt.method,'POST');
        assert.equal(opt.body.get('wpi_infra_nonce'),'abc');
        if (scenario==='timeout') throw Error();
        if (posts.length===2) assert.equal(opt.body.get('scan_token'),'key');
        const result = {complete:true,panel:'panel',states:{cpu:'unavailable',memory:'unavailable'}};
        const data = posts.length===2 ? (scenario==='busyConfirm'?{busy:true}:result) : scenario==='busy'?{busy:true}:{token:'key'};
        return {ok:true,json:async()=>({success:scenario!=='invalid',data})};
    };
    class Parser {
        parseFromString(){return {querySelector:()=>({querySelector:()=>scenario==='unsafe'})};}
    }
    const document = {activeElement:{},body:{},importNode:n=>n};
    new Function('root','fetch','DOMParser','document','location','moving','write',code)(
        root,fetch,Parser,document,new URL('https://host.invalid/'),false,false);
    await listener({target:{closest:()=>button}});
    assert.equal(swaps,Number(scenario==='success'));
    assert.equal(posts.length,['success','busyConfirm','lateLeave','unsafe'].includes(scenario)?2:scenario==='wrongOrigin'?0:1);
    assert(!button.disabled);
    assert.equal(missing.hidden,scenario==='success');
    assert(!current.hidden);
    if (scenario==='success') assert.deepEqual(posts,['scan','confirm']);
}
(async()=>{
    for (const scenario of ['success','busy','timeout','leave','invalid','wrongOrigin','lateLeave','busyConfirm','unsafe']) await exercise(scenario);
    console.log('Passed 20 worker/cache, 4 database, 2 fast update and 9 navigation cases');
})().catch(error=>{console.error(error);process.exitCode=1;});
