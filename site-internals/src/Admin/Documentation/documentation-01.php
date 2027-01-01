<?php
/**
 * Documentation batch DOC-01; static administrator help.
 *
 * @package SiteInternals
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'navigation' => array(
		__( 'Getting started', 'site-internals' ),
		array(
			'navigation'   => array( __( 'Navigation', 'site-internals' ), __( 'Open Site Internals in the WordPress administration menu. The main navigation groups contain related screens; expand a group using its arrow. The Sections menu on a small screen opens the same navigation. The plugin uses authenticated AJAX navigation when available. If a section cannot load, use the normal page link or reload after checking your session.', 'site-internals' ) ),
			'availability' => array( __( 'Availability and permissions', 'site-internals' ), __( 'The Dashboard and Settings always remain available. Other views depend on enabled modules, your WordPress permissions, and the installation type. A missing menu may indicate a disabled module, a dependency or a multisite restriction. Visit Settings → Modules to review the reason; never assume missing evidence means a healthy site.', 'site-internals' ) ),
			'status'       => array( __( 'Understanding results', 'site-internals' ), __( 'Healthy means the particular observed condition was normal; Information describes a fact; Opportunity identifies something to review; Needs attention and Critical identify more serious observations. Restricted and Not verified mean evidence was unavailable or incomplete. Values may be recorded or current, and zero differs from not measured. Check the source, scope, timestamp and coverage before acting.', 'site-internals' ) ),
			'actions'      => array( __( 'Read-only checks and changes', 'site-internals' ), __( 'Opening a screen does not authorize repairs. Actions that change settings, delete data, query external providers or start monitoring have different effects. Read the on-screen confirmation and wait for a saved or completed result. If verification fails, reload and inspect the saved state instead of repeatedly submitting. Back up before irreversible changes.', 'site-internals' ) ),
		),
	),
	'overview'   => array(
		__( 'Overview', 'site-internals' ),
		array(
			'overview'          => array( __( 'Dashboard cards', 'site-internals' ), __( 'Select a card to open its associated workspace. The WordPress card summarizes recorded diagnostics and cached updates, Plugins shows installed metadata and recorded advisory coverage, Database shows estimated core-table data plus indexes, PHP shows observed request samples and reported limits, Infrastructure shows session observations, and Site Health summarizes selected checks. These are not a full-site health score.', 'site-internals' ) ),
			'overview-metrics'  => array( __( 'Measurements and trends', 'site-internals' ), __( 'A dash or Not measured means the plugin has no observation. A PHP trend has five-minute aggregate points and gaps are not zero. Infrastructure observations are from this browser session; open Infrastructure to collect new readings. The overview does not run a scan merely by opening.', 'site-internals' ) ),
			'overview-versions' => array( __( 'Software versions', 'site-internals' ), __( 'The reported WordPress, PHP and database versions describe the installation visible to WordPress. They do not prove vendor support or security patch status. Open Site information for detailed configuration.', 'site-internals' ) ),
		),
	),
	'site-info'  => array(
		__( 'Site Information', 'site-internals' ),
		array(
			'site-info'            => array( __( 'Load information / Refresh information / Try again', 'site-internals' ), __( 'Collect an on-demand snapshot of the website and hosting configuration. Refresh replaces the displayed snapshot; Try again retries an unavailable response. The snapshot is not stored. It can invoke native WordPress Site Health extension callbacks and requires the Site Health capability.', 'site-internals' ) ),
			'site-info-categories' => array( __( 'Categories and disclosures', 'site-internals' ), __( 'Choose a category to inspect WordPress, directories, components, PHP, WordPress constants, database and other available configuration. Expand a card to read values and their descriptions. Lists may be capped; defaults reported by the database server can differ from connection or account limits. Loaded PHP extensions do not prove use of those extensions.', 'site-internals' ) ),
			'site-info-privacy'    => array( __( 'Privacy and links', 'site-internals' ), __( 'Authorized administrators may see site addresses and permitted paths. Passwords, salts, tokens, database identities and arbitrary environment variables are excluded. On multisite some shared paths require a super administrator. Component links use local or cached directory metadata; Open WordPress Plugins opens the management view.', 'site-internals' ) ),
		),
	),
);
