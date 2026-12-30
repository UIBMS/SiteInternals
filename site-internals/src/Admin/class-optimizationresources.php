<?php
/**
 * Optimization resources definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
require_once dirname( __DIR__ ) . '/Optimization/class-settings.php';
require_once dirname( __DIR__ ) . '/Optimization/class-scope.php';
require_once dirname( __DIR__ ) . '/Support/class-requestinput.php';
use UIBMS\WPInternals\Optimization\Settings;
use UIBMS\WPInternals\Support\RequestInput;

/** Authorized, bounded published-content lookup for the Core scope picker. */
final class OptimizationResources {

	/**
	 * Permitted.
	 *
	 * @return bool
	 */
	public static function permitted(): bool {
		return current_user_can( 'manage_options' ) && current_user_can( 'view_site_health_checks' ) && ! is_multisite();
	}

	/**
	 * Pages.
	 *
	 * @param string $search Search.
	 * @param int    $offset Result offset.
	 * @param bool   $more Whether another batch exists.
	 * @return array
	 */
	public static function pages( string $search = '', int $offset = 0, bool &$more = false ): array {
		$posts = get_posts(
			array(
				'post_type'              => \UIBMS\WPInternals\Optimization\Scope::types(),
				'post_status'            => 'publish',
				'has_password'           => false,
				'numberposts'            => 51,
				'offset'                 => $offset,
				's'                      => $search,
				'orderby'                => array( 'title' => 'ASC', 'ID' => 'ASC' ),
				'order'                  => 'ASC',
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);
		$more = count( $posts ) > 50;
		$posts = array_slice( $posts, 0, 50 );
		$rows  = array();
		foreach ( $posts as $post ) {
			if ( Settings::page( (int) $post->ID ) !== null ) {
				$rows[] = array(
					'value' => (string) $post->ID,
					'group' => get_post_type_object( $post->post_type )->labels->name,
					'label' => ( $post->post_title ? $post->post_title : sprintf(
					/* translators: WordPress post ID of a published item without a title. */
						__( 'Content %d', 'site-internals' ),
						$post->ID
					) ) . ' — ' . get_post_type_object( $post->post_type )->labels->singular_name,
				);
			}
		}
		return $rows;
	}

	/**
	 * Handle.
	 */
	public static function handle(): void {
		if ( ! self::permitted() ) {
			wp_send_json_error( array( 'message' => __( 'Access restricted.', 'site-internals' ) ), 403 );
			return;}
		if ( ! RequestInput::check_post_nonce( 'wpi_opt_resources', 'wpi_opt_resource_nonce' ) ) {
			return;
		}
		$kind = RequestInput::post( 'kind', '' );
		if ( 'pages' === $kind ) {
			$search = RequestInput::post( 'search', '' );
			if ( ! is_string( $search ) || strlen( $search ) > 100 ) {
				wp_send_json_error( array(), 400 );
				return;}
			$offset = RequestInput::post( 'offset', '' );
			if ( '' === $offset ) {
				wp_send_json_success( self::pages( $search ) );
				return;
			}
			if ( ! is_string( $offset ) || ! preg_match( '/\A[0-9]{1,9}\z/D', $offset ) ) {
				wp_send_json_error( array(), 400 );
				return;
			}
			$more = false;
			$rows = self::pages( $search, (int) $offset, $more );
			wp_send_json_success( array( 'rows' => $rows, 'more' => $more ) );
		} else {
			wp_send_json_error( array(), 400 );
		}
	}
}
