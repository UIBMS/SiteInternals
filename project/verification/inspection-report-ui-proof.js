/* Deterministic two-panel and lost-response proof; no live WordPress requests. */
async function proof(source,mode='network') {
    const assert=(ok,msg)=>{if(!ok)throw Error(msg);};
    const callbacks={},requests=[],waiters=new Map(),delays=[];
    class Element {
        constructor(tag='div',panel=null){this.tag=tag;this.panel=panel;this.attrs={};this.dataset={};this.children=[];this.hidden=true;this.disabled=false;this.isConnected=true;}
        closest(s){if(s==='button')return this.tag==='button'?this:null;if(s==='[data-wpi-inspection]')return this.panel;if(s.startsWith('#wpi-dashboard'))return dashboard;return null;}
        hasAttribute(k){return Object.prototype.hasOwnProperty.call(this.attrs,k);}
        setAttribute(k,v){this.attrs[k]=v;}
        append(...nodes){this.children.push(...nodes);}
        replaceChildren(...nodes){this.children=nodes;}
    }
    class HTMLSelectElement extends Element{}
    class FixtureURL {constructor(s){assert(s==='https://example.test/wp-admin/admin-post.php','unexpected endpoint');this.origin='https://example.test';this.pathname='/wp-admin/admin-post.php';this.username=this.password=this.search=this.hash='';}}
    class FixtureParams {constructor(obj){this.obj=obj;}get(k){return this.obj[k];}}
    const dashboard=new Element(),panels={};
    function makePanel(file){
        const p=new Element();p.dataset={file,version:'1.0',profile:'native',nonce:'start',endpoint:'https://example.test/wp-admin/admin-post.php'};
        const els={};for(const k of ['results','rows','status','summary','label','identity','coverage','range','report-unavailable'])els['[data-wpi-inspect-'+k+']']=new Element();
        els['[data-wpi-inspect-size]']=new HTMLSelectElement();els['[data-wpi-inspect-size]'].value='5';
        els['[data-wpi-inspect-page="-1"]']=new Element('button');els['[data-wpi-inspect-page="1"]']=new Element('button');
        p.querySelector=k=>els[k];p.detail=[new Element(),new Element(),new Element()];p.querySelectorAll=k=>k==='[data-wpi-inspect-detail]'?p.detail:[];p.start=new Element('button',p);p.start.attrs['data-wpi-inspect-start']='';p.els=els;panels[file]=p;return p;
    }
    const a=makePanel('a/a.php'),b=makePanel('b/b.php');
    const nonce={advance:'advance',status:'status',page:'page',cancel:'cancel'};
    const token=file=>(file[0]==='a'?'a':'b').repeat(64);
    const job=(file,generation)=>({file,version:'1.0',profile:'native',token:token(file),generation,phase:'scan',php_files:generation,errors:0,warnings:0});
    const reply=data=>({ok:true,status:200,text:async()=>JSON.stringify({success:true,data})});
    const failure=code=>({ok:false,status:code==='storage_retry'?503:403,text:async()=>JSON.stringify({success:false,data:{code}})});
    const report={paged:true,php_files:2,errors:0,warnings:0,skipped:0,unsafe:0,findings:[],not_evaluated:[],total:0,size:5,page:1,filter:'all'};
    const fetch=async(url,{body})=>{
        const file=body.get('wpi_plugin_file'),op=body.get('wpi_inspect_operation'),gen=Number(body.get('wpi_inspect_generation'));
        requests.push({file,op,gen});
        if(op==='start'){
            return reply({code:'ready',job:job(file,0),nonces:nonce});
        }
        assert(body.get('wpi_inspect_token')===token(file),'cross-plugin token');
        if(op==='status'){assert(file==='a/a.php','wrong recovery scope');return reply({code:'ready',job:job(file,mode==='database'||mode==='report-io'?0:1),nonces:nonce});}
        if(op==='advance'&&gen===0){
            const count=requests.filter(r=>r.file===file&&r.op==='advance'&&r.gen===0).length;
            if(mode==='database'&&file==='a/a.php'&&count===2)return failure('storage_retry');
            if(mode==='report-io'&&file==='a/a.php'&&count>1)return failure('storage_report_io');
            if(mode==='database'&&file==='a/a.php'&&count===3)return reply({code:'ready',job:job(file,1),nonces:nonce});
            // Both initial advances wait, so a global browser claim would fail.
            return await new Promise((resolve,reject)=>waiters.set(file,{resolve,reject}));
        }
        assert(op==='advance'&&gen===1,'unexpected replay or operation');
        if(mode==='report-loss'&&file==='a/a.php')return reply({code:'incomplete',job:{...job(file,2),errors:1,report_available:false},nonces:nonce,report:{...report,errors:1,total:1,report_available:false,assessment:{model:'3.1'}}});
        return reply({code:'incomplete',job:job(file,2),nonces:nonce,report});
    };
    const document={addEventListener:(k,fn)=>callbacks[k]=fn,createElement:t=>new Element(t),createDocumentFragment:()=>new Element('fragment')};
    const window={fetch:true,wpiInspectorUI:{running:'Running',starting:'Starting',reconnecting:'Reconnecting',failed:'Failed',progress:'Inspecting %1$s � %2$s',static_complete:'Completed',again:'Again',version:'Version',range:'%1$s-%2$s of %3$s',zero:'0',empty:'No findings',clear:'Clear',wait:'Busy',storage_retry:'Database interrupted',storage_permission:'Permission denied',storage_report_io:'Report write failed',storage_report_lost:'Report lost',report_unavailable_running:'Continuing without detail',report_unavailable_complete:'Assessment saved without detail',report_retry:'Retrying report'}};
    // The test adapter supplies only the standard browser primitives used above.
    new Function('window','document','Element','HTMLSelectElement','URL','URLSearchParams','location','fetch','setTimeout',source)(window,document,Element,HTMLSelectElement,FixtureURL,FixtureParams,{href:'https://example.test/wp-admin/admin.php',origin:'https://example.test'},fetch,(fn,ms)=>{delays.push(ms);return Promise.resolve().then(fn);});
    const click=p=>callbacks.click({target:p.start,preventDefault(){}});
    const ticks=async()=>{for(let i=0;i<60;i++)await Promise.resolve();};
    click(a);click(b);await ticks();
    assert(waiters.size===2,'second plugin was blocked');assert(a.start.disabled&&b.start.disabled,'both scans not active');
    waiters.get('b/b.php').resolve(reply({code:'ready',job:job('b/b.php',1),nonces:nonce}));await ticks();
    assert(b.els['[data-wpi-inspect-results]'].hidden===false,'second result not rendered');
    // Simulate server committed generation 1 but response lost.
    if(mode==='network')waiters.get('a/a.php').reject(Error('connection interrupted'));
    else if(mode==='database')waiters.get('a/a.php').resolve(failure('storage_retry'));
    else if(mode==='report-loss')waiters.get('a/a.php').resolve(reply({code:'ready',job:{...job('a/a.php',1),report_available:false,errors:1},nonces:nonce}));
    else if(mode==='report-io')waiters.get('a/a.php').resolve(failure('storage_report_io'));
    else waiters.get('a/a.php').resolve(failure('storage_permission'));
    await ticks();
    assert(!a.start.disabled&&!b.start.disabled,'scan buttons did not recover');
    if(mode==='report-loss'){
        assert(a.els['[data-wpi-inspect-results]'].hidden===false,'Aggregate summary did not render');
        assert(a.els['[data-wpi-inspect-status]'].textContent==='Assessment saved without detail','Missing detail status not shown');
        assert(a.detail.every(el=>el.hidden)&&!a.els['[data-wpi-inspect-report-unavailable]'].hidden,'Detail controls not hidden or notice absent');
        assert(requests.filter(r=>r.file==='a/a.php'&&r.op==='start').length===1,'Scan restarted instead of continuing');
        assert(!requests.some(r=>r.op==='cancel'),'Unsafe cancellation attempted');
        assert(b.els['[data-wpi-inspect-results]'].hidden===false&&b.detail.every(el=>!el.hidden),'Independent detailed result affected');
        return 'PASS: report loss continues same lease, renders summary-only, and preserves independent detailed result.';
    }
    if(mode==='report-io'){
        assert(a.els['[data-wpi-inspect-status]'].textContent==='Report write failed','Persistent write failure not reported');
        assert(requests.filter(r=>r.file==='a/a.php'&&r.op==='advance').length===4,'Persistent I/O retry count mismatch');
        assert(requests.filter(r=>r.file==='a/a.php'&&r.op==='status').length===3,'Failed I/O replay without cursor reconciliation');
        assert(b.els['[data-wpi-inspect-results]'].hidden===false,'Independent scan affected');
        return 'PASS: I/O retry reconciles committed status three times, persistent host failure stops only the affected panel.';
    }
    if(mode==='permanent'){
        assert(a.els['[data-wpi-inspect-status]'].textContent==='Permission denied','permanent fault did not display exact category');
        assert(!requests.some(r=>r.file==='a/a.php'&&r.op==='status'),'permanent permission fault retried');
        assert(b.els['[data-wpi-inspect-results]'].hidden===false,'permanent fault affected another plugin');return 'PASS: permanent permission fault stops only the affected plugin.';
    }
    assert(a.els['[data-wpi-inspect-results]'].hidden===false&&b.els['[data-wpi-inspect-results]'].hidden===false,'one result replaced the other');
    assert(requests.filter(r=>r.file==='a/a.php'&&r.op==='advance'&&r.gen===0).length===(mode==='database'?3:1),'uncertain generation repeated without a status check');
    if(mode==='database'){
        const sequence=requests.filter(r=>r.file==='a/a.php').map(r=>r.op+':'+r.gen).join(',');
        assert(sequence==='start:NaN,advance:0,status:NaN,advance:0,status:NaN,advance:0,advance:1','database recovery did not reconcile each retry');
        assert(delays[0]===500&&delays[1]===1000,'database retry did not back off');
    }
    assert(requests.some(r=>r.file==='a/a.php'&&r.op==='status'),'committed status was not read');
    assert(requests.some(r=>r.file==='a/a.php'&&r.op==='advance'&&r.gen===1),'resume cursor was not used');
    return 'PASS: '+mode+' recovery, independent browser runs and exact committed cursors.';
}
if(typeof require==='function'&&typeof module!=='undefined'&&require.main===module){
    const fs=require('node:fs'),path=require('node:path');
    const source=fs.readFileSync(path.join(__dirname,'../../site-internals/assets/js/plugin-inspector.js'),'utf8');
    (async()=>{for(const mode of ['network','database','permanent','report-loss','report-io'])console.log(await proof(source,mode));})().catch(e=>{console.error(e);process.exitCode=1;});
}

