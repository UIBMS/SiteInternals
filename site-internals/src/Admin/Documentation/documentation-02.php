<?php
/**
 * Documentation batch DOC-02; static administrator help.
 *
 * @package SiteInternals
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'infrastructure' => array(
		__( 'Infrastructure', 'site-internals' ),
		array(
			'infrastructure'  => array( __( 'Live view', 'site-internals' ), __( 'The visible dashboard can collect read-only CPU, memory, filesystem and service observations. Turn Live view off to stop future requests, or leave/hide the page. Trend points are browser-session only; no long-term server history. Gaps are unmeasured, not zero.', 'site-internals' ) ),
			'infra-interval'  => array( __( 'Refresh interval / Apply / Restore saved default', 'site-internals' ), __( 'Choose a temporary interval, including a custom duration of at least one second, and select Apply. Restore saved default returns to the personal setting. Very frequent samples can add load. A request must finish before the next; detailed reads are separated from fast samples. Permanent preferences live in Settings.', 'site-internals' ) ),
			'infra-refresh'   => array( __( 'Refresh information / categories', 'site-internals' ), __( 'Refresh the available snapshot manually. Select a category and open its cards for values, scope, explanation and unavailable readings. Restrictions are preserved as unavailable; they cannot be bypassed by refreshing.', 'site-internals' ) ),
			'infra-resources' => array( __( 'CPU, RAM, disk and cgroup', 'site-internals' ), __( 'CPU count and load belong to the visible OS or container; load average describes workload over 1, 5 and 15 minutes. Memory and cgroup limits refer to their specific scope; a quota in an invisible ancestor cannot be inferred. Filesystem capacity is not account quota or inode usage. Do not compare unrelated scopes.', 'site-internals' ) ),
			'infra-storage'   => array( __( 'Measure storage / Re-measure storage', 'site-internals' ), __( 'Start a bounded WordPress file inventory to estimate observed storage groups. Partial means the inventory did not cover every file. The result is not total disk allocation or a hosting quota. Re-measure explicitly when necessary.', 'site-internals' ) ),
			'infra-cache'     => array( __( 'Cache services', 'site-internals' ), __( 'Choose an existing OPcache, Redis/Valkey or Memcached service. Connected or Loaded describes an observed service or PHP client, not guaranteed active caching for this site. Ratios require valid counters; cumulative hit ratios and instance memory can include other sites. Configure permitted endpoints in Settings → Integrations.', 'site-internals' ) ),
		),
	),
	'web-server'     => array(
		__( 'Web Server', 'site-internals' ),
		array(
			'web-server'     => array( __( 'Overview and server information', 'site-internals' ), __( 'Inspect reported software, version, banner, virtual host, address, request environment, document root, loaded modules and processing model. A PHP-side server banner may describe a backend rather than a public proxy. Unavailable fields may be hidden by hosting policy.', 'site-internals' ) ),
			'web-transport'  => array( __( 'Transport & TLS', 'site-internals' ), __( 'Read the request protocol, HTTPS indicator, TLS version and cipher, certificate subject, issuer and dates when observed. These describe the measured layer only. A proxy may terminate TLS before WordPress; an internal HTTP observation does not mean the public connection is insecure.', 'site-internals' ) ),
			'web-connection' => array( __( 'Check connection', 'site-internals' ), __( 'Run a bounded anonymous public HTTP request without cookies or redirect following. HTTPS checks HTTP/2 negotiation separately. Results show the observed public response, protocol, certificate and timing; they may belong to a CDN or proxy. A failed or restricted result is not proof of an outage.', 'site-internals' ) ),
			'web-compare'    => array( __( 'Compare server layers / Stop comparison', 'site-internals' ), __( 'Compare PHP-visible and public observations while collecting the permitted samples. Stop comparison to end the session. A missing layer or mismatched timestamp limits comparisons; no server changes are made.', 'site-internals' ) ),
			'web-monitor'    => array( __( 'Monitor server / Stop monitoring', 'site-internals' ), __( 'Start visible-session workload observation and stop it explicitly when finished. No permanent history is collected. Native status counters may be server-wide. A first observation or log rotation may not contain a complete time window.', 'site-internals' ) ),
			'web-capacity'   => array( __( 'Workload / Workers & connections', 'site-internals' ), __( 'Requests per second, uptime, busy and idle workers, active/waiting connections and throughput describe the available native status source. Busy share is relative to the measured pool; counters may be cumulative or shared. Missing status endpoints do not imply zero load.', 'site-internals' ) ),
			'web-traffic'    => array( __( 'Site traffic / Cache & errors', 'site-internals' ), __( 'Inspect scoped access-log response counts, latency, traffic and cache/error signals where available. Measurements depend on readable logs and complete sample windows. Shared server totals and site logs are different scopes. Use Check public cache headers for the observed anonymous response.', 'site-internals' ) ),
			'web-expand'     => array( __( 'Expand all / Collapse all / View category', 'site-internals' ), __( 'Expand or collapse diagnostic disclosure cards, or follow a category shortcut. These actions change presentation, not server configuration. Server Compatibility reports supported safeguards and is separate from ongoing web-server sampling.', 'site-internals' ) ),
		),
	),
	'php'            => array(
		__( 'PHP', 'site-internals' ),
		array(
			'php'         => array( __( 'Live Performance / Diagnostics & Config / Upgrade Advisor', 'site-internals' ), __( 'Select the appropriate PHP workspace. Live Performance shows eligible sampled request aggregates and native pool/cache observations; Diagnostics & Config shows recorded checks and configuration; Upgrade Advisor explains version lifecycle and safer staged upgrades. PHP version alone does not establish vendor security backports.', 'site-internals' ) ),
			'php-request' => array( __( 'Request Performance', 'site-internals' ), __( 'Average runtime, memory and chart values describe observed eligible requests, not all visitors, browser page load or a guaranteed performance baseline. The display refresh interval and passive sample rate are separate preferences. Missing points are unmeasured.', 'site-internals' ) ),
			'php-pool'    => array( __( 'PHP-FPM Workers and OPcache Occupancy', 'site-internals' ), __( 'CGI/FastCGI alone does not provide FPM counters. The worker card requires pool evidence or an available FPM status interface. Pool queues, rates and worker figures may describe a shared pool and require a permitted native status source. High indicates at least 80% occupancy or at least 10% wasted capacity. Occupancy includes used and wasted memory. OPcache occupancy and hit ratio reflect the observed cache instance, not only your site. An unavailable value is not proof that PHP-FPM or OPcache is disabled.', 'site-internals' ) ),
			'php-checks'  => array( __( 'Recorded PHP diagnostics', 'site-internals' ), __( 'Review each recorded check and its evidence. Expand developer details for result code, source, scope, confidence and raw evidence. If a check has not run, use its permitted diagnostic action. No host configuration is automatically modified.', 'site-internals' ) ),
			'php-upgrade' => array( __( 'Upgrade Advisor', 'site-internals' ), __( 'Review the reported PHP and database lifecycle; confirm support with your host, take a restorable backup, test compatible WordPress/plugin/theme updates on staging, upgrade one runtime at a time and verify key functions. Site Internals never upgrades a server runtime automatically.', 'site-internals' ) ),
		),
	),
	'database'       => array(
		__( 'Database', 'site-internals' ),
		array(
			'database'           => array( __( 'Overview & Live / Run database checks', 'site-internals' ), __( 'Run a bounded set of database checks when needed. The screen reports core database sizes, autoload payload, a local SELECT 1 round trip, cleanup candidates and engine metadata. Read the indicated Exact, Sampled or Recorded labels; server-wide defaults are not account limits.', 'site-internals' ) ),
			'db-live'            => array( __( 'Start monitoring / Stop / Collapse', 'site-internals' ), __( 'Explicitly begin read-only live observation on the visible page. Stop ends collection; hiding the tab pauses it. Choose a metric to inspect the chart and its observed values, lowest/highest and sample count. Site and Shared labels distinguish scopes. Monitoring does not edit tables.', 'site-internals' ) ),
			'db-tables'          => array( __( 'Tables / Include plugin tables', 'site-internals' ), __( 'Browse core and optionally plugin table metadata. The table browser is read-only and masks protected content. Use All, Core, Plugin or Overhead filters, search by table or owner, and sort by size, estimated rows, overhead or name. Estimated rows and DATA_FREE are not exact reclaimable disk space.', 'site-internals' ) ),
			'db-export'          => array( __( 'Export JSON / Export CSV / Export Audit JSON', 'site-internals' ), __( 'Download the corresponding diagnostic or inventory evidence. CSV is useful for tabular data; JSON preserves structured evidence. Exports are snapshots and are not restorable backups. Handle files as private site information.', 'site-internals' ) ),
			'db-cleanup'         => array( __( 'Cleanup / Preview cleanup / Keep revisions', 'site-internals' ), __( 'Review the specific cleanup candidate and set retention for newer revisions where supported. Preview examines a bounded window. Review target IDs, estimated payload and eligibility before accepting. Expired transient cleanup is limited to stale MySQL option rows, not a Redis or Memcached flush.', 'site-internals' ) ),
			'db-confirm'         => array( __( 'Review & clean / Confirm and execute / Cancel preview', 'site-internals' ), __( 'Confirm only after verifying a restorable backup, quiet maintenance window and enough disk space. Authorize the exact preview. A new preview replaces the previous one; preview validity is limited. Cancel makes no requested cleanup. An interrupted or partial result must not be interpreted as all rows removed.', 'site-internals' ) ),
			'db-next'            => array( __( 'Preview next window', 'site-internals' ), __( 'Review the next bounded set separately. Each window has its own confirmation; empty results do not prove the entire database contains no targets. Recent maintenance operations distinguish requested, previewed and confirmed targets.', 'site-internals' ) ),
			'db-table-action'    => array( __( 'Table maintenance / Preview table action', 'site-internals' ), __( 'Choose the eligible site table and requested maintenance operation; review the action and available free space. Repair/optimization can lock tables or require space, and the engine may report unsupported or possible corruption. Use host guidance for actual corruption; no automatic conversion.', 'site-internals' ) ),
			'db-autoload'        => array( __( 'Autoload / Inspect options', 'site-internals' ), __( 'Inspect option names, payload size and autoload flags, using search and sort where available. Protected names/values remain hidden. Global largest-first and newest ID order help identify candidates. Larger options are not necessarily unused or safe to disable.', 'site-internals' ) ),
			'db-autoload-change' => array( __( 'Review disable / Review enable / Apply autoload change', 'site-internals' ), __( 'Preview an individual flag change, confirm backup and compatibility risk, and apply only that exact change. External object cache, nonstandard configuration, multisite or restricted permission can make inspection read-only. Cancel if not certain. Review restore in Recent autoload changes & recovery only for eligible recorded changes.', 'site-internals' ) ),
			'db-history'         => array( __( 'History', 'site-internals' ), __( 'Review existing diagnostic and maintenance evidence. Compare like-for-like snapshots; differences do not prove an optimization caused a change.', 'site-internals' ) ),
		),
	),
);
