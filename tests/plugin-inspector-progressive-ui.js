/* Local-only deterministic DOM contract fixture; no WordPress or live requests. */
const assert=require('node:assert/strict'),fs=require('node:fs'),vm=require('node:vm');
class Element {
    constructor(tag='div'){this.tag=tag;this.children=[];this.dataset={};this.attrs={};this.textContent='';this.history=[];this.hidden=false;this.disabled=false;this.isConnected=true;}
    set textContent(value){this._text=value;if(this.history)this.history.push(value);}
    get textContent(){return this._text;}
    append(...children){this.children.push(...children.flatMap(c=>c.tag==='fragment'?c.children:[c]));}
    replaceChildren(...children){this.children=children;}
    setAttribute(k,v){this.attrs[k]=v;}
    hasAttribute(k){return Object.prototype.hasOwnProperty.call(this.attrs,k);}
    closest(selector){if(selector==='button')return this.tag==='button'?this:null;if(selector==='[data-wpi-inspection]')return panel;if(selector.startsWith('#wpi-dashboard'))return dashboard;return null;}
}
class HTMLSelectElement extends Element{}
const dashboard=new Element(),panel=new Element(), els={},listeners={};panel.dataset={endpoint:'https://example.test/wp-admin/admin-post.php',file:'demo/demo.php',version:'1.0',profile:'native',nonce:'sample'};
function make(key,tag='div'){const el=tag==='select'?new HTMLSelectElement(tag):new Element(tag);els[key]=el;return el;}
for(const k of ['results','rows','status','summary','label','files','errors','warnings','identity','result-state','coverage','range'])make('[data-wpi-inspect-'+k+']');
const select=make('[data-wpi-inspect-size]','select');select.value='20';select.attrs['data-wpi-inspect-size']='';
const previous=make('[data-wpi-inspect-page="-1"]','button'),next=make('[data-wpi-inspect-page="1"]','button');
for(const [el,d] of [[previous,'-1'],[next,'1']]){el.attrs['data-wpi-inspect-page']='';el.dataset.wpiInspectPage=d;}
const filters=['all','error','warning'].map(k=>{const el=new Element('button');el.attrs['data-wpi-inspect-filter']='';el.dataset.wpiInspectFilter=k;return el;});
panel.querySelector=k=>els[k];panel.querySelectorAll=()=>filters;
const quality=make('[data-wpi-quality]');const qualityFields={};
for(const key of ['overall','stamp','validation','notice'])qualityFields['[data-quality-'+key+']']=new Element();
const qualityLines=['security','wordpress','performance','maintainability'].map(k=>{const e=new Element();e.dataset.qualityKey=k;const meter=new Element('meter'),strong=new Element('strong');e.querySelector=x=>x==='meter'?meter:strong;return e;});
quality.querySelector=k=>qualityFields[k];quality.querySelectorAll=()=>qualityLines;
const start=new Element('button');start.attrs['data-wpi-inspect-start']='';
const token='a'.repeat(64),job={file:'demo/demo.php',version:'1.0',profile:'native',token};
const findings=Array.from({length:13411},(_,i)=>({file:'src/test.php',line:i+1,column:1,type:i<1205?'error':'warning',code:'WordPress.Example.Rule',message:i===0?'<img src=x onerror=alert(1)>':'Finding '+i}));
const report={paged:true,errors:1205,warnings:12206,php_files:1207,complete:false,truncated:false,not_evaluated:['Advanced.context_and_dataflow'],assessment:{marks:{security:90,wordpress:70,performance:80,maintainability:60}},display:{overall:'B · 80/100',stamp:'Saved',notice:'',validation:'PHP syntax passed',label:'B · 80/100'}};
function page(filter,size,index){const all=filter==='all'?findings:findings.filter(f=>f.type===filter);index=Math.min(index,Math.max(1,Math.ceil(all.length/size)));return {...report,findings:all.slice((index-1)*size,index*size),filter,size,page:index,total:all.length};}
let calls=0;
const translations={starting:'Starting',running:'Running',again:'Inspect again',inspect:'Inspect plugin',complete:'Complete',incomplete:'Limited coverage',review:'Review recommended',clear:'No findings',all:'All',errors:'Errors',warnings:'Warnings',error:'Error',warning:'Warning',empty:'No findings',omitted:'Not evaluated:',truncated:'Truncated',version:'Version',range:'%1$s–%2$s of %3$s findings',zero:'0 findings',failed:'Failed',wait:'Wait',progress:'Inspecting %1$s files · %2$s findings',progress_total:'Inspecting %1$s / %2$s files · %3$s findings',progress_rate:'%1$s s active · %2$s files/s',progress_eta:'Approx. %1$s s remaining',progress_reused:'%1$s cached results reused'};
const context={window:{fetch:true,wpiInspectorUI:translations},document:{addEventListener:(k,fn)=>listeners[k]=fn,createElement:t=>new Element(t),createDocumentFragment:()=>new Element('fragment')},
Element,HTMLSelectElement,URL,URLSearchParams,location:{href:'https://example.test/wp-admin/admin.php',origin:'https://example.test'},fetch:async(url,options)=>{
    calls++;const op=options.body.get('wpi_inspect_operation');
    const nonce={advance:'next',cancel:'cancel',page:'page'};
    if(calls===1){assert.equal(op,'start');return {ok:true,text:async()=>JSON.stringify({success:true,data:{code:'ready',job:{...job,generation:0,phase:'cleanup',php_files:0,errors:0,warnings:0},nonces:nonce}})};}
    if(op==='advance'){
        assert.equal(options.body.get('wpi_inspect_token'),token);assert.equal(options.body.get('wpi_inspect_nonce'),'next');
        assert.equal(options.body.get('wpi_inspect_size'),'20');
        const gen=Number(options.body.get('wpi_inspect_generation'));assert.equal(gen,calls-2);
        if(gen<2)return {ok:true,text:async()=>JSON.stringify({success:true,data:{code:'ready',job:{...job,generation:gen+1,phase:'scan',php_files:gen*50,errors:gen,warnings:0,skipped:0,php_discovered:1207,dirs_pending:0,scan_ms:2000,cache_hits:25},nonces:nonce}})};
        return {ok:true,text:async()=>JSON.stringify({success:true,data:{code:'incomplete',job,report:page('all',20,1),nonces:nonce}})};
    }
    assert.equal(op,'page');assert.equal(options.body.get('wpi_inspect_token'),token);assert.equal(options.body.get('wpi_inspect_nonce'),'page');
    const r=page(options.body.get('wpi_inspect_filter'),Number(options.body.get('wpi_inspect_size')),Number(options.body.get('wpi_inspect_page')));
    return {ok:true,text:async()=>JSON.stringify({success:true,data:{code:'incomplete',job,report:r,nonces:nonce}})};
}};
vm.runInNewContext(fs.readFileSync(require('node:path').join(__dirname,'../site-internals/assets/js/plugin-inspector.js'),'utf8'),context);
const click=target=>listeners.click({target,preventDefault(){}});
const rows=()=>els['[data-wpi-inspect-rows]'].children;
const range=()=>els['[data-wpi-inspect-range]'].textContent;
const tick=()=>new Promise(r=>setImmediate(r));
(async()=>{
 assert.equal(calls,0);click(start);await tick();assert.equal(calls,4);
 assert.equal(quality.hidden,false);assert.equal(qualityFields['[data-quality-validation]'].textContent,'PHP syntax passed');
 assert.equal(qualityLines[0].querySelector('strong').textContent,'90/100');
 assert.ok(els['[data-wpi-inspect-status]'].history.some(x=>x.includes('25.0 files/s')&&x.includes('1207')&&x.includes('cached results')));
 assert.equal(rows().length,20);assert.equal(range(),'1–20 of 13411 findings');
 for(const size of [5,10,20,50]){select.value=String(size);listeners.change({target:select});await tick();assert.equal(rows().length,size);assert.equal(previous.disabled,true);}
 click(next);await tick();assert.equal(rows().length,50);assert.equal(range(),'51–100 of 13411 findings');
 click(filters[1]);await tick();assert.equal(rows().length,50);assert.equal(range(),'1–50 of 1205 findings');
 click(filters[2]);await tick();assert.equal(rows().length,50);assert.equal(range(),'1–50 of 12206 findings');
 select.value='5';listeners.change({target:select});await tick();click(next);await tick();assert.equal(range(),'6–10 of 12206 findings');
 click(previous);await tick();assert.equal(range(),'1–5 of 12206 findings');
 console.log('PASS: progressive AJAX batches, exact generation/nonce, server paging and filters with 13411 findings');
})().catch(e=>{console.error(e);process.exitCode=1;});
