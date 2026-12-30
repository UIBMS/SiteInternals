# DBSO-01–03 Core and Inspector storage · v0.0.246

Based on [v0.0.245](CORE-0.0.245.md). No activation migration, table rebuild, scheduled task, deployment, live-site changes or CI. Existing records are read in their old format and compacted during normal writes. Physical InnoDB space may remain allocated.

## Lifecycle

- DBSO-01. The site lock guards cleanup of uibms_core_reports.working and uibms_core_advisory.advisory_work after verified session transitions. Cancellation, invalidation and a superseding long scan also release obsolete work. Intermediate NVD pages and failed session writes keep their checkpoints. Provider reports, attempts, integrity and vulnerability comparison history remain available.
- DBSO-02. Complete security and local function reports serve both views. Before a partial attempt replaces a complete one the previous result is saved separately. Independent cache and media results are unchanged. Component advisory maps share identical successful evidence by identity. The ordered fallback map retains distinct evidence. When the combined record exceeds 512 KiB the original two-slot representation preserves capacity. Existing expiry, identity, seal validation and row limits remain.
- DBSO-03. Inspector sessions and quality_index use a versioned field order for matching assessments. Older or different layouts remain readable. Preserve the three records per plugin, scores, filter counts, JSONL references and partial report metadata. Only kind 1 traversal rows are retired by the new cleanup. Per-plugin cleanup follows commit and is scoped to the terminal or superseded token. A terminal transition can also retire up to 1,000 obsolete single-job rows using the separate legacy lock and schema checks. Unknown or potentially active legacy jobs block that cleanup. Ready cursors can resume after expiry. No age-only purge or automatic ratings reset.
- Back up before upgrading. Older builds cannot interpret the packed data. Restore a matching database backup if rolling back. Avoid running mixed plugin versions against the same tables.

## Local verification and outstanding acceptance

- PHP 8.2 and 8.4 parsed all 735 packaged PHP files. Ran tests/manual/dbso-storage.php and tests/manual/core-files-storage.php (normal and legacy). Simulated wpdb, real temporary filesystem and JSONL report. Verified commit failure and retry, intermediate pages, fallback preservation, two-slot capacity, sealed evidence, mixed history, 768 assessment round trip, saved grade and report reopening, filtering and download, lost lock and terminal cleanup.
- One scored fixture reduced session JSON from 2,755 to 2,163 bytes and its mixed rating index from 2,190 to 1,598 bytes. These measurements are examples, not site-wide savings.
- Bundled static profiles on the seven changed runtime classes returned zero errors and two pre-existing WPCS warnings for suppressed directory enumeration in the explicit Inspector reset. Full official Plugin Check remains pending.
- Verify upgrades on installed WordPress with MySQL and MariaDB. Exercise partial and complete scans, lock contention, interrupted writes, restricted DELETE permissions, multisite prefixes and paused Inspector jobs. Compare latest and last usable views, previous reports, saved ratings, filters and full and partial downloads. Measure payload bytes separately from allocated storage. The stable owner-tested baseline remains v0.0.244.

Installation ZIP site-internals-0.0.246.zip · 807 files · SHA-256 `98623ab77a742de26008c8b3dc1e70050ff64ab824d7923b8b258adf41533b95`.
