# Site Internals v0.0.214 security controls and code audit

28 December 2026 · [Software PR #467](https://github.com/UIBMS/SiteInternals/pull/467) · [Previous checkpoint #466](https://github.com/UIBMS/SiteInternals/pull/466)

**Development baseline** — Continue from v0.0.214 on `main`. The package passed integrity checks, the maintained validation script and the local upgrade test. Prioritize the multisite display settings defect and PHP 8.5 compatibility before release acceptance. The audit identified open test and presentation issues, detailed below.

| Identity | Value |
| --- | --- |
| Source reviewed | [773c26d12d9f0552ad976619ce8a4588aa04adaa](https://github.com/UIBMS/SiteInternals/commit/773c26d12d9f0552ad976619ce8a4588aa04adaa) |
| Merge into main | [aba5e79dd5a75ce1df3f5d28b20862718f9330b2](https://github.com/UIBMS/SiteInternals/commit/aba5e79dd5a75ce1df3f5d28b20862718f9330b2) |
| Plugin tree at both commits | `30d546e022401ed41e1a1cf32baa6bf24205430e` |
| Comparison | [v0.0.211 to v0.0.214](https://github.com/UIBMS/SiteInternals/compare/7038e0b4e4f3d2f138dd41d1320dfe37724422f4...773c26d12d9f0552ad976619ce8a4588aa04adaa) |
| Delivered ZIP SHA-256 | `65e6b71a5a7df7a6e4578f5229d87afdaa6814993d4db7c37c48f0837b5a5d5d` |
| Package | 784 files, including 716 PHP files, 12 JavaScript files, 10 stylesheets, 8 JSON and 24 XML files |
| Local integrations | WordPress 6.4.3 single site and two local multisite networks, PHP 8.4.28, MySQL 8.0.46, Chromium browser tests |

The ZIP digest identifies the delivered archive. Rebuilt archives can have different metadata. Compare the file list and each uncompressed file with the Git tree to verify equivalence.

## Scope and evidence

The review covered the full change from #466, package integrity, first-party coding standards, PHP and JavaScript syntax, documented security controls, privacy, lifecycle, persistence and user-visible behavior. Manual review focused on the changed code and the control paths exercised by the tests. The security work used existing defensive contracts and disposable local fixtures. Coverage excludes penetration testing, a line-by-line review of all third-party code, external advisory matching, live sites, real mail, production scheduling, and host-level configuration. Release validation still needs broader multisite lifecycle and upgrade tests, restricted hosting, MariaDB on this exact build, broader WordPress and browser versions, a full official Plugin Check run and end-to-end performance measurements. Routine GitHub Actions remained manual.

### What the checkpoint contains

- [#466](https://github.com/UIBMS/SiteInternals/pull/466) brought the module lifecycle and Settings controls, the restored database workspace, scoped reset recovery and automatic cleanup after successful scans into v0.0.211.
- v0.0.212 grouped Findings under Site Health and changed the header typography and breakpoint. Its original Windows-built ZIP converted line endings in the bundled standards files, causing scanner initialization to fail. v0.0.213 pinned the library bytes through Git attributes. The digest check passed on the v0.0.214 ZIP.
- v0.0.214 refreshes saved inspection metadata, grade, Rated count and average in the open page. The calculation uses the server's inventory totals and the previous card score, including plugins outside the visible page. Current grades still depend on source, plugin version, model, engine and PHP runtime. Updating Site Internals can therefore mark its own previous self-inspection outdated.
- The delta from v0.0.211 comprises nine plugin files and one Git attributes file. The audit preserved the delivered source. The scanner, assessment model, database storage and module lifecycle have identical Git blobs to v0.0.211.

## Open findings and acceptance criteria

Priorities indicate follow-up order. The counts in the coding-standard appendix are lint diagnostics. They do not measure security impact.

### 1. Site administrators on multisite cannot save personal display choices

**Priority high for release validation.** On WordPress 6.4.3 with v0.0.214 network activated, an ordinary site administrator could open Settings → Display but could not save the number of plugins per page. The form returned “Invalid monitoring or display preferences. Nothing was changed.” This is a confirmed functional defect. The observed issue affects personal settings.

| Local network | Role | Requested page sizes on sites 1 and 2 | Personal writes per site | Readback in a new PHP process |
| --- | --- | --- | --- | --- |
| Subdirectory | Site administrator | 10 and 20 | 0 | 50 and 50 (defaults) |
| Subdomain | Site administrator | 10 and 20 | 0 | 50 and 50 (defaults) |
| Subdirectory | Super administrator | 10 and 20 | 1 | 10 and 20 |
| Subdomain | Super administrator | 10 and 20 | 1 | 10 and 20 |

The local test used the native WordPress roles, nonce, database and plugin renderer. For each user and site it collected the controls from the rendered form, changed only the page size and submitted the values through the settings handler. It counted user metadata writes and compared the monitoring and PHP profiles before and after each save. Those profiles stayed unchanged. During site creation the command-line fixture lacked a remote address, which produced a WordPress core warning before the settings test.

[The form](../../site-internals/src/Admin/class-infrastructuresettings.php#L286) omits monitoring inputs for ordinary site administrators. [The parser](../../site-internals/src/Admin/class-monitoringpreferences.php#L250) still requires monitoring duration fields. [The read path](../../site-internals/src/Admin/class-monitoringpreferences.php#L188) also returns all defaults when host monitoring is unavailable. Handle personal display settings independently of host monitoring. Verify that each user can retain their own display choices per site while the existing monitoring restrictions and stored profiles remain intact.

The simulated [infrastructure test](../../tests/infrastructure.php#L222) has a separate mismatch. After correcting an obsolete asset list in a diagnostic copy, it counted four personal preference writes where it expected three. The simulated request contained fields absent from the ordinary administrator’s actual form. Keep the two cases distinct when updating the tests.

### 2. PHP 8.5 emits a deprecation in the Inspector

**Priority medium.** [Source_Context::escape_kind](../../site-internals/src/Inspector/class-source-context.php#L659) accepts a nullable name and uses it as an array key at line 668. PHP 8.5.13 emitted 34 null-offset deprecations across the accuracy, compatibility and context fixtures. All three completed successfully. Return the existing unknown result for a null name before the lookup, then verify the same classifications with deprecation reporting enabled on all four runtimes.

The same run emitted ten additional deprecations from test-only reflection calls. They occurred in `com-02c-native-api-proof.php:118`, `frontend-analyzer-proof.php:46`, `infrastructure.php:90`, `inspector-context-worker-proof.php:117,127`, `login-counter-proof.php:179`, `module-runtime.php:49,54,61` and `privacy-distribution-proof.php:70`. Keep compatibility with PHP 7.4 when updating the test helpers.

### 3. Inspector controls can lag behind a completed scan

**Priority medium.** On a previously unrated test plugin the status, file count, coverage, grade, Rated count and average updated immediately. Three neighboring UI details still differed from a fresh page.

| Observation | Evidence | Completion check |
| --- | --- | --- |
| Findings count | The tab said “Findings” on completion and “Findings (3)” after reload. A second sample showed the same behavior with four findings. | Refresh the tab label using the saved classified totals, including zero and partial reports. Match [the PHP label](../../site-internals/src/Admin/class-pluginmanagement.php#L659). |
| Score ordering | With lowest score first, the list moved from `99, 99, unrated, unrated` to `99, 99, unrated, 99`. Reapplying a filter moved all three scores ahead of the unrated card. | Apply [the existing inventory ordering](../../site-internals/assets/js/plugins-page.js#L79) when a score changes. Preserve keyboard focus, the open card and other active scans. |
| Syntax and file text | The AJAX response showed “PHP syntax: passed on the installed PHP version” while the initial PHP render said “Passed”. A single-file scan showed “1 files” in the scope text. | Share the short validation label and style across both renders and use a translatable singular/plural count. Check [the display fields](../../site-internals/src/Admin/class-pluginquality.php#L283) and [report rendering](../../site-internals/assets/js/plugin-inspector.js#L216). |

Add a persistent browser regression covering the first scan, reinspection, saved report reopen, filters, sorts, an inventory spanning multiple pages and a withheld grade. The local browser checks used for this review are supplemental to the repository's two Inspector JavaScript fixtures.

### 4. Six older PHP entry points fail consistently

**Priority medium.** The same six failures occurred on PHP 7.4, 8.3, 8.4 and 8.5. PHP 8.4 reproduced all six on v0.0.211 as well. The maintained `scripts/ci-checks.sh` selects a narrower set. A passing run of that script leaves the following gaps.

| Original fixture in `tests/` | First failure | Diagnostic follow-up in separate copies |
| --- | --- | --- |
| `diagnostics.php:27` | Assumes the schema option is the only read. | The module state option and single-site context are also required. Supplying these test doubles allowed the diagnostic assertions to pass. |
| `infrastructure.php:191` | Overview asset list omits the database page script. | The current script is registered in [ScreenAssets](../../site-internals/src/Admin/class-screenassets.php#L76). Updating the expected list exposed finding 1. Review the intended asset budget before changing expectations. |
| `cache-services.php:41` | Missing ModuleAccess bootstrap. | Loading the dependency used by the normal admin entry point allowed the fixture to pass. |
| `history-display-preference.php:34` | Missing ModuleAccess bootstrap. | Passed with that dependency loaded. |
| `inspection-display-preference.php:47` | Missing ModuleAccess bootstrap. | Passed with that dependency loaded and emitted a missing database prefix warning. Supply a realistic database double. |
| `report-format-preference.php:56` | Missing ModuleAccess bootstrap. | Passed with that dependency loaded. |

The pass counts below use the original files. The temporary copies only helped identify causes. Update the shared test bootstrap and restore these cases to the routine local checks after the expectations are reconciled.

### 5. Legacy validation and deployment references have drifted

**Priority medium for reproducibility.** Seventeen Python browser review scripts still reference `wp-internals/assets/`. The [header review](../../tests/review-header.py#L9) also expects two Findings links and a retired navigation structure. The WordPress, history, automation and multisite shell harnesses reference the old current-archive name under `dist/`. The packaged directory is `site-internals/`. Keep historical baseline paths and the existing WordPress route slug distinct from the current package name.

The [demo manifest](https://github.com/UIBMS/SiteInternals/blob/f58fbeb6684ac20e2764c81cc6a78bc3ece11997/ci/demo/preview-release.json) still pins v0.0.200. The version guard on that branch anticipates an earlier installed version. Validate the intended upgrade and recovery pair before a future promotion. This audit used local installations only.

### 6. WordPress coding standards have regressed

**Priority low.** Independent PHP_CodeSniffer 3.13.6 with WordPress Coding Standards 3.4.1 checked all 155 first-party PHP files with the existing source annotations. The baseline had 83 errors and 104 warnings. v0.0.214 has 85 errors and 112 warnings. The ten additional messages are two indentation errors in the inventory template and eight alignment warnings in the quality display. The two database files account for 172 of the 197 messages. PHP_CodeSniffer marked 193 as automatically fixable. Review changes in small batches and compare rendered HTML around the affected templates. The appendix records all messages by rule and line.

## Verification results

| Area | Evidence and result |
| --- | --- |
| Package and dependencies | The ZIP had a unique entry for each tracked file under one plugin root. All 784 Git blob IDs matched. All 8 JSON and 24 XML documents parsed. The 592-file engine tree matched its pinned SHA-256 `f054ed2129a61f110b25b6bc2a6e5e4293043df516b0806df63f93b747a29e29`. The 46,541-byte scoped CSS matched its source manifest and the license file was present. The existing VIP WPCS license metadata discrepancy remains a distribution review item. |
| PHP and JavaScript | All 716 PHP files parsed on 7.4.33, 8.3.37, 8.4.28 and 8.5.13. All 12 JavaScript files parsed. The maintained [local script](../../scripts/ci-checks.sh) passed. Four JavaScript fixtures passed under Node 26.13.1. |
| PHP contracts | 55 of 61 invocations passed on each runtime, 220 of 244 overall. Counts include compatibility wrappers and separate contexts. Six repeat failures are listed above. |
| Access controls and module ownership | Site, AJAX, network, user, Cron, CLI and frontend ownership fixtures passed. Navigation method, capability and nonce checks passed. The login-counter and Inspector resource settings contracts passed. A WordPress lifecycle fixture exercised deactivation, recovery, authorization and native scheduling. |
| Module controls | Chrome at 1440 × 1000 and 390 × 844 verified core link and stylesheet removal and restoration, disabled view denial, dependent module behavior, preserved settings access and in-page navigation. Fresh-document script loading, native forms and stale submission handling passed. |
| Privacy and retention | Native activation and settings persistence passed. Default uninstall retained fixture records. Separate opt-in removal cleared the expected owned data and retained unrelated records. A second process verified persisted preferences. |
| Inspector and recovery | The real MySQL test passed 12 stages covering report retention, scoped reads, pagination and downloads, work cleanup, interrupted writes, fallback storage, active claims and reset recovery. The large-report fixture handled 130,000 observations and 43,924,984 committed bytes. The browser pagination fixture used 13,411 findings. |
| Upgrade and data preservation | On a disposable site, a v0.0.213 scan saved a 99/100 grade and two findings. After replacing the files with the exact v0.0.214 ZIP, the grade, timestamp and report matched. A new one-file inspection showed 100% file coverage and changed Rated from one to two. The result and average survived reload. A third inspection raised Rated to three. SQL showed zero temporary work rows after completion. |
| Database workspace | On both browser sizes, all five tabs opened. Table browsing, checks, test-table maintenance, an autoload change and restoration, the history view, report export and invalid-nonce rejection passed on disposable data. Cleanup used a seeded local comment. |
| Navigation and frontend | All 16 current view keys and the components alias returned HTTP 200 on local WordPress with the expected active view. Findings had one header link. Dropdown and Escape handling passed at 390, 680, 770 and 900 px header widths. With the bundled theme installed the homepage returned HTTP 200 with zero Site Internals asset links. Idle bootstrap read only the pre-existing active plugin option in the fixture. |
| Other contracts | Core filesystem and bounded collection, diagnostics presentation, database maintenance, autoload protection, frontend parsing, monitoring, history, automation scheduling, privacy defaults, quality grading, compatibility and report recovery were included. The isolated include benchmark ranged from 0.0622 to 0.0781 ms median across the four PHP runtimes. Full WordPress latency requires separate measurement. |

## Reproducing the review

Use a clean checkout of the source commit. Run [the package verification](../../scripts/ci-package.sh) in a Git worktree and [the maintained local checks](../../scripts/ci-checks.sh). For coding standards use a separate development install with the versions above, register WPCS, PHPCSExtra and PHPCSUtils, and run `phpcs --standard=WordPress -s --extensions=php site-internals/src site-internals/site-internals.php site-internals/uninstall.php`.

Run each PHP entry point below in its own process and record the result even if another fixture fails. These are the 61 invocations per runtime. The JavaScript set comprises the four files directly under `tests/` with a `.js` extension.

- `module-ownership.php` with site, ajax, network, user, cron, cli and frontend. `module-runtime.php` with cron, stale, idle and opted. `admin-bootstrap.php` with site, ajax, network and user. `cron-bootstrap.php` with cron and cli.
- The following scripts in `tests/`, with the `.php` extension.

```text
bootstrap login-counter-proof diagnostics core database runtime site-health
infrastructure cache-services core-audit core-filesystem core-security
core-cron core-functions diagnostic-presentation automation history navigation
php-performance php-passive database-performance database-maintenance
autoload-manager module-registry com-02c-native-api-proof frontend-analyzer-proof
history-display-preference inspection-display-preference inspector-accuracy-proof
inspector-compatibility-proof inspector-context-proof inspector-context-worker-proof
inspector-database-proof inspector-jsonl-reliability-proof
inspector-resource-preferences-proof inspector-resource-settings-proof
inspector-scoring-proof plugin-check-regressions plugin-inspection-assessment
plugin-inspection-controller plugin-inspection-portable plugin-inspection-progressive
privacy-distribution-proof report-format-preference
```

Integration evidence comes from [module lifecycle](../../tests/module-lifecycle-wordpress.php), [native privacy and uninstall](../../tests/privacy-distribution-wordpress.php) and [MySQL report recovery](../../tests/inspector-jsonl-mysql-proof.php). Use separate disposable databases and the fixture-specific preconditions in each file. The browser upgrade used two small synthetic plugins, saved the first report before replacing the package, then inspected the second and compared the page immediately and after reload.

## Coding-standard appendix

Paths are relative to `site-internals/` at the source commit above. A multiplier records several messages on one line.

**`src/Admin/class-databaseredesignview.php`** · 4 errors, 22 warnings

| Rule | Count | Lines |
| --- | ---: | --- |
| `Generic.Formatting.MultipleStatementAlignment.NotSameWarning` | 6 | 36, 38, 39, 40, 41, 42 |
| `WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound` | 1 | 41 |
| `WordPress.Arrays.MultipleStatementAlignment.DoubleArrowNotAligned` | 16 | 108, 109, 110, 111, 112, 113, 114, 115, 116, 117, 118, 119, 120, 121, 122, 123 |
| `WordPress.WP.I18n.MissingTranslatorsComment` | 3 | 354, 355, 356 |

**`src/Admin/class-inspectorsettings.php`** · 0 errors, 1 warning

| Rule | Count | Lines |
| --- | ---: | --- |
| `Generic.Formatting.MultipleStatementAlignment.NotSameWarning` | 1 | 58 |

**`src/Admin/class-pluginmanagement.php`** · 2 errors, 0 warnings

| Rule | Count | Lines |
| --- | ---: | --- |
| `Generic.WhiteSpace.ScopeIndent.Incorrect` | 1 | 450 |
| `Generic.WhiteSpace.ScopeIndent.IncorrectExact` | 1 | 451 |

**`src/Admin/class-pluginquality.php`** · 0 errors, 8 warnings

| Rule | Count | Lines |
| --- | ---: | --- |
| `Generic.Formatting.MultipleStatementAlignment.NotSameWarning` | 2 | 339, 340 |
| `WordPress.Arrays.MultipleStatementAlignment.DoubleArrowNotAligned` | 6 | 298, 300, 301, 309, 310, 311 |

**`src/Diagnostics/class-databaseexplorer.php`** · 78 errors, 68 warnings

| Rule | Count | Lines |
| --- | ---: | --- |
| `Generic.Formatting.MultipleStatementAlignment.NotSameWarning` | 36 | 102, 323, 452, 453, 454, 535, 536, 537, 539, 541, 565, 599, 708, 896, 903, 915, 916, 917, 918, 919, 920, 986, 987, 1003, 1004, 1252, 1274, 1276, 1303, 1332, 1449, 1492, 1493, 1515, 1516, 1517 |
| `Universal.Operators.DisallowStandalonePostIncrementDecrement.PostIncrementFound` | 2 | 543, 549 |
| `WordPress.Arrays.ArrayDeclarationSpacing.ArrayItemNoNewLine` | 63 | 158 ×5, 159 ×4, 160 ×4, 161 ×3, 162 ×4, 163 ×4, 164 ×5, 165 ×5, 166 ×5, 167 ×5, 168 ×5, 169 ×5, 644 ×4, 645 ×4, 646 |
| `WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound` | 15 | 717, 1081, 1084, 1088, 1092, 1095, 1098, 1117, 1176, 1399, 1412, 1416, 1423, 1437, 1447 |
| `WordPress.Arrays.MultipleStatementAlignment.DoubleArrowNotAligned` | 30 | 178, 179, 180, 181, 182, 183, 184, 185, 186, 187, 189, 395, 396, 397, 398, 404, 405, 406, 1023, 1024, 1025, 1026, 1027, 1028, 1029, 1030, 1031, 1032, 1033, 1034 |

**`src/Inspector/class-parallelinspectionstore.php`** · 1 error, 12 warnings

| Rule | Count | Lines |
| --- | ---: | --- |
| `Generic.Formatting.MultipleStatementAlignment.NotSameWarning` | 12 | 136, 137, 138, 790, 791, 792, 1078, 1082, 1122, 1127, 1153, 1159 |
| `WordPress.PHP.YodaConditions.NotYoda` | 1 | 879 |

**`src/Modules/class-registry.php`** · 0 errors, 1 warning

| Rule | Count | Lines |
| --- | ---: | --- |
| `WordPress.Arrays.MultipleStatementAlignment.DoubleArrowNotAligned` | 1 | 157 |
