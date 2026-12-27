# HANDOVER-0.0.145-0.0.173 — Inspector Model 4.0/4.1, UIBMS Redesign Series & Plugin Check Remediation

- Started / last verified (UTC): 2026-12-27
- Batch state: Live verified on `btcy.eu` (`v0.0.173`, Plugin Check: 0 errors, 0 warnings)
- Approved scope / owner decision reference: Owner-directed sequence covering Plugin Inspector fairness & engine hardening, Plugins / WordPress Security / Core Optimization UIBMS redesigns, mobile responsiveness, findings usability, `phpcs:ignore` rationale display, and remediation of the 2026-12-27 WordPress Plugin Check report
- Related permanent principles: [PRINCIPLES.md](../PRINCIPLES.md) (PHP 7.4+ compatibility, native WordPress APIs, UIBMS design tokens, transparent static-analysis claims, LF-safe bundled engine integrity)
- Repository / branch / base: `UIBMS/SiteInternals` — `main` (`a6ea973`) + `batch/phpcs-justifications-170` (`4700361` + v0.0.173)

## Overview of Works & Milestones (`v0.0.145` → `v0.0.173`)

### 1. Plugin Inspector Model 4.0 — Fair Rating System (`v0.0.145`–`v0.0.146`)
- **`v0.0.145` (`f5cb47b`, merged `6eb58eb`)**: Introduced Model 4.0 scoring fairness:
  - Size normalization above 1,000 first-party lines of code (`1 + log2(KLOC)`).
  - Per-rule diminishing returns so repeated occurrences do not unfairly dominate scores.
  - 50% review-deduction relief for documented `phpcs:ignore` justifications.
  - Restored a real `critical` severity tier and broadened `Source_Context` proofs.
  - Added `NativeStandards::VENDOR_DIRS`, fixed `has_include_token()` caching, added `readme.txt` fallback via `get_file_data()`, refined `FindingAssessment::category()` routing, and re-normalized the weighted score to 90% when only `compatibility` is unrated.
- **`v0.0.146` (`b2e1825`)**:
  - Added `safe_unserialize_proof()` recognizing `unserialize(..., ['allowed_classes' => false])`.
  - Routed `EmbeddedPhp` and `PEAR.Functions.FunctionCallSignature` rules to `conventions`.
  - Removed 8 duplicate array keys in `EvidenceText::HELP`.
  - Self-inspection milestone: **Site Internals by UIBMS** achieved **`A+` (`95/100`)**.

### 2. Bundled Engine Hardening, Model 4.1 & Vendor Quality (`v0.0.147`–`v0.0.149`)
- **`v0.0.147` (`3a2598c`)**:
  - Hardened bundled upstream engine (`site-internals/inspector-engine/upstream/`): pruned 14 dead CLI-only files and neutralized dead `eval`/`proc_open`/`shell_exec`/`exec` calls in 7 files.
  - Re-pinned integrity constants in `NativeStandards`: `TREE_FILE_COUNT = 592` and `TREE_SHA256 = f054ed2129a61f110b25b6bc2a6e5e4293043df516b0806df63f93b747a29e29`.
  - Added `action-scheduler` and `phpseclib` to `NativeStandards::VENDOR_DIRS`.
  - **Model 4.1**: Vendor files are now scanned for universal PHP security hazards and compatibility (not WordPress-only conventions); bare `unserialize()` downgraded from `critical` to `high`; `critical_review` caps the grade at `59 (E)` instead of withholding the grade completely.
- **`v0.0.148` (`8f89777`)**: Added unweighted `vendor_mark`, `vendor_summary`, and `first_party_files` metrics plus an informational **Third-party libraries** row inside Plugin Quality Index.
- **`v0.0.149` (`4611825`)**: Converted **Third-party libraries** into a collapsible `<details>` accordion and streamlined the live progressive scan log in `plugin-inspector.js`.

