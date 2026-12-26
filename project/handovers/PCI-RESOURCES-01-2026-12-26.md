# PCI-RESOURCES-01 — Administrator Inspector resource preferences

Date: 2026-12-26 (Cyprus). Owner requested hard-coded resource preferences on existing Settings → Plugin Inspector. Scope limited to Inspector; no return to the stopped cleanup automation.

## Implementation and decisions

- Reviewed main `5c4660a234fe18de6653f62203ed2db4b88fa938` (0.0.143), [PR #416](https://github.com/UIBMS/SiteInternals/pull/416) merged at `9803a5e1c773274531abb6051859253907543b42`; exact product tree `40e7422b3f8d3b76443e908b513978467888f4b7` (0.0.144).
- Native non-autoloaded site option `wpi_inspector_resources` owns memory and report policy, strictly validated as whole MiB, overflow-safe, with permission checks (single-site component administrators, capabilities, authenticated actor, POST and operation-specific nonce), read-back success receipt, independent AJAX Settings navigation. No reset/schedule/scan on preference save.
- Analysis memory budget: 0 automatic, finite PHP headroom clamped to available memory; unlimited-PHP host defaults to prior 128 MiB conservative allowance. Explicit budget ≥32 MiB bounds estimated additional analysis headroom, not the total PHP process, and cannot override PHP/hosting ceilings. Essential 16 MiB reserve, per-file memory expansion estimates, minimum headroom, lexer/IO chunk and slice safeguards remain fixed. Does not set PHP configuration; cannot guarantee a server will grant a requested amount.
- Maximum detailed report size: 0 no administrator-imposed cap (preserves current active JSONL behavior); positive MiB caps each new report individually, not total account storage. Existing per-request and format/stream integrity checks remain; old indexed report and legacy session limits remain compatibility safeguards. New progressive jobs snapshot preferences, existing jobs and reports are unchanged. Reaching the configured budget drops uncommitted detail, retains the checked prefix where available, continues analysis and labels partial detail separately from the assessment. No automatic deletion or retry that bypasses the selected cap.
- New partial report references retain the typed storage reason after refresh, including administrator budget, filesystem path/read-write, validation and missing-data failures. Historical partial references without a reason cannot be reconstructed. No change to scoring, rules, retention timing, dependencies or background actions.
- The observed WooCommerce scan had all 3,843 PHP files analyzed and 67,741 observations but only 14,672 retained, with a partial report. The active JSONL writer already has no arbitrary overall byte/finding count cap; the exact earlier retention failure is not established by this batch or explained by an arbitrary active limit. Earlier cPanel observations did not establish a resource fault. New diagnostics will help distinguish the actual cause on a future explicitly authorized scan.

## Local validation

- All modified PHP files linted on PHP 7.4.33 and 8.4.27; two new disposable preference/authorization proofs passed on both versions, validating default/invalid/saved/rejected values, read-back, capability/actor/POST/nonce, AJAX receipt, host clamp, typed report size guard, preserved committed extent and unlimited behavior.
- JSONL reliability proof passed on both runtimes (130,000 findings, 43,924,984 committed bytes, oversized rows, UTF-8, signed paging, complete download, relocation and rollback). Real pinned native worker on 8.4 passed contextual evidence, policy snapshot across changed preferences/new jobs, omission, source integrity, paging and analyzer failure isolation.
- JS syntax and both existing focused Inspector UI proofs passed. The older monolithic in-memory progressive fixture exhausted 128 MiB CLI memory and failed its resume assertion with 512 MiB on both unchanged 0.0.143 and this batch; not a new regression and not repaired in this scoped batch.
- Exact local ZIP: 764 source files matched, SHA-256 `9b3ac0ca2a0011bb8725c0d45ccb5cbf88165fcad184413e76b3d3134bd2ee85`. Reviewed diff and exact remote tree.
- Full real native PHP 7.4 engine (XML extensions missing locally), PHP 8.5, disposable MySQL reset and live scan/persistence mutation not run. No routine CI tests.

## Demo promotion

No promotion performed. The demo promotion step required separate owner approval in the current request context and was blocked before ref update. Remote `demo/btcy-eu` remains `08d7ae3891b1e3b065bfbb78ded87cdb670630ff` with v0.0.143; last verified active deployment is [run 51940776503](https://github.com/UIBMS/SiteInternals/actions/runs/51940776503). Main is v0.0.144; no new live verification. Prepared exact v0.0.144 product tree, prior v0.0.143 recovery archive exact 763 files locally (compression digest differs); prior verified runner digest `89edf9a5f4bbb4ff60f9a6b62b846fe819cbf6ffb384d9a85601932225e168d3` remains the recovery pin. The proposed promotion adds read-only settings form verification; owner authorization is needed before moving the demo ref. No CI, no live scan, no reset, no setting writes.

## Remaining acceptance

Revaz may choose resource preferences on Settings → Plugin Inspector, save and refresh, then explicitly re-inspect WooCommerce and examine actual report completeness/failure reason. This batch does not establish that the earlier report truncation is resolved. No cleanup automation, live reset, public release or other work authorized.
