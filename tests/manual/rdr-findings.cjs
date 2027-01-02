// Exercise the shipped findings event handlers against a minimal local DOM.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const calls = [];
const form = {requestSubmit(){calls.push(before.value + after.value);}};
const before = {form,value:'a'}, after = {form,value:'b'};
function input(){
    return {addEventListener(type, handler){this[type]=handler;}};
}
const group = input(), sort = input(), filter = input();
const rows = ['warning','critical','healthy'].map((severity,i)=>({
    dataset:{severity,status:i===2?'healthy':'warning',area:'core',ts:[3,1,2][i],title:['C','B','A'][i]}
}));
const list = {
    querySelectorAll(selector){return selector==='[data-fn-card]' ? rows : [];},
    appendChild(row){if(rows.includes(row)){rows.splice(rows.indexOf(row),1);rows.push(row);}}
};
const elements = {'[data-fn-list]':list,'[data-fn-sort]':sort,'[data-fn-group]':group,'[data-fn-status]':filter,'[data-fn-h-before]':before,'[data-fn-h-after]':after};
const root = {...input(),dataset:{},querySelector:s=>elements[s],querySelectorAll:()=>[]};
const document = {getElementById:()=>root,createElement:()=>({dataset:{},appendChild(){}})};
vm.runInNewContext(fs.readFileSync(__dirname+'/../../site-internals/assets/js/findings-page.js','utf8'),{document,window:{}});
const order = ()=>rows.filter(r=>!r.hidden).map(r=>r.dataset.severity);
group.change({target:{checked:true}});
assert.deepEqual(order(),['critical','warning','healthy']);
sort.change({target:{value:'date'}});
assert.deepEqual(order(),['warning','healthy','critical']);
sort.change({target:{value:'title'}});
assert.deepEqual(order(),['healthy','critical','warning']);
filter.change({target:{value:'warning'}});
assert.deepEqual(order(),['critical','warning']);
for(const action of ['h-swap','set-before','set-after']){
    root.click({target:{closest:s=>s==='[data-fn-'+action+']'?{dataset:{fnSetBefore:'a',fnSetAfter:'b'}}:null}});
}
assert.deepEqual(calls,['ba','aa','ab']);
console.log('RDR findings controls passed');
