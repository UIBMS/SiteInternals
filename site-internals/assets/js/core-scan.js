/* WPDI-02 correction: only an explicit POST arms a one-use automatic continuation. */
function wpiInitCoreControls() {
    'use strict';
    const mode=document.querySelector('#wpi-core-mode'),choice=document.querySelector('#wpi-core-choice'),note=document.querySelector('#wpi-core-external-note'),autoChoice=document.querySelector('#wpi-core-auto-choice'),autocontinue=document.querySelector('#wpi-core-autocontinue');
    if(!mode||!choice||!note)return;
    const multi=()=>mode.value==='core_audit_deep'||mode.value==='core_audit_custom'&&['core.audit_integrity','core.audit_permissions','core.audit_vulnerabilities'].includes(choice.value);
    const sync=()=>{
        const custom=mode.value==='core_audit_custom';
        for(const el of document.querySelectorAll('[data-core-custom]'))el.hidden=!custom;
        choice.disabled=!custom;
        note.hidden=!(mode.value==='core_audit_deep'||mode.value==='core_audit_refresh'||custom&&['core.audit_integrity','core.audit_vulnerabilities'].includes(choice.value));
        if(autoChoice)autoChoice.hidden=!multi();
    };
    mode.addEventListener('change',sync);choice.addEventListener('change',sync);sync();
    if(mode.form)mode.form.addEventListener('submit',()=>{
        const old=mode.form.querySelector('[name="wpi_auto_token"]');if(old)old.remove();
        try{
            sessionStorage.removeItem('wpi-core-explicit-start');
            if(!multi()||!autocontinue||!autocontinue.checked)return;
            const token=Array.from(crypto.getRandomValues(new Uint8Array(16)),n=>n.toString(16).padStart(2,'0')).join('');
            sessionStorage.setItem('wpi-core-explicit-start',JSON.stringify({token,at:Date.now()}));
            const input=document.createElement('input');input.type='hidden';input.name='wpi_auto_token';input.value=token;mode.form.append(input);
        }catch(_){}
    });
}

/* UI-020: optional local category search; no network or stored preferences. */
/* Load the retained advisory report only when its category is selected. */
function wpiInitCorePanels(workspace){
    if(!workspace)return;
    const initFilter=scope=>{
        for(const list of scope.querySelectorAll('[data-core-advisory-list]')){
            const label=list.querySelector('.wpi-core-advisory-filter'),select=label?.querySelector('select');
            if(!select||select.dataset.ready)continue;
            select.dataset.ready='1';label.hidden=false;
            select.addEventListener('change',()=>{
                let shown=0;
                for(const row of list.querySelectorAll('[data-severity]')){
                    row.hidden=Boolean(select.value&&row.dataset.severity!==select.value);
                    if(!row.hidden)shown++;
                }
                const empty=list.querySelector('[data-severity-empty]');if(empty)empty.hidden=shown!==0;
            });
        }
    };
    initFilter(workspace);
    const panel=workspace.querySelector('[data-core-preview-url]');
    if(!panel||panel.dataset.ready)return;
    panel.dataset.ready='1';
    const pane=panel.closest('.wpi-diagnostic-pane'),radio=workspace.querySelector('[aria-controls="'+pane.id+'"]');
    const retry=panel.querySelector('[data-core-preview-retry]'),message=panel.querySelector('[data-core-preview-message]');
    let pending=false,loaded=false;
    const load=async()=>{
        if(pending||loaded||!radio?.checked||!window.wpiNavigation)return;
        pending=true;if(retry)retry.hidden=true;
        const controller=new AbortController(),timeout=setTimeout(()=>controller.abort(),15000);
        try{
            const doc=await window.wpiNavigation.read(panel.dataset.corePreviewUrl,controller.signal);
            const next=doc.querySelector('[data-core-special="vulnerabilities"] .wpi-core-advisories');
            if(!panel.isConnected)return;
            if(!next||next.hasAttribute('data-core-preview-url'))throw Error('report unavailable');
            const incoming=document.importNode(next,true);
            panel.replaceWith(incoming);loaded=true;initFilter(incoming.parentElement);
        }catch(_){
            if(panel.isConnected){if(message)message.textContent=message.dataset.failed||message.textContent;if(retry)retry.hidden=false;}
        }finally{clearTimeout(timeout);pending=false;}
    };
    radio?.addEventListener('change',load);
    workspace.addEventListener('click',event=>{const label=event.target.closest('label.wpi-diagnostic-item');if(label&&label.htmlFor===radio?.id)requestAnimationFrame(load);});
    retry?.addEventListener('click',load);load();
}

