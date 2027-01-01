=== Site Internals by UIBMS ===
Contributors: uibms
Tags: diagnostics, site health, database, performance, security
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.0.275
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Understand WordPress internals with on-demand diagnostics, site health, database and PHP information, and controlled maintenance tools.

== Description ==

Site Internals by UIBMS helps site administrators understand the health and internals of their WordPress installations. It is an independent plugin under development and is not affiliated with or endorsed by the WordPress Foundation.

* Review WordPress core, site health, PHP, database, plugin and theme information.
* Inspect selected public pages and their declared CSS and JavaScript resources.
* View bounded diagnostic history, and optional monitoring, scheduling and notifications.
* Review eligible database maintenance and autoload options with explicit previews and confirmation before changes.
* Check available infrastructure and existing cache services where the hosting environment permits it.
* Configure optional WordPress hardening, native login protection and host-managed public asset aliases.

The development build is intended for evaluation. Feature availability depends on the WordPress configuration, hosting permissions, and installed components. Diagnostics are evidence for review; they do not establish that a site is secure or guarantee a performance improvement. Create and verify a backup before using maintenance actions.

Source and development documentation: https://github.com/UIBMS/SiteInternals

Site Internals is licensed under the GNU General Public License, version 2 or later; see LICENSE.txt. The bundled UIBMS CSS distribution retains its MIT license and copyright notice in assets/css/UIBMS-LICENSE.txt, with source provenance in assets/css/uibms-source.json. Bundled Inspector libraries retain their own licenses and notices, including LGPL-3.0-or-later components. See inspector-engine/README.txt and inspector-engine/licenses/ for exact versions, modifications, source references and terms. The first-party GPL-2.0-or-later grant is unchanged.

== Installation ==

1. Install the plugin ZIP through Plugins > Add New > Upload Plugin, or install the plugin directory through your usual WordPress deployment method.
2. Activate Site Internals by UIBMS.
3. Open Site Internals in the administration menu with an authorized administrator account.

For an existing development installation, deactivate the previous WP Internals plugin before activating this package. The existing diagnostic records and saved personal preferences remain in place. Native deactivation and activation revoke automation and passive collection consent; review settings before explicitly enabling them again. Do not activate both copies together.

Optional collection, schedules and email notifications require separate opt-in. The plugin does not add a page or object caching engine.

== WordPress Security ==

All Site Internals hardening rules are off by default and limited to single-site WordPress. Changes are saved individually and can be reverted. No wp-config.php edits are required. The optional legacy emergency bypass remains supported for WordPress runtime only. Restore defaults removes the plugin's exact managed server-rule block. Normal deactivation removes that block; filesystem-only deactivation may require removing that exact block using a hosting file manager. Keep independent administrator access and backups.

OpenLiteSpeed, Microsoft IIS, Lighttpd and Angie can use the same verified WordPress guards for requests reaching the plugin. No configuration files are edited on these servers. Static URL aliases remain unavailable there.

On Nginx, Site Internals verifies each activation using anonymous requests. It can guard requests routed to WordPress and use X-Accel-Redirect for static assets when supported. Nginx serves the original files. No server configuration or reload is required. Requests served before WordPress runs depend on host enforcement. A blocked sample can reflect an existing host rule. Disabling a control cannot remove host rules.

The custom login route requires HTTPS, root WordPress installation, working permalinks, no known route collision and an authenticated, expiring route-reachability proof. That proof is not an end-to-end authentication test. Test login, logout and password reset in a separate session before relying on the route. Hiding login URLs is not an authentication boundary.

Login limits require selecting a trusted client-address source in WordPress. Direct mode uses REMOTE_ADDR only after the administrator confirms that it is the real or securely normalized address. Cloudflare mode obtains its public edge ranges on explicit request, trusts CF-Connecting-IP only from a listed peer, and expires after 30 days. The limiter reserves attempts before native interactive WordPress login and releases successful attempts. XML-RPC, REST application passwords and third-party forms are outside its scope. It stores short-lived hashed IPv4 or IPv6 network counters in the local WordPress database. Shared addresses and networks can affect multiple users. WordPress handles login normally when the trusted address or counter database is unavailable. Changing address source disables both limits until explicitly re-enabled.

For virtual static assets and files/directory controls, the plugin supports a standard HTTPS single-site root installation with a compatible writable existing Apache/LiteSpeed .htaccess. It adds only its own marked block, leaving other directives intact. Explicit activation uses bounded same-origin anonymous requests with temporary synthetic probes and restores the previous rule block when verification fails. No core files or stored URLs are changed. Each alias has an editable top-level path while disabled. Enable to verify its static-only server mapping; disable before changing the path. Aliases cover eligible native asset URLs with approved extensions only; native URLs stay available. There is no PHP asset proxy or original-URL redirect. These mappings are not access-control boundaries. Custom locations, symlinks, CDN behavior and server handlers may limit applicability.

Directory indexes, common executable upload requests and a bounded set of sensitive filenames are checked with synthetic non-secret probes, not a comprehensive server audit. Unsupported hosts (including Nginx-only or OpenLiteSpeed) and unwritable layouts remain restricted. Prior constant-only alias/login-limit settings require native configuration before enforcement can resume. Existing unrelated security settings are retained. The Full Site Report exports settings and managed-rule presence, not proof of enforcement, and omits private routes and client identifiers.

== External services ==

The optional contribution links at the bottom of About open Stripe Checkout in a new tab. Stripe handles one-time contributions and monthly subscriptions. The plugin does not load Stripe scripts or send diagnostic data to Stripe. See https://stripe.com/legal and https://stripe.com/privacy.

