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

Owner confirmed combined CFG-03 promotion and clarified that approved software batches should always deploy to btcy.eu. [Promotion #368](https://github.com/UIBMS/SiteInternals/pull/368) merged at `e9687cc58047f9e644d3bfc43176ed2bb8e141aa`, pinning exact reviewed product tree and verified v0.0.115 recovery digest `ff311192e900908552d11e3dd9241f0bb5f9aeabd799f07ad8269255d3009b05`. v0.0.117 package SHA-256 `29ac27ae4c0cf9772acb19de01ad8551d08fbfc31f637954452af41d89af6782`.

[Workflow run 51132828936](https://github.com/UIBMS/SiteInternals/actions/runs/51132828936) attempts 1 and 2 verified the package but stopped before credentials/upload because the native login form was unavailable. Attempt 3, job 157909998322, confirmed installation of v0.0.117 at 18:17:34 UTC and exclusively active identity at 18:17:36 UTC. Later read-only observation stopped: `Saved rating assessment timestamps changed; no reset was attempted.` The full stamp contains displayed rating metadata, so this does not establish a timestamp alteration or its cause. No settings mutation, rollback, reset, new live scan or public release was attempted. Preservation across replacement is not certified.

Attempt 4, [job 157913632166](https://github.com/UIBMS/SiteInternals/actions/runs/51132828936/job/157913632166), succeeded at 18:22:21 UTC in the already-active, read-only path. Current security/settings, Inspector rating markup and saved stamps, six categories and coverage, native links, 17/17 eligible plugins, Full Site Report controls, monitoring preferences and isolated views were verified. No installation, new scan, reset or settings changes. A fresh baseline cannot prove prior rating stamps unchanged across the replacement. Owner may now retry the affected plugin and report any specifically classified failure; direct live recovery and dedicated Compatibility enhancement remain unverified/pending.
