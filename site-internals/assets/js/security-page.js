/* Delegated WordPress Security page UX: search, segmented filters, expand/collapse all. */
(function () {
    'use strict';

    function updateToggleAllLabel(root) {
        const btn = root.querySelector('[data-wpi-s-toggle-all]');
        if (!btn) {
            return;
        }
        const groups = Array.from(root.querySelectorAll('details.wpi-security-group')).filter(function (g) {
            return !g.hidden;
        });
        const anyClosed = groups.some(function (g) {
            return !g.open;
        });
        btn.textContent = anyClosed
            ? (btn.dataset.labelExpand || 'Expand all')
            : (btn.dataset.labelCollapse || 'Collapse all');
    }

    function applyFilters(root) {
        const searchEl = root.querySelector('[data-wpi-s-search]');
        const activeFilterBtn = root.querySelector('[data-wpi-s-filter][aria-pressed="true"]');
        const emptyEl = root.querySelector('[data-wpi-s-empty]');
        const query = searchEl ? searchEl.value.trim().toLowerCase() : '';
        const filter = activeFilterBtn ? activeFilterBtn.dataset.wpiSFilter : 'all';
        const groups = root.querySelectorAll('details.wpi-security-group');
        let visibleItems = 0;

        for (const group of groups) {
            const items = group.querySelectorAll('[data-wpi-s-item]');
            let groupVisible = 0;
            for (const item of items) {
                const name = item.dataset.sName || '';
                const desc = item.dataset.sDesc || '';
                const on = item.dataset.sOn === '1';
                const scope = item.dataset.sScope || '';
                let show = true;
                if (query && !name.includes(query) && !desc.includes(query)) {
                    show = false;
                } else if (filter === 'on') {
                    show = on;
                } else if (filter === 'off') {
                    show = !on;
                } else if (filter === 'runtime') {
                    show = scope === 'runtime';
                } else if (filter === 'server') {
                    show = scope === 'server';
                }
                item.hidden = !show;
                if (show) {
                    ++groupVisible;
                    ++visibleItems;
                }
            }
            group.hidden = groupVisible === 0;
            if (groupVisible > 0 && (query !== '' || filter !== 'all')) {
                group.open = true;
            }
        }

        if (emptyEl) {
            emptyEl.hidden = visibleItems > 0;
        }
        updateToggleAllLabel(root);
    }

    document.addEventListener('click', function (event) {
        if (!(event.target instanceof Element)) {
            return;
        }
        const filterBtn = event.target.closest('[data-wpi-s-filter]');
        if (filterBtn) {
            event.preventDefault();
            const root = filterBtn.closest('#wpi-security');
            if (!root) {
                return;
            }
            for (const btn of root.querySelectorAll('[data-wpi-s-filter]')) {
                btn.setAttribute('aria-pressed', String(btn === filterBtn));
            }
            applyFilters(root);
            return;
        }
        const toggleAllBtn = event.target.closest('[data-wpi-s-toggle-all]');
        if (toggleAllBtn) {
            event.preventDefault();
            const root = toggleAllBtn.closest('#wpi-security');
            if (!root) {
                return;
            }
            const groups = Array.from(root.querySelectorAll('details.wpi-security-group')).filter(function (g) {
                return !g.hidden;
            });
            const openAll = groups.some(function (g) {
                return !g.open;
            });
            for (const g of groups) {
                g.open = openAll;
            }
            updateToggleAllLabel(root);
        }
    });

    document.addEventListener('input', function (event) {
        if (!(event.target instanceof HTMLInputElement) || !event.target.hasAttribute('data-wpi-s-search')) {
            return;
        }
        const root = event.target.closest('#wpi-security');
        if (root) {
            applyFilters(root);
        }
    });

    document.addEventListener('toggle', function (event) {
        if (!(event.target instanceof Element) || !event.target.matches('details.wpi-security-group')) {
            return;
        }
        const root = event.target.closest('#wpi-security');
        if (root) {
            updateToggleAllLabel(root);
        }
    }, true);
})();
