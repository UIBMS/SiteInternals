/* Local-only deterministic DOM contract fixture; no WordPress or live requests. */
const assert=require('node:assert/strict'),fs=require('node:fs'),vm=require('node:vm');
class Element {
    constructor(tag='div'){this.tag=tag;this.children=[];this.dataset={};this.attrs={};this.textContent='';this.hidden=false;this.disabled=false;this.isConnected=true;}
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
const select=make('[data-wpi-inspect-size]','select');select.value='10';select.attrs['data-wpi-inspect-size']='';
const previous=make('[data-wpi-inspect-page="-1"]','button'),next=make('[data-wpi-inspect-page="1"]','button');
for(const [el,d] of [[previous,'-1'],[next,'1']]){el.attrs['data-wpi-inspect-page']='';el.dataset.wpiInspectPage=d;}
const filters=['all','error','warning'].map(k=>{const el=new Element('button');el.attrs['data-wpi-inspect-filter']='';el.dataset.wpiInspectFilter=k;return el;});
panel.querySelector=k=>els[k];panel.querySelectorAll=()=>filters;
const start=new Element('button');start.attrs['data-wpi-inspect-start']='';
const token='a'.repeat(64),job={file:'demo/demo.php',version:'1.0',profile:'native',token};
const findings=Array.from({length:63},(_,i)=>({file:'src/test.php',line:i+1,column:1,type:i<41?'error':'warning',category:i<41?'security':'performance',level:i<41?'high':'low',status:i<41?'confirmed':'review',basis:'context_required',documented:false,profiles:['wpcs'],evidence:[],code:'WordPress.Example.Rule',message:i===0?'<img src=x onerror=alert(1)>':'Finding '+i}));
const report={paged:true,errors:41,warnings:22,php_files:3,skipped:0,unsafe:0,complete:false,truncated:false,not_evaluated:['Generic.PHP.Syntax'],filter_counts:{status_confirmed:41,status_review:22}};
function page(filter,size,index){const all=filter==='all'?findings:findings.filter(f=>f.type===filter);index=Math.min(index,Math.max(1,Math.ceil(all.length/size)));return {...report,findings:all.slice((index-1)*size,index*size),filter,size,page:index,total:all.length};}
let calls=0;
const translations={categories:{security:'Security',performance:'Performance'},statuses:{confirmed:'Confirmed',review:'Requires Review'},levels:{high:'High',low:'Low'},basis:{context_required:'Review'},starting:'Starting',running:'Running',again:'Inspect again',inspect:'Inspect plugin',complete:'Complete',incomplete:'Limited coverage',review:'Review recommended',clear:'No findings',all:'All',errors:'Errors',warnings:'Warnings',error:'Error',warning:'Warning',empty:'No findings',omitted:'Not evaluated:',truncated:'Truncated',version:'Version',range:'%1$s–%2$s of %3$s findings',zero:'0 findings',failed:'Failed',wait:'Wait',progress:'Inspecting %1$s files · %2$s findings',progress_total:'Inspecting %1$s / %2$s files · %3$s findings'};
const context={window:{fetch:true,wpiInspectorUI:translations},document:{addEventListener:(k,fn)=>listeners[k]=fn,createElement:t=>new Element(t),createDocumentFragment:()=>new Element('fragment')},
Element,HTMLSelectElement,URL,URLSearchParams,setTimeout:()=>{},location:{href:'https://example.test/wp-admin/admin.php',origin:'https://example.test'},fetch:async(url,options)=>{
    calls++;const op=options.body.get('wpi_inspect_operation');
    if(calls===1){assert.equal(op,'start');return {ok:true,text:async()=>JSON.stringify({success:true,data:{code:'ready',job:{...job,generation:0,phase:'cleanup',php_files:0,errors:0,warnings:0},nonces:{advance:'next',cancel:'cancel',page:'page'}}})};}
    assert.equal(options.body.get('wpi_inspect_token'),token);
    assert.ok(op==='advance'||op==='page');assert.equal(options.body.get('wpi_inspect_nonce'),op==='advance'?'next':'page');
    const filter=options.body.get('wpi_inspect_filter')||'all',size=Number(options.body.get('wpi_inspect_size')||10),index=Number(options.body.get('wpi_inspect_page')||1);
    return {ok:true,text:async()=>JSON.stringify({success:true,data:{code:'incomplete',job:{...job,generation:1},report:page(filter,size,index),nonces:{advance:'next',cancel:'cancel',page:'page'}}})};
}};
vm.runInNewContext(fs.readFileSync(require('node:path').join(__dirname,'../site-internals/assets/js/plugin-inspector.js'),'utf8'),context);
const tick=()=>new Promise(r=>setImmediate(r));
const click=target=>listeners.click({target,preventDefault(){}});
const rows=()=>els['[data-wpi-inspect-rows]'].children;
const range=()=>els['[data-wpi-inspect-range]'].textContent;
(async()=>{
 assert.equal(calls,0);click(start);await tick();assert.equal(calls,2);
 assert.equal(rows().length,10);assert.equal(range(),'1–10 of 63 findings');
 assert.equal(rows()[0].children[1].children[0].textContent,findings[0].message);
 assert.equal(rows()[0].children[1].children[0].children.length,0);
 for(const size of [5,10,20,50]){select.value=String(size);listeners.change({target:select});await tick();assert.equal(rows().length,size);assert.equal(previous.disabled,true);}
 click(next);await tick();assert.equal(rows().length,13);assert.equal(range(),'51–63 of 63 findings');assert.equal(next.disabled,true);
 click(filters[1]);await tick();assert.equal(rows().length,41);assert.equal(range(),'1–41 of 41 findings');assert.equal(next.disabled,true);
 click(filters[2]);await tick();assert.equal(rows().length,22);assert.equal(range(),'1–22 of 22 findings');assert.equal(previous.disabled,true);
 select.value='5';listeners.change({target:select});await tick();click(next);await tick();assert.equal(range(),'6–10 of 22 findings');
 click(previous);await tick();assert.equal(range(),'1–5 of 22 findings');assert.equal(calls,12);
 console.log('PASS: 5/10/20/50 page sizes, all/error/warning filters, boundaries, reset and safe text rendering; no automatic scan requests');
})().catch(e=>{console.error(e);process.exitCode=1;});
