/* WordPress Core Page Redesign interactions — strictly scoped to #wpi-core-redesign.
 * Safe DOM highlighting, tab switching, KPI/domain/status filtering, and telemetry toggle. */
(function () {
	'use strict';

	function renderJsonHighlighted(pre, rawText, compact) {
		let formatted = rawText;
		try {
			const parsed = JSON.parse(rawText);
			formatted = compact ? JSON.stringify(parsed) : JSON.stringify(parsed, null, 2);
		} catch (_) {
			pre.textContent = rawText;
			return;
		}
		const frag = document.createDocumentFragment();
		const re = /("(?:\\u[a-zA-Z0-9]{4}|\\[^u]|[^\\"])*"(?:\s*:)?|\b(?:true|false|null)\b|-?\d+(?:\.\d*)?(?:[eE][+\-]?\d+)?)/g;
		let last = 0;
		let match;
		while ((match = re.exec(formatted)) !== null) {
			if (match.index > last) {
				frag.appendChild(document.createTextNode(formatted.slice(last, match.index)));
			}
			const tok = match[0];
			const span = document.createElement('span');
			if (tok.charAt(0) === '"') {
				span.className = /:$/.test(tok) ? 'wpi-c-json-k' : 'wpi-c-json-s';
			} else if (tok === 'true' || tok === 'false' || tok === 'null') {
				span.className = 'wpi-c-json-b';
			} else {
				span.className = 'wpi-c-json-n';
			}
			span.textContent = tok;
			frag.appendChild(span);
			last = re.lastIndex;
		}
		if (last < formatted.length) {
			frag.appendChild(document.createTextNode(formatted.slice(last)));
		}
		pre.textContent = '';
		pre.appendChild(frag);
	}

	function initCoreRedesign() {
		const root = document.querySelector('#wpi-core-redesign');
		if (!root || root.dataset.wpiReady === '1') {
			return;
		}
		root.dataset.wpiReady = '1';

		// Tabs
		const tabButtons = Array.from(root.querySelectorAll('[data-wpi-c-tab]'));
		const panels = {
			checks: root.querySelector('#wpi-c-panel-checks'),
			baseline: root.querySelector('#wpi-c-panel-baseline'),
			reports: root.querySelector('#wpi-c-panel-reports'),
		};
		const checksToolbar = root.querySelector('#wpi-c-checks-toolbar');

		const setTab = function (tab) {
			tabButtons.forEach(function (btn) {
				btn.setAttribute('aria-selected', btn.dataset.wpiCTab === tab ? 'true' : 'false');
			});
			Object.keys(panels).forEach(function (key) {
				if (panels[key]) {
					panels[key].hidden = key !== tab;
				}
			});
			if (checksToolbar) {
				checksToolbar.hidden = tab !== 'checks';
			}
		};

		tabButtons.forEach(function (btn) {
			btn.addEventListener('click', function () {
				setTab(btn.dataset.wpiCTab);
			});
		});

		const params = new URLSearchParams(window.location.search);
		if (params.has('wpi_detail') || params.has('wpi_history')) {
			setTab('reports');
		} else if (window.location.hash === '#wpi-core-baseline') {
			setTab('baseline');
		} else {
			setTab('checks');
		}

		// Checks filtering (KPI cards + segmented pills + domain meters + search)
		let activeFilter = 'all';
		let activeDomain = '';
		const searchInput = root.querySelector('#wpi-c-search');
		const clearDomainBtn = root.querySelector('#wpi-c-clear-domain');
		const emptyMsg = root.querySelector('#wpi-c-checks-empty');
		const checkItems = Array.from(root.querySelectorAll('[data-wpi-c-check]'));
		const groupWraps = Array.from(root.querySelectorAll('[data-wpi-c-group]'));
		const segBtns = Array.from(root.querySelectorAll('[data-wpi-c-seg]'));
		const kpiBtns = Array.from(root.querySelectorAll('[data-wpi-c-kpi]'));
		const domainBtns = Array.from(root.querySelectorAll('[data-wpi-c-domain]'));

		const applyChecksFilter = function () {
			const q = searchInput ? searchInput.value.trim().toLocaleLowerCase() : '';
			let visibleTotal = 0;

			checkItems.forEach(function (item) {
				const st = item.dataset.filterStatus || 'info';
				const dom = item.dataset.domain || '';
				const text = (item.dataset.search || '').toLocaleLowerCase();
				const okStatus = activeFilter === 'all' || st === activeFilter;
				const okDomain = !activeDomain || dom === activeDomain;
				const okText = !q || text.indexOf(q) !== -1;
				item.hidden = !(okStatus && okDomain && okText);
				if (!item.hidden) {
					visibleTotal++;
				}
			});

			groupWraps.forEach(function (grp) {
				const visibleInGroup = grp.querySelectorAll('[data-wpi-c-check]:not([hidden])').length;
				grp.hidden = visibleInGroup === 0;
				const countEl = grp.querySelector('[data-wpi-c-group-count]');
				if (countEl) {
					countEl.textContent = visibleInGroup + (visibleInGroup === 1 ? ' check' : ' checks');
				}
			});

			if (emptyMsg) {
				emptyMsg.hidden = visibleTotal !== 0;
			}
			segBtns.forEach(function (b) {
				b.setAttribute('aria-pressed', b.dataset.wpiCSeg === activeFilter ? 'true' : 'false');
			});
			kpiBtns.forEach(function (k) {
				k.dataset.active = k.dataset.wpiCKpi === activeFilter ? 'true' : 'false';
			});
			domainBtns.forEach(function (d) {
				d.dataset.selected = d.dataset.wpiCDomain === activeDomain ? 'true' : 'false';
			});
			if (clearDomainBtn) {
				clearDomainBtn.hidden = !activeDomain;
			}
		};

		segBtns.forEach(function (b) {
			b.addEventListener('click', function () {
				activeFilter = b.dataset.wpiCSeg || 'all';
				setTab('checks');
				applyChecksFilter();
			});
		});
		kpiBtns.forEach(function (k) {
			k.addEventListener('click', function () {
				activeFilter = k.dataset.wpiCKpi || 'all';
				setTab('checks');
				applyChecksFilter();
			});
		});
		root.querySelectorAll('[data-wpi-c-dist]').forEach(function (seg) {
			seg.addEventListener('click', function () {
				activeFilter = seg.dataset.wpiCDist || 'all';
				setTab('checks');
				applyChecksFilter();
			});
		});
		domainBtns.forEach(function (d) {
			d.addEventListener('click', function () {
				activeDomain = activeDomain === d.dataset.wpiCDomain ? '' : (d.dataset.wpiCDomain || '');
				setTab('checks');
				applyChecksFilter();
			});
		});
		if (clearDomainBtn) {
			clearDomainBtn.addEventListener('click', function () {
				activeDomain = '';
				applyChecksFilter();
			});
		}
		if (searchInput) {
			searchInput.addEventListener('input', applyChecksFilter);
			searchInput.addEventListener('keydown', function (e) {
				if (e.key === 'Escape') {
					searchInput.value = '';
					applyChecksFilter();
				}
			});
		}
		const resetBtn = root.querySelector('[data-wpi-c-reset]');
		if (resetBtn) {
			resetBtn.addEventListener('click', function () {
				activeFilter = 'all';
				activeDomain = '';
				if (searchInput) {
					searchInput.value = '';
				}
				applyChecksFilter();
			});
		}

		// Expand / Collapse all checks
		const expAll = root.querySelector('[data-wpi-c-expand-all]');
		const colAll = root.querySelector('[data-wpi-c-collapse-all]');
		if (expAll) {
			expAll.addEventListener('click', function () {
				checkItems.forEach(function (item) {
					if (!item.hidden) {
						item.open = true;
					}
				});
			});
		}
		if (colAll) {
			colAll.addEventListener('click', function () {
				checkItems.forEach(function (item) {
					item.open = false;
				});
			});
		}

		// Deep Scan Telemetry toggle
		const telBtn = root.querySelector('#wpi-c-telemetry-toggle');
		const telBody = root.querySelector('#wpi-c-telemetry-body');
		if (telBtn && telBody) {
			const toggleTel = function () {
				telBody.hidden = !telBody.hidden;
				telBtn.textContent = telBody.hidden ? (telBtn.dataset.openLabel || 'Telemetry ▾') : (telBtn.dataset.closeLabel || 'Telemetry ▴');
				telBtn.setAttribute('aria-expanded', telBody.hidden ? 'false' : 'true');
			};
			telBtn.addEventListener('click', toggleTel);
			root.querySelectorAll('[data-wpi-c-open-telemetry]').forEach(function (card) {
				card.addEventListener('click', function () {
					if (telBody.hidden) {
						toggleTel();
					}
					telBody.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
				});
			});
		}

		// Privacy footer disclosure
		const privBtn = root.querySelector('#wpi-c-privacy-toggle');
		const privBody = root.querySelector('#wpi-c-privacy-body');
		if (privBtn && privBody) {
			privBtn.addEventListener('click', function () {
				privBody.hidden = !privBody.hidden;
				privBtn.setAttribute('aria-expanded', privBody.hidden ? 'false' : 'true');
			});
		}

		// Developer details JSON syntax highlighting + Pretty/Compact + Copy
		root.querySelectorAll('[data-wpi-c-json]').forEach(function (wrap) {
			const pre = wrap.querySelector('pre');
			if (!pre) {
				return;
			}
			const raw = pre.textContent || '{}';
			renderJsonHighlighted(pre, raw, false);

			const prettyBtn = wrap.querySelector('[data-wpi-c-json-mode="pretty"]');
			const compactBtn = wrap.querySelector('[data-wpi-c-json-mode="compact"]');
			const copyBtn = wrap.querySelector('[data-wpi-c-json-copy]');

			if (prettyBtn && compactBtn) {
				prettyBtn.addEventListener('click', function () {
					prettyBtn.setAttribute('aria-pressed', 'true');
					compactBtn.setAttribute('aria-pressed', 'false');
					renderJsonHighlighted(pre, raw, false);
				});
				compactBtn.addEventListener('click', function () {
					prettyBtn.setAttribute('aria-pressed', 'false');
					compactBtn.setAttribute('aria-pressed', 'true');
					renderJsonHighlighted(pre, raw, true);
				});
			}
			if (copyBtn) {
				copyBtn.addEventListener('click', function () {
					let out = raw;
					try {
						out = JSON.stringify(JSON.parse(raw), null, 2);
					} catch (_) {}
					if (navigator.clipboard && navigator.clipboard.writeText) {
						navigator.clipboard.writeText(out).then(function () {
							const prev = copyBtn.textContent;
							copyBtn.textContent = copyBtn.dataset.copied || 'Copied';
							setTimeout(function () {
								copyBtn.textContent = prev;
							}, 1400);
						}).catch(function () {});
					}
				});
			}
		});

		// Baseline Diagnostics filtering + search + expand/collapse
		const bSearch = root.querySelector('#wpi-c-baseline-search');
		const bSegs = Array.from(root.querySelectorAll('[data-wpi-c-bseg]'));
		const bItems = Array.from(root.querySelectorAll('[data-wpi-c-baseline-item]'));
		const bEmpty = root.querySelector('#wpi-c-baseline-empty');
		let bFilter = 'all';

		const applyBaseline = function () {
			const q = bSearch ? bSearch.value.trim().toLocaleLowerCase() : '';
			let vis = 0;
			bItems.forEach(function (el) {
				const st = el.dataset.baselineStatus || '';
				const okS = bFilter === 'all' || st === bFilter;
				const okT = !q || (el.dataset.search || '').toLocaleLowerCase().indexOf(q) !== -1;
				el.hidden = !(okS && okT);
				if (!el.hidden) {
					vis++;
				}
			});
			if (bEmpty) {
				bEmpty.hidden = vis !== 0;
			}
			bSegs.forEach(function (btn) {
				btn.setAttribute('aria-pressed', btn.dataset.wpiCBseg === bFilter ? 'true' : 'false');
			});
		};
		bSegs.forEach(function (btn) {
			btn.addEventListener('click', function () {
				bFilter = btn.dataset.wpiCBseg || 'all';
				applyBaseline();
			});
		});
		if (bSearch) {
			bSearch.addEventListener('input', applyBaseline);
		}
		const bExp = root.querySelector('[data-wpi-c-baseline-expand]');
		const bCol = root.querySelector('[data-wpi-c-baseline-collapse]');
		if (bExp) {
			bExp.addEventListener('click', function () {
				bItems.forEach(function (el) {
					if (!el.hidden) {
						el.open = true;
					}
				});
			});
		}
		if (bCol) {
			bCol.addEventListener('click', function () {
				bItems.forEach(function (el) {
					el.open = false;
				});
			});
		}
		const bReset = root.querySelector('[data-wpi-c-baseline-reset]');
		if (bReset) {
			bReset.addEventListener('click', function () {
				bFilter = 'all';
				if (bSearch) {
					bSearch.value = '';
				}
				applyBaseline();
			});
		}

		applyChecksFilter();
	}

	if (window.wpiNavigation) {
		window.wpiNavigation.register('core', initCoreRedesign);
	}
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', initCoreRedesign);
	} else {
		initCoreRedesign();
	}
}());
