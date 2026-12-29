/* Read-only category switching. Navigation owns mounting and cleanup. */
(function () {
    'use strict';
    function mount() {
        const root = document.getElementById('wpi-web-server');
        if (!root) return;
        const panes = Array.from(root.querySelectorAll('[data-ws-pane]'));
        const select = root.querySelector('.mobile');
        const toggle = root.querySelector('[data-ws-toggle]');
        function entries() {
            const pane = panes[select.selectedIndex];
            const list = Array.from(pane.querySelectorAll('.entry'));
            return list.length ? list : Array.from(pane.querySelectorAll('details'));
        }
        function sync() {
            const expanded = entries().every(item => item.open);
            toggle.textContent = expanded ? toggle.dataset.collapse : toggle.dataset.expand;
        }
        function go(value) {
            select.value = value;
            panes.forEach(pane => { pane.hidden = pane.dataset.wsPane !== value; });
            root.querySelectorAll('.category').forEach(button => {
                if (button.dataset.wsGo === value) button.setAttribute('aria-current', 'page');
                else button.removeAttribute('aria-current');
            });
            sync();
            const workspace = root.querySelector('.workspace');
            if (workspace.getBoundingClientRect().top < 0) workspace.scrollIntoView();
        }
        function click(event) {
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
        go('0');
        return () => {
            root.removeEventListener('click', click);
            root.removeEventListener('toggle', sync, true);
            select.removeEventListener('change', change);
        };
    }
    if (window.wpiNavigation) window.wpiNavigation.register('web_server', mount);
    else mount();
})();
