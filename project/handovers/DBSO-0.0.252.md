# Site Internals v0.0.252 · DBSO acceptance

The owner confirmed both installations. [PR #516](https://github.com/UIBMS/SiteInternals/pull/516) merged the [stable baseline](https://github.com/UIBMS/SiteInternals/tree/v0.0.252). Based on the verified v0.0.251 stable plugin. ZIP SHA-256 `37c29f882a58787d217efef46bad8cbcafe7e0b6554e9ac970a67d0c14188817`.

All 814 files matched the packaged source. Only the version fields and readme changed in the plugin. The external test fixture avoids a deprecated reflection call on PHP 8.5. No schema migration, data cleanup on upgrade, interface change or new storage optimization was introduced.

## Installed checks

Isolated WordPress 7.2 copies on PHP 8.4 with MySQL 8.0.46 and MariaDB 10.11.14. A local database backup preceded the upgrades. Both engines passed the following checks.

- Wrote synthetic findings, historical points and an Inspector session on v0.0.246. Compared the same diagnostic history and manual and scheduled points before new writes on v0.0.251 and v0.0.252. Reopened the fixture grade of 99, checked the warning filter and compared downloaded JSONL content after each step.
- Six equivalent database findings used 737 bytes of evidence on v0.0.246 and 252 bytes on both later versions. This measures payload bytes only. No new savings are attributed to v0.0.252.
- Ran local Core, PHP and Database diagnostics. Captured scheduled history under the required locks and rejected duplicate run IDs. No live schedule was enabled.
- Verified concurrent lock refusal, rollback on lost authorization, Inspector access denial, replacement at the 500-row ceiling, bounded pruning of 50 expired records and retention of a paused work row until cancellation. The saved grade and report remained readable.
- Verified a separate wp_7_ prefix with its own options table. This simulated blog separation on single-site WordPress.

## Regression scope and remaining checks

69 regression invocations each on PHP 7.4, 8.3, 8.4 and 8.5, four JavaScript checks, focused Core, Inspector and History fixtures and local packaging checks passed.

Full network multisite, denied SQL DELETE privileges, real scheduler dispatch, interrupted processes and full and partial downloads through a live browser remain unverified. Local validation did not deploy to either site. Back up files and database before testing. Avoid older readers that predate compact evidence.
