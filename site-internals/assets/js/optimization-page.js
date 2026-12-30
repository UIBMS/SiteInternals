/* Delegated Core Optimization page UX: search, segmented filters, expand/collapse all,
 * and modern searchable tag scope picker synced directly to hidden native <select multiple> elements. */
(function () {
    'use strict';

    function updateToggleAllLabel(root) {
        const btn = root.querySelector('[data-wpi-o-toggle-all]');
        if (!btn) {
            return;
        }
        const groups = Array.from(root.querySelectorAll('details.wpi-o-group')).filter(function (g) {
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
        const searchEl = root.querySelector('[data-wpi-o-search]');
        const activeBtn = root.querySelector('[data-wpi-o-filter][aria-pressed="true"]');
        const emptyEl = root.querySelector('[data-wpi-o-empty]');
        const query = searchEl ? searchEl.value.trim().toLowerCase() : '';
        const filter = activeBtn ? activeBtn.dataset.wpiOFilter : 'all';
        const groups = root.querySelectorAll('details.wpi-o-group');
        let visibleTotal = 0;

        for (const group of groups) {
            const rows = group.querySelectorAll('[data-wpi-o-row]');
            let visibleInGroup = 0;
            for (const row of rows) {
                const name = row.dataset.oName || '';
                const desc = row.dataset.oDesc || '';
                const scope = row.dataset.oScope || '';
                const sw = row.querySelector('[role="switch"]');
                const on = sw ? sw.checked : row.dataset.oOn === '1';
                let show = true;
                if (query && !name.includes(query) && !desc.includes(query)) {
                    show = false;
                } else if (filter === 'on') {
                    show = on;
                } else if (filter === 'off') {
                    show = !on;
                } else if (filter === 'public') {
                    show = scope === 'public';
                } else if (filter === 'admin') {
                    show = scope === 'admin';
                }
                row.hidden = !show;
                if (show) {
                    ++visibleInGroup;
                    ++visibleTotal;
                }
            }
            group.hidden = visibleInGroup === 0;
            if (visibleInGroup > 0 && (query !== '' || filter !== 'all')) {
                group.open = true;
            }
        }

        if (emptyEl) {
            emptyEl.hidden = visibleTotal > 0;
        }
        updateToggleAllLabel(root);
    }

    function syncScopeSummary(scopeCard) {
        const modeSel = scopeCard.querySelector('[data-opt-scope-mode]');
        const listsWrap = scopeCard.querySelector('[data-wpi-o-scope-lists]');
        const badgeEl = scopeCard.querySelector('[data-wpi-o-scope-badge]');
        const rightEl = scopeCard.querySelector('[data-wpi-o-scope-right]');
        const footerEl = scopeCard.querySelector('[data-wpi-o-scope-footer-count]');
        if (!modeSel || !listsWrap) {
            return;
        }
        const mode = modeSel.value || 'global';
        const modeLabel = modeSel.options[modeSel.selectedIndex] ? modeSel.options[modeSel.selectedIndex].textContent : 'Global';
        const isSelected = mode === 'selected';
        listsWrap.dataset.mode = isSelected ? 'selected' : 'single';

        const incSel = scopeCard.querySelector('[data-opt-scope-select="include"]');
        const excSel = scopeCard.querySelector('[data-opt-scope-select="exclude"]');
        const incCount = incSel ? incSel.selectedOptions.length : 0;
        // Saved exclusions outside the current scope still occupy a tag slot.
        const outside = scopeCard.querySelectorAll('[data-opt-scope-list="exclude"] .wpi-o-chip.is-outside').length;
        const excCount = excSel ? Math.max(0, excSel.selectedOptions.length - outside) : 0;

        if (rightEl) {
            rightEl.textContent = modeLabel;
        }
        if (badgeEl) {
            const parts = [mode === 'global' ? 'Global' : (isSelected ? 'Custom' : modeLabel)];
            if (isSelected) {
                parts.push(incCount + ' included');
            }
            if (excCount > 0) {
                parts.push(excCount + ' excluded');
            }
            badgeEl.textContent = parts.join(' · ');
        }
        if (footerEl) {
            footerEl.textContent = isSelected
                ? (incCount + ' / 20 included · ' + excCount + ' / 20 excluded')
                : (excCount + ' / 20 excluded');
        }
    }

    function updateGroupCounts(root) {
        const groups = root.querySelectorAll('details.wpi-o-group');
        let totalAll = 0;
        let onAll = 0;
        for (const group of groups) {
            const switches = Array.from(group.querySelectorAll('[role="switch"]'));
            const on = switches.filter(function (sw) { return sw.checked; }).length;
            const total = switches.length;
            totalAll += total;
            onAll += on;
            const pct = total > 0 ? Math.round((on / total) * 100) : 0;
            const badge = group.querySelector('[data-wpi-o-group-badge]');
            if (badge) {
                badge.textContent = on + ' / ' + total + ' on';
                badge.dataset.tone = (on === total && total > 0) ? 'success' : 'muted';
            }
            const bar = group.querySelector('[data-wpi-o-meter-fill]');
            if (bar) {
                bar.style.width = pct + '%';
            }
            const pctEl = group.querySelector('[data-wpi-o-pct]');
            if (pctEl) {
                pctEl.textContent = pct + '%';
            }
        }
        const kpiOn = root.querySelector('[data-wpi-o-kpi-enabled]');
        const kpiOff = root.querySelector('[data-wpi-o-kpi-off]');
        const meta = root.querySelector('[data-wpi-o-header-meta]');
        if (kpiOn) {
            kpiOn.textContent = String(onAll);
        }
        if (kpiOff) {
            kpiOff.textContent = String(Math.max(0, totalAll - onAll));
        }
        if (meta) {
            meta.textContent = totalAll + ' controls · ' + onAll + ' enabled · Auto-save on';
        }
    }

    document.addEventListener('click', function (event) {
        if (!(event.target instanceof Element)) {
            return;
        }
        const filterBtn = event.target.closest('[data-wpi-o-filter]');
        if (filterBtn) {
            event.preventDefault();
            const root = filterBtn.closest('#wpi-policy-optimization');
            if (!root) {
                return;
            }
            for (const btn of root.querySelectorAll('[data-wpi-o-filter]')) {
                btn.setAttribute('aria-pressed', String(btn === filterBtn));
            }
            applyFilters(root);
            return;
        }
        const toggleAllBtn = event.target.closest('[data-wpi-o-toggle-all]');
        if (toggleAllBtn) {
            event.preventDefault();
            const root = toggleAllBtn.closest('#wpi-policy-optimization');
            if (!root) {
                return;
            }
            const groups = Array.from(root.querySelectorAll('details.wpi-o-group')).filter(function (g) {
                return !g.hidden;
            });
            const openAll = groups.some(function (g) {
                return !g.open;
            });
            for (const g of groups) {
                g.open = openAll;
            }
            updateToggleAllLabel(root);
            return;
        }
    });

    document.addEventListener('change', function (event) {
        const target = event.target;
        if (!(target instanceof Element)) {
            return;
        }
        if (target.matches('[data-opt-scope-mode],[data-opt-scope-select]')) {
            const scopeCard = target.closest('[data-wpi-o-scope-card]');
            if (scopeCard) {
                syncScopeSummary(scopeCard);
            }
            return;
        }
        if (target.matches('#wpi-policy-optimization [role="switch"]')) {
            const root = target.closest('#wpi-policy-optimization');
            if (root) {
                updateGroupCounts(root);
            }
        }
    });

    document.addEventListener('input', function (event) {
        if (!(event.target instanceof HTMLInputElement) || !event.target.hasAttribute('data-wpi-o-search')) {
            return;
        }
        const root = event.target.closest('#wpi-policy-optimization');
        if (root) {
            applyFilters(root);
        }
    });

    document.addEventListener('toggle', function (event) {
        if (!(event.target instanceof Element) || !event.target.matches('details.wpi-o-group')) {
            return;
        }
        const root = event.target.closest('#wpi-policy-optimization');
        if (root) {
            updateToggleAllLabel(root);
        }
    }, true);

    function boot() {
        const root = document.getElementById('wpi-policy-optimization');
        if (root) {
            updateToggleAllLabel(root);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