The following services are used only by the relevant authorized diagnostic, security configuration or component update operations (including an explicitly enabled schedule where applicable), not for routine telemetry. HTTPS service requests expose ordinary connection metadata such as the server's IP address to their destinations.

* WordPress.org: optional plugin directory artwork (off by default) uses cached official icon URLs on ps.w.org. If enabled under Settings → Data & privacy, the administrator’s browser requests these images, disclosing its IP address and the public plugin identifier. No new icon lookup is made. Core integrity requests send the WordPress version and locale to https://api.wordpress.org/core/checksums/1.0/; explicit core update advice sends the WordPress version, locale and PHP version to https://api.wordpress.org/core/version-check/1.7/. Native Site Health connectivity checks and requested native plugin/theme update checks also use WordPress.org services and the normal WordPress update metadata; installed components may have their own update providers. See https://wordpress.org/about/privacy/ and https://wordpress.org/about/.
* WPVulnerability: authorized core and identified public plugin/theme advisory checks request the relevant core version or public component slug at https://www.wpvulnerability.net/. See https://www.wpvulnerability.com/license/ and https://www.wpvulnerability.com/privacy/.
* Cloudflare: explicitly selecting or refreshing Cloudflare mode fetches the public edge ranges from https://api.cloudflare.com/client/v4/ips. No visitor address is sent by this request. See https://www.cloudflare.com/privacypolicy/.
* NIST National Vulnerability Database (NVD): authorized core advisory checks query https://services.nvd.nist.gov/rest/json/cves/2.0 using the WordPress version and bounded result pagination. See https://nvd.nist.gov/developers/vulnerabilities and https://www.nist.gov/privacy. This product uses data from the NVD API but is not endorsed or certified by the NVD.

The frontend inspection requests a selected public URL on the same site and may read eligible local CSS/JS/JSON asset previews. It records external asset references without fetching those external assets. Explicit security route and server-rule verification also use bounded same-origin requests. Optional cache-service checks connect to the configured existing Redis/Valkey or Memcached endpoint. Native Site Health REST and loopback checks may use the current authenticated session only within the same site. Optional email digests use WordPress mail delivery and the saved notification recipient. No new services are enabled by activation.

Under Infrastructure > Web Server > Public connection, Check connection makes one anonymous GET to the configured public homepage. HTTPS also offers HTTP/2 on a separate TLS connection. The homepage or its CDN can log the server address and user agent. The check sends no cookies, follows no redirects and saves no report. A per-administrator cooldown flag expires after 30 seconds.

Performance history runs only after Start comparison. It samples available server-wide, site, PHP pool, database and WordPress counters once per minute while the tab is visible. Database sampling uses up to three fixed read-only queries per sample when enabled. The last 12 comparisons stay in this tab until cleared or the workspace is closed. The existing per-user server rate transient expires after 15 minutes. Shared counters can include other sites. Only use this with host permission. Public cache headers are checked only through the separate Check connection action.

== Privacy and stored data ==

No telemetry is sent to UIBMS. Site diagnostics, local component inspection and report history may contain technical configuration, paths, error observations or source excerpts; the inspected plugin source is not uploaded to external services. Authorized administrative operations can record administrator identifiers, timestamps and configured notification recipients. Optional login protection stores short-lived hashed network counters. Optional PHP collection stores numeric aggregates, not individual request histories. Existing retention and resource policies apply. Exported or emailed reports are independent copies; review their contents before sharing.

WordPress Settings > Privacy provides suggested policy text. It is not automatically published and should be adapted to the features enabled on each site.

== Removing Site Internals ==

Deactivation and updates do not erase saved records. Native activation/deactivation continues to revoke existing automation, passive collection and security grants as described above. Settings > Data & privacy includes a separate site-wide choice to remove plugin-owned data when WordPress uninstalls the inactive plugin. The default is to retain data. Saving the choice does not delete anything.

On an eligible single-site installation, explicit removal attempts only the plugin's exact owned tables, settings, per-site display preferences, scheduled hooks and verified Inspector private files via its existing guarded reset. It does not undo earlier database maintenance, native WordPress configuration changes, or external copies of reports. Multisite, legacy-package coexistence, custom database routing, active inspection claims, unsafe paths and restricted storage can prevent cleanup; unknown files, unrelated data and ambiguous server-rule ownership are preserved. Other administrators' short-lived login proofs expire under the native transient policy. If cleanup is incomplete, data may remain; reinstall the plugin and check the relevant storage before retrying. Export reports and independently verify a backup before opting in.

== Frequently Asked Questions ==

= Is this a caching plugin? =

No. Site Internals provides diagnostics and controlled maintenance, including information about existing cache services.

= Does the plugin automatically optimize or repair my site? =

Maintenance controls require explicit approval. Optional scheduled diagnostics and email notifications are independently configured and opt-in.

== Changelog ==

= 0.0.275 =
* Fix decoding limits for capability and policy data and strengthen Inspector cleanup after failures.

= 0.0.274 =
* Use a five-minute safety expiry for the isolated cache test, retain immediate cleanup and simplify frontend document analysis.

= 0.0.273 =
* Preserve report evidence and settings fingerprints while simplifying runtime checks, frontend analysis and inspection cleanup.

= 0.0.272 =
* Shared local stream handling and safer warning recovery for diagnostics, inspections and security checks.

= 0.0.271 =
* Consolidate database locks and isolate uncached counter, schema and diagnostic operations.

= 0.0.270 =
* Harden request and path handling, preserve JSONL downloads and standardize first-party code formatting and documentation.

