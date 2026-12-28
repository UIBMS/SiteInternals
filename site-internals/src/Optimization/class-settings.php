<?php
/**
 * Settings definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Optimization;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Small, site-local configuration. No content, source, cache or server writes. */
final class Settings {


	/**
	 * Bypass.
	 *
	 * @return bool
	 */
	public static function bypass(): bool {
		return defined( 'UIBMS_WPI_OPTIMIZATION_BYPASS' ) && UIBMS_WPI_OPTIMIZATION_BYPASS;
	}

	/**
	 * Context.
	 *
	 * @return string
	 */
	public static function context(): string {
		$plugins = (array) get_option( 'active_plugins', array() );
		sort( $plugins, SORT_STRING );
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- Preserve the existing persisted configuration fingerprint byte format; only hashes are stored, not unserialized executable objects.
		return hash( 'sha256', serialize( array( get_bloginfo( 'version' ), get_option( 'stylesheet' ), get_option( 'template' ), $plugins, home_url( '/' ) ) ) );
	}

	/**
	 * Page.
	 *
	 * @param int $id Id.
	 * @return \WP_Post|null
	 */
	public static function page( int $id ): ?\WP_Post {
		if ( $id < 1 ) {
			return null;
		}
		$post = get_post( $id );
		if ( ! $post instanceof \WP_Post || ! in_array( $post->post_type, array_diff( array_values( get_post_types( array( 'public' => true ), 'names' ) ), array( 'attachment' ) ), true ) || 'publish' !== $post->post_status || '' !== $post->post_password ) {
			return null;
		}
		// Never allow known transactional pages even when selected as ordinary pages.
		if ( function_exists( 'WC' ) ) {
			foreach ( array( 'woocommerce_cart_page_id', 'woocommerce_checkout_page_id', 'woocommerce_myaccount_page_id' ) as $key ) {
				if ( (int) get_option( $key, 0 ) === $id ) {
					return null;
				}
			}
		}
		return $post;
	}
}
