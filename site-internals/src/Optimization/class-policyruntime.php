<?php
/**
 * Policy runtime definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Optimization;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
require_once __DIR__ . '/class-policysettings.php';
require_once dirname( __DIR__ ) . '/Support/class-requestinput.php';
use UIBMS\WPInternals\Support\RequestInput;

/** Request-scoped native policies. No generated assets, content deletion by this class, or replay engine. */
final class PolicyRuntime {

	/**
	 * Core.
	 *
	 * @var mixed
	 */
	private static $core = array();

	/**
	 * Register.
	 */
	public static function register(): void {
		add_action( 'init', array( self::class, 'editor_policies' ), PHP_INT_MAX );
		add_action( 'template_redirect', array( self::class, 'frontend' ), PHP_INT_MAX - 1 );
		add_action( 'current_screen', array( self::class, 'admin_screen' ), PHP_INT_MAX );
	}

	/**
	 * Core rules.
	 *
	 * @return array
	 */
	private static function core_rules(): array {
		$config = PolicySettings::read()['core'];
		return PolicySettings::context_valid( $config ) ? $config['rules'] : array();
	}

	/**
	 * Ordinary post.
	 *
	 * @param mixed $post Post.
	 * @return bool
	 */
	private static function ordinary_post( $post ): bool {
		if ( ! $post instanceof \WP_Post || ! in_array( $post->post_type, array( 'post', 'page' ), true ) || ! current_user_can( 'edit_post', $post->ID ) ) {
			return false;
		}
		if ( 'page' === $post->post_type && function_exists( 'WC' ) ) {
			foreach ( array( 'woocommerce_cart_page_id', 'woocommerce_checkout_page_id', 'woocommerce_myaccount_page_id' ) as $key ) {
				if ( (int) get_option( $key, 0 ) === (int) $post->ID ) {
					return false;
				}
			}
		}
		return true;
	}

	/**
	 * Editor policies.
	 */
	public static function editor_policies(): void {
		if ( ! is_user_logged_in() || wp_doing_cron() || Settings::bypass() || is_multisite() ) {
			return;
		}
		$rules = self::core_rules();
		if ( isset( $rules['revisions'] ) && defined( 'WP_POST_REVISIONS' ) && WP_POST_REVISIONS === true && ! has_filter( 'wp_revisions_to_keep' ) && ! has_filter( 'wp_post_revisions_to_keep' ) && ! has_filter( 'wp_page_revisions_to_keep' ) ) {
			$limit = (int) $rules['revisions'];
			// Native WordPress MAY prune older revisions on later edits. Owner must explicitly acknowledge this before saving.
			add_filter(
				'wp_revisions_to_keep',
				static function ( $keep, $post ) use ( $limit ) {
					if ( -1 !== $keep || ! self::ordinary_post( $post ) || has_filter( 'wp_' . $post->post_type . '_revisions_to_keep' ) ) {
						return $keep;
					}
					return $limit;
				},
				10,
				2
			);
		}
		if ( isset( $rules['autosave'] ) ) {
			$interval = (int) $rules['autosave'];
			add_filter(
				'block_editor_settings_all',
				static function ( $settings, $context ) use ( $interval ) {
					if ( ! is_array( $settings ) || ! is_object( $context ) || ! self::ordinary_post( $context->post ?? null ) || ! isset( $settings['autosaveInterval'] ) ) {
						return $settings;
					}
					if ( 60 !== (int) $settings['autosaveInterval'] ) {
						return $settings;
					}
					$settings['autosaveInterval'] = $interval;
					return $settings;
				},
				PHP_INT_MAX,
				2
			);
		}
	}

	/**
	 * Admin screen.
	 *
	 * @param mixed $screen Screen.
	 */
	public static function admin_screen( $screen ): void {
		// Never slow editor locking, checkout, plugin management or other authenticated workflows.
		if ( ! is_object( $screen ) || ( $screen->id ?? '' ) !== 'dashboard' || is_network_admin() || is_user_admin() ) {
			return;
		}
		$rules = self::core_rules();
		if ( isset( $rules['heartbeat_admin'] ) ) {
			self::heartbeat( (int) $rules['heartbeat_admin'] );
		}
	}

