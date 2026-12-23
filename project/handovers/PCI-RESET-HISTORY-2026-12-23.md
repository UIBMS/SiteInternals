# PCI-RESET-HISTORY — historical reset correction

Date: 2026-12-23 (UTC). Owner reported Settings reloads but ratings remain with 0.0.123. Owner authorized one live reset reproduction, one narrowly scoped disposable MySQL regression and deployment. No live scan or routine CI authorized.

## Reproduction and correction

- One-time diagnostic Actions run [51403886226](https://github.com/UIBMS/SiteInternals/actions/runs/51403886226) stopped before POST because the expected login form was absent. Its workflow was removed from demo branch (4127e30bd8689f2eab8518e4947ad252de868daa).
- Authenticated browser verified v0.0.123, submitted the owner-approved confirmed reset and obtained `wpi_inspector_reset_result=restricted`; the UI said reset could not be confirmed. No successful deletion receipt. Exact host-specific exception not captured.
- Reset previously reused complete current work-session validation before deletion; historical cursor formats could therefore prevent their own cleanup. Correction uses reset-specific active lease recognition and permits obsolete, expired or malformed cursors to be removed under the exclusive site gate; recognizable active leases still block reset. No bypass of capability, nonce, report path validation, or active write protection. Typed failure receipts distinguish reset failures.
- v0.0.124: [PR #391](https://github.com/UIBMS/SiteInternals/pull/391), candidate f12a201ad43755f04c2cbbcc02035886f5a85ee6, main squash ae1e0e637315b444b6ceeda54681a75a82c9ed1d. No scanner, score, or UI redesign; no findings in MySQL.

## Validation and deployment

Owner-authorized disposable [run 51405233539 job 158834804669](https://github.com/UIBMS/SiteInternals/actions/runs/51405233539/job/158834804669) succeeded: PHP 7.4.33 lint six files, MySQL 8.0.31 nine regression passes, including historical active guard, stale/malformed cleanup, report deletion, retry, unrelated path preservation and no findings in DB. Full installed Plugin Check not rerun.

Demo promotion 8df5fcff5b20ab6ec916075eb35aa0a942a73a8c; product tree 9693d9a447293d408b6d5afb9d56c42e4dfc7422; package SHA256 e82d07c26ac678752f31777b27f9aecf71dc2bc919a0adfb25cde76211fe10eb.

[Deployment run 51405582036](https://github.com/UIBMS/SiteInternals/actions/runs/51405582036) verified previous recovery package; authenticated native installation at 18:24:17 UTC and active 0.0.124 at 18:24:19 UTC. Settings checks passed until saved rating timestamp comparison: STOP at 18:24:48 UTC, run failure, no reset attempted by workflow. No rollback indicated. Subsequent browser read verified active v0.0.124, 17 plugins, 16 unrated and one provisional saved assessment. Reason for changed timestamps not established; no claim that live reset succeeded or all previous rating stamps were preserved. Owner asked whether they reset/scanned concurrently.

## Next action

Owner tests explicit reset after update (or separately authorizes another live reset). Verify no saved rating stamps, retained reports unavailable, unrelated settings intact. If failure persists record typed reset receipt. No assistant-initiated further reset or live scan without approval.

Owner also requested a list of scan messages. Existing normal path: Preparing inspection; Inspecting plugin; Preparing this plugin's inspection; Inspecting with real progress, elapsed active seconds, throughput, estimate and reused-file count where available; Verifying inspected source; Static scan completed. Recovery/partial report messages conditional. Proposed clearer stage/throughput and report verification lines are discussion only; not implemented in this batch.
