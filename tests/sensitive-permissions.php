<?php
/** SRV-10C. Only inert files inside a newly-created disposable site. */
use UIBMS\WPInternals\Security\SensitivePermissions;

if ( 'cli' !== PHP_SAPI || defined( 'ABSPATH' ) ) {
	exit( 1 );
}
define( 'ABSPATH', sys_get_temp_dir() . '/si-modes-' . bin2hex( random_bytes( 8 ) ) . '/' );
define( 'WP_CONTENT_DIR', ABSPATH . 'wp-content' );
require_once dirname( __DIR__ ) . '/site-internals/src/Security/class-sensitivepermissions.php';

function wp_clear_scheduled_hook( $hook ) {
	if ( SensitivePermissions::HOOK !== $hook ) {
		throw new RuntimeException( 'Unexpected schedule' );
	}
}
function check_mode( $ok, $message ) {
	if ( ! $ok ) {
		throw new RuntimeException( $message );
	}
}
function permissions_for( $file ) {
	clearstatcache();
	return fileperms( ABSPATH . $file ) & 0777;
}

check_mode( mkdir( WP_CONTENT_DIR, 0755, true ), 'temporary site' );
$items = array(
	'wp-config.php'         => 0640,
	'wp-config.test.bak'    => 0644,
	'.env.production'      => 0644,
	'wp-content/debug.log'  => 0644,
	'wp-content/style.css'  => 0644,
	'debug.log.old'         => 0400,
);
try {
	foreach ( $items as $file => $mode ) {
		file_put_contents( ABSPATH . $file, 'inert' );
		chmod( ABSPATH . $file, $mode );
	}
	mkdir( ABSPATH . '.git', 0755 );
	chmod( ABSPATH . '.git', 0755 );
	$uid = fileowner( ABSPATH . 'wp-config.php' );
	$state = array();
	$job = new SensitivePermissions();
	check_mode( ! $job->protect( $uid + 1, $state ), 'foreign owner refused' );
	file_put_contents( ABSPATH . '.htpasswd', 'inert' );
	chmod( ABSPATH . '.htpasswd', 0644 );
	check_mode( ! $job->protect( $uid, $state ), 'shared authentication preserved' );
	unlink( ABSPATH . '.htpasswd' );
	if ( @symlink( WP_CONTENT_DIR . '/style.css', ABSPATH . '.env' ) ) {
		check_mode( ! $job->protect( $uid, $state ), 'symlink refused' );
		unlink( ABSPATH . '.env' );
	}
	if ( @link( WP_CONTENT_DIR . '/style.css', ABSPATH . '.env' ) ) {
		check_mode( ! $job->protect( $uid, $state ), 'hard link refused' );
		unlink( ABSPATH . '.env' );
	}
	check_mode( ! $state && 0644 === permissions_for( 'wp-config.test.bak' ), 'preflight left modes alone' );
	check_mode( $job->protect( $uid, $state ) && SensitivePermissions::intact( $state['sensitive_modes'] ), 'activation' );
	check_mode( 0700 === permissions_for( '.git' ) && 0644 === permissions_for( 'wp-content/style.css' ), 'directory and CSS' );
	check_mode( 0600 === permissions_for( 'wp-config.php' ) && 0400 === permissions_for( 'debug.log.old' ), 'no extra rights' );
	check_mode( $job->rollback(), 'failed activation rollback' );
	foreach ( $items as $file => $mode ) {
		check_mode( $mode === permissions_for( $file ), 'restored original mode' );
	}
	$state = array();
	check_mode( $job->protect( $uid, $state ), 'activate again' );
	$job->commit();
	$disable = new SensitivePermissions();
	check_mode( $disable->restore( $state['sensitive_modes'] ) && $disable->rollback(), 'failed disable rollback' );
	check_mode( 0600 === permissions_for( 'wp-config.php' ), 'configuration protected again' );
	chmod( ABSPATH . '.env.production', 0400 );
	rename( ABSPATH . 'wp-config.test.bak', ABSPATH . 'retired' );
	file_put_contents( ABSPATH . 'wp-config.test.bak', 'replacement' );
	chmod( ABSPATH . 'wp-config.test.bak', 0600 );
	$restore = new SensitivePermissions();
	check_mode( $restore->restore( $state['sensitive_modes'] ), 'restore' );
	$restore->commit();
	check_mode( 0400 === permissions_for( '.env.production' ) && 0600 === permissions_for( 'wp-config.test.bak' ), 'no changes to edits or replacements' );
	check_mode( 0640 === permissions_for( 'wp-config.php' ) && 0755 === permissions_for( '.git' ), 'unmodified original restored' );
	echo "PASS permission preflight, exact ownership, rollback and restoration\n";
} finally {
	foreach ( array_merge( array_keys( $items ), array( '.htpasswd', '.env', 'retired' ) ) as $file ) {
		if ( is_link( ABSPATH . $file ) || is_file( ABSPATH . $file ) ) {
			unlink( ABSPATH . $file );
		}
	}
	rmdir( ABSPATH . '.git' );
	rmdir( WP_CONTENT_DIR );
	rmdir( ABSPATH );
}
