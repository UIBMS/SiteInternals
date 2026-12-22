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

assert(php.includes('const n=[3,6,12].includes(Number(period.value))?Number(period.value):12;'));
assert(php.includes('r.bucket<bucket-11||r.bucket>bucket'));

console.log('PASS: configurable display windows and unchanged Infrastructure, PHP and Database safety/storage ceilings.');
