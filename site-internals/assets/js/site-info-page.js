/* Site Information redesign interactivity — strictly scoped to #wpi-site-info-redesign. */
(function () {
	'use strict';

	function downloadText(filename, text, mime) {
		var blob = new Blob([text], { type: mime || 'application/json' });
		var url = URL.createObjectURL(blob);
		var a = document.createElement('a');
		a.href = url;
		a.download = filename;
		document.body.appendChild(a);
		a.click();
		a.remove();
		setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
	}

	function init() {
		var root = document.getElementById('wpi-site-info-redesign');
		if (!root || root.dataset.wpiSiInit === '1') return;
		root.dataset.wpiSiInit = '1';

		var $ = function (s) { return root.querySelector(s); };
		var toastEl = $('[data-si-toast]');
		var toastTimer = null;
		function toast(msg) {
			if (!toastEl) return;
			toastEl.textContent = msg;
			toastEl.hidden = false;
			clearTimeout(toastTimer);
			toastTimer = setTimeout(function () { toastEl.hidden = true; }, 2800);
		}

		var aboutBtn = $('[data-si-about-toggle]');
		var aboutBody = $('[data-si-about-body]');
		if (aboutBtn && aboutBody) {
			aboutBtn.addEventListener('click', function () {
				var open = !aboutBody.hidden;
				aboutBody.hidden = open;
				aboutBtn.setAttribute('aria-expanded', open ? 'false' : 'true');
				aboutBtn.textContent = open ? 'About this snapshot ▾' : 'About this snapshot ▴';
			});
		}

		var groups = root.querySelectorAll('[data-si-group]');
		if (!groups.length) return;

		var activeCat = groups[0].dataset.siGroup;
		var searchQ = '';
		var allExpanded = false;

		function applyView() {
			var q = searchQ.trim().toLowerCase();
			var totalMatches = 0;

			groups.forEach(function (group) {
				var gid = group.dataset.siGroup;
				var gMatches = 0;
				group.querySelectorAll('[data-si-section]').forEach(function (sec) {
					var sMatches = 0;
					sec.querySelectorAll('[data-si-row]').forEach(function (row) {
						var ok = !q || (row.dataset.siSearch || '').indexOf(q) !== -1;
						row.hidden = !ok;
						if (ok) sMatches++;
					});
					sec.hidden = q ? sMatches === 0 : false;
					gMatches += sMatches;
					if (q && sMatches > 0) {
						sec.dataset.open = 'true';
						var b = sec.querySelector('.wpi-si-acc-body');
						var h = sec.querySelector('.wpi-si-acc-head');
						if (b) b.hidden = false;
						if (h) h.setAttribute('aria-expanded', 'true');
					}
				});

				totalMatches += gMatches;
				group.hidden = q ? gMatches === 0 : gid !== activeCat;

				var railBtn = root.querySelector('[data-si-cat="' + CSS.escape(gid) + '"]');
				if (railBtn) {
					railBtn.classList.toggle('is-active', !q && gid === activeCat);
					railBtn.style.opacity = (q && gMatches === 0) ? '0.45' : '1';
					var pill = railBtn.querySelector('[data-si-pill]');
					if (pill) pill.textContent = q ? String(gMatches) : (pill.dataset.siOrig || pill.textContent);
				}
			});

			root.querySelectorAll('[data-si-kpi]').forEach(function (k) {
				k.classList.toggle('is-active', !q && k.dataset.siKpi === activeCat);
			});

			var cnt = $('[data-si-search-count]');
			if (cnt) cnt.textContent = q ? totalMatches + ' matches' : groups.length + ' categories';
			var clr = $('[data-si-clear]');
			if (clr) clr.hidden = !q;
			var none = $('[data-si-no-match]');
			if (none) none.hidden = !q || totalMatches > 0;
		}

		function buildExport() {
			var out = { generated_at: new Date().toISOString(), categories: {} };
			groups.forEach(function (group) {
				var gid = group.dataset.siGroup;
				out.categories[gid] = {};
				group.querySelectorAll('[data-si-section]').forEach(function (sec) {
					var titleEl = sec.querySelector('.wpi-si-acc-title');
					var sk = titleEl ? titleEl.textContent.trim() : sec.dataset.siSection;
					var rows = {};
					sec.querySelectorAll('[data-si-row]').forEach(function (row) {
						var k = row.dataset.siKey || '';
						var v = row.dataset.siVal || '';
						if (k) rows[k] = v;
					});
					out.categories[gid][sk] = rows;
				});
			});
			return out;
		}

		function buildMarkdown() {
			var lines = ['# Site Information Snapshot', ''];
			groups.forEach(function (group) {
				var titleEl = group.querySelector('.wpi-si-pane-title');
				lines.push('## ' + (titleEl ? titleEl.textContent.trim() : group.dataset.siGroup));
				group.querySelectorAll('[data-si-section]').forEach(function (sec) {
					var st = sec.querySelector('.wpi-si-acc-title');
					lines.push('### ' + (st ? st.textContent.trim() : sec.dataset.siSection));
					sec.querySelectorAll('[data-si-row]').forEach(function (row) {
						lines.push('- **' + (row.dataset.siKey || '') + ':** ' + (row.dataset.siVal || ''));
					});
					lines.push('');
				});
			});
			return lines.join('\n');
		}

		root.addEventListener('click', function (e) {
			var catBtn = e.target.closest('[data-si-cat]');
			if (catBtn) {
				activeCat = catBtn.dataset.siCat;
				searchQ = '';
				var si = $('[data-si-search]'); if (si) si.value = '';
				applyView();
				return;
			}
			var kpiBtn = e.target.closest('[data-si-kpi]');
			if (kpiBtn) {
				activeCat = kpiBtn.dataset.siKpi;
				searchQ = '';
				var si2 = $('[data-si-search]'); if (si2) si2.value = '';
				applyView();
				return;
			}
			var cp = e.target.closest('[data-si-copy]');
			if (cp) {
				var val = cp.dataset.siCopy || '';
				if (navigator.clipboard) navigator.clipboard.writeText(val);
				toast('Copied: ' + val);
				return;
			}
			var secHead = e.target.closest('[data-si-sec-toggle]');
			if (secHead) {
				var acc = secHead.closest('[data-si-section]');
				if (!acc) return;
				var open = acc.dataset.open === 'true';
				acc.dataset.open = open ? 'false' : 'true';
				secHead.setAttribute('aria-expanded', open ? 'false' : 'true');
				var body = acc.querySelector('.wpi-si-acc-body');
				if (body) body.hidden = open;
				return;
			}
			if (e.target.closest('[data-si-clear]')) {
				searchQ = '';
				var si3 = $('[data-si-search]'); if (si3) si3.value = '';
				applyView();
				return;
			}
			var expBtn = e.target.closest('[data-si-expand-all]');
			if (expBtn) {
				allExpanded = !allExpanded;
				root.querySelectorAll('[data-si-section]').forEach(function (sec) {
					sec.dataset.open = allExpanded ? 'true' : 'false';
					var hd = sec.querySelector('.wpi-si-acc-head');
					var bd = sec.querySelector('.wpi-si-acc-body');
					if (hd) hd.setAttribute('aria-expanded', allExpanded ? 'true' : 'false');
					if (bd) bd.hidden = !allExpanded;
				});
				expBtn.textContent = allExpanded ? 'Collapse all' : 'Expand all';
				return;
			}
			if (e.target.closest('[data-si-copy-md]')) {
				if (navigator.clipboard) navigator.clipboard.writeText(buildMarkdown());
				toast('Copied clean Markdown summary (0 secrets).');
				return;
			}
			if (e.target.closest('[data-si-export-json]')) {
				downloadText('site-information.json', JSON.stringify(buildExport(), null, 2), 'application/json');
				toast('Exported site-information.json.');
			}
		});

		var searchEl = $('[data-si-search]');
		if (searchEl) searchEl.addEventListener('input', function (e) { searchQ = e.target.value || ''; applyView(); });

		applyView();
	}

	window.wpiInitSiteInfoPage = init;
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
	else init();
})();
