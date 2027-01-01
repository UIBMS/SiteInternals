<?php
/**
 * Isolated fixtures for AUD-FIX. Run in PHP CLI without a WordPress bootstrap.
 *
 * @package SiteInternals
 */

use UIBMS\WPInternals\Admin\EvidenceText;
use UIBMS\WPInternals\Admin\InfrastructureDiscovery as Discovery;
use UIBMS\WPInternals\Admin\PhpPerformance;
use UIBMS\WPInternals\Admin\WebServer as View;
use UIBMS\WPInternals\Diagnostics\DatabaseExplorer;
use UIBMS\WPInternals\Diagnostics\WebLogs;
use UIBMS\WPInternals\Diagnostics\WebServer;
use UIBMS\WPInternals\Support\PlatformEvidence;

if ( 'cli' !== PHP_SAPI || defined( 'ABSPATH' ) ) {
	exit( 1 );
}
define( 'ABSPATH', __DIR__ . '/' );
define( 'ARRAY_A', 'ARRAY_A' );
define( 'DAY_IN_SECONDS', 86400 );
$src = dirname( __DIR__, 2 ) . '/site-internals/src/';
require_once $src . 'Admin/class-webserver.php';
require_once $src . 'Admin/class-phpperformance.php';
require_once $src . 'Admin/class-textcatalog.php';
require_once $src . 'Admin/class-evidencetext.php';
require_once $src . 'Diagnostics/class-webserver.php';
require_once $src . 'Diagnostics/class-databaseexplorer.php';
require_once dirname( __DIR__ ) . '/iis-log-status.php';

function audit_check( $ok, $case ) {
	if ( ! $ok ) {
		throw new RuntimeException( $case );
	}
}
function __( $label, $domain = '' ) {
	return $label;
}
function esc_attr( $value ) {
	return (string) $value;
}
function sanitize_text_field( $value ) {
	return $value;
}
function wp_unslash( $value ) {
	return $value;
}
function apply_filters( $hook, $value ) {
	return 'uibms_site_internals_web_server_snapshot' === $hook ? array( 'site' => $GLOBALS['fixture'] ) : $value;
}
function current_user_can( $cap ) {
	return true;
}
function is_multisite() {
	return false;
}
function maybe_serialize( $value ) {
	return json_encode( $value );
}
function wp_cache_delete( $key, $group ) {
	return true;
}
function audit_call( $class, $method, ...$args ) {
	$callback = new ReflectionMethod( $class, $method );
	if ( PHP_VERSION_ID < 80100 ) {
		$callback->setAccessible( true );
	}
	return $callback->invoke( null, ...$args );
}

$_SERVER['SERVER_SOFTWARE'] = 'Microsoft-IIS/10.0';
foreach ( array( 'IIS_UrlRewriteModule' => '1', 'IIS_URLREWRITEMODULE' => 'ON' ) as $key => $value ) {
	$_SERVER[ $key ] = $value;
	audit_check( PlatformEvidence::iis()['rewrite'] && PlatformEvidence::probes()['iis-rewrite'], 'IIS indicators' );
	unset( $_SERVER[ $key ] );
}
audit_check( ! PlatformEvidence::iis()['rewrite'], 'Missing signal' );
$single = WebLogs::access( "#Fields: date time sc-status sc-bytes\n2026-12-31 11:59:30 101 0\n", $now, false );
foreach ( array( $stats, $single ) as $fixture ) {
	list( , $data ) = WebServer::snapshot();
	audit_check( 1 === $data['1xx'] && ( 5 === $fixture['requests'] ? '20%' : '0%' ) === $data['error_rate'], 'Traffic snapshot' );
	ob_start();
	audit_call( View::class, 'traffic_chart', $data );
	$html = ob_get_clean();
	audit_check( 5 === $fixture['requests'] ? 5 === substr_count( $html, 'width:20%' ) : 1 === substr_count( $html, 'width:100%' ), 'Traffic shares' );
}

