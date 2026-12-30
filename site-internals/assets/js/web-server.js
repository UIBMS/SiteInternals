/* Read-only category switching. Navigation owns mounting and cleanup. */
(function () {
    'use strict';
    function mount() {
        const root = document.getElementById('wpi-web-server');
        if (!root) return;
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
                const result = await response.json();
                if (checking !== request || !root.isConnected) return;
                if (response.status === 429 && result.data.code === 'cooldown') {
                    feedback.textContent = check.dataset.wait;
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
                checking = null;
                check.disabled = false;
            }
        }
        browserProtocol();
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
                const result = await response.json();
                if (pending !== request || !root.isConnected) return;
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
            if (event.target === check) return inspect();
            if (monitor && event.target === monitor) {
                if (timer) return stop();
                if (!window.confirm(monitor.dataset.confirm)) return;
                monitor.textContent = monitor.dataset.stop;
                timer = setInterval(sample, 60000);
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
        return () => {
            stop();
            if (checking) checking.abort();
            checking = null;
            root.removeEventListener('click', click);
            root.removeEventListener('toggle', sync, true);
            select.removeEventListener('change', change);
        };
    }
    if (window.wpiNavigation) window.wpiNavigation.register('web_server', mount);
    else mount();
})();
