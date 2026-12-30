# Core filesystem storage optimization · v0.0.245

Based on [v0.0.244](OPT-0.0.244.md), the last owner-tested stable build. v0.0.243 and v0.0.244 already contain Core Optimization changes. No CI, deployment, scheduled task or live database changes.

## Lifecycle

- The next completed permissions survey or deep scan updates the site-specific uibms_core_files rows. No activation migration, schema change, table rebuild or background cleanup. Existing flat baselines and in-progress checkpoints remain readable.
- The active file_work row references up to seven fixed 1,000-entry blocks by scan ID and digest. Each block is written before the checkpoint that references it. A normal continuation writes only new blocks and the remaining tail. Resume reads the blocks and verifies ownership, hashes, uniqueness and count. The original scan scope, inventory limits, fingerprints and sample limits remain in effect.
- A complete file_latest serves both detail views. Before a partial latest replaces it, file_usable receives the prior complete report. Consecutive partial attempts preserve it and the baseline. Complete baselines group repeated directory prefixes only when smaller and losslessly reversible. Expansion verifies the ordered inventory hash.
- Session writes are verified before locked cleanup of temporary rows on completion, cancellation or invalidation. The next explicit long scan reclaims superseded work if cleanup failed. Paused sessions remain resumable without a time limit. No bulk deletion. A complete report normally leaves two rows, a partial with a previous complete result leaves three.
- Finish or cancel before downgrading. Older binaries cannot interpret the new blocks or compact baselines. Back up before rollback and run a fresh survey on the older version if needed.

## Verification

- PHP 8.2 and 8.4 syntax checks passed for 734 packaged PHP files. Bundled WPCS and static Plugin Check profiles returned zero findings for the three affected diagnostics classes. Full official Plugin Check remains open.
- Run `php tests/manual/core-files-storage.php` and repeat with `legacy`. Both runtimes passed on a real temporary filesystem with simulated wpdb operations. Covered complete and partial scans, duplicate views, legacy data, added/removed/changed files, mode changes, corrupt/missing data, failure and retry, cancellation, orphan cleanup and version invalidation.
- Matched local scans of 3,200 files on both runtimes reduced retained JSON from 768,785 to 298,027 bytes (61.2%) and cumulative file-table payload writes from 8,198,366 to 3,448,439 bytes (57.9%). Results depend on paths and report details. These figures exclude SQL overhead and physical InnoDB allocation.
- Remaining acceptance includes installed WordPress on MySQL and MariaDB, real lock contention and interruption, multisite prefixes and both detail views after deep scans. Compare report_key and OCTET_LENGTH(payload) before and after a complete survey. Physical allocated space may remain unchanged. WSI-14 host acceptance remains open.

Installation ZIP site-internals-0.0.245.zip · 806 files · SHA-256 `27fea925a59a72560ba66036548ffbacd1b3e7a44e5883dd7b7471baa4529169`.
