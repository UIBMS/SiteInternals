/* Isolated saved-report UI proof: no live requests. */
const assert=(ok,msg)=>{if(!ok)throw Error(msg);};
const calls=[],handlers={},submitted=[];
class Element {
    constructor(tag='div',panel=null){this.tag=tag;this.panel=panel;this.attrs={};this.dataset={};this.children=[];this.hidden=true;this.disabled=false;this.isConnected=true;}
    closest(s){if(s==='button')return this.tag==='button'?this:null;if(s==='[data-wpi-inspection]')return this.panel;if(s.startsWith('#wpi-dashboard'))return dashboard;return null;}
    hasAttribute(k){return Object.prototype.hasOwnProperty.call(this.attrs,k);}
    setAttribute(k,v){this.attrs[k]=v;}
    append(...nodes){this.children.push(...nodes);}
    replaceChildren(...nodes){this.children=nodes;}
    remove(){}
    submit(){submitted.push(Object.fromEntries(this.children.map(el=>[el.name,el.value])));}
}
class HTMLSelectElement extends Element{}
const dashboard=new Element(),panel=new Element(),elements={};
panel.dataset={file:'a/a.php',version:'1.0',profile:'native',nonce:'start',savedNonce:'saved',endpoint:'https://example.test/wp-admin/admin-post.php'};
for(const k of ['results','rows','status','summary','label','identity','coverage','range','report-unavailable','source','export-status'])elements['[data-wpi-inspect-'+k+']']=new Element();
for(const k of ['saved','start','export','page="-1"','page="1"']){
    const el=new Element('button',panel);el.attrs['data-wpi-inspect-'+k.replace(/=.*/,'')]='';
    if(k.startsWith('page'))el.dataset.wpiInspectPage=k.includes('-1')?'-1':'1';
    elements['[data-wpi-inspect-'+k+']']=el;
}
const size=new HTMLSelectElement();size.value='5';elements['[data-wpi-inspect-size]']=size;
const exportFormat=new HTMLSelectElement();exportFormat.value='';const option=new Element('option');exportFormat.querySelector=()=>option;elements['[data-wpi-inspect-export-format]']=exportFormat;
panel.querySelector=k=>elements[k];panel.querySelectorAll=()=>[];
const token='a'.repeat(64),cursor='5.100.'+'b'.repeat(64);
const nonces={page:'page',download:'download'};
const rows=Array.from({length:6},(_,i)=>({type:'error',file:'f.php',code:'Rule.Test',message:'Finding '+i}));
const job={file:panel.dataset.file,version:'1.0',profile:'native',token,generation:7,report_available:true};
const report=page=>({paged:true,retained:true,report_available:true,php_files:1,errors:6,warnings:0,skipped:0,unsafe:0,findings:rows.slice((page-1)*5,page*5),not_evaluated:[],total:6,size:5,page,filter:'all',next_cursor:page===1?cursor:''});
const fetch=async(url,{body})=>{
    const op=body.get('wpi_inspect_operation');calls.push(op);
    if(op==='saved')assert(body.get('wpi_inspect_token')===''&&body.get('wpi_inspect_nonce')==='saved','Saved operation not scoped');
    else assert(op==='page'&&body.get('wpi_inspect_cursor')===cursor&&body.get('wpi_inspect_token')===token,'Cursor not passed for next page');
    return {ok:true,status:200,text:async()=>JSON.stringify({success:true,data:{code:'incomplete',job,report:report(op==='saved'?1:2),nonces}})};
};
const document={body:new Element(),addEventListener:(k,fn)=>handlers[k]=fn,createElement:t=>new Element(t),createDocumentFragment:()=>new Element('fragment')};
const window={fetch:true,wpiInspectorUI:{saved_report:'Saved report',failed:'Failed',version:'Version',range:'%1$s-%2$s of %3$s',clear:'Clear',review:'Review',zero:'0',empty:'No findings'}};
new Function('window','document','Element','HTMLSelectElement','URL','URLSearchParams','location','fetch','setTimeout',require('fs').readFileSync(process.argv[2],'utf8'))(window,document,Element,HTMLSelectElement,URL,URLSearchParams,{href:'https://example.test/wp-admin/admin.php',origin:'https://example.test'},fetch,setTimeout);
const click=k=>handlers.click({target:elements['[data-wpi-inspect-'+k+']'],preventDefault(){}});
const ticks=async()=>{for(let i=0;i<60;i++)await Promise.resolve();};
(async()=>{
    click('saved');await ticks();
    assert(calls.join(',')==='saved'&&!elements['[data-wpi-inspect-results]'].hidden&&elements['[data-wpi-inspect-status]'].textContent==='Saved report','Saved view triggered scan or did not render');
    assert(!option.hidden,'JSONL not offered on retained report');
    click('page="1"');await ticks();
    assert(calls.join(',')==='saved,page'&&elements['[data-wpi-inspect-range]'].textContent==='6-6 of 6','Saved next page wrong');
    exportFormat.value='jsonl';click('export');
    assert(submitted.length===1&&submitted[0].wpi_inspect_operation==='download'&&submitted[0].wpi_inspect_token===token&&submitted[0].wpi_inspect_nonce==='download','Direct authenticated JSONL download not submitted');
    assert(calls.join(',')==='saved,page','Download used paginated requests or inspection');
    console.log('PASS: saved button only loads report, next page uses signed cursor, JSONL export posts authenticated direct download.');
})().catch(err=>{console.error(err);process.exitCode=1;});
