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

	const BODY_LIMIT = 524288;
	const ROW_LIMIT  = 160;
	const PAGE_LIMIT = 50;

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
	 * One bounded result page; a lookahead row indicates more matching content.
	 *
	 * @param string $search Search.
	 * @param string $type Type.
	 * @param int    $number Number.
	 * @return array
	 */
	public static function pages( string $search = '', string $type = 'all', int $number = 1 ): array {
		if ( ! self::permitted() || strlen( $search ) > 100 || ! in_array( $type, array( 'all', 'page', 'post' ), true ) || $number < 1 || $number > 1000 ) {
			return array();
		}
		return get_posts(
			array(
				'post_type'              => 'all' === $type ? array( 'page', 'post' ) : $type,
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
		if ( ! $post instanceof \WP_Post || ! in_array( $post->post_type, array( 'page', 'post' ), true ) || 'publish' !== $post->post_status || '' !== $post->post_password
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
			$plain = ( 'post' === $post->post_type ? 'p=' : 'page_id=' ) . $choice;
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
				'label'  => '',
				'source' => 'unknown',
				'bytes'  => null,
				'key'    => '',
			);
		}
		$url    = \WP_Http::make_absolute_url( $raw, $page );
		$p      = wp_parse_url( $url );
		$origin = wp_parse_url( $page );
		if ( ! is_array( $p ) || ! is_array( $origin ) || self::origin( $p ) === '' ) {
			return array(
				'label'  => '',
				'source' => 'unknown',
				'bytes'  => null,
				'key'    => '',
			);
		}
		$same = self::origin( $p ) === self::origin( $origin );
		$path = $p['path'] ?? '/';
		$key  = hash( 'sha256', self::origin( $p ) . $path . '?' . ( $p['query'] ?? '' ) );
		if ( ! $same ) {
			return array(
				'label'  => substr( $p['host'], 0, 253 ),
				'source' => 'external',
				'bytes'  => null,
				'key'    => $key,
			);
		}
		$label = substr( $path, 0, 320 );
		$roots = array(
			array( plugins_url( '/' ), WP_PLUGIN_DIR, 'plugin' ),
			array( get_theme_root_uri(), get_theme_root(), 'theme' ),
			array( includes_url( '/' ), ABSPATH . WPINC, 'core' ),
		);
		foreach ( $roots as $root ) {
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
			$dir   = realpath( $root[1] );
			$file  = false === $dir ? false : realpath( $dir . DIRECTORY_SEPARATOR . $relative );
			$bytes = null;
			if ( false !== $file && strpos( $file, $dir . DIRECTORY_SEPARATOR ) === 0 && is_file( $file ) && is_readable( $file ) ) {
				// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Native bounded file-size probe; false is treated as unavailable, and a denied path must not enter PHP output.
				$n = @filesize( $file );
				if ( is_int( $n ) && $n >= 0 ) {
					$bytes = $n;
				}
			}
			return array(
				'label'  => $label,
				'source' => $root[2],
				'bytes'  => $bytes,
				'key'    => $key,
			);
		}
		return array(
			'label'  => $label,
			'source' => 'local',
			'bytes'  => null,
			'key'    => $key,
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
		$result               = self::parse( $body, $url );
		$result['html_bytes'] = strlen( $body );
		$result['request_ms'] = (int) round( ( microtime( true ) - $start ) * 1000 );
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
		$nodes = $xpath->query( '//script|//style|//link[contains(concat(" ",normalize-space(translate(@rel,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz"))," ")," stylesheet ")]' );
		if ( false === $nodes ) {
			return array( 'error' => 'parser' );
		}
		$rows       = array();
		$seen       = array();
		$duplicates = 0;
		$inline     = 0;
		$known      = 0;
		$unknown    = 0;
		// Base tags change relative resource resolution; report those as unknown instead of guessing.
		$has_base = $doc->getElementsByTagName( 'base' )->length > 0;
		foreach ( $nodes as $node ) {
			if ( count( $rows ) >= self::ROW_LIMIT ) {
				break;
			}
			// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Native DOMNode property is defined by the PHP DOM API, not by Site Internals.
			$tag  = $node->nodeName;
			$kind = 'script' === $tag ? 'script' : 'stylesheet';
			$raw  = $node->getAttribute( 'script' === $tag ? 'src' : 'href' );
			$mode = array();
			foreach ( array( 'async', 'defer', 'nomodule' ) as $flag ) {
				if ( $node->hasAttribute( $flag ) ) {
					$mode[] = $flag;
				}
			}
			if ( $node->getAttribute( 'type' ) === 'module' ) {
				$mode[] = 'module';
			}
			if ( 'script' === $tag && $node->hasAttribute( 'type' ) && ! in_array( strtolower( trim( $node->getAttribute( 'type' ) ) ), array( '', 'module', 'text/javascript', 'application/javascript' ), true ) ) {
				$mode[] = 'nonstandard-type';
			}
			$id     = $node->getAttribute( 'id' );
			$handle = preg_match( '/\A[A-Za-z0-9_.-]{1,100}\z/D', $id ) ? $id : '';
			if ( ( 'script' === $tag && ! $node->hasAttribute( 'src' ) ) || 'style' === $tag ) {
				// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Native DOMNode property is defined by the PHP DOM API, not by Site Internals.
				$size    = strlen( $node->textContent );
				$inline += $size;
				$asset   = array(
					'label'  => '',
					'source' => 'inline',
					'bytes'  => $size,
					'key'    => '',
				);
			} else {
				$asset = $has_base && ! preg_match( '~^https?://~i', $raw ) ? array(
					'label'  => '',
					'source' => 'unknown',
					'bytes'  => null,
					'key'    => '',
				) : self::asset( $raw, $url, $kind );
				if ( null === $asset['bytes'] ) {
					++$unknown;
				} elseif ( ! isset( $seen[ $asset['key'] ] ) ) {
					$known += $asset['bytes'];
				}
			}
			$duplicate = '' !== $asset['key'] && isset( $seen[ $asset['key'] ] );
			if ( $duplicate ) {
				++$duplicates;
			}
			if ( '' !== $asset['key'] ) {
				$seen[ $asset['key'] ] = true;
			}
			unset( $asset['key'] );
			if ( 'inline' === $asset['source'] ) {
				$asset['identity'] = self::inline_identity( $node, $kind, $handle );
			}
			$rows[] = array_merge(
				$asset,
				array(
					'kind'      => $kind,
					'handle'    => $handle,
					'mode'      => implode( ', ', $mode ),
					'duplicate' => $duplicate,
				)
			);
		}
		return array(
			'rows'         => $rows,
			'total'        => $nodes->length,
			'duplicates'   => $duplicates,
			'inline_bytes' => $inline,
			'known_bytes'  => $known,
			'unknown'      => $unknown,
			'base'         => $has_base,
		);
	}
}