	/**
	 * Heartbeat.
	 *
	 * @param int $interval Interval.
	 */
	private static function heartbeat( int $interval ): void {
		// Core registers wp_heartbeat_settings for nonce and AJAX URL even without an interval.
		add_filter(
			'heartbeat_settings',
			static function ( $settings ) use ( $interval ) {
				if ( ! is_array( $settings ) || isset( $settings['interval'] ) ) {
					return $settings;
				}
				$settings['interval'] = $interval;
				return $settings;
			},
			PHP_INT_MAX
		);

		// An early script registry can localize Heartbeat before the screen/query is known.
		// Attach to the existing handle only. Never enqueue it or replace a custom interval.
		global $wp_scripts;
		if ( $wp_scripts instanceof \WP_Scripts && $wp_scripts->get_data( 'heartbeat', 'data' )
			&& ! in_array( 'heartbeat', $wp_scripts->done, true ) ) {
			wp_add_inline_script(
				'heartbeat',
				'if (window.heartbeatSettings && typeof window.heartbeatSettings.interval === "undefined") { window.heartbeatSettings.interval = ' . (int) $interval . '; }',
				'before'
			);
		}
	}

	/**
	 * Public page.
	 *
	 * @return bool
	 */
	private static function public_page(): bool {
		return Scope::request();
	}

	/**
	 * Remove native.
	 *
	 * @param string $hook Hook.
	 * @param string $name Name.
	 */
	private static function remove_native( string $hook, string $name ): void {
		$priority = has_action( $hook, $name );
		if ( false !== $priority ) {
			remove_action( $hook, $name, $priority );
		}
	}

