<?php
/**
 * Native WordPress privacy policy guidance, not an automatically published policy.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Privacy;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Suggested privacy text, without publishing or retrieving external data. */
final class PolicyGuide {

	/** Add suggested text only in an authorized administration context. */
	public static function register(): void {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) || ! current_user_can( 'manage_privacy_options' ) ) {
			return;
		}
		$paragraphs = array(
			__( 'Site Internals provides local diagnostics, maintenance and optional security controls. It does not send telemetry to UIBMS. Diagnostic records, installed component details and static inspection findings can contain site configuration, technical paths or code excerpts. Administrators control diagnostic execution and report sharing.', 'site-internals' ),
			__( 'Administrative operation history and scheduled notifications may contain administrator identifiers, timestamps and a configured email recipient. Optional login protection stores short-lived hashed network counters; optional PHP monitoring stores aggregate numeric measurements, not individual request histories. WordPress mail delivery is used only for enabled notifications.', 'site-internals' ),
			__( 'Authorized checks may contact WordPress.org, WPVulnerability, the NIST National Vulnerability Database and Cloudflare. Requests disclose ordinary connection metadata and the version, public component identifier or other check-specific metadata described in the plugin readme. The optional directory artwork preference causes the administrator browser to contact WordPress.org for plugin icons. Local frontend and cache checks contact only their configured targets. Plugin source is inspected locally.', 'site-internals' ),
			__( 'Records are retained according to the plugin’s storage policies and administrator preferences. Reports exported or emailed outside the site are separate copies. Uninstall retains records by default; eligible single-site administrators may explicitly select removal of plugin-owned data. Multisite and ambiguous storage remain protected. Review the actual enabled features, recipients and retention before publishing this suggested text.', 'site-internals' ),
		);
		$html       = '';
		foreach ( $paragraphs as $paragraph ) {
			$html .= '<p>' . esc_html( $paragraph ) . '</p>';
		}
		wp_add_privacy_policy_content( 'Site Internals by UIBMS', $html );
	}
}
