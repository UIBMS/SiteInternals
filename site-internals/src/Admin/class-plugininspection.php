<?php
/**
 * Plugin inspection definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

use UIBMS\WPInternals\Diagnostics\LocalStreams;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once dirname( __DIR__ ) . '/Diagnostics/class-localstreams.php';
require_once __DIR__ . '/class-pluginquality.php';
require_once dirname( __DIR__ ) . '/Support/class-requestinput.php';
require_once dirname( __DIR__ ) . '/Diagnostics/class-componentaccess.php';
require_once dirname( __DIR__ ) . '/Inspector/class-inspectioncontroller.php';
require_once dirname( __DIR__ ) . '/Inspector/class-progressiveinspectioncontroller.php';

use UIBMS\WPInternals\Diagnostics\ComponentAccess;
use UIBMS\WPInternals\Support\RequestInput;
use UIBMS\WPInternals\Support\InspectionPagination;
use UIBMS\WPInternals\Inspector\InspectionController;
use UIBMS\WPInternals\Inspector\InspectionTarget;
use UIBMS\WPInternals\Inspector\ProgressiveInspectionController;
use UIBMS\WPInternals\Inspector\ProgressivePortableWorker;
use UIBMS\WPInternals\Inspector\ParallelInspectionStore;
use UIBMS\WPInternals\Inspector\InspectionStorageFailure;
require_once dirname( __DIR__ ) . '/Inspector/class-parallelinspectionstore.php';

/** Separate JSON endpoint; no maintenance mutation, page redesign or UI injection. */
final class PluginInspection {

	/**
	 * Nonce.
	 *
	 * @param string $op Op.
	 * @param string $file File.
	 * @param string $version Version.
	 * @param string $profile Profile.
	 * @param string $token Token.
	 * @return string
	 */
	public static function nonce( string $op, string $file, string $version, string $profile, string $token = '' ): string {
		return 'wpi_plugin_inspect_' . hash( 'sha256', implode( "\n", array( $op, $file, $version, $profile, $token ) ) );}

	/**
	 * Authenticated attachment, never a public filesystem URL.
	 *
	 * @param string $file File.
	 * @param string $version Version.
	 * @param string $token Token.
	 */
	private static function download( string $file, string $version, string $token ): void {
		global $wpdb;
		$stream = null;
		try {
			$store  = new ParallelInspectionStore( $wpdb, $file );
			$result = $store->exclusive(
				function () use ( $store, $file, $version, $token, &$stream ) {
					$job = $store->saved_report( $file, $version, (int) get_current_blog_id(), $token );
					if ( ! $job || ! is_array( InspectionTarget::resolve( $file, $version ) ) ) {
						return 'expired';
					}
					$stream = $store->download_report( $job );
					return 'ready';
				}
			);
			if ( 'ready' !== $result || ! is_array( $stream ) ) {
				wp_send_json_error( array( 'code' => $result ), 409 );
				return;}
		} catch ( \Throwable $e ) {
			if ( is_resource( $stream['handle'] ?? null ) ) {
				LocalStreams::close( $stream['handle'] );
			}
			wp_send_json_error( array( 'code' => $e instanceof InspectionStorageFailure ? $e->reason() : 'inspection_internal' ), 503 );
			return;
		}
		// Fixed safe filename; the plugin identity/version are validated by the request and do not enter headers.
		header( 'Content-Type: application/x-ndjson; charset=UTF-8' );
		header( 'Content-Disposition: attachment; filename="' . ( ! empty( $stream['partial'] ) ? 'plugin-inspection-partial.jsonl' : 'plugin-inspection.jsonl' ) . '"' );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Content-Length: ' . (string) $stream['bytes'] );
		$left   = $stream['bytes'];
		$handle = $stream['handle'];
		try {
			// Stream only committed NDJSON bytes. Never apply HTML escaping to an attachment.
			$output = new \SplFileObject( 'php://output', 'wb' );
			while ( $left > 0 && ! connection_aborted() ) {
				$chunk = LocalStreams::read( $handle, min( $left, 65536 ) );
				if ( ! is_string( $chunk ) || '' === $chunk ) {
					break;
				}
				$left -= strlen( $chunk );
				while ( '' !== $chunk ) {
					$written = $output->fwrite( $chunk );
					if ( ! $written ) {
						break 2;
					}
					$chunk = substr( $chunk, $written );
				}
			}
		} finally {
			LocalStreams::close( $handle );
		}
		exit;
	}

