/* PCI-05: explicit, transient per-plugin inspection; delegated events survive native fragment navigation.
 * No source execution, remote API, auto-start, unsafe replay, browser persistence or HTML from findings. */
(function(){
    'use strict';
    if(!window.fetch)return;
    const t=window.wpiInspectorUI||{};
    const state=new WeakMap(),sizes=new Set([5,10,20,50]);
    const active=new Map(),exporting=new WeakSet();
    const runKey=panel=>panel.dataset.file+'\n'+panel.dataset.version;
    const recoverable=new Set(['network','gateway','busy','storage_retry','storage_report_io']);
    const retryDelay=attempt=>Math.min(15000,500*Math.pow(2,Math.min(5,attempt)));
    const delay=ms=>new Promise(resolve=>setTimeout(resolve,ms));
    const q=(p,selector)=>p.querySelector(selector);
    const dialogs=new WeakMap();
    function modalStatus(panel,message,appendLog=true){
        const d=dialogs.get(panel);if(!d||!d.running)return;
        d.last=message;d.status.textContent=message;
        if(!appendLog||d.lastLog===message)return;
        d.lastLog=message;
        const follow=d.log.scrollHeight-d.log.scrollTop-d.log.clientHeight<48;
        const line=document.createElement('div'),time=document.createElement('time'),copy=document.createElement('span');
        time.textContent=new Date().toLocaleTimeString();copy.textContent=message;line.append(time,copy);d.log.append(line);
        // Only the visible activity history is bounded; findings and scan work are not.
        while(d.log.childElementCount>1000)d.log.firstElementChild.remove();
        if(follow)d.log.scrollTop=d.log.scrollHeight;
    }
    function openModal(panel){
        const dialog=q(panel,'[data-wpi-inspect-dialog]');if(!dialog||typeof dialog.showModal!=='function')return;
        const d={dialog,log:q(dialog,'[data-wpi-inspect-log]'),status:q(dialog,'[data-wpi-inspect-dialog-status]'),meter:q(dialog,'[data-wpi-inspect-meter]'),counts:q(dialog,'[data-wpi-inspect-dialog-counts]'),control:q(dialog,'[data-wpi-inspect-minimize]'),running:true,last:'',lastLog:'',stage:'',hint:q(dialog,'[data-wpi-inspect-dialog-hint]'),reportFallbackLogged:false,lastMilestoneAt:0,lastMilestoneBucket:-1,startedAt:Date.now()};
        d.log.replaceChildren();d.meter.hidden=false;d.meter.removeAttribute('value');d.counts.textContent='';d.control.textContent=t.dialog_minimize||'Minimize';
        if(d.hint)d.hint.hidden=false;
        dialog.oncancel=event=>event.preventDefault();
        try{dialog.showModal();dialogs.set(panel,d);}catch(_){dialogs.delete(panel);}
    }
    function modalProgress(panel,j){
        const d=dialogs.get(panel);if(!d)return;
        if(j.phase==='scan'&&j.dirs_pending===0&&j.php_discovered>0){d.meter.value=Math.min(100,100*(j.php_files+(j.skipped||0))/j.php_discovered);}
        else d.meter.removeAttribute('value');
        d.counts.textContent=(t.dialog_counts||'%1$s PHP files evaluated · %2$s observations').replace('%1$s',String(j.php_files)).replace('%2$s',String(j.errors+j.warnings));
        const stage=j.phase==='scan'?(j.dirs_pending===0?'analyzing':'discovering'):j.phase;
        if(stage!==d.stage){
            d.stage=stage;
            if(['analyzing','discovering'].includes(stage)&&t[stage])modalStatus(panel,t[stage]);
        }
    }
    function finishModal(panel){
        const d=dialogs.get(panel);if(!d)return;
        d.running=false;d.meter.removeAttribute('value');d.meter.hidden=true;d.control.textContent=t.dialog_close||'Close';
        if(d.hint)d.hint.hidden=true;
        const reopen=q(panel,'[data-wpi-inspect-progress]');if(reopen)reopen.hidden=true;
    }
    const set=(p,selector,value)=>{const el=q(p,selector);if(el)el.textContent=String(value);if(selector==='[data-wpi-inspect-status]')modalStatus(p,String(value));};
    const messages={};
    for(const code of ['unavailable','limited','unsupported','stale','busy','expired','failed','reset_pending','network','gateway','invalid_response','nonce','restricted','invalid','storage_retry','storage_database','storage_schema','storage_session','storage_report','storage_report_path','storage_report_lost','storage_report_io','storage_report_data','storage_report_budget','storage_rating','storage_permission','storage_cursor','inspection_internal'])messages[code]=t[code]||t.failed||'Inspection unavailable.';
    function endpoint(panel){
        const url=new URL(panel.dataset.endpoint,location.href);
        if(url.origin!==location.origin||!url.pathname.endsWith('/admin-post.php')||url.username||url.password||url.search||url.hash)throw Error('failed');
        return url;
    }
    async function request(panel,operation,token,nonce,extra={}){
        const body=new URLSearchParams({
            action:'wpi_plugin_inspect',wpi_inspect_operation:operation,wpi_plugin_file:panel.dataset.file,
            wpi_plugin_version:panel.dataset.version,wpi_inspect_profile:panel.dataset.profile,
            wpi_inspect_token:token||'',wpi_inspect_nonce:nonce,...extra
        });
        const url=endpoint(panel);
        let response,text;
        try{
            response=await fetch(url,{method:'POST',credentials:'same-origin',cache:'no-store',redirect:'manual',
                headers:{'Accept':'application/json'},body});
            if(response.type==='opaqueredirect'||(response.status>=300&&response.status<400))throw Error('nonce');
            text=await response.text();
        }catch(error){throw Error(error.message==='nonce'?'nonce':'network');}
        if(text.length>2200000)throw Error('limited');
        let packet;
        try{packet=JSON.parse(text);}catch(_){
            if([429,502,503,504].includes(response.status))throw Error('gateway');
            if(response.status===401||response.status===403)throw Error('restricted');
            throw Error('invalid_response');
        }
        if(!packet||typeof packet.data!=='object'||!packet.data)throw Error('invalid_response');
        if(!response.ok||packet.success!==true){
            const detail=packet.data.reason||packet.data.code;
            throw Error(Object.prototype.hasOwnProperty.call(messages,detail)?detail:'failed');
        }
        return packet.data;
    }
    const categoryIcons={security:'shield',wordpress:'wordpress',performance:'performance',maintainability:'admin-tools',conventions:'editor-code',compatibility:'admin-plugins',php_validation:'code-standards'};
    const filterLabel=key=>key==='all'?t.all:key==='error'?t.errors:key==='warning'?t.warnings:
        key.startsWith('category_')?(t.categories||{})[key.slice(9)]:key.startsWith('status_')?(t.statuses||{})[key.slice(7)]:(t.levels||{})[key.slice(9)];
    const filterTotal=(r,key)=>key==='all'?r.errors+r.warnings:key==='error'?r.errors:key==='warning'?r.warnings:(r.filter_counts||{})[key];
    const validFilter=key=>['all','error','warning'].includes(key)||typeof filterLabel(key)==='string';
    const matches=(f,key)=>key==='all'||f.type===key||key==='category_'+f.category||key==='status_'+f.status||key==='severity_'+f.level;
    function ruleExplanation(finding){
        const book=t.explanations;
        if(!book||!finding)return '';
        const code=typeof finding.code==='string'?finding.code:'';
        if(book.exact&&Object.prototype.hasOwnProperty.call(book.exact,code))return book.exact[code];
        if(book.prefixes){
            let best='',text='';
            for(const prefix of Object.keys(book.prefixes)){
                if(code.indexOf(prefix)===0&&prefix.length>best.length){best=prefix;text=book.prefixes[prefix];}
            }
            if(text)return text;
        }
        if(book.categories&&finding.category&&Object.prototype.hasOwnProperty.call(book.categories,finding.category))return book.categories[finding.category];
        return '';
    }
    const validFinding=f=>f&&['error','warning'].includes(f.type)&&typeof f.message==='string'&&typeof f.file==='string'&&typeof f.code==='string'&&
        (!f.status||(Object.prototype.hasOwnProperty.call(t.statuses||{},f.status)&&Object.prototype.hasOwnProperty.call(t.levels||{},f.level)&&Object.prototype.hasOwnProperty.call(t.categories||{},f.category)&&Array.isArray(f.evidence)));
    // Source is untrusted text. Build the excerpt using text nodes only.
    function sourceViewer(panel,s,f,key,evidence,where,code){
        const el=(tag,cls,text='')=>{
            const node=document.createElement(tag);node.className=cls;node.textContent=text;return node;
        };
        const viewer=el('details','wpi-source'),title=el('summary','',t.source_view);
        title.append(el('span','',t.source_line+' '+f.line+(f.column?' · '+t.source_column+' '+f.column:'')));
        const content=el('div','wpi-source-body');
        viewer.append(title,content);evidence.append(viewer);
        const jump=el('button','wpi-source-link');jump.type='button';jump.append(code);
        jump.title=t.source_view+' · '+code.title;
        jump.onclick=()=>{evidence.open=true;viewer.open=true;title.focus();};
        where.append(jump);
        let pending=false,loaded=false;
        viewer.addEventListener('toggle',async()=>{
            if(!viewer.open||pending||loaded)return;
            pending=true;content.textContent=t.source_load;
            try{
                const data=await request(panel,'source',s.token,key,{wpi_source_path:f.file,wpi_source_line:String(f.line)});
                if(!viewer.isConnected||state.get(panel)!==s)return;
                const {start,lines}=data;
                if(!Number.isInteger(start)||start<1||start>f.line||!Array.isArray(lines)||lines.length>16||
                    !lines.every(x=>typeof x==='string'&&x.length<=4096)||f.line-start>=lines.length)throw Error();
                const bar=el('div','wpi-source-bar'),wrap=el('button','',t.source_wrap),copy=el('button','',t.source_copy);
                wrap.type=copy.type='button';wrap.setAttribute('aria-pressed','true');
                const box=el('div','wpi-source-lines');box.tabIndex=0;
                wrap.onclick=()=>wrap.setAttribute('aria-pressed',String(!box.classList.toggle('nowrap')));
                copy.onclick=async()=>{
                    try{await navigator.clipboard.writeText(lines.join('\n'));copy.textContent=t.source_done;}
                    catch(_){copy.textContent=t.source_fail;}
                    setTimeout(()=>{copy.textContent=t.source_copy;},1700);
                };
                bar.append(el('span','',t.source_current),wrap,copy);
                lines.forEach((text,i)=>{
                    const hit=start+i===f.line,row=el('div',hit?'is-target':''),line=el('span','wpi-source-text');
                    const number=el('span','wpi-source-number',String(start+i));number.setAttribute('aria-hidden','true');
                    let col=1;
                    const chunks=text.match(/\/\/.*|'(?:\\.|[^'\\])*'|"(?:\\.|[^"\\])*"|\$?\w+|\s+|./gu)||[];
                    for(const word of chunks){
                        const begin=col;
                        for(const char of word)col+=char==='\t'?4:1;
                        const kind=word.startsWith('//')?'comment':/^['"]/.test(word)?'string':word.startsWith('$')?'variable':
                            /^(function|public|private|static|return|array|null|true|false|if|fn|self|\d+)$/.test(word)?'keyword':'';
                        const focus=hit&&begin<=f.column&&f.column<col;
                        line.append(el(focus?'mark':'span',kind,word));
                    }
                    row.append(number,line);box.append(row);
                });
                content.replaceChildren(bar,box);loaded=true;
            }catch(_){content.textContent=t.source_error;}
            finally{pending=false;}
        });
    }
    function renderPage(panel){
        const s=state.get(panel);if(!s)return;
        const paged=s.report.paged===true;
        const list=paged?s.report.findings:s.filter==='all'?s.report.findings:s.report.findings.filter(f=>matches(f,s.filter));
        const total=paged?s.report.total:list.length;
        const pages=Math.max(1,Math.ceil(total/s.size));
        s.page=Math.min(pages,Math.max(1,s.page));
        const first=(s.page-1)*s.size,visible=paged?list:list.slice(first,first+s.size);
        const rows=q(panel,'[data-wpi-inspect-rows]');
        rows.replaceChildren();
        const fragment=document.createDocumentFragment();
        for(const finding of visible){
            const row=document.createElement('tr');row.setAttribute('role','row');
            const severity=document.createElement('td'),pill=document.createElement('span');severity.setAttribute('role','cell');
            pill.className='wpi-plugin-severity';
            if(finding.status){
                const category=document.createElement('span'),icon=document.createElement('span'),name=document.createElement('span'),status=document.createElement('span');
                category.className='wpi-inspect-category';category.dataset.category=finding.category;
                icon.className='dashicons dashicons-'+(categoryIcons[finding.category]||'info');icon.setAttribute('aria-hidden','true');
                name.textContent=t.categories[finding.category];category.append(icon,name);severity.append(category);
                pill.dataset.tone=finding.level==='critical'||finding.level==='high'?'danger':finding.level==='moderate'?'warning':'neutral';
                pill.textContent=t.levels[finding.level];
                status.className='wpi-plugin-severity';status.dataset.tone=finding.status==='exception'?'success':finding.status==='review'?'warning':'neutral';
                status.textContent=t.statuses[finding.status];severity.append(pill,status);
            }else{
                pill.dataset.tone=finding.type==='error'?'danger':'warning';pill.textContent=finding.type==='error'?t.error:t.warning;severity.append(pill);
            }
            row.append(severity);
            const desc=document.createElement('td'),message=document.createElement('strong'),source=document.createElement('small');
            const location=finding.file+(finding.line?':'+finding.line:'')+(finding.column?':'+finding.column:'');
            desc.setAttribute('role','cell');message.textContent=finding.message;
            const profiles=Array.isArray(finding.profiles)?finding.profiles.map(p=>p==='wpcs'?'WPCS':p==='plugin_check'?'Plugin Check':p==='uibms'?'UIBMS':'').filter(Boolean):[];
            const explainText=ruleExplanation(finding);
            source.className='wpi-inspect-rule-code';
            source.textContent=finding.code+(profiles.length?' · '+profiles.join(' / '):'');
            desc.append(message);
            if(explainText){const explain=document.createElement('small');explain.className='wpi-inspect-explain';explain.textContent=explainText;desc.append(explain);}
            if(finding.status){
                const hasNote=typeof finding.justification==='string'&&finding.justification.length>0;
                const hideBasis=(hasNote&&finding.basis==='documented_review')||(finding.basis==='context_required'&&finding.category==='conventions');
                if(!hideBasis){
                    const basisText=(t.basis||{})[finding.basis]||'';
                    if(basisText){const basis=document.createElement('small');basis.className='wpi-inspect-basis';basis.textContent=basisText;desc.append(basis);}
                }
                const details=document.createElement('details'),summary=document.createElement('summary');
                summary.textContent=hasNote?(t.raw_with_note||'Original scanner evidence · Developer note'):(t.raw||'Original scanner evidence');
                details.append(summary);
                if(hasNote){
                    const note=document.createElement('small');note.className='wpi-inspect-justification';
                    const noteLabel=document.createElement('strong');noteLabel.textContent=(t.developer_note||'Developer note (phpcs:ignore — unverified):')+' ';
                    note.append(noteLabel,document.createTextNode('"'+finding.justification+'"'));
                    details.append(note);
                }
                details.append(source);
                const path=document.createElement('small');path.textContent=(t.file_path||'Relative file path')+': '+location;details.append(path);
                for(const e of finding.evidence){const line=document.createElement('small');line.textContent=e.profiles.join(' / ')+' · '+e.type+' · '+e.severity+' · '+e.column+(e.code&&e.code!==finding.code?' · '+e.code:'')+(e.message&&e.message!==finding.message?' · '+e.message:'');details.append(line);}
                desc.append(details);
            }else{
                desc.append(source);
            }row.append(desc);
            const where=document.createElement('td'),code=document.createElement('code');
            where.setAttribute('role','cell');code.textContent=finding.file.split(/[\\/]/).pop()+(finding.line?':'+finding.line:'')+(finding.column?':'+finding.column:'');
            code.title=location;
            const key=s.sourceKeys?.[finding.file+':'+finding.line];
            if(key&&finding.status)sourceViewer(panel,s,finding,key,q(desc,'details'),where,code);
            else where.append(code);
            row.append(where);fragment.append(row);
        }
        if(!visible.length){const row=document.createElement('tr'),empty=document.createElement('td');row.setAttribute('role','row');empty.setAttribute('role','cell');empty.colSpan=3;empty.textContent=t.empty;row.append(empty);fragment.append(row);}
        rows.append(fragment);
        const buttons=panel.querySelectorAll('[data-wpi-inspect-filter]');
        for(const b of buttons){
            const key=b.dataset.wpiInspectFilter, count=filterTotal(s.report,key);
            b.textContent=(filterLabel(key)||key)+' ('+(Number.isInteger(count)?count:0)+')';
            b.setAttribute('aria-pressed',String(key===s.filter));
        }
        const classFilter=q(panel,'[data-wpi-inspect-class-filter]');
        if(classFilter){
            classFilter.value=/^(category|severity)_/.test(s.filter)?s.filter:'all';
            for(const option of classFilter.options)if(option.value!=='all'){const count=filterTotal(s.report,option.value);option.textContent=filterLabel(option.value)+' ('+(Number.isInteger(count)?count:0)+')';}
        }
        const range=total?t.range.replace('%1$s',String(first+1)).replace('%2$s',String(first+visible.length)).replace('%3$s',String(total)):t.zero;
        set(panel,'[data-wpi-inspect-range]',range);
        q(panel,'[data-wpi-inspect-page="-1"]').disabled=s.page<=1;
        q(panel,'[data-wpi-inspect-page="1"]').disabled=s.page>=pages;
    }
    const cursorKey=(filter,size,page)=>filter+'|'+size+'|'+page;
    const validCursor=value=>typeof value==='string'&&/^[0-9]{1,14}\.[0-9]{1,14}\.[a-f0-9]{64}$/.test(value);
    function rememberCursor(s,r){
        if(!validCursor(r.next_cursor))return;
        if(s.cursors.size>=256)s.cursors.delete(s.cursors.keys().next().value);
        s.cursors.set(cursorKey(r.filter,r.size,r.page+1),r.next_cursor);
    }
    function updateRatedSummary(group,score){
        const previous=Number(group.dataset.pluginScore);
        if(!Number.isInteger(previous)||previous===score)return;
        group.dataset.pluginScore=String(score);
        const summary=group.closest('#wpi-plugin-management')?.querySelector('[data-wpi-score-sum]');
        const countLabel=summary&&q(summary,'[data-wpi-rated-count]'),average=summary&&q(summary,'[data-wpi-average-score]');
        if(!countLabel||!average)return;
        // Start from the server's totals, which include plugins outside this page.
        const count=Number(countLabel.textContent)+Number(score>=0)-Number(previous>=0);
        const sum=Number(summary.dataset.wpiScoreSum)+Math.max(0,score)-Math.max(0,previous);
        summary.dataset.wpiScoreSum=String(sum);
        countLabel.textContent=String(count);
        set(average,'span',count?String(Math.round(sum/count)):'—');
        q(average,'small').hidden=!count;
    }
    function renderReport(panel,data,nonces){
        const r=data.report,j=data.job,withoutDetails=r&&r.report_available===false;
        if(!r||!j||j.file!==panel.dataset.file||j.version!==panel.dataset.version||j.profile!==panel.dataset.profile||
            !Array.isArray(r.findings)||!Array.isArray(r.not_evaluated)||
            !Number.isSafeInteger(r.php_files)||r.php_files<0||!Number.isSafeInteger(r.errors)||r.errors<0||!Number.isSafeInteger(r.warnings)||r.warnings<0||
            (r.paged===true?(!Number.isSafeInteger(r.total)||r.total<0||r.findings.length!==(withoutDetails?0:Math.min(r.size,r.total))||!sizes.has(r.size)||r.page!==1||r.filter!=='all'||r.total!==r.errors+r.warnings||!nonces||typeof nonces.page!=='string'):(r.findings.length>2000||r.errors+r.warnings!==r.findings.length)))throw Error('failed');
        if(withoutDetails&&(j.report_available!==false||r.paged!==true||!r.assessment))throw Error('failed');
        for(const f of r.findings)if(!validFinding(f))throw Error('failed');
        const size=Number(q(panel,'[data-wpi-inspect-size]').value);
        if(!r.paged&&!sizes.has(size))throw Error('failed');
        const current={sourceKeys:data.source_keys||{},report:r,filter:'all',page:1,size:r.paged?r.size:size,token:j.token,generation:j.generation,nonces,loading:false,cursors:new Map()};
        rememberCursor(current,r);state.set(panel,current);
        const saved=q(panel,'[data-wpi-inspect-saved]');if(saved)saved.hidden=r.retained!==true;
        const quality=q(panel,'[data-wpi-quality]'),a=r.assessment,d=r.display;
        const summary=q(panel,'[data-wpi-summary-export]');if(summary&&a){summary.dataset.summary=JSON.stringify(a);summary.hidden=false;}
        const partial=q(panel,'[data-wpi-inspect-partial]');if(partial){partial.hidden=!r.report_partial;partial.textContent=r.report_partial?(t.partial_report||'Partial report: %1$s / %2$s observations').replace('%1$s',String(r.errors+r.warnings)).replace('%2$s',String(r.observed_total))+(r.report_fault==='storage_report_budget'?' '+messages.storage_report_budget:r.report_fault&&Object.prototype.hasOwnProperty.call(messages,r.report_fault)?' '+(t.report_fault_detail||'Report storage reason: %s.').replace('%s',r.report_fault):''):'';}
        if(quality&&a&&d){
            const grade=['A+','A','B','C','D','E','F'].includes(d.grade)?d.grade:'';
            const gradeBox=q(quality,'[data-quality-grade]');
            if(gradeBox){gradeBox.dataset.grade=grade;gradeBox.textContent=grade||'—';}
            set(quality,'[data-quality-overall]',d.score_text||'—');
            set(quality,'[data-quality-rating-status]',d.rating_status||'');
            set(quality,'[data-quality-stamp]',d.stamp);
            set(quality,'[data-quality-validation]',d.validation||'');
            if(typeof d.validation_ok==='boolean')q(quality,'[data-quality-validation]')?.classList.toggle('wpi-p-qok',d.validation_ok);
            set(quality,'[data-quality-coverage]',d.coverage||'');
            set(quality,'[data-quality-files]',d.files_text??'');
            set(quality,'[data-quality-file-cov]',d.file_coverage_text??'');
            set(quality,'[data-quality-php-range]',d.php_range??'');
            set(quality,'[data-quality-checked]',d.checked_text??'');
            for(const copy of panel.querySelectorAll('[data-wpi-inspection-empty-copy]'))copy.hidden=true;
            const previous=q(quality,'[data-quality-legacy]');if(previous)previous.hidden=true;
            set(quality,'[data-quality-notice]',d.notice);
            q(quality,'[data-quality-notice]').hidden=!d.notice;
            for(const line of quality.querySelectorAll('[data-quality-key]')){
                const score=a.marks[line.dataset.qualityKey],meter=q(line,'meter');
                const rated=Number.isInteger(score)&&score>=0&&score<=100;
                meter.hidden=!rated;meter.value=rated?score:0;
                set(line,'strong',rated?score+'/100':(t.quality_na||'N/A'));
            }
            const vendorRow=q(quality,'[data-quality-vendor]');
            if(vendorRow&&d.vendor){
                const vMeter=q(vendorRow,'meter'),vRated=Number.isInteger(d.vendor.mark)&&d.vendor.mark>=0&&d.vendor.mark<=100;
                if(vMeter){vMeter.hidden=!vRated;vMeter.value=vRated?d.vendor.mark:0;}
                set(vendorRow,'[data-quality-vendor-score]',d.vendor.label||'');
                set(vendorRow,'[data-quality-vendor-note]',d.vendor.note||'');
            }
            const group=panel.closest('.wpi-plugin-group');
            if(group){
                const badge=q(group,'[data-quality-compact-grade]'),score=q(group,'[data-quality-compact-score]');
                if(badge){badge.dataset.grade=grade;badge.textContent=grade;badge.hidden=!grade;}
                if(score){score.textContent=d.score_text||'';score.hidden=!d.score_text;}
                set(group,'[data-quality-compact-status]',d.rating_status||'');
                if(typeof d.findings_label==='string')set(group,'[data-wpi-tab="findings"]',d.findings_label);
                const oldScore=group.dataset.pluginScore;
                updateRatedSummary(group,grade&&Number.isInteger(a.score)?a.score:-1);
                if(group.dataset.pluginScore!==oldScore)group.dispatchEvent(new CustomEvent('wpi:scorechange',{bubbles:true}));
            }
            quality.hidden=false;
        }
        set(panel,'[data-wpi-inspect-identity]',t.version+' '+j.version);
        set(panel,'[data-wpi-inspect-source]',j.profile==='native'?(t.native_source||'Native WordPress standards'):(t.official_source||'WordPress Coding Standards · Plugin Check (static)'));
        const staticDone=r.paged===true&&!r.skipped&&!r.unsafe&&!r.truncated;
        
        const pill=q(panel,'[data-wpi-inspect-summary]');
        // The classified schema is stable across model versions; do not treat newer
        // justified exceptions as unresolved merely because a model number changed.
        const validCounts=c=>c&&Number.isSafeInteger(c.status_confirmed)&&c.status_confirmed>=0&&
            Number.isSafeInteger(c.status_review)&&c.status_review>=0;
        const classified=a&&(validCounts(a.counts)?a.counts:validCounts(r.filter_counts)?r.filter_counts:null);
        if(classified){
            const confirmed=classified.status_confirmed,review=classified.status_review;
            pill.textContent=confirmed?t.confirmed_findings:review?t.review:t.no_confirmed;
            pill.dataset.tone=confirmed||review?'warning':'neutral';
            const counts=(t.counts||'%1$s observations · %2$s duplicates · %3$s documented')
                .replace('%1$s',String(r.observed_total??r.errors+r.warnings)).replace('%2$s',String(a.duplicates)).replace('%3$s',String(a.documented));
            set(panel,'[data-wpi-inspect-counts]',counts);
        }else{
            pill.textContent=r.errors+r.warnings?t.review:(r.complete||staticDone?t.clear:t.incomplete);
            pill.dataset.tone=r.errors+r.warnings||(!r.complete&&!staticDone)?'warning':'success';
        }
        const coverage=q(panel,'[data-wpi-inspect-coverage]');
        const contextModel=r.assessment&&Object.prototype.hasOwnProperty.call(r.assessment,'limited_families');
        const scope=contextModel?(withoutDetails?t.static_scope_context_summary:t.static_scope_context):(withoutDetails?(t.static_scope_summary||t.static_scope):t.static_scope);
        coverage.textContent=[r.truncated?t.truncated:'',r.not_evaluated.length?(r.paged===true?scope:t.omitted+' '+r.not_evaluated.join(', ')):'',(r.skipped||r.unsafe)&&t.skipped?t.skipped.replace('%1$s',String(r.skipped||0)).replace('%2$s',String(r.unsafe||0)):''].filter(Boolean).join(' ');
        coverage.hidden=!coverage.textContent;
        for(const section of panel.querySelectorAll('[data-wpi-inspect-detail]'))section.hidden=withoutDetails;
        const unavailable=q(panel,'[data-wpi-inspect-report-unavailable]');
        if(unavailable){unavailable.hidden=!withoutDetails;if(withoutDetails&&r.report_fault)unavailable.textContent=(t.report_unavailable_complete||'Detailed report unavailable')+' ('+r.report_fault+'). '+(t.assessment_export_note||'Export assessment remains available.');}
        if(!withoutDetails)renderPage(panel);
        else q(panel,'[data-wpi-inspect-rows]').replaceChildren();
        const exportSelect=q(panel,'[data-wpi-inspect-export-format]'),exportButton=q(panel,'[data-wpi-inspect-export]');
        if(exportSelect&&exportButton){const jsonl=q(exportSelect,'[value="jsonl"]');if(jsonl)jsonl.hidden=r.retained!==true||typeof nonces.download!=='string';exportSelect.value='';exportSelect.disabled=withoutDetails;exportButton.disabled=true;set(panel,'[data-wpi-inspect-export-status]','');}
        q(panel,'[data-wpi-inspect-results]').hidden=false;
    }
    async function changePage(panel,filter,page,size){
        const s=state.get(panel);if(!s||s.loading||s.report.report_available===false)return;
        if(!s.report.paged){s.filter=filter;s.page=page;s.size=size;renderPage(panel);return;}
        s.loading=true;
        const previous=q(panel,'[data-wpi-inspect-page="-1"]'),next=q(panel,'[data-wpi-inspect-page="1"]');
        previous.disabled=true;next.disabled=true;
        try{
            const data=await request(panel,'page',s.token,s.nonces.page,{wpi_inspect_filter:filter,wpi_inspect_page:String(Math.max(1,page)),wpi_inspect_size:String(size),wpi_inspect_cursor:s.cursors.get(cursorKey(filter,size,page))||''});
            if(!panel.isConnected||state.get(panel)!==s)return;
            const r=data.report,j=data.job;
            if(data.code==='incomplete'&&j&&j.token===s.token&&j.generation===s.generation&&r&&r.report_available===false&&
                r.errors===s.report.errors&&r.warnings===s.report.warnings&&r.php_files===s.report.php_files){
                renderReport(panel,data,data.nonces||s.nonces);
                set(panel,'[data-wpi-inspect-status]',(r.skipped||r.unsafe?t.report_unavailable_partial:t.report_unavailable_complete)||t.static_complete);return;
            }
            if(data.code!=='incomplete'||!j||j.token!==s.token||j.file!==panel.dataset.file||j.version!==panel.dataset.version||j.profile!==panel.dataset.profile||
                !r||r.paged!==true||r.errors!==s.report.errors||r.warnings!==s.report.warnings||r.php_files!==s.report.php_files||r.filter!==filter||r.size!==size||
                !Number.isSafeInteger(r.page)||r.page<1||!Number.isSafeInteger(r.total)||r.total!==filterTotal(r,filter)||JSON.stringify(r.filter_counts||{})!==JSON.stringify(s.report.filter_counts||{})||
                !Array.isArray(r.findings)||r.findings.length!==Math.min(size,Math.max(0,r.total-(r.page-1)*size)))throw Error('failed');
            for(const f of r.findings)if(!validFinding(f))throw Error('failed');
            s.sourceKeys=data.source_keys||{};s.report=r;s.filter=filter;s.page=r.page;s.size=size;rememberCursor(s,r);
            q(panel,'[data-wpi-inspect-size]').value=String(size);renderPage(panel);
        }catch(_){if(panel.isConnected&&state.get(panel)===s){q(panel,'[data-wpi-inspect-size]').value=String(s.size);renderPage(panel);set(panel,'[data-wpi-inspect-status]',t.page_failed||t.failed);}}
        finally{s.loading=false;}
    }
    // Export only the completed, authorized result already held by this panel.
    // Native reports are read in existing bounded pages; no scan or new endpoint.
    const exportFormats={csv:'text/csv;charset=utf-8',json:'application/json;charset=utf-8',markdown:'text/markdown;charset=utf-8',html:'text/html;charset=utf-8'};
    const exportLimit=64*1024*1024; // Browser download safety limit, not a scan cap.
    function csvCell(value){
        let s=String(value??'');
        // Spreadsheet formula injection protection, including leading whitespace.
        if(/^[\s\uFEFF]*[=+\-@]/.test(s)||/^[\t\r\n]/.test(s))s="'"+s;
        return '"'+s.replace(/"/g,'""')+'"';
    }
    function mdCell(value){
        return String(value??'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;')
            .replace(/[\\|*_\x60\[\]#!~]/g,ch=>'\\'+ch).replace(/[\r\n]+/g,' ');
    }
    function exportFinding(f){
        if(!f||!['error','warning'].includes(f.type)||typeof f.message!=='string'||typeof f.file!=='string'||typeof f.code!=='string'||
            !Number.isSafeInteger(f.line)||f.line<0||!Number.isSafeInteger(f.column)||f.column<0)throw Error('failed');
        return {category:f.category||'',level:f.level||'',status:f.status||'',documented:f.documented===true,basis:f.basis||'',type:f.type,code:f.code,message:f.message,file:f.file,line:f.line,column:f.column,
            evidence:Array.isArray(f.evidence)?f.evidence:[],
            profiles:Array.isArray(f.profiles)?f.profiles.filter(p=>p==='wpcs'||p==='plugin_check'||p==='uibms'):[]};
    }
    function downloadJsonl(panel,s){
        if(!s||s.report.retained!==true||typeof s.nonces.download!=='string')return;
        const form=document.createElement('form');form.method='POST';form.action=endpoint(panel).href;form.target='_blank';form.rel='noopener';form.hidden=true;
        const fields={action:'wpi_plugin_inspect',wpi_inspect_operation:'download',wpi_plugin_file:panel.dataset.file,wpi_plugin_version:panel.dataset.version,wpi_inspect_profile:panel.dataset.profile,wpi_inspect_token:s.token,wpi_inspect_nonce:s.nonces.download};
        for(const [name,value] of Object.entries(fields)){const input=document.createElement('input');input.type='hidden';input.name=name;input.value=value;form.append(input);}
        document.body.append(form);try{form.submit();}finally{form.remove();}
    }
    async function exportReport(panel,button){
        const s=state.get(panel),select=q(panel,'[data-wpi-inspect-export-format]');
        const format=select&&select.value;
        if(format==='jsonl'&&s&&!s.loading&&!active.has(runKey(panel))&&!exporting.has(panel)){downloadJsonl(panel,s);return;}
        if(!s||s.report.report_available===false||!Object.prototype.hasOwnProperty.call(exportFormats,format)||s.loading||active.has(runKey(panel))||exporting.has(panel))return;
        const r=s.report,total=r.errors+r.warnings;
        const meta={plugin:panel.dataset.file,version:panel.dataset.version,profile:panel.dataset.profile,
            complete:r.complete===true,truncated:r.truncated===true,report_partial:r.report_partial===true,observed_total:r.observed_total??total,php_files:r.php_files,errors:r.errors,warnings:r.warnings,
            skipped:r.skipped||0,unsafe:r.unsafe||0,not_evaluated:r.not_evaluated.slice()};
        if(r.assessment){
            const a=r.assessment;
            Object.assign(meta,{quality_model:a.model,assessed_at:new Date(a.time*1000).toISOString(),
                php_version:a.php,php_runtime:a.php_runtime??'',rated_category_weight:a.rated_weight??'',source_fingerprint:a.fingerprint,standards_bundle:a.bundle,
                grade:a.grade,score:a.score??'',security_review:a.review,unresolved:a.unknown,parser_rejections:a.syntax,
                provisional:a.provisional??'',score_is_upper_bound:a.score_is_upper_bound??'',critical_security_review:a.critical_review??false,review_deductions:a.review_deductions||{},publishable:a.publishable??'',inspection_coverage:a.coverage??'',file_coverage:a.file_coverage??'',coverage_families:a.families||[],evaluated_families:a.evaluated_families||[],
                raw_profile_observations:a.raw_findings??'',duplicates_consolidated:a.duplicates??'',documented_observations:a.documented??'',rating_cap:a.cap??'',finding_counts:a.counts||{},
                limited_families:a.limited_families||{},file_omissions:a.omissions||{},declared_php_minimum:a.php_minimum??'',selected_php_maximum:a.php_maximum??'',declared_wordpress_minimum:a.wp_minimum??''});
            for(const [key,value] of Object.entries(a.marks))meta['quality_'+key]=value??'';
        }
        const controls=Array.from(panel.querySelectorAll('[data-wpi-inspect-start],[data-wpi-inspect-size],[data-wpi-inspect-filter],[data-wpi-inspect-class-filter],[data-wpi-inspect-page],[data-wpi-inspect-export-format],[data-wpi-inspect-export]'));
        const disabled=controls.map(el=>el.disabled);
        s.loading=true;exporting.add(panel);controls.forEach(el=>{el.disabled=true;});
        const status='[data-wpi-inspect-export-status]';
        set(panel,status,t.exporting);
        const parts=[];let bytes=0,count=0,errors=0;
        function append(value){
            const part=new Blob([value]);bytes+=part.size;
            if(bytes>exportLimit)throw Error('export_large');
            parts.push(part);
        }
        const metadataColumns=Object.keys(meta);
        const exportValue=v=>typeof v==='object'&&v!==null?JSON.stringify(v):v;
        const metadataValues=metadataColumns.map(k=>exportValue(meta[k]));
        const findingColumns=['category','level','status','documented','basis','type','code','message','file','line','column','profiles','evidence'];
        const htmlCell=v=>String(v??'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;');
        const csvLine=a=>a.map(csvCell).join(',')+'\r\n';
        function addRows(rows){
            let chunk='';
            for(const raw of rows){
                const f=exportFinding(raw);
                if(f.type==='error')++errors;
                if(format==='json')chunk+=(count?',\n':'')+JSON.stringify(f);
                else if(format==='csv')chunk+=csvLine(['finding',...metadataValues,...findingColumns.map(k=>exportValue(f[k]))]);
                else if(format==='html')chunk+='<tr>'+findingColumns.map(k=>'<td>'+htmlCell(exportValue(f[k]))+'</td>').join('')+'</tr>';
                else chunk+='| '+findingColumns.map(k=>mdCell(exportValue(f[k]))).join(' | ')+' |\n';
                ++count;
            }
            append(chunk);
        }
        function current(){
            if(!panel.isConnected||state.get(panel)!==s||panel.dataset.file!==meta.plugin||panel.dataset.version!==meta.version||panel.dataset.profile!==meta.profile)throw Error('stale');
        }
        try{
            if(format==='json')append(JSON.stringify(meta).slice(0,-1)+',"findings":[\n');
            else if(format==='csv'){
                append('\uFEFF'+csvLine(['record_type',...metadataColumns,...findingColumns]));
                if(!total)append(csvLine(['summary',...metadataValues,...findingColumns.map(()=> '')]));
            }else if(format==='html'){
                append('<!doctype html><html lang="en"><meta charset="utf-8"><meta http-equiv="Content-Security-Policy" content="default-src &apos;none&apos;; style-src &apos;unsafe-inline&apos;"><title>Plugin inspection</title><style>body{font:15px system-ui;margin:2rem;color:#222}table{border-collapse:collapse;width:100%}td,th{border:1px solid #ccc;padding:.5rem;text-align:left;overflow-wrap:anywhere;vertical-align:top}dt{font-weight:bold}dd{overflow-wrap:anywhere;margin-bottom:.5rem}</style><h1>Plugin inspection</h1><dl>'+metadataColumns.map((k,i)=>'<dt>'+htmlCell(k)+'</dt><dd>'+htmlCell(metadataValues[i])+'</dd>').join('')+'</dl><h2>Findings</h2><table><thead><tr>'+findingColumns.map(k=>'<th scope="col">'+htmlCell(k)+'</th>').join('')+'</tr></thead><tbody>');
            }else{
                append('# Plugin inspection\n\n'+metadataColumns.map((k,i)=>'- '+mdCell(k)+': '+mdCell(metadataValues[i])).join('\n')+
                    '\n\n## Findings\n\n| '+findingColumns.join(' | ')+' |\n| '+findingColumns.map(()=> '---').join(' | ')+' |\n');
            }
            if(r.paged===true){
                const size=50,pages=Math.max(1,Math.ceil(total/size));let cursor='';
                for(let page=1;page<=pages;++page){
                    current();
                    const data=await request(panel,'page',s.token,s.nonces.page,{wpi_inspect_filter:'all',wpi_inspect_page:String(page),wpi_inspect_size:String(size),wpi_inspect_cursor:cursor});
                    current();
                    const j=data.job,report=data.report;
                    if(data.code==='incomplete'&&j&&j.token===s.token&&j.generation===s.generation&&report&&report.report_available===false&&
                        report.errors===meta.errors&&report.warnings===meta.warnings&&report.php_files===meta.php_files){
                        renderReport(panel,data,data.nonces||s.nonces);
                        set(panel,'[data-wpi-inspect-status]',(report.skipped||report.unsafe?t.report_unavailable_partial:t.report_unavailable_complete)||t.static_complete);throw Error('failed');
                    }
                    if(data.code!=='incomplete'||!j||j.token!==s.token||j.generation!==s.generation||j.file!==meta.plugin||j.version!==meta.version||j.profile!==meta.profile||
                        !report||report.paged!==true||report.page!==page||report.size!==size||report.filter!=='all'||report.total!==total||
                        report.php_files!==meta.php_files||report.errors!==meta.errors||report.warnings!==meta.warnings||
                        report.complete!==meta.complete||report.truncated!==meta.truncated||report.skipped!==meta.skipped||report.unsafe!==meta.unsafe||
                        JSON.stringify(report.not_evaluated)!==JSON.stringify(meta.not_evaluated)||!Array.isArray(report.findings)||
                        report.findings.length!==Math.min(size,Math.max(0,total-(page-1)*size)))throw Error('failed');
                    cursor=validCursor(report.next_cursor)?report.next_cursor:'';
                    addRows(report.findings);
                    set(panel,status,(t.export_progress||'%1$s / %2$s').replace('%1$s',String(count)).replace('%2$s',String(total)));
                }
            }else addRows(r.findings);
            current();
            if(count!==total||errors!==meta.errors)throw Error('failed');
            if(format==='json')append('\n]}\n');
            else if(format==='html')append('</tbody></table></html>');
            const blob=new Blob(parts,{type:exportFormats[format]});
            const url=URL.createObjectURL(blob),link=document.createElement('a');
            const name=(meta.plugin.replace(/\.php$/i,'').replace(/[^a-zA-Z0-9_-]+/g,'-')+'-'+meta.version.replace(/[^a-zA-Z0-9._-]/g,'-')).slice(0,150);
            link.href=url;link.download=name+'-inspection.'+(format==='markdown'?'md':format);
            try{document.body.append(link);link.click();}finally{link.remove();setTimeout(()=>URL.revokeObjectURL(url),1000);}
            set(panel,status,t.export_ready);
        }catch(error){if(panel.isConnected&&state.get(panel)===s)set(panel,status,error.message==='export_large'?t.export_large:t.export_failed);}
        finally{
            s.loading=false;exporting.delete(panel);
            if(panel.isConnected&&state.get(panel)===s)controls.forEach((el,i)=>{el.disabled=disabled[i];});
        }
    }
    async function recoverRequest(panel,operation,token,nonce,extra={}){
        let attempt=0,reportIoAttempts=0;
        for(;;){
            try{return await request(panel,operation,token,nonce,extra);}
            catch(error){
                if(!recoverable.has(error.message)||error.message==='storage_report_io'&&++reportIoAttempts>3)throw error;
                set(panel,'[data-wpi-inspect-status]',error.message==='storage_report_io'?(t.report_retry||t.reconnecting||t.running):error.message==='storage_retry'?(t.storage_retry||t.reconnecting||t.running):(t.reconnecting||t.running));
                await delay(retryDelay(attempt++));
            }
        }
    }
    // A lost response is ambiguous. Read the committed cursor before retrying,
    // and recover the final report via paging if the last batch already finished.
    async function advanceSafely(panel,token,nonces,j,size){
        let attempt=0,reportIoAttempts=0;
        for(;;){
            try{return await request(panel,'advance',token,nonces.advance,{wpi_inspect_generation:String(j.generation),wpi_inspect_size:String(size)});}
            catch(error){
                if(!recoverable.has(error.message)||typeof nonces.status!=='string'||error.message==='storage_report_io'&&++reportIoAttempts>3)throw error;
                set(panel,'[data-wpi-inspect-status]',error.message==='storage_report_io'?(t.report_retry||t.reconnecting||t.running):error.message==='storage_retry'?(t.storage_retry||t.reconnecting||t.running):(t.reconnecting||t.running));
                await delay(retryDelay(attempt++));
                const status=await recoverRequest(panel,'status',token,nonces.status);
                const current=status.job;
                if(!current||current.token!==token||current.file!==panel.dataset.file||current.version!==panel.dataset.version||current.profile!==panel.dataset.profile||
                    !Number.isSafeInteger(current.generation)||current.generation<j.generation)throw Error('storage_session');
                const next=status.nonces||nonces;
                if(status.code==='incomplete')return recoverRequest(panel,'page',token,next.page,{wpi_inspect_filter:'all',wpi_inspect_page:'1',wpi_inspect_size:String(size)});
                if(status.code!=='ready')throw Error('storage_session');
                if(current.generation!==j.generation)return {...status,recovered:true};
                // The transaction did not commit. Only now may this generation
                // be retried, with fresh nonces and increasing retry delay.
                nonces=next;
            }
        }
    }
    async function loadSaved(panel,button){
        if(!panel.dataset.savedNonce||button.disabled||active.has(runKey(panel))||exporting.has(panel))return;
        const key=runKey(panel),size=Number(q(panel,'[data-wpi-inspect-size]').value);
        if(!sizes.has(size))return;
        active.set(key,panel);button.disabled=true;
        const startButton=q(panel,'[data-wpi-inspect-start]'),priorDisabled=startButton.disabled;
        startButton.disabled=true;
        try{
            const data=await request(panel,'saved','',panel.dataset.savedNonce,{wpi_inspect_size:String(size)});
            if(!panel.isConnected)return;
            if(data.code!=='incomplete')throw Error('failed');
            renderReport(panel,data,data.nonces);
            set(panel,'[data-wpi-inspect-status]',data.report.report_available===false?(t.report_unavailable_complete||t.static_complete):t.saved_report);
        }catch(error){if(panel.isConnected)set(panel,'[data-wpi-inspect-status]',messages[error.message]||messages.failed);}
        finally{active.delete(key);button.disabled=false;startButton.disabled=priorDisabled;}
    }
    async function start(panel,button){
        if(!panel.dataset.nonce||button.disabled)return;
        const key=runKey(panel);
        if(active.has(key)||exporting.has(panel)){set(panel,'[data-wpi-inspect-status]',exporting.has(panel)?t.export_busy:t.wait);return;}
        active.set(key,panel);button.disabled=true;
        const results=q(panel,'[data-wpi-inspect-results]');
        // Never retain an old result as if it were the new inspection.
        results.hidden=true;state.delete(panel);q(panel,'[data-wpi-inspect-rows]').replaceChildren();
        openModal(panel);set(panel,'[data-wpi-inspect-status]',t.starting);
        let token='',nonces=null;
        async function beginOrResume(){
            const ready=await recoverRequest(panel,'start','',''+panel.dataset.nonce);
            if(ready.code!=='ready'||!ready.job||!ready.nonces||typeof ready.nonces.advance!=='string'||
                !/^[a-f0-9]{64}$/.test(ready.job.token)||ready.job.file!==panel.dataset.file||ready.job.version!==panel.dataset.version||ready.job.profile!==panel.dataset.profile)throw Error('failed');
            token=ready.job.token;nonces=ready.nonces;
            return ready;
        }
        try{
            const ready=await beginOrResume();
            // Keep the inspection alive across fragment navigation in the same document.
            const inlineStatus=q(panel,'[data-wpi-inspect-status]');if(inlineStatus)inlineStatus.textContent=t.running;
            let data;
            {
                let current=ready;
                const size=Number(q(panel,'[data-wpi-inspect-size]').value);
                if(!sizes.has(size))throw Error('failed');
                while(true){
                    const j=current.job;
                    if(!j||j.token!==token||j.file!==panel.dataset.file||j.version!==panel.dataset.version||j.profile!=='native'||
                        !Number.isSafeInteger(j.generation)||j.generation<0||!Number.isSafeInteger(j.php_files)||!Number.isSafeInteger(j.errors)||!Number.isSafeInteger(j.warnings))throw Error('failed');
                    let progress=(t.progress||t.running).replace('%1$s',String(j.php_files)).replace('%2$s',String(j.errors+j.warnings));
                    let shouldLog=false;
                    const dlg=dialogs.get(panel);
                    if(j.phase==='cleanup'){
                        progress=t.preparing_storage||t.running;
                        shouldLog=false;
                    }else if(j.phase==='verify'){
                        progress=t.verifying;
                        shouldLog=!dlg||dlg.lastLog!==progress;
                    }else if(Number.isSafeInteger(j.php_discovered)&&Number.isSafeInteger(j.dirs_pending)&&Number.isSafeInteger(j.scan_ms)&&Number.isSafeInteger(j.skipped)){
                        const processed=j.php_files+j.skipped,totalKnown=j.dirs_pending===0,seconds=j.scan_ms/1000;
                        const rate=seconds>0?processed/seconds:0;
                        if(totalKnown&&t.progress_total)progress=t.progress_total.replace('%1$s',String(processed)).replace('%2$s',String(j.php_discovered)).replace('%3$s',String(j.errors+j.warnings));
                        if(seconds>0&&rate>0&&t.progress_rate)progress+=' · '+t.progress_rate.replace('%1$s',String(Math.round(seconds))).replace('%2$s',rate.toFixed(1));
                        if(totalKnown&&rate>0&&processed<j.php_discovered&&t.progress_eta)progress+=' · '+t.progress_eta.replace('%1$s',String(Math.ceil((j.php_discovered-processed)/rate)));
                        if(Number.isSafeInteger(j.cache_hits)&&j.cache_hits>0&&t.progress_reused)progress+=' · '+t.progress_reused.replace('%1$s',String(j.cache_hits));
                        if(dlg&&processed>0){
                            const now=Date.now();
                            if(totalKnown&&j.php_discovered>0){
                                const bucket=Math.floor((processed/j.php_discovered)*4);
                                if(bucket>dlg.lastMilestoneBucket){dlg.lastMilestoneBucket=bucket;dlg.lastMilestoneAt=now;shouldLog=true;}
                            }else if(now-dlg.lastMilestoneAt>=30000||dlg.lastMilestoneAt===0){
                                dlg.lastMilestoneAt=now;shouldLog=true;
                            }
                        }
                    }
                    if(j.report_available===false&&dlg&&!dlg.reportFallbackLogged){
                        dlg.reportFallbackLogged=true;
                        modalStatus(panel,'Detailed report storage is unavailable on this host. Continuing safely — your quality score and category marks will still be saved.',true);
                    }
                    modalProgress(panel,j);
                    if(dlg){modalStatus(panel,progress,shouldLog);const status=q(panel,'[data-wpi-inspect-status]');if(status)status.textContent=t.running;}
                    else set(panel,'[data-wpi-inspect-status]',progress);
                    data=await advanceSafely(panel,token,nonces,j,size);
                    if(data.code==='incomplete')break;
                    if(data.code!=='ready'||!data.job||(data.job.generation<j.generation||(data.job.generation===j.generation&&data.recovered!==true)))throw Error('failed');
                    current=data;if(data.nonces)nonces=data.nonces;
                }
                if(data&&data.nonces)nonces=data.nonces;
            }
            if(!panel.isConnected)return;
            if(!data||(data.code!=='complete'&&data.code!=='incomplete'))throw Error('failed');
            renderReport(panel,data,nonces);
            const d=dialogs.get(panel),report=data.report;
            if(d){
                const observations=Number.isSafeInteger(report.observed_total)?report.observed_total:report.errors+report.warnings;
                d.counts.textContent=(t.dialog_counts||'%1$s PHP files evaluated · %2$s observations').replace('%1$s',String(report.php_files)).replace('%2$s',String(observations));
                if(report.assessment&&t.assessment_saved)modalStatus(panel,t.assessment_saved);
                if(report.retained===true&&report.report_available!==false&&!report.report_partial&&typeof nonces.download==='string'&&t.report_saved)modalStatus(panel,t.report_saved);
            }
            set(panel,'[data-wpi-inspect-status]',data.report&&data.report.report_partial?(t.partial_report||'Partial report: %1$s / %2$s observations').replace('%1$s',String(data.report.errors+data.report.warnings)).replace('%2$s',String(data.report.observed_total)):data.report&&data.report.report_available===false?(data.report.skipped||data.report.unsafe?t.report_unavailable_partial:t.report_unavailable_complete):data.report&&data.report.paged===true&&!data.report.skipped&&!data.report.unsafe&&!data.report.truncated?t.static_complete:data.code==='complete'?t.complete:t.incomplete);
            set(panel,'[data-wpi-inspect-label]',t.again);
        }catch(error){
            if(panel.isConnected){
                set(panel,'[data-wpi-inspect-status]',messages[error.message]||messages.failed);
                set(panel,'[data-wpi-inspect-label]',t.inspect);
            }
            // A permanent source/layout error invalidates only this plugin's claim.
            // Transient failures are reconciled through the committed status cursor.
            if(['stale','unsupported'].includes(error.message)&&token&&nonces&&typeof nonces.cancel==='string'){
                try{await request(panel,'cancel',token,nonces.cancel);}catch(_){}
            }
        }finally{
            active.delete(key);button.disabled=false;finishModal(panel);
        }
    }
    document.addEventListener('click',event=>{
        if(!(event.target instanceof Element))return;
        const button=event.target.closest('button');
        const panel=button&&button.closest('[data-wpi-inspection]');
        if(!panel||!panel.closest('#wpi-dashboard[data-wpi-view="plugins"]'))return;
        if(button.hasAttribute('data-wpi-inspect-start')){event.preventDefault();start(panel,button);return;}
        if(button.hasAttribute('data-wpi-inspect-minimize')){
            event.preventDefault();const d=dialogs.get(panel);if(d){d.dialog.close();const reopen=q(panel,'[data-wpi-inspect-progress]');if(reopen)reopen.hidden=!d.running;}return;
        }
        if(button.hasAttribute('data-wpi-inspect-progress')){
            event.preventDefault();const d=dialogs.get(panel);if(d&&d.running&&!d.dialog.open){d.dialog.showModal();button.hidden=true;}return;
        }
        if(button.hasAttribute('data-wpi-summary-export')){
            event.preventDefault();try{const a=JSON.parse(button.dataset.summary);if(!a||typeof a!=='object')return;
                delete a.report_ref;
                const blob=new Blob([JSON.stringify({assessment:a,findings_included:false},null,2)],{type:'application/json;charset=utf-8'});
                const url=URL.createObjectURL(blob),link=document.createElement('a');link.href=url;link.download='plugin-quality-assessment.json';document.body.append(link);link.click();link.remove();setTimeout(()=>URL.revokeObjectURL(url),1000);
            }catch(_){}return;
        }
        if(button.hasAttribute('data-wpi-inspect-saved')){event.preventDefault();loadSaved(panel,button);return;}
        const s=state.get(panel);if(!s)return;
        if(button.hasAttribute('data-wpi-inspect-export')){event.preventDefault();exportReport(panel,button);return;}
        if(button.hasAttribute('data-wpi-inspect-filter')){
            const filter=button.dataset.wpiInspectFilter;
            if(!validFilter(filter))return;
            changePage(panel,filter,1,s.size);
        }else if(button.hasAttribute('data-wpi-inspect-page')){
            const delta=Number(button.dataset.wpiInspectPage);
            if(delta!==-1&&delta!==1)return;
            changePage(panel,s.filter,s.page+delta,s.size);
        }
    });
    document.addEventListener('change',event=>{
        const el=event.target;
        if(!(el instanceof HTMLSelectElement))return;
        if(el.hasAttribute('data-wpi-inspect-export-format')){
            const panel=el.closest('[data-wpi-inspection]'),button=panel&&q(panel,'[data-wpi-inspect-export]');
            if(button)button.disabled=el.value!=='jsonl'&&!Object.prototype.hasOwnProperty.call(exportFormats,el.value);
            return;
        }
        if(el.hasAttribute('data-wpi-inspect-class-filter')){const panel=el.closest('[data-wpi-inspection]'),s=panel&&state.get(panel);if(s&&validFilter(el.value))changePage(panel,el.value,1,s.size);return;}
        if(!el.hasAttribute('data-wpi-inspect-size'))return;
        const panel=el.closest('[data-wpi-inspection]'),s=panel&&state.get(panel),size=Number(el.value);
        if(s&&sizes.has(size))changePage(panel,s.filter,1,size);
    });
})();
