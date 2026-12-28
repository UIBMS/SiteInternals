<?php
/**
 * Frontend definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Diagnostics;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** One explicitly requested anonymous public document; never load on public requests. */
final class Frontend {

	const BODY_LIMIT    = 524288;
	const ROW_LIMIT     = 160;
	const PAGE_LIMIT    = 50;
	const GZIP_LIMIT    = 1048576;
	const PREVIEW_LIMIT = 8192;

	/**
	 * Data/metadata script types that are not executable JavaScript.
	 *
	 * @var string[]
	 */
	private const DATA_SCRIPT_TYPES = array(
		'application/ld+json',
		'application/json',
		'importmap',
		'speculationrules',
		'text/template',
		'text/x-template',
		'text/html',
	);

	/**
	 * Script types used by cache/optimization plugins to delay external JS.
	 *
	 * @var string[]
	 */
	private const DELAYED_SCRIPT_TYPES = array(
		'litespeed/javascript',
		'rocketlazyloadscript',
		'text/lazy',
		'application/lazy',
		'delayed',
	);

	/**
	 * Allowlisted HTTP response headers captured for diagnostics (read-only, truncated).
	 *
	 * @var string[]
	 */
	private const INSPECTED_HEADERS = array(
		'content-encoding',
		'cache-control',
		'vary',
		'etag',
		'x-litespeed-cache',
		'x-litespeed-cache-control',
		'x-cache',
		'cf-cache-status',
		'x-wp-cf-super-cache',
		'server-timing',
		'strict-transport-security',
		'content-security-policy',
		'x-frame-options',
		'x-content-type-options',
		'referrer-policy',
		'permissions-policy',
	);

	/**
	 * Permitted.
	 *
	 * @return bool
	 */
	public static function permitted(): bool {
		return current_user_can( 'manage_options' ) && current_user_can( 'view_site_health_checks' )
			&& ( ! is_multisite() || is_super_admin() );
	}

	/**
	 * Allowlisted public queryable post types (excludes attachments).
	 *
	 * @return string[]
	 */
	public static function post_types(): array {
		if ( ! function_exists( 'get_post_types' ) ) {
			return array( 'page', 'post' );
		}
		$types = get_post_types(
			array(
				'public'             => true,
				'publicly_queryable' => true,
			),
			'names'
		);
		if ( ! is_array( $types ) ) {
			return array( 'page', 'post' );
		}
		unset( $types['attachment'] );
		$out = array( 'page', 'post' );
		foreach ( $types as $slug ) {
			if ( is_string( $slug ) && ! in_array( $slug, $out, true ) && preg_match( '/\A[a-z0-9_-]{1,20}\z/D', $slug ) ) {
				$out[] = $slug;
			}
		}
		return $out;
	}

	/**
	 * One bounded result page; a lookahead row indicates more matching content.
	 *
	 * @param string $search Search.
	 * @param string $type Type.
	 * @param int    $number Number.
	 * @return array
	 */
	public static function pages( string $search = '', string $type = 'all', int $number = 1 ): array {
		$allowed = self::post_types();
		if ( ! self::permitted() || strlen( $search ) > 100 || ( 'all' !== $type && ! in_array( $type, $allowed, true ) ) || $number < 1 || $number > 1000 ) {
			return array();
		}
		return get_posts(
			array(
				'post_type'              => 'all' === $type ? $allowed : $type,
				'post_status'            => 'publish',
				'has_password'           => false,
				'numberposts'            => self::PAGE_LIMIT + 1,
				'offset'                 => ( $number - 1 ) * self::PAGE_LIMIT,
				's'                      => $search,
				'orderby'                => 'ID',
				'order'                  => 'DESC',
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
				'ignore_sticky_posts'    => true,
			)
		);
	}

	/**
	 * Independently validate a selected ID; never rely on its presence in a result page.
	 *
	 * @param string $choice Choice.
	 * @return \WP_Post|null
	 */
	public static function content( string $choice ): ?\WP_Post {
		if ( ! self::permitted() || ! preg_match( '/\A[1-9][0-9]{0,9}\z/D', $choice ) ) {
			return null;
		}
		$post = get_post( (int) $choice );
		if ( ! $post instanceof \WP_Post || ! in_array( $post->post_type, self::post_types(), true ) || 'publish' !== $post->post_status || '' !== $post->post_password
			|| ! is_post_publicly_viewable( $post ) ) {
			return null;
		}
		return $post;
	}

	/**
	 * Origin.
	 *
	 * @param array $p P.
	 * @return string
	 */
	private static function origin( array $p ): string {
		if ( ! isset( $p['scheme'], $p['host'] ) || ! in_array( strtolower( $p['scheme'] ), array( 'http', 'https' ), true )
			|| isset( $p['user'] ) || isset( $p['pass'] ) ) {
			return '';
		}
		$scheme = strtolower( $p['scheme'] );
		return $scheme . '://' . strtolower( $p['host'] ) . ':' . ( $p['port'] ?? ( 'https' === $scheme ? 443 : 80 ) );
	}

