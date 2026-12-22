/* PCI-05: explicit, transient per-plugin inspection; delegated events survive native fragment navigation.
 * No source execution, remote API, auto-start, replay, browser persistence or HTML from findings. */
(function(){
    'use strict';
    if(!window.fetch)return;
    const t=window.wpiInspectorUI||{};
    const state=new WeakMap(),sizes=new Set([5,10,20,50]);
    let active=null,latestNative=null,exporting=null;
    const q=(p,selector)=>p.querySelector(selector);
    const set=(p,selector,value)=>{const el=q(p,selector);if(el)el.textContent=String(value);};
    const messages={};
    for(const code of ['unavailable','limited','unsupported','stale','busy','expired','failed'])messages[code]=t[code]||t.failed||'Inspection unavailable.';
    function endpoint(panel){
        const url=new URL(panel.dataset.endpoint,location.href);
        if(url.origin!==location.origin||!url.pathname.endsWith('/admin-post.php')||url.username||url.password||url.search||url.hash)throw Error('failed');
        return url;
    }
    async function request(panel,operation,token,nonce,extra={}){
        const body=new URLSearchParams({
            action:'wpi_plugin_inspect',wpi_inspect_operation:operation,wpi_plugin_file:panel.dataset.file,
            wpi_plugin_version:panel.dataset.version,wpi_inspect_profile:panel.dataset.profile,
            wpi_inspect_token:token||'',wpi_inspect_nonce:nonce,...extra
        });
        const response=await fetch(endpoint(panel),{method:'POST',credentials:'same-origin',cache:'no-store',redirect:'error',
            headers:{'Accept':'application/json'},body});
        const text=await response.text();
        if(text.length>2200000)throw Error('limited');
        let packet;try{packet=JSON.parse(text);}catch(_){throw Error('failed');}
        if(!packet||typeof packet.data!=='object'||!packet.data)throw Error('failed');
        if(!response.ok||packet.success!==true){
            const detail=packet.data.reason||packet.data.code;
            throw Error(Object.prototype.hasOwnProperty.call(messages,detail)?detail:'failed');
        }
        return packet.data;
    }
    function renderPage(panel){
        const s=state.get(panel);if(!s)return;
        const paged=s.report.paged===true;
        const list=paged?s.report.findings:s.filter==='all'?s.report.findings:s.report.findings.filter(f=>f.type===s.filter);
        const total=paged?s.report.total:list.length;
        const pages=Math.max(1,Math.ceil(total/s.size));
        s.page=Math.min(pages,Math.max(1,s.page));
        const first=(s.page-1)*s.size,visible=paged?list:list.slice(first,first+s.size);
        const rows=q(panel,'[data-wpi-inspect-rows]');
        rows.replaceChildren();
        const fragment=document.createDocumentFragment();
        for(const finding of visible){
            const row=document.createElement('tr');
            const severity=document.createElement('td'),pill=document.createElement('span');
            pill.className='wpi-plugin-severity';pill.dataset.tone=finding.type==='error'?'danger':'warning';
            pill.textContent=finding.type==='error'?t.error:t.warning;severity.append(pill);row.append(severity);
            const desc=document.createElement('td'),message=document.createElement('strong'),source=document.createElement('small');
            message.textContent=finding.message;
            const profiles=Array.isArray(finding.profiles)?finding.profiles.map(p=>p==='wpcs'?'WPCS':p==='plugin_check'?'Plugin Check':p==='uibms'?'UIBMS':'').filter(Boolean):[];
            source.textContent=finding.code+(profiles.length?' · '+profiles.join(' / '):'');desc.append(message,source);row.append(desc);
            const where=document.createElement('td'),code=document.createElement('code');
            code.textContent=finding.file+(finding.line?':'+finding.line:'')+(finding.column?':'+finding.column:'');
            where.append(code);row.append(where);fragment.append(row);
        }
        if(!visible.length){const row=document.createElement('tr'),empty=document.createElement('td');empty.colSpan=3;empty.textContent=t.empty;row.append(empty);fragment.append(row);}
        rows.append(fragment);
        const buttons=panel.querySelectorAll('[data-wpi-inspect-filter]');
        for(const b of buttons){
            const key=b.dataset.wpiInspectFilter, count=key==='all'?s.report.errors+s.report.warnings:(key==='error'?s.report.errors:s.report.warnings);
            b.textContent=(key==='all'?t.all:key==='error'?t.errors:t.warnings)+' ('+count+')';
            b.setAttribute('aria-pressed',String(key===s.filter));
        }
        const range=total?t.range.replace('%1$s',String(first+1)).replace('%2$s',String(first+visible.length)).replace('%3$s',String(total)):t.zero;
        set(panel,'[data-wpi-inspect-range]',range);
        q(panel,'[data-wpi-inspect-page="-1"]').disabled=s.page<=1;
        q(panel,'[data-wpi-inspect-page="1"]').disabled=s.page>=pages;
    }
    function renderReport(panel,data,nonces){
        const r=data.report,j=data.job;
        if(!r||!j||j.file!==panel.dataset.file||j.version!==panel.dataset.version||j.profile!==panel.dataset.profile||
            !Array.isArray(r.findings)||!Array.isArray(r.not_evaluated)||
            !Number.isSafeInteger(r.php_files)||r.php_files<0||!Number.isSafeInteger(r.errors)||r.errors<0||!Number.isSafeInteger(r.warnings)||r.warnings<0||
            (r.paged===true?(!Number.isSafeInteger(r.total)||r.total<0||r.findings.length!==Math.min(r.size,r.total)||!sizes.has(r.size)||r.page!==1||r.filter!=='all'||r.total!==r.errors+r.warnings||!nonces||typeof nonces.page!=='string'):(r.findings.length>2000||r.errors+r.warnings!==r.findings.length)))throw Error('failed');
        for(const f of r.findings)if(!f||!['error','warning'].includes(f.type)||typeof f.message!=='string'||typeof f.file!=='string'||typeof f.code!=='string')throw Error('failed');
        const size=Number(q(panel,'[data-wpi-inspect-size]').value);
        if(!r.paged&&!sizes.has(size))throw Error('failed');
        state.set(panel,{report:r,filter:'all',page:1,size:r.paged?r.size:size,token:j.token,generation:j.generation,nonces,loading:false});
        const quality=q(panel,'[data-wpi-quality]'),a=r.assessment,d=r.display;
        if(quality&&a&&d){
            set(quality,'[data-quality-overall]',d.overall);
            set(quality,'[data-quality-stamp]',d.stamp);
            set(quality,'[data-quality-validation]',d.validation||'');
            set(quality,'[data-quality-notice]',d.notice);
            q(quality,'[data-quality-notice]').hidden=!d.notice;
            for(const line of quality.querySelectorAll('[data-quality-key]')){
                const score=a.marks[line.dataset.qualityKey],meter=q(line,'meter');
                const rated=Number.isInteger(score)&&score>=0&&score<=100;
                meter.hidden=!rated;meter.value=rated?score:0;
                set(line,'strong',rated?score+'/100':'—');
            }
            const group=panel.closest('.wpi-plugin-group');
            if(group)set(group,'[data-quality-summary]',d.label);
            quality.hidden=false;
        }
        set(panel,'[data-wpi-inspect-identity]',t.version+' '+j.version);
        set(panel,'[data-wpi-inspect-source]',j.profile==='native'?(t.native_source||'Native WordPress standards'):(t.official_source||'WordPress Coding Standards · Plugin Check (static)'));
        const staticDone=r.paged===true&&!r.skipped&&!r.unsafe&&!r.truncated;
        
        const pill=q(panel,'[data-wpi-inspect-summary]');
        pill.textContent=r.errors+r.warnings?t.review:(r.complete||staticDone?t.clear:t.incomplete);
        pill.dataset.tone=r.errors+r.warnings||(!r.complete&&!staticDone)?'warning':'success';
        const coverage=q(panel,'[data-wpi-inspect-coverage]');
        coverage.textContent=[r.truncated?t.truncated:'',r.not_evaluated.length?(r.paged===true?t.static_scope:t.omitted+' '+r.not_evaluated.join(', ')):'',(r.skipped||r.unsafe)&&t.skipped?t.skipped.replace('%1$s',String(r.skipped||0)).replace('%2$s',String(r.unsafe||0)):''].filter(Boolean).join(' ');
        coverage.hidden=!coverage.textContent;
        renderPage(panel);
        const exportSelect=q(panel,'[data-wpi-inspect-export-format]'),exportButton=q(panel,'[data-wpi-inspect-export]');
        if(exportSelect&&exportButton){exportSelect.value='';exportButton.disabled=true;set(panel,'[data-wpi-inspect-export-status]','');}
        q(panel,'[data-wpi-inspect-results]').hidden=false;
    }
    async function changePage(panel,filter,page,size){
        const s=state.get(panel);if(!s||s.loading)return;
        if(!s.report.paged){s.filter=filter;s.page=page;s.size=size;renderPage(panel);return;}
        s.loading=true;
        const previous=q(panel,'[data-wpi-inspect-page="-1"]'),next=q(panel,'[data-wpi-inspect-page="1"]');
        previous.disabled=true;next.disabled=true;
        try{
            const data=await request(panel,'page',s.token,s.nonces.page,{wpi_inspect_filter:filter,wpi_inspect_page:String(Math.max(1,page)),wpi_inspect_size:String(size)});
            if(!panel.isConnected||state.get(panel)!==s)return;
            const r=data.report,j=data.job;
            if(data.code!=='incomplete'||!j||j.token!==s.token||j.file!==panel.dataset.file||j.version!==panel.dataset.version||j.profile!==panel.dataset.profile||
                !r||r.paged!==true||r.errors!==s.report.errors||r.warnings!==s.report.warnings||r.php_files!==s.report.php_files||r.filter!==filter||r.size!==size||
                !Number.isSafeInteger(r.page)||r.page<1||!Number.isSafeInteger(r.total)||r.total!==(filter==='all'?r.errors+r.warnings:filter==='error'?r.errors:r.warnings)||
                !Array.isArray(r.findings)||r.findings.length!==Math.min(size,Math.max(0,r.total-(r.page-1)*size)))throw Error('failed');
            for(const f of r.findings)if(!f||!['error','warning'].includes(f.type)||typeof f.message!=='string'||typeof f.file!=='string'||typeof f.code!=='string')throw Error('failed');
            s.report=r;s.filter=filter;s.page=r.page;s.size=size;
            q(panel,'[data-wpi-inspect-size]').value=String(size);renderPage(panel);
        }catch(_){if(panel.isConnected&&state.get(panel)===s){q(panel,'[data-wpi-inspect-size]').value=String(s.size);renderPage(panel);set(panel,'[data-wpi-inspect-status]',t.page_failed||t.failed);}}
        finally{s.loading=false;}
    }
    // Export only the completed, authorized result already held by this panel.
    // Native reports are read in existing bounded pages; no scan or new endpoint.
    const exportFormats={csv:'text/csv;charset=utf-8',json:'application/json;charset=utf-8',markdown:'text/markdown;charset=utf-8'};
    const exportLimit=64*1024*1024; // Browser download safety limit, not a scan cap.
    function csvCell(value){
        let s=String(value??'');
        // Spreadsheet formula injection protection, including leading whitespace.
        if(/^[\s\uFEFF]*[=+\-@]/.test(s)||/^[\t\r\n]/.test(s))s="'"+s;
        return '"'+s.replace(/"/g,'""')+'"';
    }
    function mdCell(value){
        return String(value??'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;')
            .replace(/[\\|*_\x60\[\]#!~]/g,ch=>'\\'+ch).replace(/[\r\n]+/g,' ');
    }
    function exportFinding(f){
        if(!f||!['error','warning'].includes(f.type)||typeof f.message!=='string'||typeof f.file!=='string'||typeof f.code!=='string'||
            !Number.isSafeInteger(f.line)||f.line<0||!Number.isSafeInteger(f.column)||f.column<0)throw Error('failed');
        return {category:f.category||'',type:f.type,code:f.code,message:f.message,file:f.file,line:f.line,column:f.column,
            profiles:Array.isArray(f.profiles)?f.profiles.filter(p=>p==='wpcs'||p==='plugin_check'||p==='uibms'):[]};
    }
    async function exportReport(panel,button){
        const s=state.get(panel),select=q(panel,'[data-wpi-inspect-export-format]');
        const format=select&&select.value;
        if(!s||!Object.prototype.hasOwnProperty.call(exportFormats,format)||s.loading||active||exporting)return;
        const r=s.report,total=r.errors+r.warnings;
        const meta={plugin:panel.dataset.file,version:panel.dataset.version,profile:panel.dataset.profile,
            complete:r.complete===true,truncated:r.truncated===true,php_files:r.php_files,errors:r.errors,warnings:r.warnings,
            skipped:r.skipped||0,unsafe:r.unsafe||0,not_evaluated:r.not_evaluated.slice()};
        if(r.assessment){
            const a=r.assessment;
            Object.assign(meta,{quality_model:a.model,assessed_at:new Date(a.time*1000).toISOString(),
                php_version:a.php,source_fingerprint:a.fingerprint,standards_bundle:a.bundle,
                grade:a.grade,score:a.score??'',security_review:a.review,unresolved:a.unknown,parser_rejections:a.syntax});
            for(const [key,value] of Object.entries(a.marks))meta['quality_'+key]=value??'';
        }
        const controls=Array.from(panel.querySelectorAll('[data-wpi-inspect-start],[data-wpi-inspect-size],[data-wpi-inspect-filter],[data-wpi-inspect-page],[data-wpi-inspect-export-format],[data-wpi-inspect-export]'));
        const disabled=controls.map(el=>el.disabled);
        s.loading=true;exporting=panel;controls.forEach(el=>{el.disabled=true;});
        const status='[data-wpi-inspect-export-status]';
        set(panel,status,t.exporting);
        const parts=[];let bytes=0,count=0,errors=0;
        function append(value){
            const part=new Blob([value]);bytes+=part.size;
            if(bytes>exportLimit)throw Error('export_large');
            parts.push(part);
        }
        const metadataColumns=Object.keys(meta);
        const metadataValues=metadataColumns.map(k=>Array.isArray(meta[k])?meta[k].join('; '):meta[k]);
        const findingColumns=['category','type','code','message','file','line','column','profiles'];
        const csvLine=a=>a.map(csvCell).join(',')+'\r\n';
        function addRows(rows){
            let chunk='';
            for(const raw of rows){
                const f=exportFinding(raw);
                if(f.type==='error')++errors;
                if(format==='json')chunk+=(count?',\n':'')+JSON.stringify(f);
                else if(format==='csv')chunk+=csvLine(['finding',...metadataValues,...findingColumns.map(k=>Array.isArray(f[k])?f[k].join('; '):f[k])]);
                else chunk+='| '+findingColumns.map(k=>mdCell(Array.isArray(f[k])?f[k].join('; '):f[k])).join(' | ')+' |\n';
                ++count;
            }
            append(chunk);
        }
        function current(){
            if(!panel.isConnected||state.get(panel)!==s||panel.dataset.file!==meta.plugin||panel.dataset.version!==meta.version||panel.dataset.profile!==meta.profile)throw Error('stale');
        }
        try{
            if(format==='json')append(JSON.stringify(meta).slice(0,-1)+',"findings":[\n');
            else if(format==='csv'){
                append('\uFEFF'+csvLine(['record_type',...metadataColumns,...findingColumns]));
                if(!total)append(csvLine(['summary',...metadataValues,...findingColumns.map(()=> '')]));
            }else{
                append('# Plugin inspection\n\n'+metadataColumns.map((k,i)=>'- '+mdCell(k)+': '+mdCell(metadataValues[i])).join('\n')+
                    '\n\n## Findings\n\n| '+findingColumns.join(' | ')+' |\n| '+findingColumns.map(()=> '---').join(' | ')+' |\n');
            }
            if(r.paged===true){
                const size=50,pages=Math.max(1,Math.ceil(total/size));
                for(let page=1;page<=pages;++page){
                    current();
                    const data=await request(panel,'page',s.token,s.nonces.page,{wpi_inspect_filter:'all',wpi_inspect_page:String(page),wpi_inspect_size:String(size)});
                    current();
                    const j=data.job,report=data.report;
                    if(data.code!=='incomplete'||!j||j.token!==s.token||j.generation!==s.generation||j.file!==meta.plugin||j.version!==meta.version||j.profile!==meta.profile||
                        !report||report.paged!==true||report.page!==page||report.size!==size||report.filter!=='all'||report.total!==total||
                        report.php_files!==meta.php_files||report.errors!==meta.errors||report.warnings!==meta.warnings||
                        report.complete!==meta.complete||report.truncated!==meta.truncated||report.skipped!==meta.skipped||report.unsafe!==meta.unsafe||
                        JSON.stringify(report.not_evaluated)!==JSON.stringify(meta.not_evaluated)||!Array.isArray(report.findings)||
                        report.findings.length!==Math.min(size,Math.max(0,total-(page-1)*size)))throw Error('failed');
                    addRows(report.findings);
                    set(panel,status,(t.export_progress||'%1$s / %2$s').replace('%1$s',String(count)).replace('%2$s',String(total)));
                }
            }else addRows(r.findings);
            current();
            if(count!==total||errors!==meta.errors)throw Error('failed');
            if(format==='json')append('\n]}\n');
            const blob=new Blob(parts,{type:exportFormats[format]});
            const url=URL.createObjectURL(blob),link=document.createElement('a');
            const name=(meta.plugin.replace(/\.php$/i,'').replace(/[^a-zA-Z0-9_-]+/g,'-')+'-'+meta.version.replace(/[^a-zA-Z0-9._-]/g,'-')).slice(0,150);
            link.href=url;link.download=name+'-inspection.'+(format==='markdown'?'md':format);
            try{document.body.append(link);link.click();}finally{link.remove();setTimeout(()=>URL.revokeObjectURL(url),1000);}
            set(panel,status,t.export_ready);
        }catch(error){if(panel.isConnected&&state.get(panel)===s)set(panel,status,error.message==='export_large'?t.export_large:t.export_failed);}
        finally{
            s.loading=false;exporting=null;
            if(panel.isConnected&&state.get(panel)===s)controls.forEach((el,i)=>{el.disabled=disabled[i];});
        }
    }
    function replacePrior(panel){
        if(latestNative&&latestNative!==panel&&latestNative.isConnected){
            state.delete(latestNative);q(latestNative,'[data-wpi-inspect-results]').hidden=true;
            q(latestNative,'[data-wpi-inspect-rows]').replaceChildren();set(latestNative,'[data-wpi-inspect-status]',t.replaced||t.not_inspected);set(latestNative,'[data-wpi-inspect-label]',t.again);
        }
        latestNative=panel;
    }
    async function start(panel,button){
        if(!panel.dataset.nonce||button.disabled)return;
        if(active||exporting){set(panel,'[data-wpi-inspect-status]',exporting?t.export_busy:t.wait);return;}
        active=panel;button.disabled=true;
        const results=q(panel,'[data-wpi-inspect-results]');
        // Never retain an old result as if it were the new inspection.
        results.hidden=true;state.delete(panel);q(panel,'[data-wpi-inspect-rows]').replaceChildren();
        set(panel,'[data-wpi-inspect-status]',t.starting);
        let token='',nonces=null,advanced=false;
        try{
            const ready=await request(panel,'start','',''+panel.dataset.nonce);
            if(ready.code!=='ready'||!ready.job||!ready.nonces||typeof ready.nonces.advance!=='string'||
                !/^[a-f0-9]{64}$/.test(ready.job.token)||ready.job.file!==panel.dataset.file||ready.job.version!==panel.dataset.version||ready.job.profile!==panel.dataset.profile)throw Error('failed');
            token=ready.job.token;nonces=ready.nonces;replacePrior(panel);
            // Do not advance an inspection for a fragment the user has left.
            if(!panel.isConnected)return;
            set(panel,'[data-wpi-inspect-status]',t.running);
            advanced=true;
            let data;
            {
                let current=ready;
                const size=Number(q(panel,'[data-wpi-inspect-size]').value);
                if(!sizes.has(size))throw Error('failed');
                while(panel.isConnected){
                    const j=current.job;
                    if(!j||j.token!==token||j.file!==panel.dataset.file||j.version!==panel.dataset.version||j.profile!=='native'||
                        !Number.isSafeInteger(j.generation)||j.generation<0||!Number.isSafeInteger(j.php_files)||!Number.isSafeInteger(j.errors)||!Number.isSafeInteger(j.warnings))throw Error('failed');
                    let progress=(t.progress||t.running).replace('%1$s',String(j.php_files)).replace('%2$s',String(j.errors+j.warnings));
                    if(j.phase==='cleanup')progress=t.preparing_storage||t.running;
                    else if(j.phase==='verify')progress=t.verifying;
                    else if(Number.isSafeInteger(j.php_discovered)&&Number.isSafeInteger(j.dirs_pending)&&Number.isSafeInteger(j.scan_ms)&&Number.isSafeInteger(j.skipped)){
                        const processed=j.php_files+j.skipped,totalKnown=j.dirs_pending===0,seconds=j.scan_ms/1000;
                        const rate=seconds>0?processed/seconds:0;
                        if(totalKnown&&t.progress_total)progress=t.progress_total.replace('%1$s',String(processed)).replace('%2$s',String(j.php_discovered)).replace('%3$s',String(j.errors+j.warnings));
                        if(seconds>0&&rate>0&&t.progress_rate)progress+=' · '+t.progress_rate.replace('%1$s',String(Math.round(seconds))).replace('%2$s',rate.toFixed(1));
                        if(totalKnown&&rate>0&&processed<j.php_discovered&&t.progress_eta)progress+=' · '+t.progress_eta.replace('%1$s',String(Math.ceil((j.php_discovered-processed)/rate)));
                        if(Number.isSafeInteger(j.cache_hits)&&j.cache_hits>0&&t.progress_reused)progress+=' · '+t.progress_reused.replace('%1$s',String(j.cache_hits));
                    }
                    set(panel,'[data-wpi-inspect-status]',progress);
                    data=await request(panel,'advance',token,nonces.advance,{wpi_inspect_generation:String(j.generation),wpi_inspect_size:String(size)});
                    if(!panel.isConnected)return;
                    if(data.code==='incomplete')break;
                    if(data.code!=='ready'||!data.job||data.job.generation<=j.generation)throw Error('failed');
                    current=data;if(data.nonces)nonces=data.nonces;
                }
                if(!panel.isConnected)return;
                if(data&&data.nonces)nonces=data.nonces;
            }
            if(!panel.isConnected)return;
            if(!data||(data.code!=='complete'&&data.code!=='incomplete'))throw Error('failed');
            renderReport(panel,data,nonces);
            set(panel,'[data-wpi-inspect-status]',data.report&&data.report.paged===true&&!data.report.skipped&&!data.report.unsafe&&!data.report.truncated?t.static_complete:data.code==='complete'?t.complete:t.incomplete);
            set(panel,'[data-wpi-inspect-label]',t.again);
        }catch(error){
            if(panel.isConnected){
                set(panel,'[data-wpi-inspect-status]',token&&advanced&&!['stale','unsupported','expired'].includes(error.message)?(t.paused||messages.failed):(messages[error.message]||messages.failed));
                set(panel,'[data-wpi-inspect-label]',t.inspect);
            }
            // No retry or replay of an uncertain scan. A confirmed ready claim
            // may be cancelled only before an advance has been attempted.
            if(['stale','unsupported'].includes(error.message)&&token&&nonces&&typeof nonces.cancel==='string'){
                try{await request(panel,'cancel',token,nonces.cancel);}catch(_){}
            }
        }finally{
            active=null;button.disabled=false;
        }
    }
    document.addEventListener('click',event=>{
        if(!(event.target instanceof Element))return;
        const button=event.target.closest('button');
        const panel=button&&button.closest('[data-wpi-inspection]');
        if(!panel||!panel.closest('#wpi-dashboard[data-wpi-view="plugins"]'))return;
        if(button.hasAttribute('data-wpi-inspect-start')){event.preventDefault();start(panel,button);return;}
        const s=state.get(panel);if(!s)return;
        if(button.hasAttribute('data-wpi-inspect-export')){event.preventDefault();exportReport(panel,button);return;}
        if(button.hasAttribute('data-wpi-inspect-filter')){
            const filter=button.dataset.wpiInspectFilter;
            if(!['all','error','warning'].includes(filter))return;
            changePage(panel,filter,1,s.size);
        }else if(button.hasAttribute('data-wpi-inspect-page')){
            const delta=Number(button.dataset.wpiInspectPage);
            if(delta!==-1&&delta!==1)return;
            changePage(panel,s.filter,s.page+delta,s.size);
        }
    });
    document.addEventListener('change',event=>{
        const el=event.target;
        if(!(el instanceof HTMLSelectElement))return;
        if(el.hasAttribute('data-wpi-inspect-export-format')){
            const panel=el.closest('[data-wpi-inspection]'),button=panel&&q(panel,'[data-wpi-inspect-export]');
            if(button)button.disabled=!Object.prototype.hasOwnProperty.call(exportFormats,el.value);
            return;
        }
        if(!el.hasAttribute('data-wpi-inspect-size'))return;
        const panel=el.closest('[data-wpi-inspection]'),s=panel&&state.get(panel),size=Number(el.value);
        if(s&&sizes.has(size))changePage(panel,s.filter,1,size);
    });
})();

