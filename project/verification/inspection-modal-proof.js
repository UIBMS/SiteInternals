/* Isolated native-dialog interaction proof; never contacts a WordPress site. */
const assert=(ok,msg)=>{if(!ok)throw Error(msg);};
const handlers={},calls=[];
class Element {
    constructor(tag='div',panel=null){this.tag=tag;this.panel=panel;this.attrs={};this.dataset={};this.children=[];this.hidden=true;this.disabled=false;this.isConnected=true;this.open=false;this.scrollHeight=0;this.scrollTop=0;this.clientHeight=100;}
    closest(s){if(s==='button')return this.tag==='button'?this:null;if(s==='[data-wpi-inspection]')return this.panel;if(s.startsWith('#wpi-dashboard'))return dashboard;return null;}
    hasAttribute(k){return Object.prototype.hasOwnProperty.call(this.attrs,k);}
    setAttribute(k,v){this.attrs[k]=v;}
    removeAttribute(k){delete this.attrs[k];delete this[k];}
    append(...nodes){this.children.push(...nodes);}
    replaceChildren(...nodes){this.children=nodes;}
    showModal(){this.open=true;}
    close(){this.open=false;}
    get childElementCount(){return this.children.length;}
}
class HTMLSelectElement extends Element{}
const dashboard=new Element(),panel=new Element(),elements={},dialog=new Element('dialog'),dialogElements={};
panel.dataset={file:'a/a.php',version:'1.0',profile:'native',nonce:'start',savedNonce:'saved',endpoint:'https://example.test/wp-admin/admin-post.php'};
for(const k of ['results','rows','status','summary','label','identity','coverage','range','report-unavailable','source','export-status'])elements['[data-wpi-inspect-'+k+']']=new Element();
for(const k of ['start','saved','export','progress','page="-1"','page="1"']){
    const el=new Element('button',panel);el.attrs['data-wpi-inspect-'+k.replace(/=.*/,'')]='';elements['[data-wpi-inspect-'+k+']']=el;
}
for(const k of ['log','dialog-status','meter','dialog-counts','minimize','dialog-hint']){
    const el=new Element(k==='minimize'?'button':'div',panel);el.attrs['data-wpi-inspect-'+k]='';dialogElements['[data-wpi-inspect-'+k+']']=el;
}
dialog.querySelector=k=>dialogElements[k];elements['[data-wpi-inspect-dialog]']=dialog;
const size=new HTMLSelectElement();size.value='5';elements['[data-wpi-inspect-size]']=size;
panel.querySelector=k=>elements[k];panel.querySelectorAll=()=>[];
const token='a'.repeat(64),nonces={page:'page',advance:'advance',status:'status',download:'download'};
const job={file:panel.dataset.file,version:'1.0',profile:'native',token,generation:1,phase:'scan',php_files:1,php_discovered:2,dirs_pending:0,scan_ms:1000,skipped:0,errors:1,warnings:0,report_available:true};
const outcome=process.argv[3]||'full';
const report={assessment:{model:'3.1'},paged:true,retained:true,report_available:true,php_files:2,errors:1,warnings:0,skipped:0,unsafe:0,findings:[{type:'error',file:'f.php',code:'Rule.Test',message:'Finding'}],not_evaluated:[],total:1,size:5,page:1,filter:'all'};
if(outcome==='partial'){report.report_partial=true;report.observed_total=3;}
if(outcome==='unavailable'){report.report_available=false;report.retained=false;report.findings=[];}
let resolveAdvance;
const packet=data=>({ok:true,status:200,text:async()=>JSON.stringify({success:true,data})});
const fetch=async(url,{body})=>{
    const op=body.get('wpi_inspect_operation');calls.push(op);
    if(op==='start')return packet({code:'ready',job,nonces});
    assert(op==='advance','Unexpected request');return new Promise(resolve=>{resolveAdvance=()=>resolve(packet({code:'incomplete',job:{...job,generation:2,report_available:report.report_available},report,nonces}));});
};
const document={body:new Element(),addEventListener:(k,fn)=>handlers[k]=fn,createElement:t=>new Element(t),createDocumentFragment:()=>new Element('fragment')};
const window={fetch:true,wpiInspectorUI:{starting:'Preparing',running:'Inspecting',progress:'%1$s PHP files � %2$s findings',progress_total:'%1$s / %2$s PHP files � %3$s findings',analyzing:'Analyzing PHP source against enabled static rules',assessment_saved:'Quality assessment saved',report_saved:'Detailed report saved',dialog_counts:'%1$s PHP files evaluated · %2$s observations',partial_report:'Partial report: %1$s / %2$s observations',report_unavailable_complete:'Assessment saved; detailed report unavailable.',static_complete:'Static scan completed',again:'Inspect again',failed:'Failed',version:'Version',range:'%1$s-%2$s of %3$s',clear:'Clear',review:'Review',zero:'0',empty:'No findings'}};
new Function('window','document','Element','HTMLSelectElement','URL','URLSearchParams','location','fetch','setTimeout',require('fs').readFileSync(process.argv[2],'utf8'))(window,document,Element,HTMLSelectElement,URL,URLSearchParams,{href:'https://example.test/wp-admin/admin.php',origin:'https://example.test'},fetch,setTimeout);
const click=target=>handlers.click({target,preventDefault(){}});
const ticks=async()=>{for(let i=0;i<60;i++)await Promise.resolve();};
(async()=>{
    click(elements['[data-wpi-inspect-start]']);await ticks();
    assert(dialog.open&&calls.join(',')==='start,advance','Modal did not open with existing scan');
    let escaped=false;dialog.oncancel({preventDefault(){escaped=true;}});assert(escaped&&dialog.open,'Escape closed dialog');
    assert(dialogElements['[data-wpi-inspect-meter]'].value===50&&dialogElements['[data-wpi-inspect-log]'].children.length>=2,'No real progress logs');
    click(dialogElements['[data-wpi-inspect-minimize]']);assert(!dialog.open&&!elements['[data-wpi-inspect-progress]'].hidden&&elements['[data-wpi-inspect-start]'].disabled,'Minimize interrupted inspection');
    click(elements['[data-wpi-inspect-progress]']);assert(dialog.open&&calls.join(',')==='start,advance','Reopen created another inspection');
    resolveAdvance();await ticks();
    assert(dialog.open&&dialogElements['[data-wpi-inspect-minimize]'].textContent==='Close'&&!elements['[data-wpi-inspect-results]'].hidden,'Completion did not render or keep dialog open');
    const activity=dialogElements['[data-wpi-inspect-log]'].children.map(e=>e.children[1]?.textContent);
    assert(activity.includes('Analyzing PHP source against enabled static rules')&&activity.includes('Quality assessment saved')&&activity.includes('Detailed report saved')===(outcome==='full'),'Evidence-backed stages missing or false report claim');
    assert(elements['[data-wpi-inspect-status]'].textContent===(outcome==='partial'?'Partial report: 1 / 3 observations':outcome==='unavailable'?'Assessment saved; detailed report unavailable.':'Static scan completed'),'Incorrect final outcome');
    assert(dialogElements['[data-wpi-inspect-dialog-hint]'].hidden&&dialogElements['[data-wpi-inspect-dialog-counts]'].textContent===('2 PHP files evaluated · '+(outcome==='partial'?3:1)+' observations'),'Completion hint or totals incorrect');
    click(dialogElements['[data-wpi-inspect-minimize]']);assert(!dialog.open&&!elements['[data-wpi-inspect-start]'].disabled,'Explicit close failed');
    console.log('PASS: start, activity log, real progress, Escape prevention, minimize, reopen without restart, completion and explicit close.');
})().catch(err=>{console.error(err);process.exitCode=1;});

