# v0.0.272 · CMP-05 and CMP-06 review build

Parent [v0.0.271](CMP-0.0.271.md). Keep v0.0.268 as the accepted baseline. No CI, deployment or stable promotion.

## Changes

- CMP-05 replaces error suppression with the existing NativeProbe helper. It handles native warnings and malformed serialization notices, returns false on exceptions and restores the caller's handler. If installing or restoring a handler is disabled, guarded operations return false without running. Account for this when reviewing restricted hosts.
- CMP-06 centralizes bounded reads, exclusive creation, descriptor writes, permission changes and same-directory replacement. Callers still check ownership, link status, inode identity, byte counts and committed report offsets. Failed cache writes attempt to discard partial data. Upload INI checks reject oversized reads even when a file grows after the size check.
- No changes to the inspection rules, scoring, module resources, schema or settings. Nine narrow WPCS annotations consolidate the existing call-site exceptions. NativeStandards ignores them. Keep these operations under review because transport-based file methods cannot guarantee the same descriptor, exclusive creation, precise permissions, atomic replacement or exact cleanup target.

## Local verification

- PHP 8.4.29 syntax passed across 196 first-party plugin files and the new manual fixture. Twenty-five local scripts passed. Coverage includes 130,000 report findings with rollback and download, 1,207 files across ten progressive inspection batches, security, upload protection, infrastructure, login, modules, privacy and database failure handling.
- The new fixture also passed under open_basedir and with each error-handler function disabled separately. It checks warning recovery, invalid paths, short reads, duplicate creation, symlink rejection, stale snapshots and publication in a disposable local directory.
- Full first-party scan of 196 PHP files using the same profiles as v0.0.271. WPCS 18, NativeStandards 93 and QualityRules 1. Of 112 raw reports, 94 remain after accounting for WPCS overlap by file, line and rule. Inspector profiles can report the same operation twice.
- Remaining groups are CMP-01 (7), CMP-04 (2), CMP-05 (0), CMP-06 (18 across nine native operations), CMP-07 and CMP-08 (66 combined) and CMP-09 (1 cache expiry). These scans do not certify complete compliance. The official WordPress Plugin Check, live host behavior and other PHP versions remain unverified.

Verified 832 ZIP entries against the plugin tree. SHA-256 `5ffa814991646c8d035e537d0e816d0afe3b3b32b11ea4448e3acf89521c475e`.
