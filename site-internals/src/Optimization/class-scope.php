<?php
/**
 * Scope definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Optimization;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
require_once __DIR__ . '/class-settings.php';
require_once dirname( __DIR__ ) . '/Support/class-requestinput.php';
use UIBMS\WPInternals\Support\RequestInput;

/** Bounded, explicitly chosen public scope. Old page grants keep their original boundary. */
final class Scope {

	/** Stored policy field, not a WP_Query argument. */
	private const EXCLUDED_IDS = 'exclude';

	/**
	 * Types.
	 *
	 * @return array
	 */
	public static function types(): array {
		return array_diff( array_values( get_post_types( array( 'public' => true ), 'names' ) ), array( 'attachment' ) );
	}
	/**
	 * Ids.
	 *
	 * @param string $raw Raw.
	 * @return array|null
	 */
	public static function ids( string $raw ): ?array {
		if ( '' === $raw ) {
			return array();
		}
		if ( ! preg_match( '/\A[1-9][0-9]{0,9}(?:,[1-9][0-9]{0,9}){0,19}\z/D', $raw ) ) {
			return null;
		}
		return array_values( array_unique( array_map( 'intval', explode( ',', $raw ) ) ) );
	}
	/**
	 * Validate.
	 *
	 * @param string $scope Scope.
	 * @param string $included Included.
	 * @param string $exclude Exclude.
	 * @param bool   $check Check.
	 * @return array|null
	 */
	public static function validate( string $scope, string $included, string $exclude, bool $check = false ): ?array {
		if ( ! in_array( $scope, array( 'global', 'home', 'archives', 'selected' ), true ) && ! preg_match( '/\Acategory:[1-9][0-9]{0,9}\z/D', $scope ) && ! ( strpos( $scope, 'type:' ) === 0 && in_array( substr( $scope, 5 ), self::types(), true ) ) ) {
			return null;
		}
		$ids    = self::ids( $included );
		$except = self::ids( $exclude );
		if ( null === $ids || null === $except || ( 'selected' === $scope && ! $ids ) || ( 'selected' !== $scope && $ids ) ) {
			return null;
		}
		if ( $check && strpos( $scope, 'category:' ) === 0 && ! term_exists( (int) substr( $scope, 9 ), 'category' ) ) {
			return null;
		}
		if ( $check ) {
			foreach ( array_merge( $ids, $except ) as $id ) {
				if ( Settings::page( $id ) === null ) {
					return null;
				}
			}
		}
		return self::definition( $scope, implode( ',', $ids ), implode( ',', $except ) );
	}
	/**
	 * Construct the stored policy shape, also used for unselected form defaults.
	 * These are policy fields, not query arguments. Validation remains separate.
	 *
	 * @param string $mode Mode.
	 * @param string $included Included IDs.
	 * @param string $excluded Excluded IDs.
	 * @return array
	 */
	public static function definition( string $mode, string $included = '', string $excluded = '' ): array {
		return array(
			'mode'             => $mode,
			'include'          => $included,
			self::EXCLUDED_IDS => $excluded,
		);
	}
	/**
	 * Valid.
	 *
	 * @param array $config Config.
	 * @return bool
	 */
	public static function valid( array $config ): bool {
		if ( ! isset( $config['scope'] ) ) {
			return false;
		}
		$s = $config['scope'];
		return is_array( $s ) && is_string( $s['mode'] ?? null ) && is_string( $s['include'] ?? null ) && is_string( $s[ self::EXCLUDED_IDS ] ?? null ) && self::validate( $s['mode'], $s['include'], $s[ self::EXCLUDED_IDS ] ) === $s;
	}
	/**
	 * Accept plain post/page permalinks and a small set of campaign parameters.
	 * Unknown, repeated and action-bearing keys keep native WordPress behavior.
	 */
	private static function eligible_query(): bool {
		$query = RequestInput::scope_query();
		if ( '' === $query ) {
			return true;
		}
		if ( null === $query ) {
			return false;
		}
		$seen = array();
		foreach ( explode( '&', $query ) as $pair ) {
			$parts = explode( '=', $pair, 2 );
			$key   = $parts[0];
			if ( isset( $seen[ $key ] ) || '' === ( $parts[1] ?? '' ) || strlen( $parts[1] ) > 512 ) {
				return false;
			}
			$seen[ $key ] = true;
			if ( in_array( $key, array( 'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'utm_id', 'gclid', 'fbclid', 'msclkid' ), true ) ) {
				continue;
			}
			if ( ! ( ( 'p' === $key && is_singular( 'post' ) ) || ( 'page_id' === $key && is_page() ) ) ||
				(string) get_queried_object_id() !== $parts[1] ) {
				return false;
			}
		}
		return true;
	}

	/** Resolve only the page backing the main listing, never a taxonomy or product ID. */
	private static function content_id(): int {
		if ( is_singular() ) {
			return (int) get_queried_object_id();
		}
		if ( is_home() && 'page' === get_option( 'show_on_front' ) ) {
			$id = (int) get_option( 'page_for_posts' );
		} elseif ( is_post_type_archive( 'product' ) && function_exists( 'is_shop' ) && function_exists( 'wc_get_page_id' ) && is_shop() ) {
			$id = (int) wc_get_page_id( 'shop' );
		} else {
			return 0;
		}
		$page = Settings::page( $id );
		return $page && 'page' === $page->post_type ? $id : 0;
	}

	/**
	 * Request.
	 *
	 * @return bool
	 */
	public static function request(): bool {
		if ( is_admin() || is_user_logged_in() || is_multisite() || is_feed() || is_embed() || is_preview() || is_customize_preview() || is_404() || is_search() ||
			( defined( 'REST_REQUEST' ) && REST_REQUEST ) || wp_doing_ajax() || wp_doing_cron() || Settings::bypass() || RequestInput::server( 'REQUEST_METHOD', '' ) !== 'GET' || ! self::eligible_query() ) {
			return false;
		}
		foreach ( array( 'is_cart', 'is_checkout', 'is_account_page' ) as $check ) {
			if ( function_exists( $check ) && $check() ) {
				return false;
			}
		}
		if ( is_singular() && Settings::page( (int) get_queried_object_id() ) === null ) {
			return false;
		}
		return is_singular() || is_home() || is_front_page() || is_archive();
	}
	/**
	 * Matches.
	 *
	 * @param array $config Config.
	 * @return bool
	 */
	public static function matches( array $config ): bool {
		if ( ! isset( $config['scope'] ) ) {
			$id   = (int) get_queried_object_id();
			$post = Settings::page( $id );
			return '' === RequestInput::scope_query() && is_page() && $id === $config['page'] && null !== $post && $post->post_modified_gmt === $config['modified'];
		}
		if ( ! self::valid( $config ) ) {
			return false;
		}
		$s  = $config['scope'];
		$id = self::content_id();
		if ( $id && in_array( $id, self::ids( $s[ self::EXCLUDED_IDS ] ), true ) ) {
			return false;
		}
		switch ( $s['mode'] ) {
			case 'global':
				return true;
			case 'home':
				return is_front_page();
			case 'archives':
				return is_archive() || is_home();
			case 'selected':
				return $id && in_array( $id, self::ids( $s['include'] ), true );
			default:
				if ( strpos( $s['mode'], 'category:' ) === 0 ) {
					$term = (int) substr( $s['mode'], 9 );
					return is_category( $term ) || ( is_singular( 'post' ) && in_category( $term, $id ) ); }
				return is_singular( substr( $s['mode'], 5 ) ) || is_post_type_archive( substr( $s['mode'], 5 ) );
		}
	}
}