$states = Discovery::classify(
	array( 'cpu' => true, 'cron-api' => true, 'web-4' => null, 'account-inodes' => false, 'fpm' => false ),
	array( 'cpu' => true, 'cron-api' => true, 'web-4' => null, 'account-inodes' => false, 'fpm' => false ),
	array( 'web-4' => 'available' )
);
audit_check( 'untested' === $states['web-4'] && 'provider' === $states['account-inodes'], 'Classification' );
audit_check( '1 of 1 measurement sources available · 1 of 1 interfaces observed · 1 provider only · 1 skipped · 1 inapplicable · 0 to recheck' === Discovery::coverage( $states ), 'Applicable counts' );
foreach ( array( 'core.https' => 'helper', 'core.audit_urls' => 'unverified' ) as $id => $expected ) {
	$rows = EvidenceText::rows( array( 'check_id' => $id, 'evidence' => '{"both_urls_https":true}' ) );
	audit_check( false !== strpos( $rows[0][0], $expected ), 'Address provenance' );
}
$old = array( 'status' => 'information', 'code' => 'runtime_php_active', 'measured_at' => gmdate( 'Y-m-d H:i:s' ), 'evidence' => json_encode( array( 'php_version_id' => PHP_VERSION_ID - 1 ) ) );
$kpi = audit_call( PhpPerformance::class, 'kpi_runtime', array( 'runtime.lifecycle' => $old ) );
audit_check( 'Refresh required' === $kpi['badge'] && PHP_SAPI === $kpi['sub'], 'Old PHP record' );

/** Simulate the option mutation and metadata results without connecting to a database. */
class AuditDatabase {
	public $prefix = 'wp_';
	public $options = 'wp_options';
	public $posts = 'wp_posts';
	public $postmeta = 'wp_postmeta';
	public $comments = 'wp_comments';
	public $commentmeta = 'wp_commentmeta';
	public $terms = 'wp_terms';
	public $termmeta = 'wp_termmeta';
	public $term_relationships = 'wp_term_relationships';
	public $term_taxonomy = 'wp_term_taxonomy';
	public $last_error = '';
	public $rows = array();
	public $stored = null;
	public $fail = false;
	public function suppress_errors( $enabled ) {
		return false;
	}
	public function esc_like( $value ) {
		return $value;
	}
	public function prepare( $query, ...$args ) {
		return false !== strpos( $query, 'option_value = %s' ) || 0 === strpos( $query, 'INSERT IGNORE' ) ? $args : $query;
	}
	public function query( $args ) {
		if ( $this->fail ) {
			return false;
		}
		if ( $this->stored !== ( $args[3] ?? null ) ) {
			return 0;
		}
		$this->stored = $args[ isset( $args[3] ) ? 1 : 2 ];
		return 1;
	}
	public function get_results( $query ) {
		$this->last_error = $this->fail ? 'denied' : '';
		return $this->fail ? null : $this->rows;
	}
	public function get_var( $query ) {
		return $this->fail ? null : '0';
	}
	public function get_row( $query ) {
		return $this->fail ? null : array( 'cnt' => 0, 'bytes' => 0 );
	}
}
$wpdb = new AuditDatabase();
$a    = array( 'worker' => 'A' );
$b    = array( 'worker' => 'B' );
audit_check( audit_call( Discovery::class, 'transition', $wpdb, null, $a ), 'First owner' );
audit_check( ! audit_call( Discovery::class, 'transition', $wpdb, null, $b ), 'Concurrent insert' );
audit_check( audit_call( Discovery::class, 'transition', $wpdb, $a, $b ), 'Takeover' );
audit_check( ! audit_call( Discovery::class, 'transition', $wpdb, $a, array() ), 'Stale release' );
foreach ( array( false, true ) as $failed ) {
	$wpdb->fail = $failed;
	$counts     = DatabaseExplorer::exact_counts( $wpdb );
	foreach ( array( 'options_rows', 'autoload_bytes', 'total_cleanable' ) as $key ) {
		audit_check( ( $failed ? null : 0 ) === $counts[ $key ], $key );
	}
}
audit_check( ! DatabaseExplorer::tables( $wpdb, $partial ) && $partial, 'Metadata denied' );
$wpdb->fail = false;
for ( $i = 1; $i <= 251; ++$i ) {
	$wpdb->rows[] = array( 'TABLE_NAME' => 'wp_example_' . $i, 'DATA_LENGTH' => 0, 'INDEX_LENGTH' => 0, 'ENGINE' => 'InnoDB', 'TABLE_COLLATION' => 'utf8mb4_general_ci' );
	if ( $i >= 250 ) {
		$tables = DatabaseExplorer::tables( $wpdb, $partial );
		audit_check( 250 === count( $tables ) && ( $i > 250 ) === $partial && 0 === $tables[0]['total'], 'Metadata boundary' );
	}
}