= 0.0.269 =
* Scan for account disk and inode evidence. Check provisional cPanel values against the hosting dashboard.

= 0.0.268 =
* Keep infrastructure scan summaries in Settings > Infrastructure and remove duplicate page headings.

= 0.0.267 =
* Separate database route and engine evidence and collect read-only capabilities during infrastructure discovery.

= 0.0.266 =
* Run infrastructure discovery in Settings > Infrastructure. Dashboard readings and live refresh remain independent.

= 0.0.265 =
* Compact Infrastructure scan controls and size visible resource and storage gauges to fill their rows.

= 0.0.264 =
* Keep missing readings recoverable, reconcile scan and traffic summaries, and add repeatable local audit checks.

= 0.0.263 =
* Distinguish PHP support phases, preserve HTTP informational responses, and separate missing data from measured zeroes.

= 0.0.262 =
* Keep live sessions during discovery, reclaim interrupted scans safely and restore missing gauges on fast updates.

= 0.0.261 =
* Pause optimization and sampling on SQLite, preserve security recovery information and handle empty Infrastructure loads.

= 0.0.260 =
* Review local hosting evidence in the infrastructure scan. Recognized SQLite routes use limited read-only diagnostics and retain data on uninstall. Native platform acceptance is pending.

= 0.0.259 =
* Use fresh discovery results across the dashboard and reports. Recheck database routing before maintenance and preserve live readings and historical results.

= 0.0.258 =
* Choose Initial infrastructure scan on Overview, Infrastructure or Web Server. Review unavailable measurements and rescan after a hosting change. Filtering expires after 24 hours.

= 0.0.257 =
* Improve FastCGI and Windows diagnostics, database lifecycle guidance, diagnostic counts and read-only IIS compatibility evidence.

= 0.0.256 =
* Distinguish PHP writability from Windows access permissions and configured addresses from request URLs. Include Settings > Documentation.

= 0.0.255 =
* Compact Site Health findings, inline measurement notes, test result dialogs and a separate developer evidence selector.

= 0.0.254 =
* Site Health now uses separate panels for recorded checks, measurements and native tests. Developer details start collapsed and include formatted JSON and copy controls.

= 0.0.253 =
* Added searchable-by-browser administrator help under Settings with expandable sections and direct topic links.
* WSI-14 Web Server compatibility validation build. Existing controls and defaults are unchanged.

= 0.0.252 =
* Database storage acceptance build. Retains the existing storage formats, settings and interface.

= 0.0.251 =
* HC-05 verifies renamed local content folders for asset paths, upload guards and security checks. Adds compatible site log discovery.
* HC-06 shares database sample and reference limits across collection, history and advisory checks. Existing settings and scores are unchanged.

= 0.0.250 =
* HC-02 shares Infrastructure warnings and Web Server sampling thresholds across collection and display.
* HC-03 keeps existing login limits and evaluates both fixed windows on every reservation attempt.
* HC-04 separates evidence retention and PHP bucket storage from personal display preferences.

= 0.0.249 =
* HC-01 centralizes personal monitoring and display preferences with the same defaults and controls. Multisite reads use the current site's saved values.

= 0.0.248 =
* Register module tables, settings, scheduled tasks and generated files in a read-only inventory.

= 0.0.247 =
* Store recurring measurement names more efficiently in new diagnostic and scheduled history records.
* Preserve existing readings, comparisons, exports and retention periods.

= 0.0.246 =
* Retire completed integrity and vulnerability checkpoints and share duplicate diagnostic reports.
* Compact Inspector assessments and reclaim obsolete traversal records while preserving resumable scans.

= 0.0.245 =
* Reduce Core filesystem survey storage with incremental checkpoints and compact comparison baselines.
* Release temporary records after committed scans and retain a separate complete report only when needed.

= 0.0.244 =
* Match the Core Optimization pickers to the scope control and filter exclusion choices by the active scope.

= 0.0.243 =
* Match Shop and posts index selections and exclusions, including eligible campaign links.
* Respect existing Heartbeat intervals and keep Dashicons for active dependencies.

= 0.0.242 =
* Search published content and manage removable selections in both Core Optimization scope lists.

= 0.0.241 =
* Web Server compatibility and regression validation build.

= 0.0.240 =
* Bound native web server reads, verify file identity and isolate transport warnings.
* Validate request paths consistently across login and security routing.

= 0.0.239 =
* Web Server handles restricted hosts, rotated logs, interrupted sampling and workspace cleanup more reliably.

= 0.0.238 =
* Web Server adds cache evidence, site error and upstream totals, and in-tab performance comparisons.

= 0.0.237 =
* Web Server adds on-demand public protocol, TLS certificate and connection timing diagnostics.

= 0.0.201 =
* Respect module availability in scheduled work, runtime hooks, admin assets, history and reports.

= 0.0.200 =
* Enforce local module availability on admin screens, fragments, forms and downloads.

= 0.0.199 =
* Added a local module registry for architectural review. Existing features and opt-in settings are unchanged.

= 0.0.198 =
* Display complete original bundled licenses and notices directly inside About, and remove the outdated diagnostic-data footer.

= 0.0.197 =
* Corrected desktop navigation dropdown spacing so menu labels remain unobstructed.

= 0.0.196 =
* Added a read-only About page under Settings, with a guide to features, bundled dependencies, original licenses, source references and privacy information.

= 0.0.195 =
* Corrected remaining first-party WordPress coding standards findings and verified compatibility and package integrity.

= 0.0.194 =
* Added explicit remote-artwork preference, native privacy guidance and retain-by-default guarded uninstall. Updated third-party licensing, source and distribution integrity information.

