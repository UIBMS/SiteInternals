# Site Internals v0.0.247 · DBSO-04 and DBSO-05

2026-12-30 · Development build following [v0.0.246](DBSO-0.0.246.md). The last owner-tested stable baseline remains v0.0.244. No CI or deployment.

## DBSO-04 · Historical diagnostics

- New rows in uibms_diagnostics and scheduled rows in uibms_wpi_history can store evidence as a JSON list beginning with "si1" followed by ordered key and value pairs. Integer keys reference the frozen Finding::FIELDS_V1 dictionary. Other names stay literal. Never reorder or reuse IDs. Use a new version for an incompatible mapping.
- Finding::storage_data() keeps the standard JSON object when the alternative would save no bytes or the source fails a canonical round trip. Only database readers enable expansion. The constructor still checks identifiers, timestamps, data types, 16 fields and the expanded 1,024-byte limit. The stored size is checked before decoding. Unknown versions, duplicate keys and invalid values fail validation.
- Latest readings, previous usable results, history points, comparisons, trends and downstream consumers receive the usual public data. Manual companion rows still refer to the original findings. Each scheduled observation is independent. Equal readings from different runs remain separate. No changes to alert records, permissions, lane caps, retention, SQL schema or queries.
- Existing rows stay untouched. Savings accrue with new writes. No bulk rewrite or table rebuild. Back up files and database before upgrading. Avoid concurrent plugin versions. Older readers cannot decode compact evidence. Rollback requires matching data and plugin versions. Preserve post-upgrade observations before any restore.

## DBSO-05 · Local validation

- All 735 packaged PHP files passed syntax checks on PHP 8.2 and 8.4. The bundled static and formatting checks returned no findings on the three changed runtime classes.
- On both runtimes, tests/manual/dbso-history.php exercised record and capture with a simulated wpdb, manual references, mixed scheduled and legacy reads, same-value observations, last usable fallback, coverage, metric deltas, trend values, type and order fidelity, site and authorization checks, malformed data and limits. Six database fixture findings used 252 evidence bytes versus 737 previously (65.8% smaller). This measures only those JSON values. Allocated table space and production savings were not measured.
- Repeated tests/manual/dbso-storage.php and tests/manual/core-files-storage.php in normal and legacy modes on both runtimes. Covered checkpoint cleanup, recovery, report access, Inspector assessments, filtering and JSONL downloads. All passed. These checks do not replace installed WordPress or official Plugin Check acceptance.

## Remaining installed acceptance

1. On backed-up WordPress staging with MySQL and MariaDB, record current readings, historical points, comparisons and exports on v0.0.246. Include a multisite prefix and different capabilities.
2. Upgrade and compare old data before writing. Run manual and scheduled database, core and runtime checks. Verify old and new points together, repeated values, incomplete runs, last usable fallback, permission changes and exports. Verify lock contention, pruning at capacity and scheduled retries.
3. Compare SUM(OCTET_LENGTH(evidence)) for equivalent batches separately from physical storage. Repeat [Core and Inspector acceptance](DBSO-0.0.246.md) before promoting the baseline.

Installation ZIP site-internals-0.0.247.zip · 807 files · SHA-256 `337ffa055ac05ec2e2a271f54c401681bf775e40926f27727cd7e19728e2dad2`.
