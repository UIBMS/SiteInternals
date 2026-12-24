# WPCS-COMPLIANCE-131 — Full first-party WordPress Coding Standards compliance (v0.0.131)

Date: 2026-12-24 UTC. Following owner review of the 74.8 MB / 114,610-finding self-inspection export (`plugin-inspection.jsonl` against v0.0.130: 47,618 first-party findings across 112 files + 66,992 third-party findings inside the pinned `inspector-engine/upstream/vendor/` tree), the owner approved executing all four sequential first-party compliance batches, merging to `main`, and deploying to `btcy.eu`. No public release authorized.

## Reviewed source and release

- Batch branch `batch/wpcs-compliance-131` (4 sequential verified commits, head `7997b370ccb00c3ac837d567925ee49368afc885`), merged into `main` at `ef4ab9724477a8792e00c946d5d2965cc4b401d9`. Product tree `f20316ff481df47d6fff5b71519fc82a124fec48`; version `0.0.131` synchronized across `site-internals/site-internals.php`, `site-internals/src/Admin/class-menu.php`, and `site-internals/readme.txt`.
- Demo promotion on `demo/btcy-eu` at `6d82adad63361ef3c2076e457ebe1eba44ab6c15`; identical product tree `f20316ff481df47d6fff5b71519fc82a124fec48`, prior verified v0.0.130 recovery digest `39b3b82a67f361d5254bc501bea8a4dd83606e1d701126e5239994c459f6ded5` retained, and `.github/workflows/demo-preview.yml` version check updated to `site-internals/src/Admin/class-menu.php`.
- Live demo deployment [workflow 51647745255, job 159645807766](https://github.com/UIBMS/SiteInternals/actions/runs/51647745255/job/159645807766) completed successfully at `18:56:49 UTC` (Ubuntu 24.04 full packaged PHP lint, exact tree & ZIP verification, v0.0.130 recovery archive verification, authenticated in-place replacement, and read-only verification of all dashboard views, AJAX fragments, Plugins/Inspector/Security/Core/Overview/Full Site Report/Optimization/Settings screens, and saved rating timestamps all passed). No live scan, maintenance action, or reset performed.

## Four-batch execution summary

1. **Batch 1 — Bugs, WordPress APIs & Code Quality (`d2bc6bf`):**
   - Fixed 2 confirmed `UIBMS.PHP.DuplicateArrayKey` collisions in `EvidenceText` (`inventory_complete`, `external_object_cache_active`).
   - Replaced all 25 `json_encode()` calls with `wp_json_encode()` (with standalone fallback shims in non-WP test harnesses).
   - Fixed 14 mixed boolean operator precedence expressions (`&&`/`||`), hoisted 15 loop-condition `count()`/`strlen()`/method calls, tightened 3 loose comparisons (`QualityRules`, `History\Contract`), replaced 12 short ternaries (`?:`), resolved 7 unused parameters, 3 assignments inside conditions, 1 standalone post-increment, 6 unnecessary double-quoted strings, 8 undetermined capability checks (literal `'manage_options'` / explicit `activate_plugin`/`deactivate_plugin` branches), 15 reserved-keyword parameter names, 7 multi-property declarations, 31 empty `catch` blocks, and switched `Frontend` DOM parsing from `@loadHTML()` to `libxml_use_internal_errors()`.
   - Split all 11 multi-class files into single-structure files (`+17` files, eliminating all 16 `OneObjectStructurePerFile` findings while preserving loader `require_once` compatibility).
2. **Batch 2 — Automated WPCS Formatting & Yoda Conditions (`3e1379b`):**
   - Applied 42,113 WPCS formatting fixes via PHPCS `Fixer` (`phpcbf`) across 127 files, reverted all 20 `CapitalPDangit` mutations on lowercase machine identifiers (`'wordpress'`, `'runtime.wordpress'`, CPE URIs, regexes), applied 1,927 Yoda condition conversions (`NotYoda` reduced to `0`), fixed 14 remaining layout/translator stragglers, and realigned all shifted `phpcs:ignore` annotations back to **0 errors / 0 warnings** in official Plugin Check.
3. **Batch 3 — Complete WordPress PHPDoc Headers & Docblocks (`5f68c28`):**
   - Added `@package SiteInternals` file headers, class docblocks, property `@var` docblocks, and method `@param`/`@return`/`@throws` docblocks across all 131 first-party PHP files, eliminating all `Squiz.Commenting.*` findings (`0` remaining).
4. **Batch 4 — WordPress Naming & `class-*.php` Filenames (`7997b37`):**
   - Renamed all 27 declared camelCase properties, 281 camelCase methods (including callable arrays and test references), and all camelCase local variables/parameters to `snake_case` (zero collisions).
   - Renamed 128 PSR-4 files under `site-internals/src/` to WPCS-compliant `class-*.php` / `interface-*.php` / lowercase filenames, updated all references across `site-internals/`, `tests/`, and `scripts/`, and verified all 359 `require_once` paths case-sensitively (`0` broken).

## Evidence and limits

- **First-party WPCS findings (annotations disabled, matching Plugin Inspector ruleset):** Reduced from **47,618 → 281** (**99.41% eliminated**; 30 errors + 251 warnings). Zero remaining formatting, Yoda, PHPDoc, filename, method/variable/property naming, duplicate-key, precedence, loop-size, loose-comparison, or multi-class findings.
- **Remaining 281 items disclosed transparently:** All 281 remaining self-scan items are either non-editable stdlib/upstream properties (`10` `DOMNode`/`PHP_CodeSniffer` properties), lowercase machine identifiers (`20` `'wordpress'` slugs/CPEs), or intentional justified runtime/security/atomic-I/O calls (`128` `@` error guards on host/stream probes, `59` descriptor-bound filesystem I/O calls, `19` custom-table `DirectDatabaseQuery` reads, `12` `RequestInput` wrapper accesses, `6` `PhpStatsWriter` `mysqli_*` calls, `4` `NativeStandards` `error_reporting()` save/restore calls, and `23` other intentional serialization/probe/runtime helpers). Third-party bundled files under `inspector-engine/upstream/vendor/` (`66,992` findings) remain cryptographically pinned and untouched.
- **PHP 7.4.33 local lint:** 131/131 first-party PHP files, 0 failures.
- **Pinned Plugin Check `plugin-review.xml` ruleset (annotations enabled, PHP 7.4.33):** 131/131 first-party PHP files checked, **0 errors, 0 warnings**.
- **PHP 7.4.33 proofs & smoke test:** `tests/inspector-accuracy-proof.php`, `tests/inspector-compatibility-proof.php`, `tests/inspector-scoring-proof.php`, `tests/plugin-inspection-controller.php`, and the end-to-end render smoke test all passed.
- **Ubuntu 24.04 packaging & live `btcy.eu` verification (job 159645807766):** Passed at `18:56:49 UTC`.
- **Limitations disclosed:** Routine GitHub CI remains suspended per owner policy. Local Windows CRLF checkout invalidates `NativeStandards::verifyTree()` in local worker proofs (Git blobs remain LF-only). Local MySQL integration tests, live installed Plugin Check runtime recheck, and interactive mutations on `btcy.eu` remain with the owner.