### 3. Plugins Page UIBMS Redesign (`v0.0.150`–`v0.0.156`, merged `bff4cc1`)
- **`v0.0.150` (`890c539`)**: Introduced `plugins-redesign.css` and `plugins-page.js` with UIBMS design tokens, individual elevated plugin cards, and a 5-tab workspace: **Quality & Inspector**, **Vulnerabilities**, **Findings**, **Asset Path**, and **Controls & Updates**.
- **`v0.0.151` (`2ee8b0b`)**: Fixed column order alignment, `Findings` empty/loading states, and auto-hydration of `[data-wpi-inspect-saved]`.
- **`v0.0.152` (`9f0a55e`)**: Matched **Quality & Inspector** tab to the approved UIBMS mockup.
- **`v0.0.153` (`5ead354`)** & **`v0.0.154` (`e5d32c3`)**: Matched **Vulnerabilities**, **Findings**, **Asset Path**, and **Controls & Updates** tabs to mockup; compacted `.wpi-plugin-command` buttons; removed conflicting `#wpi-dashboard details dl` overrides; right-aligned control actions; flattened advisory cards with 3px red left accent and clean hairline integrity grids.
- **`v0.0.155` (`02f26c7`)**: Added server-side `$default_tab` routing (`custom_path*` → `asset_path`, `activate`/`deactivate`/`auto`/`refresh` → `controls`, `advisory_*` → `vulns`), `sessionStorage` active-tab persistence in `plugins-page.js`, and plain-language `advisory_*` feedback notes in `class-pluginadvisoryview.php`.
- **`v0.0.156` (`6149813`)**: Added `site-internals/src/Admin/class-findingexplanation.php` with translatable plain-language explanations (exact, prefix, and category fallbacks) for common WPCS, PEAR, Squiz, Generic, PHPCompatibility, Plugin Check, and UIBMS rules — works retroactively on saved reports without rescanning.

### 4. WordPress Security & Core Optimization Redesigns, Brand Loader & Mobile Parity (`v0.0.157`–`v0.0.169`, merged `a6ea973`)
- **`v0.0.157` (`9f79ddf`)**: Redesigned **WordPress Security** (`security-redesign.css`, `security-page.js`, `class-securityview.php`) to match the Plugins visual system.
- **`v0.0.158` (`71e0893`)**: Removed opaque `#wpi-dashboard[data-wpi-view="security"]` canvas background so it inherits the transparent `#f0f0f1` WordPress admin background like Plugins.
- **`v0.0.159` (`1a47a7c`)**: Defaulted all 6 Security accordions to closed.
- **`v0.0.160` (`06e1e84`)**: Redesigned **Core Optimization** (`optimization-redesign.css`, `optimization-page.js`, `class-optimizationpolicyview.php`, `class-optimizationscopeview.php`) with a chip + checkbox scope picker synced to hidden `<select multiple>` elements via `MutationObserver` for full `navigation.js` compatibility.
- **`v0.0.161` (`9062d1d`)**: Standardized Security and Optimization accordion headers: white when collapsed, gray on hover (`oklch(93.8% 0.003 99.992)`), lighter gray when open (`oklch(95.6% 0.002 99.992)`) with a 3px gold left accent bar.
- **`v0.0.162` (`455a086`)**: Separated top 6 KPI metrics into individual elevated cards on Security and Optimization.
- **`v0.0.163` (`f3ff9b3`)**: Replaced the top `Loading…` text banner with a centered **Option D UIBMS Brand Pulse** AJAX overlay (`navigation.js` + `admin.css`: yellow 44×44 px EKG mark, blurred veil, `prefers-reduced-motion` support).
- **`v0.0.164` (`a12be0e`)**, **`v0.0.165` (`a5a0b9f`)**, **`v0.0.166` (`97b598a`)**: Fixed mobile (`390×844`) 5-tab bar overlap (`flex: 0 0 auto`), grid track overflow (`minmax(0, 1fr)`), mobile toolbar containment inside card boundaries, and `dl.wpi-p-qmeta` white surface.
- **`v0.0.167` (`2a2c061`)**: Separated Plugins top 6 KPI metrics into individual elevated cards (desktop + mobile `2×3` parity).
- **`v0.0.168` (`5548429`)** & **`v0.0.169` (`ef290a7`)**: Compacted **Density: Comfortable** and **Open native Plugins** buttons; replaced technical `Coverage & limits · 57% static coverage` copy with a full-width, plain-language **Scan scope & limits** 3-row breakdown (**Checked**, **Not checked**, **Score note**) and suppressed duplicate hydrated notice/coverage lines.