= 0.0.193 =
* Corrected translated DOM-depth placeholders and made the Inspector path classifier and optimizer scope construction explicit; no updater, query changes, or scope migration.

= 0.0.192 =
* Bound inline code preview boxes strictly inside the Asset Inventory table (`max-inline-size: 0` on detail cell, `overflow: hidden` on preview wrapper), wrapped code by default (`white-space: pre-wrap; word-break: break-word;`), and removed the redundant Wrap button so unformatted minified blocks never break layout.

= 0.0.191 =
* Added a lightweight client-side `Format` beautifier toggle next to `Wrap` in Frontend Asset Inventory inline code previews (indents minified CSS, JSON, and JS safely with zero external libraries; JSON defaults formatted, CSS/JS toggle on demand).

= 0.0.190 =
* Added safe, read-only inline code preview (`CSS`, `JS`, `JSON`) inside expanded Asset Inventory rows (capped at 8 KiB UTF-8 per block, syntax-highlighted with safe DOM text nodes, `Wrap` toggle, and `Copy code` button).

= 0.0.189 =
* Polished Frontend Analyzer CSS: eliminated the tiny vertical scrollbar beside Scope & Limits on the 4-tab strip (`overflow-y: hidden; bottom: 0;`) and enforced single-chevron styling on `#wpi-frontend-content-type` inside the Page popover.

= 0.0.188 =
* Redesigned the Frontend Analyzer page (`frontend-redesign.css`, `class-frontendview.php`, `frontend-inventory.js`) to match the approved UIBMS mockup: floating header with interactive searchable `Page` popover (`All content`, `Pages`, `Blog posts`, `Products`, single-chevron selects, sticky groups, Esc to close), filled yellow `Analyze page` CTA, 6 separated elevated KPI cards, 2-column Resource Breakdown & Page Signals, 4-tab workspace (`Recommendations`, `Asset Inventory`, `Headers & DOM`, `Scope & Limits`), and expandable 5-cell monospace metadata strips. Added Site Internals Security custom plugin alias resolution (e.g. `/the-store/` -> `plugin:woocommerce`) and static console-error risk checks (mixed content, missing local files, delayed/early jQuery).

= 0.0.187 =
* Upgraded the Frontend Analyzer engine (`class-frontend.php`): detects delayed/lazy external scripts (`data-src`, `data-litespeed-src`, `data-rocket-src`, `type="litespeed/javascript"`, `rocketlazyloadscript`), resolves local sizes inside `wp-content/litespeed`, `wp-content/cache`, `wp-content/uploads`, and `mu-plugins`, separates non-executable data/metadata blocks (`JSON-LD`, `speculationrules`, `importmap`, `application/json`) from executable JavaScript, excludes `<svg>`/`<template>` styles, adds `<head>`/`body` placement and render-blocking detection, owner attribution, gzip transfer estimates, TTFB/parse timing split, HTTP cache/security headers, DOM/image/hint/font analytics, third-party origins, public CPT picker support, `_n()` pluralization, and clean POST form action URLs.

= 0.0.186 =
* Kept WordPress Core header scan controls anchored right-aligned across all scan modes with a compact 29px Auto-run checkbox and right-aligned external-scan note directly beneath. Enabled full AJAX fragment navigation on Saved check history, Open saved detailed report, Advanced security, and View report links by removing blocking URL hashes, and fixed core-page.js / core-scan.js remount coexistence.

= 0.0.185 =
* Fixed WordPress Core redesign CSS specificity: honored `[hidden]` attribute (hiding Auto-run, Clear domain filter, collapsed Telemetry rows, and Checks toolbar on other tabs), restored filled UIBMS yellow primary buttons and crisp button borders, aligned header Scan mode select and Run check button on one row, kept Recorded date on one line, and displayed the full WP version in Version and updates.

= 0.0.184 =
* Redesigned the WordPress Core page using UIBMS design tokens matching Plugins, WordPress Security, and Core Optimization: transparent canvas, 6 separated KPI cards, analytical Diagnostic Breakdown & 8-stage Deep Scan pipeline, 3-tab strip (Checks, Baseline Diagnostics, Saved Reports & History), Security/Optimization-style accordions, and syntax-highlighted Developer details JSON drawer.

= 0.0.183 =
* Preserve distinct upstream findings, require unambiguous deserialization evidence and reject inconsistent report metadata.

= 0.0.182 =
* Separate site-admin routes, screen assets, diagnostic action and lifecycle ownership; synchronize the displayed and AJAX version with plugin metadata.

= 0.0.181 =
* Complete the first-party WPCS review, preserve exact template output, and document native compatibility exceptions.
= 0.0.180 =
* Continue first-party WordPress coding standards cleanup, including template indentation and explicit native API compatibility review.

= 0.0.179 =
* Apply first-party WordPress coding conventions and improve Inspector documentation; retain existing behavior and safety boundaries.

= 0.0.178 =
* Add configurable Inspector analysis reuse duration and personal default Full Site Report detail level, preserving existing defaults and safety limits.

= 0.0.177 =
* Harden native security configuration reads, database option confirmation, media diagnostics and legacy Inspector report read failures.

= 0.0.176 =
* Prevent lossy analysis caching from discarding original Inspector evidence; safely bypass older cache entries.

= 0.0.175 =
* Preserve original non-UTF-8 Plugin Inspector diagnostic bytes before WordPress JSON sanitization.

= 0.0.174 =
* Harden native interactive login limits with atomic per-client reservations and clarify authentication coverage and Cloudflare range expiry.

