Site Internals - isolated static inspection engine (development build)
=====================================================================

The original PHPCS engine remains a separately invoked process, never an
in-process WordPress library or bootstrap. No runtime Composer or downloads.
Since v0.0.103, native portable static checks are available without system
dependencies and are the default on hosts without the original worker. They tokenize bounded PHP source as data using fixed local
rule references, not PHPCS or the upstream standalone Plugin Check. They
never execute target code or configure the original engine; every finding
has a Portable. prefix and every result is explicitly limited coverage.
The optional original PHPCS mode fails closed when prerequisites are absent.
Native Linux prerequisites for the original engine: root-owned Python 3,
bubblewrap, libseccomp and PHP CLI >=7.4 with the required XML/tokenizer,
POSIX/sockets and pcntl capabilities, user/PID/IPC/UTS isolation and seccomp.
The web server user must be non-root. A probe checks the actual restriction
before any source capture and again before analysis. No external service.
Use PHP 8.x supported by the host for real deployments; PHP 7.4 is a
compatibility target only.

official-sources.tar.gz - original upstream source files, including licenses,
package composer manifests and upstream lock. SHA-256:
01f957603bb212e329f11ecd8dbb06a94533bd5739fc5e56d5f74e4e76c165f5

Plugin Check release 2.2.0, 6991fc474cefbc9867470ae272596be4ae9d1cbd,
https://github.com/WordPress/plugin-check/tree/2.2.0 (GPL-2.0-or-later).
The original plugin-review.xml and plugin-check.ruleset.xml are included.
The PHP_CodeSniffer static dependency closure is taken from its pinned lock:
- squizlabs/php_codesniffer 3.13.6 4c378e1a528ea066890fc2397cbdd2f94eb2fc91 BSD-3-Clause
- wp-coding-standards/wpcs 3.4.1 ec2ff942335f33683a5957a85d138753876a05cf MIT
- phpcsstandards/phpcsutils 1.2.3 5f35d9408c54d7b529501f3c688b6eae562aea1f LGPL-3.0-or-later
- phpcsstandards/phpcsextra 1.5.1 39467533fdb742446d68c1d10ac33d625ee0311c LGPL-3.0-or-later
- automattic/vipwpcs 3.1.0 9c47cd036754e0e5f354a9914568f052043c3f30 MIT
- sirbrillig/phpcs-variable-analysis 2.13.0 a15e970b8a0bf64cfa5e86d941f5e6b08855f369 BSD-2-Clause
- plugin-check/phpcs-sniffs 86ba78de0727e4f998716b720da3919b7c14b68c GPL-2.0-or-later

Build recipe (development only):
Obtain the exact upstream release and composer.lock, run composer install
--no-dev --no-plugins --no-scripts --prefer-dist, retain only the seven
complete source package directories above and the original two upstream
rulesets, LICENSE and composer.lock (renamed UPSTREAM-composer.lock). Remove
generated CodeSniffer.conf if present; never modify the upstream packages.
Archive the tree with tar --sort=name --mtime='UTC 1970-01-01' --owner=0
--group=0 --numeric-owner --format=ustar, pipe to gzip -n -9.
Independent source and license files are in the archive and can be unpacked
for review or replacement/rebuilding of the free libraries. The pin protects
against unexpected runtime changes; it is not an assertion of public release
license clearance. Public distribution review remains pending.

Coverage: strict explicit PHP paths, ignore target suppression annotations and
target configuration. WPCS full WordPress ruleset except Generic.PHP.Syntax
(the original sniff launches a shell). Plugin Check's official PHPCS review
ruleset, with its native exclusions, is separate from the full Plugin Check
WordPress plugin (standalone static and runtime checks not evaluated). The
combined UI removes exact duplicate findings only. All omitted checks are
reported as limited coverage. No certification, repairs or malware detection.

Portable mode: selected lexical rules derived from WPCS 3.4.1 and Plugin
Check 2.2.0 review rules with original notices in the archive above. Local
rule references are not an assertion of exact original message, severity,
position or coverage. No shell, external services, Python, CLI or OS
changes required. Tokenizer support plus stable readable regular paths
required; symlinks, hardlinks, special files, device changes, path/metadata
drift and inconsistent content hashes are refused. PHP cannot provide
atomic descriptor-relative no-follow opens; the mode is not an OS sandbox,
and does not analyze an actively hostile or mutating filesystem. 128 KiB
per tokenized file; 1 MiB per manifest file, 1,000 entries, 20 MiB source,
2,000 findings, bounded report, cooperative deadline and memory checks.
Larger files are counted in the manifest but not tokenized; limited results
are never represented as a clean full inspection. No code or settings writes.