	/**
	 * Target.
	 *
	 * @param string $choice Choice.
	 * @return string|null
	 */
	private static function target( string $choice ): ?string {
		$url   = home_url( '/' );
		$plain = '';
		if ( 'home' !== $choice ) {
			$post = self::content( $choice );
			if ( null === $post ) {
				return null;
			}
			$url   = get_permalink( $post );
			$plain = ( 'post' === $post->post_type ? 'p=' : ( 'page' === $post->post_type ? 'page_id=' : 'post_type=' . $post->post_type . '&p=' ) ) . $choice;
		}
		if ( ! is_string( $url ) || strlen( $url ) > 2048 || preg_match( '/[\x00-\x20\\\\]/', $url ) ) {
			return null;
		}
		$p    = wp_parse_url( $url );
		$home = wp_parse_url( home_url( '/' ) );
		if ( ! is_array( $p ) || ! is_array( $home ) || self::origin( $p ) === '' || self::origin( $p ) !== self::origin( $home )
			|| isset( $p['fragment'] ) ) {
			return null;
		}
		// Only native plain page/post permalinks may carry a query; no arbitrary action parameters.
		if ( isset( $p['query'] ) && ( '' === $plain || $p['query'] !== $plain ) ) {
			return null;
		}
		return wp_http_validate_url( $url ) ? $url : null;
	}

	/**
	 * Estimate compressed gzip transfer size safely (bounded).
	 *
	 * @param string $data Raw bytes.
	 * @return int|null
	 */
	private static function gzip_size( string $data ): ?int {
		if ( strlen( $data ) > self::GZIP_LIMIT || ! function_exists( 'gzencode' ) ) {
			return null;
		}
		$encoded = gzencode( $data, 6 );
		return is_string( $encoded ) ? strlen( $encoded ) : null;
	}

	/**
	 * Derive a clean human-friendly owner label from a local source and relative path.
	 *
	 * @param string $source   Source bucket.
	 * @param string $relative Normalized relative path under the root.
	 * @return string
	 */
	private static function owner_from_path( string $source, string $relative ): string {
		$first = explode( '/', ltrim( $relative, '/' ) )[0] ?? '';
		if ( 'plugin' === $source && '' !== $first ) {
			return 'plugin:' . substr( $first, 0, 80 );
		}
		if ( 'theme' === $source && '' !== $first ) {
			return 'theme:' . substr( $first, 0, 80 );
		}
		if ( 'core' === $source ) {
			return 'core';
		}
		if ( 'mu-plugin' === $source ) {
			return 'mu-plugin';
		}
		if ( 'cache' === $source ) {
			if ( 0 === strpos( $relative, 'litespeed/' ) ) {
				return 'cache:litespeed';
			}
			if ( 0 === strpos( $relative, 'cache/' ) ) {
				return 'cache:page-cache';
			}
			return 'cache';
		}
		if ( 'uploads' === $source ) {
			return 'uploads';
		}
		return $source;
	}

	/**
	 * Resolve a known local WordPress asset root for safe size reading.
	 *
	 * @return array<int, array{0: string, 1: string, 2: string}>
	 */
	private static function asset_roots(): array {
		$roots = array(
			array( plugins_url( '/' ), WP_PLUGIN_DIR, 'plugin' ),
			array( get_theme_root_uri(), get_theme_root(), 'theme' ),
			array( includes_url( '/' ), ABSPATH . WPINC, 'core' ),
		);
		if ( defined( 'WPMU_PLUGIN_URL' ) && defined( 'WPMU_PLUGIN_DIR' ) ) {
			$roots[] = array( trailingslashit( WPMU_PLUGIN_URL ), WPMU_PLUGIN_DIR, 'mu-plugin' );
		}
		if ( function_exists( 'content_url' ) && defined( 'WP_CONTENT_DIR' ) ) {
			// Safe read-only size probes for cache/optimized/uploads CSS & JS assets.
			$roots[] = array( content_url( '/litespeed/' ), WP_CONTENT_DIR . '/litespeed', 'cache' );
			$roots[] = array( content_url( '/cache/' ), WP_CONTENT_DIR . '/cache', 'cache' );
			$roots[] = array( content_url( '/uploads/' ), WP_CONTENT_DIR . '/uploads', 'uploads' );
		}
		// Resolve Site Internals Security custom plugin path aliases (e.g. /the-store/ -> woocommerce).
		if ( function_exists( 'home_url' ) && function_exists( 'get_option' ) ) {
			$policy_file = dirname( __DIR__ ) . '/Security/class-policy.php';
			if ( is_file( $policy_file ) ) {
				require_once $policy_file;
				if ( class_exists( '\UIBMS\WPInternals\Security\Policy' ) ) {
					$state        = \UIBMS\WPInternals\Security\Policy::read();
					$plugin_paths = is_array( $state['plugin_paths'] ?? null ) ? $state['plugin_paths'] : array();
					foreach ( $plugin_paths as $folder => $entry ) {
						$slug = is_array( $entry ) ? (string) ( $entry['path'] ?? '' ) : '';
						if ( '' !== $folder && '' !== $slug && preg_match( '/\A[a-z0-9_-]{1,80}\z/D', $slug ) && preg_match( '/\A[A-Za-z0-9_-]{1,100}\z/D', (string) $folder ) ) {
							$roots[] = array( home_url( '/' . $slug . '/' ), WP_PLUGIN_DIR . '/' . $folder, 'plugin', 'plugin:' . $folder );
						}
					}
				}
			}
		}
		return $roots;
	}

