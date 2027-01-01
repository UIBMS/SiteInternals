# v0.0.273 · CMP-07 and CMP-08 review build

Parent [v0.0.272](CMP-0.0.272.md). Keep v0.0.268 as the accepted baseline. No CI, deployment or stable promotion.

## Runtime and PHP quality

- The Inspector shares the cleanup path for bootstrap and analysis. Both restore PHP error reporting, libxml settings and output buffer depth in a finally block. The bundled PHPCS settings API retains the same severity thresholds, exclusions, profile rules and tab widths.
- Frontend diagnostics reuse inline source bytes and walk DOM ancestors for placement and depth. The upload guard keeps early rejection before WordPress loads. Permission scans retain their entry limits. Database discovery returns completed observations on failure.
- WordPress array serialization preserves existing hashes. Raw policy and capability reads limit depth and forbid object hydration before checking primitive values and canonical bytes. Report encoding uses strict JSON exceptions before repairing invalid UTF-8. The original message bytes remain available in the report. Invalid data cannot silently become a sanitized cache hit.
- No new settings, schema, module resources, scanner exclusions or scoring changes.

## Remaining reports

| Local check | v0.0.272 | v0.0.273 |
|---|---:|---:|
| WPCS with existing annotation policy | 18 | 1 |
| Inspector NativeStandards | 93 | 44 |
| Inspector QualityRules | 1 | 1 |
| Raw total | 112 | 46 |
| After matching WPCS overlap by file, line and rule | 94 | 45 |

CMP-07 has 14 open reports and CMP-08 has three. These cover five PHP DOM and PHPCS API property names, six error reporting snapshots and restorations across profiles, two handler reports, two display hardening reports, one restricted deserialization and one lossless evidence encoding. The sole WPCS warning concerns set_error_handler in NativeProbe and also appears in Inspector. Keep the warning boundary in place pending review. Other open groups are CMP-01 (7), CMP-04 (2), CMP-06 (18) and CMP-09 (1). Counts include distinct Inspector profile occurrences.

## Verification

- All 196 first-party plugin PHP files passed PHP 8.4.29 lint and were scanned with the bundled rules. Running the revised Inspector on all 196 parent files reproduced the original per-file findings exactly.
- 26 local scripts passed. Two standalone tests now supply the array serialization behavior WordPress provides at runtime. Checks include stored fingerprints, malformed policy data, PHP state restoration after exceptions, progressive scanning, report rollback and 130,000 findings with UTF-8 recovery.
- Five synthetic frontend reports matched the parent byte for byte. Eight isolated upload guard outcomes matched, including stale directives, linked paths and malformed script names. Live site compatibility, other PHP versions and the separate official WordPress Plugin Check remain unverified.

Verified 832 ZIP entries against the plugin tree. SHA-256 `2d66bac7223ed4d4064a200ab042f005dd69756c47b82717c85c7378e5e1161b`.
