# v0.0.271 · CMP-04 database review

Based on [v0.0.270](CMP-0.0.270.md). No CI, deployment or stable promotion.

The shared advisory lock binds acquisition, ownership and release to the originating connection. Login counters share a schema probe and use uncached revision-guarded writes. Discovery retains atomic scan leases and option invalidation. Monitoring separates schema checks and bounded reads. Policy reads bypass stale autoload data, uninstall rechecks its allowlist and server variables remain limited to the approved set. No new persistent resources or schema changes.

## Local validation

- All 12 changed PHP files passed PHP 8.4.29 lint. Fifteen local fixture scripts passed, including login concurrency, module lifecycle boundaries, privacy cleanup, scan races, statistics and lock behavior. The new fixture ran both with and without MySQLi. The connection failure test used a missing local socket. Native success and live multi-session behavior still need staging verification.
- Compared 26 distinct normalized SQL-related string tokens against the parent. Both sets matched. This checks text, not live query semantics.
- Rescanned all ten changed first-party PHP files with the same rules as v0.0.270 and carried over 185 unchanged files. WPCS 41, NativeStandards 403, QualityRules 1. Total 445 raw and 404 after cross-pass overlap. No changes to rules or scoring.
- CMP-04 went from 63 reports to two. Both profiles flag the same mysqli_init call in PhpStatsWriter. Keep separate nonpersistent writer initialization and driver timeouts. The global WordPress connection may be in a transaction. The database sniff recognizes literal global wpdb calls and has limited coverage of injected connections and driver methods. Direct SQL remains necessary. Counts alone do not certify compliance.
- Open groups include seven CMP-01 reports, two CMP-04, 164 CMP-05, 162 CMP-06, 34 CMP-07, 34 CMP-08 and one CMP-09. Keep previous host acceptance items open.

831 ZIP entries verified. SHA-256 `48936c89bca3a97b3bda469cc61b093fb087e63ca1d350c85795d6f8562506fd`.