	/**
	 * Resolve for reporting only. No asset network requests or arbitrary path reads.
	 *
	 * @param string $raw Raw.
	 * @param string $page Page.
	 * @param string $kind Kind.
	 * @return array
	 */
	private static function asset( string $raw, string $page, string $kind ): array {
		if ( '' === $raw || strlen( $raw ) > 2048 || preg_match( '/[\x00-\x20\\\\]/', $raw ) ) {
			return array(
				'label'      => '',
				'source'     => 'unknown',
				'owner'      => 'unknown',
				'bytes'      => null,
				'gzip_bytes' => null,
				'key'        => '',
			);
		}
		$url    = \WP_Http::make_absolute_url( $raw, $page );
		$p      = wp_parse_url( $url );
		$origin = wp_parse_url( $page );
		if ( ! is_array( $p ) || ! is_array( $origin ) || self::origin( $p ) === '' ) {
			return array(
				'label'      => '',
				'source'     => 'unknown',
				'owner'      => 'unknown',
				'bytes'      => null,
				'gzip_bytes' => null,
				'key'        => '',
			);
		}
		$same = self::origin( $p ) === self::origin( $origin );
		$path = $p['path'] ?? '/';
		$key  = hash( 'sha256', self::origin( $p ) . $path . '?' . ( $p['query'] ?? '' ) );
		if ( ! $same ) {
			$host = substr( strtolower( $p['host'] ), 0, 253 );
			return array(
				'label'      => $host . ( '/' !== $path ? substr( $path, 0, 120 ) : '' ),
				'host'       => $host,
				'source'     => 'external',
				'owner'      => 'ext:' . $host,
				'bytes'      => null,
				'gzip_bytes' => null,
				'key'        => $key,
			);
		}
		$label = substr( $path, 0, 320 );
		foreach ( self::asset_roots() as $root ) {
			$prefix = wp_parse_url( $root[0] );
			if ( ! is_array( $prefix ) || self::origin( $prefix ) !== self::origin( $p ) ) {
				continue;
			}
			$base = rtrim( $prefix['path'] ?? '/', '/' ) . '/';
			if ( strpos( $path, $base ) !== 0 ) {
				continue;
			}
			$relative = rawurldecode( substr( $path, strlen( $base ) ) );
			// Restrict to ordinary CSS/JS files under known WordPress asset directories.
			if ( ! preg_match( '/\A[A-Za-z0-9_@.\/-]{1,320}\z/D', $relative )
				|| preg_match( '~(?:^|/)(?:\.|\.\.)(?:/|$)~', $relative )
				|| ! preg_match( 'stylesheet' === $kind ? '~\.css$~i' : '~\.(?:js|mjs)$~i', $relative ) ) {
				break;
			}
			$dir        = realpath( $root[1] );
			$file       = false === $dir ? false : realpath( $dir . DIRECTORY_SEPARATOR . $relative );
			$bytes      = null;
			$gzip_bytes = null;
			if ( false !== $file && strpos( $file, $dir . DIRECTORY_SEPARATOR ) === 0 && is_file( $file ) && is_readable( $file ) ) {
				// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Native bounded file-size probe; false is treated as unavailable, and a denied path must not enter PHP output.
				$n = @filesize( $file );
				if ( is_int( $n ) && $n >= 0 ) {
					$bytes = $n;
					if ( $n <= self::GZIP_LIMIT && function_exists( 'gzencode' ) ) {
						// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents, WordPress.PHP.NoSilencedErrors.Discouraged -- Bounded local read inside a verified WP root; a file may disappear or become unreadable after the checks above. False means unavailable, never expose the host path in output.
						$contents = @file_get_contents( $file, false, null, 0, self::GZIP_LIMIT + 1 );
						if ( is_string( $contents ) && strlen( $contents ) <= self::GZIP_LIMIT ) {
							$gzip_bytes = self::gzip_size( $contents );
						}
					}
				}
			}
			$owner_rel = 'cache' === $root[2] && false !== strpos( $root[0], '/litespeed/' ) ? 'litespeed/' . $relative : $relative;
			$owner     = isset( $root[3] ) && is_string( $root[3] ) ? $root[3] : self::owner_from_path( $root[2], $owner_rel );
			return array(
				'label'      => $label,
				'source'     => $root[2],
				'owner'      => $owner,
				'bytes'      => $bytes,
				'gzip_bytes' => $gzip_bytes,
				'missing'    => false === $file || ! is_file( $file ),
				'key'        => $key,
			);
		}
		return array(
			'label'      => $label,
			'source'     => 'local',
			'owner'      => 'local',
			'bytes'      => null,
			'gzip_bytes' => null,
			'key'        => $key,
		);
	}

