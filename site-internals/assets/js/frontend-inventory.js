/* UI-032: local, bounded inventory interactions; no requests or storage. */
(function(){
    'use strict';
    function init(){
        const panel=document.querySelector('#wpi-dashboard[data-wpi-view="frontend"] [data-frontend-inventory]');
        const toolbar=panel?.querySelector('[data-frontend-filters]');
        if(!toolbar)return;
        const rows=[...panel.querySelectorAll('[data-frontend-row]')];
        const body=panel.querySelector('tbody'),search=toolbar.querySelector('[data-frontend-search]');
        const kind=toolbar.querySelector('[data-frontend-type]'),source=toolbar.querySelector('[data-frontend-source]'),sort=toolbar.querySelector('[data-frontend-sort]');
        const expand=toolbar.querySelector('[data-frontend-expand]'),collapse=toolbar.querySelector('[data-frontend-collapse]');
        const empty=panel.querySelector('[data-frontend-empty]'),status=panel.querySelector('[data-frontend-count]'),visible=panel.querySelector('[data-frontend-visible]');
        if(!body||!search||!kind||!source||!sort||!expand||!collapse||!empty||!status||!visible)return;
        const data=rows.map(row=>({row,order:Number(row.dataset.order),kind:row.dataset.kind,source:row.dataset.source,
            bytes:row.dataset.bytes===''?null:Number(row.dataset.bytes),duplicate:row.dataset.duplicate==='1',
            text:row.textContent.toLocaleLowerCase(),details:row.querySelector('details')}));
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
            for(const item of ordered)body.appendChild(item.row);
        }
        function applyFilters(){
            const query=search.value.trim().toLocaleLowerCase();
            let matches=0;
            for(const item of data){
                const selected=source.value;
                const sourceMatch=!selected||(selected==='referenced'?item.source!=='inline':selected==='unverified'?item.bytes===null:selected==='duplicate'?item.duplicate:item.source===selected);
                const match=(!kind.value||kind.value===item.kind)&&sourceMatch&&(!query||item.text.includes(query));
                item.row.hidden=!match;
                if(match)matches++;
            }
            visible.textContent=matches.toLocaleString();
            empty.hidden=matches!==0;
            expand.disabled=matches===0;collapse.disabled=matches===0;
        }
        const sortChange=()=>{applySort();applyFilters();};
        const open=()=>data.forEach(item=>{if(!item.row.hidden&&item.details)item.details.open=true;});
        const close=()=>data.forEach(item=>{if(!item.row.hidden&&item.details)item.details.open=false;});
        search.addEventListener('input',applyFilters);kind.addEventListener('change',applyFilters);source.addEventListener('change',applyFilters);
        sort.addEventListener('change',sortChange);expand.addEventListener('click',open);collapse.addEventListener('click',close);
        toolbar.hidden=false;status.hidden=false;applyFilters();
        return ()=>{
            search.removeEventListener('input',applyFilters);kind.removeEventListener('change',applyFilters);source.removeEventListener('change',applyFilters);
            sort.removeEventListener('change',sortChange);expand.removeEventListener('click',open);collapse.removeEventListener('click',close);
        };
    }
    if(window.wpiNavigation)window.wpiNavigation.register('frontend',init);
    else init();
})();
