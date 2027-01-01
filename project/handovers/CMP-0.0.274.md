# v0.0.274 · CMP-09 and review of all 45 reports

Parent [v0.0.273](CMP-0.0.273.md). Review build only. Keep v0.0.268 as the accepted baseline. No CI, deployment or stable promotion.

## Results

| Local check | v0.0.273 | v0.0.274 |
|---|---:|---:|
| WPCS with documented annotations | 1 | 0 |
| Inspector NativeStandards | 44 | 40 |
| Inspector QualityRules | 1 | 0 |
| Total after WPCS overlap | 45 | 40 |
| Inspector items after grouping profiles | 29 | 24 |

Five reports were eliminated. All 40 remaining profile reports are visible to the Inspector. They group into 24 review items at 21 locations. The Inspector classified all 24 as requiring review. None received an automatic exception. This build does not reach full compliance.

The WPCS pass includes one new, single-call exception for WordPress.PHP.DevelopmentFunctions.error_log_set_error_handler in NativeProbe. This production handler intercepts PHP warnings and notices that can contain credentials and server paths. No messages are logged. The caller's handler is restored in a finally block. The callback is reused without capturing an operation or its arguments. Removing just this annotation in memory reproduces the one WPCS warning. The two matching Inspector reports are still counted. No scoring, exclusion, sniff, severity or threshold changes.

## Five resolved reports

- CMP-09 removes the cache-expiry warning. The existing synthetic key now requests five minutes of fallback expiry. The test still deletes only its confirmed key immediately and verifies removal. The updated UI explains the lifecycle. No new module resources.
- Three DOM property reports were resolved by using the existing XPath context for element names, placement, text and depth. The depth sample interval and reported maximum remain bounded.
- One PHPCS property report was resolved by checking the registered listener classes through the upstream code conversion API. The registered names matched the original list in both profiles, with 149 WPCS and 27 Plugin Check sniffs and no excluded sniffs loaded.

## Review of the remaining 40 reports

| Group and operation | Reports | Decision and evidence |
|---|---:|---|
| CMP-01 · GET and POST normalization | 4 | Routing happens before an action is known. No input grants permissions. Preserve WordPress slashing, typed defaults and each handler's authorization checks. |
| CMP-01 · merged request nonce | 2 | Require the POST nonce to match the merged field before check_admin_referer. Reordering can admit an invalid merged field to native processing. Extended tests cover mismatches, malformed tokens and wrong request methods. |
| CMP-01 · login page global | 1 | The HTTPS alias sets the native page identity for wp-login.php and its hooks. Retain pending sign-in, recovery and redirect checks on a real installation. |
| CMP-04 · mysqli_init | 2 | The isolated writer configures timeouts before connection and keeps the application transaction intact. An object constructor trial yielded two RestrictedClasses reports. A live concurrent transaction check is still needed. |
| CMP-06 · fopen, fread, fwrite, fclose | 8 | Keep exclusive creation, bounded transfers and descriptor identity. InspectionScratch now compares the opened handle with both the original and final path identity to reject a swapped private file. The fixture models a changed initial inode. |
| CMP-06 · chmod and rename | 4 | Keep exact local permission rollback and one adjacent rename. No delete-and-copy fallback for server rules. |
| CMP-06 · unlink, mkdir and rmdir | 6 | Keep exact unfiltered deletion, single-directory creation with explicit permissions and empty-directory-only removal. Preserve unrelated files on failure. |
| CMP-07 · warning handler | 2 | Retain the temporary warning boundary described above. Tested handler restoration, nested failures, restricted paths and disabled handler functions. |
| CMP-07 · PHPCS dieOnUnknownArg | 1 | The upstream flag must be explicitly false. Running the CLI constructor can read standard input and discover unrelated working-directory rules. |
| CMP-07 · error_reporting snapshot and restore | 6 | The bundled tokenizer changes reporting temporarily. Restore the exact effective level after errors. Local ini_get returned an empty string while the active mask was nonzero and changed under suppression. |
| CMP-07 and CMP-08 · display_errors | 2 | An explicitly enabled hardening rule only switches display off. A bootstrap constant cannot be changed here. Retain logging behavior. |
| CMP-08 · array deserialization | 1 | Keep allowed_classes false, per-caller depth limits, primitive validation and exact canonical checks. A general WordPress decoder cannot enforce these constraints. |
| CMP-08 · base64 evidence | 1 | Preserve the exact bytes of non-UTF-8 diagnostics in the existing export field. The report treats those bytes as inert data. |

## Local verification

All 196 first-party PHP files passed PHP 8.4.29 syntax and were scanned. The revised Inspector reproduced all 45 previous reports on the parent source exactly. The new source added no new rule reports. All 27 local fixture scripts passed, including six cache outcomes and the 299 versus 300 second threshold, simulated identity change, 130,000 report findings and progressive analysis. Five frontend reports and eight upload guard outcomes matched the parent. PHP versions other than 8.4.29, live WordPress, production hosting and separate official WordPress Plugin Check remain unverified.

Verified 832 ZIP entries. SHA-256 `4212b7e65d7de1f12344c2d477e98f8a982447d59f7a1d2cbbdcb0a4b0dba34c`.