	/**
	 * Capture safe, allowlisted HTTP caching, compression, and security headers.
	 *
	 * @param mixed $response WP_Http response array.
	 * @return array
	 */
	private static function response_headers( $response ): array {
		$raw      = array();
		$security = array(
			'strict-transport-security' => false,
			'content-security-policy'   => false,
			'x-frame-options'           => false,
			'x-content-type-options'    => false,
			'referrer-policy'           => false,
			'permissions-policy'        => false,
		);
		foreach ( self::INSPECTED_HEADERS as $name ) {
			$val = wp_remote_retrieve_header( $response, $name );
			if ( is_array( $val ) ) {
				$val = implode( ', ', array_map( 'strval', $val ) );
			}
			if ( is_string( $val ) && '' !== trim( $val ) ) {
				$clean        = substr( trim( preg_replace( '/[\x00-\x1F\x7F]+/', ' ', $val ) ), 0, 200 );
				$raw[ $name ] = $clean;
				if ( array_key_exists( $name, $security ) ) {
					$security[ $name ] = true;
				}
			}
		}
		$cache_status = '';
		foreach ( array( 'x-litespeed-cache', 'cf-cache-status', 'x-cache', 'x-wp-cf-super-cache' ) as $ck ) {
			if ( isset( $raw[ $ck ] ) ) {
				$cache_status = strtoupper( $ck ) . ': ' . $raw[ $ck ];
				break;
			}
		}
		return array(
			'values'           => $raw,
			'cache_status'     => $cache_status,
			'cache_control'    => $raw['cache-control'] ?? '',
			'compression'      => $raw['content-encoding'] ?? 'identity',
			'security_present' => array_keys( array_filter( $security ) ),
			'security_missing' => array_keys(
				array_filter(
					$security,
					static function ( $present ) {
						return ! $present;
					}
				)
			),
		);
	}

	/**
	 * Inspect.
	 *
	 * @param string $choice Choice.
	 * @return array
	 */
	public static function inspect( string $choice ): array {
		if ( ! self::permitted() ) {
			return array( 'error' => 'restricted' );
		}
		if ( ! class_exists( 'DOMDocument' ) || ! class_exists( 'WP_Http' ) ) {
			return array( 'error' => 'parser' );
		}
		$url = self::target( $choice );
		if ( null === $url ) {
			return array( 'error' => 'target' );
		}
		// One anonymous validated HTTP request; do not follow redirects, forward cookies or fetch assets.
		$start    = microtime( true );
		$response = wp_safe_remote_get(
			$url,
			array(
				'timeout'             => 5,
				'redirection'         => 0,
				'limit_response_size' => self::BODY_LIMIT + 1,
				'sslverify'           => true,
				'cookies'             => array(),
				'headers'             => array(
					'Accept'          => 'text/html',
					'Accept-Encoding' => 'identity',
				),
			)
		);
		$ttfb_ms  = (int) round( ( microtime( true ) - $start ) * 1000 );
		if ( is_wp_error( $response ) ) {
			return array( 'error' => 'http' );
		}
		$status = (int) wp_remote_retrieve_response_code( $response );
		$type   = wp_remote_retrieve_header( $response, 'content-type' );
		$body   = wp_remote_retrieve_body( $response );
		if ( 200 !== $status || ! is_string( $type ) || stripos( $type, 'text/html' ) !== 0 || ! is_string( $body ) || '' === $body ) {
			return array( 'error' => 'http' );
		}
		if ( strlen( $body ) > self::BODY_LIMIT ) {
			return array( 'error' => 'limit' );
		}
		$parse_start               = microtime( true );
		$result                    = self::parse( $body, $url );
		$parse_ms                  = (int) round( ( microtime( true ) - $parse_start ) * 1000 );
		$result['html_bytes']      = strlen( $body );
		$result['html_gzip_bytes'] = self::gzip_size( $body );
		$result['ttfb_ms']         = $ttfb_ms;
		$result['parse_ms']        = $parse_ms;
		$result['request_ms']      = (int) round( ( microtime( true ) - $start ) * 1000 );
		$result['headers']         = self::response_headers( $response );
		return $result;
	}