	/**
	 * Bind the precise finding location to this user, site, plugin and inspection.
	 *
	 * @param string $file    Installed plugin entry file.
	 * @param string $version Inspected plugin version.
	 * @param string $token   Inspection identifier.
	 * @param string $path    Relative source path.
	 * @param int    $line    One-based finding line.
	 * @return string Nonce action for this excerpt.
	 */
	private static function source_action( string $file, string $version, string $token, string $path, int $line ): string {
		return self::nonce( 'source', $file, $version, 'native', $token ) . ':' . get_current_blog_id() . ':' . $path . ':' . $line;
	}

	/**
	 * Send a bounded read-only excerpt after checking permission and the finding nonce.
	 *
	 * @param string $file    Installed plugin entry file.
	 * @param string $version Inspected plugin version.
	 * @param string $token   Inspection identifier.
	 * @param string $nonce   Nonce bound to this file and line.
	 */
	private static function source( string $file, string $version, string $token, string $nonce ): void {
		$path = RequestInput::post( 'wpi_source_path', '' );
		$line = RequestInput::post( 'wpi_source_line', '' );
		if ( ! current_user_can( 'edit_plugins' ) || ! is_string( $path ) || ! is_string( $line ) ||
			! preg_match( '/^[1-9][0-9]{0,7}$/D', $line ) || ! wp_verify_nonce( $nonce, self::source_action( $file, $version, $token, $path, (int) $line ) ) ) {
			wp_send_json_error( array( 'code' => 'restricted' ), 403 );
			return;
		}
		try {
			$target = InspectionTarget::resolve( $file, $version );
			$data   = $target ? ProgressivePortableWorker::excerpt( $target, $path, (int) $line ) : array();
		} catch ( \Throwable $error ) {
			$data = array();
		}
		if ( ! $data ) {
			wp_send_json_error( array( 'code' => 'unavailable' ), 404 );
			return;
		}
		wp_send_json_success( $data );
	}

