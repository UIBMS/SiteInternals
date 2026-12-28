<?php
/**
 * Authorized diagnostic action.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
require_once __DIR__ . '/class-datedisplay.php';
require_once dirname( __DIR__ ) . '/Support/class-requestinput.php';
use UIBMS\WPInternals\Support\RequestInput;

/** Owns diagnostic request authorization, execution and response. */
final class DiagnosticAction {

	/**
	 * Handle run.
	 */
	public static function handle() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to run diagnostics.', 'site-internals' ), '', array( 'response' => 403 ) );
			return;
		}
		if ( ( RequestInput::server( 'REQUEST_METHOD', '' ) ) !== 'POST' ) {
			wp_die( esc_html__( 'A POST request is required.', 'site-internals' ), '', array( 'response' => 405 ) );
			return;
		}
		$group = RequestInput::post( 'wpi_group', 'runtime' );
		if ( ! is_string( $group ) || ! in_array( $group, array( 'runtime', 'core', 'integrity', 'database', 'php', 'health_local', 'health_rest', 'health_loopback', 'health_dotorg', 'core_audit_quick', 'core_audit_custom', 'core_audit_deep', 'core_audit_continue', 'core_audit_cancel', 'core_audit_refresh', 'core_audit_provider_probe', 'core_audit_cron_test_start', 'core_audit_cron_test_cancel', 'core_audit_function_tests', 'core_audit_cache_test', 'core_audit_media_test' ), true ) ) {
			wp_die( esc_html__( 'Unknown diagnostic group.', 'site-internals' ), '', array( 'response' => 400 ) );
			return;
		}
		require_once __DIR__ . '/class-moduleaccess.php';
		ModuleAccess::guard( 'group', $group );
		if ( ! RequestInput::check_post_nonce( 'wpi_run_diagnostics', 'wpi_nonce' ) ) {
			return;
		}
		require_once dirname( __DIR__ ) . '/Diagnostics/class-service.php';
		$choice  = RequestInput::post( 'wpi_choice', '' );
		$scan_id = RequestInput::post( 'wpi_scan_id', '' );
		if ( ! is_string( $choice ) || ! is_string( $scan_id ) ) {
			wp_die( esc_html__( 'Invalid diagnostic selection.', 'site-internals' ), '', array( 'response' => 400 ) );
			return; }
		$async = ( RequestInput::post( 'wpi_async', '' ) ) === '1';
		if ( $async && 'core_audit_continue' !== $group ) {
			wp_die( esc_html__( 'Unsupported asynchronous action.', 'site-internals' ), '', array( 'response' => 400 ) );
			return; }
		$outcome = \UIBMS\WPInternals\Diagnostics\Service::run( $group, $choice, $scan_id );
		if ( $async ) {
			require_once __DIR__ . '/class-coreauditview.php';
			$state   = \UIBMS\WPInternals\Diagnostics\CoreWorkflow::read();
			$session = $state['session'] ?? null;
			if ( 'saved' !== $outcome || ! is_array( $session ) || ( $session['scan_id'] ?? null ) !== $scan_id ) {
				wp_send_json_error(
					array(
						'outcome' => $outcome,
						'reason'  => \UIBMS\WPInternals\Diagnostics\CoreWorkflow::reason(),
					),
					409
				);
				return; }
			wp_send_json_success(
				array(
					'session'      => $session,
					'date_labels'  => array(
						'started_at' => DateDisplay::format( $session['started_at'] ?? null ),
						'updated_at' => DateDisplay::format( $session['updated_at'] ?? null ),
					),
					'phase_label'  => CoreAuditView::phase( $session['phase'] ),
					'active'       => \UIBMS\WPInternals\Diagnostics\CoreWorkflow::active( $session ),
					'wait_seconds' => \UIBMS\WPInternals\Diagnostics\CoreWorkflow::continuation_delay( $session ),
				)
			);
			return;
		}
		// Internal allowlisted codes only, not request-controlled redirect destinations.
		if ( ! in_array( $outcome, array( 'saved', 'busy', 'restricted' ), true ) ) {
			$outcome = 'restricted';
		}
		$view     = strpos( $group, 'health_' ) === 0 ? 'health' : ( 'integrity' === $group || strpos( $group, 'core_audit_' ) === 0 ? 'core' : ( 'php' === $group ? 'runtime' : $group ) );
		$category = 'core_audit_provider_probe' === $group ? '&wpi_category=core.audit_vulnerabilities' : '';
		if ( in_array( $group, array( 'core_audit_custom', 'core_audit_continue', 'core_audit_cancel' ), true ) && in_array( $choice, \UIBMS\WPInternals\Diagnostics\CoreAudit::CATEGORIES, true ) ) {
			$category = '&wpi_category=' . rawurlencode( $choice );
		}
		if ( 'core_audit_refresh' === $group ) {
			$category = '&wpi_category=core.audit_version';
		}
		if ( in_array( $group, array( 'core_audit_cron_test_start', 'core_audit_cron_test_cancel' ), true ) ) {
			$category = '&wpi_category=core.audit_cron&wpi_detail=cron';
		}
		if ( in_array( $group, array( 'core_audit_function_tests', 'core_audit_cache_test', 'core_audit_media_test' ), true ) ) {
			$category = '&wpi_category=core.audit_functionality&wpi_detail=functions';
		}
		$extra = '';
		if ( strpos( $group, 'core_audit_' ) === 0 ) {
			if ( 'restricted' === $outcome ) {
				$extra .= '&wpi_reason=' . \UIBMS\WPInternals\Diagnostics\CoreWorkflow::reason();
			}
			if ( 'saved' === $outcome && 'core_audit_quick' === $group ) {
				$extra .= '&wpi_quick=1';
			}
			$token = RequestInput::post( 'wpi_auto_token', '' );
			if ( 'saved' === $outcome && in_array( $group, array( 'core_audit_deep', 'core_audit_custom' ), true ) && is_string( $token ) && preg_match( '/\A[a-f0-9]{32}\z/D', $token ) ) {
				$state   = \UIBMS\WPInternals\Diagnostics\CoreWorkflow::read();
				$session = $state['session'] ?? null;
				if ( \UIBMS\WPInternals\Diagnostics\CoreWorkflow::active( $session ) ) {
					$extra .= '&wpi_autostart=' . $token . '&wpi_auto_scan=' . $session['scan_id'];
				}
			}
		}
		require_once __DIR__ . '/class-navigation.php';
		Navigation::complete( admin_url( 'admin.php?page=wp-internals&wpi_view=' . $view . '&wpi_run=' . $outcome . $category . $extra ) );
	}
}
