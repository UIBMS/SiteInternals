/* Frontend Analyzer redesign interactions: 4-tab workspace, asset filtering/sorting,
 * expandable 5-cell metadata strips, and searchable Public content popover. */
(function () {
	'use strict';

	function tabs() {
		const root = document.querySelector('#wpi-frontend-redesign');
		if (!root) {
			return;
		}
		const buttons = Array.from(root.querySelectorAll('[data-wpi-f-tab]'));
		if (!buttons.length) {
			return;
		}
		const panels = {
			advisor: root.querySelector('#wpi-f-panel-advisor'),
			inventory: root.querySelector('#wpi-f-panel-inventory'),
			headers: root.querySelector('#wpi-f-panel-headers'),
			method: root.querySelector('#wpi-f-panel-method'),
		};
		const setTab = function (tab) {
			buttons.forEach(function (b) {
				b.setAttribute('aria-selected', b.dataset.wpiFTab === tab ? 'true' : 'false');
			});
			Object.keys(panels).forEach(function (k) {
				if (panels[k]) {
					panels[k].hidden = k !== tab;
				}
			});
		};
		buttons.forEach(function (b) {
			b.addEventListener('click', function () {
				setTab(b.dataset.wpiFTab);
			});
		});
		root.querySelectorAll('[data-wpi-f-jump]').forEach(function (btn) {
			btn.addEventListener('click', function () {
				setTab(btn.dataset.wpiFJump);
				const target = panels[btn.dataset.wpiFJump];
				if (target) {
					target.scrollIntoView({ block: 'start', behavior: 'smooth' });
				}
			});
		});
	}

	function beautifyCss(raw) {
		let out = '';
		let indent = 0;
		let inStr = '';
		let inComment = false;
		let inRule = 0;
		let inPropValue = false;
		let paren = 0;
		const pad = function () {
			return '  '.repeat(Math.max(0, indent));
		};
		for (let i = 0; i < raw.length; i++) {
			const ch = raw[i];
			const next = raw[i + 1] || '';
			if (inComment) {
				out += ch;
				if (ch === '*' && next === '/') {
					out += '/';
					i++;
					inComment = false;
				}
				continue;
			}
			if (inStr) {
				out += ch;
				if (ch === '\\' && next) {
					out += next;
					i++;
				} else if (ch === inStr) {
					inStr = '';
				}
				continue;
			}
			if (ch === '/' && next === '*') {
				inComment = true;
				out += '/*';
				i++;
				continue;
			}
			if (ch === '"' || ch === "'") {
				inStr = ch;
				out += ch;
				continue;
			}
			if (ch === '(') {
				paren++;
				out += ch;
				continue;
			}
			if (ch === ')') {
				paren = Math.max(0, paren - 1);
				out += ch;
				continue;
			}
			if (ch === '{' && paren === 0) {
				out = out.trimEnd() + ' {\n';
				indent++;
				inRule++;
				inPropValue = false;
				out += pad();
				while (raw[i + 1] === ' ' || raw[i + 1] === '\t' || raw[i + 1] === '\n' || raw[i + 1] === '\r') {
					i++;
				}
				continue;
			}
			if (ch === '}' && paren === 0) {
				indent = Math.max(0, indent - 1);
				inRule = Math.max(0, inRule - 1);
				inPropValue = false;
				out = out.trimEnd() + '\n' + pad() + '}\n' + (indent > 0 ? pad() : '');
				while (raw[i + 1] === ' ' || raw[i + 1] === '\t' || raw[i + 1] === '\n' || raw[i + 1] === '\r') {
					i++;
				}
				continue;
			}
			if (ch === ';' && paren === 0) {
				inPropValue = false;
				out = out.trimEnd() + ';\n' + pad();
				while (raw[i + 1] === ' ' || raw[i + 1] === '\t' || raw[i + 1] === '\n' || raw[i + 1] === '\r') {
					i++;
				}
				continue;
			}
			if (ch === ':' && inRule > 0 && paren === 0 && !inPropValue && next !== ':' && raw[i - 1] !== ':') {
				out += ': ';
				inPropValue = true;
				while (raw[i + 1] === ' ' || raw[i + 1] === '\t') {
					i++;
				}
				continue;
			}
			if (ch === '\r' || ch === '\n') {
				continue;
			}
			out += ch;
		}
		return out.trim();
	}

	function beautifyJs(raw) {
		let out = '';
		let indent = 0;
		let inStr = '';
		let inLine = false;
		let inBlock = false;
		let paren = 0;
		const pad = function () {
			return '  '.repeat(Math.max(0, indent));
		};
		for (let i = 0; i < raw.length; i++) {
			const ch = raw[i];
			const next = raw[i + 1] || '';
			if (inLine) {
				out += ch;
				if (ch === '\n') {
					inLine = false;
					out += pad();
				}
				continue;
			}
			if (inBlock) {
				out += ch;
				if (ch === '*' && next === '/') {
					out += '/';
					i++;
					inBlock = false;
				}
				continue;
			}
			if (inStr) {
				out += ch;
				if (ch === '\\' && next) {
					out += next;
					i++;
				} else if (ch === inStr) {
					inStr = '';
				}
				continue;
			}
			if (ch === '/' && next === '/') {
				inLine = true;
				out += '//';
				i++;
				continue;
			}
			if (ch === '/' && next === '*') {
				inBlock = true;
				out += '/*';
				i++;
				continue;
			}
			if (ch === '"' || ch === "'" || ch === '`') {
				inStr = ch;
				out += ch;
				continue;
			}
			if (ch === '(') {
				paren++;
				out += ch;
				continue;
			}
			if (ch === ')') {
				paren = Math.max(0, paren - 1);
				out += ch;
				continue;
			}
			if (ch === '{') {
				out = out.trimEnd() + ' {\n';
				indent++;
				out += pad();
				while (raw[i + 1] === ' ' || raw[i + 1] === '\t' || raw[i + 1] === '\n' || raw[i + 1] === '\r') {
					i++;
				}
				continue;
			}
			if (ch === '}') {
				indent = Math.max(0, indent - 1);
				out = out.trimEnd() + '\n' + pad() + '}';
				if (next && next !== ';' && next !== ',' && next !== ')' && next !== '}') {
					out += '\n' + pad();
				}
				while (raw[i + 1] === ' ' || raw[i + 1] === '\t' || raw[i + 1] === '\n' || raw[i + 1] === '\r') {
					i++;
				}
				continue;
			}
			if (ch === ';' && paren === 0) {
				out = out.trimEnd() + ';\n' + pad();
				while (raw[i + 1] === ' ' || raw[i + 1] === '\t' || raw[i + 1] === '\n' || raw[i + 1] === '\r') {
					i++;
				}
				continue;
			}
			if (ch === '\r' || ch === '\n') {
				continue;
			}
			out += ch;
		}
		return out.trim();
	}

	function formatCode(raw, lang) {
		if (lang === 'json') {
			try {
				return JSON.stringify(JSON.parse(raw), null, 2);
			} catch (_) {
				return raw;
			}
		}
		if (lang === 'css') {
			return beautifyCss(raw);
		}
		return beautifyJs(raw);
	}

	function highlightCodeNode(pre, raw, lang, formatted) {
		const text = formatted ? formatCode(raw, lang) : raw;
		const frag = document.createDocumentFragment();
		let re;
		if (lang === 'json') {
			re = /("(?:\\u[a-zA-Z0-9]{4}|\\[^u]|[^\\"])*"(?:\s*:)?|\b(?:true|false|null)\b|-?\d+(?:\.\d*)?(?:[eE][+\-]?\d+)?)/g;
		} else if (lang === 'css') {
			re = /(\/\*[\s\S]*?\*\/|(?:--[a-zA-Z0-9-]+|[a-z-]+)(?=\s*:)|#[0-9a-fA-F]{3,8}\b)/g;
		} else {
			re = /(\/\/[^\n]*|\/\*[\s\S]*?\*\/|'(?:\\.|[^'\\])*'|"(?:\\.|[^"\\])*"|\b(?:const|let|var|for|of|in|if|else|return|function|async|await|new|true|false|null)\b)/g;
		}
		let last = 0;
		let m;
		while ((m = re.exec(text)) !== null) {
			if (m.index > last) {
				frag.appendChild(document.createTextNode(text.slice(last, m.index)));
			}
			const tok = m[0];
			const span = document.createElement('span');
			if (tok.startsWith('/*') || tok.startsWith('//')) {
				span.className = 'wpi-f-tok-c';
			} else if (lang === 'json') {
				if (tok.startsWith('"')) {
					span.className = /:$/.test(tok) ? 'wpi-f-tok-k' : 'wpi-f-tok-s';
				} else if (tok === 'true' || tok === 'false' || tok === 'null') {
					span.className = 'wpi-f-tok-k';
				} else {
					span.className = 'wpi-f-tok-n';
				}
			} else if (lang === 'css') {
				span.className = tok.startsWith('#') ? 'wpi-f-tok-n' : 'wpi-f-tok-k';
			} else {
				span.className = (tok.startsWith("'") || tok.startsWith('"')) ? 'wpi-f-tok-s' : 'wpi-f-tok-k';
			}
			span.textContent = tok;
			frag.appendChild(span);
			last = re.lastIndex;
		}
		if (last < text.length) {
			frag.appendChild(document.createTextNode(text.slice(last)));
		}
		pre.textContent = '';
		pre.appendChild(frag);
	}

	function initCodePreviews(panel) {
		panel.querySelectorAll('[data-wpi-f-code]').forEach(function (wrap) {
			const pre = wrap.querySelector('pre.wpi-f-code-pre');
			const formatBtn = wrap.querySelector('[data-wpi-f-format]');
			const wrapBtn = wrap.querySelector('[data-wpi-f-wrap]');
			const copyBtn = wrap.querySelector('[data-wpi-f-copy]');
			if (!pre) {
				return;
			}
			const raw = pre.textContent || '';
			const lang = wrap.dataset.wpiFCode || 'js';
			let isFormatted = lang === 'json';
			if (formatBtn) {
				formatBtn.setAttribute('aria-pressed', isFormatted ? 'true' : 'false');
			}
			highlightCodeNode(pre, raw, lang, isFormatted);
			wrap.addEventListener('click', function (e) {
				e.stopPropagation();
			});
			if (formatBtn) {
				formatBtn.addEventListener('click', function () {
					isFormatted = !isFormatted;
					formatBtn.setAttribute('aria-pressed', isFormatted ? 'true' : 'false');
					highlightCodeNode(pre, raw, lang, isFormatted);
				});
			}
			if (wrapBtn) {
				wrapBtn.addEventListener('click', function () {
					const on = pre.classList.toggle('is-wrap');
					wrapBtn.setAttribute('aria-pressed', on ? 'true' : 'false');
				});
			}
			if (copyBtn) {
				copyBtn.addEventListener('click', function () {
					if (!navigator.clipboard || !navigator.clipboard.writeText) {
						return;
					}
					const payload = isFormatted ? formatCode(raw, lang) : raw;
					navigator.clipboard.writeText(payload).then(function () {
						const prev = copyBtn.textContent;
						copyBtn.textContent = copyBtn.dataset.copied || 'Copied';
						setTimeout(function () {
							copyBtn.textContent = prev;
						}, 1400);
					}).catch(function () {});
				});
			}
		});
	}

	function inventory() {
		const panel = document.querySelector('#wpi-dashboard[data-wpi-view="frontend"] [data-frontend-inventory]');
		const toolbar = panel ? panel.querySelector('[data-frontend-filters]') : null;
		if (!panel || !toolbar) {
			return;
		}
		const rows = Array.from(panel.querySelectorAll('[data-frontend-row]'));
		const body = panel.querySelector('tbody');
		const search = toolbar.querySelector('[data-frontend-search]');
		const kindBtns = Array.from(toolbar.querySelectorAll('[data-wpi-f-kind]'));
		const source = toolbar.querySelector('[data-frontend-source]');
		const sort = toolbar.querySelector('[data-frontend-sort]');
		const empty = panel.querySelector('[data-frontend-empty]');
		const visible = panel.querySelector('[data-frontend-visible]');
		if (!body || !search || !source || !sort || !empty || !visible) {
			return;
		}

		let activeKind = '';
		const data = rows.map(function (row) {
			const detail = row.nextElementSibling;
			return {
				row: row,
				detail: detail && detail.matches('[data-frontend-detail]') ? detail : null,
				opened: false,
				order: Number(row.dataset.order),
				kind: row.dataset.kind || '',
				source: row.dataset.source || '',
				bytes: row.dataset.bytes === '' ? null : Number(row.dataset.bytes),
				duplicate: row.dataset.duplicate === '1',
				text: (row.dataset.search || row.textContent || '').toLocaleLowerCase(),
			};
		});

		const toggleRow = function (item) {
			if (!item.detail) {
				return;
			}
			item.opened = !item.opened;
			item.row.setAttribute('aria-expanded', item.opened ? 'true' : 'false');
			item.detail.hidden = item.row.hidden || !item.opened;
		};

		data.forEach(function (item) {
			item.row.addEventListener('click', function () {
				toggleRow(item);
			});
			item.row.addEventListener('keydown', function (e) {
				if (e.key === 'Enter' || e.key === ' ') {
					e.preventDefault();
					toggleRow(item);
				}
			});
		});

		const applySort = function () {
			const ordered = data.slice().sort(function (a, b) {
				if (sort.value === 'type') {
					return a.kind.localeCompare(b.kind) || (a.order - b.order);
				}
				if (sort.value === 'size-asc' || sort.value === 'size-desc') {
					if (a.bytes === null || b.bytes === null) {
						return a.bytes === b.bytes ? (a.order - b.order) : (a.bytes === null ? 1 : -1);
					}
					return (sort.value === 'size-asc' ? a.bytes - b.bytes : b.bytes - a.bytes) || (a.order - b.order);
				}
				return a.order - b.order;
			});
			ordered.forEach(function (item) {
				body.appendChild(item.row);
				if (item.detail) {
					body.appendChild(item.detail);
				}
			});
		};

		const applyFilters = function () {
			const q = search.value.trim().toLocaleLowerCase();
			let matches = 0;
			data.forEach(function (item) {
				const selSrc = source.value;
				const srcOk = !selSrc || (selSrc === 'unverified' ? item.bytes === null : (selSrc === 'duplicate' ? item.duplicate : item.source === selSrc));
				const kindOk = !activeKind || item.kind === activeKind;
				const textOk = !q || item.text.indexOf(q) !== -1;
				item.row.hidden = !(srcOk && kindOk && textOk);
				if (item.detail) {
					item.detail.hidden = item.row.hidden || !item.opened;
				}
				if (!item.row.hidden) {
					matches++;
				}
			});
			visible.textContent = matches.toLocaleString();
			empty.hidden = matches !== 0;
		};

		kindBtns.forEach(function (btn) {
			btn.addEventListener('click', function () {
				activeKind = btn.dataset.wpiFKind || '';
				kindBtns.forEach(function (b) {
					b.setAttribute('aria-pressed', b.dataset.wpiFKind === activeKind ? 'true' : 'false');
				});
				applyFilters();
			});
		});
		search.addEventListener('input', applyFilters);
		source.addEventListener('change', applyFilters);
		sort.addEventListener('change', function () {
			applySort();
			applyFilters();
		});
		initCodePreviews(panel);
		applyFilters();
	}

	function combo() {
		const host = document.querySelector('#wpi-dashboard[data-wpi-view="frontend"] [data-frontend-combo]');
		const read = window.wpiNavigation && window.wpiNavigation.read;
		if (!host || typeof read !== 'function') {
			return;
		}
		const dropdown = host.querySelector('details');
		const summary = dropdown ? dropdown.querySelector('summary') : null;
		const label = host.querySelector('[data-frontend-current]');
		const form = host.querySelector('[data-frontend-combo-search]');
		const select = host.querySelector('#wpi-frontend-page');
		const options = host.querySelector('[data-frontend-combo-options]');
		const search = form ? form.querySelector('input[type="search"]') : null;
		const type = form ? form.querySelector('select') : null;
		const paging = host.querySelector('[data-frontend-combo-pages]');
		const status = host.querySelector('[data-frontend-combo-status]');
		const msgEl = host.querySelector('[data-frontend-combo-messages]');
		const messages = msgEl ? msgEl.dataset : {};
		if (!dropdown || !summary || !label || !form || !select || !options || !search || !type || !paging || !status) {
			return;
		}

		let timer;
		let controller = null;
		let serial = 0;
		let alive = true;
		let chosen = select.value || 'home';
		let chosenLabel = (select.selectedOptions[0] && select.selectedOptions[0].textContent.trim()) || label.textContent;

		const say = function (val) {
			status.textContent = val;
			status.hidden = !val;
		};
		const cancel = function () {
			clearTimeout(timer);
			++serial;
			if (controller) {
				controller.abort();
				controller = null;
			}
		};
		const pick = function (value, text) {
			chosen = value;
			chosenLabel = text;
			select.replaceChildren(new Option(text, value, true, true));
			label.textContent = text;
			options.querySelectorAll('button[data-value]').forEach(function (btn) {
				btn.setAttribute('aria-pressed', String(btn.dataset.value === value));
			});
			dropdown.open = false;
			summary.focus({ preventScroll: true });
		};
		const draw = function (sourceSelect) {
			const frag = document.createDocumentFragment();
			Array.from(sourceSelect.children).forEach(function (child) {
				const isGroup = child.tagName === 'OPTGROUP';
				if (isGroup) {
					const heading = document.createElement('div');
					heading.className = 'wpi-frontend-option-group';
					heading.textContent = child.label;
					frag.appendChild(heading);
				}
				const opts = isGroup ? Array.from(child.children) : [child];
				opts.forEach(function (opt) {
					if (opt.tagName !== 'OPTION' || opt.disabled) {
						return;
					}
					const btn = document.createElement('button');
					btn.type = 'button';
					btn.dataset.value = opt.value;
					btn.setAttribute('aria-pressed', String(opt.value === chosen));
					const titleSpan = document.createElement('span');
					titleSpan.textContent = opt.textContent.trim();
					btn.appendChild(titleSpan);
					if (opt.dataset.slug) {
						const small = document.createElement('small');
						small.textContent = opt.dataset.slug;
						btn.appendChild(small);
					}
					frag.appendChild(btn);
				});
			});
			options.replaceChildren(frag);
		};

		draw(select);
		select.hidden = true;
		options.hidden = false;
		label.textContent = chosenLabel;

		const target = function () {
			const url = new URL(form.getAttribute('action'), window.location.href);
			url.search = new URLSearchParams(new FormData(form)).toString();
			return url;
		};
		const lookup = async function (url) {
			cancel();
			const token = serial;
			controller = new AbortController();
			say(messages.loading || 'Searching…');
			try {
				const doc = await read(url, controller.signal);
				if (!alive || !dropdown.open || token !== serial) {
					return;
				}
				const fresh = doc.querySelector('#wpi-frontend-page');
				const nextFoot = doc.querySelector('[data-frontend-combo-pages]');
				if (!fresh || !nextFoot) {
					throw new Error('picker');
				}
				draw(fresh);
				paging.replaceChildren.apply(paging, Array.from(nextFoot.childNodes).map(function (n) {
					return document.importNode(n, true);
				}));
				say('');
			} catch (_) {
				if (alive && token === serial) {
					say(messages.failed || 'Search failed.');
				}
			} finally {
				if (token === serial) {
					controller = null;
				}
			}
		};

		const onSubmit = function (e) {
			e.preventDefault();
			lookup(target());
		};
		const onChange = function () {
			cancel();
			timer = setTimeout(function () {
				lookup(target());
			}, 300);
		};
		const onPick = function (e) {
			const btn = e.target.closest('button[data-value]');
			if (btn && options.contains(btn)) {
				const t = btn.querySelector('span');
				pick(btn.dataset.value, t ? t.textContent : btn.textContent);
			}
		};
		const onPage = function (e) {
			const link = e.target.closest('a[href]');
			if (link && paging.contains(link)) {
				e.preventDefault();
				lookup(new URL(link.href, window.location.href));
			}
		};
		const onToggle = function () {
			if (dropdown.open) {
				search.focus({ preventScroll: true });
			} else {
				cancel();
				say('');
			}
		};
		const onKey = function (e) {
			if (e.key === 'Escape' && dropdown.open) {
				e.preventDefault();
				dropdown.open = false;
				summary.focus({ preventScroll: true });
			}
		};
		const onOutside = function (e) {
			if (dropdown.open && !dropdown.contains(e.target)) {
				dropdown.open = false;
			}
		};

		form.addEventListener('submit', onSubmit);
		search.addEventListener('input', onChange);
		type.addEventListener('change', onChange);
		options.addEventListener('click', onPick);
		paging.addEventListener('click', onPage);
		dropdown.addEventListener('toggle', onToggle);
		dropdown.addEventListener('keydown', onKey);
		document.addEventListener('click', onOutside);

		return function () {
			alive = false;
			cancel();
			form.removeEventListener('submit', onSubmit);
			search.removeEventListener('input', onChange);
			type.removeEventListener('change', onChange);
			options.removeEventListener('click', onPick);
			paging.removeEventListener('click', onPage);
			dropdown.removeEventListener('toggle', onToggle);
			dropdown.removeEventListener('keydown', onKey);
			document.removeEventListener('click', onOutside);
		};
	}

	function init() {
		tabs();
		const stopCombo = combo();
		inventory();
		return function () {
			if (stopCombo) {
				stopCombo();
			}
		};
	}

	if (window.wpiNavigation) {
		window.wpiNavigation.register('frontend', init);
	} else {
		init();
	}
}());
