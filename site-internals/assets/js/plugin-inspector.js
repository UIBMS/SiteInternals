/* PCI-05: explicit, transient per-plugin inspection; delegated events survive native fragment navigation.
 * No source execution, remote API, auto-start, replay, browser persistence or HTML from findings. */
(function(){
    'use strict';
    if(!window.fetch)return;
    const t=window.wpiInspectorUI||{};
    const state=new WeakMap(),sizes=new Set([5,10,20,50]);
    let active=null;
    const q=(p,selector)=>p.querySelector(selector);
    const set=(p,selector,value)=>{const el=q(p,selector);if(el)el.textContent=String(value);};
    const messages={};
    for(const code of ['unavailable','limited','unsupported','stale','busy','expired','failed'])messages[code]=t[code]||t.failed||'Inspection unavailable.';
    function endpoint(panel){
        const url=new URL(panel.dataset.endpoint,location.href);
        if(url.origin!==location.origin||!url.pathname.endsWith('/admin-post.php')||url.username||url.password||url.search||url.hash)throw Error('failed');
        return url;
    }
    async function request(panel,operation,token,nonce){
        const body=new URLSearchParams({
            action:'wpi_plugin_inspect',wpi_inspect_operation:operation,wpi_plugin_file:panel.dataset.file,
            wpi_plugin_version:panel.dataset.version,wpi_inspect_profile:panel.dataset.profile,
            wpi_inspect_token:token||'',wpi_inspect_nonce:nonce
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
        const list=s.filter==='all'?s.report.findings:s.report.findings.filter(f=>f.type===s.filter);
        const pages=Math.max(1,Math.ceil(list.length/s.size));
        s.page=Math.min(pages,Math.max(1,s.page));
        const first=(s.page-1)*s.size,visible=list.slice(first,first+s.size);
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
            const profiles=Array.isArray(finding.profiles)?finding.profiles.map(p=>p==='wpcs'?'WPCS':p==='plugin_check'?'Plugin Check':'').filter(Boolean):[];
            source.textContent=finding.code+(profiles.length?' · '+profiles.join(' / '):'');desc.append(message,source);row.append(desc);
            const where=document.createElement('td'),code=document.createElement('code');
            code.textContent=finding.file+(finding.line?':'+finding.line:'')+(finding.column?':'+finding.column:'');
            where.append(code);row.append(where);fragment.append(row);
        }
        if(!visible.length){const row=document.createElement('tr'),empty=document.createElement('td');empty.colSpan=3;empty.textContent=t.empty;row.append(empty);fragment.append(row);}
        rows.append(fragment);
        const buttons=panel.querySelectorAll('[data-wpi-inspect-filter]');
        for(const b of buttons){
            const key=b.dataset.wpiInspectFilter, count=key==='all'?s.report.findings.length:(key==='error'?s.report.errors:s.report.warnings);
            b.textContent=(key==='all'?t.all:key==='error'?t.errors:t.warnings)+' ('+count+')';
            b.setAttribute('aria-pressed',String(key===s.filter));
        }
        const range=list.length?t.range.replace('%1$s',String(first+1)).replace('%2$s',String(first+visible.length)).replace('%3$s',String(list.length)):t.zero;
        set(panel,'[data-wpi-inspect-range]',range);
        q(panel,'[data-wpi-inspect-page="-1"]').disabled=s.page<=1;
        q(panel,'[data-wpi-inspect-page="1"]').disabled=s.page>=pages;
    }
    function renderReport(panel,data){
        const r=data.report,j=data.job;
        if(!r||!j||j.file!==panel.dataset.file||j.version!==panel.dataset.version||j.profile!==panel.dataset.profile||
            !Array.isArray(r.findings)||r.findings.length>2000||!Array.isArray(r.not_evaluated)||
            !Number.isInteger(r.php_files)||r.php_files<1||!Number.isInteger(r.errors)||!Number.isInteger(r.warnings)||
            r.errors+r.warnings!==r.findings.length)throw Error('failed');
        for(const f of r.findings)if(!f||!['error','warning'].includes(f.type)||typeof f.message!=='string'||typeof f.file!=='string'||typeof f.code!=='string')throw Error('failed');
        const size=Number(q(panel,'[data-wpi-inspect-size]').value);
        state.set(panel,{report:r,filter:'all',page:1,size:sizes.has(size)?size:10});
        set(panel,'[data-wpi-inspect-files]',r.php_files);
        set(panel,'[data-wpi-inspect-errors]',r.errors);
        set(panel,'[data-wpi-inspect-warnings]',r.warnings);
        set(panel,'[data-wpi-inspect-identity]',t.version+' '+j.version);
        set(panel,'[data-wpi-inspect-source]',j.profile==='portable'?(t.portable_source||'Portable static checks'):(t.official_source||'WordPress Coding Standards · Plugin Check (static)'));
        set(panel,'[data-wpi-inspect-result-state]',r.complete?t.complete:t.incomplete);
        q(panel,'[data-wpi-inspect-result-state]').dataset.tone=r.complete?'success':'warning';
        const pill=q(panel,'[data-wpi-inspect-summary]');
        pill.textContent=r.findings.length?t.review:(r.complete?t.clear:t.incomplete);
        pill.dataset.tone=r.findings.length||!r.complete?'warning':'success';
        const coverage=q(panel,'[data-wpi-inspect-coverage]');
        coverage.textContent=[r.truncated?t.truncated:'',r.not_evaluated.length?t.omitted+' '+r.not_evaluated.join(', '):''].filter(Boolean).join(' ');
        coverage.hidden=!coverage.textContent;
        renderPage(panel);
        q(panel,'[data-wpi-inspect-results]').hidden=false;
    }
    async function start(panel,button){
        if(!panel.dataset.nonce||button.disabled)return;
        if(active){set(panel,'[data-wpi-inspect-status]',t.wait);return;}
        active=panel;button.disabled=true;
        const mode=q(panel,'[data-wpi-inspect-mode]');if(mode)mode.disabled=true;
        const results=q(panel,'[data-wpi-inspect-results]');
        // Never retain an old result as if it were the new inspection.
        results.hidden=true;state.delete(panel);q(panel,'[data-wpi-inspect-rows]').replaceChildren();
        set(panel,'[data-wpi-inspect-status]',t.starting);
        let token='',nonces=null,advanced=false;
        try{
            const ready=await request(panel,'start','',''+panel.dataset.nonce);
            if(ready.code!=='ready'||!ready.job||!ready.nonces||typeof ready.nonces.advance!=='string'||
                !/^[a-f0-9]{64}$/.test(ready.job.token)||ready.job.file!==panel.dataset.file||ready.job.version!==panel.dataset.version||ready.job.profile!==panel.dataset.profile)throw Error('failed');
            token=ready.job.token;nonces=ready.nonces;
            // Do not advance an inspection for a fragment the user has left.
            if(!panel.isConnected){
                if(typeof nonces.cancel==='string')await request(panel,'cancel',token,nonces.cancel);
                return;
            }
            set(panel,'[data-wpi-inspect-status]',t.running);
            advanced=true;
            const data=await request(panel,'advance',token,nonces.advance);
            if(!panel.isConnected)return;
            if(data.code!=='complete'&&data.code!=='incomplete')throw Error('failed');
            renderReport(panel,data);
            set(panel,'[data-wpi-inspect-status]',data.code==='complete'?t.complete:t.incomplete);
            set(panel,'[data-wpi-inspect-label]',t.again);
        }catch(error){
            if(panel.isConnected){
                set(panel,'[data-wpi-inspect-status]',messages[error.message]||messages.failed);
                set(panel,'[data-wpi-inspect-label]',t.inspect);
            }
            // No retry or replay of an uncertain scan. A confirmed ready claim
            // may be cancelled only before an advance has been attempted.
            if(!advanced&&token&&nonces&&typeof nonces.cancel==='string'){
                try{await request(panel,'cancel',token,nonces.cancel);}catch(_){}
            }
        }finally{
            active=null;button.disabled=false;if(mode)mode.disabled=false;
        }
    }
    document.addEventListener('click',event=>{
        if(!(event.target instanceof Element))return;
        const button=event.target.closest('button');
        const panel=button&&button.closest('[data-wpi-inspection]');
        if(!panel||!panel.closest('#wpi-dashboard[data-wpi-view="plugins"]'))return;
        if(button.hasAttribute('data-wpi-inspect-start')){event.preventDefault();start(panel,button);return;}
        const s=state.get(panel);if(!s)return;
        if(button.hasAttribute('data-wpi-inspect-filter')){
            const filter=button.dataset.wpiInspectFilter;
            if(!['all','error','warning'].includes(filter))return;
            s.filter=filter;s.page=1;renderPage(panel);
        }else if(button.hasAttribute('data-wpi-inspect-page')){
            const delta=Number(button.dataset.wpiInspectPage);
            if(delta!==-1&&delta!==1)return;
            s.page+=delta;renderPage(panel);
        }
    });
    document.addEventListener('change',event=>{
        const el=event.target;
        if(!(el instanceof HTMLSelectElement))return;
        if(el.hasAttribute('data-wpi-inspect-mode')){
            const panel=el.closest('[data-wpi-inspection]');if(!panel||active===panel)return;
            const mode=el.value,nonce=mode==='portable'?panel.dataset.portableNonce:mode==='combined'?panel.dataset.officialNonce:'';
            if(!nonce)return;
            panel.dataset.profile=mode;panel.dataset.nonce=nonce;
            state.delete(panel);q(panel,'[data-wpi-inspect-results]').hidden=true;
            q(panel,'[data-wpi-inspect-rows]').replaceChildren();
            set(panel,'[data-wpi-inspect-status]',t.not_inspected||'Not inspected');
            set(panel,'[data-wpi-inspect-label]',t.inspect);
            set(panel,'[data-wpi-inspect-mode-note]',mode==='portable'?t.portable_note:t.official_note);
            return;
        }
        if(!el.hasAttribute('data-wpi-inspect-size'))return;
        const panel=el.closest('[data-wpi-inspection]'),s=panel&&state.get(panel),size=Number(el.value);
        if(s&&sizes.has(size)){s.size=size;s.page=1;renderPage(panel);}
    });
})();
