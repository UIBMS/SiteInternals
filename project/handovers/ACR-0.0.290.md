# Site Internals v0.0.290 · ACR-13 through ACR-18

[PR #551](https://github.com/UIBMS/SiteInternals/pull/551) merged as 86c9af2674fe3fd97422044dbaacc5962b3dd26a from [v0.0.289](ACR-0.0.289.md). Review build. Finish active inspections before updating. Run a fresh scan for analysis revision 6. Historical reports retain their original assessments.

## Changes

- ACR-13. Compare the exact merged token and call the native action verifier in the same private method. Preserve denial on malformed tokens and the native verifier's false result. Remove one obsolete suppression. A malformed POST body can no longer qualify as an empty sampler request. Limit samplers to the database and runtime routes.
- ACR-14. Recheck the canonical parent before local mutations, including exclusive creation. Reject hard-linked regular files for updates, permission changes, replacement and removal. Preserve final-link unlink behavior and the single same-directory rename. Callers remain responsible for permitted roots, original file identity and contents. These checks cannot eliminate all concurrent filesystem races.
- ACR-15. Require a complete parsed host tuple and reject persistent hosts at eligibility and connection time. Isolate handle setup, including both timeouts and cleanup on failure. Only an unconnected initializer in a final wpdb subclass with the verified control flow receives the new explanation. Connection and transaction behavior still need separate testing.
- ACR-16. Check the configured slug before dispatch. The new evidence checks the strict path comparison, HTTPS branch, recursion guard, fixed WordPress login script and terminal exit. It makes no claim about how the alias was configured.
- ACR-17. Check the declared public instance field before assigning it. The scanner verifies the reflected type, property name and guard. Keep the upstream CLI constructor out of the web request.
- ACR-18. Added local fixtures in tests/manual/acr-18.php and acr-18-runtime.php for independent source examples, rejection cases, local path substitutions, login routing and simulated database failures. No changes to scoring weights, permissions, styles, module resources or storage schema.

## Remaining work

| Local self-inspection | v0.0.289 | v0.0.290 |
|---|---:|---:|
| Raw observations | 41 | 39 |
| Overlapping evidence | 16 | 15 |
| Confirmed | 0 | 0 |
| Manual reviews | 12 | 8 |
| Verified exceptions | 13 | 16 |
| Provisional score | 99 | 99 |

One grouped merged-request observation cleared in both profiles. Three other items now have source evidence. No new suppressions. The zero-review target remains open.

The remaining high-priority review is the shared POST reader. The GET reader and six native path operations are moderate. The request readers also serve dispatch before an action is known. Authorization is enforced at individual handlers, including the module lifecycle, plugin operations and header-authenticated samplers. A generic read alone cannot establish those checks. File opening, chmod, rename, unlink, mkdir and rmdir likewise depend on the caller. Future evidence should verify the actual data flow and callers, including negative cases when a guard is missing.

## Validation and release limits

Local PHP 8.4.29 lint passed on 199 first-party files. WPCS with existing annotations and QualityRules both returned zero. The progressive scan reached the done phase for all 760 PHP files, including 561 bundled files. No skipped or unsafe entries. The existing incomplete response marks a provisional assessment. File coverage was 100% and check-family coverage 57%.

Local checks passed for request and sampler rejection, ownership and cache expiry, symlink and hard-link rejection, atomic replacement, disabled warning handlers, open_basedir, upload protection, login dispatch, isolated writer failure and cleanup, module inventory, redesigned history and findings controls, progressive inspection, report recovery and negative source variants. The database success path used a double. The native mysqli failure check used a missing local socket. Live WordPress, actual database handshake, Windows, other PHP runtimes and official Plugin Check remain unverified. No CI or deployment. The last demo push failed and its manifest still targets v0.0.200 without a verified current recovery point.

Verified all 841 ZIP entries against plugin tree 6a470189031f1050449e8ec3dfea3053308bca96. SHA-256 fc3dd39673399e3e565ea46767e1bd4cf1f013dad76099cdf0201e9e30b03cec.
