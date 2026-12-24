# CLEANUP-COMPONENTS-130 — Remove retired `Plugins & Themes` page and unused dependencies (v0.0.130)

Date: 2026-12-24 UTC. Following an architectural audit of the two WordPress submenu views — **`Plugins & Themes`** (`wpi_view=components`) and **`Plugins`** (`wpi_view=plugins`) — the owner approved removing the `Plugins & Themes` screen and cleaning up all unused dependencies while keeping every `Plugins` page function intact. No public release authorized.

## Reviewed source and release

- Batch branch `batch/cleanup-remove-components-130`, candidate commit `e67f5782cabbf94feca7c1e6c6b7cfa706986356`, merged into `main` at `d7e440e5b5f5d141902b3aa9b45a9ecebd4547a2`. Product tree `753de862d5fe1bf3ed26297eb4a136a47a3f6fe5`; version `0.0.130` synchronized across `site-internals/site-internals.php`, `site-internals/src/Admin/Menu.php`, and `site-internals/readme.txt`.
- Demo promotion on `demo/btcy-eu` at `eacb391051d0167d9489fc59fdc6a2773086211c`; identical product tree `753de862d5fe1bf3ed26297eb4a136a47a3f6fe5`, prior verified v0.0.129 recovery digest `a8027f0bdf7e86561e3a97f25cf5d3e28f7ffd2cf48089171c549c5e12072169` retained.
- Live demo deployment [workflow 51637320073, job 159611106863](https://github.com/UIBMS/SiteInternals/actions/runs/51637320073/job/159611106863) completed successfully at `17:49:14 UTC` (packaging, recovery verification, full packaged PHP lint, authenticated in-place replacement, read-only `Plugins` + Inspector + custom asset path + WPVulnerability verification, `Overview` Plugins card check, legacy `wpi_view=components` → `plugins` alias check, 12-section Full Site Report check, and settings/rating-stamp preservation all passed). No live scan, maintenance action, or reset performed.

## Removals and decoupling

1. **Deleted unused `Plugins & Themes` product files (6):**
   - `site-internals/src/Admin/Components.php`, `src/Admin/ComponentActions.php`, `src/Admin/ComponentText.php`
   - `site-internals/src/Diagnostics/Components.php`, `src/Diagnostics/ComponentReport.php`
   - `site-internals/assets/js/component-advisory.js`
2. **Deleted obsolete component test/review harnesses (8):**
   - `scripts/test-components.sh`, `tests/components.php`, `tests/components-wordpress.php`, `tests/component-work.php`, `tests/component-work-wordpress.php`, `tests/render-components.php`, `tests/review-components.py`, `tests/review-components-mobile.py`
3. **Preserved & decoupled shared `Plugins` (`wpi_view=plugins`) dependencies:**
   - `ComponentAccess`: retained `'components.plugins'` access gate (`manage_options`, `activate_plugins`, and multisite network rules).
   - `ComponentWork`: decoupled from deleted `ComponentReport` (inlined `validRow()`) and trimmed dead `Plugins & Themes` methods while preserving `SELF`, `allowed()`, `store()`, `validToken()`, `prefs()`, `cache()`, `installedPluginAction()`, `perform('components.plugins', 'refresh', [])`, and maintenance ledger helpers.
   - `ComponentAdvisory`: updated `allowed()` to check `ComponentAccess::allowed('components.plugins')` only (no longer requiring retired `components.themes`), removed obsolete `scan($token)`/`candidates()`/`CATEGORY`, and kept `scanInstalled()`, `read()`, `installedSlug()`, and `key()` intact.
   - `ComponentInventory`: trimmed to bounded plugin header verification and version parsing (`HEADER_CAP`, `budget()`, `complete()`, `version()`, `stable()`, `display()`, `roots()`, `header()`, `installedPluginHeader()`, `verifyHeader()`).
   - `CoreReportStore`, `CoreAccess`, `Storage`, and `History\Contract`: removed dead `uibms_wpi_components` dispatch and UI entries without dropping existing database tables or breaking `Storage::COMPONENT_ACCESS_VERSION = 2` upgrade compatibility or historical ledger row schema (`'components'` retained in `Contract::METHODS`; `CoreAccess` hides legacy `components.*` rows).
4. **Updated navigation, Overview, reporting, monitoring, and CSS:**
   - Removed `admin_post_wpi_component_work`, `component-advisory.js` enqueue, 8 `components.*` diagnostic groups, `components` nav entry, and 215 lines of unused `.wpi-component*` CSS.
   - Added graceful legacy bookmark alias in `Dashboard` (`wpi_view=components` → `plugins`).
   - Repointed the 2nd `Overview` card (`data-overview-card="plugins"`) and `SiteInformation` link to `wpi_view=plugins` using read-only `get_plugins()`, cached `update_plugins` transient, and retained `ComponentAdvisory::read()` records (no scan or network calls).
   - Removed retired `components` section from `FullSiteReport` (now 12 report sections) and `History` filters; updated `PhpStats` lane classification from `wpi_component_work` to `wpi_plugin_manage`.

## Evidence and limits

- **PHP 7.4.33 local lint:** 114/114 first-party PHP files, 0 failures.
- **Pinned Plugin Check `plugin-review.xml` ruleset (annotations enabled, PHP 7.4.33):** 114/114 first-party PHP files checked, **0 errors, 0 warnings**.
- **JS syntax (`node --check`):** 7/7 first-party JS files passed.
- **Local PHP 7.4.33 smoke & Inspector proofs:** End-to-end render verification confirmed `Overview` (`data-overview-card="plugins"`, no `components` nav/card), `Plugins` (`wpi-plugin-management`, `Known vulnerabilities`, `Custom asset path`), legacy alias `wpi_view=components` → `plugins`, `FullSiteReport` (no `components` checkbox), `History` (no `Themes & Plugins` area), and `ComponentAccess`/`ComponentWork`/`ComponentAdvisory`/`ComponentInventory`/`CoreAccess` contracts. Inspector proofs (`inspector-accuracy-proof.php`, `inspector-compatibility-proof.php`, `inspector-scoring-proof.php`, `plugin-inspection-controller.php`) passed.
- **Git blob line endings:** Verified 0 `\r` bytes across all committed blobs on `main` and `demo/btcy-eu`.
- **Ubuntu 24.04 packaging & live `btcy.eu` verification (job 159611106863):** Full packaged PHP lint, exact tree & ZIP verification, `v0.0.129` recovery archive verification, and live read-only `Plugins`/Overview/alias/Report/settings/rating-stamp checks all passed.
- **Limitations disclosed:** Routine GitHub CI remains suspended per owner policy. Local Windows CRLF checkout invalidated `NativeStandards::verifyTree()` in `inspector-context-worker-proof.php`/`plugin-inspection-progressive.php` (Git blobs remain LF-only). Local MySQL integration tests and live interactive plugin maintenance mutations (activate/auto-update/WPVulnerability network calls) were not executed against `btcy.eu` per read-only deployment policy; manual owner recheck of live Plugin Check and interactive `Plugins` controls remains with owner.
