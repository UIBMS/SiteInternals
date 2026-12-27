<?php
/** Disposable native WordPress/MariaDB contract for COM-01. */
use UIBMS\WPInternals\Security\ClientAddress;
use UIBMS\WPInternals\Security\LoginCounter;
use UIBMS\WPInternals\Security\LoginLimits;
use UIBMS\WPInternals\Security\Policy;

if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'site_internals_ci' !== DB_NAME || 'https://localhost' !== get_option( 'home' ) ) {
    throw new RuntimeException( 'Only the disposable CI installation may run this fixture.' );
}
require_once WP_PLUGIN_DIR . '/site-internals/src/Security/class-loginlimits.php';
require_once WP_PLUGIN_DIR . '/site-internals/src/Security/class-clientaddress.php';
function com01_assert( $condition, string $message ): void {
    if ( ! $condition ) {
        throw new RuntimeException( $message );
    }
}
global $wpdb;
$table = $wpdb->prefix . 'uibms_wpi_login_counter';
$rules = array( 'rate' => '1', 'lockout' => '1' );
$key = hash( 'sha256', 'concurrent-fixture' );
$now = 2000000000;
$phase = getenv( 'COM01_PHASE' );
$dir = getenv( 'COM01_DIR' );
$_SERVER['HTTPS'] = 'on';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';

