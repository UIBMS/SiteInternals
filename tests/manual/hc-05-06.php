<?php
/** HC-05 and HC-06, only disposable files and a mock HTTP transport. */
use UIBMS\WPInternals\Security\Policy;
use UIBMS\WPInternals\Security\ServerRules;
use UIBMS\WPInternals\Support\ContentLayout;
use UIBMS\WPInternals\Support\ReferencePolicy;
use UIBMS\WPInternals\Diagnostics\WebStatus;
use UIBMS\WPInternals\Diagnostics\WebLogs;
use UIBMS\WPInternals\Diagnostics\Lifecycle;
use UIBMS\WPInternals\Diagnostics\CoreConfig;
use UIBMS\WPInternals\Diagnostics\CoreIntelligence;

if ( 'cli' !== PHP_SAPI || defined( 'ABSPATH' ) ) {
	exit( 1 );
}
define( 'ABSPATH', sys_get_temp_dir() . '/si-hc-' . bin2hex( random_bytes( 8 ) ) . '/' );
define( 'WP_CONTENT_DIR', ABSPATH . 'local-assets' );
define( 'WP_CONTENT_URL', 'https://fixture.invalid/local-assets' );
define( 'WP_PLUGIN_URL', WP_CONTENT_URL . '/plugins' );
define( 'WP_PLUGIN_DIR', WP_CONTENT_DIR . '/plugins' );
$src = dirname( __DIR__, 2 ) . '/site-internals/src/';
foreach ( array( 'Security/class-serverrules', 'Security/class-uploadini', 'Diagnostics/class-webstatus', 'Diagnostics/class-weblogs', 'Support/class-referencepolicy', 'Diagnostics/class-lifecycle', 'Diagnostics/class-coreconfig', 'Diagnostics/class-coreintelligence' ) as $file ) {
	require_once $src . $file . '.php';
}
function hc251( $condition, $case ) {
	if ( ! $condition ) {
		throw new RuntimeException( $case );
	}
}
function get_option( $key ) { return 'https://fixture.invalid'; }
function wp_upload_dir() { return $GLOBALS['uploads']; }
function __( $message ) { return $message; }
function wp_remote_get( $url, $args ) {
	hc251( 0 === $args['redirection'] && 1 === $args['timeout'] && 65537 === $args['limit_response_size'], 'Request budget' );
	$GLOBALS['requests'][] = $url;
	return false;
}
function is_wp_error( $result ) { return true; }

$dir = WP_CONTENT_DIR . '/uploads';
mkdir( $dir, 0700, true );
mkdir( WP_PLUGIN_DIR . '/sample', 0700, true );
$file = WP_PLUGIN_DIR . '/sample/sample.php';
file_put_contents( $file, 'fixture' );
try {
	$uploads = array( 'basedir' => $dir, 'baseurl' => WP_CONTENT_URL . '/uploads' );
	hc251( ServerRules::standard( 'upload_execution', array() ), 'Renamed content root' );
	hc251( 'local-assets/plugins' === Policy::source( 'plugins' ) && 'wp-includes' === Policy::source( 'includes' ), 'Asset sources' );
	hc251( ServerRules::plugin_source( 'sample/sample.php', array( 'sample/sample.php' => array() ) ), 'Plugin origin' );
	$method = new ReflectionMethod( UIBMS\WPInternals\Security\UploadIni::class, 'path' );
	if ( PHP_VERSION_ID < 80100 ) {
		$method->setAccessible( true );
	}
	hc251( $dir . '/.user.ini' === $method->invoke( null, '.user.ini' ), 'Per-directory handler' );
	$uploads['baseurl'] = 'https://other.invalid/local-assets/uploads';
	hc251( ! ServerRules::standard( 'upload_execution', array() ), 'Reject remote uploads' );
	$uploads['baseurl'] = WP_CONTENT_URL . '/uploads';
	$uploads['basedir'] = WP_PLUGIN_DIR;
	hc251( ! ServerRules::standard( 'upload_execution', array() ), 'Reject path mismatch' );
	$uploads['basedir'] = $dir;
	rmdir( $dir );
	if ( function_exists( 'symlink' ) && @symlink( WP_PLUGIN_DIR, $dir ) ) {
		hc251( ! ServerRules::standard( 'upload_execution', array() ) && null === $method->invoke( null, '.user.ini' ), 'Reject symlink' );
	}
	hc251( ! ContentLayout::matches( 'https://other.invalid' ), 'Reject origin mismatch' );
	$notes = $requests = array();
	WebStatus::read( 'nginx', $notes );
	WebStatus::read( 'apache', $notes );
	WebStatus::read( 'unknown', $notes );
	define( 'UIBMS_WS_STATUS_PORT', 9090 );
	WebStatus::read( 'angie', $notes );
	hc251( array( 'http://127.0.0.1:8085/nginx_status', 'http://127.0.0.1:80/server-status?auto', 'http://127.0.0.1:9090/nginx_status' ) === $requests, 'Loopback restrictions' );
	define( 'UIBMS_WS_LOG_TIMEZONE', 'invalid/timezone' );
	hc251( array() === WebLogs::errors( 'fixture', time(), false ), 'Invalid timezone' );
	hc251( 256 === ReferencePolicy::DATABASE_SAMPLE_V1 && 80300 === ReferencePolicy::PHP_BASELINE_V1 && 604800 === ReferencePolicy::ADVISORY_SECONDS && 180 === ReferencePolicy::LIFECYCLE_DAYS, 'Historical reference values' );
	$review = new DateTimeImmutable( Lifecycle::REVIEWED, new DateTimeZone( 'UTC' ) );
	hc251( Lifecycle::fresh( $review->modify( '+180 days' ) ) && ! Lifecycle::fresh( $review->modify( '+181 days' ) ) && ! Lifecycle::fresh( $review->modify( '-1 day' ) ), 'Lifecycle freshness window' );
	hc251( 1048576 === CoreIntelligence::MAX_RESPONSE && 1200 === CoreIntelligence::MAX_ADVISORIES && 50 === CoreIntelligence::NVD_PAGE && 10 === CoreIntelligence::NVD_MAX_PAGES && 6 === CoreIntelligence::NVD_PAGE_INTERVAL, 'Provider budgets' );
	foreach ( CoreConfig::ENDPOINTS as $endpoint ) {
		$parts = parse_url( $endpoint );
		hc251( 'https' === $parts['scheme'] && in_array( $parts['host'], array( 'api.wordpress.org', 'www.wpvulnerability.net', 'services.nvd.nist.gov' ), true ) && ! array_intersect( array_keys( $parts ), array( 'user', 'pass', 'port', 'fragment' ) ), 'Trusted provider' );
	}
	echo "HC-05 and HC-06 checks passed\n";
} finally {
	if ( is_link( $dir ) ) {
		unlink( $dir );
	} elseif ( is_dir( $dir ) ) {
		rmdir( $dir );
	}
	unlink( $file );
	rmdir( dirname( $file ) );
	rmdir( WP_PLUGIN_DIR );
	rmdir( WP_CONTENT_DIR );
	rmdir( ABSPATH );
}
