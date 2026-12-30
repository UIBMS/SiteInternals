/* Focused static contract for personal monitoring display windows; no DOM or network. */
'use strict';
const assert=require('assert'),fs=require('fs'),path=require('path');
const asset=name=>fs.readFileSync(path.join(__dirname,'../site-internals/assets/js',name),'utf8');
const infrastructure=asset('infrastructure.js');
const database=asset('database-performance.js');
const php=asset('php-performance.js');

assert(infrastructure.includes('const trendSamples=[6,12,24,60].includes(Number(form.dataset.trendSamples))?Number(form.dataset.trendSamples):12;'));
assert(infrastructure.includes('if(samples.length>trendSamples)samples.shift();'));
assert(infrastructure.includes("samples.length+' / '+trendSamples+' samples"));
assert(!infrastructure.includes('MAX_SAMPLES=12'));

assert(database.includes('const chartSamples=[12,30,60].includes(Number(root.dataset.chartSamples))?Number(root.dataset.chartSamples):60;'));
assert(database.includes('history=history.filter(x=>x.time>=s.time-600).slice(-chartSamples);'));
assert(database.includes('const timeout=setTimeout(()=>controller.abort(),10000);'));
assert(database.includes('nextAt=performance.now()+10000;'));

// Execute the dashboard's real filtering and bucketing functions with deterministic data.
const vm=require('vm');
const section=(source,start,end)=>{
    const a=source.indexOf(start), b=source.indexOf(end,a+1);
    assert(a>=0&&b>a);
    return source.slice(a,b);
};
const config=section(php,'const bucketSeconds=', 'let endpoint;');
const filtered=section(php,'function filtered()', 'function ring(');
const checkWindow=vm.runInNewContext('(function(root,period,report){'+config+
    'const workload={value:"all"},lanes=["frontend"],merge=rows=>rows.length;'+filtered+'return filtered();})');
const report={now:300*110+42,recent:Array.from({length:14},(_,i)=>({lane:'frontend',bucket:111-i}))};
for(const value of [3,6,12,4,0,99]){
    const n=[3,6,12].includes(value)?value:12;
    const period={value,options:[12,6,3].map(value=>({value}))};
    const result=checkWindow({dataset:{bucketSeconds:'300',bucketCount:'12',windowDefault:'12'}},period,report);
    assert.equal(result.n,n);
    assert.equal(result.s,n);
    assert.equal(result.bins.length,n);
    assert(result.bins.every((b,i)=>b.time===(111-n+i)*300&&b.s===1));
}
assert(php.includes('r.bucket<bucket-bucketCount+1||r.bucket>bucket'));
const badges=section(infrastructure,'function syncBadges()', 'function history()');
const warning=section(infrastructure,'const warningPercent=', 'const trendSamples=');
const tone=vm.runInNewContext('(function(form,samples){'+warning+
    'const trendSamples=12,document={getElementById:()=>null};let result;'+
    'function setBadge(id,text,tone){if(id==="system")result=[text,tone];}'+badges+'syncBadges();return result;})');
for(const [cpu,expected] of [[79.99,'muted'],[80,'danger'],[80.01,'danger'],[null,'muted']]){
    const badge=tone({dataset:{warningPercent:'80'}},[{cpu,memory:null}]);
    assert.equal(badge[1],expected);
    if(cpu===null)assert.equal(badge[0],'');
}
assert.equal(tone({dataset:{warningPercent:'90'}},[{cpu:85,memory:null}])[1],'muted');

console.log('PASS: configurable display windows and unchanged Infrastructure, PHP and Database safety/storage ceilings.');
