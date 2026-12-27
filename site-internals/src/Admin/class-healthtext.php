<?php
/**
 * Health text definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }
/**
 * Health text class.
 */
final class HealthText {

	/**
	 * Native cached counts have no reliable collection timestamp. Never imply freshness.
	 *
	 * @return array|null
	 */
	public static function cached_summary(): ?array {
		if ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'view_site_health_checks' ) || ! function_exists( 'get_transient' ) ) {
			return null; }
		$raw = get_transient( 'health-check-site-status-result' );
		if ( ! is_string( $raw ) || strlen( $raw ) > 512 ) {
			return null; }
		$data = json_decode( $raw, true, 3 );
		$out  = array();
		if ( ! is_array( $data ) ) {
			return null; }
		foreach ( array( 'good', 'recommended', 'critical' ) as $key ) {
			$value = $data[ $key ] ?? null;
			if ( ! ( is_int( $value ) || is_string( $value ) ) || ! preg_match( '/\A[0-9]{1,6}\z/D', (string) $value ) ) {
				return null; }
			$out[ $key ] = (int) $value;
		}
		return $out;
	}
	/**
	 * Title.
	 *
	 * @param string $id Id.
	 * @return string
	 */
	public static function title( string $id ): string {
		$names = array(
			'health.rest_availability'    => __( 'REST API connectivity', 'site-internals' ),
			'health.loopback_requests'    => __( 'Loopback requests', 'site-internals' ),
			'health.dotorg_communication' => __( 'WordPress.org connection', 'site-internals' ),
			'health.scheduled_events'     => __( 'Scheduled events', 'site-internals' ),
			'health.ssl_support'          => __( 'Secure outbound connections', 'site-internals' ),
		);
		return $names[ $id ] ?? __( 'WordPress Site Health', 'site-internals' );
	}
	/**
	 * Description.
	 *
	 * @param array $finding Finding.
	 * @return string
	 */
	public static function description( array $finding ): string {
		$id   = $finding['check_id'];
		$code = $finding['code'];
		if ( 'health_same_origin_required' === $code ) {
			return __( 'This authenticated native test requires a secure target on the same origin as the administration screen. No request was sent.', 'site-internals' ); }
		if ( 'health_permission_unavailable' === $code || 'health_method_unavailable' === $code ) {
			return __( 'This native check is not available to the current account or WordPress version.', 'site-internals' ); }
		if ( 'health_native_unknown' === $code ) {
			return __( 'The native result could not be verified reliably. An interrupted, blocked or intercepted test is not a successful measurement.', 'site-internals' ); }
		if ( 'health_native_good' === $code ) {
			$texts = array(
				'health.rest_availability'    => __( 'WordPress reported that its authenticated REST API request completed successfully. The block editor relies on this connection.', 'site-internals' ),
				'health.loopback_requests'    => __( 'WordPress reported a successful request back to its own site. This supports scheduling and editor functionality.', 'site-internals' ),
				'health.dotorg_communication' => __( 'The native request to WordPress.org returned without a transport error. This does not verify every update service or response.', 'site-internals' ),
				'health.scheduled_events'     => __( 'WordPress did not identify a late or missed scheduled event in this check. This does not guarantee every scheduled task will run.', 'site-internals' ),
				'health.ssl_support'          => __( 'The WordPress HTTP API reports SSL/TLS capability. This is not a certificate or external connectivity test.', 'site-internals' ),
			);
			return $texts[ $id ] ?? '';
		}
		if ( in_array( $code, array( 'health_native_recommended', 'health_native_critical' ), true ) ) {
			$texts = array(
				'health.rest_availability'    => __( 'WordPress reported a REST API problem. Review firewall, security plugin and authentication settings; a short timeout or redirect can also cause this result.', 'site-internals' ),
				'health.loopback_requests'    => __( 'WordPress reported a loopback problem. Ask your host to review the local HTTPS route, firewall, redirects and request timeout.', 'site-internals' ),
				'health.dotorg_communication' => __( 'WordPress reported a transport error when contacting WordPress.org. Review DNS, firewall and outbound HTTPS restrictions with your host.', 'site-internals' ),
				'health.scheduled_events'     => __( 'WordPress identified a late or missed scheduled event. Review the site cron configuration and the hosting scheduler. No event was executed by Site Internals.', 'site-internals' ),
				'health.ssl_support'          => __( 'The WordPress HTTP API did not report SSL/TLS capability. Ask your host to verify the PHP HTTP transport and OpenSSL support.', 'site-internals' ),
			);
			return $texts[ $id ] ?? '';
		}
		return '';
	}
}
