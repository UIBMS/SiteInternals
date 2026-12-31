/* POL-03 Option C. Automatic read-only display; passive collection is server-side. */
(function(){
    'use strict';
    function init(){
        const root=document.getElementById('wpi-php-performance'),dashboard=document.getElementById('wpi-dashboard');
        if(!root||!dashboard||!root.dataset.phpNonce||typeof fetch!=='function'||typeof AbortController!=='function')return;
        const $=s=>root.querySelector(s),all=s=>Array.from(root.querySelectorAll(s));
        const workload=$('#wpi-php-workload'),period=$('#wpi-php-period'),svg=$('#wpi-php-chart');
        if(!workload||!period||!svg)return;
        // Keep storage geometry independent of the selected display period.
        const bucketSeconds=Number(root.dataset.bucketSeconds)||300;
        const bucketCount=Number(root.dataset.bucketCount)||12;
        const defaultWindow=Number(root.dataset.windowDefault)||12;
        if(!Number.isSafeInteger(bucketSeconds)||bucketSeconds<1||!Number.isSafeInteger(bucketCount)||bucketCount<1||bucketCount>12)return;
        const windows=Array.from(period.options,o=>Number(o.value)).filter(v=>Number.isSafeInteger(v)&&v>0&&v<=bucketCount);
        if(!windows.includes(defaultWindow))return;
        let endpoint;
        try{endpoint=new URL(root.dataset.reportUrl,location.href);}catch(_){return;}
        if(endpoint.origin!==location.origin||endpoint.username||endpoint.password||endpoint.hash||
            endpoint.pathname!==location.pathname||endpoint.searchParams.get('page')!=='wp-internals'||
            endpoint.searchParams.get('wpi_view')!=='runtime'||[...endpoint.searchParams.keys()].length!==2)return;
        const saved=Number(root.dataset.interval);
        const interval=Number.isSafeInteger(saved)&&saved>=1&&saved<=359999?saved:30;
        const lanes=['frontend','admin','ajax','rest','cron','cli','internals'],metrics=['duration','memory','peak'];
        const el=(tag,txt,cls)=>{const n=document.createElement(tag);if(txt!==undefined)n.textContent=txt;if(cls)n.className=cls;return n;};
        const ns='http://www.w3.org/2000/svg',draw=(tag,attrs,txt)=>{const n=document.createElementNS(ns,tag);Object.entries(attrs).forEach(([k,v])=>n.setAttribute(k,String(v)));if(txt!==undefined)n.textContent=txt;svg.append(n);return n;};
        const set=(s,v)=>{const n=typeof s==='string'?$(s):s;if(n)n.textContent=String(v);};
        const finite=v=>typeof v==='number'&&Number.isFinite(v)&&v>=0;
        const whole=v=>finite(v)&&Number.isSafeInteger(v);
        const fmt=(n,d=0)=>finite(n)?n.toLocaleString(undefined,{maximumFractionDigits:d}):'—';
        const ms=n=>finite(n)?fmt(n/1000,1)+' ms':'—';
        const mib=n=>finite(n)?fmt(n/1048576,1)+' MiB':'—';
        const pct=n=>finite(n)?fmt(n,1)+'%':'—';
        const hhmm=t=>report?.clockLabels?.[t]||runtimeHistory.find(v=>v.time===t)?.clockLabel||'—';
        const fullTime=t=>report?.dateLabels?.[t]||runtimeHistory.find(v=>v.time===t)?.timeLabel||'—';
        const ratio=(n,d)=>finite(n)&&finite(d)&&d>0?n/d*100:null;
        let report=null,runtime=null,runtimeHistory=[],selected='execution',timer=null,request=null,generation=0,disposed=false,stale=false;
        function checkedReport(raw){
            if(!raw||!['ready','disabled','unsupported','unavailable'].includes(raw.state)||![0,1,5,10,100].includes(raw.rate)||
                !whole(raw.now)||raw.now<1||(raw.last_at!==null&&(!whole(raw.last_at)||raw.last_at>raw.now))||
                !Array.isArray(raw.recent)||raw.recent.length>lanes.length*bucketCount||!Array.isArray(raw.records)||raw.records.length>lanes.length)throw Error('report');
            const bucket=Math.floor(raw.now/bucketSeconds),keys=new Set();
            function row(r,historical){
                if(!r||!lanes.includes(r.lane)||!whole(r.n)||r.n<1||r.n>100000||!whole(r.bucket)||!whole(r.last_at)||
                    (historical?(r.bucket!==0||r.n!==1||r.last_at!==0):
                    (r.bucket<bucket-bucketCount+1||r.bucket>bucket||Math.floor(r.last_at/bucketSeconds)!==r.bucket||r.last_at>raw.now)))throw Error('row');
                const key=r.lane+':'+(historical?'history':r.bucket);if(keys.has(key))throw Error('duplicate');keys.add(key);
                if(!Number.isSafeInteger(r.limit)||r.limit< -2||r.limit>68719476736||(historical&&r.limit!==-2))throw Error('limit');
                for(const k of metrics){
                    const d=r[k],max=k==='duration'?86400000000:68719476736;
                    if(!d||!whole(d.min)||!whole(d.max)||d.min>d.max||d.max>max)throw Error('bounds');
                    if(!historical&&(!whole(d.sum)||!whole(d.last)||d.sum<d.min*r.n||d.sum>d.max*r.n||d.last<d.min||d.last>d.max))throw Error('summary');
                }
                if(!historical&&r.memory.last>r.peak.last)throw Error('peak');
                return r;
            }
            return {state:raw.state,rate:raw.rate,now:raw.now,last_at:raw.last_at,lastLabel:typeof raw.last_label==='string'?raw.last_label:'—',clockLabels:raw.clock_labels||{},dateLabels:raw.date_labels||{},recent:raw.recent.map(r=>row(r,false)),records:raw.records.map(r=>row(r,true))};
        }
        function checkedRuntime(raw,prev){
            if(!raw||!finite(raw.time)||raw.time<1)throw Error('runtime');
            const r={time:raw.time,timeLabel:typeof raw.time_label==='string'?raw.time_label:'—',clockLabel:typeof raw.clock_label==='string'?raw.clock_label:'—',fpm_supported:raw.fpm_supported===true,opcache_supported:raw.opcache_supported===true,rate:null};
            for(const k of ['active','idle','total','queue','accepted'])r[k]=whole(raw[k])?raw[k]:null;
            for(const k of ['op_used','op_free','op_wasted','op_total','op_hits'])r[k]=finite(raw[k])?raw[k]:null;
            if(!(whole(r.active)&&whole(r.idle)&&whole(r.total)&&r.total>0&&r.active+r.idle===r.total))r.active=r.idle=r.total=null;
            if(!(finite(r.op_used)&&finite(r.op_wasted)&&finite(r.op_free)&&finite(r.op_total)&&r.op_total>0&&Math.abs(r.op_used+r.op_wasted+r.op_free-r.op_total)<1))r.op_used=r.op_wasted=r.op_free=r.op_total=null;
            if(r.op_hits!==null&&r.op_hits>100)r.op_hits=null;
            r.token=typeof raw.pool_token==='string'&&/^[a-f0-9]{64}$/.test(raw.pool_token)?raw.pool_token:null;
            const elapsed=prev?r.time-prev.time:0;
            r.gap=!!prev&&(elapsed<=0||elapsed>interval*2+5||!r.token||prev.token!==r.token);
            if(prev&&!r.gap&&whole(r.accepted)&&whole(prev.accepted)&&r.accepted>=prev.accepted){
                const rate=(r.accepted-prev.accepted)/elapsed;
                if(finite(rate))r.rate=rate;
            }
            return r;
        }
        function merge(rows){
            const r={n:0,last_at:null,limit:-2};
            for(const k of metrics)r[k]={sum:0,min:null,max:null,last:null};
            for(const s of rows){
                r.n+=s.n;
                const latest=r.last_at===null||s.last_at>=r.last_at;
                for(const k of metrics){
                    const d=r[k],a=s[k];
                    d.sum+=a.sum;d.min=d.min===null?a.min:Math.min(d.min,a.min);
                    d.max=d.max===null?a.max:Math.max(d.max,a.max);
                    if(latest)d.last=a.last;
                }
                if(latest){r.last_at=s.last_at;r.limit=s.limit;}
            }
            return r;
        }
        function mean(r,k){return r.n?r[k].sum/r.n:null;}
        function filtered(){
            const n=windows.includes(Number(period.value))?Number(period.value):defaultWindow;
            const current=Math.floor((report?.now||Date.now()/1000)/bucketSeconds),start=current-n+1;
            const allRows=(report?.recent||[]).filter(r=>r.bucket>=start&&r.bucket<=current);
            const filter=lanes.includes(workload.value)?workload.value:'all';
            const rows=allRows.filter(r=>filter==='all'||r.lane===filter);
            const bins=Array.from({length:n},(_,i)=>({time:(start+i)*bucketSeconds,s:merge(rows.filter(r=>r.bucket===start+i))}));
            return {n,current,rows,allRows,bins,s:merge(rows),filter};
        }
        function ring(key,value,detail,scope,visible){
            const node=$('[data-native-meter="'+key+'"]');
            if(!node)return;
            node.hidden=!visible;
            if(!visible)return;
            const arc=node.querySelector('.ring-value');
            arc.setAttribute('stroke-dasharray',(finite(value)?Math.min(100,value)*2*Math.PI*44/100:0)+' '+(2*Math.PI*44));
            set(node.querySelector('.ring-text'),pct(value));
            set(node.querySelector('.meter-value'),detail);
            set(node.querySelector('[data-native-scope]'),scope);
        }
        function fact(key,v,visible){
            const n=$('[data-native-fact="'+key+'"]');if(!n)return;n.hidden=!visible;
            if(visible)set(n.querySelector('strong'),v);
        }
        function defs(rows){
            const p=$('#wpi-php-selected');p.replaceChildren();
            for(const [label,value] of rows){const d=el('div');d.append(el('dt',label),el('dd',value));p.append(d);}
        }
        function table(headers,rows){
            const head=$('#wpi-php-chart-head'),body=$('#wpi-php-chart-body');head.replaceChildren();body.replaceChildren();
            const tr=el('tr');headers.forEach(h=>{const th=el('th',h);th.scope='col';tr.append(th);});head.append(tr);
            if(!rows.length){const row=el('tr'),cell=el('td','No observations in this window');cell.colSpan=headers.length;row.append(cell);body.append(row);}
            else for(const row of rows){const tr=el('tr');row.forEach((v,i)=>{const cell=el(i===0?'th':'td',v);if(!i)cell.scope='row';tr.append(cell);});body.append(tr);}
        }
        function legend(labels,tones){
            const p=$('#wpi-php-legend');p.replaceChildren();
            labels.forEach((l,i)=>{
                const pill=el('span',undefined,'wpi-php-pill wpi-php-legend-pill');
                const sw=document.createElementNS(ns,'svg');sw.setAttribute('aria-hidden','true');
                if(tones&&tones[i]){
                    sw.setAttribute('width','10');sw.setAttribute('height','10');sw.setAttribute('viewBox','0 0 10 10');
                    const r=document.createElementNS(ns,'rect');r.setAttribute('width','10');r.setAttribute('height','10');r.setAttribute('class','swatch '+tones[i]);
                    sw.append(r);
                }else{
                    sw.setAttribute('width','16');sw.setAttribute('height','4');sw.setAttribute('viewBox','0 0 16 4');
                    const ln=document.createElementNS(ns,'line');ln.setAttribute('x1','0');ln.setAttribute('y1','2');ln.setAttribute('x2','16');ln.setAttribute('y2','2');ln.setAttribute('class','wpi-php-swatch '+(i?'secondary':'primary'));
                    sw.append(ln);
                }
                pill.append(sw,document.createTextNode(' '+l));p.append(pill);
            });
        }
        function niceScale(rawMax){
            const steps=[1,2,5,10,20,25,50,100,200,250,500,1000,2000,2500,5000,10000,25000,50000,100000];
            const target=Math.max(0.4,rawMax)/4;
            if(rawMax<=1){const step=rawMax<=0.4?0.1:0.25;return {step,max:Math.max(step*4,Math.ceil(rawMax/step)*step)};}
            const step=steps.find(s=>s>=target)||Math.pow(10,Math.ceil(Math.log10(target)));
            return {step,max:Math.ceil(rawMax/step)*step};
        }
        function graph(spec){
            svg.replaceChildren();
            legend(spec.labels,spec.bar?['orange']:null);
            const rows=spec.points.filter(p=>p.values.some(finite));
            table(['Time',...spec.labels],rows.map(p=>[fullTime(p.time),...p.values.map(v=>fmt(v,2))]));
            if(!rows.length){draw('text',{x:360,y:132,'text-anchor':'middle',class:'axis'},'Awaiting observations');return;}
            const left=64,right=702,top=18,bottom=228,w=right-left,h=bottom-top;
            const values=rows.flatMap(p=>p.values.filter(finite));
            const rawMax=Math.max(0.1,...values);
            const sc=niceScale(rawMax),max=sc.max,tickCount=Math.max(1,Math.round(max/sc.step));
            const x=i=>left+(spec.points.length>1?i/(spec.points.length-1):.5)*w;
            const y=v=>bottom-v/max*h;
            for(let i=0;i<=tickCount;i++){const value=sc.step*i,at=y(value);draw('line',{x1:left,x2:right,y1:at,y2:at,class:'gridline'});draw('text',{x:left-9,y:at+4,'text-anchor':'end',class:'axis'},fmt(value,sc.step<1?2:0));}
            const labels=[0,Math.floor((spec.points.length-1)/2),spec.points.length-1];
            for(const i of new Set(labels))if(spec.points[i])draw('text',{x:x(i),y:bottom+23,'text-anchor':i===0?'start':i===spec.points.length-1?'end':'middle',class:'axis'},hhmm(spec.points[i].time));
            if(spec.bar){
                const bw=Math.min(34,w/Math.max(1,spec.points.length)*.58);
                spec.points.forEach((p,i)=>{const val=p.values[0];if(finite(val)&&val>0)draw('rect',{x:x(i)-bw/2,y:y(val),width:bw,height:bottom-y(val),class:'bar'});});
            }else{
                for(let j=spec.labels.length-1;j>=0;j--){
                    const cls=j?'line-secondary':'line-primary';let path='',area='',firstX=null,lastX=null;
                    spec.points.forEach((p,i)=>{
                        const v=p.values[j];
                        if(!finite(v)||(p.gap&&spec.pool)){
                            if(j===0&&area&&firstX!==null&&lastX!==null){draw('path',{d:area+' L'+lastX+' '+bottom+' L'+firstX+' '+bottom+' Z',class:'area-primary'});area='';firstX=null;lastX=null;}
                            if(path)draw('path',{d:path,class:cls});path='';
                        }
                        if(!finite(v))return;
                        const px=x(i),py=y(v);
                        if(j===0){if(firstX===null)firstX=px;lastX=px;area+=(area?' L':'M')+px+' '+py;}
                        path+=(path?' L':'M')+px+' '+py;
                    });
                    if(j===0&&area&&firstX!==null&&lastX!==null)draw('path',{d:area+' L'+lastX+' '+bottom+' L'+firstX+' '+bottom+' Z',class:'area-primary'});
                    if(path)draw('path',{d:path,class:cls});
                    spec.points.forEach((p,i)=>{if(finite(p.values[j]))draw('circle',{cx:x(i),cy:y(p.values[j]),r:3.2,class:'dot '+cls});});
                }
            }
        }
        function opGraph(r){
            svg.replaceChildren();
            const occ=ratio(r.op_used+r.op_wasted,r.op_total),wastedPct=ratio(r.op_wasted,r.op_total);
            const high=(finite(occ)&&occ>=80)||(finite(wastedPct)&&wastedPct>=10);
            legend(['Used ('+mib(r.op_used)+')','Wasted ('+mib(r.op_wasted)+')','Free ('+mib(r.op_free)+')'],['used',high?'wasted-high':'wasted','free']);
            const radius=83,c=2*Math.PI*radius,u=r.op_used/r.op_total*c,w=r.op_wasted/r.op_total*c;
            const base={cx:360,cy:125,r:radius};
            draw('circle',{...base,class:'donut-track'});
            draw('circle',{...base,class:'donut-used','stroke-dasharray':u+' '+c,transform:'rotate(-90 360 125)'});
            draw('circle',{...base,class:'donut-waste'+(high?' is-high':''),'stroke-dasharray':w+' '+c,'stroke-dashoffset':-u,transform:'rotate(-90 360 125)'});
            draw('text',{x:360,y:126,'text-anchor':'middle',class:'ring-text'},pct(occ));
            draw('text',{x:360,y:146,'text-anchor':'middle',class:'axis'},'occupied');
            table(['Measurement','Value'],[['Used',mib(r.op_used)],['Free',mib(r.op_free)],['Wasted',mib(r.op_wasted)],['Capacity',mib(r.op_total)],['Hit ratio',pct(r.op_hits)]]);
        }
        function switchTab(name){
            const panels=all('.wpi-php-tab-panel');
            if(!panels.some(p=>p.dataset.phpTab===name))return;
            all('[data-php-subtab]').forEach(b=>b.setAttribute('aria-selected',String(b.dataset.phpSubtab===name)));
            panels.forEach(p=>{if(p.dataset.phpTab===name)p.removeAttribute('data-php-tab-hidden');else p.setAttribute('data-php-tab-hidden','1');});
        }
        function setKPI(key,val,badge,badgeTone,sub,cardTone){
            const card=$('[data-php-kpi="'+key+'"]');if(!card)return;
            if(cardTone)card.dataset.tone=cardTone;
            set(card.querySelector('[data-kpi-value]'),val);
            const b=card.querySelector('[data-kpi-badge]');if(b){b.textContent=badge;b.dataset.tone=badgeTone||'muted';}
            set(card.querySelector('[data-kpi-sub]'),sub);
        }
        function render(){
            const v=filtered(),s=v.s,r=runtime||{},worker=r.total!==null&&whole(r.total),op=finite(r.op_total),queue=whole(r.queue),rate=whole(r.accepted)&&!!r.token;
            const counts={};for(const lane of lanes)counts[lane]=v.allRows.filter(x=>x.lane===lane).reduce((n,x)=>n+x.n,0);
            const total=Object.values(counts).reduce((n,x)=>n+x,0);
            set('#wpi-php-total',report?fmt(total)+' observed':'—');set('#wpi-php-window','Last '+(v.n*bucketSeconds/60)+' minutes · select a measurement');
            all('[data-lane]').forEach(n=>{const count=counts[n.dataset.lane]||0;set(n.querySelector('strong'),report?fmt(count):'—');n.querySelector('i').style.width=(total?count/total*100:0)+'%';});
            const visible={execution:true,memory:true,volume:true,workers:worker,connections:rate,queue,opcache:op};
            if(!visible[selected])selected='execution';
            const values={execution:ms(mean(s,'duration')),memory:mib(mean(s,'memory')),volume:report?fmt(s.n):'—',
                workers:worker?fmt(r.active)+' / '+fmt(r.total):'—',connections:r.rate===null?'Awaiting sample':fmt(r.rate,1),queue:fmt(r.queue),opcache:pct(ratio(r.op_used+r.op_wasted,r.op_total))};
            all('[data-select-metric]').forEach(n=>{const k=n.dataset.selectMetric;n.hidden=!visible[k];n.setAttribute('aria-pressed',String(selected===k));set(n.querySelector('[data-metric-value]'),values[k]);});
            const titles={execution:'Request execution time',memory:'Request memory consumption',volume:'Recorded request volume',workers:'Worker activity',connections:'Connection throughput',queue:'Request queue',opcache:'OPcache memory distribution'};
            set('#wpi-php-chart-title',titles[selected]);set('#wpi-php-chart-value',values[selected]);
            const native=['workers','connections','queue','opcache'].includes(selected);
            set('#wpi-php-chart-scope',native?(selected==='opcache'?'Current cache instance · may include other sites':'FPM pool · current display session, not workload filtered'):'Actual observed workload · five-minute slots');
            if(selected==='execution'||selected==='memory'||selected==='volume'){
                const scale=selected==='execution'?1000:1048576;
                const labels=selected==='execution'?['Average (ms)','Maximum (ms)']:selected==='memory'?['Average (MiB)','Peak (MiB)']:['Recorded samples'];
                const points=v.bins.map(b=>({time:b.time,values:!b.s.n?labels.map(()=>null):
                    selected==='execution'?[mean(b.s,'duration')/scale,b.s.duration.max/scale]:
                    selected==='memory'?[mean(b.s,'memory')/scale,b.s.peak.max/scale]:[b.s.n]}));
                graph({labels,points,bar:selected==='volume'});
                if(selected==='execution')defs([['Average duration',ms(mean(s,'duration'))],['Minimum duration',ms(s.duration.min)],['Maximum duration',ms(s.duration.max)],['Latest observation',ms(s.duration.last)],['Recorded observations',report?fmt(s.n):'—']]);
                else if(selected==='memory')defs([['Average allocation',mib(mean(s,'memory'))],['Lowest allocation',mib(s.memory.min)],['Highest allocation',mib(s.memory.max)],['Highest peak',mib(s.peak.max)],['Latest request memory limit',s.limit===-1?'Unlimited':mib(s.limit)]]);
                else defs([['Recorded observations',report?fmt(s.n):'—'],['Window',v.n*bucketSeconds/60+' minutes'],['Scope',workload.options[workload.selectedIndex]?.textContent||'All workloads'],['Coverage','Observed samples only']]);
            }else if(selected==='opcache'){
                opGraph(r);defs([['Used',mib(r.op_used)],['Wasted',mib(r.op_wasted)],['Free',mib(r.op_free)],['Hit ratio',pct(r.op_hits)],['Cache capacity',mib(r.op_total)]]);
            }else{
                const labels=selected==='workers'?['Active workers','Total workers']:selected==='connections'?['Connections / sec']:['Queued requests'];
                graph({labels,pool:true,bar:selected==='connections',points:runtimeHistory.map(x=>({time:x.time,gap:x.gap,values:selected==='workers'?[x.active,x.total]:selected==='connections'?[x.rate]:[x.queue]}))});
                if(selected==='workers')defs([['Active workers',fmt(r.active)],['Idle workers',fmt(r.idle)],['Existing pool size',fmt(r.total)],['Activity',pct(ratio(r.active,r.total))]]);
                else if(selected==='connections')defs([['Current observed rate',r.rate===null?'Awaiting comparable readings':fmt(r.rate,1)+' / s'],['Scope','FPM pool'],['Method','Comparable counter delta']]);
                else defs([['Queued requests',fmt(r.queue)],['Scope','FPM pool'],['Method','Native snapshot']]);
            }
            const memoryVisible=s.n>0;
            const opOcc=op?ratio(r.op_used+r.op_wasted,r.op_total):null,opWastedPct=op?ratio(r.op_wasted,r.op_total):null;
            const reasons=[];
            if(op&&finite(opOcc)&&opOcc>=80)reasons.push('occupancy ≥80%');
            if(op&&finite(opWastedPct)&&opWastedPct>=10)reasons.push('waste ≥10%');
            const opHigh=reasons.length>0;
            const workerCard=$('[data-php-kpi="workers"]');
            if(workerCard&&runtime)workerCard.hidden=!(worker||r.fpm_supported||queue||rate);
            ring('workers',ratio(r.active,r.total),values.workers+' busy','Existing FPM pool',worker);
            ring('memory',ratio(s.memory.last,s.limit),mib(s.memory.last)+(s.limit===-1?' / unlimited':s.limit>0?' / '+mib(s.limit):''),'Latest observed request',memoryVisible);
            ring('opcache',opOcc,op?mib(r.op_used+r.op_wasted)+' / '+mib(r.op_total):'—','Occupied cache capacity',op);
            const opMeter=$('[data-native-meter="opcache"]');
            const cacheCard=$('[data-php-kpi="opcache"][data-scan-gap]');
            if(cacheCard&&runtime&&op)cacheCard.hidden=false;
            if(opMeter)opMeter.dataset.tone=opHigh?'danger':'orange';
            fact('idle',fmt(r.idle),worker);fact('queue',fmt(r.queue),queue);fact('rate',values.connections,rate);fact('hits',pct(r.op_hits),finite(r.op_hits));fact('limit',s.limit===-1?'Unlimited':mib(s.limit),memoryVisible&&s.limit>=-1);
            // Update Top 4 Priority KPI Cards
            setKPI('performance',values.execution,report?fmt(s.n)+(s.n===1?' sample':' samples'):'Awaiting','orange',mib(mean(s,'memory'))+' avg memory · Last '+(v.n*bucketSeconds/60)+' min','orange');
            setKPI('workers',worker?fmt(r.active)+' / '+fmt(r.total)+' busy':'—',worker?pct(ratio(r.active,r.total))+' pool':'Unavailable',worker&&ratio(r.active,r.total)>=100?'orange':'muted',worker?fmt(r.idle)+' idle · '+(queue?fmt(r.queue)+' queued · ':'')+(r.rate===null?'—':fmt(r.rate,1)+' req/s'):'FPM status unavailable',worker?'orange':'muted');
            setKPI('opcache',op?pct(opOcc):'—',op?(opHigh?'High':pct(opWastedPct)+' wasted'):'Unavailable',opHigh?'danger':(op?'orange':'muted'),op?(opHigh?reasons.join(' + ')+' · ':'')+mib(r.op_used+r.op_wasted)+' / '+mib(r.op_total)+' · '+mib(r.op_wasted)+' wasted'+(finite(r.op_hits)?' · '+pct(r.op_hits)+' hits':'')+' · Possibly shared':'OPcache status unavailable',opHigh?'danger':(op?'orange':'muted'));
            const runtimePanel=$('#wpi-php-native-runtime');runtimePanel.hidden=!(worker||op||queue||rate||finite(r.op_hits)||memoryVisible);
            set('#wpi-php-runtime-at',runtime?runtime.timeLabel+(stale?' · stale':''):'—');
            const records=(report?.records||[]).filter(x=>v.filter==='all'||x.lane===v.filter);
            const body=$('#wpi-php-records');body.replaceChildren();
            for(const [k,label,format] of [['duration','Execution time',ms],['memory','Memory allocation',mib],['peak','Peak memory',mib]]){
                const row=el('tr'),th=el('th',label);th.scope='row';
                row.append(th,el('td',records.length?format(Math.min(...records.map(x=>x[k].min))):'—'),el('td',records.length?format(Math.max(...records.map(x=>x[k].max))):'—'));body.append(row);
            }
            const coverage=[];
            if(report)coverage.push(report.state==='ready'?'Sampling '+report.rate+'% of eligible executions':report.state==='disabled'?'Passive collection disabled in Settings':report.state==='unsupported'?'Passive collection unsupported in this environment':'Statistical storage unavailable');
            if(runtime){
                coverage.push(worker?'FPM workers available':r.fpm_supported?'FPM worker data unavailable':'PHP-FPM status unsupported');
                if(worker||r.fpm_supported){if(!queue)coverage.push('Queue unavailable');if(!rate)coverage.push('Comparable FPM counters unavailable');}
                coverage.push(op?'OPcache available':r.opcache_supported?'OPcache status unavailable':'OPcache status unsupported');
            }
            set('#wpi-php-support',coverage.join('. ')+(coverage.length?'.':'Awaiting capability observations.'));
            set('#wpi-php-coverage',report&&report.rate?report.rate+'% sampling':'Read-only status');
            const statusPill=$('.php-live-status'),statusDot=$('.wpi-php-status-dot');
            if(stale){
                set('#wpi-php-state','Display unavailable · last observations retained');
                if(statusPill)statusPill.dataset.tone='danger';if(statusDot)statusDot.classList.remove('is-active');
            }else if(report){
                const isLive=report.state==='ready'&&report.last_at!==null&&report.now-report.last_at<=bucketSeconds;
                set('#wpi-php-state',report.state==='ready'?(isLive?'Monitoring active':'Awaiting activity'):report.state==='disabled'?'Passive collection disabled':report.state==='unsupported'?'Limited coverage':'Collection unavailable');
                if(statusPill)statusPill.dataset.tone=isLive?'success':(report.state==='ready'?'orange':'muted');
                if(statusDot)statusDot.classList.toggle('is-active',isLive);
            }
            set('#wpi-php-age',report?.last_at!=null?'Last observed request: '+report.lastLabel+(stale?' · stale':''):'No recorded request observation');
        }
        async function bounded(response){
            if(!response.ok||!/^application\/json\b/i.test(response.headers.get('content-type')||''))throw Error('response');
            const limit=131072,size=Number(response.headers.get('content-length')||0);if(size>limit)throw Error('size');
            if(!response.body||!response.body.getReader){const s=await response.text();if(s.length>limit)throw Error('size');return JSON.parse(s);}
            const reader=response.body.getReader(),decoder=new TextDecoder();let length=0,raw='';
            try{for(;;){const part=await reader.read();if(part.done)break;length+=part.value.length;if(length>limit){await reader.cancel();throw Error('size');}raw+=decoder.decode(part.value,{stream:true});}raw+=decoder.decode();}
            finally{reader.releaseLock();}
            return JSON.parse(raw);
        }
        function active(){return !disposed&&!document.hidden&&!window.wpiNavigation?.leaving();}
        function clear(){clearTimeout(timer);timer=null;generation++;if(request)request.abort();}
        async function poll(){
            if(!active()||request)return;
            const own=generation,controller=new AbortController();request=controller;
            const timeout=setTimeout(()=>controller.abort(),10000);
            try{
                const env=await bounded(await fetch(endpoint.href,{method:'GET',credentials:'same-origin',cache:'no-store',redirect:'error',signal:controller.signal,headers:{'X-WPI-PHP-Report':'1','X-WPI-PHP-Nonce':root.dataset.phpNonce,'Accept':'application/json'}}));
                if(env?.success!==true||env.data?.version!==dashboard.dataset.wpiVersion)throw Error('envelope');
                const next=checkedReport(env.data.report),r=checkedRuntime(env.data.runtime,runtimeHistory[runtimeHistory.length-1]);
                if(own!==generation||!active())return;
                if(runtime&&r.time<=runtime.time)runtimeHistory=[];
                report=next;runtime=r;window.wpiNavigation?.rememberRuntime?.(r);runtimeHistory.push(r);runtimeHistory=runtimeHistory.filter(x=>x.time>=r.time-300).slice(-61);stale=false;render();
            }catch(_){if(own===generation&&active()){stale=true;render();}}
            finally{
                clearTimeout(timeout);if(request===controller)request=null;
                if(active()){clearTimeout(timer);timer=setTimeout(poll,(own===generation?(stale?Math.max(5,interval):interval):0)*1000);}
            }
        }
        function visibility(){if(document.hidden)clear();else if(active()&&!request){runtimeHistory=[];poll();}}
        function choose(e){const btn=e.target.closest('[data-select-metric]');if(btn&&!btn.hidden){selected=btn.dataset.selectMetric;render();}}
        function chooseSubtab(e){const btn=e.target.closest('[data-php-subtab]');if(btn)switchTab(btn.dataset.phpSubtab);}
        function chooseKPI(e){
            const card=e.target.closest('[data-php-kpi]');if(!card)return;
            const k=card.dataset.phpKpi;
            if(k==='runtime')switchTab('diagnostics');
            else{switchTab('live');selected=k==='performance'?'execution':k;render();}
        }
        const nav=$('.php-metric-list'),tabBar=$('.wpi-php-subtab-list'),kpiStrip=$('.wpi-php-kpi-strip');
        nav.addEventListener('click',choose);
        if(tabBar)tabBar.addEventListener('click',chooseSubtab);
        if(kpiStrip)kpiStrip.addEventListener('click',chooseKPI);
        workload.addEventListener('change',render);period.addEventListener('change',render);
        document.addEventListener('visibilitychange',visibility);window.addEventListener('pagehide',clear);
        if(active())poll();
        return ()=>{disposed=true;clear();nav.removeEventListener('click',choose);if(tabBar)tabBar.removeEventListener('click',chooseSubtab);if(kpiStrip)kpiStrip.removeEventListener('click',chooseKPI);workload.removeEventListener('change',render);period.removeEventListener('change',render);document.removeEventListener('visibilitychange',visibility);window.removeEventListener('pagehide',clear);runtimeHistory=[];};
    }
    if(window.wpiNavigation)window.wpiNavigation.register('php',init);else init();
})();
