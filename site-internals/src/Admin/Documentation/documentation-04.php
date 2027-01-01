<?php
/**
 * Documentation batch DOC-04; static administrator help.
 *
 * @package SiteInternals
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'frontend'    => array(
		__( 'Frontend Analyzer', 'site-internals' ),
		array(
			'frontend'           => array( __( 'Choose published content / Content type / Search', 'site-internals' ), __( 'Choose Homepage or a published page, post or product. Filter by content type and search, then select the item; use Previous/Next to browse and Escape to close the selector. Private or invalid URLs and failed search results are not analyzed.', 'site-internals' ) ),
			'frontend-analyze'   => array( __( 'Analyze page', 'site-internals' ), __( 'Fetch the selected safe public page anonymously and parse its HTML without executing scripts. Redirects, unauthorized URLs, missing usable HTML and over-limit documents return unavailable, not partial results. The analyzer does not change settings.', 'site-internals' ) ),
			'frontend-metrics'   => array( __( 'Summary metrics and resource breakdown', 'site-internals' ), __( 'HTML Response is uncompressed HTML. Local Assets are eligible raw files measured on disk, not browser transfer bytes. Declarations count script/style/data references. Render-blocking is inferred from declarations; Fetch/Parse measures the analyzer request and parse, not a Core Web Vitals result. Estimated gzip is not actual network compression.', 'site-internals' ) ),
			'frontend-signals'   => array( __( 'Page Signals / findings', 'site-internals' ), __( 'Review cache headers, security headers, DOM count/depth, image format and dimensions, duplicate URLs, mixed content and suspected missing assets. A signal suggests a possible issue; the analyzer has not executed browser JavaScript or measured real console errors, layout shift, unused code or visitor performance. Confirm in browser developer tools.', 'site-internals' ) ),
			'frontend-inventory' => array( __( 'Resource inventory', 'site-internals' ), __( 'Review the scripts, styles, data and image declarations, source URLs and available sizes. External or unmapped resources may have no measured size; duplicate declarations do not always mean duplicate downloads. The inventory is read-only and does not unload assets.', 'site-internals' ) ),
		),
	),
	'site-health' => array(
		__( 'Site Health', 'site-internals' ),
		array(
			'site-health'          => array( __( 'WordPress health summary', 'site-internals' ), __( 'The cached native Site Health counts may have an unknown collection date. Run only the offered individual native local, REST, loopback or WordPress.org connectivity check when needed. External and loopback tests can be restricted or time out. They do not repair a problem.', 'site-internals' ) ),
			'site-health-evidence' => array( __( 'Review checks and evidence', 'site-internals' ), __( 'Expand findings and developer details to see the actual source, scope, timestamp and measurements. Healthy refers to the selected check. Not verified and Restricted mean the check could not establish a conclusion. Consult your host for inaccessible network or runtime checks.', 'site-internals' ) ),
		),
	),
	'findings'    => array(
		__( 'Findings and History', 'site-internals' ),
		array(
			'findings'        => array( __( 'Latest findings', 'site-internals' ), __( 'Review the newest retained record for each check; use filters and disclosures to focus on the observed status. Measurements explain the evidence, and Developer details provides technical data. A record is not a new scan or a complete site assessment.', 'site-internals' ) ),
			'history'         => array( __( 'History & changes', 'site-internals' ), __( 'Select a check and time range to see compatible retained observations. The timeline and chart use actual observed time spacing; gaps are not interpolated. Choose two observations and Compare selected records to see changes. Earlier records without comparable provenance, or missing history, cannot support a reliable comparison.', 'site-internals' ) ),
			'history-compare' => array( __( 'Comparisons', 'site-internals' ), __( 'Changed, unchanged, new issue, escalation or recovery describe selected records, not proven causation or full-site condition. Check timestamps, measurement scopes and limitations before attributing a change to an action. History never runs diagnostics or changes a schedule.', 'site-internals' ) ),
		),
	),
	'report'      => array(
		__( 'Full Site Report', 'site-internals' ),
		array(
			'report'        => array( __( 'Report sections and options', 'site-internals' ), __( 'Select sections to include. Build from retained diagnostic evidence and available current configuration or metadata. Temporary Infrastructure, Frontend and cache connection observations are not retained, so reports can show limitations rather than those readings. No new checks run.', 'site-internals' ) ),
			'report-detail' => array( __( 'Detail level / privacy', 'site-internals' ), __( 'Choose the desired detail level and Include technical evidence where offered. Exclude site address and component names for additional privacy. Credentials, raw payloads and filesystem paths are always excluded; review even a redacted report before sharing.', 'site-internals' ) ),
			'report-export' => array( __( 'Format / Preview report / Export report', 'site-internals' ), __( 'Select the offered format and preview the contents. Export report downloads the selected evidence. A report is not a database or file backup. Current settings are configuration evidence, not proof of enforcement or improved performance.', 'site-internals' ) ),
		),
	),
	'automation'  => array(
		__( 'Automation and Notifications', 'site-internals' ),
		array(
			'automation'          => array( __( 'Enable scheduled diagnostics', 'site-internals' ), __( 'Choose the supported WordPress, database or PHP profile and enable it explicitly. Set the interval in permitted hours and optionally a first run in site timezone; leave it empty to begin after the interval. Save authorizes the schedule. Ambiguous daylight-saving times are rejected. Disabled native page-triggered Cron may require a host trigger.', 'site-internals' ) ),
			'automation-coverage' => array( __( 'Last recorded outcome / Scheduled check coverage', 'site-internals' ), __( 'Review the last outcome and coverage for the limited profile. Active connectivity, vulnerability, integrity, cache and media checks remain manual. Scheduled evidence is runtime-specific; an incomplete run may preserve an earlier result. Review scheduled history to locate already recorded results.', 'site-internals' ) ),
			'notifications'       => array( __( 'Notification preferences / Local inbox', 'site-internals' ), __( 'Select which outcomes warrant notifications. The local inbox is bounded and retains notifications for a limited time; unchanged issues do not repeatedly alert. If recording is unavailable, inspect storage or permissions. Manage each notification through the available inbox controls.', 'site-internals' ) ),
			'email-digest'        => array( __( 'Optional email digest', 'site-internals' ), __( 'Explicitly authorize the daily digest to the displayed current account. The last submission attempt does not guarantee delivery. Disable the preference to stop future authorized submissions; no message is sent merely by opening the workspace.', 'site-internals' ) ),
		),
	),
	'settings'    => array(
		__( 'Settings', 'site-internals' ),
		array(
			'settings-monitoring'   => array( __( 'Monitoring and refresh intervals', 'site-internals' ), __( 'Choose how often the dashboard updates. Longer intervals reduce server requests. Changing the display interval does not start or stop PHP collection. Save your preferences and reopen the page to check the interval.', 'site-internals' ) ),
			'settings-sampling'     => array( __( 'Always monitor PHP', 'site-internals' ), __( 'Turn this on to sample eligible requests even while you are signed out. Choose a percentage and select Save PHP collection. Higher rates can slow requests. A sample can miss unusual activity. If this option is unavailable, check the database connection requirements.', 'site-internals' ) ),
			'settings-display'      => array( __( 'Information display', 'site-internals' ), __( 'Under Unavailable readings, choose Collapsed by default to hide the secondary table until needed, or Show details by default to see it immediately. This only changes how missing readings appear.', 'site-internals' ) ),
			'settings-privacy'      => array( __( 'Data & privacy', 'site-internals' ), __( 'Review the monitoring policy before collecting data. Read-only rows describe how the plugin handles information. They cannot be changed here.', 'site-internals' ) ),
			'settings-integrations' => array( __( 'Integrations and cache services', 'site-internals' ), __( 'Select an approved connection mode. Test connection checks it once. To include a service in detailed Infrastructure refreshes, select Monitor this service and Save integrations. Disabled mode overrides monitoring. Ask your host if no approved endpoint appears.', 'site-internals' ) ),
			'settings-inspector'    => array( __( 'Plugin Inspector', 'site-internals' ), __( 'Review the inspection resource settings before scanning on shared hosting. Reset all ratings clears saved results, inspection history and temporary findings across plugins. Finish active scans first. Reset does not start a scan.', 'site-internals' ) ),
			'settings-modules'      => array( __( 'Modules and dependencies', 'site-internals' ), __( 'Open Settings → Modules. Choose Disable to see which other features will stop. Read the list before choosing Confirm disable. Saved diagnostics remain available in storage. Enable required modules first when restoring a feature. Dashboard and Settings stay available.', 'site-internals' ) ),
			'settings-recovery'     => array( __( 'Retry cleanup and restore monitoring', 'site-internals' ), __( 'If Pending cleanup appears, select Retry cleanup and check the result before changing more modules. Enabling a module does not restart revoked schedules or paused policies. Review Automation and monitoring options separately.', 'site-internals' ) ),
			'documentation-links'   => array( __( 'Open and share help topics', 'site-internals' ), __( 'Select a heading to open or close its section. With the keyboard, focus a heading and press Enter or Space. Expand all shows every section. Collapse all closes them. Copy a topic title link to bookmark it for another administrator on this site.', 'site-internals' ) ),
		),
	),
	'about'       => array(
		__( 'About', 'site-internals' ),
		array(
			'about' => array( __( 'Product information', 'site-internals' ), __( 'Review product/version, acknowledgements and applicable licenses in About. Any optional contribution link is separate from site diagnostics and does not enable a feature or change plugin settings.', 'site-internals' ) ),
		),
	),
);