	/**
	 * Handle.
	 */
	public static function handle(): void {
		nocache_headers();
		if ( ! ComponentAccess::allowed( 'components.plugins' ) || is_multisite() || get_current_user_id() < 1 ) {
			wp_send_json_error( array( 'code' => 'storage_permission' ), 403 );
			return;
		}
		if ( RequestInput::server( 'REQUEST_METHOD', '' ) !== 'POST' ) {
			wp_send_json_error( array( 'code' => 'method' ), 405 );
			return;
		}
		$op      = RequestInput::post( 'wpi_inspect_operation', '' );
		$file    = RequestInput::post( 'wpi_plugin_file', '' );
		$version = RequestInput::post( 'wpi_plugin_version', '' );
		$profile = RequestInput::post( 'wpi_inspect_profile', '' );
		$token   = RequestInput::post( 'wpi_inspect_token', '' );
		$nonce   = RequestInput::post( 'wpi_inspect_nonce', '' );
		foreach ( array( $op, $file, $version, $profile, $token, $nonce ) as $value ) {
			if ( ! is_string( $value ) ) {
				wp_send_json_error( array( 'code' => 'invalid' ), 400 );
				return;}
		}
		if ( 'source' === $op && 'native' === $profile && InspectionController::valid_request( 'page', $file, $version, $profile, $token ) ) {
			self::source( $file, $version, $token, $nonce );
			return;
		}
		if ( 'native' !== $profile || ! InspectionController::valid_request( $op, $file, $version, $profile, $token ) ) {
			wp_send_json_error( array( 'code' => 'invalid' ), 400 );
			return;
		}
		// Verify the exact operation, plugin, version, profile and token using POST only.
		if ( '' === $nonce || ! wp_verify_nonce( $nonce, self::nonce( $op, $file, $version, $profile, $token ) ) ) {
			wp_send_json_error( array( 'code' => 'nonce' ), 403 );
			return;
		}
		if ( 'download' === $op ) {
			self::download( $file, $version, $token );
			return;}
		// Unsupported hosting fails closed before storage or source resolution.
		$worker = new ProgressivePortableWorker();
		if ( ! in_array( $op, array( 'saved', 'page' ), true ) && ! $worker->available() ) {
			wp_send_json_error( array( 'code' => 'unavailable' ), 503 );
			return;}
		global $wpdb;
		try {
			$generation = RequestInput::post( 'wpi_inspect_generation', '0' );
			$page       = RequestInput::post( 'wpi_inspect_page', '1' );
			$size       = RequestInput::post( 'wpi_inspect_size', (string) InspectionPagination::DEFAULT_SIZE );
			$filter     = RequestInput::post( 'wpi_inspect_filter', 'all' );
			foreach ( array( $generation, $page, $size ) as $number ) {
				if ( ! is_string( $number ) || ! preg_match( '/\A[0-9]{1,14}\z/D', $number ) || ( (string) (int) $number !== $number ) ) {
					wp_send_json_error( array( 'code' => 'invalid' ), 400 );
					return;}
			}
			$cursor = RequestInput::post( 'wpi_inspect_cursor', '' );
			if ( ! is_string( $filter ) || ! is_string( $cursor ) || strlen( $cursor ) > 100 ) {
				wp_send_json_error( array( 'code' => 'invalid' ), 400 );
				return;}
			$controller = new ProgressiveInspectionController( new ParallelInspectionStore( $wpdb, $file ), $worker, array( InspectionTarget::class, 'resolve' ) );
			$result     = $controller->dispatch( (int) get_current_user_id(), (int) get_current_blog_id(), $op, $file, $version, $token, (int) $generation, $filter, (int) $page, (int) $size, $cursor );
		} catch ( InspectionStorageFailure $e ) {
			$result = array( 'code' => $e->reason() );} catch ( \Throwable $e ) {
			$result = array( 'code' => 'inspection_internal' );}
			$code = $result['code'];
			if ( isset( $result['report']['assessment'] ) ) {
				$result['report']['display'] = PluginQuality::fields( $result['report']['assessment'], $version );
			}
			// Keep access tokens outside saved findings and all report exports.
			if ( ! empty( $result['report']['findings'] ) && isset( $result['job']['token'] ) && current_user_can( 'edit_plugins' ) ) {
				foreach ( $result['report']['findings'] as $finding ) {
					$path = $finding['file'] ?? '';
					$line = (int) ( $finding['line'] ?? 0 );
					if ( $line > 0 && is_string( $path ) && '.php' === strtolower( substr( $path, -4 ) ) ) {
						$result['source_keys'][ $path . ':' . $line ] = wp_create_nonce( self::source_action( $file, $version, $result['job']['token'], $path, $line ) );
					}
				}
			}
			// The random lease token is server-created, so subsequent nonces must be issued here.
			if ( ( 'ready' === $code || 'incomplete' === $code ) && is_string( $result['job']['token'] ?? null ) ) {
				$job_token = $result['job']['token'];
				foreach ( array( 'advance', 'status', 'cancel', 'page', 'download' ) as $next ) {
					$result['nonces'][ $next ] = wp_create_nonce( self::nonce( $next, $file, $version, $profile, $job_token ) );
				}
			}
			if ( in_array( $code, array( 'ready', 'complete', 'incomplete', 'cancelled', 'preparing', 'running' ), true ) ) {
				wp_send_json_success( $result );
				return;}
			$status = in_array( $code, array( 'busy', 'stale', 'storage_session' ), true ) ? 409 : ( in_array( $code, array( 'unavailable', 'storage_retry', 'storage_report_io' ), true ) ? 503 : ( 'expired' === $code ? 410 : ( 'failed' === $code ? 422 : ( in_array( $code, array( 'restricted', 'storage_permission' ), true ) ? 403 : 500 ) ) ) );
			wp_send_json_error( $result, $status );
	}
}
