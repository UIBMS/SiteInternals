=== Site Internals by UIBMS ===
Tags: diagnostics, site health, database, performance, security
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.0.86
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

Source and development documentation: https://github.com/UIBMS/WPInternals

Site Internals is licensed under the GNU General Public License, version 2 or later; see LICENSE.txt. The bundled UIBMS CSS distribution retains its MIT license and copyright notice in assets/css/UIBMS-LICENSE.txt, with source provenance in assets/css/uibms-source.json.

== Installation ==

1. Install the plugin ZIP through Plugins > Add New > Upload Plugin, or install the plugin directory through your usual WordPress deployment method.
2. Activate Site Internals by UIBMS.
3. Open Site Internals in the administration menu with an authorized administrator account.

For an existing development installation, deactivate the previous WP Internals plugin before activating this package. The existing diagnostic records and saved personal preferences remain in place. Native deactivation and activation revoke automation and passive collection consent; review settings before explicitly enabling them again. Do not activate both copies together.

Optional collection, schedules and email notifications require separate opt-in. The plugin does not add a page or object caching engine.

== WordPress Security ==

All Site Internals hardening rules are off by default and limited to single-site WordPress. Changes are saved individually and can be reverted. The emergency constant UIBMS_WPI_SECURITY_BYPASS (true, before WordPress bootstrap in wp-config.php) stops plugin security rules. Restore defaults before removing the bypass if needed. The plugin does not change wp-config.php, server configuration, filesystem permissions, WordPress files or stored URLs. Deactivation and reactivation revoke plugin security rules. Keep independent administrator access and backups.

The custom login route requires HTTPS, root WordPress installation, working permalinks, no known route collision and an authenticated, expiring route-reachability proof. That proof is not an end-to-end authentication test. Test login, logout and password reset in a separate browser session before relying on the route; disable the policy or use the emergency bypass if needed. Native administrative endpoints required for AJAX and form submissions remain unchanged; hiding login URLs is not an authentication boundary.

Login rate and temporary lockout require UIBMS_WPI_SECURITY_DIRECT_CLIENT_IP to be explicitly true after the host verifies REMOTE_ADDR is reliable. No forwarded-header guessing; client addresses are stored only as salted hashes in a bounded expiring-window counter. Expired entries are removed during subsequent failed logins. The counter fails open on unsupported or unavailable database locking; these limits are not a firewall. Shared client addresses can affect multiple users. Generic messages do not prevent all enumeration.

For virtual public assets, a hosting administrator must configure static-only mappings and temporary (302) redirects before declaring aliases in UIBMS_WPI_SECURITY_ALIASES, for example array('uploads' => 'media'). Supported keys: content, plugins, themes, uploads, includes. Map only existing files with approved static extensions from those directories; exclude hidden files, traversal, executable or multi-extension executable paths, symlink escapes, and custom handlers. Preserve query parameters, MIME types and relative asset resolution; never alias executable routes. For Apache/LiteSpeed use virtual-host rewrite rules with original-request guards, file-existence checks and static-only handlers; for nginx use explicit static locations, file-existence checks and an original-request redirect before PHP handling. The content mapping must exclude the three separately controlled child directories. Check for collisions and redirect loops, clear affected caches, verify responses and keep a rollback plan. No automatic server rule is installed; the declaration is an operator attestation, not a detection result. Some hardcoded, encoded, CDN and third-party URLs remain unchanged.

Directory listing, uploaded script execution and sensitive file access must be restricted in the web server; configure native server access rules with the hosting provider, preserving required ACME and application endpoints. Declare only verified controls in UIBMS_WPI_SECURITY_SERVER_CONTROLS: directory_listing, upload_execution, sensitive_files. Host rules remain in force when the plugin is disabled. WordPress-level HTTP headers only apply to supported dynamic responses and cannot verify headers added by the host or CDN. HSTS is limited to five minutes, without preload or subdomains. The Full Site Report exports configuration status, not proof of enforcement, and omits private route names and client identifiers.

== External services ==

The following services are used only by the relevant authorized diagnostic or component update operations (including an explicitly enabled schedule where applicable), not for routine telemetry. HTTPS service requests expose ordinary connection metadata such as the server's IP address to their destinations.

* WordPress.org: core integrity requests send the WordPress version and locale to https://api.wordpress.org/core/checksums/1.0/; explicit core update advice sends the WordPress version, locale and PHP version to https://api.wordpress.org/core/version-check/1.7/. Native Site Health connectivity checks and requested native plugin/theme update checks also use WordPress.org services and the normal WordPress update metadata; installed components may have their own update providers. See https://wordpress.org/about/privacy/ and https://wordpress.org/about/.
* WPVulnerability: authorized core and identified public plugin/theme advisory checks request the relevant core version or public component slug at https://www.wpvulnerability.net/. See https://www.wpvulnerability.com/license/ and https://www.wpvulnerability.com/privacy/.
* NIST National Vulnerability Database (NVD): authorized core advisory checks query https://services.nvd.nist.gov/rest/json/cves/2.0 using the WordPress version and bounded result pagination. See https://nvd.nist.gov/developers/vulnerabilities and https://www.nist.gov/privacy. This product uses data from the NVD API but is not endorsed or certified by the NVD.

The frontend inspection requests a selected public URL on the same site, and optional cache-service checks connect to the configured existing Redis/Valkey or Memcached endpoint. Native Site Health REST and loopback checks may use the current authenticated session only within the same site. Optional email digests use WordPress mail delivery and the saved notification recipient. No new services are enabled by activation.

== Frequently Asked Questions ==

= Is this a caching plugin? =

No. Site Internals provides diagnostics and controlled maintenance, including information about existing cache services.

= Does the plugin automatically optimize or repair my site? =

Maintenance controls require explicit approval. Optional scheduled diagnostics and email notifications are independently configured and opt-in.

== Changelog ==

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


