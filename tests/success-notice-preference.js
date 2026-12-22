/* Focused local contract: mocked DOM and clock; no network or live WordPress. */
'use strict';
const assert=require('assert'),fs=require('fs'),vm=require('vm'),path=require('path');
const source=fs.readFileSync(path.join(__dirname,'../site-internals/assets/js/navigation.js'),'utf8');
const footer={dataset:{}},warning={isConnected:true},notices=[],timers=[];
let observe,reduced=false;
const root={
    dataset:{},
    querySelector(selector){assert.strictEqual(selector,':scope > .wpi-footer');return footer;},
    querySelectorAll(selector){assert.strictEqual(selector,'[data-wpi-success]');return notices;}
};
function notice(){
    const node={isConnected:true,faded:false,classList:{add(){node.faded=true;}},remove(){node.isConnected=false;}};
    notices.push(node);return node;
}
const context={
    document:{getElementById:()=>root,querySelector:()=>null,readyState:'complete'},
    window:{matchMedia:()=>({matches:reduced}),MutationObserver:true},
    MutationObserver:class{constructor(callback){observe=callback;}observe(){}},
    setTimeout(callback,delay){timers.push({callback,delay});},clearTimeout(){}
};
// Expose only the private footer synchronization helper in this fixture.
// All notice arming and callbacks run unchanged.
const marker='/* UI-023: native PHP fragments';
assert(source.includes(marker));
vm.runInNewContext(source.replace(marker,'globalThis.fixtureSync=syncNoticePreference;\n'+marker),context);
assert.strictEqual(typeof observe,'function');
function check(value,delays){
    context.fixtureSync(footer,{querySelector(){return {dataset:value===undefined?{}:{wpiSuccessNoticeSeconds:value}};}});
    const node=notice();
    observe();
    assert.deepStrictEqual(timers.map(t=>t.delay),delays);
    observe();assert.strictEqual(timers.length,delays.length,'No duplicate timers');
    if(delays.length===2){timers.shift().callback();assert(node.faded);}
    timers.shift().callback();
    assert(!node.isConnected&&warning.isConnected,'Only success removed');
}
check(undefined,[4850,5000]);
for(const seconds of [5,10,15,30])check(String(seconds),[seconds*1000-150,seconds*1000]);
for(const bad of ['0','31','05','bad','Infinity','5.5'])check(bad,[4850,5000]);
reduced=true;check('15',[15000]);
check(undefined,[5000]);
assert(source.indexOf('syncNoticePreference(footer,next);')<source.indexOf('footer.before(...children);'));
assert(source.includes('syncNoticePreference(footer,nextRoot);'));
assert(source.includes("timers.delete(id);},noticeDelay(root))"));
assert(source.includes("notice.textContent='';},noticeDelay(root))"));
assert(source.includes('if(copied)copyTimers.set(status,setTimeout'));
console.log('PASS: default/custom duration, new fragment preference sync, reduced motion, invalid/missing metadata fallback, one timer pair and success-only expiry.');
