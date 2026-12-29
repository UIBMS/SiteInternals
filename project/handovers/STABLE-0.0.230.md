# Site Internals v0.0.230 stable handover

[PR #487](https://github.com/UIBMS/SiteInternals/pull/487) merged at c6d69d87. [Tag v0.0.230](https://github.com/UIBMS/SiteInternals/tree/v0.0.230) identifies tested commit c4c5678cee5cbcfc68541ae79be781b1e5332f45. The merged plugin tree matches the tag. Rebuilding the 796-file ZIP reproduced SHA-256 `bd0d2aa2e31df2fc381f617217fbdbfdbc96954ab790673192b4680937272fd2`.

The owner reported success after testing Protect sensitive files on uibms.com. This does not establish which mechanism the live host used. No live deployment was performed during promotion. The previous stable baseline is [v0.0.226](STABLE-0.0.226.md).

## Changes and correction to prior evidence

- v0.0.227 added combinations of the three Files & Directories controls. The original Nginx fixture blocked sample paths and specially routed example filenames. Disregard those results as evidence of independent direct-file protection.
- v0.0.228 added the LiteSpeed original URI check and distinguished direct Nginx delivery failures. WordPress guards apply only to requests that reach WordPress.
- v0.0.229 detects the PHP per-directory configuration filename and cache lifetime. It preserves conflicting configurations, verifies an uploads-only prepend guard and schedules confirmation after cache expiry. A pending check is not proof of enforcement.
- v0.0.230 tests an inert backup before changing real permissions. On compatible Nginx installations, the sample must be public, denied under owner-only permissions while readable by PHP, then public again after restoration. Only eligible owner-controlled entries directly in the WordPress root and wp-content are covered. These include configuration files, backups, environment files, debug logs and version-control directories. No customer files are relocated.

## Validation and limits

Local checks passed 69 scenarios on each of PHP 7.4, 8.3, 8.4 and 8.5 plus four JavaScript tests. Nginx and PHP-FPM tests used no preconfigured sample denials. Separate users produced HTTP 403 for test backups, environment and log files and 404 for the hidden Git file. PHP retained read access and ordinary CSS still loaded. Shared-user direct delivery correctly left the control off. The custom PHP filename and delayed uploads verification passed again on the final build.

The permission fallback checks for new files hourly via WP-Cron. New files can be public until that job runs. The local fixture verified scheduling and invoked the refresh logic directly. It also checked failed-save rollback, original mode restoration, preservation of external changes, deactivation and reactivation. The plugin cannot guarantee isolation where Nginx retains read access. Native LiteSpeed Enterprise, full proxy coverage and production performance remain open.

## Resume

Prioritize SRV-11 failure recovery, including both guards together and stalled scheduled checks. Follow with SRV-12 evidence and performance measurements. Preserve the [WSI workstream added in PR #486](https://github.com/UIBMS/SiteInternals/pull/486) for planning after SRV compatibility.
