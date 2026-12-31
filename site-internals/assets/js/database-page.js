/* Redesigned Database workspace controller (matches database-page-redesign.html). */
(function () {
	'use strict';

	function esc(s) {
		return String(s === null || s === undefined ? '' : s).replace(/[&<>"']/g, function (c) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
		});
	}

	function fmtBytes(b) {
		if (b == null) return '—';
		b = Number(b);
		if (!Number.isFinite(b) || b < 0) return '—';
		if (b < 1024) return Math.round(b) + ' B';
		if (b < 1048576) return (b / 1024).toFixed(1) + ' KiB';
		if (b < 1073741824) return (b / 1048576).toFixed(2) + ' MiB';
		return (b / 1073741824).toFixed(2) + ' GiB';
	}

	function fmtDate(ts) {
		if (!ts) return '—';
		var d = new Date(Number(ts) * 1000);
		if (isNaN(d.getTime())) return '—';
		return d.toLocaleString(undefined, { month: 'short', day: 'numeric', year: 'numeric', hour: '2-digit', minute: '2-digit' });
	}

	function highlightJson(obj, compact) {
		var raw = compact ? JSON.stringify(obj) : JSON.stringify(obj, null, 2);
		return esc(raw).replace(/(&quot;(?:\\.|[^&]|&(?!quot;))*&quot;)(\s*:)?|\b(true|false|null)\b|-?\d+(?:\.\d+)?/g, function (m, str, colon, bool) {
			if (str) return colon ? '<span class="wpi-d-jk">' + str + '</span>' + colon : '<span class="wpi-d-js">' + str + '</span>';
			if (bool) return '<span class="wpi-d-jb">' + m + '</span>';
			return '<span class="wpi-d-jn">' + m + '</span>';
		});
	}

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
		var root = document.getElementById('wpi-database-redesign');
		if (!root || root.dataset.wpiDbInit === '1') return;
		root.dataset.wpiDbInit = '1';

		var state = {};
		try {
			state = JSON.parse(root.dataset.wpiDbState || '{}');
		} catch (_) {
			state = {};
		}
		var endpoint = root.dataset.endpoint || '';
		var nonce = root.dataset.actionNonce || '';
		var maintenance = root.dataset.wpiDbMaintenance === '1';
		var tables = Array.isArray(state.tables) ? state.tables : [];
		var counts = state.counts || {};
		var autoloadItems = Array.isArray(state.autoload) ? state.autoload : [];
		var history = Array.isArray(state.history) ? state.history : [];
		var checks = Array.isArray(state.checks) ? state.checks : [];

		var $ = function (sel) { return root.querySelector(sel); };
		var toastEl = $('[data-d-toast]');
		var toastMsg = $('[data-d-toast-msg]');
		var toastUndo = $('[data-d-toast-undo]');
		var toastTimer = null;

		function toast(msg, undoFn) {
			if (!toastEl) return;
			toastMsg.textContent = msg;
			toastUndo.hidden = !undoFn;
			toastUndo.onclick = function () {
				if (undoFn) undoFn();
				toastEl.hidden = true;
			};
			toastEl.hidden = false;
			clearTimeout(toastTimer);
			toastTimer = setTimeout(function () { toastEl.hidden = true; }, 5200);
		}

		var modalBg = $('[data-d-modal]');
		var modalCb = null;
		function openModal(opts) {
			$('#wpi-d-modal-title').textContent = opts.title || 'Confirm';
			var body = $('[data-d-modal-body]');
			body.replaceChildren();
			var p = document.createElement('p');
			p.style.margin = '0';
			p.textContent = opts.text || '';
			body.appendChild(p);
			if (opts.note) {
				var p2 = document.createElement('p');
				p2.style.margin = '0';
				p2.style.color = 'var(--wpi-d-muted)';
				p2.textContent = opts.note;
				body.appendChild(p2);
			}
			var btnConfirm = $('[data-d-modal-confirm]');
			btnConfirm.textContent = opts.confirmLabel || 'Confirm';
			btnConfirm.disabled = !!opts.requireBackup;
			if (opts.requireBackup) {
				var lbl = document.createElement('label');
				lbl.className = 'wpi-d-modal-check';
				var cb = document.createElement('input');
				cb.type = 'checkbox';
				cb.addEventListener('change', function () { btnConfirm.disabled = !cb.checked; });
				var sp = document.createElement('span');
				sp.textContent = 'I have a current restorable backup, sufficient disk space, and understand OPTIMIZE TABLE may briefly lock writes.';
				lbl.appendChild(cb);
				lbl.appendChild(sp);
				body.appendChild(lbl);
			}
			modalCb = opts.onConfirm;
			modalBg.hidden = false;
		}
		function closeModal() {
			modalBg.hidden = true;
			modalCb = null;
		}
		$('[data-d-modal-close]').addEventListener('click', closeModal);
		$('[data-d-modal-cancel]').addEventListener('click', closeModal);
		$('[data-d-modal-confirm]').addEventListener('click', function () {
			var fn = modalCb;
			closeModal();
			if (fn) fn();
		});
		modalBg.addEventListener('click', function (e) { if (e.target === modalBg) closeModal(); });

		function api(action, params) {
			if (!root.isConnected || (!maintenance && ['table_op','cleanup_batch','autoload_toggle'].includes(action))) {
				return Promise.reject(new Error('Database maintenance is unavailable.'));
			}
			var fd = new FormData();
			fd.set('db_action', action);
			Object.keys(params || {}).forEach(function (k) {
				if (params[k] !== undefined && params[k] !== null) fd.set(k, String(params[k]));
			});
			return fetch(endpoint, {
				method: 'POST',
				credentials: 'same-origin',
				cache: 'no-store',
				headers: {
					'X-WPI-Database-Action': '1',
					'X-WPI-Database-Action-Nonce': nonce,
					'Accept': 'application/json'
				},
				body: fd
			}).then(function (r) { return r.json(); }).then(function (env) {
				if (!env || env.success !== true) {
					var msg = (env && env.data && env.data.message) ? env.data.message : 'Request failed.';
					throw new Error(msg);
				}
				return env.data;
			});
		}

		/* ---------- Tabs ---------- */
		root.querySelectorAll('[data-d-tab]').forEach(function (tab) {
			tab.addEventListener('click', function () {
				var target = tab.dataset.dTab;
				root.querySelectorAll('[data-d-tab]').forEach(function (t) { t.classList.toggle('is-active', t === tab); });
				root.querySelectorAll('[data-d-panel]').forEach(function (p) { p.hidden = p.dataset.dPanel !== target; });
			});
		});

		/* ---------- Storage Breakdown ---------- */
		function renderStorage() {
			var incPlugins = $('[data-d-plugin-toggle]');
			var showPl = incPlugins ? incPlugins.checked : true;
			var optB = 0, postsB = 0, pmB = 0, otherCoreB = 0, pluginB = 0, otherCnt = 0, pluginCnt = 0;
			tables.forEach(function (t) {
				var b = Number(t.total || 0);
				if (t.type === 'core') {
					if (t.short === 'options') optB += b;
					else if (t.short === 'posts') postsB += b;
					else if (t.short === 'postmeta') pmB += b;
					else { otherCoreB += b; otherCnt++; }
				} else {
					pluginB += b;
					pluginCnt++;
				}
			});
			var segs = [
				{ label: 'options', bytes: optB, color: '#d98a00' },
				{ label: 'posts', bytes: postsB, color: '#3a6ea5' },
				{ label: 'postmeta', bytes: pmB, color: '#5c8fc7' },
				{ label: 'Other core (' + otherCnt + ')', bytes: otherCoreB, color: '#8c96a5' }
			];
			if (showPl && pluginB > 0) segs.push({ label: 'Plugin tables (' + pluginCnt + ')', bytes: pluginB, color: '#2f855a' });
			var total = segs.reduce(function (a, s) { return a + s.bytes; }, 0) || 1;
			var bar = $('[data-d-storage-bar]');
			var leg = $('[data-d-storage-legend]');
			if (!bar || !leg) return;
			if (state.partial || !tables.length) {
				bar.textContent = '';
				leg.textContent = tables.length ? 'Partial inventory. Storage totals unavailable.' : 'Table metadata unavailable.';
				return;
			}
			bar.innerHTML = segs.map(function (s) {
				return '<span title="' + esc(s.label) + ': ' + fmtBytes(s.bytes) + '" style="width:' + (s.bytes / total * 100).toFixed(2) + '%;background:' + s.color + ';"></span>';
			}).join('');
			leg.innerHTML = segs.map(function (s) {
				return '<div class="wpi-d-legend-item"><span class="wpi-d-legend-left"><span class="wpi-d-swatch" style="background:' + s.color + ';"></span><span>' + esc(s.label) + '</span></span><span class="wpi-d-mono">' + fmtBytes(s.bytes) + ' · ' + Math.round(s.bytes / total * 100) + '%</span></div>';
			}).join('');
		}
		var plToggle = $('[data-d-plugin-toggle]');
		if (plToggle) plToggle.addEventListener('change', renderStorage);
		renderStorage();

		/* ---------- Diagnostic Checks Accordions ---------- */
		var openChecks = new Set();
		if (checks.length) {
			var opp = checks.find(function (c) { return c.tone === 'warning'; });
			openChecks.add(opp ? opp.id : checks[0].id);
		}
		function renderChecks() {
			var el = $('[data-d-checks]');
			if (!el) return;
			if (!checks.length) {
				el.innerHTML = '<div style="padding:14px;color:var(--wpi-d-muted);border:1px solid var(--wpi-d-hairline);">No recorded checks yet. Click <strong>Run database checks</strong> above.</div>';
				return;
			}
			el.innerHTML = checks.map(function (c) {
				var open = openChecks.has(c.id);
				return '<div class="wpi-d-acc" data-open="' + (open ? 'true' : 'false') + '">' +
					'<button type="button" class="wpi-d-acc-head" data-check-toggle="' + esc(c.id) + '">' +
						'<span class="wpi-d-chev">▸</span>' +
						'<div><div class="wpi-d-acc-title">' + esc(c.title) + ' <span class="wpi-d-badge" data-tone="' + esc(c.tone) + '">' + esc(c.badge) + '</span></div>' +
						'<div class="wpi-d-acc-sub">' + esc(c.summary) + '</div></div>' +
						'<div class="wpi-d-acc-right"><span class="wpi-d-badge" data-tone="muted">' + esc(c.scope) + '</span><span class="wpi-d-mono" style="color:var(--wpi-d-muted);">' + esc(c.time) + '</span></div>' +
					'</button>' +
					(open ? '<div class="wpi-d-acc-body">' +
						'<dl class="wpi-d-dev-strip">' +
							'<div class="wpi-d-dev-cell"><dt>Check ID</dt><dd>' + esc(c.id) + '</dd></div>' +
							'<div class="wpi-d-dev-cell"><dt>Result Code</dt><dd>' + esc(c.code) + '</dd></div>' +
							'<div class="wpi-d-dev-cell"><dt>Source</dt><dd>' + esc(c.source) + '</dd></div>' +
							'<div class="wpi-d-dev-cell"><dt>Scope</dt><dd>' + esc(c.scope) + '</dd></div>' +
							'<div class="wpi-d-dev-cell"><dt>Confidence</dt><dd>' + esc(c.confidence) + '</dd></div>' +
						'</dl>' +
						'<div class="wpi-d-json-box">' +
							'<div class="wpi-d-json-head"><span>Developer Evidence JSON</span><div class="wpi-d-json-actions">' +
								'<button type="button" class="wpi-d-json-btn is-active" data-jmode="pretty" data-cid="' + esc(c.id) + '">Pretty</button>' +
								'<button type="button" class="wpi-d-json-btn" data-jmode="compact" data-cid="' + esc(c.id) + '">Compact</button>' +
								'<button type="button" class="wpi-d-json-btn" data-jcopy="' + esc(c.id) + '">Copy</button>' +
							'</div></div>' +
							'<pre class="wpi-d-json-pre" data-jpre="' + esc(c.id) + '">' + highlightJson(c.evidence, false) + '</pre>' +
						'</div>' +
					'</div>' : '') +
				'</div>';
			}).join('');
		}
		var checksContainer = $('[data-d-checks]');
		if (checksContainer) {
			checksContainer.addEventListener('click', function (e) {
				var tg = e.target.closest('[data-check-toggle]');
				if (tg) {
					var id = tg.dataset.checkToggle;
					if (openChecks.has(id)) openChecks.delete(id); else openChecks.add(id);
					renderChecks();
					return;
				}
				var jm = e.target.closest('[data-jmode]');
				if (jm) {
					var c = checks.find(function (x) { return x.id === jm.dataset.cid; });
					if (!c) return;
					var pre = checksContainer.querySelector('[data-jpre="' + CSS.escape(c.id) + '"]');
					if (pre) pre.innerHTML = highlightJson(c.evidence, jm.dataset.jmode === 'compact');
					jm.parentElement.querySelectorAll('[data-jmode]').forEach(function (b) { b.classList.toggle('is-active', b === jm); });
					return;
				}
				var jc = e.target.closest('[data-jcopy]');
				if (jc) {
					var c2 = checks.find(function (x) { return x.id === jc.dataset.jcopy; });
					if (c2 && navigator.clipboard) navigator.clipboard.writeText(JSON.stringify(c2.evidence, null, 2));
					toast('Copied evidence JSON for ' + jc.dataset.jcopy);
				}
			});
		}
		var expBtn = $('[data-d-expand-checks]');
		if (expBtn) {
			expBtn.addEventListener('click', function () {
				var all = openChecks.size === checks.length;
				openChecks.clear();
				if (!all) checks.forEach(function (c) { openChecks.add(c.id); });
				expBtn.textContent = all ? 'Expand all' : 'Collapse all';
				renderChecks();
			});
		}
		renderChecks();

		/* ---------- Tables + Inline Read-Only Data Browser (5 / 10 / 20 / 50) ---------- */
		var tblFilter = 'all', tblSort = 'size', tblSearch = '', openTable = null;
		var brState = { subtab: 'rows', search: '', col: 'all', limit: 10, page: 1, sort: '', dir: 'asc', data: null, loading: false, error: '', selectedPk: null };

		function loadBrowser(tableName) {
			brState.loading = true;
			brState.error = '';
			renderTables();
			api('browse_table', {
				table: tableName,
				search: brState.search,
				col: brState.col,
				limit: brState.limit,
				page: brState.page,
				sort: brState.sort,
				dir: brState.dir
			}).then(function (data) {
				if (openTable !== tableName) return;
				brState.loading = false;
				brState.data = data;
				brState.sort = data.sort || brState.sort;
				renderTables();
			}).catch(function (err) {
				if (openTable !== tableName) return;
				brState.loading = false;
				brState.error = err.message || 'Unable to load table rows.';
				renderTables();
			});
		}

		function renderBrowserHtml(t) {
			var d = brState.data;
			if (brState.loading && !d) {
				return '<div class="wpi-d-br-shell" style="padding:14px;color:var(--wpi-d-muted);font-size:12px;">Loading read-only rows for <code>' + esc(t.name) + '</code>…</div>';
			}
			if (brState.error) {
				return '<div class="wpi-d-br-shell" style="padding:14px;color:var(--wpi-d-danger);font-size:12px;">' + esc(brState.error) + '</div>';
			}
			if (!d) return '';
			var cols = d.columns || [];
			var rows = d.rows || [];
			var struct = d.structure || { columns: [], indexes: [] };
			var selRow = rows.find(function (r) { return String(r.pk) === String(brState.selectedPk); }) || null;
			var start = ((d.page - 1) * d.limit) + (rows.length ? 1 : 0);
			var end = ((d.page - 1) * d.limit) + rows.length;

			var bodyHtml = '';
			if (brState.subtab === 'rows') {
				bodyHtml = '<div class="wpi-d-br-bar">' +
					'<div class="wpi-d-toolbar-group">' +
						'<select class="wpi-d-select is-sm" data-br-col aria-label="Filter column">' +
							'<option value="all"' + (brState.col === 'all' ? ' selected' : '') + '>All columns</option>' +
							cols.map(function (c) { return '<option value="' + esc(c) + '"' + (brState.col === c ? ' selected' : '') + '>' + esc(c) + '</option>'; }).join('') +
						'</select>' +
						'<input type="search" class="wpi-d-input is-sm" data-br-search value="' + esc(brState.search) + '" placeholder="Search ' + esc(t.name) + '…">' +
						'<button type="button" class="wpi-d-btn wpi-d-btn-sm" data-br-go>Filter</button>' +
					'</div>' +
					'<div class="wpi-d-toolbar-group">' +
						'<span style="font-size:11.5px;color:var(--wpi-d-muted);">Per page:</span>' +
						'<select class="wpi-d-select is-sm" data-br-limit aria-label="Rows per page">' +
							[5, 10, 20, 50].map(function (n) { return '<option value="' + n + '"' + (Number(brState.limit) === n ? ' selected' : '') + '>' + n + ' rows</option>'; }).join('') +
						'</select>' +
					'</div>' +
				'</div>' +
				'<div class="wpi-d-br-wrap"><table class="wpi-d-br-tbl"><thead><tr>' +
					cols.map(function (c) {
						var arrow = brState.sort === c ? (brState.dir === 'asc' ? ' ▲' : ' ▼') : '';
						return '<th data-br-sort="' + esc(c) + '">' + esc(c) + arrow + '</th>';
					}).join('') +
				'</tr></thead><tbody>' +
					(rows.length ? rows.map(function (r) {
						var sel = String(r.pk) === String(brState.selectedPk);
						return '<tr class="' + (sel ? 'is-selected' : '') + '" data-br-row="' + esc(r.pk) + '">' +
							cols.map(function (c) {
								var cell = (r.cells && r.cells[c]) || {};
								if (cell.masked) return '<td><span class="wpi-d-masked-pill">Masked (' + Number(cell.bytes || 0) + ' B)</span></td>';
								if (cell.null) return '<td><span style="color:var(--wpi-d-quiet);">NULL</span></td>';
								var tag = (cell.format === 'json' || cell.format === 'serialized') ? '<span class="wpi-d-type-pill">' + esc(cell.format) + '</span>' : '';
								return '<td>' + esc(cell.preview) + tag + '</td>';
							}).join('') +
						'</tr>';
					}).join('') : '<tr><td colspan="' + Math.max(1, cols.length) + '" style="text-align:center;color:var(--wpi-d-muted);padding:16px;font-family:inherit;">No matching rows.</td></tr>') +
				'</tbody></table></div>';

				if (selRow) {
					bodyHtml += '<div class="wpi-d-row-insp">' +
						'<div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;font-size:11.5px;font-weight:700;">' +
							'<span>Row Inspector · <code class="wpi-d-mono">' + esc(d.pk) + ' = ' + esc(selRow.pk) + '</code> <span class="wpi-d-badge" data-tone="muted">Read-only · max 16 KiB/field</span></span>' +
							'<button type="button" class="wpi-d-btn wpi-d-btn-ghost wpi-d-btn-sm" data-br-close-row>Close ✕</button>' +
						'</div>' +
						'<table class="wpi-d-row-kv"><tbody>' +
							cols.map(function (c) {
								var cell = (selRow.cells && selRow.cells[c]) || {};
								if (cell.masked) {
									return '<tr><th>' + esc(c) + '</th><td><span class="wpi-d-masked-pill">Masked server-side (' + Number(cell.bytes || 0) + ' B)</span> — ' + esc(cell.reason || 'Sensitive value excluded') + '</td></tr>';
								}
								if (cell.null) return '<tr><th>' + esc(c) + '</th><td>NULL</td></tr>';
								if (cell.format === 'json') {
									try {
										var parsed = JSON.parse(cell.full);
										return '<tr><th>' + esc(c) + ' <span class="wpi-d-type-pill">json</span></th><td><div class="wpi-d-json-box"><div class="wpi-d-json-head"><span>Formatted JSON (' + Number(cell.bytes || 0) + ' B)</span><button type="button" class="wpi-d-json-btn is-active" data-br-copy="' + esc(c) + '">Copy</button></div><pre class="wpi-d-json-pre">' + highlightJson(parsed, false) + '</pre></div></td></tr>';
									} catch (_) {}
								}
								var note = cell.format === 'serialized' ? '\n<span style="color:var(--wpi-d-muted);font-family:inherit;font-size:11px;">Safe raw text — PHP unserialize() is never executed.</span>' : (cell.truncated ? '\n<span style="color:var(--wpi-d-muted);font-family:inherit;font-size:11px;">Truncated at 16 KiB for browser safety.</span>' : '');
								return '<tr><th>' + esc(c) + '</th><td>' + esc(cell.full) + note + '</td></tr>';
							}).join('') +
						'</tbody></table>' +
					'</div>';
				}

				bodyHtml += '<div class="wpi-d-br-foot">' +
					'<span>Showing ' + start + '–' + end + ' of ' + Number(d.total || 0).toLocaleString() + ' rows (click a row to inspect) · <code>LIMIT ' + d.limit + ' OFFSET ' + ((d.page - 1) * d.limit) + '</code>' + (brState.loading ? ' · Updating…' : '') + '</span>' +
					'<div class="wpi-d-toolbar-group">' +
						'<button type="button" class="wpi-d-btn wpi-d-btn-sm" data-br-page="' + (d.page - 1) + '"' + (d.page <= 1 ? ' disabled' : '') + '>‹ Prev</button>' +
						'<span class="wpi-d-mono">Page ' + d.page + ' of ' + d.pages + '</span>' +
						'<button type="button" class="wpi-d-btn wpi-d-btn-sm" data-br-page="' + (d.page + 1) + '"' + (d.page >= d.pages ? ' disabled' : '') + '>Next ›</button>' +
					'</div>' +
				'</div>';
			} else {
				bodyHtml = '<div class="wpi-d-struct-grid">' +
					'<div><div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--wpi-d-muted);margin-bottom:6px;">Columns</div>' +
					'<div class="wpi-d-tbl-wrap"><table class="wpi-d-tbl" style="font-size:11.5px;"><thead><tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr></thead><tbody>' +
					(struct.columns || []).map(function (c) {
						return '<tr><td class="wpi-d-mono"><strong>' + esc(c.name) + '</strong></td><td class="wpi-d-mono">' + esc(c.type) + '</td><td>' + esc(c.null) + '</td><td>' + (c.key ? '<span class="wpi-d-badge" data-tone="info">' + esc(c.key) + '</span>' : '—') + '</td><td class="wpi-d-mono">' + esc(c.default === null ? 'NULL' : c.default) + '</td><td class="wpi-d-mono">' + esc(c.extra || '—') + '</td></tr>';
					}).join('') + '</tbody></table></div></div>' +
					'<div><div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--wpi-d-muted);margin-bottom:6px;">Indexes</div>' +
					'<div class="wpi-d-tbl-wrap"><table class="wpi-d-tbl" style="font-size:11.5px;"><thead><tr><th>Key</th><th>Unique</th><th>Columns</th><th class="wpi-d-num">Card.</th></tr></thead><tbody>' +
					(struct.indexes || []).map(function (ix) {
						return '<tr><td class="wpi-d-mono"><strong>' + esc(ix.name) + '</strong></td><td>' + (ix.unique ? 'Yes' : 'No') + '</td><td class="wpi-d-mono">' + esc((ix.columns || []).join(', ')) + '</td><td class="wpi-d-mono wpi-d-num">' + Number(ix.cardinality || 0).toLocaleString() + '</td></tr>';
					}).join('') + '</tbody></table></div></div>' +
				'</div>';
			}

			return '<div class="wpi-d-br-shell">' +
				'<div class="wpi-d-br-subtabs">' +
					'<div>' +
						'<button type="button" class="wpi-d-br-subtab ' + (brState.subtab === 'rows' ? 'is-active' : '') + '" data-br-subtab="rows">Rows (read-only) · ' + Number(d.total || 0).toLocaleString() + '</button>' +
						'<button type="button" class="wpi-d-br-subtab ' + (brState.subtab === 'struct' ? 'is-active' : '') + '" data-br-subtab="struct">Structure &amp; Indexes (' + (struct.columns || []).length + ' cols · ' + (struct.indexes || []).length + ' idx)</button>' +
					'</div>' +
					'<span class="wpi-d-badge" data-tone="info">Zero SQL edits · Secrets masked</span>' +
				'</div>' + bodyHtml +
			'</div>';
		}

		function renderTables() {
			var tbody = $('[data-d-tables-tbody]');
			if (!tbody) return;
			var rows = tables.filter(function (t) {
				if (tblFilter === 'core' && t.type !== 'core') return false;
				if (tblFilter === 'plugin' && t.type !== 'plugin') return false;
				if (tblFilter === 'overhead' && Number(t.free || 0) < 1048576) return false;
				if (tblSearch && (t.name + ' ' + t.owner).toLowerCase().indexOf(tblSearch) === -1) return false;
				return true;
			});
			rows.sort(function (a, b) {
				if (tblSort === 'size') return b.total - a.total;
				if (tblSort === 'rows') return b.rows - a.rows;
				if (tblSort === 'free') return b.free - a.free;
				return a.name.localeCompare(b.name);
			});
			tbody.innerHTML = rows.map(function (t) {
				var isOpen = openTable === t.name;
				var core = maintenance && t.core_ok;
				return '<tr>' +
					'<td><button type="button" class="wpi-d-tbl-link" data-tbl-toggle="' + esc(t.name) + '"><span style="color:var(--wpi-d-muted);font-size:11px;">' + (isOpen ? '▾' : '▸') + '</span><code class="wpi-d-mono" style="font-size:12px;">' + esc(t.name) + '</code></button></td>' +
					'<td><span class="wpi-d-badge" data-tone="' + (t.type === 'core' ? 'info' : 'muted') + '">' + esc(t.owner) + '</span></td>' +
					'<td class="wpi-d-mono">' + esc(t.engine) + '</td>' +
					'<td class="wpi-d-mono wpi-d-num">' + (t.rows == null ? '—' : Number(t.rows).toLocaleString()) + '</td>' +
					'<td class="wpi-d-mono wpi-d-num"><strong>' + fmtBytes(t.total) + '</strong></td>' +
					'<td class="wpi-d-mono wpi-d-num">' + (t.free == null ? '—' : t.free ? '<span class="wpi-d-badge" data-tone="' + (t.free > 1048576 ? 'warning' : 'muted') + '">' + fmtBytes(t.free) + '</span>' : '0 B') + '</td>' +
					'<td style="text-align:right;white-space:nowrap;">' +
						'<button type="button" class="wpi-d-btn wpi-d-btn-sm" data-tbl-toggle="' + esc(t.name) + '">' + (isOpen ? 'Hide' : 'Browse') + '</button> ' +
						'<button type="button" class="wpi-d-btn wpi-d-btn-sm" data-tbl-op="check" data-tbl="' + esc(t.name) + '">Check</button> ' +
						'<button type="button" class="wpi-d-btn wpi-d-btn-sm" data-tbl-op="analyze" data-tbl="' + esc(t.name) + '">Analyze</button> ' +
						(core ? '<button type="button" class="wpi-d-btn wpi-d-btn-sm" data-tbl-op="optimize" data-tbl="' + esc(t.name) + '">Optimize</button>' : '<button type="button" class="wpi-d-btn wpi-d-btn-sm" disabled>Read-only</button>') +
					'</td>' +
				'</tr>' +
				(isOpen ? '<tr class="wpi-d-detail-row"><td colspan="7">' +
					'<dl class="wpi-d-dev-strip">' +
						'<div class="wpi-d-dev-cell"><dt>Collation</dt><dd>' + esc(t.collation) + '</dd></div>' +
						'<div class="wpi-d-dev-cell"><dt>Data Size</dt><dd>' + fmtBytes(t.data) + '</dd></div>' +
						'<div class="wpi-d-dev-cell"><dt>Index Size</dt><dd>' + fmtBytes(t.index) + '</dd></div>' +
						'<div class="wpi-d-dev-cell"><dt>Reported DATA_FREE</dt><dd>' + fmtBytes(t.free) + '</dd></div>' +
						'<div class="wpi-d-dev-cell"><dt>Repair Support</dt><dd>' + (String(t.engine).toLowerCase() === 'myisam' ? 'MyISAM eligible' : 'InnoDB self-recovers') + '</dd></div>' +
					'</dl>' +
					renderBrowserHtml(t) +
				'</td></tr>' : '');
			}).join('') || '<tr><td colspan="7" style="text-align:center;color:var(--wpi-d-muted);padding:18px;">No tables match your filter.</td></tr>';
		}

		var tblFilters = $('[data-d-tbl-filters]');
		if (tblFilters) tblFilters.addEventListener('click', function (e) {
			var p = e.target.closest('.wpi-d-pill');
			if (!p) return;
			tblFilter = p.dataset.filter;
			tblFilters.querySelectorAll('.wpi-d-pill').forEach(function (x) { x.classList.toggle('is-active', x === p); });
			renderTables();
		});
		var tblSearchEl = $('[data-d-tbl-search]');
		if (tblSearchEl) tblSearchEl.addEventListener('input', function (e) { tblSearch = e.target.value.trim().toLowerCase(); renderTables(); });
		var tblSortEl = $('[data-d-tbl-sort]');
		if (tblSortEl) tblSortEl.addEventListener('change', function (e) { tblSort = e.target.value; renderTables(); });

		var tblBody = $('[data-d-tables-tbody]');
		if (tblBody) {
			tblBody.addEventListener('keydown', function (e) {
				if (e.key === 'Enter' && e.target.matches('[data-br-search]')) {
					e.preventDefault();
					brState.search = e.target.value;
					brState.page = 1;
					loadBrowser(openTable);
				}
			});
			tblBody.addEventListener('change', function (e) {
				if (e.target.matches('[data-br-col]')) { brState.col = e.target.value; brState.page = 1; loadBrowser(openTable); }
				if (e.target.matches('[data-br-limit]')) { brState.limit = Number(e.target.value); brState.page = 1; loadBrowser(openTable); }
			});
			tblBody.addEventListener('click', function (e) {
				if (e.target.closest('[data-br-go]')) {
					var inp = tblBody.querySelector('[data-br-search]');
					brState.search = inp ? inp.value : '';
					brState.page = 1;
					loadBrowser(openTable);
					return;
				}
				var pg = e.target.closest('[data-br-page]');
				if (pg && !pg.disabled) { brState.page = Number(pg.dataset.brPage); loadBrowser(openTable); return; }
				var sub = e.target.closest('[data-br-subtab]');
				if (sub) { brState.subtab = sub.dataset.brSubtab; renderTables(); return; }
				var sr = e.target.closest('[data-br-sort]');
				if (sr) {
					var col = sr.dataset.brSort;
					if (brState.sort === col) brState.dir = brState.dir === 'asc' ? 'desc' : 'asc';
					else { brState.sort = col; brState.dir = 'asc'; }
					brState.page = 1;
					loadBrowser(openTable);
					return;
				}
				var cp = e.target.closest('[data-br-copy]');
				if (cp && brState.data) {
					var r = (brState.data.rows || []).find(function (x) { return String(x.pk) === String(brState.selectedPk); });
					if (r && r.cells && r.cells[cp.dataset.brCopy] && navigator.clipboard) {
						navigator.clipboard.writeText(r.cells[cp.dataset.brCopy].full || '');
						toast('Copied field value.');
					}
					return;
				}
				if (e.target.closest('[data-br-close-row]')) { brState.selectedPk = null; renderTables(); return; }
				var brRow = e.target.closest('[data-br-row]');
				if (brRow) {
					var pk = brRow.dataset.brRow;
					brState.selectedPk = String(brState.selectedPk) === String(pk) ? null : pk;
					renderTables();
					return;
				}
				var tg = e.target.closest('[data-tbl-toggle]');
				if (tg) {
					var name = tg.dataset.tblToggle;
					if (openTable === name) {
						openTable = null;
						brState.data = null;
						renderTables();
					} else {
						openTable = name;
						brState.subtab = 'rows';
						brState.search = '';
						brState.col = 'all';
						brState.page = 1;
						brState.sort = '';
						brState.dir = 'asc';
						brState.data = null;
						brState.selectedPk = null;
						loadBrowser(name);
					}
					return;
				}
				var opBtn = e.target.closest('[data-tbl-op]');
				if (!opBtn) return;
				var tblName = opBtn.dataset.tbl;
				var op = opBtn.dataset.tblOp;
				var runOp = function (confirmed) {
					opBtn.disabled = true;
					api('table_op', { table: tblName, op: op, confirmed: confirmed ? '1' : '0' }).then(function (res) {
						toast(res.message || 'Done.');
						if (Array.isArray(res.history)) { history = res.history; renderHistory(); }
						var tObj = tables.find(function (x) { return x.name === tblName; });
						if (tObj) { tObj.total = res.after; tObj.free = res.free; }
						renderTables();
						renderStorage();
					}).catch(function (err) {
						toast(err.message || 'Operation failed.');
						opBtn.disabled = false;
					});
				};
				if (op === 'optimize') {
					openModal({
						title: 'Optimize ' + tblName,
						text: 'Rebuilds ' + tblName + ' to reorganize pages and potentially reclaim fragmented space.',
						note: 'On shared InnoDB servers, reported DATA_FREE may remain non-zero.',
						confirmLabel: 'Run OPTIMIZE TABLE',
						requireBackup: true,
						onConfirm: function () { runOp(true); }
					});
				} else {
					runOp(false);
				}
			});
		}
		var csvBtn = $('[data-d-export-csv]');
		if (csvBtn) csvBtn.addEventListener('click', function () {
			var lines = ['table,owner,type,engine,collation,est_rows,data_bytes,index_bytes,data_free_bytes'];
			tables.forEach(function (t) {
				lines.push([t.name, '"' + t.owner + '"', t.type, t.engine, t.collation, t.rows, t.data, t.index, t.free].join(','));
			});
			downloadText('database-tables.csv', lines.join('\n'), 'text/csv');
			toast('Exported database-tables.csv');
		});
		renderTables();

		/* ---------- Cleanup (Progressive AJAX Batches) ---------- */
		var cleanDefs = [
			{ group: 'Safe & Routine', items: [
				{ id: 'transients', name: 'Expired transients (MySQL only)', desc: 'Removes expired _transient_timeout_ / _transient_ pairs from wp_options without flushing Redis/Memcached.', risk: 'low' },
				{ id: 'auto_drafts', name: 'Old auto-drafts (> 7 days)', desc: 'Automatically drafted posts, pages, and public CPTs older than 7 days.', risk: 'low' },
				{ id: 'autosaves', name: 'Old autosaves (> 30 days)', desc: 'Retains the newest autosave per author per parent.', risk: 'low' },
				{ id: 'spam', name: 'Spam comments', desc: 'Permanently removes comments marked as spam.', risk: 'low' },
				{ id: 'trash_comments', name: 'Trashed comments', desc: 'Permanently removes comments currently in Trash.', risk: 'low' }
			]},
			{ group: 'Content & Retention (Posts + CPTs)', items: [
				{ id: 'revisions', name: 'Old revisions', desc: 'Scans all public CPTs in progressive AJAX batches while keeping newest N revisions per parent.', risk: 'medium', hasKeep: true, cpts: counts.post_types || ['post', 'page'] },
				{ id: 'trash_posts', name: 'Trashed posts & CPTs', desc: 'Uses native wp_delete_post() on trashed posts, pages, and public CPTs.', risk: 'medium', cpts: counts.post_types || ['post', 'page'] }
			]},
			{ group: 'Orphaned Data', items: [
				{ id: 'orphan_postmeta', name: 'Orphaned postmeta', desc: 'Metadata referencing deleted posts or CPTs.', risk: 'medium' },
				{ id: 'orphan_relationships', name: 'Orphaned term relationships', desc: 'Includes custom taxonomies and terms with > 32 posts.', risk: 'medium' },
				{ id: 'orphan_commentmeta', name: 'Orphaned commentmeta', desc: 'Metadata referencing deleted comments.', risk: 'low' },
				{ id: 'orphan_termmeta', name: 'Orphaned termmeta', desc: 'Metadata referencing deleted terms.', risk: 'low' }
			]}
		];
		var running = {};
		var keepVal = 5;

		function updateCleanKpis() {
			var total = Number(counts.total_cleanable || 0);
			var el = $('[data-d-kpi-cleanable]');
			var sub = $('[data-d-kpi-clean-sub]');
			var tc = $('[data-d-tab-clean]');
			var label = $('[data-d-clean-status]');
			if (label) label.textContent = counts.total_cleanable == null ? 'Unavailable' : 'Exact';
			if (counts.total_cleanable == null) {
				if (el) el.textContent = '—';
				if (tc) tc.textContent = '—';
				if (sub) sub.textContent = 'Count unavailable';
				return;
			}
			if (el) el.textContent = total.toLocaleString();
			if (tc) tc.textContent = total;
			if (sub) sub.textContent = total ? 'exact across core & CPTs' : 'No cleanup candidates found';
		}

		function renderCleanup() {
			var container = $('[data-d-cleanup]');
			if (!container) return;
			if (counts.total_cleanable == null) {
				updateCleanKpis();
				container.textContent = 'Cleanup counts unavailable. Refresh before continuing.';
				return;
			}
			var cmap = counts.cleanup || {};
			container.innerHTML = cleanDefs.map(function (g) {
				var groupSum = g.items.reduce(function (a, i) { return a + Number((cmap[i.id] && cmap[i.id].count) || 0); }, 0);
				return '<div><div class="wpi-d-clean-group"><span>' + esc(g.group) + '</span><span>' + groupSum.toLocaleString() + ' items</span></div>' +
					g.items.map(function (it) {
						var st = cmap[it.id] || { count: 0, bytes: 0 };
						var run = running[it.id];
						var badge = st.count ? (it.risk === 'low' ? '1-click' : 'Inline confirm') : '0 found';
						return '<div class="wpi-d-clean-row">' +
							'<div><div style="font-weight:700;font-size:13px;display:flex;gap:7px;align-items:center;flex-wrap:wrap;">' + esc(it.name) + ' <span class="wpi-d-badge" data-tone="' + (st.count ? (it.risk === 'low' ? 'success' : 'accent') : 'muted') + '">' + badge + '</span></div>' +
							'<div style="font-size:11.5px;color:var(--wpi-d-muted);margin-top:2px;">' + esc(it.desc) + '</div>' +
							(it.cpts ? '<div style="display:flex;gap:4px;margin-top:5px;flex-wrap:wrap;">' + it.cpts.slice(0, 8).map(function (c) { return '<span class="wpi-d-cpt-chip">' + esc(c) + '</span>'; }).join('') + '</div>' : '') + '</div>' +
							'<div><div class="wpi-d-mono" style="font-weight:700;font-size:13px;">' + Number(st.count).toLocaleString() + ' items</div><div style="font-size:11.5px;color:var(--wpi-d-muted);">' + (st.count ? fmtBytes(st.bytes) + ' est. payload' : 'Nothing to clean') + '</div></div>' +
							'<div class="wpi-d-toolbar-group" style="justify-content:flex-end;">' +
								(it.hasKeep ? '<label style="font-size:11.5px;color:var(--wpi-d-muted);display:flex;align-items:center;gap:5px;">Keep <input type="number" class="wpi-d-input is-sm" data-d-keep style="width:58px;min-width:58px;padding:0 6px;" min="1" max="50" value="' + keepVal + '"></label>' : '') +
								'<button type="button" class="wpi-d-btn wpi-d-btn-sm' + (st.count ? ' wpi-d-btn-accent' : '') + '" data-clean-id="' + esc(it.id) + '"' + ((!st.count || run) ? ' disabled' : '') + '>' + (run ? 'Cleaning…' : (st.count ? (it.risk === 'low' ? 'Clean now' : 'Review & clean') : 'Clean')) + '</button>' +
							'</div>' +
							(run ? '<div class="wpi-d-progress-wrap"><div style="display:flex;justify-content:space-between;align-items:center;font-size:11.5px;color:var(--wpi-d-muted);"><span>Batch ' + run.batch + ' · ' + run.done + ' removed · ' + run.remaining + ' remaining</span><button type="button" class="wpi-d-btn wpi-d-btn-sm" data-clean-cancel="' + esc(it.id) + '">Cancel</button></div><div class="wpi-d-progress-track"><div class="wpi-d-progress-fill" style="width:' + Math.min(100, Math.round(run.done / Math.max(1, run.done + run.remaining) * 100)) + '%;"></div></div></div>' : '') +
						'</div>';
					}).join('') +
				'</div>';
			}).join('');
			updateCleanKpis();
		}

		function stepBatch(id) {
			var run = running[id];
			if (!root.isConnected || !run || run.cancelled) {
				delete running[id];
				renderCleanup();
				return;
			}
			api('cleanup_batch', { op: id, keep: keepVal, limit: 50 }).then(function (res) {
				run.done += Number(res.done || 0);
				run.remaining = Number(res.remaining || 0);
				run.batch++;
				if (res.counts) { counts = res.counts; renderAutoloadBudget(); updateCleanKpis(); }
				if (Array.isArray(res.history)) { history = res.history; renderHistory(); }
				renderCleanup();
				if (res.remaining == null || counts.total_cleanable == null) {
					delete running[id];
					toast('Cleanup stopped. Remaining count unavailable.');
					return;
				}
				if (run.remaining > 0 && Number(res.done || 0) > 0 && !run.cancelled) {
					setTimeout(function () { stepBatch(id); }, 180);
				} else {
					var removed = run.done;
					delete running[id];
					renderCleanup();
					toast('Cleanup finished: ' + removed + ' item(s) removed.');
				}
			}).catch(function (err) {
				delete running[id];
				renderCleanup();
				toast(err.message || 'Cleanup stopped.');
			});
		}

		var cleanEl = $('[data-d-cleanup]');
		if (cleanEl) {
			cleanEl.addEventListener('change', function (e) {
				if (e.target.matches('[data-d-keep]')) {
					keepVal = Math.max(1, Math.min(50, Number(e.target.value) || 5));
					api('refresh_state', { keep: keepVal }).then(function (res) {
						if (res.counts) { counts = res.counts; renderAutoloadBudget(); updateCleanKpis(); }
						renderCleanup();
					}).catch(function () {});
				}
			});
			cleanEl.addEventListener('click', function (e) {
				var cb = e.target.closest('[data-clean-cancel]');
				if (cb && running[cb.dataset.cleanCancel]) {
					running[cb.dataset.cleanCancel].cancelled = true;
					toast('Cancelling after current batch…');
					return;
				}
				var btn = e.target.closest('[data-clean-id]');
				if (!btn) return;
				var id = btn.dataset.cleanId;
				var def = null;
				cleanDefs.forEach(function (g) { g.items.forEach(function (i) { if (i.id === id) def = i; }); });
				var st = (counts.cleanup && counts.cleanup[id]) || { count: 0, bytes: 0 };
				if (!def || !st.count) return;
				var start = function () {
					running[id] = { done: 0, remaining: st.count, batch: 1, cancelled: false };
					renderCleanup();
					stepBatch(id);
				};
				if (def.risk === 'low') start();
				else openModal({
					title: 'Confirm: ' + def.name,
					text: 'This will permanently remove ' + st.count + ' items (~' + fmtBytes(st.bytes) + ') in progressive AJAX batches with a Cancel button.',
					confirmLabel: 'Clean ' + st.count + ' items',
					requireBackup: false,
					onConfirm: start
				});
			});
		}
		renderCleanup();

		/* ---------- Autoload Manager ---------- */
		var alFilter = 'all', alSort = 'size', alSearch = '';
		function renderAutoloadBudget() {
			var g = counts.autoload_groups || { core: 0, si: 0, plugin: 0, other: 0 };
			var total = Number(counts.autoload_bytes || 0);
			var pct = Math.min(100, Math.round(total / 819200 * 100));
			var setText = function (sel, txt) { var el = $(sel); if (el) el.textContent = txt; };
			var known = counts.autoload_bytes != null;
			setText('[data-d-auto-status]', known ? 'Exact' : 'Unavailable');
			setText('[data-d-budget-status]', known ? 'Exact' : 'Unavailable');
			setText('[data-d-kpi-autoload-sub]', known ? (total >= 819200 ? 'Above 800 KiB target' : 'Healthy (< 800 KiB target)') : '—');
			if (!known) {
				['[data-d-kpi-autoload]', '[data-d-tab-autoload]', '[data-d-al-total]', '[data-d-al-pct]'].forEach(function (sel) { setText(sel, '—'); });
				setText('[data-d-al-bar]', '');
				var emptyBar = $('[data-d-kpi-autoload-bar]');
				if (emptyBar) emptyBar.style.width = '0%';
				return;
			}
			setText('[data-d-kpi-autoload]', fmtBytes(total));
			setText('[data-d-tab-autoload]', fmtBytes(total));
			setText('[data-d-al-total]', fmtBytes(total));
			setText('[data-d-al-pct]', pct + '%');
			var kbar = $('[data-d-kpi-autoload-bar]');
			if (kbar) {
				kbar.style.width = pct + '%';
				kbar.style.background = total >= 819200 ? 'var(--wpi-d-warning)' : 'var(--wpi-d-success)';
			}
			var bar = $('[data-d-al-bar]');
			if (bar) bar.innerHTML = [
				{ v: g.core || 0, c: '#3a6ea5' },
				{ v: g.si || 0, c: 'var(--wpi-d-accent)' },
				{ v: g.plugin || 0, c: '#2f855a' },
				{ v: g.other || 0, c: '#8c96a5' }
			].map(function (s) { return '<span style="width:' + (s.v / 819200 * 100).toFixed(2) + '%;background:' + s.c + ';"></span>'; }).join('');
		}
		function renderAutoload() {
			renderAutoloadBudget();
			var tbody = $('[data-d-autoload-tbody]');
			if (!tbody) return;
			tbody.innerHTML = autoloadItems.map(function (o) {
				return '<tr>' +
					'<td><code class="wpi-d-mono" style="font-size:12px;word-break:break-word;">' + esc(o.name) + '</code><div style="font-size:10.5px;color:var(--wpi-d-quiet);">option_id ' + o.id + '</div></td>' +
					'<td>' + esc(o.owner) + '</td>' +
					'<td class="wpi-d-mono wpi-d-num"><strong>' + fmtBytes(o.bytes) + '</strong></td>' +
					'<td class="wpi-d-mono">' + esc(o.flag) + '</td>' +
					'<td><span class="wpi-d-badge" data-tone="' + (o.status === 'enabled' ? 'success' : 'muted') + '">' + (o.status === 'enabled' ? 'Enabled' : 'Disabled') + '</span></td>' +
					'<td style="text-align:right;">' + ((o.protected || !maintenance) ? '<span class="wpi-d-badge" data-tone="muted">Protected</span>' : '<button type="button" class="wpi-d-btn wpi-d-btn-sm" data-al-toggle="' + o.id + '" data-al-dir="' + (o.status === 'enabled' ? 'disable' : 'enable') + '">' + (o.status === 'enabled' ? 'Disable' : 'Enable') + '</button>') + '</td>' +
				'</tr>';
			}).join('') || '<tr><td colspan="6" style="text-align:center;color:var(--wpi-d-muted);padding:18px;">No matching options.</td></tr>';
		}
		function fetchAutoload() {
			api('autoload_list', { search: alSearch, filter: alFilter, sort: alSort, limit: 60 }).then(function (res) {
				autoloadItems = Array.isArray(res.items) ? res.items : [];
				renderAutoload();
			}).catch(function () {});
		}
		var alFilters = $('[data-d-al-filters]');
		if (alFilters) alFilters.addEventListener('click', function (e) {
			var p = e.target.closest('.wpi-d-pill');
			if (!p) return;
			alFilter = p.dataset.filter;
			alFilters.querySelectorAll('.wpi-d-pill').forEach(function (x) { x.classList.toggle('is-active', x === p); });
			fetchAutoload();
		});
		var alTimer = null;
		var alSearchEl = $('[data-d-al-search]');
		if (alSearchEl) alSearchEl.addEventListener('input', function (e) {
			alSearch = e.target.value.trim();
			clearTimeout(alTimer);
			alTimer = setTimeout(fetchAutoload, 260);
		});
		var alSortEl = $('[data-d-al-sort]');
		if (alSortEl) alSortEl.addEventListener('change', function (e) { alSort = e.target.value; fetchAutoload(); });

		function doAutoloadToggle(id, dir) {
			return api('autoload_toggle', { option_id: id, direction: dir }).then(function (res) {
				if (res.counts) { counts = res.counts; renderAutoloadBudget(); renderCleanup(); }
				if (Array.isArray(res.history)) { history = res.history; renderHistory(); }
				fetchAutoload();
				toast('Updated ' + res.name + ': ' + res.from + ' → ' + res.to, function () {
					doAutoloadToggle(id, dir === 'enable' ? 'disable' : 'enable');
				});
			}).catch(function (err) { toast(err.message || 'Toggle failed.'); });
		}
		var alBody = $('[data-d-autoload-tbody]');
		if (alBody) alBody.addEventListener('click', function (e) {
			var btn = e.target.closest('[data-al-toggle]');
			if (!btn) return;
			btn.disabled = true;
			doAutoloadToggle(Number(btn.dataset.alToggle), btn.dataset.alDir);
		});
		renderAutoload();

		/* ---------- History ---------- */
		var histFilter = 'all';
		function renderHistory() {
			var tc = $('[data-d-tab-history]');
			if (tc) tc.textContent = history.length;
			var tbody = $('[data-d-history-tbody]');
			if (!tbody) return;
			var rows = history.filter(function (h) { return histFilter === 'all' || h.cat === histFilter; });
			tbody.innerHTML = rows.map(function (h) {
				var tone = h.state === 'completed' ? 'success' : (h.state === 'attention' ? 'warning' : 'muted');
				var delta = h.cat === 'autoload' ? esc(h.before + ' → ' + h.after) : (h.before !== null && h.before !== undefined ? fmtBytes(h.before) + ' → ' + fmtBytes(h.after) : h.done + ' / ' + h.requested);
				return '<tr>' +
					'<td class="wpi-d-mono" style="white-space:nowrap;">' + esc(fmtDate(h.at)) + '</td>' +
					'<td><span class="wpi-d-badge" data-tone="muted">' + esc(h.cat) + '</span></td>' +
					'<td><strong>' + esc(h.op) + '</strong></td>' +
					'<td><span class="wpi-d-badge" data-tone="' + tone + '">' + esc(h.state) + '</span></td>' +
					'<td class="wpi-d-mono">' + delta + '</td>' +
					'<td style="text-align:right;">' + (maintenance && h.restore && h.option_id ? '<button type="button" class="wpi-d-btn wpi-d-btn-sm" data-hist-restore="' + h.option_id + '" data-hist-dir="' + esc(h.restore) + '">Restore</button>' : '—') + '</td>' +
				'</tr>';
			}).join('') || '<tr><td colspan="6" style="text-align:center;color:var(--wpi-d-muted);padding:18px;">No history records.</td></tr>';
		}
		var histFilters = $('[data-d-hist-filters]');
		if (histFilters) histFilters.addEventListener('click', function (e) {
			var p = e.target.closest('.wpi-d-pill');
			if (!p) return;
			histFilter = p.dataset.filter;
			histFilters.querySelectorAll('.wpi-d-pill').forEach(function (x) { x.classList.toggle('is-active', x === p); });
			renderHistory();
		});
		var histBody = $('[data-d-history-tbody]');
		if (histBody) histBody.addEventListener('click', function (e) {
			var btn = e.target.closest('[data-hist-restore]');
			if (!btn) return;
			btn.disabled = true;
			doAutoloadToggle(Number(btn.dataset.histRestore), btn.dataset.histDir);
		});
		renderHistory();

		/* ---------- Exports & Top Monitor Jump ---------- */
		var expTop = $('[data-d-export]');
		if (expTop) expTop.addEventListener('click', function () {
			api('export_report', {}).then(function (data) {
				downloadText('site-internals-database-report.json', JSON.stringify(data, null, 2), 'application/json');
				toast('Exported database report JSON.');
			}).catch(function () { toast('Export failed.'); });
		});
		var expHist = $('[data-d-export-history]');
		if (expHist) expHist.addEventListener('click', function () {
			downloadText('site-internals-database-history.json', JSON.stringify(history, null, 2), 'application/json');
			toast('Exported audit history JSON.');
		});
		var jumpBtn = $('[data-d-jump-monitor]');
		if (jumpBtn) jumpBtn.addEventListener('click', function () {
			var ovTab = root.querySelector('[data-d-tab="overview"]');
			if (ovTab) ovTab.click();
			var mon = document.getElementById('wpi-db-monitor');
			if (mon) mon.scrollIntoView({ behavior: 'smooth', block: 'start' });
			var st = mon ? mon.querySelector('[data-db-start]') : null;
			if (st && !st.disabled) st.click();
		});
	}

	window.wpiInitDatabasePage = init;
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
	else init();
})();