= 0.0.153 =
* Align all four remaining Plugins tabs (Vulnerabilities, Findings, Asset Path, Controls & Updates) pixel-for-pixel to the UIBMS mockup: auto-opened flat Vulnerabilities panel with sharp badges and primary Check button, clean Findings toolbar and hairline table, flat Asset Path panel with explicit Save button and URL preview, unified Controls & Updates rows with tight Package metadata, and sharp 0px UIBMS switches.

= 0.0.152 =
* Match Quality & Inspector tab layout pixel-for-pixel to the approved UIBMS mockup: clean 2-column score summary with hairline divider and 4-row metadata, tighter category bar alignment, collapsible Coverage & limits disclosure, right-aligned Export JSON / View saved report / Inspect again row, Findings count in tab label, and hidden tablist scrollbar.

= 0.0.151 =
* Fix Plugins page column header alignment (Plugin · State · Advisories · Quality), add crisp Findings tab empty/loading state with automatic saved-report loading, and improve description truncation.

= 0.0.150 =
* Redesign the Plugins page using UIBMS sharp/compact tokens and --shadow elevation: unified hairline-divided KPI bar, segmented search/filter/sort toolbar, aligned column headers, separate elevated container per plugin, calm status dots, and a 5-tab workspace (Quality & Inspector, Vulnerabilities, Findings, dedicated Asset Path, and Controls & Updates).

= 0.0.149 =
* Make Third-party libraries a collapsible accordion under Plugin Quality Index, and streamline the live inspection log into milestone events with a single plain-language fallback notice instead of repeating raw storage codes.

= 0.0.148 =
* Add unweighted Third-party libraries indicator row to Plugin Quality Index with standalone vendor_mark, vendor_summary counts, and first-party file count across PHP rendering and live JS updates.

= 0.0.147 =
* Harden bundled static analysis engine by pruning 14 dead CLI-only files and neutralizing all remaining eval/shell calls with updated TREE_SHA256 pin; introduce Model 4.1 with universal PHP security and compatibility scoring for third-party vendor libraries, cap unresolved critical security reviews at 59 (E) instead of withholding the grade, rate bare unserialize() as high security review, and recognize action-scheduler/phpseclib as third-party vendor directories.

= 0.0.146 =
* Recognize safe unserialize() with explicit allowed_classes => false in Source_Context, route EmbeddedPhp and PEAR FunctionCallSignature sniffs to Coding Conventions, and remove 8 shadowed duplicate keys in EvidenceText.

= 0.0.145 =
* Introduce Plugin Inspector Model 4.0 fair rating system with codebase size normalization, per-rule diminishing returns, third-party vendor isolation, real critical severity tier, documented phpcs:ignore review relief, readme.txt Requires PHP fallback, broadened contextual proofs, and token-accurate analysis cache checks.

= 0.0.144 =
* Add site-wide Inspector analysis memory and optional report size preferences; expose retained report failure categories.

= 0.0.143 =
* Improve Plugin Inspector source classification and memory preflight, disclose unscanned files and withhold ratings with missing categories.

= 0.0.142 =
* Report restrictive limits in the visible cgroup v2 hierarchy with matching usage and source evidence.

= 0.0.141 =
* Keep Automation schedule and notification settings aligned with their validation rules.

= 0.0.140 =
* Add a personal default export format for Full Site Report.

= 0.0.139 =
* Add a personal default period for recorded diagnostic history.

= 0.0.138 =
* Redesign **PHP** (`wpi_view=runtime`) with priority-first positioning, UIBMS sharp tokens, **UIBMS Orange** accents, and brighter shadowed cards strictly scoped to the PHP view: single unified header with live status pill and framed Settings gear button, 4 equal-size clickable top KPI cards (`PHP Runtime`, `Request Performance`, `PHP-FPM Workers`, `OPcache Occupancy`), and 3 peer sub-tabs (`Live Performance`, `Diagnostics & Config`, `Upgrade Advisor`).
* Group the sticky 7-metric sidebar into **Workload (filtered)** vs **Pool & cache (native)**; fix double-arrow `<select>` controls on `Workload` and `Report window`, awkward fractional Y-axis ticks, `0`-value bar stubs, and the OPcache donut legend color mismatch (`Used`, `Wasted`, `Free`).
* Upgrade `Diagnostics & Config` with brighter clickable explanation cards, unified `MiB` units, richer `Execution & request limits` header summary, and a compact 14-extension pill grid; upgrade `Upgrade Advisor` with lifecycle highlight cards and a 2×2 orange-numbered checklist.
* Backend & compliance fixes: switch `runtime.wordpress` to canonical `wp_get_wp_version()`, centralize `Lifecycle::WP_RECOMMENDED_PHP_ID`, expand `PhpStats::lane()` to recognize all Site Internals actions/headers, allow integer `memory_limit` inputs in `PhpStats::memory_limit()`, render `Lifecycle::REVIEWED` / `VALID_DAYS` dynamically instead of hardcoding dates, and remove dead `PhpPerformance::meter()`.

= 0.0.137 =
* Redesign **Infrastructure** (`wpi_view=infrastructure`) with exact UIBMS sharp tokens and UIBMS Orange (`oklch(64.9014% 0.14283 67.594)`) accents strictly scoped to the Infrastructure view: unified sticky left sidebar with live micro-badges, keyboard-only `:focus-visible` outlines, compact single-row header with styled UIBMS Live toggle pill and framed Settings button.
* Upgrade gauge, KPI, load-average, policy, and clickable detail explanation cards to brighter light-grey surfaces (`oklch(98.5% 0 0)`) matching the parent `--shadow`, with collision-free vertical pill placement eliminating overlapping `Cache instance` pills on Caching services.
* Add purpose-built Load average bars on **System resources**, directory preview chips + header-aligned `Measure storage` button on **Storage & inodes**, 4-card top KPI strips on **Hosting limits** and **Network & services**, raw count fractions on all Caching rings, paired 2-column Caching detail grids, timestamped snapshot spike warning banner on **Overview**, singular `"1 visible logical CPU"` via `_n()`, and an upgraded UIBMS Orange SVG trend chart with swatch legend and tabular `Sample values` drawer.

