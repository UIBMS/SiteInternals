/* POL-05 upgraded: human-readable units (GiB/KiB/s), exact HH:mm:ss timestamps,
 * compact idle bar, and shared lifecycle hook for database-page.js. */
(function(){
    'use strict';
    function init(){
        if(typeof window.wpiInitDatabasePage==='function')window.wpiInitDatabasePage();
        const root=document.getElementById('wpi-db-monitor'),dashboard=document.getElementById('wpi-dashboard');
        if(!root||!dashboard||!root.dataset.databaseNonce||!window.fetch||!window.AbortController)return;
        const $=s=>root.querySelector(s),buttons=[...root.querySelectorAll('[data-db-metric]')];
        const start=$('[data-db-start]'),stop=$('[data-db-stop]'),toggle=$('[data-db-toggle]'),body=$('[data-db-body]'),bar=$('[data-db-bar]');
        const state=$('[data-db-state]'),svg=$('[data-db-chart]'),dot=$('[data-db-dot]');
        const topDot=dashboard.querySelector('[data-d-top-dot]'),topText=dashboard.querySelector('[data-d-top-text]');
        const endpoint=new URL(root.dataset.endpoint,location.href);
        if(endpoint.origin!==location.origin||!endpoint.pathname.endsWith('/wp-admin/admin.php')||
            endpoint.searchParams.get('page')!=='wp-internals'||endpoint.searchParams.get('wpi_view')!=='database'||
            [...endpoint.searchParams].length!==2||endpoint.hash||endpoint.username||endpoint.password)return;
        const label=$('[data-db-empty]').textContent;
        const ns='http://www.w3.org/2000/svg',int=v=>Number.isSafeInteger(v)&&v>=0;
        const num=v=>typeof v==='number'&&Number.isFinite(v)&&v>=0&&v<=Number.MAX_SAFE_INTEGER;
        const chartSamples=[12,30,60].includes(Number(root.dataset.chartSamples))?Number(root.dataset.chartSamples):60;
        const integerKeys=['questions','slow_queries','threads_connected','threads_running','innodb_buffer_pool_pages_total','innodb_buffer_pool_pages_free','innodb_buffer_pool_read_requests','innodb_buffer_pool_reads','innodb_row_lock_current_waits','innodb_row_lock_waits','created_tmp_tables','created_tmp_disk_tables','aborted_connects','innodb_data_read','innodb_data_written','uptime','uptime_since_flush_status'];
        let timer=null,request=null,enabled=false,disposed=false,generation=0,previous=null,history=[],limits={},selected='latency',nextAt=0;
        function fmtBytes(b){
            if(b<1024)return Math.round(b)+' B';
            if(b<1048576)return (b/1024).toFixed(1)+' KiB';
            if(b<1073741824)return (b/1048576).toFixed(2)+' MiB';
            return (b/1073741824).toFixed(2)+' GiB';
        }
        function fmt(v,unit=''){
            if(!num(v))return '—';
            if(unit==='B')return fmtBytes(v);
            if(unit==='B/s')return fmtBytes(v)+'/s';
            const places=unit==='ms'?3:unit==='%'?1:unit?2:0;
            return new Intl.NumberFormat(undefined,{maximumFractionDigits:places}).format(v)+(unit?' '+unit:'');
        }
        function checked(s){
            if(!s||!['observed','partial','unsupported','unavailable'].includes(s.state)||!num(s.time)||s.time<=0||s.time>253402300799)throw Error('sample');
            const fallbackClock=new Date(s.time*1000).toLocaleTimeString(undefined,{hour12:false});
            const out={state:s.state,time:s.time,timeLabel:typeof s.time_label==='string'?s.time_label:'—',clockLabel:typeof s.clock_label==='string'&&s.clock_label?s.clock_label:fallbackClock,status:{},limits:{}};
            if(num(s.latency_ms))out.latency_ms=s.latency_ms;
            for(const k of integerKeys)if(int(s.status?.[k]))out.status[k]=s.status[k];
            for(const k of ['max_connections','innodb_buffer_pool_size','long_query_time'])if(num(s.limits?.[k]))out.limits[k]=s.limits[k];
            if(typeof s.server_token==='string'&&/^[a-f0-9]{64}$/.test(s.server_token))out.token=s.server_token;
            return out;
        }
        function comparable(a,b){
            if(!a||!a.token||a.token!==b.token)return false;
            const elapsed=b.time-a.time;
            if(elapsed<1||elapsed>60)return false;
            for(const key of ['uptime','uptime_since_flush_status']){
                const x=a.status[key],y=b.status[key];
                if(!int(x)||!int(y)||y<x||Math.abs(y-x-elapsed)>3)return false;
            }
            return true;
        }
        function values(s){
            const r=s.status,p=previous?.status,ok=comparable(previous,s),dt=ok?s.time-previous.time:0;
            const delta=k=>ok&&int(p[k])&&int(r[k])&&r[k]>=p[k]?r[k]-p[k]:null;
            const rate=(k,m=1)=>{const d=delta(k);return d===null?null:d/dt*m;};
            const logical=delta('innodb_buffer_pool_read_requests'),miss=delta('innodb_buffer_pool_reads');
            const total=r.innodb_buffer_pool_pages_total,free=r.innodb_buffer_pool_pages_free;
            return {latency:s.latency_ms??null,activity:rate('questions'),connections:r.threads_connected??null,running:r.threads_running??null,
                slow:rate('slow_queries',60),buffer:int(total)&&total>0&&int(free)&&free<=total?100*(total-free)/total:null,
                hits:logical>0&&miss!==null&&miss<=logical?100*(logical-miss)/logical:null,locks:r.innodb_row_lock_current_waits??null,
                lock_rate:rate('innodb_row_lock_waits',60),temporary:rate('created_tmp_tables',60),disk_temp:rate('created_tmp_disk_tables',60),
                errors:rate('aborted_connects',60),read:rate('innodb_data_read'),write:rate('innodb_data_written')};
        }
        function el(tag,attrs={},text){
            const n=document.createElementNS(ns,tag);
            for(const [k,v] of Object.entries(attrs))n.setAttribute(k,String(v));
            if(text!==undefined)n.textContent=text;return n;
        }
        function clock(t){return history.find(row=>row.time===t)?.clockLabel||'—';}
        function setLiveDots(on){
            if(dot){dot.dataset.tone=on?'success':'muted';dot.classList.toggle('wpi-d-pulse',on);}
            if(topDot){topDot.dataset.tone=on?'success':'muted';topDot.classList.toggle('wpi-d-pulse',on);}
            if(topText)topText.textContent=on?'Live':'Off';
        }
        function render(){
            const btn=buttons.find(b=>b.dataset.dbMetric===selected),unit=btn.dataset.unit;
            const last=history[history.length-1],v=last?.values[selected]??null;
            for(const b of buttons){
                b.setAttribute('aria-pressed',String(b===btn));
                b.querySelector('[data-db-value]').textContent=fmt(last?.values[b.dataset.dbMetric],b.dataset.unit);
            }
            const titleEl=btn.querySelector('.wpi-d-tile-top span:first-child')||btn.querySelector('span');
            $('[data-db-title]').textContent=titleEl?titleEl.textContent:'';
            $('[data-db-scope]').textContent=btn.dataset.scope;
            $('[data-db-current]').textContent=fmt(v,unit);
            $('[data-db-explanation]').textContent=btn.dataset.explanation;
            const valid=history.map(x=>x.values[selected]).filter(num);
            $('[data-db-min]').textContent=fmt(valid.length?Math.min(...valid):null,unit);
            $('[data-db-max]').textContent=fmt(valid.length?Math.max(...valid):null,unit);
            $('[data-db-count]').textContent=String(valid.length);
            for(const n of root.querySelectorAll('[data-db-limit]')){
                const k=n.dataset.dbLimit;
                n.textContent=fmt(limits[k],k==='innodb_buffer_pool_size'?'B':k==='long_query_time'?'s':'');
            }
            svg.replaceChildren();
            if(!valid.length)svg.append(el('text',{x:320,y:112,'text-anchor':'middle',fill:'#666'},label));
            else{
                const top=Math.max(unit==='%'?100:0.001,...valid)*1.12,first=history[0].time,end=Math.max(first+1,last.time);
                for(let i=0;i<=4;i++){
                    const y=16+i*45;
                    svg.append(el('line',{x1:80,y1:y,x2:628,y2:y,stroke:'#e4e4e7'}),el('text',{x:74,y:y+4,'text-anchor':'end',fill:'#666','font-size':'11'},new Intl.NumberFormat(undefined,{notation:'compact',maximumFractionDigits:2}).format(top*(1-i/4))));
                }
                let segment=[],lastTime=null;
                const flush=()=>{if(segment.length>1)svg.append(el('polyline',{points:segment.map(a=>a.join(',')).join(' '),class:'wpi-db-line'}));segment=[];};
                for(const row of history){
                    const value=row.values[selected];
                    if(!num(value)){flush();lastTime=null;continue;}
                    if(lastTime!==null&&(row.time-lastTime>30||row.time<=lastTime))flush();
                    const x=80+548*(row.time-first)/(end-first),y=196-180*value/top;
                    segment.push([x,y]);svg.append(el('circle',{cx:x,cy:y,r:3,class:'wpi-db-dot'}));lastTime=row.time;
                }
                flush();
                svg.append(el('text',{x:80,y:218,fill:'#666','font-size':'11'},clock(first)),el('text',{x:628,y:218,'text-anchor':'end',fill:'#666','font-size':'11'},clock(last.time)));
            }
            const rows=$('[data-db-rows]');rows.replaceChildren();
            for(const row of [...history].reverse()){
                const tr=document.createElement('tr');
                const td1=document.createElement('td');td1.className='wpi-d-mono';td1.textContent=row.clockLabel;
                const td2=document.createElement('td');td2.className='wpi-d-mono wpi-d-num';td2.textContent=fmt(row.values[selected],unit);
                tr.append(td1,td2);rows.append(tr);
            }
        }
        function status(key,time){
            time=time||history[history.length-1]?.time;
            state.textContent=state.dataset[key]+(time?' · '+(history.find(row=>row.time===time)?.clockLabel||'—'):'');
        }
        function controls(){start.disabled=enabled||!!request;stop.disabled=!enabled;}
        function active(){return enabled&&!disposed&&!document.hidden&&!window.wpiNavigation?.leaving()&&root.isConnected;}
        function halt(key){
            enabled=false;generation++;clearTimeout(timer);timer=null;previous=null;
            if(request)request.abort();status(key);controls();setLiveDots(false);
        }
        async function bounded(response){
            if(!response.ok||!/^application\/json\b/i.test(response.headers.get('content-type')||''))throw Error('response');
            const max=32768;if(Number(response.headers.get('content-length')||0)>max)throw Error('size');
            const text=await response.text();if(text.length>max)throw Error('size');
            return JSON.parse(text);
        }
        function schedule(){
            clearTimeout(timer);timer=null;
            if(!enabled||disposed||document.hidden||request||!root.isConnected)return;
            timer=setTimeout(poll,Math.max(0,nextAt-performance.now(),window.wpiNavigation?.leaving()?1000:0));
        }
        async function poll(){
            timer=null;if(!active()){schedule();return;}if(request)return;
            const own=generation,controller=new AbortController();request=controller;controls();
            const timeout=setTimeout(()=>controller.abort(),10000);
            nextAt=performance.now()+10000;
            try{
                const env=await bounded(await fetch(endpoint.href,{method:'POST',credentials:'same-origin',cache:'no-store',redirect:'error',signal:controller.signal,headers:{'X-WPI-Database-Observation':'1','X-WPI-Database-Nonce':root.dataset.databaseNonce,'Accept':'application/json'}}));
                if(env?.success!==true||env.data?.version!==dashboard.dataset.wpiVersion)throw Error('envelope');
                const s=checked(env.data.sample);
                if(own!==generation||!active())return;
                if(s.state==='unsupported'||s.state==='unavailable'){halt(s.state);return;}
                if(previous&&s.time<=previous.time){history=[];previous=null;}
                history.push({time:s.time,timeLabel:s.timeLabel,clockLabel:s.clockLabel,values:values(s)});
                history=history.filter(x=>x.time>=s.time-600).slice(-chartSamples);
                limits=s.limits;previous=s;render();status(s.state,s.time);
            }catch(_){if(own===generation&&active())halt('unavailable');}
            finally{clearTimeout(timeout);if(request===controller)request=null;controls();schedule();}
        }
        function begin(){
            if(enabled||request||disposed)return;
            if(body)body.hidden=false;
            if(bar)bar.classList.remove('is-off');
            if(toggle){toggle.hidden=false;toggle.textContent='Collapse';}
            enabled=true;previous=null;history=[];limits={};render();status('running');controls();setLiveDots(true);schedule();
        }
        function stopClick(){halt('stopped');}
        function toggleClick(){if(!body)return;body.hidden=!body.hidden;if(bar)bar.classList.toggle('is-off',body.hidden);toggle.textContent=body.hidden?'Expand':'Collapse';}
        function visibility(){
            if(!enabled)return;
            if(document.hidden){generation++;clearTimeout(timer);timer=null;previous=null;if(request)request.abort();status('paused');}
            else{status('running');schedule();}
        }
        function leave(){halt('stopped');}
        function choose(e){const btn=e.target.closest('[data-db-metric]');if(btn&&root.contains(btn)){selected=btn.dataset.dbMetric;render();}}
        for(const b of buttons)b.disabled=false;
        start.addEventListener('click',begin);stop.addEventListener('click',stopClick);
        if(toggle)toggle.addEventListener('click',toggleClick);
        $('.wpi-db-metrics').addEventListener('click',choose);
        document.addEventListener('visibilitychange',visibility);window.addEventListener('pagehide',leave);
        render();
        return ()=>{disposed=true;halt('stopped');start.removeEventListener('click',begin);stop.removeEventListener('click',stopClick);if(toggle)toggle.removeEventListener('click',toggleClick);$('.wpi-db-metrics').removeEventListener('click',choose);document.removeEventListener('visibilitychange',visibility);window.removeEventListener('pagehide',leave);history=[];limits=[];};
    }
    if(window.wpiNavigation)window.wpiNavigation.register('database',init);else init();
})();
