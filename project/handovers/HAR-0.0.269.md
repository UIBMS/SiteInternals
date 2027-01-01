# v0.0.269 · HAR storage review build

Built from v0.0.268. [Research evidence](HAR-01.md) · [Acceptance plan](../NEXT-ROADMAP.md)

Run the scan in Settings > Infrastructure and review Infrastructure > Storage & inodes. The existing permission, module and two-phase scan controls apply. Schema 3 invalidates prior displays. A scan stores normalized amounts, timestamps and source in the registered infrastructure option, replacing evidence on rescan. Display expires within 24 hours of the source. Expiry is not a deletion schedule. No new options, tables, scheduled jobs, remote calls or frontend collection.

- HAR-01/05 reads only the known 2.5 cPanel cache file on eligible 64-bit Linux accounts with POSIX identity, a matching non-root home, unrestricted base directory and a regular single-link owned file up to 4096 bytes. No shell, API login or home enumeration. Provisional until compared with the same account dashboard. Authenticated API deferred.
- HAR-02 accepts local Linux host adapters via site_internals_linux_user_quota. Callback arguments are the default empty record and effective UID. Return uid, time (Unix seconds), bytes and inodes for that account on one filesystem. Both units require integer used and hard, with optional soft and grace_until (Unix seconds). Hard remaining is arithmetic headroom. Soft enforcement can constrain writes earlier. No built-in kernel quota command. Absent adapter and absent cache leave limits unknown. Zero hard limits, unknown amounts and over-limit formats are withheld. No estimates from filesystem totals or incomplete surveys.
- HAR-09/10 classify disk and inode evidence in the existing capability registry. Prefer consistent Linux evidence over provisional cache data. Withhold conflicting limits or incomplete observations. Show source, UTC timestamp, remaining capacity, percentages and soft thresholds using current gauges. The registered infrastructure module owns the existing snapshot. No new persistent resource.

## Validation and release boundary

PHP 8.4.29 local lint and targeted infrastructure, HAR rendering and filesystem, DBE, platform and 17-module inventory fixtures passed. The Linux fixture passed the bounded survey check. Windows reproduction remains open. Test cache refresh across logins, stale sources, independent panels, denied access, quotas and actual host adapters before acceptance. No CI or deployment. No live scan.

All four changed product PHP files passed the bundled WordPress ruleset with annotations honored. Comparing first-party PHP files with the same local harness, WPCS findings fell from 624 to 582 and NativeStandards findings from 641 to 619. One separate QualityRules file-level finding remains. The Inspector ignores annotations and still reports direct scan writes and existing bootstrap checks. No change to rules or scoring. These counts use unchanged baseline files plus rescanned changed files and exclude bundled engine dependencies. Full end-to-end Inspector and official Plugin Check certification remain outstanding. Keep v0.0.268 as the accepted baseline.

830 ZIP files verified. SHA-256 `75359b527a4939205f3f4a7f7fe8cd51b334a9cd5c41b67c760a5548663065e7`.
