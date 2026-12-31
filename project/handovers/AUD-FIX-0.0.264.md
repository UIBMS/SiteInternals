# AUD-FIX-04 · v0.0.264

Keep missing readings recoverable, reconcile scan and traffic summaries, and add repeatable local audit checks.

This is the combined package for [AUD-FIX-01](AUD-FIX-0.0.261.md), [AUD-FIX-02](AUD-FIX-0.0.262.md) and [AUD-FIX-03](AUD-FIX-0.0.263.md). The three intermediate versions are development checkpoints. The stable baseline remains unchanged. Keep this package on disposable test sites pending native acceptance.

## Local review

- Reviewed permission and nonce gates, option owners, expiry, opt-in sampling and changes to existing routes. No new module or persistent resource. The legacy pending option remains in the uninstall inventory. Scan leases use the existing site snapshot option. SQLite skips this route.
- Run `node tests/manual/audit-recovery.cjs` for worker and cache combinations, zero and unknown database readings, recovered gauges, two-step discovery and DOM replacement. All 35 isolated cases passed. The existing `node tests/manual/inf-adapt.cjs` also passed its 12 visibility assertions.
- Local PHP grammar parsing, JavaScript syntax, whitespace and ZIP content checks only. PHP CLI, WPCS and Plugin Check are unavailable. No claim of native compatibility or full standards compliance.

## Open acceptance checks

| Findings | Repeat before wider deployment |
|---|---|
| 01–02 | Run tests/manual/inf-platform.php, switch a disposable site with retained security, grants and monitoring to SQLite and back, check failed writes and network activation. Render Infrastructure with empty or failed collection and warnings enabled. |
| 03–06 | Start competing scans in separate sessions, replay confirmations and expire a worker during collection. Repeat with persistent caching. Verify history, public results, empty categories, manual adapters and zero readings on desktop and mobile. |
| 07–08 | Run tests/manual/audit-evidence.php, test a PHP change, stale and security-only dates, mixed status logs and 101 alone on IIS. |
| 09 | Exercise denied metadata, failed counts, partial reads, 250 and 251 tables, empty tables and interrupted cleanup on disposable databases. Confirm no false completion. |
| 10–12 | Compare address options and effective URLs against retained findings. Try both IIS indicators and restricted filesystem functions. Compare applicable totals on Overview, Infrastructure and reports. |

The PHP fixtures are supplied for manual execution. Their stubs cannot establish real database concurrency, WordPress lifecycle behavior or host support. The five [host studies](INF-0.0.260.md) remain open.

No CI, deployment or live host actions. Native host acceptance remains open.