= 0.0.136 =
* Anchor the **Deep scan → Session details** toggle button at the top-right corner on desktop (`>= 42rem`) so clicking between `Session details` and `Hide session details` no longer jumps to the left edge when expanded.
* Match `.wpi-core-overview` selector specificity over legacy flex rules and move the divider border from `.wpi-core-session-detail` onto `.wpi-session-detail-body` so no stray horizontal line appears above the closed button.

= 0.0.135 =
* Redesign **Deep scan → Session details** (`CoreAuditView::session()`) with exact UIBMS sharp tokens: single-row summary bar with status/stage/unavailable pills, framed `Session details` / `Hide session details` toggle, visual multi-stage pipeline strip showing completed/unavailable/running/pending stages, and 2–4 balanced equal-size grouped cards (`Run overview`, `Stage coverage`, `Filesystem survey`, `NVD advisory lookup`).
* Format filesystem counts with thousands separators (`4,059`), display human-readable data read (`113.7 MB`) alongside exact formatted bytes (`119,217,708 B`), keep timestamps cleanly single-line, and keep all `data-core-field` live AJAX update hooks intact (with live byte formatting in `core-scan.js`).

= 0.0.134 =
* Fix `WP_DEBUG_DISPLAY` undefined default reporting (`true` when undefined per WordPress core) across CoreAudit, CoreCheck, and CoreSecurityAudit.
* Fix NVD 2.0 final-page validation (`count(vulnerabilities) > resultsPerPage` instead of strict `!==`) so valid partial/single pages are no longer rejected.
* Raise `EvidenceText::rows()` silent-drop ceiling from 16 to 64 keys so checks like `core.audit_security` (currently at 16 keys) cannot lose all measurements when extended.
* Guard parent-directory `wp-config.php` lookup with `! is_file( dirname( ABSPATH ) . '/wp-settings.php' )` matching WordPress `wp-load.php`, and standardize canonical `wp_get_wp_version()` and `wp_is_using_https()` usage.
* Centralize Core diagnostics configuration in `CoreConfig`: dynamic `User-Agent` from live plugin version + `home_url()`, filterable bounded HTTP timeout (default 10 s), `WPINC` directory resolution, `UIBMS_WPI_FILE`, updated WordPress core cron hooks, shared `ROOT_EXCLUDED`, and safe `monotonic_ms()` fallback for `hrtime()`.
* Fix `Scan mode` double dropdown arrow caused by `::picker-icon` alongside background SVG, singularize `"1 incomplete check"` / `"1 flagged check"` via `_n()`, and enrich `EvidenceText` explanations for directory, config, security, and multisite cards.

= 0.0.133 =
* Redesign WordPress Diagnostics (`wpi_view=core`) with exact UIBMS design tokens (`shape=sharp`, `--radius: 0px`, lighter grey card surfaces, matching `--shadow`, black links, and monospace file/folder labels).
* Upgrade top summary into 4 equal-size scannable cards (`Check coverage` segmented status bar, `Needs attention` with flagged check names, `Not verified` with blocker context, and `Latest scan` stage bar + `Details` comparison toggle) with instant sidebar filtering.
* Add peer sub-tabs (`Checks`, `Baseline Diagnostics`, `Saved History`), sticky sidebar with `Security` floated first and quick status filter chips, balanced 2/3/4-column uniform measurement cards with click-anywhere explanation accordions (no label or arrow), group summary pills, and an expand/collapse-all toggle.
* Fix double dropdown arrows on core select controls, duplicate `Finished` status text, stray amber border pipe in warning headings, duplicate CVE labels in advisory rows, and inconsistent `constant`/`constants` wording.

= 0.0.132 =
* Recognize independently verified native SQL, custom table and strict binary-data operations; preserve raw evidence and historical scores (model 3.5).

= 0.0.132 =
* Comprehensive first-party WordPress Coding Standards (WPCS) compliance pass across all 131 PHP files (reducing first-party WPCS findings from 47,618 to 281 intentional/stdlib items — 99.4% reduction — while maintaining 0 errors / 0 warnings in official WordPress Plugin Check).
* Fix duplicate array keys in EvidenceText, switch json_encode calls to wp_json_encode, clarify boolean operator precedence, hoist loop size/function calls, tighten strict comparisons and capability checks, split multi-class files into single-structure files, document empty catches, apply full WPCS formatting and Yoda conditions, add complete PHPDoc headers/docblocks, and align first-party files, methods, properties, and variables to WordPress naming conventions.

= 0.0.130 =
* Retire the legacy Plugins & Themes diagnostic page (`wpi_view=components`), its exclusive admin/diagnostic classes, batch advisory script, and unused component CSS while preserving every WordPress Plugins page (`wpi_view=plugins`), vulnerability check, custom asset path, and Plugin Inspector function.
* Repoint the Overview card, Site Information link, and legacy `wpi_view=components` bookmarks to WordPress Plugins (`wpi_view=plugins`). Existing database tables and schema version compatibility remain intact on upgrade.