	/**
	 * Label inline blocks without returning their executable content or data values.
	 * Recognize only bounded, fixed signatures; document IDs are evidence, not proof of ownership.
	 *
	 * @param \DOMElement $node Node.
	 * @param string      $kind Kind.
	 * @param string      $id Id.
	 * @return array
	 */
	private static function inline_identity( \DOMElement $node, string $kind, string $id ): array {
		// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Native DOMNode property is defined by the PHP DOM API, not by Site Internals.
		$code      = $node->textContent;
		$sample    = substr( $code, 0, 4096 );
		$type      = strtolower( trim( $node->getAttribute( 'type' ) ) );
		$label     = 'stylesheet' === $kind ? __( 'Inline CSS', 'site-internals' ) : __( 'Inline JavaScript', 'site-internals' );
		$signature = '';
		if ( 'stylesheet' === $kind ) {
			if ( preg_match( '/\A\s*:root\s*\{/', $sample ) ) {
				$signature = __( 'Root CSS variables', 'site-internals' );
			} elseif ( preg_match( '/\A\s*((?:[.#][A-Za-z_][A-Za-z0-9_-]{0,64}|body|html))\s*[{,]/', $sample, $match ) ) {
				$signature = sprintf(
					/* translators: Recognized CSS selector from an inline style block. */
					__( 'Selector %s', 'site-internals' ),
					$match[1]
				);
			}
		} elseif ( 'application/ld+json' === $type ) {
			$label = __( 'Structured data (JSON-LD)', 'site-internals' );
		} elseif ( 'application/json' === $type ) {
			$label = __( 'Embedded JSON data', 'site-internals' );
		} elseif ( 'importmap' === $type ) {
			$label = __( 'JavaScript import map', 'site-internals' );
		} elseif ( 'speculationrules' === $type ) {
			$label = __( 'Speculative loading rules', 'site-internals' );
		} elseif ( 'module' === $type ) {
			$label = __( 'Inline JavaScript module', 'site-internals' );
		} elseif ( ! in_array( $type, array( '', 'text/javascript', 'application/javascript' ), true ) ) {
			$label = __( 'Embedded script data', 'site-internals' );
		} elseif ( preg_match( '/\b(?:gtag\s*\(|dataLayer\b)/', $sample ) ) {
			$signature = __( 'Analytics / tag data', 'site-internals' );
		} elseif ( preg_match( '/\bwp\.i18n\.setLocaleData\s*\(/', $sample ) ) {
			$signature = __( 'WordPress translations', 'site-internals' );
		} elseif ( preg_match( '/\bwp\.apiFetch\b/', $sample ) ) {
			$signature = __( 'WordPress API configuration', 'site-internals' );
		} elseif ( preg_match( '/\b(?:wpEmojiSettings|_wpemojiSettings)\b/', $sample ) ) {
			$signature = __( 'WordPress emoji configuration', 'site-internals' );
		} elseif ( preg_match( '/\b(?:jQuery|\$)\s*\(/', $sample ) ) {
			$signature = __( 'jQuery script', 'site-internals' );
		}
		// Never expose arbitrary code, JSON contents, credentials, or query strings.
		$fingerprint = substr( hash( 'sha256', $code ), 0, 12 );
		return array(
			'title'       => $label,
			'signature'   => $signature,
			'fingerprint' => $fingerprint,
			'identifier'  => $id,
		);
	}

	/**
	 * Determine whether a DOM node resides inside <head>.
	 *
	 * @param \DOMNode $node Node.
	 * @return string
	 */
	private static function placement( \DOMNode $node ): string {
		$cur = $node->parentNode; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
		while ( $cur instanceof \DOMNode ) {
			// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			$name = strtolower( $cur->nodeName );
			if ( 'head' === $name ) {
				return 'head';
			}
			if ( 'body' === $name ) {
				return 'body';
			}
			$cur = $cur->parentNode; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
		}
		return 'body';
	}

	/**
	 * Read the effective asset URL (including cache-plugin delayed data-* attributes).
	 *
	 * @param \DOMElement $node DOM element.
	 * @param string      $tag  Tag name.
	 * @return array{url: string, delayed: bool}
	 */
	private static function effective_url( \DOMElement $node, string $tag ): array {
		if ( 'script' === $tag ) {
			if ( $node->hasAttribute( 'src' ) && '' !== trim( $node->getAttribute( 'src' ) ) ) {
				return array(
					'url'     => trim( $node->getAttribute( 'src' ) ),
					'delayed' => false,
				);
			}
			foreach ( array( 'data-src', 'data-litespeed-src', 'data-rocket-src', 'data-wp-src' ) as $attr ) {
				$val = trim( $node->getAttribute( $attr ) );
				if ( '' !== $val ) {
					return array(
						'url'     => $val,
						'delayed' => true,
					);
				}
			}
			return array(
				'url'     => '',
				'delayed' => false,
			);
		}
		if ( 'link' === $tag ) {
			$href = trim( $node->getAttribute( 'href' ) );
			if ( '' !== $href ) {
				return array(
					'url'     => $href,
					'delayed' => false,
				);
			}
			foreach ( array( 'data-href', 'data-litespeed-href' ) as $attr ) {
				$val = trim( $node->getAttribute( $attr ) );
				if ( '' !== $val ) {
					return array(
						'url'     => $val,
						'delayed' => true,
					);
				}
			}
		}
		return array(
			'url'     => '',
			'delayed' => false,
		);
	}

