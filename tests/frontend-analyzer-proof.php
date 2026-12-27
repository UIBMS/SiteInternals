<?php
/**
 * Isolated proof for Frontend::parse() engine accuracy upgrades (v0.0.187).
 * Exercises LiteSpeed delayed scripts, litespeed CSS root, SVG/template exclusions,
 * data/metadata separation, render-blocking & placement, DOM/images/hints/origins/owners.
 */
define( 'ABSPATH', sys_get_temp_dir() . '/wpi-fe-test/' );
define( 'WP_CONTENT_DIR', ABSPATH . 'wp-content' );
define( 'WP_PLUGIN_DIR', WP_CONTENT_DIR . '/plugins' );
define( 'WPMU_PLUGIN_DIR', WP_CONTENT_DIR . '/mu-plugins' );
define( 'WPMU_PLUGIN_URL', 'https://example.test/wp-content/mu-plugins' );
define( 'WPINC', 'wp-includes' );

function __( $s, $d = '' ) { return $s; }
function trailingslashit( $s ) { return rtrim( $s, '/' ) . '/'; }
function plugins_url( $p = '' ) { return 'https://example.test/wp-content/plugins/' . ltrim( $p, '/' ); }
function get_theme_root_uri() { return 'https://example.test/wp-content/themes'; }
function get_theme_root() { return WP_CONTENT_DIR . '/themes'; }
function includes_url( $p = '' ) { return 'https://example.test/wp-includes/' . ltrim( $p, '/' ); }
function content_url( $p = '' ) { return 'https://example.test/wp-content/' . ltrim( $p, '/' ); }
function wp_parse_url( $url ) { return parse_url( $url ); }
class WP_Http {
	public static function make_absolute_url( $maybe, $url ) {
		if ( preg_match( '~^https?://~i', $maybe ) ) {
			return $maybe;
		}
		if ( strpos( $maybe, '//' ) === 0 ) {
			return 'https:' . $maybe;
		}
		$p = parse_url( $url );
		return ( $p['scheme'] ?? 'https' ) . '://' . ( $p['host'] ?? 'example.test' ) . '/' . ltrim( $maybe, '/' );
	}
}

// Create temp real asset file inside wp-content/litespeed/css/
$css_dir = WP_CONTENT_DIR . '/litespeed/css';
if ( ! is_dir( $css_dir ) ) {
	mkdir( $css_dir, 0777, true );
}
$css_content = str_repeat( 'body{color:#222;margin:0;}', 100 );
file_put_contents( $css_dir . '/combined.css', $css_content );

require dirname( __DIR__ ) . '/site-internals/src/Diagnostics/class-frontend.php';

$method = new ReflectionMethod( UIBMS\WPInternals\Diagnostics\Frontend::class, 'parse' );
$method->setAccessible( true );

// 1. LiteSpeed + WooCommerce fixture.
$ls_html = '<!DOCTYPE html><html><head>'
	. '<link rel="preconnect" href="https://fonts.gstatic.com">'
	. '<link rel="preload" as="font" href="/wp-content/themes/twentytwentyfive/assets/font.woff2">'
	. '<link rel="stylesheet" href="/wp-content/litespeed/css/combined.css">'
	. '<script type="litespeed/javascript" data-src="/wp-content/plugins/woocommerce/assets/js/wc.js" id="woocommerce-js"></script>'
	. '<script src="https://cdn.example.net/tracker.js" async></script>'
	. '<script src="https://example.test/wp-includes/js/sync.js"></script>'
	. '<script type="application/ld+json">{"@context":"https://schema.org"}</script>'
	. '<script type="speculationrules">{"prefetch":[]}</script>'
	. '<style>:root{--a:1;}</style>'
	. '</head><body>'
	. '<svg><style>.icon{fill:red;}</style></svg>'
	. '<template><style>.tpl{display:none;}</style><img src="ignored.png"></template>'
	. '<img src="hero.webp" fetchpriority="high" alt="Hero">'
	. '<img src="card.jpg" loading="lazy" width="300" height="200">'
	. '<!-- hello comment -->'
	. '</body></html>';

$r = $method->invoke( null, $ls_html, 'https://example.test/' );

function assert_eq( $actual, $expected, $label ) {
	if ( $actual !== $expected ) {
		fwrite( STDERR, "FAIL [$label]: expected " . var_export( $expected, true ) . ', got ' . var_export( $actual, true ) . "\n" );
		exit( 1 );
	}
}

assert_eq( $r['style_count'], 2, 'LiteSpeed styles exclude svg/template' );
assert_eq( $r['script_count'], 3, 'Executable JS includes delayed external + async + sync' );
assert_eq( $r['data_count'], 2, 'JSON-LD and speculationrules counted as data' );
assert_eq( $r['delayed_count'], 1, 'Delayed LiteSpeed script detected' );
assert_eq( $r['render_blocking_count'], 2, 'Sync head CSS + sync head JS are render-blocking' );
assert_eq( $r['known_bytes'], strlen( $css_content ), 'LiteSpeed CSS disk size resolved' );
assert_eq( $r['known_gzip_bytes'] > 0, true, 'LiteSpeed CSS gzip size estimated' );
assert_eq( $r['origins']['cdn.example.net'] ?? 0, 1, 'Third-party origin captured' );
assert_eq( isset( $r['owners']['cache:litespeed'] ), true, 'Owner cache:litespeed attributed' );
assert_eq( isset( $r['owners']['plugin:woocommerce'] ), true, 'Owner plugin:woocommerce attributed' );
assert_eq( $r['images']['total'], 2, 'Template image excluded' );
assert_eq( $r['images']['missing_dimensions'], 1, 'Missing width/height detected' );
assert_eq( $r['images']['missing_alt'], 1, 'Missing alt detected' );
assert_eq( $r['images']['lazy_loaded'], 1, 'Lazy image detected' );
assert_eq( $r['images']['fetchpriority_high'], 1, 'fetchpriority=high detected' );
assert_eq( $r['images']['modern_format'], 1, 'WebP modern format detected' );
assert_eq( $r['hints']['preload'], 1, 'Preload hint detected' );
assert_eq( $r['hints']['preconnect'], 1, 'Preconnect hint detected' );
assert_eq( $r['hints']['font_hints'], 1, 'Font preload detected' );
assert_eq( $r['dom']['comments'], 1, 'HTML comment counted' );

// Verify delayed script is NOT misclassified as inline.
$wc_row = null;
foreach ( $r['rows'] as $row ) {
	if ( 'woocommerce-js' === $row['handle'] ) {
		$wc_row = $row;
		break;
	}
}
assert_eq( $wc_row !== null, true, 'woocommerce-js row present' );
assert_eq( $wc_row['source'], 'plugin', 'woocommerce-js classified as plugin, not inline' );
assert_eq( $wc_row['delayed'], true, 'woocommerce-js flagged delayed' );
assert_eq( $wc_row['render_blocking'], false, 'delayed script not render-blocking' );

// Clean up temp fixture.
@unlink( $css_dir . '/combined.css' );
@rmdir( $css_dir );
@rmdir( WP_CONTENT_DIR . '/litespeed' );
@rmdir( WP_CONTENT_DIR );
@rmdir( ABSPATH );

echo "PASS: Frontend::parse() LiteSpeed delayed scripts, cache roots, data separation, render-blocking, owners, origins, DOM/images/hints.\n";
