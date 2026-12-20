/* Frontend inventory and bounded same-screen content lookup. */
(function(){
    'use strict';
    function inventory(){
        const panel=document.querySelector('#wpi-dashboard[data-wpi-view="frontend"] [data-frontend-inventory]');
        const toolbar=panel?.querySelector('[data-frontend-filters]');
        if(!toolbar)return;
        const rows=[...panel.querySelectorAll('[data-frontend-row]')];
        const body=panel.querySelector('tbody'),search=toolbar.querySelector('[data-frontend-search]');
        const kind=toolbar.querySelector('[data-frontend-type]'),source=toolbar.querySelector('[data-frontend-source]'),sort=toolbar.querySelector('[data-frontend-sort]');
        const expand=toolbar.querySelector('[data-frontend-expand]'),collapse=toolbar.querySelector('[data-frontend-collapse]');
        const empty=panel.querySelector('[data-frontend-empty]'),status=panel.querySelector('[data-frontend-count]'),visible=panel.querySelector('[data-frontend-visible]');
        if(!body||!search||!kind||!source||!sort||!expand||!collapse||!empty||!status||!visible)return;
        const data=rows.map(row=>({row,detail:row.nextElementSibling,button:row.querySelector('[data-frontend-disclosure]'),opened:false,order:Number(row.dataset.order),kind:row.dataset.kind,source:row.dataset.source,
            bytes:row.dataset.bytes===''?null:Number(row.dataset.bytes),duplicate:row.dataset.duplicate==='1',
            text:(row.textContent+' '+row.nextElementSibling?.textContent).toLocaleLowerCase()}));
        if(data.some(item=>!item.button||!item.detail?.matches('[data-frontend-detail]')||item.button.getAttribute('aria-controls')!==item.detail.id))return;
        function disclose(item,open){
            item.opened=open;item.button.setAttribute('aria-expanded',String(open));
            item.detail.hidden=item.row.hidden||!open;
        }
        const clicks=data.map(item=>{
            const click=()=>disclose(item,!item.opened);
            item.button.addEventListener('click',click);item.button.hidden=false;disclose(item,false);
            return ()=>item.button.removeEventListener('click',click);
        });
        const order=(a,b)=>a.order-b.order;
        function applySort(){
            const ordered=data.slice().sort((a,b)=>{
                if(sort.value==='type')return a.kind.localeCompare(b.kind)||order(a,b);
                if(sort.value==='size-asc'||sort.value==='size-desc'){
                    if(a.bytes===null||b.bytes===null)return a.bytes===b.bytes?order(a,b):a.bytes===null?1:-1;
                    return (sort.value==='size-asc'?a.bytes-b.bytes:b.bytes-a.bytes)||order(a,b);
                }
                return order(a,b);
            });
            for(const item of ordered)body.append(item.row,item.detail);
        }
        function applyFilters(){
            const query=search.value.trim().toLocaleLowerCase();
            let matches=0;
            for(const item of data){
                const selected=source.value;
                const sourceMatch=!selected||(selected==='referenced'?item.source!=='inline':selected==='unverified'?item.bytes===null:selected==='duplicate'?item.duplicate:item.source===selected);
                const match=(!kind.value||kind.value===item.kind)&&sourceMatch&&(!query||item.text.includes(query));
                item.row.hidden=!match;item.detail.hidden=!match||!item.opened;
                if(match)matches++;
            }
            visible.textContent=matches.toLocaleString();
            empty.hidden=matches!==0;
            expand.disabled=matches===0;collapse.disabled=matches===0;
        }
        const sortChange=()=>{applySort();applyFilters();};
        const open=()=>data.forEach(item=>{if(!item.row.hidden)disclose(item,true);});
        const close=()=>data.forEach(item=>{if(!item.row.hidden)disclose(item,false);});
        search.addEventListener('input',applyFilters);kind.addEventListener('change',applyFilters);source.addEventListener('change',applyFilters);
        sort.addEventListener('change',sortChange);expand.addEventListener('click',open);collapse.addEventListener('click',close);
        toolbar.hidden=false;status.hidden=false;applyFilters();
        return ()=>{
            clicks.forEach(remove=>remove());
            search.removeEventListener('input',applyFilters);kind.removeEventListener('change',applyFilters);source.removeEventListener('change',applyFilters);
            sort.removeEventListener('change',sortChange);expand.removeEventListener('click',open);collapse.removeEventListener('click',close);
        };
    }
    function combo(){
        const host=document.querySelector('#wpi-dashboard[data-wpi-view="frontend"] [data-frontend-combo]');
        const read=window.wpiNavigation?.read;
        if(!host||typeof read!=='function')return;
        const dropdown=host.querySelector('details'),summary=dropdown?.querySelector('summary'),label=host.querySelector('[data-frontend-current]');
        const form=host.querySelector('[data-frontend-combo-search]'),select=host.querySelector('#wpi-frontend-page'),options=host.querySelector('[data-frontend-combo-options]');
        const search=form?.querySelector('input[type="search"]'),type=form?.querySelector('select'),paging=host.querySelector('[data-frontend-combo-pages]');
        const status=host.querySelector('[data-frontend-combo-status]'),messages=host.querySelector('[data-frontend-combo-messages]')?.dataset,analyze=host.querySelector('#wpi-frontend-analyze');
        if(!dropdown||!summary||!label||!form||!select||!options||!search||!type||!paging||!status||!messages||!analyze)return;
        let timer,controller=null,serial=0,alive=true,chosen=select.value||'home',chosenLabel=select.selectedOptions[0]?.textContent||label.textContent;
        const say=value=>{status.textContent=value;status.hidden=!value;};
        function cancel(){clearTimeout(timer);++serial;controller?.abort();controller=null;}
        function pick(value,text){
            chosen=value;chosenLabel=text;
            select.replaceChildren(new Option(text,value,true,true));label.textContent=text;
            options.querySelectorAll('button[data-value]').forEach(button=>button.setAttribute('aria-pressed',String(button.dataset.value===value)));
            dropdown.open=false;summary.focus({preventScroll:true});
        }
        function draw(source){
            const fragment=document.createDocumentFragment();
            for(const child of source.children){
                const group=child.tagName==='OPTGROUP';
                if(group){const heading=document.createElement('div');heading.className='wpi-frontend-option-group';heading.textContent=child.label;fragment.append(heading);}
                for(const option of group?child.children:[child]){
                    if(option.tagName!=='OPTION'||option.disabled)continue;
                    const button=document.createElement('button');button.type='button';button.dataset.value=option.value;button.textContent=option.textContent;
                    button.setAttribute('aria-pressed',String(option.value===chosen));fragment.append(button);
                }
            }
            options.replaceChildren(fragment);
        }
        draw(select);select.hidden=true;options.hidden=false;label.textContent=chosenLabel;
        function target(){
            const url=new URL(form.getAttribute('action'),location.href);url.search=new URLSearchParams(new FormData(form)).toString();return url;
        }
        async function lookup(url){
            cancel();const token=serial;controller=new AbortController();say(messages.loading);
            try{
                const doc=await read(url,controller.signal);
                if(!alive||!dropdown.open||token!==serial)return;
                const fresh=doc.querySelector('#wpi-frontend-page'),next=doc.querySelector('[data-frontend-combo-pages]');
                if(!fresh||!next)throw Error('picker');
                draw(fresh);
                paging.replaceChildren(...[...next.childNodes].map(node=>document.importNode(node,true)));
                analyze.action=url.href;
                say('');
            }catch(_){if(alive&&token===serial)say(messages.failed);}
            finally{if(token===serial)controller=null;}
        }
        const submit=e=>{e.preventDefault();lookup(target());};
        const changed=()=>{cancel();timer=setTimeout(()=>lookup(target()),350);};
        const clicked=e=>{const button=e.target.closest('button[data-value]');if(button&&options.contains(button))pick(button.dataset.value,button.textContent);};
        const pageClick=e=>{const link=e.target.closest('a[href]');if(link&&paging.contains(link)){e.preventDefault();lookup(new URL(link.href,location.href));}};
        const toggled=()=>{if(dropdown.open){search.focus({preventScroll:true});}else{cancel();say('');}};
        const key=e=>{
            if(e.key==='Escape'&&dropdown.open){e.preventDefault();dropdown.open=false;summary.focus({preventScroll:true});}
            if(e.key==='ArrowDown'&&e.target===search){const first=options.querySelector('button');if(first){e.preventDefault();first.focus();}}
            if(['ArrowDown','ArrowUp'].includes(e.key)&&options.contains(e.target)){
                const buttons=[...options.querySelectorAll('button')],index=buttons.indexOf(e.target),next=buttons[index+(e.key==='ArrowDown'?1:-1)];
                if(next){e.preventDefault();next.focus();}
            }
        };
        const outside=e=>{if(dropdown.open&&!dropdown.contains(e.target)){dropdown.open=false;}};
        form.addEventListener('submit',submit);search.addEventListener('input',changed);type.addEventListener('change',changed);
        options.addEventListener('click',clicked);paging.addEventListener('click',pageClick);dropdown.addEventListener('toggle',toggled);
        dropdown.addEventListener('keydown',key);document.addEventListener('click',outside);
        return ()=>{alive=false;cancel();form.removeEventListener('submit',submit);search.removeEventListener('input',changed);type.removeEventListener('change',changed);options.removeEventListener('click',clicked);paging.removeEventListener('click',pageClick);dropdown.removeEventListener('toggle',toggled);dropdown.removeEventListener('keydown',key);document.removeEventListener('click',outside);};
    }
    function init(){
        const stopCombo=combo(),stopInventory=inventory();
        return ()=>{stopCombo?.();stopInventory?.();};
    }
    if(window.wpiNavigation)window.wpiNavigation.register('frontend',init);
    else init();
})();
