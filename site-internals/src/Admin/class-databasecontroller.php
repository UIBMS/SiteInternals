<?php
/**
 * Screen-scoped JSON controller for the redesigned Database workspace.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

use UIBMS\WPInternals\Support\DatabaseRouting;

require_once dirname( __DIR__ ) . '/Support/class-databaserouting.php';

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once dirname( __DIR__ ) . '/Support/class-requestinput.php';
require_once dirname( __DIR__ ) . '/Diagnostics/class-databaseexplorer.php';

use UIBMS\WPInternals\Diagnostics\DatabaseExplorer;
use UIBMS\WPInternals\Support\RequestInput;

/**
 * Handles authenticated POST actions scoped strictly to the Site Internals screen.
 */
final class DatabaseController {

	const NONCE_ACTION = 'wpi_database_explorer';

	/**
	 * Handle incoming JSON/form POST from database-page.js.
	 */
	public static function handle(): void {
		nocache_headers();
		if ( 'database' !== RequestInput::get( 'wpi_view' ) || ! ModuleAccess::allows( 'view', 'database' ) || ! DatabaseExplorer::permitted() ) {
			wp_send_json_error( array( 'message' => __( 'Restricted.', 'site-internals' ) ), 403 );
			return;
		}
		if ( RequestInput::server( 'REQUEST_METHOD', '' ) !== 'POST' ) {
			wp_send_json_error( array( 'message' => __( 'Method not allowed.', 'site-internals' ) ), 405 );
			return;
		}
		$nonce = RequestInput::server( 'HTTP_X_WPI_DATABASE_ACTION_NONCE', '' );
		if ( ! is_string( $nonce ) || ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) ) {
			wp_send_json_error( array( 'message' => __( 'Security token expired. Reload the page.', 'site-internals' ) ), 403 );
			return;
		}

		global $wpdb;
		$action = (string) RequestInput::post( 'db_action', '' );
		if ( in_array( $action, array( 'cleanup_batch', 'autoload_toggle', 'table_op' ), true ) && ( ! ModuleAccess::allows( 'section', 'database.maintenance' ) || ! DatabaseRouting::maintenance( $wpdb ) ) ) {
			wp_send_json_error( array( 'message' => __( 'Database maintenance is unavailable.', 'site-internals' ) ), 403 );
			return;
		}

		require_once dirname( __DIR__ ) . '/Monitoring/class-phpstats.php';
		\UIBMS\WPInternals\Monitoring\PhpStats::exclude_current();

		switch ( $action ) {
			case 'browse_table':
				$table = (string) RequestInput::post( 'table', '' );
				$data  = DatabaseExplorer::browse_table(
					$wpdb,
					$table,
					array(
						'search' => (string) RequestInput::post( 'search', '' ),
						'col'    => (string) RequestInput::post( 'col', 'all' ),
						'limit'  => (int) RequestInput::post( 'limit', 10 ),
						'page'   => (int) RequestInput::post( 'page', 1 ),
						'sort'   => (string) RequestInput::post( 'sort', '' ),
						'dir'    => (string) RequestInput::post( 'dir', 'asc' ),
					)
				);
				if ( null === $data ) {
					wp_send_json_error( array( 'message' => __( 'Unable to read this table.', 'site-internals' ) ), 400 );
					return;
				}
				wp_send_json_success( $data );
				return;

			case 'table_op':
				$table     = (string) RequestInput::post( 'table', '' );
				$op        = (string) RequestInput::post( 'op', '' );
				$confirmed = '1' === (string) RequestInput::post( 'confirmed', '' );
				$result    = DatabaseExplorer::table_operation( $wpdb, $table, $op, $confirmed );
				if ( empty( $result['ok'] ) ) {
					wp_send_json_error( $result, 400 );
					return;
				}
				$result['history'] = DatabaseExplorer::combined_history();
				wp_send_json_success( $result );
				return;

			case 'cleanup_batch':
				$op     = (string) RequestInput::post( 'op', '' );
				$keep   = (int) RequestInput::post( 'keep', 5 );
				$limit  = (int) RequestInput::post( 'limit', 50 );
				$result = DatabaseExplorer::cleanup_batch( $wpdb, $op, $keep, $limit );
				if ( empty( $result['ok'] ) ) {
					wp_send_json_error( $result, 400 );
					return;
				}
				$result['history'] = DatabaseExplorer::combined_history();
				wp_send_json_success( $result );
				return;

			case 'autoload_list':
				$data = DatabaseExplorer::autoload_options(
					$wpdb,
					array(
						'search' => (string) RequestInput::post( 'search', '' ),
						'filter' => (string) RequestInput::post( 'filter', 'all' ),
						'sort'   => (string) RequestInput::post( 'sort', 'size' ),
						'limit'  => (int) RequestInput::post( 'limit', 60 ),
					)
				);
				wp_send_json_success( $data );
				return;

			case 'autoload_toggle':
				$id     = (int) RequestInput::post( 'option_id', 0 );
				$dir    = (string) RequestInput::post( 'direction', '' );
				$result = DatabaseExplorer::toggle_autoload( $wpdb, $id, $dir );
				if ( empty( $result['ok'] ) ) {
					wp_send_json_error( $result, 400 );
					return;
				}
				$result['counts']  = DatabaseExplorer::exact_counts( $wpdb, 5 );
				$result['history'] = DatabaseExplorer::combined_history();
				wp_send_json_success( $result );
				return;

			case 'refresh_state':
				$keep = (int) RequestInput::post( 'keep', 5 );
				wp_send_json_success(
					array(
						'counts'  => DatabaseExplorer::exact_counts( $wpdb, $keep ),
						'tables'  => DatabaseExplorer::tables( $wpdb ),
						'history' => DatabaseExplorer::combined_history(),
					)
				);
				return;

			case 'export_report':
				wp_send_json_success(
					array(
						'generated_at' => gmdate( 'c' ),
						'site'         => home_url( '/' ),
						'snapshot'     => DatabaseExplorer::server_snapshot( $wpdb ),
						'tables'       => DatabaseExplorer::tables( $wpdb ),
						'counts'       => DatabaseExplorer::exact_counts( $wpdb, 5 ),
						'history'      => DatabaseExplorer::combined_history(),
					)
				);
				return;

			default:
				wp_send_json_error( array( 'message' => __( 'Unknown database action.', 'site-internals' ) ), 400 );
				return;
		}
	}
}
