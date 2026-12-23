# PCI-REPORT — private inspection report recovery

Date: 2026-12-23 UTC. Owner reports "Private inspection report storage could not be verified. The last committed progress is retained." Kadence Blocks was affected; fix must be plugin independent. Owner authorized one live diagnostic attempt and standing demo deployment.

## Investigation

The authenticated diagnostic [run 51306140667](https://github.com/UIBMS/SiteInternals/actions/runs/51306140667), job 158493182401, returned HTTP 409 busy on start before any scan, around 10:11 UTC. Existing claim not overridden; no reset, settings writes or additional diagnostic run. Exact original live failure therefore not reproduced. Diagnostic files added in #374 were removed by #376.

## Implementation

- Typed allowlisted storage errors distinguish confirmed missing/truncated committed extents, transient report I/O, unsafe/unavailable storage path and invalid data. Confirm absence from accessible directory listing; never interpret denied access as proof of absence.
- Ignore absent zero-length unused indexes when reading; recreate empty indexes on append. Verify expected nonempty committed extents on explicit resume and before saving new completed assessment.
- When committed extents are confirmed lost, authenticated same-plugin start rotates to a new isolated token and zero counters, cleaning obsolete work through existing scoped cleanup. Old completed score preserved until successful replacement.
- Browser renews authenticated start once on confirmed loss, validates token and nonces; retries transient I/O three times with committed-generation status reconciliation. Permanent failures remain explicit; no scan lifetime or cross-plugin concurrency cap and no weakening of filesystem validation. Totals/findings remain source-as-data; no individual finding rows in MySQL.
- No changes to scoring model, rules, database schema, compatibility or CSS.

## Verification

- Exact candidate PHP syntax on PHP 7.4.33 and Node JS syntax.
- `project/verification/inspection-report-recovery-proof.php`: disposable real loopback MySQL 8.0.31; missing unused zero-length index does not prevent page read; deleted committed report after verification stage causes rollback and keeps earlier rating byte-identical; authenticated new start returns fresh token and rebuilt exact counts/findings, saves only on completion; directory substituted for index rejected without new lease or rating. Passed twice including final candidate.
- `project/verification/inspection-report-ui-proof.js`: Node DOM/fetch fixture, not real browser; existing network/DB/permission cases plus automatic report rebuild, independent plugin panel and transient I/O status/retry behavior passed.
- Pinned upstream Plugin Check static review of six changed PHP runtime files: 0 errors, 0 warnings. No routine CI, no public release. No claim that all host failures or all plugins are proven error-free. Full live scan remains owner acceptance.

## Source and demo

- Main [#375](https://github.com/UIBMS/SiteInternals/pull/375), merged `ce9b270162085616d9a15ca4550bc3743242f452`, product tree `0cd27e1faaaa4afb1b01d15ae7ca52de43d9254f`, v0.0.119.
- Demo [#376](https://github.com/UIBMS/SiteInternals/pull/376) merged `4be77ed240fa2075438462d5b2912ad7243ec6ac`. First [workflow 51308334656](https://github.com/UIBMS/SiteInternals/actions/runs/51308334656) safely stopped before authentication: the historical 0.0.117 archive was absent from package preparation. [#377](https://github.com/UIBMS/SiteInternals/pull/377), merged `4db0ca3c9d6f71e34dde485aa9a87c33bd22ae08`, restores both pinned archive preparations without changing product or safety guards.
- [Workflow 51308748425, job 158502104531](https://github.com/UIBMS/SiteInternals/actions/runs/51308748425/job/158502104531) succeeded. Target ZIP SHA-256 `0fb01cf226e254184c6766df4d204b7b995868621378652b8d70f9aefcd7792f`. At 10:27:10 UTC v0.0.119 verified active in-place, previous settings and saved rating timestamps preserved; 17/17 eligible, no inspection or reset. Both recovery digests and exact source verified.

## Follow-up

Owner refreshes the demo and retries a plugin inspection. Persistent storage-path/permission/full-disk failures cannot safely be treated as success. PHP cross-version Compatibility remains a separate outstanding enhancement.
