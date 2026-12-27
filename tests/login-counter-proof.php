<?php
/** Local database contract and WordPress hook proof with a disposable wpdb double. */
define( 'ABSPATH', __DIR__ . '/' );
define( 'WP_CONTENT_DIR', __DIR__ . '/fixtures/nonexistent-content' );
define( 'ARRAY_A', 'ARRAY_A' );

$GLOBALS['com01_options'] = array();
$GLOBALS['com01_hooks']   = array();
$GLOBALS['com01_admin']   = true;
$GLOBALS['com01_caps']    = true;
$GLOBALS['com01_ajax']    = false;

function get_option( $key, $default = false ) { return $GLOBALS['com01_options'][ $key ] ?? $default; }
function update_option( $key, $value, $autoload = null ) { $GLOBALS['com01_options'][ $key ] = $value; }
function is_multisite() { return false; }
function is_admin() { return $GLOBALS['com01_admin']; }
function current_user_can( $cap ) { return $GLOBALS['com01_caps']; }
function wp_doing_ajax() { return $GLOBALS['com01_ajax']; }
function add_filter( $hook, $callback, $priority = 10, $args = 1 ) { $GLOBALS['com01_hooks'][ $hook ][ $priority ] = array( $callback, $args ); }
function add_action( $hook, $callback, $priority = 10, $args = 1 ) { add_filter( $hook, $callback, $priority, $args ); }
function wp_salt( $scheme ) { return 'com01-disposable-fixture'; }
function wp_unslash( $text ) { return stripslashes( $text ); }
function sanitize_text_field( $text ) { return $text; }
function __( $message, $domain ) { return $message; }
final class WP_Error {
	public $code;
	public function __construct( $code, $message ) { $this->code = $code; }
}

require dirname( __DIR__ ) . '/site-internals/src/Security/class-loginlimits.php';
use UIBMS\WPInternals\Security\LoginCounter;
use UIBMS\WPInternals\Security\LoginLimits;
use UIBMS\WPInternals\Security\ClientAddress;

function require_result( $condition, string $message ): void {
	if ( ! $condition ) {
		throw new RuntimeException( $message );
	}
}

final class FixtureDb {
	public $prefix = 'wp_fixture_';
	public $last_error = '';
	public $rows = array();
	public $race = false;
	public $fail = false;
	public $fail_write = '';
	public $provisioned = false;
	public $queries = 0;

	public function suppress_errors( $value ) { return false; }

	public function prepare( $sql, ...$args ) {
		require_result( 'wp_fixture_uibms_wpi_login_counter' === $args[0], 'Only the prefixed owned table is addressed' );
		return array( preg_replace( '/\s+/', ' ', $sql ), $args );
	}

	public function get_row( array $statement, string $mode ): ?array {
		++$this->queries;
		if ( $this->fail || ! $this->provisioned ) {
			$this->last_error = 'fixture storage unavailable';
			return null;
		}
		$this->last_error = '';
		return $this->rows[ $statement[1][1] ?? '' ] ?? null;
	}

	public function query( array $statement ) {
		++$this->queries;
		list( $sql, $args ) = $statement;
		if ( $this->fail ) {
			$this->last_error = 'fixture storage unavailable';
			return false;
		}
		$this->last_error = '';
		if ( 0 === strpos( $sql, 'CREATE TABLE' ) ) {
			$this->provisioned = true;
			return 0;
		}
		if ( 0 === strpos( $sql, 'INSERT INTO' ) ) {
			$key = $args[1];
			if ( isset( $this->rows[ $key ] ) ) {
				return 0;
			}
			$this->rows[ $key ] = array( 'short_count' => 0, 'long_count' => 0, 'short_until' => 0, 'long_until' => $args[2], 'revision' => 0 );
			return 1;
		}
		if ( 0 === strpos( $sql, 'DELETE FROM' ) ) {
			$count = 0;
			foreach ( $this->rows as $key => $row ) {
				if ( $row['long_until'] <= $args[1] && $count < $args[2] ) {
					unset( $this->rows[ $key ] );
					++$count;
				}
			}
			return $count;
		}
		if ( 0 === strpos( $sql, 'UPDATE %i SET short_count = %d' ) ) {
			if ( '' !== $this->fail_write ) {
				$this->last_error = $this->fail_write;
				return false;
			}
			require_result( false !== strpos( $sql, 'WHERE peer_key = %s AND revision = %s AND long_until = %d' ), 'Reservation is compare-and-swap' );
			list( , $short, $long, $short_until, $long_until, $key, $revision, $old_until ) = $args;
			$row = &$this->rows[ $key ];
			if ( $this->race ) {
				$this->race = false;
				++$row['revision'];
				++$row['short_count'];
				++$row['long_count'];
			}
			if ( (string) $row['revision'] !== $revision || $row['long_until'] !== $old_until ) {
				return 0;
			}
			$row = array( 'short_count' => $short, 'long_count' => $long, 'short_until' => $short_until, 'long_until' => $long_until, 'revision' => $row['revision'] + 1 );
			return 1;
		}
		require_result( false !== strpos( $sql, 'WHERE peer_key = %s AND revision = %s' ), 'Successful release is guarded against replay' );
		list( , $short_until, $long_until, $key, $revision ) = $args;
		$row = &$this->rows[ $key ];
		if ( (string) $row['revision'] !== $revision ) {
			return 0;
		}
		if ( $short_until === $row['short_until'] && $row['short_count'] > 0 ) {
			--$row['short_count'];
		}
		if ( $long_until === $row['long_until'] && $row['long_count'] > 0 ) {
			--$row['long_count'];
		}
		++$row['revision'];
		return 1;
	}
}