if ( 'setup' === $phase ) {
    wp_set_current_user( 0 );
    com01_assert( ! LoginCounter::provision() && ! LoginCounter::ready(), 'Guest provisioning rejected' );
    wp_set_current_user( 1 );
    com01_assert( Policy::allowed(), 'Administrator permission' );
    com01_assert( 'saved' === Policy::mutate( Policy::revision( Policy::read() ), 'client', '', '', 'direct' ), 'Direct address configuration saved' );
    com01_assert( 'saved' === Policy::mutate( Policy::revision( Policy::read() ), 'toggle', 'rate', '1', '' ), 'First authorized enablement' );
    com01_assert( 'saved' === Policy::mutate( Policy::revision( Policy::read() ), 'toggle', 'lockout', '1', '' ), 'Lockout enablement' );
    com01_assert( LoginCounter::ready() && LoginCounter::available(), 'Schema and readiness persisted' );
    echo "PASS: authorized native enablement\n";
} elseif ( 'reserve' === $phase || 'release' === $phase ) {
    $id = getenv( 'COM01_WORKER' );
    touch( "$dir/$phase-ready-$id" );
    $deadline = microtime( true ) + 30;
    while ( ! file_exists( "$dir/$phase-go" ) ) {
        com01_assert( microtime( true ) < $deadline, 'Concurrent workers timed out at barrier' );
        usleep( 10000 );
    }
    if ( 'reserve' === $phase ) {
        $result = LoginCounter::reserve( $key, $rules, $now );
        file_put_contents( "$dir/result-$id", wp_json_encode( $result ) );
    } else {
        $claim = json_decode( file_get_contents( "$dir/result-$id" ), true );
        if ( 'reserved' === $claim['status'] ) {
            LoginCounter::release( $key, $claim['short_until'], $claim['long_until'] );
        }
    }
} elseif ( 'verify-reservations' === $phase ) {
    com01_assert( isset( Policy::read()['rules']['rate'], Policy::read()['rules']['lockout'] ) && LoginCounter::ready(), 'Fresh request sees saved controls' );
    $accepted = 0;
    foreach ( glob( "$dir/result-*" ) as $file ) {
        $result = json_decode( file_get_contents( $file ), true );
        com01_assert( in_array( $result['status'], array( 'reserved', 'limited', 'busy' ), true ), 'Unexpected concurrent result' );
        $accepted += 'reserved' === $result['status'] ? 1 : 0;
    }
    $row = $wpdb->get_row( $wpdb->prepare( 'SELECT short_count, long_count FROM %i WHERE peer_key = %s', $table, $key ), ARRAY_A );
    com01_assert( 12 === count( glob( "$dir/result-*" ) ) && $accepted > 0 && $accepted <= 5 && (int) $row['short_count'] === $accepted && (int) $row['long_count'] === $accepted, 'Concurrent admissions match committed counter and threshold' );
    echo "PASS: $accepted of 12 concurrent admissions reserved, all others safely limited or busy\n";
} elseif ( 'verify-release' === $phase ) {
    $row = $wpdb->get_row( $wpdb->prepare( 'SELECT short_count, long_count FROM %i WHERE peer_key = %s', $table, $key ), ARRAY_A );
    $accepted = 0;
    foreach ( glob( "$dir/result-*" ) as $file ) {
        $accepted += 'reserved' === json_decode( file_get_contents( $file ), true )['status'] ? 1 : 0;
    }
    com01_assert( (int) $row['short_count'] >= 0 && (int) $row['short_count'] < $accepted && $row['short_count'] === $row['long_count'], 'Concurrent settlement preserves nonnegative equal counters; uncertain releases remain counted' );
    $sequential = hash( 'sha256', 'sequential-fixture' );
    $claim = LoginCounter::reserve( $sequential, $rules, $now );
    com01_assert( 'reserved' === $claim['status'], 'Single reservation' );
    LoginCounter::release( $sequential, $claim['short_until'], $claim['long_until'] );
    $count = $wpdb->get_var( $wpdb->prepare( 'SELECT long_count FROM %i WHERE peer_key = %s', $table, $sequential ) );
    com01_assert( 0 === (int) $count, 'Successful release decrements exactly one' );
    LoginCounter::reserve( hash( 'sha256', 'prune-fixture' ), $rules, $now + 1000 );
    com01_assert( null === $wpdb->get_var( $wpdb->prepare( 'SELECT peer_key FROM %i WHERE peer_key = %s', $table, $key ) ), 'Expired row pruned' );
    echo "PASS: native settlement and expiry cleanup\n";
} elseif ( 'migrate' === $phase ) {
    wp_set_current_user( 1 );
    $backup = $table . '_fixture';
    com01_assert( false !== $wpdb->query( $wpdb->prepare( 'RENAME TABLE %i TO %i', $table, $backup ) ), 'Isolate missing-table fixture' );
    try {
        com01_assert( 'unavailable' === LoginCounter::reserve( $key, $rules, $now )['status'], 'Missing storage distinguished from exhaustion' );
        delete_option( 'uibms_wpi_login_counter_schema' );
        wp_set_current_user( 0 );
        LoginCounter::upgrade();
        com01_assert( ! LoginCounter::ready(), 'Guest upgrade rejected' );
        wp_set_current_user( 1 );
        LoginCounter::upgrade();
        com01_assert( LoginCounter::ready() && LoginCounter::available(), 'Authorized opt-in upgrade provisions storage' );
    } finally {
        if ( LoginCounter::ready() ) {
            $wpdb->query( $wpdb->prepare( 'DROP TABLE %i', $table ) );
        }
        $wpdb->query( $wpdb->prepare( 'RENAME TABLE %i TO %i', $backup, $table ) );
    }
    echo "PASS: storage unavailable and existing opt-in migration\n";
} elseif ( 'login' === $phase ) {
    $GLOBALS['pagenow'] = 'wp-login.php';
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_SERVER['REMOTE_ADDR'] = '192.0.2.10';
    LoginLimits::register( $rules, Policy::read() );
    $user = wp_authenticate( 'fixture_admin', 'disposable-ci-admin' );
    com01_assert( $user instanceof WP_User, 'Native login succeeds under threshold' );
    do_action( 'wp_login', $user->user_login, $user );
    $peer = hash_hmac( 'sha256', inet_pton( '192.0.2.10' ), wp_salt( 'auth' ) );
    com01_assert( '0' === (string) $wpdb->get_var( $wpdb->prepare( 'SELECT long_count FROM %i WHERE peer_key = %s', $table, $peer ) ), 'Native successful login settled' );
    echo "PASS: WordPress native authentication success and settlement\n";
} elseif ( 'cloudflare' === $phase ) {
    wp_set_current_user( 1 );
    $_SERVER['REMOTE_ADDR'] = '173.245.48.1';
    $_SERVER['HTTP_CF_CONNECTING_IP'] = '8.8.8.8';
    add_filter( 'pre_http_request', static function ( $preempt, $args, $url ) {
        com01_assert( 'https://api.cloudflare.com/client/v4/ips' === $url, 'Unexpected external request' );
        return array( 'response' => array( 'code' => 200 ), 'body' => wp_json_encode( array( 'success' => true, 'result' => array( 'ipv4_cidrs' => array( '173.245.48.0/20' ), 'ipv6_cidrs' => array( '2400:cb00::/32' ) ) ) ) );
    }, 10, 3 );
    com01_assert( 'saved' === Policy::mutate( Policy::revision( Policy::read() ), 'client', '', '', 'cloudflare' ), 'Cloudflare configuration saved using fixture response' );
    com01_assert( 'saved' === Policy::mutate( Policy::revision( Policy::read() ), 'toggle', 'rate', '1', '' ), 'Rate control explicitly enabled with new client mode' );
} elseif ( 'cloudflare-read' === $phase ) {
    $_SERVER['REMOTE_ADDR'] = '173.245.48.1';
    $_SERVER['HTTP_CF_CONNECTING_IP'] = '8.8.8.8';
    $state = Policy::read();
    com01_assert( 'cloudflare' === $state['client']['mode'] && Policy::effective( $state, 'rate' ), 'Fresh Cloudflare setting and effective control confirmed' );
    $state['client']['expires'] = time() - 1;
    com01_assert( ! ClientAddress::ready( $state['client'] ) && ! Policy::effective( $state, 'rate' ), 'Expired list cannot authorize forwarded client' );
    echo "PASS: Cloudflare saved state, refresh and expiry (offline provider fixture)\n";
} else {
    throw new RuntimeException( 'Unknown COM-01 fixture phase' );
}