function wpiInitDiagnosticSearch() {
    'use strict';
    const workspace=document.querySelector('#wpi-diagnostic-workspace');
    if(!workspace)return;
    wpiInitCorePanels(workspace);
    const search=workspace.querySelector('.wpi-diagnostic-search'),input=workspace.querySelector('#wpi-diagnostic-filter'),empty=workspace.querySelector('#wpi-diagnostic-no-match');
    if(!search||!input||!empty)return;
    const labels=[...workspace.querySelectorAll('.wpi-diagnostic-item')];
    const headings=[...workspace.querySelectorAll('.wpi-diagnostic-area')];
    const chips=[...workspace.querySelectorAll('[data-status-filter]')];
    const kpiButtons=[...document.querySelectorAll('[data-kpi-filter]')];
    let statusFilter='all';
    const findRadio=label=>document.getElementById(label.htmlFor);
    const syncStatusUI=()=>{
        for(const chip of chips)chip.setAttribute('aria-pressed',chip.dataset.statusFilter===statusFilter?'true':'false');
        for(const kpi of kpiButtons)kpi.dataset.active=kpi.dataset.kpiFilter===statusFilter?'true':'false';
    };
    const filter=()=>{
        const query=input.value.trim().toLocaleLowerCase();
        const matches=labels.filter(label=>{
            const okText=(label.textContent+' '+label.dataset.area).toLocaleLowerCase().includes(query);
            const okStatus=statusFilter==='all'||label.dataset.status===statusFilter;
            return okText&&okStatus;
        });
        const matched=new Set(matches);
        for(const label of labels){
            label.hidden=!matched.has(label);
            const radio=findRadio(label);
            if(radio)radio.disabled=label.hidden;
        }
        for(const heading of headings){
            let next=heading.nextElementSibling,visible=false;
            while(next&&!next.classList.contains('wpi-diagnostic-area')){
                if(next.classList.contains('wpi-diagnostic-item')&&!next.hidden)visible=true;
                next=next.nextElementSibling;
            }
            heading.hidden=!visible;
        }
        const checked=workspace.querySelector('.wpi-diagnostic-choice:checked');
        if(matches.length&&(!checked||checked.disabled)){
            const first=findRadio(matches[0]);if(first)first.checked=true;
        }
        empty.hidden=matches.length!==0;
        syncStatusUI();
    };
    for(const chip of chips){
        chip.addEventListener('click',()=>{statusFilter=chip.dataset.statusFilter||'all';filter();});
    }
    for(const kpi of kpiButtons){
        kpi.addEventListener('click',()=>{statusFilter=kpi.dataset.kpiFilter||'all';filter();});
    }
    // Wire Expand / Collapse all explanations toggle inside each pane.
    for(const btn of workspace.querySelectorAll('.wpi-core-toggle-all')){
        const pane=btn.closest('.wpi-diagnostic-pane');
        if(!pane)continue;
        btn.hidden=false;
        btn.addEventListener('click',()=>{
            const cards=[...pane.querySelectorAll('details.wpi-core-card')];
            if(!cards.length)return;
            const shouldOpen=cards.some(d=>!d.open);
            for(const d of cards)d.open=shouldOpen;
            btn.textContent=shouldOpen?'Collapse all explanations':'Expand all explanations';
        });
    }
    // Native radio focus can scroll to the hidden input. Anchor only explicit category selection.
    let pendingAnchor=0;
    const anchor=()=>{
        cancelAnimationFrame(pendingAnchor);
        pendingAnchor=requestAnimationFrame(()=>{
            if(workspace.isConnected)workspace.scrollIntoView({block:'start',behavior:'instant'});
        });
    };
    workspace.addEventListener('change',event=>{if(event.target.matches('.wpi-diagnostic-choice')&&event.target.checked)anchor();});
    workspace.addEventListener('click',event=>{if(event.target.closest('label.wpi-diagnostic-item'))anchor();});
    search.hidden=false;
    input.addEventListener('input',filter);
    input.addEventListener('keydown',event=>{if(event.key==='Escape'){input.value='';filter();}});
}

