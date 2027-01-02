=== Site Internals by UIBMS ===
Contributors: uibms
Tags: diagnostics, site health, database, performance, security
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.0.290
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

= 0.0.290 =
* Harden request, file and database handling and refine Inspector evidence for guarded operations.

= 0.0.289 =
* Strengthen nonce and private writer checks. Verify stream and runtime safeguards in Plugin Inspector while preserving raw findings.

= 0.0.288 =
* Restore historical trends, evidence and range preferences. Correct finding order, AJAX comparisons and dashboard summaries.

= 0.0.281 =
* Inspector verifies read-only error mask snapshots, literal display-off calls and guarded recovery of invalid UTF-8 bytes from source. Original observations remain available.

= 0.0.280 =
* Refine compatibility checks for standalone ReturnTypeWillChange markers, improve source excerpts and tighten request, stream and monitoring checks.

= 0.0.279 =
* Plugin Inspector preserves pending XML diagnostics during startup, scopes its autoloader to scans and protects caller output and error settings during cleanup. Existing grades and reports are retained.

= 0.0.278 =
* Validate request fields and nonce sources more strictly and recheck temporary file ownership before publication and cleanup.

= 0.0.277 =
* Open a compact, read-only view of installed PHP source within Inspector evidence.

= 0.0.276 =
* Preserve content picker pagination, prefix Site Health variables and support the existing Linux quota adapter alongside its new prefixed hook.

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
