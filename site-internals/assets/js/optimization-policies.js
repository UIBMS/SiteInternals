(function(){
    'use strict';
    function init(){
        const form=document.querySelector('#wpi-policy-optimization .wpi-opt-form');if(!form)return;
        const t=window.wpiPolicyUI||{}, page=form.querySelector('#wpi-policy-page'), status=form.querySelector('[data-policy-status]');
        const candidates=[...form.querySelectorAll('[data-policy-candidate]')];
        form.querySelectorAll('[data-policy-js]').forEach(e=>{e.hidden=false;});
        function populate(select,entries,placeholder,keep){
            const old=keep?select.value:'', label=select.selectedOptions[0]?.textContent;select.replaceChildren(new Option(placeholder,''));
            if(old&&label&&!entries.some(e=>e.value===old))select.add(new Option(label,old));
            for(const e of entries)if(typeof e.value==='string'&&typeof e.label==='string')select.add(new Option(e.label,e.value));
            if(old)select.value=old;
        }
        let busy=false,alive=true,controller=null;
        async function request(kind,extra,button){
            if(!alive||busy)return null;busy=true;controller=new AbortController();button.disabled=true;status.textContent=t.working;
            const data=new FormData();data.set('action','wpi_opt_resources');data.set('wpi_opt_resource_nonce',form.dataset.policyNonce);data.set('kind',kind);
            Object.entries(extra).forEach(([key,value])=>data.set(key,value));
            try{const response=await fetch(form.dataset.policyEndpoint,{method:'POST',credentials:'same-origin',cache:'no-store',body:data,signal:controller.signal});
                const json=await response.json();if(!alive)return null;if(!response.ok||!json.success)throw Error(json?.data?.message||t.failed);
                status.textContent='';return json.data;
            }catch(e){if(alive)status.textContent=e instanceof Error?e.message:t.failed;return null;}finally{controller=null;busy=false;button.disabled=false;}
        }
        form.addEventListener('submit',e=>{if(busy){e.preventDefault();status.textContent=t.working;}});
        const search=form.querySelector('[data-policy-search-button]');
        search?.addEventListener('click',async()=>{const rows=await request('pages',{search:form.querySelector('[data-policy-search]').value},search);if(Array.isArray(rows)){populate(page,[{value:'home',label:'Homepage'},...rows],t.selectPage,true);status.textContent=rows.length?t.results:t.none;}});
        function reset(){candidates.forEach(s=>{for(const o of [...s.options])if(!o.selected)o.remove();});}
        page.addEventListener('change',reset);
        const inventory=form.querySelector('[data-policy-inventory]'),tableHost=inventory?.querySelector('[data-policy-table]');
        let inventoryRows=[];
        function drawInventory(){
            if(!inventory||!tableHost)return;
            inventory.hidden=false;
            const query=inventory.querySelector('[data-policy-filter]').value.toLowerCase();
            const section=form.closest('[data-opt-policy-section]')?.dataset.optPolicySection;
            const table=document.createElement('table');table.className='widefat striped';
            const header=table.createTHead().insertRow();
            for(const title of ['Asset','Provider','Loading','Size','Operations']){
                const th=document.createElement('th');th.textContent=title;header.append(th);
            }
            const body=table.createTBody();
            for(const asset of inventoryRows){
                if((section==='javascript'&&asset.kind!=='script')||(section==='css'&&asset.kind!=='stylesheet'))continue;
                if(![asset.name,asset.identifier,asset.signature,asset.fingerprint,asset.kind,asset.source,asset.mode].join(' ').toLowerCase().includes(query))continue;
                const row=body.insertRow();
                const identity=row.insertCell();
                const title=document.createElement('span');title.textContent=asset.name||(asset.kind==='script'?'Unidentified script':'Unidentified stylesheet');identity.append(title);
                const metadata=[asset.identifier&&!title.textContent.includes(asset.identifier)?'ID: '+asset.identifier:'',asset.signature&&!title.textContent.includes(asset.signature)?asset.signature:'',asset.fingerprint?'SHA-256: '+asset.fingerprint:''].filter(Boolean);
                if(metadata.length){const line=document.createElement('div');line.className='wpi-muted';line.textContent=metadata.join(' · ');identity.append(line);}
                for(const value of [asset.source==='inline'?'Inline document':asset.source||'Unknown',asset.mode==='nonstandard-type'?'Data / special type':asset.mode||'Default',Number.isFinite(asset.bytes)?(asset.bytes/1024).toFixed(1)+' KB':'—'])row.insertCell().textContent=value;
                const cell=row.insertCell();
                const relevant=candidates.filter(s=>{const id=s.closest('[data-policy-row]').dataset.policyRow;return (['min_css','unload_css'].includes(id))===(asset.kind==='stylesheet')&&(!['min_css','min_js'].includes(id)||asset.minified);});
                let eligible=false;
                for(const s of relevant){
                    const option=[...s.options].find(o=>o.value===asset.value);if(!option)continue;eligible=true;
                    const label=document.createElement('label'),check=document.createElement('input');check.type='checkbox';check.checked=option.selected;
                    const title=s.closest('[data-policy-row]').querySelector('.wpi-opt-name').textContent;
                    label.append(check,document.createTextNode(title));cell.append(label);
                    check.addEventListener('change',()=>{option.selected=check.checked;s.dispatchEvent(new Event('change',{bubbles:true}));check.checked=option.selected;});
                }
                if(!eligible)cell.textContent=asset.source==='inline'?'Protected inline block':'Protected / unverified';
            }
            if(!body.rows.length){const row=body.insertRow(),cell=row.insertCell();cell.colSpan=5;cell.textContent='No matching assets.';}
            tableHost.replaceChildren(table);
        }
        inventory?.querySelector('[data-policy-filter]').addEventListener('input',drawInventory);
        const discover=form.querySelector('[data-policy-discover]');
        discover?.addEventListener('click',async()=>{if(!page.value){status.textContent=t.selectPage;page.focus();return;}
            const selected=page.value;reset();const rows=await request('policy_assets',{page:selected},discover);if(!rows||page.value!==selected)return;
            for(const s of candidates){const id=s.closest('[data-policy-row]').dataset.policyRow;let list=['min_css','unload_css'].includes(id)?rows.style:rows.script;if(['min_css','min_js'].includes(id)&&Array.isArray(list))list=list.filter(a=>rows.inventory?.some(v=>v.value===a.value&&v.minified));if(Array.isArray(list)){const selected=[...s.selectedOptions].map(o=>({value:o.value,label:o.textContent}));const all=new Map([...selected,...list].map(o=>[o.value,o.label]));s.replaceChildren(...[...all].map(([value,label])=>new Option(label,value,false,selected.some(o=>o.value===value))));}}
            inventoryRows=Array.isArray(rows.inventory)?rows.inventory:[];drawInventory();status.textContent=t.results;
        });
        for(const s of candidates)s.addEventListener('change',()=>{
            const row=s.closest('[data-policy-row]'),field=row.querySelector('input[name^="wpi_policy_value"]');
            const selected=[...s.selectedOptions];
            if(selected.length>6){selected.slice(6).forEach(o=>o.selected=false);}
            const values=[...s.selectedOptions].map(o=>o.value);
            field.value=values.join(';');row.querySelector('[data-policy-details]').textContent=values.join(' · ');
            row.querySelector('[data-policy-label]').textContent=values.length?values.length+' selected assets':t.selectAsset;
            const toggle=row.querySelector('[role="switch"]');if(!values.length)toggle.checked=false;
            form.dispatchEvent(new Event('wpi-opt-change'));drawInventory();
        });
        for(const row of form.querySelectorAll('[data-policy-row]')){const toggle=row.querySelector('[role="switch"]'), details=row.querySelector('details');toggle?.addEventListener('change',()=>{if(toggle.checked&&details)details.open=true;});}
        return ()=>{alive=false;controller?.abort();};
    }
    if(window.wpiNavigation)window.wpiNavigation.register('optPolicy',init);
    else if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init,{once:true});else init();
})();
