# v0.0.275 · ACR-01 and partial ACR-04

Parent [v0.0.274](CMP-0.0.274.md). Review build. Stable acceptance remains v0.0.268. No CI, deployment or stable promotion.

## Changes

- Replaced the internal NativeProbe::decode_array helper with fixed capability and policy decoders. Both known callers migrated. The limits remain four and sixteen levels respectively. Both explicitly call the global PHP function with object hydration disabled. Callers still reject nonprimitive shapes and noncanonical bytes. External callers of the old internal method would need to migrate.
- Retained original_message_base64 for non-UTF-8 diagnostics. Changing the export contract to clear an observation would risk evidence loss. This review item remains open.
- Inspector now discards flushed output and stops with an exception if PHP refuses to release a buffer. It restores the reporting mask and libxml mode and avoids unconditionally clearing a caller's pending XML errors. Upstream PHPCS can still clear the XML queue during initial ruleset loading. PHP cannot remove a nonremovable third-party buffer. Full process isolation remains open.
- No changes to rules, scoring, resource inventory, schema or settings. Both decoders carry the same narrowly justified WPCS annotation as the original call. The Inspector independently verifies their options.

## Local verification

All 196 first-party PHP files passed PHP 8.4.29 lint. WPCS with documented annotations and QualityRules both returned zero. Raw NativeStandards reports rose from 40 to 41 because one decoder became two. Grouped results changed from 24 review items to 23 review items and two independently recognized unserialize_no_classes exceptions. The new Inspector reproduced the parent's file-level results exactly. Enabling object hydration in test source copies invalidated both proofs.

All 28 local fixture scripts passed. Coverage included depth boundaries, rejected object wakeup, malformed and noncanonical data, settings fingerprints, nested output and exception cleanup, and a 130,000-finding JSONL report with exact invalid-byte recovery. A separate disposable CLI check confirmed nonremovable buffers terminate cleanup without a loop. Other PHP versions, live WordPress, actual hosting behavior and official WordPress Plugin Check remain unverified.

Next proposed work is ACR-02 request handling. Keep the temporary file ownership review in ACR-03 and remaining runtime work in ACR-04 open.

Verified 832 ZIP entries. SHA-256 `0712a3fcb7b7c2302de6ea29acdb71b70d8876e4e64950fd26c594482aa493e1`.
