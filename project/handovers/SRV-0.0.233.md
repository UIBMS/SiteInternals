# Site Internals v0.0.233 — SRV-12 validation

**Stable baseline.** Git d679f840, based on the v0.0.232 plugin tree. Only the version header, runtime version and readme stable tag changed. All 796 ZIP file paths and Git blob hashes checked. No interface, schema, policy or enforcement changes. No production changes. Full support remains unverified.

SHA-256 of installation ZIP
`5cc20b766140e6706f37fcad1ace07cf789d5e83a707fdfc890c503ed9f5e4b2`

## Server results

| Server | Local evidence | Remaining coverage |
| --- | --- | --- |
| Apache 2.4.58 | Upgraded from 0.0.232 with three settings retained. Verified all eight hardening combinations, independent toggles, five global aliases and an individual plugin alias, original paths, failed saves, foreign edits, restoration and reactivation. Local TLS probes and WordPress PHP fixtures. | Shared hosting, different override policies and production caches. |
| Nginx 1.24.0 with PHP-FPM | With no preconfigured denial, a custom per-directory INI filename and separate static reader, confirmed uploads PHP denial with CSS available, sensitive file denial, new backup coverage, rollback, interrupted reset and deactivation. Direct delivery with the same user correctly left unverified protection off. | Same-user static delivery remains a limitation. No general Nginx rewrite or alias certification. Short INI cache lifetime in lab. |
| LiteSpeed | Simulated server identification and capability rendering only. | Native enforcement, alias behavior, recovery and timings require a LiteSpeed host. |

The opt-in save handlers were measured separately. The Apache fixture recorded 31 successful saves (6.7–84.9 ms, 8–12 queries). Nginx recorded four successful sensitive-file saves (13.8–58.4 ms, 9–10 queries) plus a deliberately unconfirmed save. These small samples exclude browser latency and do not estimate throughput.

## Default frontend measurements

WordPress 6.4.3, PHP-FPM 8.4.28 with OPcache enabled, MySQL 8.0.46, local loopback, one worker, no page cache. On each server, discard ten warm-up pairs then alternate request order across 100 pairs on the same homepage with the plugin loaded or filtered out. Values are paired active minus inactive differences in milliseconds, shown as median / P95 / P99.

| Server | Plugin load interval | PHP through shutdown hook | Client elapsed |
| --- | --- | --- | --- |
| Apache | 0.58 / 1.46 / 1.73 | 0.36 / 17.74 / 30.26 | 0.46 / 17.78 / 30.62 |
| Nginx | 0.66 / 1.80 / 3.02 | 0.67 / 14.19 / 25.93 | 0.87 / 14.26 / 26.33 |

Median PHP overhead stayed below 1 ms. Peak PHP memory increased by 936 bytes on both. Tail latency varied substantially. These results apply to the local workload only. Each active request made 28 queries vs 27 inactive. The extra SELECT reads the existing uibms_wpi_module_state option. SQL tracing found no added diagnostic query. Script and style handles matched, with no plugin asset URLs or WordPress HTTP API attempts. No browser timing or load test was performed.

## Regression checks

All 69 PHP checks passed on each of PHP 7.4, 8.3, 8.4 and 8.5 in the sequential run. Four JavaScript tests, targeted WordPress coding standards, local CI checks and packaging passed. Earlier concurrent runs intermittently failed the same cgroup CPU sampling assertion on PHP 7.4 and 8.3. The cause remains unresolved. No test assertions or plugin behavior were changed to obtain the sequential pass.

The owner confirmed successful testing on btcy.eu and uibms.com. Detailed host coverage remains as recorded above.
