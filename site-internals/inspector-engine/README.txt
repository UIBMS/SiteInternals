Site Internals - pinned native static inspection library
========================================================

This distribution uses PHP_CodeSniffer library APIs in native PHP requests.
The inspected plugin is source data only; its code, configuration, autoloaders,
and suppression annotations are never executed or loaded. No runtime Composer,
downloads, archive extraction, shell commands, cron or OS changes are required.
The optional historical isolated worker is not the native inspector.

The installed upstream/ directory contains 592 ordinary runtime PHP, XML and
JSON files, verified against this SHA-256 digest of sorted path/hash records:
d518e1c8dede6260764570a74f16251143ddbf92feb3360e24c0abb33eef05a2
The runtime dependency identity uses this same tree digest. The historical
development archive was 01f957603bb212e329f11ecd8dbb06a94533bd5739fc5e56d5f74e4e76c165f5.
No compressed archives are distributed inside the plugin. Original upstream
licenses are distributed separately in licenses/. Code is supplied as PHP,
XML and JSON source; local changes and removed CLI-only paths are recorded
in the source repository (see the modification record below).

Plugin Check release 2.2.0, 6991fc474cefbc9867470ae272596be4ae9d1cbd,
https://github.com/WordPress/plugin-check/tree/2.2.0 (GPL-2.0-or-later).
The original plugin-review.xml and plugin-check.ruleset.xml are included.
The PHP_CodeSniffer static dependency closure is taken from its pinned lock:
- squizlabs/php_codesniffer 3.13.6 4c378e1a528ea066890fc2397cbdd2f94eb2fc91 BSD-3-Clause
- wp-coding-standards/wpcs 3.4.1 ec2ff942335f33683a5957a85d138753876a05cf MIT
- phpcsstandards/phpcsutils 1.2.3 5f35d9408c54d7b529501f3c688b6eae562aea1f LGPL-3.0-or-later
- phpcsstandards/phpcsextra 1.5.1 39467533fdb742446d68c1d10ac33d625ee0311c LGPL-3.0-or-later
- automattic/vipwpcs 3.1.0 9c47cd036754e0e5f354a9914568f052043c3f30 (Composer metadata: MIT; bundled upstream LICENSE: GPL-2.0-or-later with included-file notices; retain the full upstream notice)
- sirbrillig/phpcs-variable-analysis 2.13.0 a15e970b8a0bf64cfa5e86d941f5e6b08855f369 BSD-2-Clause
- plugin-check/phpcs-sniffs 86ba78de0727e4f998716b720da3919b7c14b68c GPL-2.0-or-later

Build recipe (development only): obtain the exact upstream release and lock,
run composer install --no-dev --no-plugins --no-scripts --prefer-dist, retain
only the seven runtime dependency packages and the original two upstream
rulesets. Select regular PHP, XML and JSON files from vendor/ and
phpcs-rulesets/, excluding Tests, tests, Docs, docs and TestUtils directories.
Keep original licenses separately. Remove generated configuration and verify
the pinned file count and tree digest before inclusion. The initial runtime
selection was subsequently hardened in the following source commits:
https://github.com/UIBMS/SiteInternals/commit/3a2598c7
https://github.com/UIBMS/SiteInternals/commit/8909364c
For exact installed PHP sources and changes, see
https://github.com/UIBMS/SiteInternals/tree/main/site-internals/inspector-engine/upstream
Original upstream sources are available at their exact commits listed above;
the Composer package names identify the upstream projects. See
THIRD-PARTY-NOTICES.txt for canonical repository links and license files.
The LGPL v3 license incorporates GPL v3; both texts are included. The
first-party plugin remains GPL-2.0-or-later; do not describe the combined
distribution as GPL-2.0-only. Public distribution still requires review of
the VIP license metadata discrepancy and accessible corresponding source.

Coverage: native WPCS and Plugin Check review rules with six explicitly excluded
upstream sniffs and cosmetic-only rules excluded, plus local static quality rules.
Standalone/runtime Plugin Check and advanced cross-file dataflow are not
evaluated. Incomplete evidence is disclosed. Findings are not confirmed
vulnerabilities. No inspected plugin code or settings are written.

Private local report and analysis-cache streams are outside WordPress and the
document root; verified regular file descriptors, atomic exclusive creation,
bounded reads/writes, committed offsets, and exact non-recursive cleanup are
required. WP_Filesystem does not offer these stream or inode guarantees.
Narrow code annotations document these intentional native operations. PHP
cannot provide atomic descriptor-relative no-follow opens; the inspector is
not an OS sandbox and does not analyze actively mutating or hostile filesystems.

Site Internals 0.0.279 runtime changes
- PHP_CodeSniffer src/Ruleset.php leaves the shared XML error queue and
  reporting mode to the Inspector. Parser errors from other plugins stay private.
- WPCS WordPress/Sniffs/WP/I18nSniff.php avoids XML parsing for translations
  that cannot match the existing whole-element comparison.
