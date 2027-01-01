/* Settings redesign interactivity — strictly scoped to #wpi-dashboard[data-wpi-view="settings"]. */
(function () {
	'use strict';

	function selectedRadio(root) {
		var checked = root.querySelector('input.wpi-infra-choice[name="wpi_settings_category"]:checked');
		return checked ? checked.value : '';
	}

	function syncSharedSave(root, cat) {
		var bar = root.querySelector('[data-wpi-st-shared-save]');
		if (!bar) return;
		var hide = cat === 'privacy' || cat === 'integrations';
		bar.hidden = hide;

		var note = bar.querySelector('[data-wpi-st-save-note]');
		if (!note) return;
		if (cat === 'display') {
			note.textContent = note.dataset.displayText || 'Saves personal Information display preferences.';
		} else {
			note.textContent = note.dataset.monitoringText || 'Saves Infrastructure & PHP display preferences.';
		}
	}

	function syncKpis(root, cat) {
		root.querySelectorAll('[data-wpi-st-kpi]').forEach(function (kpi) {
			var isPrimary = kpi.dataset.wpiStKpiPrimary === '1';
			kpi.classList.toggle('is-active', isPrimary && kpi.dataset.wpiStKpi === cat);
		});
	}

	function syncRadioLabels(root) {
		root.querySelectorAll('.wpi-infra-radio-stack label, #wpi-automation .wpi-automation-form fieldset label').forEach(function (label) {
			var input = label.querySelector('input[type="radio"]');
			if (input) {
				label.classList.toggle('is-checked', input.checked);
			}
		});
	}

	function init() {
		var root = document.getElementById('wpi-dashboard');
		if (!root || root.dataset.wpiView !== 'settings') return;

		var activeFromDom = selectedRadio(root);
		if (!activeFromDom) {
			var currentLink = root.querySelector('.wpi-infra-category[aria-current="page"]');
			if (currentLink && currentLink.dataset.wpiStCat) {
				activeFromDom = currentLink.dataset.wpiStCat;
			}
		}

		syncSharedSave(root, activeFromDom);
		if (activeFromDom) syncKpis(root, activeFromDom);
		syncRadioLabels(root);

		var resetCheck = root.querySelector('input[name="wpi_inspector_reset_confirm"]');
		var resetBtn = root.querySelector('.wpi-inspector-reset-button');
		if (resetCheck && resetBtn) {
			resetBtn.disabled = !resetCheck.checked;
			if (resetCheck.dataset.wpiStBound !== '1') {
				resetCheck.dataset.wpiStBound = '1';
				resetCheck.addEventListener('change', function () {
					resetBtn.disabled = !resetCheck.checked;
				});
			}
		}

		if (root.dataset.wpiSettingsInit === '1') return;
		root.dataset.wpiSettingsInit = '1';

		root.addEventListener('change', function (e) {
			if (root.dataset.wpiView !== 'settings') return;
			var target = e.target;
			if (target && target.matches('input.wpi-infra-choice[name="wpi_settings_category"]')) {
				syncSharedSave(root, target.value);
				syncKpis(root, target.value);
			}
			if (target && target.type === 'radio') {
				syncRadioLabels(root);
			}
		});

		root.addEventListener('toggle', function (e) {
			if (root.dataset.wpiView !== 'settings') return;
			var det = e.target;
			if (!det || !det.matches('details.wpi-module-confirm')) return;
			var sum = det.querySelector('summary[data-wpi-open-label]');
			if (sum) {
				sum.textContent = det.open ? sum.dataset.wpiOpenLabel : sum.dataset.wpiClosedLabel;
			}
		}, true);

		root.addEventListener('click', function (e) {
			if (root.dataset.wpiView !== 'settings') return;
			var kpi = e.target.closest('[data-wpi-st-kpi]');
			if (!kpi) return;
			var cat = kpi.dataset.wpiStKpi;
			if (!cat) return;

			var radio = root.querySelector('#wpi-settings-select-' + cat);
			if (radio) {
				e.preventDefault();
				radio.checked = true;
				radio.dispatchEvent(new Event('change', { bubbles: true }));
				var targetSel = kpi.dataset.wpiStKpiTarget || ('#wpi-settings-pane-' + cat);
				var pane = root.querySelector(targetSel);
				if (pane) pane.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
				return;
			}

			var link = root.querySelector('.wpi-infra-category[data-wpi-st-cat="' + cat + '"]');
			if (link && link.getAttribute('href')) {
				e.preventDefault();
				link.click();
			}
		});
	}

	window.wpiInitSettingsPage = init;
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