= 0.0.129 =
* Resolve all 20 official WordPress Plugin Check errors introduced in 0.0.128: add missing translators comment in PluginQuality, realign existing justified phpcs:ignore comments shifted by formatting in Inspector filesystem helpers, and use pre-constructed safe exception objects / literal allowlisted reasons in ParallelInspectionStore. No scoring, storage, permission or runtime behavior changes.

= 0.0.128 =
* Inspector accuracy, selected PHP and WordPress compatibility, provisional quality model 3.4, and private JSONL report recovery improvements. Preserve historical ratings and reports; no automatic inspection or reset.
* Verify completed source digests using bounded native streams and retain long upstream finding messages.

= 0.0.127 =
* Quality Model 3.3: targeted static WordPress context, exact-operation duplicate detection, annotation scope, local assignment and verified direct helper analysis, and selected PHP compatibility checks through PHP 8.5. Existing category weights and historical reports are preserved.

= 0.0.126 =
* Refine plugin names, file-location display and Inspector modal actions; place the scoring methodology below the inventory.
* Quality Model 3.2 weights Security and WordPress Compliance at 30% each, with the remaining four categories at 10% each. Prior ratings and reports remain historical.

= 0.0.125 =
* Improve mobile Inspector findings, progress dialog and controls; organize the existing scoring methodology and actual inspection activity messages without changing scan or rating rules.

= 0.0.124 =
* Allow confirmed Inspector reset to discard non-resumable historic scan cursors while preserving live claims; display precise reset fault categories.

= 0.0.123 =
* Fix Inspector reset when private JSONL storage used a fallback location, preserve unrelated filesystem entries, and clear verified reports and cache without creating missing directories.
* Use a confirmed native reset form and accurately report incomplete cleanup.

= 0.0.122 =
* Add a light-theme, non-dismissible-by-backdrop inspection progress dialog with line-by-line activity and explicit minimize.
* Align saved report actions, move finding status below explanatory information, and export saved assessments independently of detailed storage.
* Retry interrupted JSONL writes and retain a verified committed prefix if a persistent storage fault prevents the full detailed report.

= 0.0.121 =
* Retain a single private JSONL finding report per completed plugin inspection; verify candidate storage, reopen reports without a scan, and stream authenticated JSONL downloads. Only aggregate ratings, traversal state and report metadata are saved in MySQL.

= 0.0.120 =
* Continue code quality inspection when optional private detailed-report storage fails; preserve complete assessment counters and disclose unavailable findings/export.

= 0.0.119 =
* Recover lost temporary inspection reports by rebuilding the affected inspection, retry interrupted private report I/O, and distinguish unsafe or invalid report storage without exposing paths.

= 0.0.118 =
* Keep the Plugin Inspector action aligned with other plugin controls when status messages wrap.

= 0.0.117 =
* Recover transient Inspector transactions from their committed cursor and report specific storage, rating, permission and session failures without exposing database details.

= 0.0.116 =
* Add personal Infrastructure, PHP and Database chart-window defaults without changing collection, polling or storage safeguards.

= 0.0.115 =
* Independent plugin inspection sessions, work queues and private reports; safe automatic recovery of transient request failures.

= 0.0.114 =
* Address Plugin Check findings: translator context, fixed exception codes, pinned uncompressed standards library, and documented private-stream safety requirements.

= 0.0.113 =
* Plugin Quality Index 3.1: capped review deductions, critical/high security rating gates, colored grade boxes and explicit guarded Inspector ratings reset in Settings. Existing ratings remain historic until reinspection.

= 0.0.112 =
* Plugin Quality Index 3.0, categorized severity/status, duplicate profile consolidation, contextual annotation review, independent inspection coverage and HTML export. Existing ratings remain historic.

= 0.0.111 =
* Four quality categories, separate PHP syntax validation, bounded authenticated per-file analysis reuse, and measured scan progress.

= 0.0.110 =
* Stream Inspector findings to private temporary files instead of SQL rows, reuse verified native rule libraries, and omit cosmetic formatting checks.

= 0.0.109 =
* Add saved PHP code quality assessments to Site Internals and Installed Plugins. The static Inspector uses bundled WPCS 3.4.1, Plugin Check static rules and UIBMS supplemental checks. Explicit inspections keep the latest three summaries for up to 256 plugins. Detailed findings remain temporary.
* Scores describe the recorded PHP snapshot. Static checks do not certify security or measure runtime performance. Version changes require reinspection.

= 0.0.108 =
* Add personal success notice duration and installed plugins page size to Settings > Information display; preserve existing defaults and safety limits.

= 0.0.107 =
* Default to five Inspector findings per page; preserve saved personal choices. Export recorded findings in CSV, JSON and Markdown without reinspection.

= 0.0.106 =
* Align Plugin Inspector mode controls and explanatory text with the existing UIBMS result panel spacing.

= 0.0.105 =
* Add a personal default findings page size in Settings > Information display; existing report pagination and safety bounds remain unchanged.

= 0.0.104 =
* Scan portable source progressively through resumable AJAX batches, without fixed overall plugin-size, file-count or findings ceilings; fetch findings pages on demand. Individual files exceeding actual tokenizer memory remain explicitly unevaluated.

= 0.0.103 =
* Add a portable static inspection mode for restricted shared hosting; retain the distinct optional OS-isolated official rulesets.

= 0.0.102 =
* Add read-only isolated WordPress Coding Standards and Plugin Check ruleset inspection on compatible Linux hosts, with inline severity filters and 5, 10, 20 or 50 findings per page. Unsupported hosts remain unavailable; results are transient.

= 0.0.101 =
* Locate the managed server rule section by its markers, preserve other sections, tolerate harmless formatting edits and safely regenerate the owned section.

