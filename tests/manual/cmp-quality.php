<?php
/**
 * Local CMP-07 and CMP-08 regression fixtures.
 *
 * @package SiteInternals
 */

use UIBMS\WPInternals\Diagnostics\CoreFunctionCheck;
use UIBMS\WPInternals\Diagnostics\Frontend;
use UIBMS\WPInternals\Inspector\NativeStandards;
use UIBMS\WPInternals\Optimization\PolicySettings;
use UIBMS\WPInternals\Optimization\Settings;
use UIBMS\WPInternals\Security\Policy;

if ( 'cli' !== PHP_SAPI || defined( 'ABSPATH' ) ) {
	exit( 1 );
}
define( 'ABSPATH', __DIR__ . '/' );
$src = dirname( __DIR__, 2 ) . '/site-internals/src/';
require $src . 'Diagnostics/class-corefunctioncheck.php';
require $src . 'Diagnostics/class-frontend.php';
require $src . 'Optimization/class-policysettings.php';
require $src . 'Security/class-policy.php';
require $src . 'Inspector/class-nativestandards.php';

function cmp_quality( $ok, $label ) {
	if ( ! $ok ) {
		throw new RuntimeException( $label );
	}
}
function cmp_method( $class, $method, ...$args ) {
	$ref = new ReflectionMethod( $class, $method );
	if ( PHP_VERSION_ID < 80100 ) {
		$ref->setAccessible( true );
	}
	return $ref->invoke( null, ...$args );
}
function maybe_serialize( array $value ) {
	return serialize( $value );
}
function maybe_unserialize( $raw ) {
	return unserialize( $raw, array( 'allowed_classes' => false ) );
}
function wp_json_encode( $value, $flags = 0, $depth = 512 ) {
	return json_encode( $value, $flags, $depth );
}
function get_option( $key, $fallback = false ) {
	return 'active_plugins' === $key ? array( 'z', 'a' ) : $key;
}
function get_bloginfo( $key ) {
	return '7.2';
}
function home_url( $path ) {
	return 'https://example.test' . $path;
}
function __( $text, $domain ) {
	return $text;
}
function wp_parse_url( $url ) {
	return parse_url( $url );
}

$config = array( 'x' => true, 'rules' => array( 'nested' => array( 1, 'é', false ) ) );
$digest = hash( 'sha256', serialize( $config ) );
cmp_quality( Policy::revision( $config ) === $digest, 'Security revision changed' );
cmp_quality( PolicySettings::fingerprint( $config ) === $digest, 'Policy fingerprint changed' );
$context = array( '7.2', 'stylesheet', 'template', array( 'a', 'z' ), home_url( '/' ) );
cmp_quality( hash( 'sha256', serialize( $context ) ) === Settings::context(), 'Site fingerprint changed' );
$check = new CoreFunctionCheck( 'function.serialization' );
cmp_quality( 'healthy' === $check->run()->data()['status'], 'Serialization fixture' );

$db = new class() {
	public $options    = 'options';
	public $last_error = '';
	public $raw;
	public function prepare( $sql, $key ) {
		return $sql;
	}
	public function get_var( $sql ) {
		return $this->raw;
	}
};
$db->raw = serialize( $config );
cmp_quality( $config === cmp_method( Policy::class, 'read_policy_row', $db, Policy::OPTION ), 'Policy bytes rejected' );
foreach ( array( $db->raw . 'extra', 'a:1:{', serialize( array( new stdClass() ) ), 'a:2:{i:0;i:1;i:0;i:2;}' ) as $bad ) {
	$db->raw = $bad;
	cmp_quality( null === cmp_method( Policy::class, 'read_policy_row', $db, Policy::OPTION ), 'Malformed policy accepted' );
}

$html = '<html><head><style>:root{color:red}</style></head><body><!--abc--><div><script>jQuery(1)</script></div><script type="application/ld+json">{}</script></body></html>';
$page = cmp_method( Frontend::class, 'parse', $html, home_url( '/' ) );
cmp_quality( 3 === $page['total'] && 3 === $page['dom']['comment_bytes'] && 2 === $page['dom']['max_depth'], 'DOM metrics' );
cmp_quality( 'head' === $page['rows'][0]['placement'] && 'body' === $page['rows'][1]['placement'], 'DOM ancestry' );
cmp_quality( $page['console_risks']['jquery_order_risk'] && 'jQuery(1)' === $page['rows'][1]['preview'], 'Script evidence' );
cmp_quality( 'Structured data (JSON-LD)' === $page['rows'][2]['identity']['title'], 'Data script identity' );

$level  = ob_get_level();
$errors = error_reporting();
$xml    = libxml_use_internal_errors();
try {
	cmp_method(
		NativeStandards::class,
		'isolated',
		static function () {
			error_reporting( 0 );
			ob_start();
			echo 'discard';
			throw new RuntimeException( 'fixture' );
		}
	);
	throw new LogicException( 'Expected exception' );
} catch ( RuntimeException $error ) {
	cmp_quality( 'fixture' === $error->getMessage(), 'Wrong exception' );
}
cmp_quality( $errors === error_reporting() && $xml === libxml_use_internal_errors() && $level === ob_get_level(), 'Host state restoration' );
echo "CMP runtime and quality fixtures passed\n";
