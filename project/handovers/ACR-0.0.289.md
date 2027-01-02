# Site Internals v0.0.289 · ACR-08 through ACR-12

[PR #549](https://github.com/UIBMS/SiteInternals/pull/549) merged as 249de56d94e7c376a3eecfd4a74061efa26016fd from [v0.0.288](RDR-0.0.288.md). Review build. Live acceptance pending.

Finish active inspections before updating. Analysis revision 5 separates the new evidence checks from cached results. Run a fresh inspection after installation. Historical reports remain unchanged.

## Changes and boundaries

- ACR-08. Traced request parsing through the admin callers. Read-only navigation needs a separate path from mutations. The sampler uses header authentication. Module, privacy, optimization and plugin operations retain their caller permission checks and operation-specific verification. Reject missing or sentinel actions, empty fields and tokens changed by filters. Compare the POST and merged values before the native WordPress verifier.
- ACR-09. Refuse write-mode opens through a final symlink. Retain the existing path, identity, lock and byte checks in callers. A link check alone cannot eliminate a filesystem race. The Inspector recognizes the exact resource and stream type checks on the descriptor passed to read, write or close. It cannot infer authorization to open a path.
- ACR-10. Restore the original reporting level in an outer finally block around output and XML cleanup. Recognize an exact local snapshot and restore pair and a silent warning/notice handler with one callback and unconditional cleanup. This checks local structure only. It cannot establish arbitrary callback behavior or provide process isolation.
- ACR-11. Reject malformed parsed hosts and persistent connection prefixes for the private statistics writer. Preserve both timeouts and private autocommit. Keep the verified HTTPS login alias and native WordPress login script context. Keep the upstream PHPCS configuration property with its required spelling.
- ACR-12. Added source checks and negative fixtures in tests/manual/acr-12.php. The Inspector displays the reason for each new exception. No plugin-specific exemptions, new suppressions, scoring weight changes, module resources, schema, styles or permission changes.

## Local verification

PHP 8.4.29 lint passed on 199 first-party PHP files. Full WPCS with existing annotations and QualityRules both returned zero. The local progressive controller scanned 199 first-party and 561 bundled PHP files with zero skipped. It reached the done phase. Its provisional result uses the existing incomplete status because rule coverage remains limited. The score was 99/100 with 100% file coverage and 57% check-family coverage. Runtime Plugin Check, advanced dataflow and cross-version compatibility are outside the four fully evaluated families.

| Inspector result | v0.0.288 | v0.0.289 |
|---|---:|---:|
| Raw observations | 41 | 41 |
| Overlapping evidence | 16 | 16 |
| Confirmed | 0 | 0 |
| Review | 18 | 12 |
| Verified exceptions | 7 | 13 |

Six review items now have direct source evidence. Three cover open descriptors, two cover restoring the same reporting level and one covers scoped warning handling. The twelve remaining reviews cover six path operations, three request reads, one private database initialization, one login global and one upstream property. Further reduction needs stronger evidence or a safe API replacement.

Local checks passed for rejected requests, stream and ownership behavior, error and output restoration including a nonremovable buffer, parser counterexamples, private writer failure without a server, module inventory, progressive scan and report integrity, history and findings controls. The portable fixture passed after retrieving its two legacy dependencies from the pinned parent. No CI, live WordPress, actual database handshake, official Plugin Check or additional PHP runtimes were run. The demo manifest still targets v0.0.200 and does not establish a current recovery point. No deployment.

Verified all 841 ZIP entries against plugin tree 376a3788ce7409c2a194f4a19524d70432874241. SHA-256 03f7dae6e543a824a083d86d607a6739327c9cac694afe9120ae2619e5a7a07c.