= 0.0.100 =
* Prepare named global WordPress static path rules on save; show original and custom public paths side by side.

= 0.0.99 =
* Prepare individually named, inactive plugin rewrite sections on path save, enable only after verification, and improve bounded public asset selection.

= 0.0.98 =
* Separate custom plugin path autosave from explicit mapping activation; reuse Security-style controls and preserve disabled paths.

= 0.0.97 =
* Synchronize the admin version and asset cache key with the installed package.

= 0.0.96 =
* Group native update checks under Auto-update and add individually verified public static plugin asset paths. No plugin directory or file renaming.

= 0.0.95 =
* Place plugin maintenance feedback directly under its originating control.

= 0.0.94 =
* Refine plugin maintenance alignment, compact metadata and closed-by-default vulnerability details.

= 0.0.93 =
* Refine plugin advisory status pills, findings, actual reference links, responsible reporting and retained check integrity.

= 0.0.92 =
* Correct Plugin Check findings: translator context, validated server metadata, WordPress writability checks, and precise documentation of necessary safety-bound native operations.

= 0.0.91 =
* Align plugin activation and auto-update switches with Security; refine metadata and action controls.
* Add explicit per-plugin vulnerability checks using the existing bounded advisory provider and retained evidence.

= 0.0.90 =
* Apply the existing installation-wide plugin inventory capability and protect dependency declarations on older WordPress.

= 0.0.89 =
* Add WordPress > Plugins with local plugin inventory, guarded native activation and deactivation, update checks, auto-update preferences and a disabled planned Inspector.

= 0.0.88 =
* Editable and collision-checked static alias paths, native confirmed switch saves and specific verification feedback; preserve existing mappings.

= 0.0.87 =
* Configure login address trust and guarded Apache/LiteSpeed security rules from WordPress without wp-config.php edits; preserve existing native settings.

= 0.0.86 =
* Add WordPress Security: opt-in essentials, individual autosave, guarded login and host-managed static asset aliases, recovery and redacted report settings.

= 0.0.85 =
* Full Site Report under Site Health with selectable sections, preview, print-ready PDF, HTML, CSV and JSON exports of available evidence.

= 0.0.84 =
* One searchable public-content dropdown in Frontend Diagnostics; search and content type controls remain inside the dropdown.

= 0.0.83 =
* Expand frontend asset details across the full inventory row; browse and search published pages and posts.

= 0.0.82 =
* Retain native Core Optimization only; retire JavaScript, CSS, Resource Optimization and Asset Manager execution and controls.
* Preserve asset identities in read-only Frontend Diagnostics.

= 0.0.81 =
* Identify inline scripts, structured data and styles using document IDs, recognizable signatures and short fingerprints; filter inventories by asset type.

= 0.0.80 =
* Separate optimization scope from discovery; global Core controls, public content selection, multiple automatically identified assets, and confirmed switch states.

= 0.0.79 =
* Fix optimizer autosave endpoint resolution, show confirmed per-switch feedback, and move public page selection above controls.

= 0.0.78 =
* Keep optimization controls editable while autosaving; remove the form lock that could leave settings read-only.

= 0.0.77 =
* Automatically save eligible optimization control changes with verified feedback; remove redundant confirmation checkboxes and bottom save buttons.

= 0.0.76 =
* Restore asynchronous optimizer navigation and compact responsive section menu.

= 0.0.75 =
* Separate Core, JavaScript, CSS, Resource Optimization and Asset Manager sections; guarded native opt-in controls and existing minified asset variants. Native revision retention requires explicit data-loss acknowledgement.

= 0.0.74 =
* Compact Core Optimization controls with native image library and upload, searchable pages, limited local font upload and explicit resource discovery.

= 0.0.73 =
* Add opt-in page-scoped Core Optimization controls for selected native image/resource hints and speculative loading exclusions. Off preserves inherited behavior; no new default frontend requests or assets.

= 0.0.72 =
* Redesign Frontend Diagnostics with grouped measurements, evidence charts, advisor and interactive asset inventory.

= 0.0.71 =
* Refine Core integrity, configuration, advisory, scheduler and maintenance evidence layouts.

= 0.0.70 =
* Present Core advisory, scheduling and maintenance evidence in dedicated layouts.

= 0.0.69 =
* Compact the WordPress Diagnostics overview while preserving scan controls and recorded evidence.

= 0.0.68 =
* Present earlier baseline and sampled verification records as a compact, filterable Core catalogue.

= 0.0.67 =
* Refine Core summary typography and category anchoring; use WordPress display dates and times.

= 0.0.66 =
* Refine WordPress Diagnostics presentation only; retain existing checks and theme.

= 0.0.65 =
* Rebrand as Site Internals by UIBMS with the site-internals package and translation domain.
* Preserve legacy data identifiers and administration bookmarks. Do not activate both editions together.

= 0.0.64 =
* Make all 29 prepared Site Information database-variable arguments explicit for Plugin Check.

= 0.0.63 =
* Restore Site Information snapshot rendering helpers removed during output escaping cleanup.

= 0.0.62 =
* Correct translation comments, positional placeholders and conditional strings.
* Clarify request validation boundaries and use fixed prepared server-variable placeholders.
* Record owner-confirmed demo WordPress version in compatibility metadata.

= 0.0.61 =
* Add GPL-2.0-or-later license, distribution metadata and disclosure of existing external services.
* Prefix bootstrap variables to avoid global naming conflicts.
* Review remaining original Plugin Check categories.

= 0.0.60 =
* Improve internationalization and use native WordPress URL and writability APIs where applicable.