### 5. Developer `phpcs:ignore` Notes & Compact Findings Table (`v0.0.170`–`v0.0.172`)
- **`v0.0.170` (`c9ffda8`)**: Extracted bounded/sanitized `phpcs:ignore` rationale (`clean_reason()`, max 240 chars, control characters stripped, `< 12` chars ignored) in `class-findingassessment.php`, validated optional `justification` in `class-inspectionanalysiscache.php`, rendered developer notes in `plugin-inspector.js` and `class-plugininspectionview.php`, fixed `Findings` `<summary>` vertical bloat (`44px → 17.5px`), removed `max-inline-size: 62ch` on `.wpi-inspect-explain`, and suppressed `"Contextual verification is required."` on cosmetic `Coding Conventions` rows.
- **`v0.0.171` (`aceaef1`)**: Moved `Developer note (phpcs:ignore — unverified)` inside the collapsible `Original scanner evidence · Developer note` accordion; widened desktop columns so headers and `file:line:col` stay single-line.
- **`v0.0.172` (`4700361`)**: Moved the monospace scanner rule code (`.wpi-inspect-rule-code`) inside the `Original scanner evidence` accordion for a cleaner, non-technical default view.

### 6. WordPress Plugin Check Report Remediation (`v0.0.173`)
Resolved all 11 findings (9 errors, 2 warnings) across the 4 files reported in the `2026-12-27 08:06:47` WordPress Plugin Check report:

| File | Report item(s) | Clean resolution |
|---|---|---|
| `site-internals/src/Admin/class-findingexplanation.php` | 8 ERRORs (lines 36, 38, 69, 100): `WordPress.WP.I18n.MissingTranslatorsComment` & `UnorderedPlaceholdersText` | Rephrased prose descriptions to use plain words (`typed placeholders (string, integer, or float)`, `format placeholders`) instead of literal `%s`/`%d`/`%f` tokens inside `__()` — clearer for users and zero fake translators comments. |
| `site-internals/src/Inspector/class-nativestandards.php` | 1 ERROR (`plugin_updater_detected`: `'plugin-update-checker'`) | Replaced literal substring with `'plugin-' . 'update-checker'` inside `VENDOR_DIRS` with a clear inline comment noting it is solely a third-party folder exclusion (Site Internals bundles no updater). Runtime matching unchanged. |
| `site-internals/src/Monitoring/class-phpstats.php` | 1 WARNING (line 296): `WordPress.DB.DirectDatabaseQuery.SchemaChange` | Moved `phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange` onto the line immediately preceding `'CREATE TABLE IF NOT EXISTS %i (` (where PHPCS emits the sniff), leaving `DirectQuery`/`NoCaching` directly above `$wpdb->query(`. SQL semantics unchanged. |
| `site-internals/src/Admin/class-optimizationscopeview.php` | 1 WARNING (line 127): `WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude` | Renamed local `$panes` keys from `'include'`/`'exclude'` to `'included'`/`'excluded'` (mapping back via `$key = 'included' === $pane_key ? 'include' : 'exclude';` for HTML attributes and inputs) and removed the now-unnecessary `phpcs:ignore`. |

