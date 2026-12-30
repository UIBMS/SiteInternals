# Site Internals v0.0.248 · Module resource inventory

2026-12-30 · [PR #508](https://github.com/UIBMS/SiteInternals/pull/508) · [Software commit](https://github.com/UIBMS/SiteInternals/commit/5a5e9c9a58bc76fabad05fa3e1ec9057c2447dcf) · Follows [v0.0.247](DBSO-0.0.247.md).

## Scope

All 17 registered modules have a read-only resource view. No factory reset, new UI, migration, scheduling, deletion, or change to uninstall or module transitions. The inventory is independent of licensing and remains available for disabled modules.

Use `Modules\Registry::resources()` for the whole catalog or pass a module ID for its subset. Unknown IDs return null. Site Info and Frontend have empty groups because they own no persistent resources in this build. The catalog loads on request without loading feature code, resolving paths, reading settings or contacting the database.

| Category | Count | Interpretation |
|---|---:|---|
| tables | 19 | Exact suffixes under the current blog prefix |
| options | 18 | Site settings, schema markers and retained legacy keys |
| network_options | 1 | Automation network lifecycle |
| user_options | 1 | Per-user preferences scoped to the current blog |
| transients | 5 | Temporary security and Web Server keys, including user and server-family templates |
| object_cache | 1 | Core temporary probe group |
| jobs | 5 | Core probe, automation dispatch and digest, sensitive permissions refresh and upload INI verification |
| files | 7 | Inspector reports, analysis cache and spool, security rule section, staging, uploads configuration and probe files |

## Maintenance

- Register each new resource in the lazy Modules/class-resourceinventory.php catalog. Keep the primary custodian first in modules. List participants for shared state. Add scheduled hooks to Registry::OWNERS['job'] and their recurrence and argument names to TASKS. Update tests/manual/module-resources.php as part of the change.
- Table participants include producers and linked data. Manual history depends on source findings. Automation contributes scheduled history. The shared security option includes plugin path policy. Display preferences span several modules. Do not remove shared data when changing one module.
- These descriptions cannot authorize actions, establish current ownership or serve as deletion patterns. Preserve native uninstall consent, exact schemas, site boundaries and per-feature verification. Security manages a marked section of .htaccess. Upload INI ownership requires the existing handler and content checks. Permission changes to existing sensitive files do not confer ownership. WordPress settings, source assets, server logs and streamed downloads stay outside the generated file inventory.
- Factory reset is explicitly deferred. No reset path is approved here.

## Verification

PHP 8.2 and 8.4 parsed all 736 packaged PHP files. The standalone inventory fixture passed on both runtimes, including lazy loading, module filtering, dependency states, storage declaration parity, job ownership, report locations and section markers. The history, storage and normal and legacy Core filesystem fixtures also passed. Bundled standards and formatting checks returned no findings on the two module classes. Baseline nonce warnings on bootstrap request checks were identical to v0.0.247.

The ZIP was checked for integrity and compared byte-for-byte with the previous package outside the four changed or added plugin files. No CI, deployment or installed WordPress testing. Keep the [database acceptance and rollback guidance](DBSO-0.0.247.md) open.

Installation ZIP site-internals-0.0.248.zip · 808 files · SHA-256 `55a0bf23ea680209ecc37aed3077baefc3b442e9ed85085b81816ba35c016645`.
