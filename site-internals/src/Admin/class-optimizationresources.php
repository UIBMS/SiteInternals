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
use UIBMS\WPInternals\Optimization\Scope;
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

	/** Named listings that have a WordPress page ID in Scope::content_id(). */
	private static function listings(): array {
		return array(
			'blog' => 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_for_posts' ) : 0,
			'shop' => function_exists( 'wc_get_page_id' ) ? max( 0, (int) wc_get_page_id( 'shop' ) ) : 0,
		);
	}

	/**
	 * Scopes where an existing exclusion applies. Other saved IDs remain removable.
	 *
	 * @param \WP_Post $post Eligible published content.
	 */
	public static function modes( \WP_Post $post ): array {
		$listing = self::listings();
		$modes   = array( 'global' );
		if ( in_array( (int) $post->ID, $listing, true ) ) {
			$modes[] = 'archives';
			if ( (int) $post->ID === $listing['shop'] ) {
				$modes[] = 'type:product';
			}
		} else {
			$modes[] = 'type:' . $post->post_type;
		}
		if ( 'page' === get_option( 'show_on_front' ) && (int) get_option( 'page_on_front' ) === (int) $post->ID ) {
			$modes[] = 'home';
		}
		if ( 'post' === $post->post_type ) {
			foreach ( get_the_category( $post->ID ) as $term ) {
				$modes[] = 'category:' . $term->term_id;
			}
		}
		return $modes;
	}

	/**
	 * Restrict results before pagination. An empty post__in would match everything.
	 *
	 * @param string $mode Validated frontend mode.
	 */
	private static function constraints( string $mode ): array {
		if ( 'home' === $mode ) {
			$front = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : 0;
			return array(
				'post_type' => 'page',
				'post__in'  => array( $front ),
			);
		}
		if ( 'archives' === $mode ) {
			return array(
				'post_type' => 'page',
				'post__in'  => array_values( self::listings() ),
			);
		}
		if ( 0 === strpos( $mode, 'category:' ) ) {
			return array(
				'post_type'    => 'post',
				'category__in' => array( (int) substr( $mode, 9 ) ),
			);
		}
		if ( 0 === strpos( $mode, 'type:' ) ) {
			return array( 'post_type' => substr( $mode, 5 ) );
		}
		return array();
	}

	/**
	 * Pages.
	 *
	 * @param string $search Search.
	 * @param int    $offset Result offset.
	 * @param bool   $more Whether another batch exists.
	 * @param string $mode Validated scope for exclusion choices.
	 * @return array
	 */
	public static function pages( string $search = '', int $offset = 0, bool &$more = false, string $mode = 'global' ): array {
		// The picker advances by 50 raw results. Look past at most two listing
		// pages to decide whether another eligible page exists without a NOT IN.
		$listings = 'type:page' === $mode ? array_values( array_unique( array_filter( self::listings() ) ) ) : array();
		$posts    = get_posts(
			self::constraints( $mode ) + array(
				'post_type'              => Scope::types(),
				'post_status'            => 'publish',
				'has_password'           => false,
				'numberposts'            => 51 + count( $listings ),
				'offset'                 => $offset,
				's'                      => $search,
				'orderby'                => array(
					'title' => 'ASC',
					'ID'    => 'ASC',
				),
				'order'                  => 'ASC',
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => true,
			)
		);
		$more     = false;
		foreach ( array_slice( $posts, 50 ) as $candidate ) {
			if ( ! in_array( (int) $candidate->ID, $listings, true ) ) {
				$more = true;
				break;
			}
		}
		$posts = array_slice( $posts, 0, 50 );
		// The product archive is addressable by its Shop page, not a product ID.
		if ( 'type:product' === $mode && 0 === $offset ) {
			$shop = Settings::page( self::listings()['shop'] );
			if ( $shop && 'page' === $shop->post_type && ( '' === $search || false !== stripos( $shop->post_title, $search ) ) ) {
				array_unshift( $posts, $shop );
			}
		}
		$rows = array();
		foreach ( $posts as $post ) {
			if ( ! in_array( (int) $post->ID, $listings, true ) && Settings::page( (int) $post->ID ) !== null ) {
				$rows[] = array(
					'value' => (string) $post->ID,
					'modes' => self::modes( $post ),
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
			$mode = RequestInput::post( 'scope', 'global' );
			if ( ! is_string( $mode ) || null === Scope::validate( $mode, '', '', true ) ) {
				wp_send_json_error( array(), 400 );
				return;
			}
			$rows = self::pages( $search, (int) $offset, $more, $mode );
			wp_send_json_success(
				array(
					'rows' => $rows,
					'more' => $more,
				)
			);
		} else {
			wp_send_json_error( array(), 400 );
		}
	}
}