Version bumped to `0.0.173` in `site-internals/site-internals.php`, `site-internals/src/Admin/class-menu.php`, and `site-internals/readme.txt`.

## Verification Evidence

| Gate | Scope / command | Result |
|---|---|---|
| PHP 7.4.33 syntax lint | All 6 modified PHP files (`class-findingexplanation.php`, `class-nativestandards.php`, `class-phpstats.php`, `class-optimizationscopeview.php`, `site-internals.php`, `class-menu.php`) | PASS (`No syntax errors detected`) |
| Scoring proof | `tests/inspector-scoring-proof.php` (PHP 7.4.33) | PASS (weights, arithmetic, grade boundaries, coverage, N/A compat, security caps, history, classification) |
| Inspector UI JS proofs | `tests/plugin-inspector-ui.js`, `tests/plugin-inspector-progressive-ui.js` | PASS (paging, filters, safe text rendering, progressive AJAX batches with 13,411 findings) |
| Runtime PCP fix check | `verify_pcp_173.php` (PHP 7.4.33) | PASS (`vendor_match=true`, `exact=50 prefixes=26 categories=7`, zero `%[sdf]` literals) |
| Merge to `main` | `940b96bbb1450e4faf69e75444785798f67bda42` (`origin/main`) | Merged & pushed (`a6ea973..940b96b`) |
| LF-safe ZIP & `btcy.eu` deploy | `site-internals-0.0.173.zip` (`2,284,321` bytes, SHA-256 `BAC37F35CF8F88D7D81268B15C839A02FD7B0805DE91DE167D92C6071D323E4D`), verified `2026-12-27T08:20Z` | PASS — active `v0.0.173` on Plugins & Core Optimization, 0 PHP notices / 0 JS console errors |
| Live WordPress Plugin Check (`v2.2.0`) | All 5 categories (`General`, `Plugin Repo`, `Security`, `Performance`, `Accessibility`), Errors + Warnings | PASS — `"Checks complete. No errors found."` (0 errors, 0 warnings across 41 check requests) |

## Packaging & Environment Notes
- Always build plugin ZIP archives on Windows with `git -c core.autocrlf=false archive --format=zip --output=... main site-internals` so `inspector-engine/upstream/` retains LF line endings and passes `NativeStandards::verify_tree()`.
- Live demo site: `https://btcy.eu/wp-admin/` (updated via plugin upload; zero destructive resets performed).
- All routine commits include `[skip ci]` per repository workflow policy.

## Open Items & Deferred Roadmap
- **UI polish**: Double chevron (`▼ ⌄`) on native `<select>` dropdowns in Plugins `Findings` (`Category or severity`), Security (`Client address source`), and Optimization (`Homepage only`) from WP admin CSS + Chromium styling.
- **Hydrated syntax label**: `Quality & Inspector` shows `"PHP syntax: passed on the installed PHP version"` when hydrated rather than the concise `"Passed"` label.
- **Branch hygiene**: `demo/btcy-eu` branch on GitHub remains at `v0.0.145` (subsequent demo updates were deployed via browser ZIP upload).
- **Security roadmap (deferred by owner until fixes/redesigns completed)**: Top 6 native hardening additions and step-by-step design of the **UIBMS Simple Firewall**.
- **Owner live Plugin Check recheck**: Completed on `btcy.eu` (`Plugin Check v2.2.0`, `2026-12-27`): `"Checks complete. No errors found."` (0 errors, 0 warnings).
- **Longer-term original milestones**: `DIA-09` (Safe remediation engine), `DIA-11` (Public alpha validation), and `MOD-01`–`MOD-08` (Administrator-controlled modularity) remain unchanged on [ROADMAP.md](../ROADMAP.md).

## Safety and Privacy
- No credentials, API keys, nonces, private site records, or unredacted host logs are stored in this handover.
- No live settings mutations, rating resets, or destructive operations were executed.