$wpdb = new FixtureDb();
$key  = str_repeat( 'a', 64 );
$GLOBALS['com01_caps'] = false;
require_result( ! LoginCounter::provision() && 0 === $wpdb->queries, 'Unprivileged requests cannot provision storage' );
$GLOBALS['com01_caps'] = true;
require_result( 'unavailable' === LoginCounter::reserve( $key, array( 'rate' => '1' ), 1000 )['status'] && 0 === $wpdb->queries, 'Login cannot provision storage' );
require_result( LoginCounter::provision(), 'Authorized storage provisioning' );
$rules = array( 'rate' => '1', 'lockout' => '1' );
for ( $i = 0; $i < 4; ++$i ) {
	require_result( 'reserved' === LoginCounter::reserve( $key, $rules, 1000 )['status'], 'Attempt reserved within threshold' );
}
$wpdb->race = true;
require_result( 'limited' === LoginCounter::reserve( $key, $rules, 1000 )['status'], 'A simultaneous accepted reservation consumes the last slot' );
require_result( 5 === $wpdb->rows[ $key ]['short_count'], 'Concurrent update is preserved' );
$next = LoginCounter::reserve( $key, $rules, 1060 );
require_result( 'reserved' === $next['status'] && 6 === $wpdb->rows[ $key ]['long_count'], 'Short window rolls independently' );
LoginCounter::release( $key, $next['short_until'], $next['long_until'] );
require_result( 0 === $wpdb->rows[ $key ]['short_count'] && 5 === $wpdb->rows[ $key ]['long_count'], 'Successful login releases just its reservation' );
for ( $i = 0; $i < 5; ++$i ) {
	require_result( 'reserved' === LoginCounter::reserve( $key, $rules, 1060 )['status'], 'Long window permits its remaining attempts' );
}
require_result( 'limited' === LoginCounter::reserve( $key, $rules, 1120 )['status'], 'Long threshold remains active after the short window' );
require_result( 'reserved' === LoginCounter::reserve( $key, $rules, 1900 )['status'], 'Expired long window resets' );
for ( $i = 0; $i < 140; ++$i ) {
	require_result( 'reserved' === LoginCounter::reserve( hash( 'sha256', (string) $i ), $rules, 1900 )['status'], 'New clients are not discarded at the old aggregate cap' );
}
$wpdb->fail = true;
require_result( 'unavailable' === LoginCounter::reserve( $key, $rules, 1900 )['status'], 'Database error has a separate outcome' );
$wpdb->fail = false;
$wpdb->fail_write = 'Lock wait timeout exceeded';
require_result( 'busy' === LoginCounter::reserve( $key, $rules, 1900 )['status'], 'Known write contention defers authentication' );
$wpdb->fail_write = '';

$GLOBALS['pagenow'] = 'wp-login.php';
$_SERVER['REQUEST_METHOD'] = 'POST';
$_SERVER['REMOTE_ADDR'] = '2001:db8:14::11';
LoginLimits::register( $rules, array( 'client' => array( 'mode' => 'direct' ) ) );
require_result( 3 === $GLOBALS['com01_hooks']['authenticate'][1][1], 'Native early authentication hook receives credentials' );
$queries = $wpdb->queries;
$GLOBALS['com01_ajax'] = true;
LoginLimits::reserve( null, 'fixture', 'fixture-value' );
$GLOBALS['com01_ajax'] = false;
require_result( $queries === $wpdb->queries, 'AJAX login outside interactive scope' );
$peer = new ReflectionMethod( LoginLimits::class, 'peer' );
$peer->setAccessible( true );
$first = $peer->invoke( null );
$_SERVER['REMOTE_ADDR'] = '2001:db8:14::12';
require_result( $first === $peer->invoke( null ), 'Same IPv6 network shares a bucket' );
$_SERVER['REMOTE_ADDR'] = '2001:db8:15::12';
require_result( $first !== $peer->invoke( null ), 'Other IPv6 networks use separate buckets' );
require_result( null === LoginLimits::reserve( null, 'fixture', 'fixture-value' ), 'One eligible credential attempt reserved' );
$queries = $wpdb->queries;
LoginLimits::reserve( null, 'fixture', 'fixture-value' );
require_result( $queries === $wpdb->queries, 'One reservation per request' );
LoginLimits::succeeded();
$queries = $wpdb->queries;
LoginLimits::succeeded();
require_result( $queries === $wpdb->queries, 'Successful reservation settles once' );

require_result( ! ClientAddress::ready( array( 'mode' => 'cloudflare', 'expires' => time() - 3, 'ranges' => array( '1.1.1.0/24' ) ) ), 'Expired proxy ranges never establish trust' );
echo "PASS: native hooks, atomic counter contract, thresholds, saturation, expiry, authorization, trusted address scope and single settlement.\n";