	/**
	 * Frontend.
	 */
	public static function frontend(): void {
		if ( ! self::public_page() ) {
			return;
		}
		$config = PolicySettings::read()['core'];
		if ( ! $config['rules'] || ! PolicySettings::page_valid( $config ) || ! Scope::matches( $config ) ) {
			return;
		}
		self::$core = $config['rules'];
		$r          = self::$core;
		$post       = get_queried_object();
		$content    = $post instanceof \WP_Post ? $post->post_content : '';
		if ( isset( $r['emoji'] ) ) {
			self::remove_native( 'wp_head', 'print_emoji_detection_script' );
			self::remove_native( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
			self::remove_native( 'wp_print_styles', 'print_emoji_styles' );
		}
		if ( isset( $r['embeds'] ) && ( ! is_singular() || has_block( 'core/embed', $content ) || stripos( $content, '[embed' ) !== false || stripos( $content, 'iframe' ) !== false || stripos( $content, 'wp-embedded-content' ) !== false ) ) {
			unset( self::$core['embeds'] );
		}
		if ( isset( $r['blocks'] ) && function_exists( 'wp_should_load_separate_core_block_assets' ) && ! has_filter( 'should_load_separate_core_block_assets' ) && ! has_filter( 'should_load_block_assets_on_demand' ) ) {
			add_filter( 'should_load_separate_core_block_assets', '__return_true' );
		}
		// Never remove theme.json or block theme/global editor styles. The selected classic page must have no blocks.
		if ( isset( $r['global_styles'] ) && is_singular() && function_exists( 'wp_theme_has_theme_json' ) && ! wp_is_block_theme() && ! wp_theme_has_theme_json() && ! has_blocks( $content ) ) {
			self::remove_native( 'wp_enqueue_scripts', 'wp_enqueue_global_styles' );
			self::remove_native( 'wp_footer', 'wp_enqueue_global_styles' );
		}
		if ( isset( $r['heartbeat_front'] ) ) {
			self::heartbeat( (int) $r['heartbeat_front'] );
		}
		if ( array_intersect( array( 'embeds', 'dashicons', 'migrate' ), array_keys( self::$core ) ) ) {
			add_action( 'wp_enqueue_scripts', array( self::class, 'assets' ), PHP_INT_MAX );
			add_action( 'wp_print_scripts', array( self::class, 'assets' ), PHP_INT_MAX );
			add_action( 'wp_print_styles', array( self::class, 'assets' ), PHP_INT_MAX );
			add_action( 'wp_print_footer_scripts', array( self::class, 'assets' ), 0 );
		}
	}

	/**
	 * Registry.
	 *
	 * @param mixed $registry Registry.
	 * @return bool
	 */
	private static function registry( $registry ): bool {
		return is_object( $registry ) && is_array( $registry->registered ?? null ) && is_array( $registry->queue ?? null ) && count( $registry->registered ) <= 600 && count( $registry->queue ) <= 160;
	}

	/**
	 * Dependent.
	 *
	 * @param mixed  $registry Registry.
	 * @param string $handle Handle.
	 * @param string $except Except.
	 * @return bool
	 */
	private static function dependent( $registry, string $handle, string $except = '' ): bool {
		if ( ! self::registry( $registry ) ) {
			return true;
		}
		foreach ( $registry->registered as $name => $item ) {
			if ( $name !== $except && in_array( $handle, (array) ( $item->deps ?? array() ), true ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Follow active style chains, including indirect dependencies and pending output.
	 * Registration alone is not evidence that a style will be printed.
	 *
	 * @param object $registry Validated WordPress style registry.
	 * @param string $handle   Style being considered for removal.
	 */
	private static function style_required( $registry, string $handle ): bool {
		$pending = array_merge( $registry->queue, $registry->to_do ?? array() );
		$seen    = array();
		$budget  = 4096;
		while ( $pending ) {
			$name = array_pop( $pending );
			--$budget;
			if ( $budget < 0 || ! is_string( $name ) ) {
				return true;
			}
			$name = explode( '?', $name, 2 )[0];
			if ( isset( $seen[ $name ] ) || $name === $handle ) {
				continue;
			}
			$seen[ $name ] = true;
			foreach ( (array) ( $registry->registered[ $name ]->deps ?? array() ) as $dep ) {
				if ( ! is_string( $dep ) || explode( '?', $dep, 2 )[0] === $handle || count( $pending ) >= $budget ) {
					return true;
				}
				$pending[] = $dep;
			}
		}
		return false;
	}

	/**
	 * Core dequeue.
	 *
	 * @param mixed  $registry Registry.
	 * @param string $handle Handle.
	 * @param bool   $style Style.
	 */
	private static function core_dequeue( $registry, string $handle, bool $style ): void {
		if ( ! self::registry( $registry ) || ! in_array( $handle, $registry->queue, true ) || in_array( $handle, (array) $registry->done, true ) ) {
			return;
		}
		if ( $style ? self::style_required( $registry, $handle ) : self::dependent( $registry, $handle ) ) {
			return;
		}
		$item = $registry->registered[ $handle ] ?? null;
		if ( ! $item || ! empty( $item->extra['before'] ) || ! empty( $item->extra['after'] ) || ! empty( $item->extra['data'] ) ) {
			return;
		}
		if ( $style ) {
			wp_dequeue_style( $handle );
		} else {
			wp_dequeue_script( $handle );
		}
	}

	/**
	 * Assets.
	 */
	public static function assets(): void {
		global $wp_scripts, $wp_styles;
		if ( isset( self::$core['embeds'] ) ) {
			self::core_dequeue( $wp_scripts, 'wp-embed', false );
		}
		if ( isset( self::$core['dashicons'] ) ) {
			self::core_dequeue( $wp_styles, 'dashicons', true );
		}
		if ( isset( self::$core['migrate'] ) && self::registry( $wp_scripts ) && ! in_array( 'jquery-migrate', $wp_scripts->queue, true ) && ! in_array( 'jquery-migrate', (array) $wp_scripts->done, true ) && ! self::dependent( $wp_scripts, 'jquery-migrate', 'jquery' ) ) {
			$jquery = $wp_scripts->registered['jquery'] ?? null;
			if ( $jquery && array( 'jquery-core', 'jquery-migrate' ) === $jquery->deps && ! in_array( 'jquery', (array) $wp_scripts->done, true ) ) {
				$jquery->deps = array( 'jquery-core' );
			}
		}
	}
}
