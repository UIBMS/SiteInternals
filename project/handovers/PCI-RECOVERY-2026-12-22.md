# PCI-RECOVERY — database reconnect and transaction recovery

Date 2026-12-22 UTC.

## Owner report and scope

The v0.0.115 demo displayed a generic inspection storage/permission/session error around file 115. The isolated local v0.0.115 proof finished 116 first-party PHP files including final score persistence and progressed to 238 files in the complete package. Exact live exception was not captured. Owner approved correcting recovery and diagnostics after those findings. No routine CI, live scan or rating reset.

## Implementation

- [Software PR #367](https://github.com/UIBMS/SiteInternals/pull/367), v0.0.117, main source `e2f6c12deb56ebc69eabb58da290de4ae89f54a8`, exact product tree `f53ae4fbffe2a4f013e329e4a19ad9966da3fd00`. Includes separate approved CFG-03 v0.0.116 source already on main.
- Classify known MySQL/MariaDB connection loss, deadlocks and lock-wait timeouts as recoverable. Separate permanent database, schema, session, report, rating, permission and cursor failures; generic unexpected errors are not mislabeled as permissions. No SQL, credentials, source or raw exception returned.
- WordPress can reconnect and replay a query. Guard mutable work/session/rating SQL itself using the connection's advisory claim, not just a preceding PHP guard; recheck after COMMIT. Best-effort rollback/lock release must not mask original classification. Uncertain commit reconciles server's committed generation; replay only when unchanged, backoff for repeated transient errors, final result recovered through page endpoint. Existing same-plugin claims, file checkpoint and reset rules retain isolation; no new overall cap or cron.
- Normal request and hosting resource constraints remain; repeated permanent or unsupported operations are not automatically retried. No database schema change or reset. Actual reported demo failure not definitively reproduced.

## Focused proof

Disposable real MySQL 8.0.31: independent simultaneous transactions, duplicate-claim refusal, scoped work/findings, guarded reset; simulated wpdb-style connection replacement and real replay, before work/session write, before COMMIT and after actual COMMIT. Actual InnoDB lock wait on shared rating slot, lost final commit and lost final acknowledgement; status/page recovery, exact findings and one persisted score. Browser proof: independent panels; network loss and repeated database retry only after committed status, exponential delay; permanent permission failure stops affected panel only. PHP 7.4 syntax of seven modified PHP files, pinned Plugin Check review of 116 first-party PHP files: zero errors and warnings. Full installed official Plugin Check, PHP 8.4/8.5, MariaDB and actual demo scans not performed in this batch.

## Demo

[Draft promotion #368](https://github.com/UIBMS/SiteInternals/pull/368) pins the exact reviewed main product tree and prior verified v0.0.115 recovery digest. Demo stays v0.0.115 until owner confirms combined promotion, because CFG-03 v0.0.116 was separately merged but deliberately not deployed. No deployment triggered. Next: confirm combined release, promote via existing GitHub Actions credentials and verify read-only. Owner then retries affected plugin to confirm recovery or report new specific failure. Dedicated PHP compatibility assessment remains pending.
