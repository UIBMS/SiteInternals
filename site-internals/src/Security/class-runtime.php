<?php
/**
 * Runtime definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Security;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
require_once __DIR__ . '/class-policy.php';
require_once dirname( __DIR__ ) . '/Support/class-requestinput.php';
use UIBMS\WPInternals\Support\RequestInput;

/** Only explicitly enabled WordPress policies are registered. */
final class Runtime {

	/**
	 * State.
	 *
	 * @var mixed
	 */
	private static $state = array();
	/**
	 * Aliases.
	 *
	 * @var mixed
	 */
	private static $aliases = array();
	/**
	 * Register.
	 *
	 * @param array $state State.
	 */
	public static function register( array $state ): void {
		if ( Policy::bypass() || is_multisite() ) {
			return;
		}
		self::$state = $state;
		$rules       = Policy::valid( $state ) ? $state['rules'] : array();
		// An authenticated, expiring route proof can be requested while the login rule is off.
		if ( isset( $rules['login_url'] ) || RequestInput::get( 'wpi_login_probe', '' ) !== '' ) {
			add_action( 'wp_loaded', array( self::class, 'login_route' ), 0 );
		}
		if ( Policy::effective( $state, 'login_url' ) ) {
			add_filter( 'site_url', array( self::class, 'login_url' ), 100, 2 );
			add_filter( 'network_site_url', array( self::class, 'login_url' ), 100, 2 );
			add_filter( 'wp_redirect', array( self::class, 'login_redirect' ), 100 );
		}
		if ( isset( $rules['file_editor'] ) ) {
			add_filter(
				'user_has_cap',
				static function ( $caps ) {
					foreach ( array( 'edit_plugins', 'edit_themes', 'edit_files' ) as $cap ) {
						$caps[ $cap ] = false;
					}return $caps;
				},
				PHP_INT_MAX
			);
		}
		if ( isset( $rules['xmlrpc'] ) ) {
			add_filter( 'xmlrpc_enabled', '__return_false', PHP_INT_MAX );
			add_filter(
				'xmlrpc_methods',
				static function () {
					return array();
				},
				PHP_INT_MAX
			);
		}
		if ( isset( $rules['registration'] ) ) {
			add_filter( 'option_users_can_register', '__return_zero', PHP_INT_MAX );
		}
		if ( isset( $rules['debug'] ) && function_exists( 'ini_set' ) ) {
            // phpcs:ignore PluginCheck.CodeAnalysis.PHPErrorReporting.IniDirectiveDisplay_errors, Squiz.PHP.DiscouragedFunctions.Discouraged, WordPress.PHP.IniSet.display_errors_Disallowed -- Explicit opt-in hardening only disables public error display after bootstrap; never enables reporting or changes logging. Explicit opt-in hardening only disables public PHP error display after bootstrap; WP_DEBUG_DISPLAY is immutable at this stage and logging is unchanged.
			ini_set( 'display_errors', '0' );
		}
		if ( isset( $rules['admin_https'] ) && strpos( (string) get_option( 'siteurl' ), 'https://' ) === 0 ) {
			force_ssl_admin( true );
		}
		if ( isset( $rules['generator'] ) ) {
			remove_action( 'wp_head', 'wp_generator' );
			add_filter( 'the_generator', '__return_empty_string', PHP_INT_MAX );}
		if ( isset( $rules['discovery'] ) ) {
			remove_action( 'wp_head', 'rsd_link' );
			remove_action( 'wp_head', 'wlwmanifest_link' );}
		if ( isset( $rules['rest_users'] ) ) {
			add_filter( 'rest_pre_dispatch', array( self::class, 'rest_users' ), 10, 3 );
		}
		if ( isset( $rules['author'] ) ) {
			add_action( 'template_redirect', array( self::class, 'author' ), 0 );
		}
		if ( isset( $rules['login_errors'] ) ) {
			add_filter(
				'login_errors',
				static function () {
					return esc_html__( 'Login failed. Check your credentials and try again.', 'site-internals' );
				},
				PHP_INT_MAX
			);
		}
		if ( isset( $rules['rate'] ) || isset( $rules['lockout'] ) ) {
			require_once __DIR__ . '/class-loginlimits.php';
			LoginLimits::register( $rules, $state );}
		if ( array_intersect_key( $rules, array_flip( array( 'hsts', 'frame', 'nosniff', 'referrer' ) ) ) ) {
			add_filter( 'wp_headers', array( self::class, 'headers' ), 100 );
		}
		if ( array_intersect_key( $rules, Policy::ALIASES ) || ( Policy::valid( $state ) && $state['plugin_paths'] ) ) {
			self::$aliases = array_intersect_key( Policy::aliases( $state ), $rules );
			require_once __DIR__ . '/class-serverrules.php';
			if ( ( self::$aliases || $state['plugin_paths'] ) && ServerRules::present( $state, false ) ) {
				foreach ( array( 'content_url', 'plugins_url', 'includes_url', 'script_loader_src', 'style_loader_src', 'wp_get_attachment_url', 'theme_file_uri', 'parent_theme_file_uri', 'stylesheet_uri' ) as $hook ) {
					add_filter( $hook, array( self::class, 'asset_url' ), 100 );
				}
				if ( isset( self::$aliases['uploads'] ) ) {
					add_filter( 'wp_get_attachment_image_src', array( self::class, 'image_source' ), 100 );
				}
				add_filter( 'wp_calculate_image_srcset', array( self::class, 'srcset' ), 100 );
			}
		}
	}
	/**
	 * Not found.
	 */
	private static function not_found(): void {
		nocache_headers();
		wp_die( esc_html__( 'Not found.', 'site-internals' ), '', array( 'response' => 404 ) );}
	/**
	 * Login route.
	 */
	public static function login_route(): void {
		if ( ! Policy::root_layout() || ( defined( 'WP_CLI' ) && WP_CLI ) || ( defined( 'DOING_CRON' ) && DOING_CRON ) ) {
			return;
		}
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Validate only the bounded URL path, preserving encoded native login query values.
		$uri = $_SERVER['REQUEST_URI'] ?? null;
		if ( ! is_string( $uri ) || strlen( $uri ) > 8192 ) {
			return;
		}
		$path  = explode( '?', wp_unslash( $uri ), 2 )[0];
		$slug  = self::$state['slug'];
		$alias = '/' . $slug . '/';
		$probe = RequestInput::get( 'wpi_login_probe', '' );
		if ( ( $path === $alias || rtrim( $alias, '/' ) === $path ) && is_string( $probe ) && '' !== $probe && RequestInput::server( 'REQUEST_METHOD', '' ) === 'GET' && Policy::allowed() && wp_verify_nonce( $probe, 'wpi_login_probe_' . $slug ) && Policy::login_eligible( $slug ) ) {
			nocache_headers();
			set_transient( Policy::proof_key(), Policy::proof( $slug ), 600 );
			if ( Policy::has_proof( $slug ) ) {
				wp_die( esc_html__( 'Login route reached. Return to Site Internals and refresh before enabling the custom login URL.', 'site-internals' ), '', array( 'response' => 200 ) );
			}
			wp_die( esc_html__( 'Route verification could not be stored.', 'site-internals' ), '', array( 'response' => 503 ) );
		}
		if ( ! Policy::effective( self::$state, 'login_url' ) ) {
			return;
		}
		if ( $path === $alias || rtrim( $alias, '/' ) === $path ) {
			nocache_headers();
			if ( ! is_ssl() ) {
				wp_safe_redirect( rtrim( (string) get_option( 'home' ), '/' ) . $alias, 302 );
				exit;}
			if ( ( $GLOBALS['pagenow'] ?? '' ) === 'wp-login.php' ) {
				return;
			}
			// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Virtual login alias must supply the native wp-login.php script context before requiring core; this is restricted to the verified alias route.
			$GLOBALS['pagenow'] = 'wp-login.php';
			// Core login-header/footer functions expect these native script variables globally.
			global $error, $interim_login, $action, $user_login;
			require ABSPATH . 'wp-login.php';
			exit;
		}
		if ( is_user_logged_in() ) {
			return;
		}
		if ( ( $GLOBALS['pagenow'] ?? '' ) === 'wp-login.php' || '/wp-login.php' === $path || ( ( '/wp-admin' === $path || strpos( (string) $path, '/wp-admin/' ) === 0 || is_admin() ) && ! in_array( ( $GLOBALS['pagenow'] ?? '' ), array( 'admin-ajax.php', 'admin-post.php' ), true ) ) ) {
			self::not_found();
		}
	}
	/**
	 * Login url.
	 *
	 * @param mixed $url Url.
	 * @param mixed $path Path.
	 * @return mixed
	 */
	public static function login_url( $url, $path ) {
		if ( ! is_string( $path ) || ! preg_match( '/\Awp-login\.php(\?[^#]*)?\z/D', ltrim( $path, '/' ), $m ) ) {
			return $url;
		}
		return rtrim( (string) get_option( 'home' ), '/' ) . '/' . self::$state['slug'] . '/' . ( $m[1] ?? '' );
	}
	/**
	 * Login redirect.
	 *
	 * @param mixed $url Url.
	 * @return mixed
	 */
	public static function login_redirect( $url ) {
		if ( ! is_string( $url ) ) {
			return $url;
		}
		if ( preg_match( '/\Awp-login\.php(?:\?|$)/D', $url ) ) {
			return self::login_url( $url, $url );
		}
		return $url;
	}
	/**
	 * Rest users.
	 *
	 * @param mixed $result Result.
	 * @param mixed $server Server.
	 * @param mixed $request Request.
	 * @return mixed
	 */
	public static function rest_users( $result, $server, $request ) {
		if ( null !== $result || is_user_logged_in() ) {
			return $result;
		}
		if ( preg_match( '~\A/wp/v2/users(?:/|$)~D', $request->get_route() ) ) {
			return new \WP_Error( 'wpi_users_restricted', __( 'User listing is restricted.', 'site-internals' ), array( 'status' => 403 ) );
		}
		return $result;
	}
	/**
	 * Author.
	 */
	public static function author(): void {
		$value = RequestInput::get( 'author', '' );
		if ( ! is_user_logged_in() && is_string( $value ) && preg_match( '/\A[0-9]{1,20}\z/D', $value ) ) {
			self::not_found();
		}
	}
	/**
	 * Headers.
	 *
	 * @param array $headers Headers.
	 * @return array
	 */
	public static function headers( array $headers ): array {
		$rules = self::$state['rules'];
		$next  = array();
		if ( isset( $rules['hsts'] ) && is_ssl() ) {
			$next['Strict-Transport-Security'] = 'max-age=300';
		}
		if ( isset( $rules['frame'] ) ) {
			$next['X-Frame-Options'] = 'SAMEORIGIN';
		}
		if ( isset( $rules['nosniff'] ) ) {
			$next['X-Content-Type-Options'] = 'nosniff';
		}
		if ( isset( $rules['referrer'] ) ) {
			$next['Referrer-Policy'] = 'strict-origin-when-cross-origin';
		}
		$present = array_change_key_case( $headers, CASE_LOWER );
		foreach ( $next as $key => $value ) {
			if ( ! array_key_exists( strtolower( $key ), $present ) ) {
				$headers[ $key ] = $value;
			}
		}
		return $headers;
	}
	/**
	 * Asset url.
	 *
	 * @param mixed $url Url.
	 * @return mixed
	 */
	public static function asset_url( $url ) {
		// Do not change directory bases, executable URLs, URLs with encoded paths,
		// admin/authentication assets, remote hosts, or arbitrary rendered HTML.
		if ( ! is_string( $url ) || is_admin() || ( $GLOBALS['pagenow'] ?? '' ) === 'wp-login.php' ) {
			return $url;
		}
		$base = rtrim( (string) get_option( 'home' ), '/' );
		// Root-relative loader URLs stay relative. Never interpret a network
		// path reference as a local asset.
		if ( 0 === strpos( $url, '/' ) && 0 !== strpos( $url, '//' ) ) {
			$base = '';
		} elseif ( strpos( $url, $base . '/' ) !== 0 ) {
			return $url;
		}
		$path = wp_parse_url( $url, PHP_URL_PATH );
		if ( ! is_string( $path ) || ! preg_match( '~\A/(?:[A-Za-z0-9_-]+(?:\.[A-Za-z0-9_-]+)*/)*[A-Za-z0-9_-]+(?:\.[A-Za-z0-9_-]+)*\.(?:css|js|mjs|png|jpe?g|gif|webp|avif|ico|woff2?|ttf|otf|svg|pdf|mp4|webm|mp3|ogg|wav)\z~iD', $path ) || preg_match( '~\.(?:php[0-9]*|phtml|phar|cgi|pl|asp[x]?)(?:[./]|$)~i', $path ) ) {
			return $url;
		}
		if ( Policy::valid( self::$state ) && Policy::root_layout() ) {
			foreach ( self::$state['plugin_paths'] as $folder => $entry ) {
				$old = '/wp-content/plugins/' . $folder . '/';
				if ( strpos( $path, $old ) === 0 ) {
					return $base . '/' . $entry['path'] . '/' . substr( $url, strlen( $base . $old ) );
				}
			}
		}
		// Longest specific source wins; the parent does not override child maps.
		foreach ( array( 'plugins', 'themes', 'uploads', 'includes', 'content' ) as $id ) {
			$old = '/' . Policy::ALIASES[ $id ] . '/';
			if ( strpos( $path, $old ) !== 0 ) {
				continue;
			}
			if ( ! isset( self::$aliases[ $id ] ) ) {
				return $url;
			}
			return $base . '/' . self::$aliases[ $id ] . '/' . substr( $url, strlen( $base . $old ) );
		}
		return $url;
	}
	/**
	 * Map the final image URL after WordPress has selected an intermediate size.
	 *
	 * @param mixed $image Image tuple or false.
	 * @return mixed
	 */
	public static function image_source( $image ) {
		if ( is_array( $image ) && isset( $image[0] ) ) {
			$image[0] = self::asset_url( $image[0] );
		}
		return $image;
	}

	/**
	 * Srcset.
	 *
	 * @param mixed $sources Sources.
	 * @return mixed
	 */
	public static function srcset( $sources ) {
		if ( is_array( $sources ) ) {
			foreach ( $sources as &$entry ) {
				if ( is_array( $entry ) && isset( $entry['url'] ) ) {
					$entry['url'] = self::asset_url( $entry['url'] );
				}
			}
		}
		unset( $entry );
		return $sources;
	}
}
