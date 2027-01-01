/* Shared personal success-feedback presentation; missing legacy markup retains
 * the original five-second default. Fade duration is a CSS transition contract. */
(function(){
    'use strict';
    const defaultNoticeSeconds=5,noticeFadeMs=150;
    function noticeDelay(root){
        const raw=root.querySelector(':scope > .wpi-footer')?.dataset.wpiSuccessNoticeSeconds;
        const seconds=Number(raw);
        return (raw===String(seconds)&&Number.isInteger(seconds)&&seconds>=5&&seconds<=30?seconds:defaultNoticeSeconds)*1000;
    }
    function syncNoticePreference(footer,next){
        const value=next.querySelector(':scope > .wpi-footer')?.dataset.wpiSuccessNoticeSeconds;
        if(value===undefined)delete footer.dataset.wpiSuccessNoticeSeconds;
        else footer.dataset.wpiSuccessNoticeSeconds=value;
    }
/* UI-023: native PHP fragments, same-origin authenticated navigation.
 * Never replay a mutation, never intercept a foreign WordPress screen. */
(function(){
    'use strict';
    const root=document.getElementById('wpi-dashboard');
    const script=document.currentScript;
    if(!root||!root.dataset.wpiNavNonce||!script||!window.fetch||!window.AbortController||!window.DOMParser||!window.history||!history.pushState)return;
    const home=root.querySelector('.wpi-nav a');
    if(!home)return;
    const base=new URL(home.href,location.href),assets=new URL('.',script.src);
    if(base.origin!==location.origin||assets.origin!==location.origin)return;
    const views=new Set(['overview','core','database','runtime','health','site_info','infrastructure','web_server','findings','settings','automation','frontend','optimization','security','plugins','report','documentation','about']);
    const files={web_server:'web-server.js',core:'core-scan.js',infrastructure:'infrastructure.js',php:'php-performance.js',database:'database-performance.js',frontend:'frontend-inventory.js'};
    const actions=new Set(['wpi_run_diagnostics','wpi_automation','wpi_database_maintenance','wpi_autoload','wpi_opt_policy','wpi_security','wpi_plugin_manage','wpi_inspector_resources']); // Inspector reset uses a native confirmed POST and redirect.
    const registry=new Map(),loads=new Map();
    const status=document.createElement('div');status.className='wpi-navigation-status';status.setAttribute('role','status');status.setAttribute('aria-live','polite');status.hidden=true;
    const loader=document.createElement('div');loader.className='wpi-brand-loader';loader.setAttribute('aria-hidden','true');loader.hidden=true;
    const loaderInner=document.createElement('div');loaderInner.className='wpi-brand-loader-inner';
    const pulseBox=document.createElement('div');pulseBox.className='wpi-pulse-box';
    const svgNs='http://www.w3.org/2000/svg';
    const svg=document.createElementNS(svgNs,'svg');svg.setAttribute('width','24');svg.setAttribute('height','24');svg.setAttribute('viewBox','0 0 24 24');svg.setAttribute('fill','none');svg.setAttribute('stroke','#171717');svg.setAttribute('stroke-width','2.4');svg.setAttribute('stroke-linecap','square');
    const poly=document.createElementNS(svgNs,'polyline');poly.setAttribute('class','wpi-pulse-line');poly.setAttribute('points','2 12 7 12 10 5 14 19 17 12 22 12');
    svg.append(poly);pulseBox.append(svg);
    const loaderLabel=document.createElement('span');loaderLabel.className='wpi-pulse-label';loaderLabel.textContent='Loading…';
    loaderInner.append(pulseBox,loaderLabel);loader.append(loaderInner);
    const header=root.querySelector(':scope > .wpi-header'),footer=root.querySelector(':scope > .wpi-footer');
    if(!header||!footer)return;
    header.after(status);footer.after(loader);
    let readController=null,sequence=0,write=false,moving=false,queuedPop=null,dispose=null,mountGeneration=0;
    let committed=new URL(location.href);
    const maxBody=16*1024*1024;
    function route(value){
        let u;try{u=new URL(value,location.href);}catch(_){return null;}
        if(u.origin!==base.origin||u.pathname!==base.pathname||u.username||u.password||u.hash||u.searchParams.getAll('page').length!==1||u.searchParams.get('page')!=='wp-internals')return null;
        for(const key of u.searchParams.keys())if(key!=='page'&&!/^wpi_[a-z0-9_]{1,60}(?:\[\])?$/.test(key))return null;
        if(u.searchParams.getAll('wpi_view').length>1||!views.has(u.searchParams.get('wpi_view')||'overview'))return null;
        return u;
    }
    function postEndpoint(value){
        let u;try{u=new URL(value,location.href);}catch(_){return null;}
        return u.origin===base.origin&&u.pathname===base.pathname.replace(/admin\.php$/,'admin-post.php')&&!u.search&&!u.hash?u:null;
    }
    function message(text,link){
        status.replaceChildren(document.createTextNode(text||''));status.hidden=!text;
        if(link){const a=document.createElement('a');a.href=link.href;a.dataset.wpiNative='1';a.textContent=' Open page normally';status.append(a);}
    }
    function setLoader(value){loader.hidden=!value;loader.classList.toggle('is-active',Boolean(value));}
    function busy(value){root.setAttribute('aria-busy',value?'true':'false');}
    async function envelope(response){
        if(!response.ok||!/^application\/json\b/i.test(response.headers.get('content-type')||''))throw Error('response');
        if(Number(response.headers.get('content-length')||0)>maxBody)throw Error('size');
        let raw='';
        if(response.body&&response.body.getReader){
            const reader=response.body.getReader(),decoder=new TextDecoder();let length=0;
            try{for(;;){const part=await reader.read();if(part.done)break;length+=part.value.length;if(length>maxBody){await reader.cancel();throw Error('size');}raw+=decoder.decode(part.value,{stream:true});}raw+=decoder.decode();}
            finally{reader.releaseLock();}
        }else{raw=await response.text();if(raw.length>maxBody)throw Error('size');}
        const body=JSON.parse(raw);
        if(!body||body.success!==true||!body.data||body.data.version!==root.dataset.wpiVersion)throw Error('version or envelope');
        return body.data;
    }
    function options(method,body,signal){
        return {method,body,signal,credentials:'same-origin',cache:'no-store',redirect:'error',headers:{'X-WPI-Navigation':'1','X-WPI-Nav-Nonce':root.dataset.wpiNavNonce,'Accept':'application/json'}};
    }
    function parse(html,url){
        if(typeof html!=='string'||html.length>8388608)throw Error('markup');
        const doc=new DOMParser().parseFromString(html,'text/html');
        const next=doc.querySelector('#wpi-dashboard');
        if(doc.querySelectorAll('#wpi-dashboard').length!==1||!next||next.dataset.wpiVersion!==root.dataset.wpiVersion||!views.has(next.dataset.wpiView)||!next.dataset.wpiNavNonce||!next.querySelector(':scope > .wpi-header')||!next.querySelector(':scope > .wpi-footer')||next.querySelector('script,iframe,object,embed,base,meta[http-equiv]'))throw Error('fragment');
        const expected=url.searchParams.get('wpi_view')||'overview';
        if(next.dataset.wpiView!==(expected==='automation'?'settings':expected))throw Error('wrong view');
        return doc;
    }
    const manifests=new WeakMap(),assetLoads=new Map();
    const optionalStyles=['health','web-server','quality-grade','plugins-redesign','security-redesign','optimization-redesign','core-redesign','frontend-redesign','database-redesign'];
    const optionalScripts=['health','plugins-page','security-page','optimization-page','core-page','plugin-inspector','database-page'];
    function moduleAsset(name,extension){
        const url=new URL((extension==='css'?'../css/':'')+name+'.'+extension,assets);
        url.search=new URL(script.src).search;
        return url.href;
    }
    function fragment(result,url){
        const doc=parse(result.html,url);
        if(result.assets)manifests.set(doc,result.assets);
        return doc;
    }
    async function prepareAssets(doc){
        const manifest=manifests.get(doc);
        if(!manifest)return true;
        let loaded=true;
        for(const name of ['wpiSecurityUI','wpiOptSaveUI','wpiPolicyUI','wpiInspectorUI']){
            if(Object.prototype.hasOwnProperty.call(manifest.messages,name))window[name]=manifest.messages[name];
        }
        for(const name of optionalScripts){
            if(!manifest.scripts.includes(name))continue;
            const id='wp-internals-'+name+'-js';
            if(!assetLoads.has(name)){
                if(document.getElementById(id))continue;
                const pending=new Promise(resolve=>{
                    const el=document.createElement('script');
                    const finish=ok=>{clearTimeout(timer);if(!ok)el.remove();resolve(ok);};
                    const timer=setTimeout(()=>finish(false),12000);
                    el.id=id;el.src=moduleAsset(name,'js');
                    el.onload=()=>finish(true);el.onerror=()=>finish(false);
                    document.head.append(el);
                });
                assetLoads.set(name,pending);
            }
            if(!await assetLoads.get(name)){assetLoads.delete(name);loaded=false;}
        }
        return loaded;
    }
    function syncStyles(doc){
        const manifest=manifests.get(doc);
        if(!manifest)return;
        let previous=document.getElementById('wp-internals-admin-css');
        for(const name of optionalStyles){
            const id='wp-internals-'+name+'-css';
            let link=document.getElementById(id);
            if(!manifest.styles.includes(name)){link?.remove();continue;}
            if(!link){
                link=document.createElement('link');
                link.id=id;link.rel='stylesheet';link.href=moduleAsset(name,'css');
                if(previous)previous.after(link);else document.head.append(link);
            }
            previous=link;
        }
    }
    async function read(url,signal){
        const u=route(url);if(!u)throw Error('route');
        const response=await fetch(u.href,options('GET',undefined,signal));
        return fragment(await envelope(response),u);
    }
    function moduleKey(){
        if(root.dataset.wpiView==='web_server'&&root.querySelector('#wpi-web-server'))return 'web_server';
        // The start selector is deliberately absent while a resumable scan exists.
        if(root.dataset.wpiView==='core'&&root.querySelector('#wpi-core-mode, #wpi-core-session[data-active="1"]'))return 'core';
        if(root.dataset.wpiView==='database'&&root.querySelector('#wpi-db-monitor[data-database-nonce]:not([data-database-nonce=""])'))return 'database';
        if(root.dataset.wpiView==='runtime'&&root.querySelector('#wpi-php-performance[data-php-nonce]:not([data-php-nonce=""])'))return 'php';
        if(root.dataset.wpiView==='infrastructure'&&root.querySelector('#wpi-infra-refresh'))return 'infrastructure';
        if(root.dataset.wpiView==='frontend'&&root.querySelector('[data-frontend-combo], [data-frontend-inventory] [data-frontend-filters]'))return 'frontend';
        if(root.dataset.wpiView==='optimization'&&root.querySelector('#wpi-policy-optimization .wpi-opt-form'))return 'optPolicy';
        return null;
    }
    function unmount(){
        mountGeneration++;
        if(typeof dispose==='function'){try{dispose();}catch(_){}}
        dispose=null;
    }
    function load(key){
        if(registry.has(key))return Promise.resolve();
        if(loads.has(key))return loads.get(key);
        const task=new Promise((resolve,reject)=>{
            const el=document.createElement('script'),url=new URL(files[key],assets);
            url.search= new URL(script.src).search;
            el.src=url.href;
            el.onload=()=>registry.has(key)?resolve():reject(Error('module'));
            el.onerror=()=>{el.remove();reject(Error('module'));};
            document.head.append(el);
        });
        loads.set(key,task);task.catch(()=>loads.delete(key));return task;
    }
    // Each pane has its own search. Only committed IDs reach the existing save path.
    function mountScopePicker(select, endpoint, nonce) {
        const pane = select.closest('[data-opt-scope-list]');
        const mode = select.form.querySelector('[data-opt-scope-mode]');
        const include = select.form.querySelector('[data-opt-scope-select="include"]');
        const excludes = select.dataset.optScopeSelect === 'exclude';
        const picker = pane.querySelector('.wpi-o-picker');
        const input = picker.querySelector('input');
        const list = picker.querySelector('[role=listbox]');
        const chips = picker.querySelector('[data-wpi-o-chips]');
        const more = picker.querySelector('[data-more]');
        const status = picker.querySelector('[role=status]');
        const messages = window.wpiPolicyUI || {};
        let timer, request, cursor = -1, offset = 0;
        const rows = new Map();
        const choices = () => [...list.querySelectorAll('[role=option]')];

        function highlight(index) {
            cursor = index;
            const options = choices();
            options.forEach((item, i) => item.classList.toggle('is-current', i === index));
            if (options[index]) {
                input.setAttribute('aria-activedescendant', options[index].id);
                options[index].scrollIntoView({block:'nearest'});
            } else input.removeAttribute('aria-activedescendant');
        }
        const placeholder = input.placeholder;
        function sync() {
            const selectedOnly = excludes && mode.value === 'selected';
            const selectedIds = new Set([...include.selectedOptions].map(item => item.value));
            input.disabled = selectedOnly && !selectedIds.size;
            input.placeholder = input.disabled ? picker.dataset.first : placeholder;
            const ids = new Set([...select.selectedOptions].map(item => item.value));
            pane.querySelector('[data-wpi-o-pane-count]').textContent = ids.size + ' / 20';
            chips.replaceChildren();
            for (const option of select.selectedOptions) {
                const tag = document.createElement('span');
                tag.className = 'wpi-o-chip';
                tag.textContent = option.text;
                if (excludes && !(selectedOnly ? selectedIds.has(option.value) :
                    option.dataset.modes.split(' ').includes(mode.value))) {
                    tag.classList.add('is-outside');
                    tag.textContent += ' · ' + picker.dataset.outside;
                }
                const button = document.createElement('button');
                button.type = 'button';
                button.textContent = '×';
                button.setAttribute('aria-label', picker.dataset.remove + ' ' + option.text);
                button.addEventListener('click', () => {
                    input.focus({preventScroll:true});
                    toggle(option.value);
                    close();
                });
                tag.append(button);
                chips.append(tag);
            }
            for (const item of choices()) {
                const selected = ids.has(item.dataset.id);
                item.setAttribute('aria-selected', String(selected));
                item.setAttribute('aria-disabled', String(!selected && ids.size >= 20));
            }
        }
        function toggle(id) {
            const option = [...select.options].find(item => item.value === id);
            if (option) option.remove();
            else if (select.selectedOptions.length >= 20) {
                status.textContent = picker.dataset.limit;
                return;
            } else {
                const row = rows.get(id);
                const option = new Option(row.label, id, true, true);
                option.dataset.modes = row.modes.join(' ');
                option.dataset.group = row.group;
                select.add(option);
            }
            status.textContent = '';
            sync();
            select.dispatchEvent(new Event('change', {bubbles:true}));
        }
        function render() {
            const groups = new Map();
            list.replaceChildren();
            for (const row of rows.values()) {
                if (!groups.has(row.group)) {
                    const group = document.createElement('div');
                    group.setAttribute('role','group');
                    group.setAttribute('aria-label',row.group);
                    const heading = document.createElement('strong');
                    heading.textContent = row.group;
                    group.append(heading);
                    groups.set(row.group, group);
                    list.append(group);
                }
                const item = document.createElement('div');
                item.id = list.id + '-' + row.value;
                item.dataset.id = row.value;
                item.setAttribute('role','option');
                item.textContent = row.label;
                groups.get(row.group).append(item);
            }
            highlight(-1);
            sync();
        }
        function cancel() {
            clearTimeout(timer);
            request?.abort();
        }
        function close() {
            cancel();
            highlight(-1);
            input.value = '';
            list.hidden = more.hidden = true;
            input.setAttribute('aria-expanded','false');
            status.textContent = '';
        }
        async function load(append) {
            cancel();
            const controller = new AbortController();
            request = controller;
            // In selected-only mode, use the unsaved as well as saved selection.
            if (excludes && mode.value === 'selected') {
                const term = input.value.trim().toLocaleLowerCase();
                for (const option of include.selectedOptions) {
                    if (option.text.toLocaleLowerCase().includes(term)) {
                        rows.set(option.value, {value:option.value, label:option.text,
                            group:option.dataset.group, modes:option.dataset.modes.split(' ')});
                    }
                }
                render();
                status.textContent = rows.size ? '' : picker.dataset.none;
                return;
            }
            const body = new FormData();
            body.set('scope', excludes ? mode.value : 'global');
            body.set('action','wpi_opt_resources');
            body.set('kind','pages');
            body.set('wpi_opt_resource_nonce',nonce);
            body.set('search',input.value.trim());
            body.set('offset',String(offset));
            status.textContent = messages.working;
            more.hidden = true;
            try {
                const response = await fetch(endpoint.href,{method:'POST',credentials:'same-origin',cache:'no-store',body,signal:controller.signal});
                const json = await response.json();
                if (controller.signal.aborted) return;
                if (!response.ok || !json.success || !Array.isArray(json.data.rows)) throw Error('lookup');
                const old = new Set(rows.keys());
                for (const row of json.data.rows) rows.set(row.value,row);
                offset += 50;
                render();
                more.hidden = !json.data.more;
                status.textContent = rows.size || json.data.more ? '' : picker.dataset.none;
                if (append) highlight(choices().findIndex(item => !old.has(item.dataset.id)));
            } catch (_) {
                if (!controller.signal.aborted) status.textContent = messages.failed;
            }
        }
        function search(delay) {
            cancel();
            rows.clear();
            offset = 0;
            list.replaceChildren();
            highlight(-1);
            input.setAttribute('aria-expanded','true');
            list.hidden = false;
            more.hidden = true;
            status.textContent = messages.working;
            timer = setTimeout(() => load(false), delay);
        }
        input.addEventListener('click', () => { if (list.hidden) search(0); });
        input.addEventListener('input', () => search(180));
        picker.addEventListener('focusout', event => {
            if (!picker.contains(event.relatedTarget)) close();
        });
        list.addEventListener('mousedown', event => event.preventDefault());
        list.addEventListener('click', event => {
            const item = event.target.closest('[role=option]');
            if (item) {
                input.focus({preventScroll:true});
                toggle(item.dataset.id);
            }
        });
        more.addEventListener('click', () => {
            input.focus({preventScroll:true});
            load(true);
        });
        input.addEventListener('keydown', event => {
            if (event.isComposing || !['ArrowUp','ArrowDown','Enter','Escape'].includes(event.key)) return;
            event.preventDefault();
            if (event.key === 'Escape') return close();
            if (list.hidden) return search(0);
            const items = choices();
            if (event.key === 'Enter') {
                if (items[cursor]) toggle(items[cursor].dataset.id);
            } else if (items.length) {
                highlight((cursor < 0 && event.key === 'ArrowUp') ? items.length - 1 :
                    (cursor + (event.key === 'ArrowDown' ? 1 : -1) + items.length) % items.length);
            }
        });
        function refresh() {
            close();
            rows.clear();
            list.replaceChildren();
            sync();
        }
        mode.addEventListener('change', refresh);
        if (excludes) include.addEventListener('change', refresh);
        sync();
        return () => {
            cancel();
            mode.removeEventListener('change', refresh);
            if (excludes) include.removeEventListener('change', refresh);
        };
    }


    // Optimization writes share UI-023's authenticated completion and
    // serialized write lock. Keep the picker DOM intact across saves.
    function mountOptimization(form){
        const workspace=form.closest('.wpi-opt-workspace'),status=workspace.querySelector('[data-opt-autosave-status]');
        const t=window.wpiOptSaveUI||{};
        const prefix='wpi_policy_',section='core';
        // A named action input shadows HTMLFormElement.action in browsers.
        const endpoint=postEndpoint(form.getAttribute('action')),revision=prefix+'revision',resultKey=prefix+'result';
        if(!status)return ()=>{};
        if(!endpoint){status.textContent=t.failed;return ()=>{};}
        let alive=true,blocked=false,saving=false,queued=false;
        const tell=value=>{status.textContent=value;};
        const scopeField=form.elements.namedItem(prefix+'scope');
        const include=form.elements.namedItem(prefix+'include'),exclude=form.elements.namedItem(prefix+'exclude');
        const scopeLists=[...form.querySelectorAll('[data-opt-scope-select]')];
        function scopeSync(){
            for(const select of scopeLists){
                const key=select.dataset.optScopeSelect,field=key==='include'?include:exclude;
                if(field)field.value=key==='include'&&scopeField.value!=='selected'?'':[...select.selectedOptions].map(o=>o.value).slice(0,20).join(',');
                select.closest('[data-opt-scope-list]').hidden = key === 'include'
                    ? scopeField.value !== 'selected' : !scopeField.value || scopeField.value === 'legacy';
            }
        }
        scopeSync();
        const pickers = scopeLists.map(select => mountScopePicker(select, endpoint, form.dataset.policyNonce));
        const switches=[...form.querySelectorAll('[role="switch"]')];
        const rows=new Map(switches.map(toggle=>[toggle.name.slice(prefix.length+8,-1),toggle]));
        switches.forEach(toggle=>toggle.dataset.optConfirmed=toggle.checked?'1':'0');
        const timers=new Map();
        const scoped=id=>rows.get(id)?.hasAttribute('data-opt-scope-required');
        function feedback(id,kind){
            const node=rows.get(id)?.closest('.wpi-opt-switch-cell')?.querySelector('[data-opt-switch-status]');
            if(!node)return;
            clearTimeout(timers.get(id));timers.delete(id);
            node.textContent=kind?t[kind]:'';
            node.dataset.tone=kind||'';
            if(kind==='active'||kind==='disabled')timers.set(id,setTimeout(()=>{node.textContent='';node.dataset.tone='';timers.delete(id);},noticeDelay(root)));
        }
        const rule=(draft,id)=>draft.rules.find(row=>row[0]===id);
        const changed=(a,b,id)=>JSON.stringify(rule(a,id))!==JSON.stringify(rule(b,id))||
            (scoped(id)&&!!rule(b,id)&&a.page!==b.page);
        const dirty=(a,b)=>[...rows.keys()].filter(id=>changed(a,b,id));
        function snapshot(){
            const data=new FormData(form),rules=[];
            for(const [key,value] of data){
                const match=key.match(new RegExp('^'+prefix+'enabled\\[([a-z0-9_]+)\\]$'));
                if(match&&value==='1'){
                    const id=match[1],v=data.get(prefix+'value['+id+']'),src=data.get(prefix+'source['+id+']');
                    rules.push([id,v,src]);
                }
            }
            const needsPage=rules.length&&(rules.some(([id])=>scoped(id)));
            const page=needsPage?JSON.stringify([scopeField?.value,include?.value,exclude?.value]):'';
            // Drafts for disabled rules stay local until the switch is enabled.
            for(const key of [...data.keys()])if(key.startsWith(prefix+'value[')||key.startsWith(prefix+'source['))data.delete(key);
            for(const [id,value,src] of rules){
                if(value!==null)data.set(prefix+'value['+id+']',value);
                if(src!==null)data.set(prefix+'source['+id+']',src);
            }
            data.set(prefix+'action','save');
            const missing=false;
            return {data,page,rules,key:JSON.stringify([page,rules]),missing,needsPage:!!needsPage&&(!scopeField?.value||(scopeField.value==='selected'&&!include?.value))};
        }
        let baseline=snapshot();
        const restoreSwitches=()=>{for(const [id,toggle] of rows){toggle.checked=!!rule(baseline,id);toggle.dataset.optConfirmed=toggle.checked?'1':'0';}};
        tell(t.ready);
        function updateFrom(doc,expected){
            const next=doc.querySelector('#'+workspace.id),nextForm=next?.querySelector('.wpi-opt-form');
            if(!nextForm||typeof expected!=='string'||!expected||nextForm.elements.namedItem(revision)?.value!==expected)throw Error('saved configuration changed');
            const currentFields=form.elements;
            for(const name of [revision,prefix+'nonce'])currentFields.namedItem(name).value=nextForm.elements.namedItem(name).value;
            const nextRoot=doc.querySelector('#wpi-dashboard');
            root.dataset.wpiNavNonce=nextRoot.dataset.wpiNavNonce;
            syncNoticePreference(footer,nextRoot);
            for(const selector of ['.wpi-opt-actions','.wpi-opt-summary','.wpi-opt-history']){
                const old=workspace.querySelector(selector),fresh=next.querySelector(selector);
                if(old&&fresh){const node=document.importNode(fresh,true);if(old.tagName==='DETAILS')node.open=old.open;old.replaceWith(node);}
            }
            workspace.querySelector('[data-opt-state]')?.remove();
            const state=next.querySelector('[data-opt-state]');
            if(state)form.before(document.importNode(state,true));
            workspace.querySelector('[data-opt-result]')?.remove();
            for(const attr of ['data-wpi-opt-configured','data-opt-policy-count']){
                if(next.hasAttribute(attr))workspace.setAttribute(attr,next.getAttribute(attr));
            }
        }
        async function save(force=false){
            if(!alive||blocked)return;
            if(saving){queued=true;return;}
            if(moving||write){tell(t.wait);return;}
            const draft=snapshot();
            const affected=force?[...rows.keys()].filter(id=>rule(draft,id)||changed(baseline,draft,id)):dirty(baseline,draft);
            if(!force&&draft.key===baseline.key){tell(t.ready);for(const [id,toggle] of rows){const node=toggle.closest('.wpi-opt-switch-cell')?.querySelector('[data-opt-switch-status]');if(node?.dataset.tone==='saving')feedback(id,toggle.checked?'active':'disabled');}return;}
            if(draft.needsPage||draft.missing){tell(draft.needsPage?t.page:t.resource);affected.forEach(id=>feedback(id,'configuration'));return;}
            const active=document.activeElement;
            saving=true;write=true;moving=true;cancelRead();busy(true);

            const controller=new AbortController(),timeout=setTimeout(()=>controller.abort(),30000);
            tell(t.saving);affected.forEach(id=>feedback(id,'saving'));
            try{
                const response=await fetch(endpoint.href,options('POST',draft.data,controller.signal));
                const result=await envelope(response),target=route(result.location);
                if(!target||target.searchParams.get('wpi_view')!=='optimization'||target.searchParams.get('wpi_opt_section')!==section)throw Error('destination');
                const code=target.searchParams.get(resultKey);
                if(code==='saved'){
                    const doc=await read(target,controller.signal);
                    updateFrom(doc,result.revision);
                    const current=snapshot();baseline=draft;for(const [id,toggle] of rows)toggle.dataset.optConfirmed=rule(draft,id)?'1':'0';tell(t.saved);
                    affected.forEach(id=>{if(!changed(draft,current,id))feedback(id,rule(draft,id)?'active':'disabled');});
                }else if(code==='invalid'||code==='review'){
                    tell(code==='invalid'?t.invalid:t.review);affected.forEach(id=>feedback(id,'configuration'));restoreSwitches();queued=false;
                }else{
                    blocked=true;tell(code==='stale'?t.stale:t.failed);dirty(baseline,snapshot()).forEach(id=>feedback(id,'notSaved'));restoreSwitches();
                }
            }catch(_){blocked=true;tell(t.failed);dirty(baseline,snapshot()).forEach(id=>feedback(id,'notSaved'));restoreSwitches();}
            finally{
                clearTimeout(timeout);saving=false;write=false;moving=false;busy(false);
                if(alive){
                    if(!blocked&&active&&form.contains(active))active.focus({preventScroll:true});
                    if(blocked){
                        const link=document.createElement('a');link.href=committed.href;link.dataset.wpiNative='1';link.textContent=t.reload;status.append(' ',link);
                    }
                }
                if(queuedPop){const target=queuedPop;queuedPop=null;navigate(target,'pop');}
                else if(queued&&!blocked){queued=false;save();}
            }
        }
        // Native named fields save on change; picker callbacks notify us once
        // their hidden/text values and associated switches have been updated.
        const change=e=>{
            if(scopeLists.includes(e.target)||e.target===scopeField)scopeSync();
            if(e.type!=='wpi-opt-change'&&!e.target.name?.startsWith(prefix)&&!scopeLists.includes(e.target))return;
            const toggle=switches.includes(e.target)?e.target:null;
            const id=toggle?.name.slice(prefix.length+8,-1);
            if(toggle?.checked){
                const draft=snapshot();
                const value=draft.rules.find(row=>row[0]===id)?.[1];
                if((scoped(id)&&draft.needsPage)){
                    toggle.checked=false;feedback(id,'configuration');tell(draft.needsPage?t.page:t.resource);
                    if(draft.needsPage){scopeField?.closest('details')?.setAttribute('open','');scopeField?.focus();}
                    else toggle.closest('[data-opt-row],[data-policy-row]')?.querySelector('details')?.setAttribute('open','');
                    return;
                }
            }
            if(blocked){blocked=false;status.replaceChildren();}
            if(id&&saving)feedback(id,'saving');
            if(id&&!saving&&!changed(baseline,snapshot(),id))feedback(id,'');
            save();
        };
        const submit=e=>{e.preventDefault();};
        const resume=e=>{if(e.target.closest('[data-opt-resume]'))save(true);};
        const leave=e=>{if(saving){e.preventDefault();e.returnValue='';}};
        form.addEventListener('change',change);form.addEventListener('wpi-opt-change',change);
        form.addEventListener('submit',submit);workspace.addEventListener('click',resume);
        window.addEventListener('beforeunload',leave);
        return ()=>{alive=false;timers.forEach(clearTimeout);timers.clear();pickers.forEach(cancel => cancel());form.removeEventListener('change',change);form.removeEventListener('wpi-opt-change',change);form.removeEventListener('submit',submit);workspace.removeEventListener('click',resume);window.removeEventListener('beforeunload',leave);};
    }
    function startModule(key){
        return registry.get(key)();
    }
    function mount(){
        if(root.dataset.wpiView==='documentation'){
            const docs=root.querySelector('[data-wpi-documentation]');
            if(docs){
                for(const button of docs.querySelectorAll('[data-wpi-doc-toggle]')){
                    button.hidden=false;
                    button.onclick=()=>{for(const panel of docs.querySelectorAll('details.wpi-doc-group'))panel.open=button.dataset.wpiDocToggle==='expand';};
                }
                const target=docs.querySelector('[data-wpi-doc-selected]');
                if(target){
                    const panel=target.closest('details');
                    if(panel)panel.open=true;
                    window.requestAnimationFrame(()=>{if(target.isConnected){target.focus({preventScroll:true});target.scrollIntoView({block:'start'});}});
                }
            }
        }
        if(root.dataset.wpiView==='database')window.wpiInitDatabasePage?.();
        if(root.dataset.wpiView==='findings')window.wpiInitFindingsPage?.();
        if(root.dataset.wpiView==='site_info')window.wpiInitSiteInfoPage?.();
        if(root.dataset.wpiView==='settings')window.wpiInitSettingsPage?.();
        if(root.dataset.wpiView==='plugins'){
            for(const image of root.querySelectorAll('.wpi-plugin-logo img'))if(image.complete&&!image.naturalWidth)image.hidden=true;
        }
        if(root.dataset.wpiView==='security'){
            const info=root.querySelector('[data-security-save-status]');
            if(info)info.textContent=window.wpiSecurityUI?.ready||'Changes save automatically.';
            for(const notice of root.querySelectorAll('[data-wpi-security-success]'))setTimeout(()=>{if(notice.isConnected)notice.textContent='';},noticeDelay(root));
        }
        const key=moduleKey(),generation=mountGeneration;
        if(!key)return;
        if(key==='optPolicy'){dispose=mountOptimization(root.querySelector('#wpi-policy-optimization .wpi-opt-form'));return;}
        // Already enqueued module factories initialize immediately, preserving
        // event registration order and avoiding duplicate listeners.
        if(registry.has(key)){dispose=startModule(key);return;}
        load(key).then(()=>{if(generation===mountGeneration&&moduleKey()===key)dispose=startModule(key);})
            .catch(()=>{if(generation===mountGeneration)message('Interactive controls could not load.',committed);});
    }
    // Carry only the last already-observed scoped readings across the admin
    // document's AJAX navigation. No storage, background collection or history.
    let infrastructureSnapshot=null,runtimeSnapshot=null;
    const validTime=v=>typeof v==='string'&&/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2} UTC$/.test(v);
    function rememberInfrastructure(){
        if(root.dataset.wpiView!=='infrastructure')return;
        if(!root.querySelector('#wpi-infra-refresh')){infrastructureSnapshot=null;return;}
        const next={};
        for(const key of ['cpu','memory','swap','filesystem-capacity']){
            const node=root.querySelector('[data-infra-gauge="'+key+'"][data-wpi-overview-time]');
            if(!node||!validTime(node.dataset.wpiOverviewTime))continue;
            const raw=node.dataset.wpiOverviewPercent,percent=raw!==''?Number(raw):null;
            next[key]={percent:percent!==null&&Number.isFinite(percent)&&percent>=0?percent:null,
                label:node.dataset.wpiOverviewLabel||'',scope:node.dataset.wpiOverviewScope||'',time:node.dataset.wpiOverviewTime,timeLabel:node.dataset.wpiOverviewTimeLabel||'—'};
        }
        if(Object.keys(next).length)infrastructureSnapshot=next;
    }
    function rememberRuntime(value){
        if(root.dataset.wpiView!=='runtime'||!root.querySelector('#wpi-php-performance[data-php-nonce]')||
            !value||!Number.isFinite(value.time)||value.time<=0||value.time>253402300799)return;
        runtimeSnapshot={time:value.time,timeLabel:value.timeLabel||'—',hits:Number.isFinite(value.op_hits)&&value.op_hits>=0&&value.op_hits<=100?value.op_hits:null};
    }
    function paintOverview(){
        if(root.dataset.wpiView!=='overview')return;
        const infra=root.querySelector('[data-overview-card="infrastructure"]');
        if(!infra?.hasAttribute('data-overview-native'))infrastructureSnapshot=null;
        if(infra&&infrastructureSnapshot){
            for(const bar of infra.querySelectorAll('[data-overview-resource]')){
                const value=infrastructureSnapshot[bar.dataset.overviewResource];
                if(!value)continue;
                if(value.percent!==null)bar.hidden=false;
                bar.querySelector('[data-overview-value]').textContent=value.label;
                bar.querySelector('[data-overview-scope]').textContent=value.scope+' · '+value.timeLabel;
                bar.querySelector('.wpi-overview-track i').style.inlineSize=(value.percent===null?0:Math.min(100,value.percent))+'%';
                bar.dataset.tone=value.percent===null?'neutral':value.percent>=80?'attention':'information';
            }
        }
        const php=root.querySelector('[data-overview-card="runtime"]');
        if(!php?.hasAttribute('data-overview-native'))runtimeSnapshot=null;
        if(php&&runtimeSnapshot){
            if(runtimeSnapshot.hits!==null)php.querySelector('[data-overview-opcache]').parentElement.hidden=false;
            if(runtimeSnapshot.hits!==null)php.querySelector('[data-overview-opcache]').textContent=new Intl.NumberFormat(undefined,{maximumFractionDigits:1}).format(runtimeSnapshot.hits)+'%';
            else php.querySelector('[data-overview-opcache]').textContent=php.dataset.overviewUnavailable||'Not available';
            php.querySelector('[data-overview-opcache-scope]').textContent=(php.dataset.overviewCacheScope||'Shared cache instance')+' · '+runtimeSnapshot.timeLabel;
        }
    }
    function commit(doc,url,mode){
        const next=doc.querySelector('#wpi-dashboard'),newView=next.dataset.wpiView;
        const oldView=root.dataset.wpiView,scroll=window.scrollY,active=document.activeElement;
        const href=active&&active.closest&&active.closest('a[href]')?.getAttribute('href');
        const label=active?.getAttribute?.('aria-label'),activeId=active?.id;
        const sameSection=oldView===newView&&['wpi_category','wpi_settings_category','wpi_tab','wpi_opt_section','wpi_plugin_page'].every(k=>(url.searchParams.get(k)||(k==='wpi_plugin_page'?'1':null))===(committed.searchParams.get(k)||(k==='wpi_plugin_page'?'1':null)));
        const openDetails=new Set(sameSection?[...root.querySelectorAll('details[open]')].map(e=>e.id||e.querySelector(':scope > summary')?.getAttribute('aria-label')).filter(Boolean):[]);
        const children=[...next.children].filter(e=>!e.matches('.wpi-header,.wpi-footer')).map(e=>document.importNode(e,true));
        const activeLink=next.querySelector('.wpi-header .wpi-nav a[aria-current="page"]');
        const activeNav=activeLink?.getAttribute('href'),activeKey=activeLink?.dataset.wpiNavKey;
        if(!activeNav)throw Error('navigation state');
        rememberInfrastructure();
        if(oldView==='runtime'&&!root.querySelector('#wpi-php-performance[data-php-nonce]:not([data-php-nonce=""])'))runtimeSnapshot=null;
        unmount();
        syncStyles(doc);
        for(const child of [...root.children])if(child!==header&&child!==footer&&child!==status&&child!==loader)child.remove();
        syncNoticePreference(footer,next);
        footer.before(...children);
        for(const e of root.querySelectorAll('details')){
            if(openDetails.has(e.id||e.querySelector(':scope > summary')?.getAttribute('aria-label')))e.open=true;
            else if(sameSection&&e.matches('.wpi-security-group'))e.open=false;
        }
        root.dataset.wpiView=newView;root.dataset.wpiNavNonce=next.dataset.wpiNavNonce;
        const nav=header.querySelector('.wpi-nav'),nextNav=next.querySelector('.wpi-header .wpi-nav');
        const layout=element=>[...element.querySelectorAll('[data-wpi-nav-key]')].map(link=>
            [link.closest('[data-wpi-nav-group]')?.dataset.wpiNavGroup,link.dataset.wpiNavKey,link.getAttribute('href')]);
        if(JSON.stringify(layout(nav))!==JSON.stringify(layout(nextNav))){
            nav.replaceChildren(...[...nextNav.children].map(node=>document.importNode(node,true)));
        }
        let matched=false;
        for(const a of header.querySelectorAll('.wpi-nav a')){
            const current=!matched&&(activeKey?a.dataset.wpiNavKey===activeKey:a.getAttribute('href')===activeNav);
            if(current){a.setAttribute('aria-current','page');matched=true;}else a.removeAttribute('aria-current');
        }
        paintOverview();
        if(mode==='push'&&url.href!==location.href)history.pushState(null,'',url.href);
        if(mode==='replace'&&url.href!==location.href)history.replaceState(null,'',url.href);
        committed=new URL(location.href);
        const link=href&&[...root.querySelectorAll('a[href]')].find(a=>a.getAttribute('href')===href);
        const restored=sameSection&&((activeId&&document.getElementById(activeId))||(label&&[...root.querySelectorAll('[aria-label]')].find(e=>e.getAttribute('aria-label')===label&&e.tagName===active.tagName)));
        if(link){const summary=link.closest('[data-wpi-opt-menu]:not([open])')?.querySelector(':scope > summary');(summary||link).focus({preventScroll:true});}
        else if(restored)restored.focus({preventScroll:true});
        else if(!header.contains(active)&&!footer.contains(active)){
            const heading=children.flatMap(e=>[...(e.matches('h2,h3')?[e]:[]),...e.querySelectorAll('h2,h3')]).find(e=>e.getClientRects().length);
            if(heading){heading.setAttribute('tabindex','-1');heading.focus({preventScroll:true});}
        }
        if(oldView===newView||mode==='pop')window.scrollTo(0,scroll);
        else if(!header.contains(active))header.scrollIntoView({block:'nearest'});
        moving=false;mount();
        // Core may consume a one-use explicit start marker from this URL.
        committed=new URL(location.href);
    }
    function cancelRead(){if(readController)readController.abort();readController=null;sequence++;}
    root.addEventListener('click',async event=>{
        const button=event.target.closest('button[data-discover]');
        if(!button||button.disabled||write||moving)return;
        const status=button.closest('[data-infra-discovery]').querySelector('[role="status"]');
        const url=new URL(button.dataset.discover,location.href);
        if(url.origin!==location.origin||!url.pathname.endsWith('/admin-post.php'))return;
        button.disabled=true;
        const controller=new AbortController();
        const timer=setTimeout(()=>controller.abort(),45000);
        const request=async(mode,token='')=>{
            const body=new URLSearchParams({action:'wpi_infra_sample',wpi_infra_nonce:button.dataset.token,
                wpi_infra_sample:mode,scan_token:token});
            const response=await fetch(url,{method:'POST',credentials:'same-origin',redirect:'error',body,signal:controller.signal});
            if(!response.ok)throw Error();
            const result=await response.json();
            if(!result.success||!result.data)throw Error();
            return result.data;
        };
        try{
            status.textContent='1 of 2 · Checking local sources…';
            const first=await request('scan');
            if(!root.contains(button))return;
            if(first.busy){status.textContent='Scan in progress. Retry in one minute.';return;}
            if(!first.token)throw Error();
            status.textContent='2 of 2 · Confirming availability…';
            const result=await request('confirm',first.token);
            if(result.busy){status.textContent='Scan in progress. Retry in one minute.';return;}
            if(!result.complete)throw Error();
            if(!root.contains(button))return;
            status.textContent='Scan saved. Refresh this page to see the results.';
            // Replace the scan panel only. A navigation would dispose active monitors and history.
            if(!result.panel||!result.states)return;
            const doc=new DOMParser().parseFromString(result.panel,'text/html');
            const next=doc.querySelector('[data-infra-discovery]');
            if(!next||next.querySelector('script,iframe,object,embed,base,link,style,form'))return;
            const old=button.closest('[data-infra-discovery]');
            const panel=document.importNode(next,true);
            const focused=document.activeElement===button||document.activeElement===document.body;
            old.replaceWith(panel);
            for(const bar of root.querySelectorAll('[data-overview-resource]')){
                const gap=result.states[bar.dataset.overviewResource]==='unavailable';
                bar.hidden=gap&&(!bar.dataset.tone||bar.dataset.tone==='neutral');
            }
            const op=root.querySelector('[data-overview-opcache]');
            if(op)op.parentElement.hidden=result.states.opcache==='unavailable'&&runtimeSnapshot?.hits==null;
            for(const gauge of root.querySelectorAll('[data-infra-gauge],.wpi-infra-load-card')){
                const state=result.states[gauge.dataset.infraGauge||'load-average'];
                const missing=gauge.dataset.infraMissing==='1'||(!gauge.dataset.infraGauge&&gauge.classList.contains('is-empty'));
                gauge.hidden=missing&&(state==='unavailable'||state==='provider');
            }
            root.querySelector('#wpi-web-server')?.dispatchEvent(new CustomEvent('wpi:discovery',{detail:result.states}));
            if(focused)panel.querySelector('[role="status"]')?.focus();
        }catch(_){
            status.textContent='Scan could not be confirmed. Refresh and retry in one minute.';
        }finally{
            clearTimeout(timer);
            button.disabled=false;
        }
    });
    async function navigate(url,mode='push'){
        const u=route(url);if(!u||write)return false;
        cancelRead();
        const generation=sequence,controller=new AbortController();readController=controller;
        const timeout=setTimeout(()=>controller.abort(),30000);
        moving=true;busy(true);message('');setLoader(true);
        try{
            const doc=await read(u,controller.signal);
            const loaded=await prepareAssets(doc);
            if(generation!==sequence||write)return false;
            commit(doc,u,mode);message(loaded?'':'Some interactive controls could not load.',loaded?null:u);return true;
        }catch(_){
            if(generation===sequence)message('Could not load this section. Your current view is unchanged.',u);
            return false;
        }finally{
            clearTimeout(timeout);
            if(generation===sequence){readController=null;moving=false;busy(false);setLoader(false);}
        }
    }
    function fields(form,submitter){
        const data=new FormData(form);
        // Preserve the actual submitter, including external form= buttons.
        if(submitter&&submitter.name&&!submitter.disabled)data.append(submitter.name,submitter.value);
        return data;
    }
    async function send(form,url,data,direct){
        if(write)return;
        // The maintenance rows use the existing single explicit POST/GET
        // flow. Local busy text and focus follow only the submitting row.
        const cleanup=data.get('action')==='wpi_database_maintenance'?form.closest('[data-db-cleanup]'):null;
        const health=form.closest('.wpi-health-actions') && data.get('action')==='wpi_run_diagnostics';
        const healthEvent=outcome=>root.dispatchEvent(new CustomEvent('wpi:health-run',{detail:{group:data.get('wpi_group'),outcome}}));
        let healthOutcome='unconfirmed';
        const cleanupId=cleanup?.id;
        const buttons=cleanup?[...cleanup.querySelectorAll('button[type="submit"]')].map(button=>({button,disabled:button.disabled,text:button.textContent})):[];

        cancelRead();write=true;moving=true;busy(true);
        if(cleanup){
            cleanup.setAttribute('aria-busy','true');
            for(const b of buttons){b.button.disabled=true;if(form.contains(b.button))b.button.textContent='Working…';}
        }
        // Only the operation actually submitted is run. Never re-submit after
        // timeout, network failure or an unconfirmed response.
        const controller=new AbortController(),timeout=setTimeout(()=>controller.abort(),180000);
        message('Working…');
        if(health)healthEvent('start');
        try{
            const response=await fetch(url.href,options('POST',data,controller.signal));
            const result=await envelope(response);
            if(queuedPop)return;
            let target,doc;
            if(direct){target=route(url);doc=fragment(result,target);}
            else{target=route(result.location);if(!target)throw Error('destination');doc=await read(target,controller.signal);}
            const loaded=await prepareAssets(doc);
            if(queuedPop)return;
            if(health&&target.searchParams.get('wpi_view')==='health'){
                healthOutcome=target.searchParams.get('wpi_run');
                target.searchParams.delete('wpi_run');
            }
            commit(doc,target,'push');message(loaded?'':'Some interactive controls could not load.',loaded?null:target);

            if(data.get('wpi_settings_action')==='module_transition')root.querySelector('[data-wpi-module-result]')?.focus({preventScroll:true});
            if(cleanupId){
                const row=document.getElementById(cleanupId);
                const notice=root.querySelector('#wpi-db-maintenance > .wpi-notice:not([data-wpi-success])');
                const focus=target.searchParams.get('wpi_db_result')==='preview'&&row?.querySelector('[data-db-maint-review-heading]')||notice||row?.querySelector('[data-db-cleanup-status]');
                if(focus){focus.setAttribute('tabindex','-1');focus.focus({preventScroll:true});focus.scrollIntoView({block:'nearest'});}
            }
        }catch(_){
            message('The result could not be confirmed. Review the current records before retrying; the action will not be repeated automatically.',route(committed));
            if(cleanupId){status.setAttribute('tabindex','-1');status.focus({preventScroll:true});status.scrollIntoView({block:'nearest'});}
        }finally{
            if(cleanup){cleanup.removeAttribute('aria-busy');for(const b of buttons){b.button.disabled=b.disabled;b.button.textContent=b.text;}}
            clearTimeout(timeout);write=false;moving=false;busy(false);
            if(health)healthEvent(queuedPop?'cancel':healthOutcome);
            if(queuedPop){const target=queuedPop;queuedPop=null;navigate(target,'pop');}
        }
    }
    root.addEventListener('error',event=>{
        if(root.dataset.wpiView==='plugins'&&event.target instanceof HTMLImageElement&&event.target.matches('.wpi-plugin-logo img'))event.target.hidden=true;
    },true);
    const copyTimers=new WeakMap();
    root.addEventListener('click',async event=>{
        if(root.dataset.wpiView!=='plugins')return;
        const button=event.target.closest('button[data-wpi-plugin-copy]');
        if(!button||!root.contains(button))return;
        event.preventDefault();
        const value=button.dataset.wpiPluginCopy,status=button.closest('.wpi-plugin-vulnerabilities')?.querySelector('.wpi-plugin-copy-status');
        let copied=false;
        try{if(navigator.clipboard&&navigator.clipboard.writeText){await navigator.clipboard.writeText(value);copied=true;}}catch(_){}
        if(!copied){
            const field=document.createElement('textarea');field.value=value;field.readOnly=true;
            field.style.position='fixed';field.style.insetInlineStart='-9999px';document.body.append(field);
            field.select();try{copied=document.execCommand('copy');}catch(_){}finally{field.remove();button.focus({preventScroll:true});}
        }
        if(status){
            clearTimeout(copyTimers.get(status));copyTimers.delete(status);
            status.textContent=copied?button.dataset.copyOk:button.dataset.copyFailed;
            if(copied)copyTimers.set(status,setTimeout(()=>{if(status.isConnected)status.textContent='';copyTimers.delete(status);},noticeDelay(root)));
        }
    });
    root.addEventListener('click',event=>{
        if(event.defaultPrevented||event.button!==0||event.metaKey||event.ctrlKey||event.shiftKey||event.altKey)return;
        const a=event.target.closest('a[href]');
        if(!a||!root.contains(a)||a.hasAttribute('download')||a.hasAttribute('data-wpi-native')||(a.target&&a.target!=='_self'))return;
        const u=route(a.href);if(!u)return;
        event.preventDefault();
        if(write){message('An operation is in progress.');return;}
        navigate(u);
    });
    // Capture before the specialized form listeners: no second explicit
    // operation can start against a view already being replaced.
    // Security uses the same serialized native POST / authenticated GET completion.
    // Send only the explicitly changed row, using the real action attribute.
    root.addEventListener('change',event=>{
        if(root.dataset.wpiView!=='security')return;
        const input=event.target,form=input.closest('form[data-security-toggle],form[data-security-slug]');
        if(!form||!input.matches('[data-security-confirmed],#wpi-security-slug,[data-security-path]'))return;
        const t=window.wpiSecurityUI||{},info=root.querySelector('[data-security-save-status]');
        const restore=()=>{if(input.hasAttribute('data-security-confirmed'))input.checked=input.dataset.securityConfirmed==='1';else input.value=input.defaultValue;};
        if(write||moving){restore();if(info)info.textContent=t.wait;return;}
        if(!form.reportValidity()){restore();return;}
        const url=postEndpoint(form.getAttribute('action'));
        if(!url){restore();if(info)info.textContent=t.failed;return;}
        if(info)info.textContent=t.saving;
        const id=form.querySelector('[name=wpi_security_id]')?.value;
        const rowStatus=form.querySelector('[data-security-switch-status]')||(id&&document.getElementById('wpi-security-'+id)?.closest('[data-security-toggle]')?.querySelector('[data-security-switch-status]'));
        if(rowStatus)rowStatus.textContent=t.saving;
        const data=fields(form,null);
        if(input.hasAttribute('data-security-confirmed'))data.set('wpi_security_enabled',input.checked?'1':'0');
        send(form,url,data,false).then(()=>{
            // A confirmed fragment replaced this row. If it is still attached,
            // the outcome was uncertain; never silently display an unsaved change.
            if(input.isConnected){restore();if(info)info.textContent=t.failed;if(rowStatus)rowStatus.textContent=t.failed;}
        });
    });
    // Plugin asset preferences use the same change/blur autosave lifecycle as
    // Security. The separate toggle always submits a confirmed stored path.
    function pluginPathSwitch(input){
        return input.closest('.wpi-plugin-custom-path')?.querySelector('[data-wpi-plugin-path-ready]');
    }
    function syncPluginPath(input){
        const toggle=pluginPathSwitch(input);
        if(toggle)toggle.disabled=toggle.dataset.wpiPluginPathReady!=='1'||input.value!==input.defaultValue;
    }
    async function savePluginPath(input,form){
        const notice=form.querySelector('[data-wpi-plugin-path-status]'),t=window.wpiSecurityUI||{};
        const toggle=pluginPathSwitch(input);
        if(input.disabled||input.value===input.defaultValue)return;
        if(write||moving){input.value=input.defaultValue;syncPluginPath(input);if(notice)notice.textContent=t.wait;return;}
        if(!form.reportValidity())return;
        const url=postEndpoint(form.getAttribute('action'));
        if(!url){if(notice)notice.textContent=t.failed;return;}
        const data=fields(form,null);
        input.disabled=true;if(toggle)toggle.disabled=true;
        if(notice)notice.textContent=t.saving;
        await send(form,url,data,false);
        if(input.isConnected){
            // Do not allow activation from an unconfirmed revision.
            input.value=input.defaultValue;input.disabled=true;
            if(toggle)toggle.disabled=true;
            if(notice)notice.textContent=t.failed;
        }
    }
    root.addEventListener('input',event=>{
        if(root.dataset.wpiView==='plugins'&&event.target.matches('[data-wpi-plugin-path-field]'))syncPluginPath(event.target);
    });
    root.addEventListener('change',event=>{
        if(root.dataset.wpiView!=='plugins'||!event.target.matches('[data-wpi-plugin-path-field]'))return;
        const form=event.target.closest('form[data-wpi-plugin-path-save]');
        if(form)savePluginPath(event.target,form);
    });
    root.addEventListener('submit',event=>{
        if(root.dataset.wpiView!=='plugins'||!event.target.matches('form[data-wpi-plugin-path-save]'))return;
        const input=event.target.querySelector('[data-wpi-plugin-path-field]');
        if(input){event.preventDefault();savePluginPath(input,event.target);}
    });
    root.addEventListener('change',event=>{
        if(root.dataset.wpiView!=='report'||!event.target.matches('#wpi-full-report input[name="wpi_sections[]"]'))return;
        const count=root.querySelector('[data-wpi-report-count]');
        if(count)count.textContent=String(root.querySelectorAll('#wpi-full-report input[name="wpi_sections[]"]:checked').length);
    });
    root.addEventListener('submit',event=>{
        if(write||moving){event.preventDefault();event.stopImmediatePropagation();}
    },true);
    root.addEventListener('submit',event=>{
        if(event.defaultPrevented)return; // Specialized module already owns it.
        const form=event.target,submitter=event.submitter;
        if(!(form instanceof HTMLFormElement)||!root.contains(form))return;
        const target=submitter?.getAttribute('formtarget')||form.getAttribute('target');
        if(target&&target!=='_self')return;
        const method=(submitter?.getAttribute('formmethod')||form.getAttribute('method')||'get').toLowerCase();
        const raw=submitter?.getAttribute('formaction')||form.getAttribute('action')||location.href;
        let url;try{url=new URL(raw,location.href);}catch(_){return;}
        const data=fields(form,submitter);
        if([...data.values()].some(value=>typeof value!=='string'))return;
        if(method==='get'){
            if(url.origin!==base.origin||url.pathname!==base.pathname)return;
            url.search=new URLSearchParams(data).toString();url=route(url);if(!url)return;
            event.preventDefault();if(!write)navigate(url);return;
        }
        if(method!=='post')return;
        const direct=route(url);
        if(direct){
            const view=direct.searchParams.get('wpi_view');
            const valid=(view==='frontend'&&data.get('wpi_frontend_action')==='inspect')||
                (view==='site_info'&&data.get('wpi_info_action')==='refresh')||
                (view==='infrastructure'&&['refresh','storage'].includes(data.get('wpi_infra_action')))||
                (view==='settings'&&['save','restore','save_cache','test_redis','test_memcached','save_php_passive','save_privacy'].includes(data.get('wpi_settings_action')))||
                (view==='settings'&&direct.searchParams.get('wpi_settings_category')==='modules'&&data.get('wpi_settings_action')==='module_transition');
            if(!valid)return;
        }else if(!postEndpoint(url)||!actions.has(data.get('action'))||data.get('wpi_async')==='1')return;
        event.preventDefault();
        if(root.dataset.wpiView==='plugins'&&data.get('action')==='wpi_plugin_manage'&&form.hasAttribute('data-wpi-plugin-confirm')){
            if(!window.confirm(form.dataset.wpiPluginConfirm))return;
            data.set('wpi_plugin_confirm','1');
        }
        if(!write)send(form,url,data,!!direct);
    });
    window.addEventListener('popstate',()=>{
        const u=route(location.href);if(!u){location.reload();return;}
        if(write){queuedPop=u;return;}
        navigate(u,'pop');
    });
    window.wpiNavigation={register:(key,factory)=>{if(Object.prototype.hasOwnProperty.call(files,key)&&typeof factory==='function')registry.set(key,factory);},read,rememberRuntime,leaving:()=>moving,
        refresh:()=>{if(!write&&!readController)return navigate(location.href,'replace');return Promise.resolve(false);}};
    // Static conditional scripts execute before DOMContentLoaded. A direct
    // fixture/native page without this layer still runs its original controller.
    if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',mount,{once:true});else mount();
})();


/* POL-04: split parent links / native dropdown disclosures. No additional
 * navigation requests; keyboard and no-JS native links remain available. */
(function(){
    'use strict';
    function init(){
        const menu=document.querySelector('#wpi-dashboard [data-wpi-header-menu]');
        if(!menu)return;
        const header=menu.closest('.wpi-header'),summary=menu.querySelector(':scope > summary'),nav=menu.querySelector(':scope > .wpi-nav');
        if(!header||!summary||!nav)return;
        const current=summary.querySelector('.wpi-nav-current');
        const dropdowns=()=>[...nav.querySelectorAll('.wpi-nav-dropdown')];
        if(!current)return;
        let wide=null;
        function closeDropdown(d,restore){
            if(!d.open)return;
            const focused=d.contains(document.activeElement);
            d.open=false;
            if(restore&&focused)d.querySelector(':scope > summary')?.focus({preventScroll:true});
        }
        function closeAll(restore){for(const d of dropdowns())closeDropdown(d,restore);}
        function closeMenu(){
            if(!menu.open)return;
            const focus=nav.contains(document.activeElement);
            closeAll(false);menu.open=false;
            if(focus)summary.focus({preventScroll:true});
        }
        function fit(){
            const style=getComputedStyle(header),font=parseFloat(getComputedStyle(document.documentElement).fontSize)||16;
            const available=header.clientWidth-parseFloat(style.paddingInlineStart)-parseFloat(style.paddingInlineEnd);
            // The five compact groups fit in 44 rem, including disclosure targets.
            const next=available>=44*font;
            if(next===wide)return;
            wide=next;header.dataset.wpiWide=next?'1':'0';
            closeAll(true);
            if(wide)menu.open=true;
            else closeMenu();
        }
        function sync(){
            const active=nav.querySelector('a[aria-current="page"]');
            if(active)current.textContent=active.querySelector('span')?.textContent||active.textContent;
            for(const group of nav.querySelectorAll('.wpi-nav-group'))group.toggleAttribute('data-wpi-group-active',!!group.querySelector('a[aria-current="page"]'));
            if(wide)closeAll(true);else closeMenu();
        }
        fit();sync();
        if(window.ResizeObserver)new ResizeObserver(fit).observe(header);
        else window.addEventListener('resize',fit,{passive:true});
        if(window.MutationObserver)new MutationObserver(sync).observe(nav,{subtree:true,childList:true,attributes:true,attributeFilter:['aria-current']});
        nav.addEventListener('toggle',event=>{
            const opened=event.target;
            if(opened.matches('.wpi-nav-dropdown')&&opened.open)for(const other of dropdowns())if(other!==opened)closeDropdown(other,false);
        },true);
        menu.addEventListener('keydown',event=>{
            if(event.key!=='Escape')return;
            const opened=event.target.closest('.wpi-nav-dropdown[open]')||dropdowns().find(d=>d.open);
            if(opened){event.preventDefault();closeDropdown(opened,true);opened.querySelector(':scope > summary')?.focus({preventScroll:true});}
            else if(!wide&&menu.open){event.preventDefault();closeMenu();summary.focus({preventScroll:true});}
        });
        document.addEventListener('click',event=>{if(!nav.contains(event.target))closeAll(false);});
        // Close only after successful async navigation (sync), or native navigation.
        // On failed requests the current section and its menu remain usable.
    }
    if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init,{once:true});else init();
})();

/* Only confirmed, server-marked success messages. Warnings, ongoing progress,
 * provider coverage and navigation failures are never timed away. */
(function(){
    'use strict';
    const root=document.getElementById('wpi-dashboard');
    if(!root)return;
    const seen=new WeakSet();
    function arm(){
        for(const notice of root.querySelectorAll('[data-wpi-success]')){
            if(seen.has(notice))continue;
            seen.add(notice);
            const delay=noticeDelay(root);
            if(!window.matchMedia('(prefers-reduced-motion: reduce)').matches)setTimeout(()=>{if(notice.isConnected)notice.classList.add('wpi-notice-fading');},delay-noticeFadeMs);
            setTimeout(()=>{if(notice.isConnected)notice.remove();},delay);
        }
    }
    arm();
    if(window.MutationObserver)new MutationObserver(arm).observe(root,{childList:true,subtree:true});
})();
})();
