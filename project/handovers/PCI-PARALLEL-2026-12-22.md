# PCI-PARALLEL — independent plugin inspections

Date: 2026-12-22 UTC. Owner approved removing site-wide concurrency and inspection budget restrictions and authorized demo promotion after manually resetting ratings.

## Delivered

- v0.0.115, product [PR #362](https://github.com/UIBMS/SiteInternals/pull/362), merged source `e3dd1a6830b9115a794d9f4202bea06215df4a14`, exact plugin tree `59244640a23eae8a4f1313fa77cfcaf15c2b9128`.
- Per-plugin advisory claims, sessions, work rows, private finding/report and analysis cache directories. Independent plugin jobs can commit while another job is open. Same-plugin duplicate claims remain blocked; the site-level reset gate is shared for ordinary work and exclusive only for explicit reset. No fixed site-wide concurrency cap or total inspection time limit.
- Adaptive PHP request slices and automatic browser retry with committed cursor reconciliation for ambiguous or transient AJAX responses. Preserve independent panels, tokens and completed report access. Browser must remain available for AJAX continuation; whole-tab closure, host failures, permanent errors and server resource limits remain outside guarantees. No cron or plugin-code execution.
- Scores are persisted as aggregates; temporary traversal metadata and checkpoint state in MySQL, detailed findings in scoped private files. Old singleton temporary sessions/reports are not migrated, historical ratings are not implicitly reset.

## Validation

- Local isolated real MySQL 8.0.31 proof initially reproduced a cross-plugin lock timeout on cleanup using DELETE ORDER BY row_id. Corrected cleanup to select plugin-scoped row IDs and delete in small chunks; rerun passed, covering independent transactions, duplicate-claim refusal, scoped work/findings, both ratings, replacement isolation and guarded explicit fixture reset.
- Node browser proof passed: independent panels, exact tokens, retained results, automatic committed-cursor recovery.
- PHP 7.4 lint on all eight changed runtime PHP files; pinned Plugin Check review ruleset across 116 first-party PHP files: zero errors and warnings. Full installed official Plugin Check recheck, actual concurrent live scans, large-plugin duration, MariaDB and hosting resource profiling not performed. No routine CI, no additional demo rating reset or scan.
- Earlier one-shot user-authorized diagnosis run 51107178804 stopped at missing native login form without submitting scan; no specific live interrupted AJAX response captured. Recovery architecture is verified locally, not a claim that every possible hosting failure is solved.

## Demo

- [PR #363](https://github.com/UIBMS/SiteInternals/pull/363), merged `bb84d90038fe16d3492eb0990bb57e7ebc6a7023`; pinned exact reviewed source.
- Archive SHA256 `ff311192e900908552d11e3dd9241f0bb5f9aeabd799f07ad8269255d3009b05`; verified prior v0.0.114 recovery digest `e8618cbf2a2a0c9ecafc8fa7a0245a4cc0a7d1634a37f24e392db1e847a9dc89`.
- [Workflow run 51125676462, attempt 2](https://github.com/UIBMS/SiteInternals/actions/runs/51125676462) verified v0.0.115 exclusively active at 17:44:04 UTC, settings preserved, rating markup/timestamps and 15/15 eligible; GET only. Attempt 1 stopped before credentials/upload because the configured route returned no native login form.

## Next acceptance

Owner can start two or more different installed plugin scans on the demo, observe individual progress and saved scores, and recheck installed Plugin Check. Dedicated PHP compatibility rules for the plugin's declared minimum PHP version through PHP 8.5 where supported remain outstanding; do not treat existing Compatibility N/A as resolved. No new live scans without authorization.