/* Explicit visible-page continuation. Each POST is one bounded request. */
function wpiInitCoreSession() {
    'use strict';
    const panel=document.querySelector('#wpi-core-session[data-active="1"]');
    if (!panel) return;
    const auto=panel.querySelector('#wpi-core-auto'),pause=panel.querySelector('#wpi-core-pause'),status=panel.querySelector('#wpi-core-auto-status');
    const submit=panel.querySelector('button[value="core_audit_continue"]'),cancel=panel.querySelector('button[value="core_audit_cancel"]'),quick=document.querySelector('#wpi-core-quick-paused');
    if (!auto||!pause||!status||!submit||!cancel||!submit.form||typeof fetch!=='function') return;
    const form=submit.form;
    // WordPress includes a hidden input named "action"; HTMLFormElement's
    // named property access can shadow form.action with that input element.
    // Read the native form attribute, not the shadowable DOM property.
    const endpoint=form.getAttribute('action');
    if(!endpoint)return;
    let action;
    try{action=new URL(endpoint,location.href);}catch(_){return;}
    if(action.origin!==location.origin||!['https:','http:'].includes(action.protocol))return;
    const leaving=()=>window.wpiNavigation?.leaving()===true;
    let disposed=false,refreshAbort=null,running=false,inFlight=false,generation=0,lastStage=Number(panel.querySelector('[data-core-field="completed_stages"]')?.textContent)||0;
    let nextAt=Date.now()+Math.max(0,Math.min(6,Number(panel.dataset.waitSeconds)||0))*1000;
    let cooldownTimer;
    const wait=ms=>new Promise(resolve=>setTimeout(resolve,ms));
    const remaining=()=>Math.max(0,nextAt-Date.now());
    const controls=()=>{
        auto.hidden=running;
        auto.disabled=running||inFlight;
        pause.hidden=!running;
        pause.disabled=!running;
        const state=panel.querySelector('#wpi-core-state');
        if(state){state.textContent=running?state.dataset.running:state.dataset.paused;state.dataset.state=running?'running':'paused';}
        submit.disabled=running||inFlight||remaining()>0;
        cancel.disabled=running||inFlight;
        if(quick)quick.disabled=running||inFlight;
        clearTimeout(cooldownTimer);
        if(!disposed&&!running&&remaining()>0)cooldownTimer=setTimeout(()=>{controls();if(!running&&!inFlight)status.textContent=status.dataset.step;},remaining()+20);
    };
    const stop=()=>{running=false;generation++;controls();status.textContent=status.dataset.paused;};
    const fmtBytes=bytes=>{
        const n=Number(bytes);
        if(!Number.isFinite(n)||n<0)return '';
        if(n<1024)return Math.round(n).toLocaleString()+' B';
        const units=['KB','MB','GB','TB'];
        let val=n/1024,i=0;
        while(val>=1024&&i<units.length-1){val/=1024;i++;}
        return val.toFixed(1)+' '+units[i];
    };
    const update=(s,label,dateLabels)=>{
        const title=panel.querySelector('.wpi-core-phase strong');
        if(title)title.textContent=label;
        panel.dataset.phase=s.phase;
        panel.dataset.saved=s.updated_at||'';
        const formattedFields=new Set(['file_entries','file_bytes','inventory_entries','file_dirs_done']);
        panel.querySelectorAll('[data-core-field]').forEach(el=>{
            const key=el.dataset.coreField;
            const v=key==='started_at'||key==='updated_at'?dateLabels?.[key]:s[key];
            if(typeof v==='number'||typeof v==='string'){
                el.textContent=formattedFields.has(key)&&Number.isFinite(Number(v))?Number(v).toLocaleString():String(v);
            }
        });
        panel.querySelectorAll('[data-core-bytes]').forEach(el=>{
            const v=s[el.dataset.coreBytes];
            if(typeof v==='number'||typeof v==='string'){const f=fmtBytes(v);if(f)el.textContent=f;}
        });
        const progress=panel.querySelector('#wpi-core-progress-bar'),caption=panel.querySelector('#wpi-core-progress-label');
        if(progress&&caption&&Number.isFinite(s.expected)&&Number.isFinite(s.processed)){
            progress.max=Math.max(1,s.expected);progress.value=Math.max(0,Math.min(s.expected,s.processed));
            caption.textContent=s.processed+' / '+s.expected;
        }
        const group=s.phase==='file_survey'||s.phase==='file_finalize'?'file':s.phase==='vulnerability_nvd'?'nvd':s.phase;
        for(const el of panel.querySelectorAll('[data-progress-phase]'))el.hidden=el.dataset.progressPhase!==group||(group==='hash'&&!(s.expected>0));
    };
    // Update saved measurements only at major stage boundaries, not on every file slice.
    const refreshResults=async()=>{
        const abort=new AbortController(),timeout=setTimeout(()=>abort.abort(),15000);refreshAbort=abort;
        try{
            const url=new URL(location.href);for(const key of ['wpi_autostart','wpi_auto_scan','wpi_run','wpi_reason'])url.searchParams.delete(key);
            let doc;
            if(window.wpiNavigation)doc=await window.wpiNavigation.read(url,abort.signal);
            else{
                const r=await fetch(url.href,{credentials:'same-origin',cache:'no-store',redirect:'error',signal:abort.signal});
                if(!r.ok)return;
                doc=new DOMParser().parseFromString(await r.text(),'text/html');
            }
            if(disposed||leaving()||!panel.isConnected)return;
            const current=document.querySelector('#wpi-diagnostic-workspace'),next=doc.querySelector('#wpi-diagnostic-workspace');
            if(current&&next){
                const selected=current.querySelector('.wpi-diagnostic-choice:checked')?.id;
                const query=current.querySelector('#wpi-diagnostic-filter')?.value||'';
                const incoming=document.importNode(next,true);
                if(selected){const radio=incoming.querySelector('[id="'+selected+'"]');if(radio)radio.checked=true;}
                current.replaceWith(incoming);wpiInitDiagnosticSearch();
                const filter=incoming.querySelector('#wpi-diagnostic-filter');if(filter&&query){filter.value=query;filter.dispatchEvent(new Event('input'));}
            }
            const summary=document.querySelector('#wpi-diagnostic-summary'),newSummary=doc.querySelector('#wpi-diagnostic-summary');
            if(summary&&newSummary)summary.replaceWith(document.importNode(newSummary,true));
        }catch(_){/* Completed scan reloads; transient GET failure must not stop a scan. */}
        finally{clearTimeout(timeout);refreshAbort=null;}
    };
    const failure=(response,body)=>{
        const data=body&&body.data;
        if(data&&data.outcome==='busy')return status.dataset.busy;
        if(data&&data.reason){
            const reasons={session_changed:'sessionChanged',no_progress:'noProgress',working_state_missing:'workingStateMissing',storage_unavailable:'storageUnavailable',capability:'capability'};
            const key=reasons[data.reason];if(key)return status.dataset[key];
        }
        if(response.status===401||response.status===403)return status.dataset.auth;
        if(!response.ok)return status.dataset.http+' '+response.status+'. '+status.dataset.error;
        return status.dataset.error;
    };
    const step=async()=>{
        if(disposed||leaving()||!panel.isConnected)return false;
        inFlight=true;controls();status.textContent=status.dataset.running;
        const abort=new AbortController(),timeout=setTimeout(()=>abort.abort(),35000);
        try{
            const fields=new FormData(form);fields.set('wpi_group','core_audit_continue');fields.set('wpi_async','1');
            const response=await fetch(action.href,{method:'POST',body:fields,credentials:'same-origin',cache:'no-store',redirect:'error',signal:abort.signal});
            let body;try{body=await response.json();}catch(_){}
            if(disposed||!panel.isConnected)return false;
            if(leaving()){stop();return false;}
            if(!response.ok||!body||body.success!==true||!body.data||!body.data.session){
                running=false;status.textContent=failure(response,body);return false;
            }
            const s=body.data.session;
            if(s.scan_id!==panel.dataset.scanId){running=false;status.textContent=status.dataset.sessionChanged;return false;}
            update(s,body.data.phase_label||'',body.data.date_labels);
            nextAt=Date.now()+Math.max(0,Math.min(6,Number(body.data.wait_seconds)||0))*1000;
            if(body.data.active!==true){
                running=false;if(window.wpiNavigation)window.wpiNavigation.refresh();else location.reload();return false;
            }
            if(Number(s.completed_stages)>lastStage){
                lastStage=Number(s.completed_stages);await refreshResults();
            }
            return true;
        }catch(_){
            running=false;status.textContent=status.dataset.error;return false;
        }finally{clearTimeout(timeout);inFlight=false;if(!disposed)controls();}
    };
    const run=async()=>{
        if(disposed||leaving()||running||inFlight||document.visibilityState!=='visible')return;
        running=true;const token=++generation;controls();
        while(running&&token===generation&&document.visibilityState==='visible'){
            if(remaining()>0){status.textContent=status.dataset.waiting||status.dataset.running;await wait(remaining()+20);}
            if(leaving()||!running||token!==generation||document.visibilityState!=='visible')break;
            if(!await step())return;
            if(running&&token===generation&&remaining()===0)await wait(150);
        }
        if(token===generation)stop();
    };
    controls();
    auto.addEventListener('click',run);pause.addEventListener('click',stop);
    // Keep the native POST form as fallback, but use one asynchronous step when JS is available.
    form.addEventListener('submit',async e=>{
        if(e.submitter!==submit)return;
        e.preventDefault();
        if(inFlight||running||remaining()>0)return;
        if(await step())status.textContent=remaining()>0?status.dataset.waiting:status.dataset.step;
    });
    const onVisibility=()=>{if(document.visibilityState!=='visible'&&running)stop();};
    const onHide=()=>{running=false;generation++;};
    document.addEventListener('visibilitychange',onVisibility);
    window.addEventListener('pagehide',onHide);
    // A redirect marker alone is never permission to start. Consume the same-tab
    // token created by an actual start form submission, once, within two minutes.
    try{
        const url=new URL(location.href),token=url.searchParams.get('wpi_autostart'),id=url.searchParams.get('wpi_auto_scan');
        const armed=JSON.parse(sessionStorage.getItem('wpi-core-explicit-start')||'null');
        if(token){
            sessionStorage.removeItem('wpi-core-explicit-start');
            url.searchParams.delete('wpi_autostart');url.searchParams.delete('wpi_auto_scan');history.replaceState(null,'',url.href);
            if(id===panel.dataset.scanId&&armed&&armed.token===token&&Date.now()-armed.at>=0&&Date.now()-armed.at<120000&&document.visibilityState==='visible')run();
        }
    }catch(_){}
    return ()=>{disposed=true;running=false;generation++;clearTimeout(cooldownTimer);if(refreshAbort)refreshAbort.abort();document.removeEventListener('visibilitychange',onVisibility);window.removeEventListener('pagehide',onHide);};
}
function wpiInitCoreBaseline(){
    const panel=document.querySelector('#wpi-core-baseline');
    const toolbar=panel?.querySelector('[data-baseline-toolbar]');
    if(!toolbar||toolbar.dataset.ready)return;
    const rows=[...panel.querySelectorAll('[data-baseline-status]')];
    const filter=panel.querySelector('#wpi-baseline-status'),empty=panel.querySelector('[data-baseline-empty]');
    const expand=toolbar.querySelector('[data-baseline-expand]'),collapse=toolbar.querySelector('[data-baseline-collapse]');
    filter.addEventListener('change',()=>{
        let visible=0;
        rows.forEach(row=>{row.hidden=Boolean(filter.value&&row.dataset.baselineStatus!==filter.value);if(!row.hidden)visible++;});
        empty.hidden=visible!==0;
        expand.disabled=visible===0;collapse.disabled=visible===0;
    });
    expand.addEventListener('click',()=>rows.forEach(row=>{if(!row.hidden)row.open=true;}));
    collapse.addEventListener('click',()=>rows.forEach(row=>{row.open=false;}));
    toolbar.dataset.ready='1';toolbar.hidden=false;
}
function wpiInitCoreSubtabs(){
    'use strict';
    const nav=document.querySelector('.wpi-core-subtabs');
    if(!nav||nav.dataset.ready)return;
    const workspace=document.querySelector('#wpi-diagnostic-workspace');
    const baseline=document.querySelector('#wpi-core-baseline');
    const reports=[...document.querySelectorAll('#wpi-core-report, #wpi-core-history')];
    const buttons=[...nav.querySelectorAll('[data-core-subtab]')];
    if(!workspace||!buttons.length)return;
    const hasReports=reports.length>0;
    const reportsBtn=buttons.find(b=>b.dataset.coreSubtab==='reports');
    if(reportsBtn&&!hasReports)reportsBtn.hidden=true;
    const params=new URLSearchParams(location.search);
    const initial=hasReports&&(params.has('wpi_detail')||params.has('wpi_history'))?'reports':(location.hash==='#wpi-core-baseline'?'baseline':'checks');
    const setTab=tab=>{
        for(const b of buttons)b.setAttribute('aria-selected',b.dataset.coreSubtab===tab?'true':'false');
        workspace.dataset.coreTabHidden=tab==='checks'?'0':'1';
        if(baseline)baseline.dataset.coreTabHidden=tab==='baseline'?'0':'1';
        for(const r of reports)r.dataset.coreTabHidden=tab==='reports'?'0':'1';
    };
    for(const b of buttons)b.addEventListener('click',()=>setTab(b.dataset.coreSubtab));
    nav.dataset.ready='1';nav.hidden=false;setTab(initial);
}
function wpiInitCorePage(){if(typeof window.wpiInitCoreRedesign==='function')window.wpiInitCoreRedesign();wpiInitCoreBaseline();wpiInitCoreControls();wpiInitDiagnosticSearch();wpiInitCoreSubtabs();return wpiInitCoreSession();}
if(window.wpiNavigation)window.wpiNavigation.register('core',wpiInitCorePage);
else wpiInitCorePage();
