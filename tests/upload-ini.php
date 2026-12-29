<?php
/** SRV-10B. Disposable ownership and configuration name checks. */
use UIBMS\WPInternals\Security\UploadIni;

if ( 'cli' !== PHP_SAPI || defined( 'ABSPATH' ) ) {
	exit( 1 );
}
define( 'ABSPATH', sys_get_temp_dir() . '/si-ini-' . bin2hex( random_bytes( 8 ) ) . '/' );
require_once dirname( __DIR__ ) . '/site-internals/src/Security/class-uploadini.php';

function wp_clear_scheduled_hook( $hook, $args ) {
	$GLOBALS['cancelled'][] = array( $hook, $args );
}

function check_ini( $ok ) {
	if ( ! $ok ) {
		throw new RuntimeException( 'Unexpected upload INI ownership or name result' );
	}
}

foreach ( array( '', false, '..', '/etc/php.ini', 'a/b', 'a\\b', '.htaccess', 'index.php', 'info.php.jpg', "test\n.ini", '.env' ) as $bad ) {
	check_ini( ! UploadIni::valid_name( $bad ) );
}
foreach ( array( '.user.ini', 'php.ini', '.tenant-settings.ini', 'myconf' ) as $good ) {
	check_ini( UploadIni::valid_name( $good ) );
}

$dir    = ABSPATH . 'wp-content/uploads';
$record = array( 'name' => '.tenant-settings.ini', 'token' => bin2hex( random_bytes( 16 ) ) );
$file   = $dir . '/' . $record['name'];
$body   = '; Site Internals uploads ' . $record['token'] . "\n" . 'auto_prepend_file = "'
	. dirname( __DIR__ ) . '/site-internals/src/Security/upload-guard.php"' . "\n";
check_ini( mkdir( $dir, 0700, true ) );
try {
	check_ini( ! UploadIni::stage() ); // CLI must never install an INI.
	file_put_contents( $file, $body . "; foreign change\n" );
	check_ini( ! UploadIni::remove( $record ) && file_get_contents( $file ) === $body . "; foreign change\n" );
	file_put_contents( $file, $body );
	check_ini( UploadIni::matches( $record ) );
	$next = array();
	check_ini( UploadIni::prepare( array( 'upload_ini' => $record ), $next ) );
	check_ini( ! file_exists( $file ) && UploadIni::rollback() && file_get_contents( $file ) === $body );
	// SRV-11. A malformed server marker must not lose the PHP guard.
	require_once dirname( __DIR__ ) . '/site-internals/src/Security/class-serverrules.php';
	$pending = $record + array( 'due' => time() + 10 );
	$state = array( 'managed' => array( 'upload_execution' ), 'upload_ini' => $pending );
	file_put_contents( ABSPATH . '.htaccess', "# BEGIN Site Internals Security\n" );
	check_ini( ! UIBMS\WPInternals\Security\ServerRules::deactivate( $state ) );
	check_ini( UploadIni::matches( $record ) && empty( $GLOBALS['cancelled'] ) );
	unlink( ABSPATH . '.htaccess' );
	check_ini( UploadIni::remove( $record ) && ! file_exists( $file ) );
	// If another tool already removed our file, do not recreate it on a failed disable.
	check_ini( UploadIni::prepare( $state, $next ) && UploadIni::rollback() && ! file_exists( $file ) );
	check_ini( UploadIni::prepare( $state, $next ) );
	UploadIni::commit();
	check_ini( $GLOBALS['cancelled'] === array( array( UploadIni::HOOK, array( $record['token'] ) ) ) );
	file_put_contents( $dir . '/external', $body );
	if ( @symlink( $dir . '/external', $file ) ) {
		check_ini( ! UploadIni::remove( $record ) && is_link( $file ) );
	}
	echo "PASS upload INI name, preservation, ownership, rollback and cleanup\n";
} finally {
	if ( is_link( $file ) || is_file( $file ) ) {
		unlink( $file );
	}
	if ( is_file( $dir . '/external' ) ) {
		unlink( $dir . '/external' );
	}
	rmdir( $dir );
	rmdir( dirname( $dir ) );
	rmdir( ABSPATH );
}
