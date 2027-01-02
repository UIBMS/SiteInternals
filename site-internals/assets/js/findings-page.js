/* Findings & History redesign interactivity — strictly scoped to #wpi-findings-redesign.
 * Works on both full page loads and navigation.js AJAX fragment swaps. */
(function () {
	'use strict';

	function esc(s) {
		return String(s === null || s === undefined ? '' : s).replace(/[&<>"']/g, function (c) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
		});
	}

	function highlightJson(obj, compact) {
		var raw = compact ? JSON.stringify(obj) : JSON.stringify(obj, null, 2);
		return esc(raw).replace(/(&quot;(?:\\.|[^&]|&(?!quot;))*&quot;)(\s*:)?|\b(true|false|null)\b|-?\d+(?:\.\d+)?/g, function (m, str, colon, bool) {
			if (str) return colon ? '<span class="wpi-fn-jk">' + str + '</span>' + colon : '<span class="wpi-fn-js">' + str + '</span>';
			if (bool) return '<span class="wpi-fn-jb">' + m + '</span>';
			return '<span class="wpi-fn-jn">' + m + '</span>';
		});
	}

	function downloadJson(name, data) {
		var blob = new Blob([JSON.stringify(data, null, 2)], { type: 'application/json' });
		var url = URL.createObjectURL(blob);
		var a = document.createElement('a');
		a.href = url;
		a.download = name;
		document.body.appendChild(a);
		a.click();
		a.remove();
		setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
	}

	function init() {
		var root = document.getElementById('wpi-findings-redesign');
		if (!root || root.dataset.wpiFnInit === '1') return;
		root.dataset.wpiFnInit = '1';

		var state = {};
		try {
			state = JSON.parse(root.dataset.wpiFnState || '{}');
		} catch (_) {
			state = {};
		}

		var findings = Array.isArray(state.findings) ? state.findings : [];
		var checksMap = state.checksMap || {};
		var areaLabels = state.areaLabels || { core: 'WordPress Core', database: 'Database', runtime: 'PHP', health: 'Site Health' };
		var $ = function (s) { return root.querySelector(s); };
		var toastEl = $('[data-fn-toast]');
		var toastTimer = null;

		function toast(msg) {
			if (!toastEl) return;
			toastEl.textContent = msg;
			toastEl.hidden = false;
			clearTimeout(toastTimer);
			toastTimer = setTimeout(function () { toastEl.hidden = true; }, 3200);
		}

		/* ---------- JSON highlight on Latest findings & History ---------- */
		root.querySelectorAll('[data-fn-jpre]').forEach(function (pre) {
			var f = findings.find(function (x) { return x.id === pre.dataset.fnJpre; });
			if (f) pre.innerHTML = highlightJson(f.evidence || {}, false);
		});

		/* ---------- Latest Findings client-side filtering/sorting/grouping ---------- */
		var areaFilter = 'all';
		var statusFilter = 'all';
		var searchQ = '';
		var sortBy = 'severity';
		var groupBy = false;
		var rank = { critical: 0, warning: 1, optimization: 2, not_verified: 3, restricted: 4, healthy: 5, information: 6 };

		function submitComparison(form) {
			if (!form) return;
			if (form.requestSubmit) form.requestSubmit();
			else form.querySelector('button[type="submit"]').click();
		}

		function cardMatches(card) {
			if (areaFilter !== 'all' && card.dataset.area !== areaFilter) return false;
			if (statusFilter !== 'all' && card.dataset.status !== statusFilter) return false;
			if (searchQ && (card.dataset.search || '').indexOf(searchQ) === -1) return false;
			return true;
		}

		function syncKpis() {
			root.querySelectorAll('[data-fn-kpi]').forEach(function (b) {
				var k = b.dataset.fnKpi;
				var on = (k === 'all' && statusFilter === 'all' && areaFilter === 'all') || k === statusFilter;
				b.classList.toggle('is-active', on);
			});
		}

		function applyFilters() {
			var list = $('[data-fn-list]');
			if (!list) return;
			var cards = Array.prototype.slice.call(list.querySelectorAll('[data-fn-card]'));

			cards.forEach(function (card) {
				var ok = cardMatches(card);
				card.hidden = !ok;

			});

			cards.sort(function (a, b) {
				if (sortBy === 'date') return String(b.dataset.ts || '').localeCompare(String(a.dataset.ts || ''));
				if (sortBy === 'area') {
					var ac = String(a.dataset.area || '').localeCompare(String(b.dataset.area || ''));
					return ac !== 0 ? ac : (rank[a.dataset.severity] ?? 9) - (rank[b.dataset.severity] ?? 9);
				}
				if (sortBy === 'title') return String(a.dataset.title || '').localeCompare(String(b.dataset.title || ''));
				var rc = (rank[a.dataset.severity] ?? 9) - (rank[b.dataset.severity] ?? 9);
				return rc !== 0 ? rc : String(b.dataset.ts || '').localeCompare(String(a.dataset.ts || ''));
			});

			var visible = cards.filter(function (c) { return !c.hidden; });
			list.querySelectorAll('[data-fn-group-head]').forEach(function (h) { h.remove(); });
			if (groupBy) {
				var order = ['core', 'database', 'runtime', 'health'];
				order.forEach(function (area) {
					var bucket = visible.filter(function (c) { return c.dataset.area === area; });
					if (!bucket.length) return;
					var head = document.createElement('div');
					head.className = 'wpi-fn-group-head';
					head.dataset.fnGroupHead = area;
					var s1 = document.createElement('span');
					s1.textContent = areaLabels[area] || area;
					var s2 = document.createElement('span');
					s2.textContent = bucket.length + ' items';
					head.appendChild(s1);
					head.appendChild(s2);
					list.appendChild(head);
					bucket.forEach(function (c) { list.appendChild(c); });
				});
				cards.filter(function (c) { return c.hidden; }).forEach(function (c) { list.appendChild(c); });
			} else {
				cards.forEach(function (c) { list.appendChild(c); });
			}

			var empty = $('[data-fn-empty]');
			if (empty) empty.hidden = visible.length > 0;
			var cnt = $('[data-fn-tab-latest]');
			if (cnt) cnt.textContent = visible.length;
			var sum = $('[data-fn-summary]');
			if (sum) sum.textContent = 'Showing ' + visible.length + ' of ' + cards.length + ' recorded findings.';
			var reset = $('[data-fn-reset]');
			if (reset) reset.hidden = (areaFilter === 'all' && statusFilter === 'all' && !searchQ);
			syncKpis();
		}

		root.addEventListener('click', function (e) {
			var kpi = e.target.closest('[data-fn-kpi]');
			if (kpi && $('[data-fn-list]')) {
				var k = kpi.dataset.fnKpi;
				if (k === 'all') { areaFilter = 'all'; statusFilter = 'all'; }
				else statusFilter = k;
				var stSel = $('[data-fn-status]');
				if (stSel) stSel.value = statusFilter;
				root.querySelectorAll('[data-fn-area-pill]').forEach(function (p) { p.classList.toggle('is-active', p.dataset.fnAreaPill === areaFilter); });
				applyFilters();
				return;
			}
			var areaJump = e.target.closest('[data-fn-area-jump]');
			if (areaJump && $('[data-fn-list]')) {
				areaFilter = areaJump.dataset.fnAreaJump;
				root.querySelectorAll('[data-fn-area-pill]').forEach(function (p) { p.classList.toggle('is-active', p.dataset.fnAreaPill === areaFilter); });
				applyFilters();
				return;
			}
			var areaPill = e.target.closest('[data-fn-area-pill]');
			if (areaPill) {
				areaFilter = areaPill.dataset.fnAreaPill;
				root.querySelectorAll('[data-fn-area-pill]').forEach(function (p) { p.classList.toggle('is-active', p === areaPill); });
				applyFilters();
				return;
			}
			var openPrio = e.target.closest('[data-fn-open-id]');
			if (openPrio) {
				var card = root.querySelector('[data-fn-card="' + CSS.escape(openPrio.dataset.fnOpenId) + '"]');
				if (card) {
					areaFilter = 'all';
					statusFilter = 'all';
					searchQ = '';
					var sInput = $('[data-fn-search]'); if (sInput) sInput.value = '';
					var sSel = $('[data-fn-status]'); if (sSel) sSel.value = 'all';
					root.querySelectorAll('[data-fn-area-pill]').forEach(function (p) { p.classList.toggle('is-active', p.dataset.fnAreaPill === 'all'); });
					applyFilters();
					card.dataset.open = 'true';
					var body = card.querySelector('.wpi-fn-acc-body');
					if (body) body.hidden = false;
					card.scrollIntoView({ behavior: 'smooth', block: 'center' });
				}
				return;
			}
			var tg = e.target.closest('[data-fn-toggle]');
			if (tg) {
				var acc = tg.closest('[data-fn-card]');
				if (!acc) return;
				var isOpen = acc.dataset.open === 'true';
				acc.dataset.open = isOpen ? 'false' : 'true';
				var b = acc.querySelector('.wpi-fn-acc-body');
				if (b) b.hidden = isOpen;
				return;
			}
			var jm = e.target.closest('[data-fn-jmode]');
			if (jm) {
				var fid = jm.dataset.fid;
				var f = findings.find(function (x) { return x.id === fid; });
				var pre = root.querySelector('[data-fn-jpre="' + CSS.escape(fid) + '"]');
				if (f && pre) pre.innerHTML = highlightJson(f.evidence || {}, jm.dataset.fnJmode === 'compact');
				jm.parentElement.querySelectorAll('[data-fn-jmode]').forEach(function (btn) { btn.classList.toggle('is-active', btn === jm); });
				return;
			}
			var jc = e.target.closest('[data-fn-jcopy]');
			if (jc) {
				var f2 = findings.find(function (x) { return x.id === jc.dataset.fnJcopy; });
				if (f2 && navigator.clipboard) navigator.clipboard.writeText(JSON.stringify(f2.evidence || {}, null, 2));
				toast('Copied JSON evidence for ' + jc.dataset.fnJcopy);
				return;
			}
			if (e.target.closest('[data-fn-reset]') || e.target.closest('[data-fn-clear-area]')) {
				areaFilter = 'all';
				statusFilter = 'all';
				searchQ = '';
				var si = $('[data-fn-search]'); if (si) si.value = '';
				var ss = $('[data-fn-status]'); if (ss) ss.value = 'all';
				root.querySelectorAll('[data-fn-area-pill]').forEach(function (p) { p.classList.toggle('is-active', p.dataset.fnAreaPill === 'all'); });
				applyFilters();
				return;
			}
			var expAll = e.target.closest('[data-fn-expand-all]');
			if (expAll) {
				var allCards = root.querySelectorAll('[data-fn-card]');
				var openCount = root.querySelectorAll('[data-fn-card][data-open="true"]').length;
				var shouldOpen = openCount < allCards.length;
				allCards.forEach(function (c) {
					c.dataset.open = shouldOpen ? 'true' : 'false';
					var bd = c.querySelector('.wpi-fn-acc-body');
					if (bd) bd.hidden = !shouldOpen;
				});
				expAll.textContent = shouldOpen ? 'Collapse all' : 'Expand all';
				return;
			}
			if (e.target.closest('[data-fn-export]')) {
				downloadJson('site-internals-findings.json', findings);
				toast('Exported ' + findings.length + ' findings as JSON.');
				return;
			}
			var setB = e.target.closest('[data-fn-set-before]');
			var setA = e.target.closest('[data-fn-set-after]');
			if (setB || setA) {
				var sel = setB ? $('[data-fn-h-before]') : $('[data-fn-h-after]');
				if (sel) {
					sel.value = setB ? setB.dataset.fnSetBefore : setA.dataset.fnSetAfter;
					submitComparison(sel.form);
				}
				return;
			}
			if (e.target.closest('[data-fn-h-swap]')) {
				var bSel = $('[data-fn-h-before]');
				var aSel = $('[data-fn-h-after]');
				if (bSel && aSel) {
					var tmp = bSel.value;
					bSel.value = aSel.value;
					aSel.value = tmp;
					submitComparison(bSel.form);
				}
			}
		});

		var searchEl = $('[data-fn-search]');
		if (searchEl) searchEl.addEventListener('input', function (e) { searchQ = e.target.value.trim().toLowerCase(); applyFilters(); });
		var statusEl = $('[data-fn-status]');
		if (statusEl) statusEl.addEventListener('change', function (e) { statusFilter = e.target.value; applyFilters(); });
		var sortEl = $('[data-fn-sort]');
		if (sortEl) sortEl.addEventListener('change', function (e) { sortBy = e.target.value; applyFilters(); });
		var groupEl = $('[data-fn-group]');
		if (groupEl) groupEl.addEventListener('change', function (e) { groupBy = e.target.checked; applyFilters(); });

		/* ---------- History live Area -> Check cascading ---------- */
		var hArea = $('[data-fn-h-area]');
		var hCheck = $('[data-fn-h-check]');
		if (hArea && hCheck) {
			hArea.addEventListener('change', function () {
				var list = checksMap[hArea.value] || [];
				hCheck.replaceChildren();
				list.forEach(function (item) {
					var opt = document.createElement('option');
					opt.value = item.id;
					opt.textContent = item.label;
					hCheck.appendChild(opt);
				});
			});
		}
	}

	window.wpiInitFindingsPage = init;
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
	else init();
})();
