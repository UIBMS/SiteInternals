/* Delegated Plugins page UX: 5-tab workspace, search, filters, sorting, and density toggle. */
(function () {
    'use strict';

    function switchTab(card, tabId) {
        if (!card || !tabId) {
            return;
        }
        const tabs = card.querySelectorAll('[data-wpi-tab]');
        for (const tab of tabs) {
            tab.setAttribute('aria-selected', String(tab.dataset.wpiTab === tabId));
        }
        const panels = card.querySelectorAll('[data-wpi-tab-panel]');
        for (const panel of panels) {
            const show = panel.dataset.wpiTabPanel === tabId;
            panel.hidden = !show;
            if (show && tabId === 'vulns') {
                const inner = panel.querySelector('details.wpi-plugin-vulnerability-details');
                if (inner) {
                    inner.open = true;
                }
            }
            if (show && tabId === 'asset_path') {
                const inner = panel.querySelector('details.wpi-plugin-custom-path');
                if (inner) {
                    inner.open = true;
                }
            }
            if (show && tabId === 'controls') {
                const inner = panel.querySelector('details.wpi-plugin-subsection');
                if (inner) {
                    inner.open = true;
                }
            }
            if (show && tabId === 'findings') {
                const results = card.querySelector('[data-wpi-inspect-results]');
                const savedBtn = card.querySelector('[data-wpi-inspect-saved]');
                if (results && results.hidden && savedBtn && !savedBtn.hidden && !savedBtn.disabled) {
                    savedBtn.click();
                }
            }
        }
    }

    function applyFilters(root) {
        const list = root.querySelector('[data-wpi-plugin-list]');
        if (!list) {
            return;
        }
        const cards = Array.from(list.querySelectorAll('[data-wpi-plugin-card]'));
        const searchEl = root.querySelector('[data-wpi-plugin-search]');
        const activeFilterBtn = root.querySelector('[data-wpi-plugin-filter][aria-pressed="true"]');
        const sortEl = root.querySelector('[data-wpi-plugin-sort]');
        const emptyEl = root.querySelector('[data-wpi-plugin-empty]');
        const query = searchEl ? searchEl.value.trim().toLowerCase() : '';
        const filter = activeFilterBtn ? activeFilterBtn.dataset.wpiPluginFilter : 'all';
        const sort = sortEl ? sortEl.value : 'name';

        cards.sort(function (a, b) {
            if (sort === 'score-desc') {
                return Number(b.dataset.pluginScore || -1) - Number(a.dataset.pluginScore || -1);
            }
            if (sort === 'score-asc') {
                const av = Number(a.dataset.pluginScore || -1);
                const bv = Number(b.dataset.pluginScore || -1);
                return (av < 0 ? 999 : av) - (bv < 0 ? 999 : bv);
            }
            if (sort === 'vuln') {
                return Number(b.dataset.pluginVuln || 0) - Number(a.dataset.pluginVuln || 0);
            }
            return (a.dataset.pluginName || '').localeCompare(b.dataset.pluginName || '');
        });

        let visible = 0;
        for (const card of cards) {
            const name = card.dataset.pluginName || '';
            const desc = card.dataset.pluginDesc || '';
            const active = card.dataset.pluginActive === '1';
            const rated = Number(card.dataset.pluginScore || -1) >= 0;
            const vuln = Number(card.dataset.pluginVuln || 0) > 0;
            const update = card.dataset.pluginUpdate === '1';
            let show = true;
            if (query && !name.includes(query) && !desc.includes(query)) {
                show = false;
            } else if (filter === 'active') {
                show = active;
            } else if (filter === 'inactive') {
                show = !active;
            } else if (filter === 'rated') {
                show = rated;
            } else if (filter === 'vuln') {
                show = vuln;
            } else if (filter === 'updates') {
                show = update;
            }
            card.hidden = !show;
            if (show) {
                ++visible;
            }
            list.appendChild(card);
        }
        if (emptyEl) {
            emptyEl.hidden = visible > 0;
        }
    }

    document.addEventListener('click', function (event) {
        if (!(event.target instanceof Element)) {
            return;
        }
        const tab = event.target.closest('[data-wpi-tab]');
        if (tab) {
            event.preventDefault();
            switchTab(tab.closest('[data-wpi-plugin-card]'), tab.dataset.wpiTab);
            return;
        }
        const filterBtn = event.target.closest('[data-wpi-plugin-filter]');
        if (filterBtn) {
            event.preventDefault();
            const root = filterBtn.closest('#wpi-plugin-management');
            if (!root) {
                return;
            }
            for (const btn of root.querySelectorAll('[data-wpi-plugin-filter]')) {
                btn.setAttribute('aria-pressed', String(btn === filterBtn));
            }
            applyFilters(root);
            return;
        }
        const densityBtn = event.target.closest('[data-wpi-density-toggle]');
        if (densityBtn) {
            event.preventDefault();
            const dash = densityBtn.closest('#wpi-dashboard');
            if (!dash) {
                return;
            }
            const next = dash.dataset.wpiDensity === 'compact' ? 'comfortable' : 'compact';
            dash.dataset.wpiDensity = next;
            densityBtn.textContent = next === 'compact'
                ? (densityBtn.dataset.labelCompact || 'Density: Compact')
                : (densityBtn.dataset.labelComfortable || 'Density: Comfortable');
            return;
        }
        const savedBtn = event.target.closest('[data-wpi-inspect-saved]');
        if (savedBtn) {
            switchTab(savedBtn.closest('[data-wpi-plugin-card]'), 'findings');
        }
    });

    document.addEventListener('input', function (event) {
        if (!(event.target instanceof HTMLInputElement) || !event.target.hasAttribute('data-wpi-plugin-search')) {
            return;
        }
        const root = event.target.closest('#wpi-plugin-management');
        if (root) {
            applyFilters(root);
        }
    });

    document.addEventListener('change', function (event) {
        if (!(event.target instanceof HTMLSelectElement) || !event.target.hasAttribute('data-wpi-plugin-sort')) {
            return;
        }
        const root = event.target.closest('#wpi-plugin-management');
        if (root) {
            applyFilters(root);
        }
    });
})();
