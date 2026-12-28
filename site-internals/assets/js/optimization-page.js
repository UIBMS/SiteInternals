/* Delegated Core Optimization page UX: search, segmented filters, expand/collapse all,
 * and modern chip + checkbox scope picker synced directly to hidden native <select multiple> elements. */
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
        const excCount = excSel ? excSel.selectedOptions.length : 0;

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

    function renderScopePane(pane) {
        const select = pane.querySelector('[data-opt-scope-select]');
        const chipsEl = pane.querySelector('[data-wpi-o-chips]');
        const listEl = pane.querySelector('[data-wpi-o-checklist]');
        const countEl = pane.querySelector('[data-wpi-o-pane-count]');
        if (!select || !chipsEl || !listEl) {
            return;
        }
        const options = Array.from(select.options);
        const selected = options.filter(function (opt) { return opt.selected; });

        if (countEl) {
            countEl.textContent = selected.length + ' / 20';
        }

        chipsEl.replaceChildren();
        if (selected.length === 0) {
            const empty = document.createElement('span');
            empty.className = 'wpi-o-chip-empty';
            empty.textContent = chipsEl.dataset.emptyLabel || 'No items selected yet.';
            chipsEl.appendChild(empty);
        } else {
            for (const opt of selected) {
                const chip = document.createElement('span');
                chip.className = 'wpi-o-chip';
                chip.appendChild(document.createTextNode(opt.textContent));
                const removeBtn = document.createElement('button');
                removeBtn.type = 'button';
                removeBtn.dataset.wpiORemove = opt.value;
                removeBtn.setAttribute('aria-label', 'Remove ' + opt.textContent);
                removeBtn.textContent = '×';
                chip.appendChild(removeBtn);
                chipsEl.appendChild(chip);
            }
        }

        listEl.replaceChildren();
        if (options.length === 0) {
            const none = document.createElement('div');
            none.className = 'wpi-o-chip-empty';
            none.style.padding = '.55rem .65rem';
            none.textContent = 'No content available. Use Search to find published items.';
            listEl.appendChild(none);
            return;
        }
        for (const opt of options) {
            const row = document.createElement('label');
            row.className = 'wpi-o-scope-row';
            const main = document.createElement('span');
            main.className = 'wpi-o-scope-row-main';
            const cb = document.createElement('input');
            cb.type = 'checkbox';
            cb.checked = opt.selected;
            cb.dataset.wpiOCheck = opt.value;
            const label = document.createElement('span');
            label.className = 'wpi-o-scope-row-label';
            label.textContent = opt.textContent;
            main.append(cb, label);
            row.appendChild(main);
            listEl.appendChild(row);
        }
    }

    function initScopePicker(root) {
        const scopeCard = root.querySelector('[data-wpi-o-scope-card]');
        if (!scopeCard) {
            return;
        }
        const panes = scopeCard.querySelectorAll('[data-wpi-o-scope-pane]');
        for (const pane of panes) {
            const select = pane.querySelector('[data-opt-scope-select]');
            if (!select) {
                continue;
            }
            renderScopePane(pane);
            const observer = new MutationObserver(function () {
                renderScopePane(pane);
                syncScopeSummary(scopeCard);
            });
            observer.observe(select, { childList: true });
        }
        syncScopeSummary(scopeCard);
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
        const removeBtn = event.target.closest('[data-wpi-o-remove]');
        if (removeBtn) {
            event.preventDefault();
            const pane = removeBtn.closest('[data-wpi-o-scope-pane]');
            const select = pane ? pane.querySelector('[data-opt-scope-select]') : null;
            if (!select) {
                return;
            }
            const val = removeBtn.dataset.wpiORemove;
            for (const opt of select.options) {
                if (opt.value === val) {
                    opt.selected = false;
                }
            }
            select.dispatchEvent(new Event('change', { bubbles: true }));
            renderScopePane(pane);
            const scopeCard = pane.closest('[data-wpi-o-scope-card]');
            if (scopeCard) {
                syncScopeSummary(scopeCard);
            }
        }
    });

    document.addEventListener('change', function (event) {
        const target = event.target;
        if (!(target instanceof Element)) {
            return;
        }
        if (target.matches('[data-wpi-o-check]')) {
            const pane = target.closest('[data-wpi-o-scope-pane]');
            const select = pane ? pane.querySelector('[data-opt-scope-select]') : null;
            if (!select) {
                return;
            }
            const val = target.dataset.wpiOCheck;
            const currentCount = select.selectedOptions.length;
            for (const opt of select.options) {
                if (opt.value === val) {
                    if (target.checked && !opt.selected && currentCount >= 20) {
                        target.checked = false;
                        return;
                    }
                    opt.selected = target.checked;
                }
            }
            select.dispatchEvent(new Event('change', { bubbles: true }));
            renderScopePane(pane);
            const scopeCard = pane.closest('[data-wpi-o-scope-card]');
            if (scopeCard) {
                syncScopeSummary(scopeCard);
            }
            return;
        }
        if (target.matches('[data-opt-scope-mode]')) {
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
            initScopePicker(root);
            updateToggleAllLabel(root);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
