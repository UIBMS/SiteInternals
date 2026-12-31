/* Read-only category switching. Navigation owns mounting and cleanup. */
(function () {
    'use strict';
    function mount() {
        const root = document.getElementById('wpi-web-server');
        if (!root) return;
        // A missing or malformed attribute must never create a zero-delay timer.
        const seconds = Number(root.dataset.sampleSeconds);
        const length = Number(root.dataset.seriesLength);
        const sampleMs = Number.isSafeInteger(seconds) && seconds >= 60 && seconds <= 900 ? seconds * 1000 : 60000;
        const seriesLength = Number.isSafeInteger(length) && length > 0 && length <= 12 ? length : 12;
        let panes = Array.from(root.querySelectorAll('[data-ws-pane]'));
        let select = root.querySelector('.mobile');
        const toggle = root.querySelector('[data-ws-toggle]');
        function entries() {
            const pane = panes[select.selectedIndex];
            const list = Array.from(pane.querySelectorAll('.entry'));
            return list.length ? list : Array.from(pane.querySelectorAll('details'));
        }
        function sync() {
            const list = entries();
            toggle.hidden = !list.length;
            const expanded = list.length && list.every(item => item.open);
            toggle.textContent = expanded ? toggle.dataset.collapse : toggle.dataset.expand;
        }
        function go(value, scroll = true) {
            if (Array.from(select.options).some(option => option.value === value && option.disabled)) value = '0';
            select.value = value;
            panes.forEach(pane => { pane.hidden = pane.dataset.wsPane !== value; });
            root.querySelectorAll('.category').forEach(button => {
                if (button.dataset.wsGo === value) button.setAttribute('aria-current', 'page');
                else button.removeAttribute('aria-current');
            });
            sync();
            const workspace = root.querySelector('.workspace');
            if (scroll && workspace.getBoundingClientRect().top < 0) workspace.scrollIntoView();
        }
        const monitor = root.querySelector('[data-ws-sample]');
        const dashboard = root.closest('#wpi-dashboard');
        let timer, pending;
        const check = root.querySelector('[data-ws-check]');
        const feedback = root.querySelector('[data-ws-feedback]');
        const resultBox = root.querySelector('[data-ws-result]');
        let checking;
        function browserProtocol() {
            if (!window.performance || !performance.getEntriesByType) return;
            const entry = performance.getEntriesByType('navigation')[0];
            const protocol = entry && entry.nextHopProtocol;
            const label = {'http/1.1':'HTTP/1.1', h2:'HTTP/2', h3:'HTTP/3 · QUIC'}[protocol];
            if (label) root.querySelector('[data-ws-browser]').textContent = label;
        }
        async function inspect() {
            if (checking || !root.isConnected) return;
            checking = new AbortController();
            const request = checking;
            const timeout = setTimeout(() => request.abort(), 15000);
            check.disabled = true;
            feedback.hidden = false;
            feedback.textContent = check.dataset.loading;
            try {
                const url = new URL(location.href);
                url.search = '?page=wp-internals&wpi_view=web_server';
                const response = await fetch(url, {
                    method:'POST', credentials:'same-origin', cache:'no-store', redirect:'error',
                    headers:{'X-WPI-Navigation':'1', 'X-WPI-Nav-Nonce':dashboard.dataset.wpiNavNonce, Accept:'application/json'},
                    body:new URLSearchParams({wpi_ws_action:'connection', wpi_ws_nonce:check.dataset.wsCheck}),
                    signal:request.signal
                });
                const result = response.status === 403 ? null : await response.json();
                if (checking !== request || !root.isConnected) return;
                if (response.status === 429 && result.data && result.data.code === 'cooldown') {
                    feedback.textContent = check.dataset.wait;
                    return;
                }
                if (response.status === 403) {
                    resetSession();
                    root.querySelector('[role=status]').textContent = record.dataset.error;
                    return;
                }
                if (!response.ok || !result.success || result.data.version !== dashboard.dataset.wpiVersion) throw Error();
                const doc = new DOMParser().parseFromString(result.data.html, 'text/html');
                const report = doc.querySelector('.ws-report');
                if (!report || report.querySelector('script,iframe,object,embed,base,meta')) throw Error();
                resultBox.replaceChildren(report);
                feedback.textContent = '';
                feedback.hidden = true;
                sync();
            } catch (error) {
                if (checking === request) feedback.textContent = check.dataset.error;
            } finally {
                clearTimeout(timeout);
                if (checking === request) {
                    checking = null;
                    check.disabled = false;
                }
            }
        }
        browserProtocol();
        // Shared lifecycle with the server monitor. No storage or background worker.
        const panel = root.querySelector('[data-ws-pane="8"]');
        const record = panel.querySelector('[data-ws-record]');
        const stopHistory = root.querySelector('[data-ws-stop-history]');
        const clear = panel.querySelector('[data-ws-clear]');
        const message = panel.querySelector('[data-ws-session]');
        const initial = message.textContent;
        const selectors = Array.from(panel.querySelectorAll('[data-ws-metric]'));
        const keys = Array.from(selectors[0].options, option => option.value);
        const history = [];
        let interval, observation;
        function displayHistory() {
            const last = history[history.length - 1];
            const selected = selectors.map(el => el.value);
            clear.disabled = !last || !!interval;
            panel.querySelector('[data-ws-count]').textContent = history.length + ' / ' + seriesLength;
            const missing = panel.querySelector('[data-ws-absent]');
            const absent = missing.querySelector('div');
            absent.replaceChildren();
            panel.querySelectorAll('[data-ws-reading]').forEach(card => {
                const value = last && last.values[card.dataset.wsReading];
                card.hidden = !Number.isFinite(value);
                card.querySelector('b').textContent = card.hidden ? '' : String(value);
                if (last && card.hidden) {
                    const line = document.createElement('p');
                    line.textContent = card.querySelector('span').textContent;
                    absent.append(line);
                }
            });
            missing.hidden = !absent.childElementCount;
            selectors.forEach((select, index) => {
                const key = select.value;
                const current = last && last.values[key];
                const values = history.map(point => point.values[key]);
                const peak = Math.max(0, ...values.filter(Number.isFinite));
                const chart = panel.querySelectorAll('.ws-bars')[index];
                chart.replaceChildren();
                chart.hidden = !last;
                panel.querySelectorAll('[data-ws-heading]')[index].textContent = select.selectedOptions[0].textContent;
                panel.querySelectorAll('[data-ws-latest]')[index].textContent = Number.isFinite(current) ? String(current) : '—';
                Array.from(select.options).forEach(option => { option.disabled = option.value === selected[1-index]; });
                values.forEach((value, i) => {
                    const bar = document.createElement('i');
                    if (Number.isFinite(value)) {
                        bar.style.height = (peak ? 100 * value / peak : 0) + '%';
                        bar.title = history[i].label + ' UTC · ' + value;
                    } else {
                        bar.className = 'ws-gap';
                        bar.title = history[i].label + ' UTC · —';
                    }
                    chart.append(bar);
                });
            });
            const table = panel.querySelector('tbody');
            table.replaceChildren();
            const totals = [0, 0, 0];
            history.forEach((point, index) => {
                const row = table.insertRow(0);
                row.insertCell().textContent = point.label;
                selected.forEach(key => {
                    row.insertCell().textContent = Number.isFinite(point.values[key]) ? point.values[key] : '—';
                });
                const prev = history[index-1];
                if (!prev || point.time - prev.time < 50 || point.time - prev.time > 70) return;
                if (!selected.every(key => Number.isFinite(point.values[key]) && Number.isFinite(prev.values[key]))) return;
                const [a,b] = selected.map(key => Math.sign(point.values[key] - prev.values[key]));
                totals[!a || !b ? 2 : (a === b ? 0 : 1)]++;
            });
            panel.querySelectorAll('[data-ws-movement]').forEach((el,i) => {
                el.textContent = totals.some(Boolean) ? String(totals[i]) : '—';
            });
        }
        function endHistory() {
            clearInterval(interval);
            interval = null;
            if (observation) observation.abort();
            observation = null;
            stopHistory.hidden = true;
            if (monitor) monitor.hidden = false;
            record.textContent = record.dataset.start;
            message.textContent = history.length ? record.dataset.stopped : initial;
            clear.disabled = !history.length;
        }
        async function observe() {
            if (!interval || observation || document.hidden || !root.isConnected) return;
            const request = new AbortController();
            observation = request;
            const timeout = setTimeout(() => request.abort(), 15000);
            message.textContent = record.dataset.working;
            try {
                const url = new URL(location.href);
                url.search = '?page=wp-internals&wpi_view=web_server';
                const response = await fetch(url, {
                    method:'POST', credentials:'same-origin', cache:'no-store', redirect:'error',
                    headers:{'X-WPI-Navigation':'1', 'X-WPI-Nav-Nonce':dashboard.dataset.wpiNavNonce, Accept:'application/json'},
                    body:new URLSearchParams({wpi_ws_action:'observe', wpi_ws_nonce:record.dataset.wsRecord}),
                    signal:request.signal
                });
                const result = response.status === 403 ? null : await response.json();
                if (observation !== request || !root.isConnected) return;
                const point = result && result.data;
                if (response.status === 403 || (point && Array.isArray(point.keys) && point.keys.join() !== keys.join())) {
                    resetSession();
                    message.textContent = record.dataset.error;
                    return;
                }
                if (!response.ok || !result.success || point.version !== dashboard.dataset.wpiVersion ||
                    !Number.isInteger(point.time) || !point.values || !Array.isArray(point.keys) ||
                    point.keys.join() !== keys.join()) throw Error();
                point.label = new Date(point.time * 1000).toISOString().slice(11,19);
                if (!history.length) {
                    const options = keys.filter(key => Number.isFinite(point.values[key]));
                    const chosen = [];
                    selectors.forEach(select => {
                        const value = [select.value, ...options].find(key => options.includes(key) && !chosen.includes(key));
                        if (value) select.value = value;
                        else if (chosen.includes(select.value)) select.value = keys.find(key => !chosen.includes(key));
                        chosen.push(select.value);
                    });
                }
                history.push(point);
                if (history.length > seriesLength) history.shift();
                message.textContent = record.dataset.live + ' · ' + point.label + ' UTC';
                displayHistory();
            } catch (error) {
                if (observation === request) {
                    endHistory();
                    message.textContent = record.dataset.error;
                }
            } finally {
                clearTimeout(timeout);
                if (observation === request) observation = null;
            }
        }
        selectors.forEach(el => el.addEventListener('change', displayHistory));
        displayHistory();
        function stop() {
            clearInterval(timer);
            timer = null;
            if (pending) pending.abort();
            pending = null;
            if (monitor) monitor.textContent = monitor.dataset.start;
        }
        function restore(next) {
            const value = select.value;
            const groups = new Map();
            function key(item) {
                const summary = item.querySelector('summary').cloneNode(true);
                summary.querySelectorAll('span,em,svg').forEach(el => el.remove());
                return item.closest('[data-ws-pane]').dataset.wsPane + ':' + summary.textContent.trim();
            }
            root.querySelectorAll('details.entry').forEach(item => groups.set(key(item), item.open));
            root.querySelectorAll('details.missing').forEach(item => {
                const parent = item.closest('.entry');
                groups.set('missing:' + (parent ? key(parent) : item.closest('[data-ws-pane]').dataset.wsPane), item.open);
            });
            next.querySelectorAll('details.missing').forEach(item => {
                const parent = item.closest('.entry');
                item.open = groups.get('missing:' + (parent ? key(parent) : item.closest('[data-ws-pane]').dataset.wsPane)) || false;
            });
            next.querySelectorAll('details.entry').forEach(item => {
                if (groups.has(key(item))) item.open = groups.get(key(item));
            });
            const placeholder = next.querySelector('[data-ws-pane="7"]');
            if (!placeholder || !check) throw Error();
            const session = next.querySelector('[data-ws-pane="8"]');
            const options = session && session.querySelector('[data-ws-metric]');
            if (!options || Array.from(options.options, option => option.value).join() !== keys.join()) {
                resetSession();
                throw Error();
            }
            session.replaceWith(panel);
            placeholder.replaceWith(check.closest('[data-ws-pane]'));
            select.removeEventListener('change', change);
            root.querySelector('.ws-snapshot').replaceWith(next);
            panes = Array.from(root.querySelectorAll('[data-ws-pane]'));
            select = root.querySelector('.mobile');
            select.addEventListener('change', change);
            go(value, false);
        }
        async function sample() {
            if (!timer || pending || document.hidden || !root.isConnected) return;
            const request = new AbortController();
            pending = request;
            const timeout = setTimeout(() => request.abort(), 15000);
            try {
                const url = new URL(location.href);
                url.search = '?page=wp-internals&wpi_view=web_server';
                const response = await fetch(url, {
                    method: 'POST', credentials: 'same-origin', cache: 'no-store', redirect: 'error',
                    headers: {'X-WPI-Navigation':'1', 'X-WPI-Nav-Nonce':dashboard.dataset.wpiNavNonce, Accept:'application/json'},
                    body: new URLSearchParams({wpi_ws_action:'sample', wpi_ws_nonce:monitor.dataset.wsSample}),
                    signal: request.signal
                });
                const result = response.status === 403 ? null : await response.json();
                if (pending !== request || !root.isConnected) return;
                if (response.status === 403) {
                    resetSession();
                    root.querySelector('[role=status]').textContent = record.dataset.error;
                    return;
                }
                if (!response.ok || !result.success || result.data.version !== dashboard.dataset.wpiVersion) throw Error();
                const doc = new DOMParser().parseFromString(result.data.html, 'text/html');
                const next = doc.querySelector('#wpi-web-server .ws-snapshot');
                if (!next || next.querySelector('script,iframe,object,embed,base,meta') ||
                    next.querySelectorAll('[data-ws-pane]').length !== panes.length || !next.querySelector('.mobile')) throw Error();
                restore(next);
                if (next.dataset.failed === '1') stop();
            } catch (error) {
                if (pending === request) {
                    stop();
                    root.querySelector('[role=status]').textContent = monitor.dataset.error;
                }
            } finally {
                clearTimeout(timeout);
                if (pending === request) pending = null;
            }
        }
        function click(event) {
            if (event.target === clear && !interval) {
                history.length = 0;
                message.textContent = initial;
                displayHistory();
                return;
            }
            if (event.target === stopHistory) return endHistory();
            if (event.target === record) {
                if (interval) return endHistory();
                if (!window.confirm(record.dataset.confirm)) return;
                stop();
                stopHistory.hidden = false;
                if (monitor) monitor.hidden = true;
                record.textContent = record.dataset.stop;
                clear.disabled = true;
                interval = setInterval(observe, sampleMs);
                observe();
                return;
            }
            if (event.target === check) return inspect();
            if (monitor && event.target === monitor) {
                if (timer) return stop();
                if (!window.confirm(monitor.dataset.confirm)) return;
                endHistory();
                monitor.textContent = monitor.dataset.stop;
                timer = setInterval(sample, sampleMs);
                sample();
            }
            const button = event.target.closest('[data-ws-go]');
            if (button) go(button.dataset.wsGo);
            if (event.target === toggle) {
                const list = entries();
                const expand = !list.every(item => item.open);
                list.forEach(item => { item.open = expand; });
                if (!expand) panes[select.selectedIndex].querySelectorAll('details').forEach(item => { item.open = false; });
                sync();
            }
        }
        function change() { go(select.value); }
        root.addEventListener('click', click);
        root.addEventListener('toggle', sync, true);
        select.addEventListener('change', change);
        go('0', false);
        function applyDiscovery(event) {
            for (const button of root.querySelectorAll('.category[data-ws-empty]')) {
                const id = button.dataset.wsGo;
                const hide = event.detail['web-' + id] === 'unavailable';
                button.hidden = hide;
                const option = Array.from(select.options).find(item => item.value === id);
                if (option) option.disabled = option.hidden = hide;
            }
            const counter = root.querySelector('[data-ws-count]');
            if (counter) counter.textContent = root.querySelectorAll('.category:not([hidden])').length + ' ' + counter.dataset.label;
            if (select.selectedOptions[0]?.disabled) go('0', false);
        }
        root.addEventListener('wpi:discovery', applyDiscovery);
        function resetSession() {
            stop();
            history.length = 0;
            endHistory();
            displayHistory();
            if (checking) checking.abort();
            checking = null;
            check.disabled = false;
            resultBox.replaceChildren();
            feedback.hidden = true;
            sync();
        }
        // A browser history snapshot can otherwise retain private readings and timers.
        window.addEventListener('pagehide', resetSession);
        return () => {
            window.removeEventListener('pagehide', resetSession);
            resetSession();
            selectors.forEach(el => el.removeEventListener('change', displayHistory));
            root.removeEventListener('wpi:discovery', applyDiscovery);
            root.removeEventListener('click', click);
            root.removeEventListener('toggle', sync, true);
            select.removeEventListener('change', change);
        };
    }
    if (window.wpiNavigation) window.wpiNavigation.register('web_server', mount);
    else mount();
})();
