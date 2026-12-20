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
        search?.addEventListener('click',async()=>{const rows=await request('pages',{search:form.querySelector('[data-policy-search]').value},search);if(Array.isArray(rows)){populate(page,rows,t.selectPage,true);status.textContent=rows.length?t.results:t.none;}});
        function reset(){candidates.forEach(s=>{populate(s,[],t.findFirst,false);s.disabled=true;});}
        page.addEventListener('change',reset);
        const discover=form.querySelector('[data-policy-discover]');
        discover?.addEventListener('click',async()=>{if(!page.value){status.textContent=t.selectPage;page.focus();return;}
            const selected=page.value;reset();const rows=await request('policy_assets',{page:selected},discover);if(!rows||page.value!==selected)return;
            for(const s of candidates){const id=s.closest('[data-policy-row]').dataset.policyRow;const list=['min_css','unload_css'].includes(id)?rows.style:rows.script;if(Array.isArray(list)){populate(s,list,t.selectAsset,false);s.disabled=!list.length;}}
            status.textContent=t.results;
        });
        for(const s of candidates)s.addEventListener('change',()=>{if(!s.value)return;const [handle,url]=s.value.split('|');if(!handle||!url)return;const row=s.closest('[data-policy-row]');row.querySelector('input[name^="wpi_policy_value"]').value=handle;row.querySelector('input[name^="wpi_policy_source"]').value=url;form.dispatchEvent(new Event('wpi-opt-change'));});
        for(const row of form.querySelectorAll('[data-policy-row]')){const toggle=row.querySelector('[role="switch"]'), details=row.querySelector('details');toggle?.addEventListener('change',()=>{if(toggle.checked&&details)details.open=true;});}
        return ()=>{alive=false;controller?.abort();};
    }
    if(window.wpiNavigation)window.wpiNavigation.register('optPolicy',init);
    else if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init,{once:true});else init();
})();
