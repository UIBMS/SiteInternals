# PCI-OPTIONAL — assessment independent of optional detailed reports

Date: 2026-12-23 UTC. Owner reported Kadence Blocks on 0.0.119: "Private report storage repeatedly rejected a read or write. Check available disk space and filesystem access, then inspect again." Owner approved separating scoring from the optional detailed findings/report; no individual finding rows in MySQL.

## Changes

- Existing worker collects aggregate facts and marks before optional append. Per-plugin transactional source cursor and verification remain authoritative; no scoring rules or weights changed, no PHP source execution, cron or additional dependencies.
- New optional boolean `report_available` in the existing schema-8 temporary job payload; old jobs missing field remain valid. After confirmed report-only path/I/O/loss/data error or report-size guard, close private handles and persist summary-only mode in the same authenticated job/transaction. Do not retry/restart source scanning for this failure, never reopen an unsafe path or expose partial detail. Cache reuse also stops for that job. Next new inspection attempts normal report storage again. Database/auth/source verification errors remain real failures.
- Report failure during obsolete cleanup does not prevent SQL traversal cleanup and score computation; unknown/unsafe entries are not deleted. Final score is saved only after source verification, even if details cannot be read; late page/export loss leaves prior score unchanged and yields summary only.
- Browser keeps result/coverage/counts, hides details and export controls, displays explicit notice and continues independent plugin panels; no partial export. Saved assessments contain aggregate marks/counters, not per-finding rows. Retains request slicing and no total duration or global concurrency cap.
- Exact original filesystem operation on live site is not identified. No new live inspection performed; this is a robustness design, not proof that the demo filesystem has been repaired.

## Local verification

- PHP 7.4.33 syntax for changed functional PHP and proof; Node syntax.
- Updated `project/verification/inspection-report-recovery-proof.php`: fresh disposable loopback MySQL 8.0.31; healthy report paging including unused empty index, missing committed report with same token/generation and unchanged prior rating until verified finish, unsafe index not touched, exact same aggregate excluding timestamp, no finding rows in SQL, healthy detail on a fresh job, late page loss without rewriting rating, persistent obsolete cleanup I/O with unknown file untouched, first append failure, direct final verification report loss, inaccessible private plugin report root/cache with exact score and findings count, actual permission denial still enforced. Passed final expanded proof.
- Updated `project/verification/inspection-report-ui-proof.js`: Node DOM/fetch fixture (not real browser) passes network/DB committed generation recovery, independent panels, actual permission denial, summary-only fallback without new lease and old transport retry response. 
- Pinned Plugin Check static review of five changed functional PHP files: zero errors and zero warnings. No routine CI, no public release, no reset.

## Source and demo

- Main [#379](https://github.com/UIBMS/SiteInternals/pull/379) merged `9f9256ddffe7b1f9f5e65974f14920d0cd5015a6`; product tree `b0f50055605773673c1579891054808b6b1bac6c`.
- Demo [#380](https://github.com/UIBMS/SiteInternals/pull/380) merged `cd1618ac37004342d9b940f1593031bcc428b3bd`; exact source/tree and added pinned 0.0.119 recovery archive preparation while retaining previous archives.
- [Workflow 51311904732, job 158512977838](https://github.com/UIBMS/SiteInternals/actions/runs/51311904732/job/158512977838) succeeded. Target ZIP SHA-256 `58657c2c982d51b5572f7202f6c45ab96d7df0e931190b1a883afad60ef5f51f`. Final verification at 10:43:45 UTC: v0.0.120 exclusively active, in-place replacement; saved settings and rating timestamps preserved; 17/17 eligible, no live inspection or reset.

## Follow-up

Owner refreshes and retries Kadence Blocks or any plugin. Expected: same verified assessment with detail when available, otherwise explicit saved assessment/summary-only notice. Actual runtime coverage or compatibility remains bounded by evaluated rules and available PHP engine.
