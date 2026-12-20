(function(){
    'use strict';
    function init(){
        const form=document.querySelector('#wpi-core-optimization .wpi-opt-form');
        if(!form)return;
        const t=window.wpiOptUI||{}, page=form.querySelector('#wpi-opt-page'), pageStatus=form.querySelector('[data-opt-page-status]');
        const all=[...form.querySelectorAll('[data-opt-row]')];
        let pending=0,alive=true,frame=null;
        const changed=()=>form.dispatchEvent(new Event('wpi-opt-change'));
        const requests=new Set();
        form.querySelectorAll('[data-opt-js]').forEach(el=>{el.hidden=false;});
        const text=(el,value)=>{if(el)el.textContent=value||'';};
        const status=(row,msg)=>text(row.querySelector('[data-opt-status]'),msg);
        const input=row=>row.querySelector('input[name^="wpi_opt_value"]');
        const name=url=>{try{const u=new URL(url,location.href);return decodeURIComponent(u.pathname.split('/').filter(Boolean).pop()||u.hostname);}catch(_){return url;}};
        const localImage=url=>{try{const u=new URL(url);return u.origin===location.origin&&u.protocol==='https:'&&u.href.startsWith(t.contentRoot||'!')&&/^\/[A-Za-z0-9._/-]+$/.test(u.pathname)&&/\.(jpe?g|png|webp|avif|gif)$/i.test(u.pathname)&&!u.search&&!u.hash?u.href:'';}catch(_){return '';}};
        function update(row,value,label,thumb){
            input(row).value=value||'';
            text(row.querySelector('[data-opt-label]'),label|| (value?name(value):(row.dataset.optRow==='co15'?t.selectFont:(row.querySelector('[data-opt-image]')?t.selectImage:t.selectResource))));
            text(row.querySelector('[data-opt-filename]'),label||(value?name(value):t.noImage));
            const image=row.querySelector('[data-opt-thumb]');
            if(image){const src=localImage(thumb||value);image.hidden=!src;if(src)image.src=src;else image.removeAttribute('src');}
        }
        function options(select,entries,placeholder,keep){
            const current=keep?select.value:'';
            const currentLabel=select.selectedOptions[0]?.textContent;
            select.replaceChildren(new Option(placeholder,''));
            if(current&&currentLabel&&!entries.some(e=>e.value===current))select.add(new Option(currentLabel,current));
            for(const e of entries)if(typeof e.value==='string'&&typeof e.label==='string')select.add(new Option(e.label,e.value));
            if(current)select.value=current;
        }
        async function request(kind,extra,button,target){
            if(!alive||button.disabled)return;
            button.disabled=true;pending++;
            text(target,t.working);
            const body=new FormData();body.set('action','wpi_opt_resources');body.set('wpi_opt_resource_nonce',form.dataset.optNonce);body.set('kind',kind);
            Object.entries(extra).forEach(([key,value])=>body.set(key,value));
            const controller=new AbortController();if(kind!=='upload_font')requests.add(controller);
            try{
                const r=await fetch(form.dataset.optEndpoint,{method:'POST',credentials:'same-origin',body,cache:'no-store',signal:controller.signal});
                const data=await r.json();if(!alive)return null;
                if(!r.ok||!data.success)throw Error(data?.data?.message||t.failed);
                text(target,'');return data.data;
            }catch(e){if(alive)text(target,e instanceof Error?e.message:t.failed);return null;}
            finally{requests.delete(controller);pending--;button.disabled=false;}
        }
        form.addEventListener('submit',e=>{if(pending){e.preventDefault();text(pageStatus,t.wait);}});
        const search=form.querySelector('[data-opt-search]');
        search?.addEventListener('click',async()=>{
            const rows=await request('pages',{search:form.querySelector('[data-opt-page-search]').value},search,pageStatus);
            if(Array.isArray(rows)){options(page,[{value:'home',label:'Homepage'},...rows],t.selectPage,true);text(pageStatus,rows.length?t.results:t.none);}
        });
        const assets=form.querySelector('[data-opt-assets]');
        function resetAssets(){for(const row of all){const select=row.querySelector('[data-opt-detected]');if(select){options(select,[],t.findFirst,false);select.disabled=true;}}}
        page.addEventListener('change',resetAssets);
        assets?.addEventListener('click',async()=>{
            if(!page.value){text(pageStatus,t.selectPage);page.focus();return;}
            const selected=page.value;
            resetAssets();
            const result=await request('assets',{page:selected},assets,pageStatus);
            if(!result||page.value!==selected)return;
            for(const row of all){const select=row.querySelector('[data-opt-detected]');if(!select)continue;
                const values=row.dataset.optRow==='co16'?result.styles:result.origins;
                if(!Array.isArray(values))continue;
                options(select,values.map(v=>({value:v,label:v})),t.selectResource,false);
                select.disabled=!values.length;
            }
            text(pageStatus,t.assetsReady);
        });
        for(const row of all){
            const value=input(row), toggle=row.querySelector('[role="switch"]'), picker=row.querySelector('details');
            if(value.value)update(row,value.value);
            toggle.addEventListener('change',()=>{if(toggle.checked&&!value.value)picker.open=true;});
            value.addEventListener('change',()=>update(row,value.value));
            row.querySelector('[data-opt-clear]')?.addEventListener('click',()=>{update(row,'');toggle.checked=false;const sizes=row.querySelector('[data-opt-sizes]');if(sizes)sizes.hidden=true;changed();});
            const sizes=row.querySelector('[data-opt-image-size]');
            let chosenThumb='';
            sizes?.addEventListener('change',()=>{update(row,sizes.value,name(sizes.value),chosenThumb);changed();});
            for(const button of row.querySelectorAll('[data-opt-image]')){
                button.addEventListener('click',()=>{
                    if(!window.wp?.media){status(row,t.mediaUnavailable);return;}
                    if(!alive)return;
                    if(frame){frame.off('select open');frame.close();frame.remove();}
                    frame=window.wp.media({title:t.selectImage,button:{text:t.useImage},library:{type:'image'},multiple:false});
                    if(button.dataset.optImage==='upload')frame.on('open',()=>{frame.content.mode('upload');});
                    frame.on('select',()=>{
                        if(!alive)return;
                        const selected=frame.state().get('selection').first()?.toJSON();if(!selected)return;
                        const allSizes=selected.sizes||{}, candidates=[];
                        for(const [key,details] of Object.entries(allSizes)){
                            if(details&&localImage(details.url))candidates.push({value:details.url,label:key+(details.width&&details.height?' ('+details.width+' × '+details.height+')':'')});
                        }
                        if(localImage(selected.url)&&!candidates.some(c=>c.value===selected.url))candidates.unshift({value:selected.url,label:t.fullSize});
                        if(!candidates.length){status(row,t.ineligible);return;}
                        chosenThumb=localImage(allSizes.thumbnail?.url)||'';
                        options(sizes,candidates,t.selectResource,false);
                        sizes.value=candidates.some(c=>c.value===selected.url)?selected.url:candidates[0].value;
                        row.querySelector('[data-opt-sizes]').hidden=false;
                        update(row,sizes.value,name(sizes.value),chosenThumb);status(row,'');changed();
                    });
                    frame.open();
                });
            }
            const fontButton=row.querySelector('[data-opt-fonts]'), fontSelect=row.querySelector('[data-opt-font-select]');
            fontButton?.addEventListener('click',async()=>{
                const result=await request('fonts',{},fontButton,row.querySelector('[data-opt-status]'));
                if(Array.isArray(result)){options(fontSelect,result,t.selectResource,false);row.querySelector('[data-opt-font-list]').hidden=false;status(row,result.length?t.results:t.none);}
            });
            fontSelect?.addEventListener('change',()=>{if(fontSelect.value){update(row,fontSelect.value,fontSelect.selectedOptions[0]?.textContent);changed();}});
            const upload=row.querySelector('[data-opt-font-upload]'), file=row.querySelector('[data-opt-font-file]');
            upload?.addEventListener('click',()=>file.click());
            file?.addEventListener('change',async()=>{
                const selected=file.files[0];file.value='';if(!selected)return;
                if(!/\.woff2?$/i.test(selected.name)||selected.size>5*1024*1024){status(row,t.ineligible);return;}
                const result=await request('upload_font',{wpi_font:selected},upload,row.querySelector('[data-opt-status]'));
                if(result?.value){update(row,result.value,result.label);status(row,t.uploaded);changed();}
            });
            const detected=row.querySelector('[data-opt-detected]');
            detected?.addEventListener('change',()=>{if(detected.value){update(row,detected.value);changed();}});
        }
        return ()=>{alive=false;for(const controller of requests)controller.abort();requests.clear();if(frame){frame.off('select open');frame.close();frame.remove();frame=null;}};
    }
    if(window.wpiNavigation)window.wpiNavigation.register('optResources',init);
    else if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init,{once:true});else init();
})();