	/**
	 * Compute DOM size, depth, comments, and meta generator stats.
	 *
	 * @param \DOMDocument $doc   Document.
	 * @param \DOMXPath    $xpath XPath helper.
	 * @return array
	 */
	private static function dom_stats( \DOMDocument $doc, \DOMXPath $xpath ): array {
		$elements = $doc->getElementsByTagName( '*' );
		$count    = $elements->length;
		$max_dep  = 0;
		// Sample bounded depth calculation safely on large pages.
		$step = $count > 2000 ? (int) ceil( $count / 2000 ) : 1;
		for ( $i = 0; $i < $count; $i += $step ) {
			$el  = $elements->item( $i );
			$dep = 0;
			$cur = $el ? $el->parentNode : null; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			while ( $cur instanceof \DOMNode && 'html' !== strtolower( $cur->nodeName ) ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
				++$dep;
				$cur = $cur->parentNode; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
				if ( $dep > 200 ) {
					break;
				}
			}
			if ( $dep > $max_dep ) {
				$max_dep = $dep;
			}
		}
		$comments      = $xpath->query( '//comment()' );
		$comment_count = false !== $comments ? $comments->length : 0;
		$comment_bytes = 0;
		if ( false !== $comments ) {
			foreach ( $comments as $c ) {
				$comment_bytes += strlen( (string) $c->nodeValue ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			}
		}
		$gen_nodes = $xpath->query( '//meta[translate(@name,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz")="generator"]' );
		return array(
			'nodes'         => $count,
			'max_depth'     => $max_dep,
			'comments'      => $comment_count,
			'comment_bytes' => $comment_bytes,
			'has_generator' => false !== $gen_nodes && $gen_nodes->length > 0,
		);
	}

	/**
	 * Compute image CLS/loading/format summary.
	 *
	 * @param \DOMXPath $xpath XPath helper.
	 * @return array
	 */
	private static function image_stats( \DOMXPath $xpath ): array {
		$imgs = $xpath->query( '//img[not(ancestor::template)]' );
		$out  = array(
			'total'              => 0,
			'missing_dimensions' => 0,
			'missing_alt'        => 0,
			'lazy_loaded'        => 0,
			'fetchpriority_high' => 0,
			'modern_format'      => 0,
		);
		if ( false === $imgs ) {
			return $out;
		}
		$out['total'] = $imgs->length;
		foreach ( $imgs as $img ) {
			if ( ! $img instanceof \DOMElement ) {
				continue;
			}
			$w = trim( $img->getAttribute( 'width' ) );
			$h = trim( $img->getAttribute( 'height' ) );
			if ( '' === $w || '' === $h ) {
				++$out['missing_dimensions'];
			}
			if ( ! $img->hasAttribute( 'alt' ) ) {
				++$out['missing_alt'];
			}
			if ( strtolower( trim( $img->getAttribute( 'loading' ) ) ) === 'lazy' ) {
				++$out['lazy_loaded'];
			}
			if ( strtolower( trim( $img->getAttribute( 'fetchpriority' ) ) ) === 'high' ) {
				++$out['fetchpriority_high'];
			}
			$src = strtolower( $img->getAttribute( 'src' ) . ' ' . $img->getAttribute( 'srcset' ) . ' ' . $img->getAttribute( 'data-src' ) );
			if ( preg_match( '~\.(?:webp|avif)(?:\?|\s|,|$)~i', $src ) ) {
				++$out['modern_format'];
			}
		}
		return $out;
	}

	/**
	 * Compute resource hints and web font summary.
	 *
	 * @param \DOMXPath $xpath XPath helper.
	 * @param string    $page  Page URL.
	 * @return array
	 */
	private static function hint_stats( \DOMXPath $xpath, string $page ): array {
		$links = $xpath->query( '//link[@rel]' );
		$out   = array(
			'preload'      => 0,
			'preconnect'   => 0,
			'dns_prefetch' => 0,
			'prefetch'     => 0,
			'font_hints'   => 0,
			'font_hosts'   => array(),
		);
		if ( false === $links ) {
			return $out;
		}
		$page_origin = wp_parse_url( $page );
		$font_hosts  = array();
		foreach ( $links as $link ) {
			if ( ! $link instanceof \DOMElement ) {
				continue;
			}
			$rels = preg_split( '/\s+/', strtolower( trim( $link->getAttribute( 'rel' ) ) ) );
			$as   = strtolower( trim( $link->getAttribute( 'as' ) ) );
			$href = trim( $link->getAttribute( 'href' ) );
			if ( in_array( 'preload', $rels, true ) ) {
				++$out['preload'];
				if ( 'font' === $as ) {
					++$out['font_hints'];
				}
			}
			if ( in_array( 'preconnect', $rels, true ) ) {
				++$out['preconnect'];
			}
			if ( in_array( 'dns-prefetch', $rels, true ) ) {
				++$out['dns_prefetch'];
			}
			if ( in_array( 'prefetch', $rels, true ) ) {
				++$out['prefetch'];
			}
			if ( '' !== $href ) {
				$abs = \WP_Http::make_absolute_url( $href, $page );
				$p   = wp_parse_url( $abs );
				if ( is_array( $p ) && isset( $p['host'] ) ) {
					$host = strtolower( $p['host'] );
					if ( false !== strpos( $host, 'fonts.googleapis.com' ) || false !== strpos( $host, 'fonts.gstatic.com' ) || false !== strpos( $host, 'use.typekit.net' ) || false !== strpos( $host, 'fonts.bunny.net' ) ) {
						$font_hosts[ $host ] = true;
					} elseif ( is_array( $page_origin ) && self::origin( $p ) === self::origin( $page_origin ) && preg_match( '~\.(?:woff2?|otf|ttf)(?:\?|$)~i', $href ) ) {
						$font_hosts['local'] = true;
					}
				}
			}
		}
		$out['font_hosts'] = array_keys( $font_hosts );
		return $out;
	}

	/**
	 * Parse.
	 *
	 * @param string $body Body.
	 * @param string $url Url.
	 * @return array
	 */
	private static function parse( string $body, string $url ): array {
		$doc = new \DOMDocument();
		// NONET, no entity expansion or DTD loading. Never render remote markup.
		$prev_xml_errors = libxml_use_internal_errors( true );
		$loaded          = $doc->loadHTML( $body, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING );
		libxml_clear_errors();
		libxml_use_internal_errors( $prev_xml_errors );
		if ( ! $loaded ) {
			return array( 'error' => 'parser' );
		}
		$xpath = new \DOMXPath( $doc );
		// Exclude <style>/<script> nested inside inline <svg> or <template> nodes.
		$nodes = $xpath->query( '//script[not(ancestor::svg) and not(ancestor::template)]|//style[not(ancestor::svg) and not(ancestor::template)]|//link[not(ancestor::template) and contains(concat(" ",normalize-space(translate(@rel,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz"))," ")," stylesheet ")]' );
		if ( false === $nodes ) {
			return array( 'error' => 'parser' );
		}
		$rows           = array();
		$seen           = array();
		$duplicates     = 0;
		$inline         = 0;
		$inline_gzip    = 0;
		$known          = 0;
		$known_gzip     = 0;
		$unknown        = 0;
		$script_count   = 0;
		$style_count    = 0;
		$data_count     = 0;
		$delayed_count  = 0;
		$blocking_count = 0;
		$mixed_content  = 0;
		$missing_local  = 0;
		$jquery_seen    = false;
		$jquery_delayed = false;
		$jquery_risk    = false;
		$is_https_page  = 0 === stripos( $url, 'https://' );
		$origins        = array();
		$owners         = array();
		$has_base       = $doc->getElementsByTagName( 'base' )->length > 0;

		foreach ( $nodes as $node ) {
			if ( ! $node instanceof \DOMElement || count( $rows ) >= self::ROW_LIMIT ) {
				break;
			}
			// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Native DOMNode property is defined by the PHP DOM API, not by Site Internals.
			$tag       = strtolower( $node->nodeName );
			$type_attr = strtolower( trim( $node->getAttribute( 'type' ) ) );
			$eff       = self::effective_url( $node, $tag );
			$raw       = $eff['url'];
			$delayed   = $eff['delayed'];
			$placement = self::placement( $node );
			$mode      = array();

			foreach ( array( 'async', 'defer', 'nomodule' ) as $flag ) {
				if ( $node->hasAttribute( $flag ) ) {
					$mode[] = $flag;
				}
			}
			if ( 'module' === $type_attr ) {
				$mode[] = 'module';
			}
			if ( 'script' === $tag && in_array( $type_attr, self::DELAYED_SCRIPT_TYPES, true ) ) {
				$delayed = true;
			}
			if ( $delayed ) {
				$mode[] = 'delayed';
				++$delayed_count;
			}

			// Separate non-executable data/metadata blocks from executable JavaScript.
			$is_data_script = 'script' === $tag && '' === $raw && in_array( $type_attr, self::DATA_SCRIPT_TYPES, true );
			$kind           = 'script' === $tag ? ( $is_data_script ? 'data' : 'script' ) : 'stylesheet';

			if ( 'script' === $tag && ! $delayed && ! $is_data_script && '' !== $type_attr && ! in_array( $type_attr, array( 'module', 'text/javascript', 'application/javascript' ), true ) ) {
				$mode[] = 'nonstandard-type';
			}

			$id     = $node->getAttribute( 'id' );
			$handle = preg_match( '/\A[A-Za-z0-9_.-]{1,100}\z/D', $id ) ? $id : '';

			if ( ( 'script' === $tag && '' === $raw ) || 'style' === $tag ) {
				// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Native DOMNode property is defined by the PHP DOM API, not by Site Internals.
				$text         = $node->textContent;
				$size         = strlen( $text );
				$gz           = self::gzip_size( $text );
				$inline      += $size;
				$inline_gzip += $gz ?? 0;
				$asset        = array(
					'label'      => '',
					'source'     => 'inline',
					'owner'      => 'inline',
					'bytes'      => $size,
					'gzip_bytes' => $gz,
					'key'        => '',
				);
			} else {
				if ( $is_https_page && 0 === stripos( $raw, 'http://' ) ) {
					++$mixed_content;
				}
				if ( 'script' === $tag && ( 'jquery-core-js' === $handle || false !== stripos( $raw, '/jquery.min.js' ) || false !== stripos( $raw, '/jquery.js' ) ) ) {
					$jquery_seen    = true;
					$jquery_delayed = $delayed;
				}
				$asset = $has_base && ! preg_match( '~^https?://~i', $raw ) ? array(
					'label'      => '',
					'source'     => 'unknown',
					'owner'      => 'unknown',
					'bytes'      => null,
					'gzip_bytes' => null,
					'missing'    => false,
					'key'        => '',
				) : self::asset( $raw, $url, 'script' === $tag ? 'script' : 'stylesheet' );
				if ( ! empty( $asset['missing'] ) ) {
					++$missing_local;
				}
				if ( null === $asset['bytes'] ) {
					++$unknown;
				} elseif ( ! isset( $seen[ $asset['key'] ] ) ) {
					$known      += $asset['bytes'];
					$known_gzip += $asset['gzip_bytes'] ?? 0;
				}
				if ( 'external' === $asset['source'] && ! empty( $asset['host'] ) ) {
					$h = $asset['host'];
					if ( ! isset( $origins[ $h ] ) ) {
						$origins[ $h ] = 0;
					}
					++$origins[ $h ];
				}
			}

			$duplicate = '' !== $asset['key'] && isset( $seen[ $asset['key'] ] );
			if ( $duplicate ) {
				++$duplicates;
			}
			if ( '' !== $asset['key'] ) {
				$seen[ $asset['key'] ] = true;
			}
			unset( $asset['key'], $asset['host'], $asset['missing'] );

			if ( 'inline' === $asset['source'] && 'script' === $kind ) {
				// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
				if ( preg_match( '/\bjQuery\s*\(/', $node->textContent ) && ( ! $jquery_seen || $jquery_delayed ) ) {
					$jquery_risk = true;
				}
			}

			// Render-blocking check: sync CSS or sync external JS inside <head>.
			$media           = strtolower( trim( $node->getAttribute( 'media' ) ) );
			$is_blocking_css = 'link' === $tag && 'head' === $placement && ! $delayed && ! $node->hasAttribute( 'disabled' ) && ! in_array( $media, array( 'print', 'none' ), true );
			$is_blocking_js  = 'script' === $tag && 'head' === $placement && '' !== $raw && ! $delayed && ! $is_data_script && ! $node->hasAttribute( 'async' ) && ! $node->hasAttribute( 'defer' ) && 'module' !== $type_attr;
			$render_blocking = $is_blocking_css || $is_blocking_js;
			if ( $render_blocking ) {
				++$blocking_count;
				$mode[] = 'render-blocking';
			}

			if ( 'script' === $kind ) {
				++$script_count;
			} elseif ( 'data' === $kind ) {
				++$data_count;
			} else {
				++$style_count;
			}

			$owner_key = $asset['owner'] ?? 'unknown';
			if ( ! isset( $owners[ $owner_key ] ) ) {
				$owners[ $owner_key ] = array(
					'count' => 0,
					'bytes' => 0,
				);
			}
			++$owners[ $owner_key ]['count'];
			if ( is_int( $asset['bytes'] ) ) {
				$owners[ $owner_key ]['bytes'] += $asset['bytes'];
			}

			if ( 'inline' === $asset['source'] ) {
				$asset['identity']          = self::inline_identity( $node, 'stylesheet' === $kind ? 'stylesheet' : 'script', $handle );
				$raw_text                   = (string) $node->textContent; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
				$preview_str                = function_exists( 'mb_strcut' ) ? mb_strcut( $raw_text, 0, self::PREVIEW_LIMIT, 'UTF-8' ) : substr( $raw_text, 0, self::PREVIEW_LIMIT );
				$asset['preview']           = trim( $preview_str );
				$asset['preview_truncated'] = strlen( $raw_text ) > self::PREVIEW_LIMIT;
				$asset['preview_lang']      = 'stylesheet' === $kind ? 'css' : ( 'data' === $kind ? 'json' : 'js' );
			}
			$rows[] = array_merge(
				$asset,
				array(
					'kind'            => $kind,
					'handle'          => $handle,
					'mode'            => implode( ', ', $mode ),
					'placement'       => $placement,
					'delayed'         => $delayed,
					'render_blocking' => $render_blocking,
					'duplicate'       => $duplicate,
				)
			);
		}

		arsort( $origins );
		uasort(
			$owners,
			static function ( $a, $b ) {
				$by_bytes = $b['bytes'] <=> $a['bytes'];
				return 0 !== $by_bytes ? $by_bytes : ( $b['count'] <=> $a['count'] );
			}
		);

		$largest = array_filter(
			$rows,
			static function ( $row ) {
				return is_int( $row['bytes'] ) && $row['bytes'] > 0;
			}
		);
		usort(
			$largest,
			static function ( $a, $b ) {
				return $b['bytes'] <=> $a['bytes'];
			}
		);
		$largest = array_slice( $largest, 0, 5 );

		return array(
			'rows'                  => $rows,
			'total'                 => $nodes->length,
			'duplicates'            => $duplicates,
			'inline_bytes'          => $inline,
			'inline_gzip_bytes'     => $inline_gzip,
			'known_bytes'           => $known,
			'known_gzip_bytes'      => $known_gzip,
			'unknown'               => $unknown,
			'script_count'          => $script_count,
			'style_count'           => $style_count,
			'data_count'            => $data_count,
			'delayed_count'         => $delayed_count,
			'render_blocking_count' => $blocking_count,
			'base'                  => $has_base,
			'origins'               => array_slice( $origins, 0, 10, true ),
			'owners'                => array_slice( $owners, 0, 10, true ),
			'largest'               => $largest,
			'dom'                   => self::dom_stats( $doc, $xpath ),
			'images'                => self::image_stats( $xpath ),
			'hints'                 => self::hint_stats( $xpath, $url ),
			'console_risks'         => array(
				'mixed_content'     => $mixed_content,
				'missing_local'     => $missing_local,
				'jquery_order_risk' => $jquery_risk,
			),
		);
	}
}
