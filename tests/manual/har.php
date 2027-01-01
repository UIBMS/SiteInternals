<?php
/** Standalone, synthetic HAR provider and rendering checks. */
use UIBMS\WPInternals\Support\AccountQuotas as Q;
use UIBMS\WPInternals\Admin\InfrastructureDiscovery as Discovery;
if ( 'cli' !== PHP_SAPI || defined( 'ABSPATH' ) ) {
	exit( 1 );
}
define( 'DAY_IN_SECONDS', 86400 );
function get_current_blog_id() {
	return 1;
}
require dirname( __DIR__ ) . '/infrastructure.php';

$now = time();
$values = array( 1963782144, 42949672960, 40985890816, 72215, 500000, 427785 );
$sample = json_encode( array( 'VERSION' => '2.5', 'data' => $values ) );
$q = Q::decode( $sample, $now );
expect( 4.57 === $q['disk']['percent'] && 14.44 === $q['inodes']['percent'], 'HAR-01 ratios' );
expect( ! Q::decode( str_replace( '2.5', '3.0', $sample ), $now ), 'Unknown cache version' );
expect( ! Q::decode( '{', $now ), 'Malformed cache' );
expect( ! Q::decode( '{"VERSION":"2.5","data":{"0":1,"1":2,"2":1,"3":2,"4":3,"5":1}}', $now ), 'No object coercion' );
foreach ( array( -1, 0, '500000', null, 2.5, 499999, true ) as $bad ) {
	$broken = $values;
	$broken[4] = $bad;
	expect( ! Q::normalize( $broken, $now, 'linux' ), 'Bad or ambiguous limits' );
}
foreach ( array( $now - 86401, $now + 600 ) as $stamp ) {
	expect( 'stale' === Q::decode( $sample, $stamp )['reason'], 'Timestamp bound' );
}
$other = Q::normalize( array( 0, 10, 10, 5, 5, 0 ), $now, 'linux' );
expect( 0.0 === $other['disk']['percent'] && 100.0 === $other['inodes']['percent'], 'Empty and full' );
expect( 'conflict' === Q::agree( $q, $other )['reason'], 'Do not blend limits' );
expect( ! isset( Q::agree( array(), $q )['disk'] ), 'Two readings required' );
$context = new ReflectionMethod( Discovery::class, 'context' );
$context->setAccessible( true );
$GLOBALS['har_option'] = array(
	'time' => $now,
	'schema' => Discovery::SCHEMA,
	'context' => $context->invoke( null ),
	'states' => array( 'account-inodes' => 'available', 'account-disk' => 'available' ),
	'quotas' => $q,
);
function har_markup() {
	return UIBMS\WPInternals\Admin\Infrastructure::payload( $GLOBALS['scoped'], 'full', UIBMS\WPInternals\Admin\InfrastructureSettings::defaults() )['markup'];
}
$markup = har_markup();
foreach ( array( 'cPanel cache · provisional', '72,215', '427,785', '14.44%', 'data-infra-gauge="account-disk"' ) as $needle ) {
	expect( false !== strpos( $markup, $needle ), $needle );
}
$GLOBALS['allowed'] = false;
expect( ! Discovery::quotas(), 'Denied' );
$GLOBALS['allowed'] = true;
$GLOBALS['har_option']['quotas']['time'] -= 86401;
expect( false === strpos( har_markup(), '72,215' ), 'No expired numbers' );
$GLOBALS['har_option']['context'] = 'another site';
expect( ! Discovery::quotas(), 'Site change' );
echo "HAR fixtures passed\n";
$row = array(
	'uid' => 42, 'time' => $now,
	'bytes' => array( 'used' => 5, 'hard' => 9, 'soft' => 4, 'grace_until' => $now + 60 ),
	'inodes' => array( 'used' => 0, 'hard' => 4 ),
);
expect( ! Q::linux( $row, 43 ), 'Wrong account rejected' );
$parsed = Q::linux( $row, 42 );
expect( 4 === $parsed['disk']['free'] && 4 === $parsed['disk']['soft'], 'Linux hard and soft limits' );
expect( $now + 60 === $parsed['disk']['grace_until'], 'Grace period retained' );
$row['bytes']['hard'] = 0;
expect( ! Q::linux( $row, 42 ), 'No invented quota for zero hard limit' );
if ( 'Linux' === PHP_OS_FAMILY && function_exists( 'posix_geteuid' ) ) {
	$home = sys_get_temp_dir() . '/har-' . bin2hex( random_bytes( 10 ) );
	$dir = $home . '/.cpanel/datastore';
	mkdir( $dir, 0700, true );
	$file = $dir . '/_Cpanel::Quota.pm__fixture';
	$read = new ReflectionMethod( Q::class, 'cache' );
	$read->setAccessible( true );
	$uid = posix_geteuid();
	try {
		file_put_contents( $file, $sample );
		expect( 72215 === $read->invoke( null, $home, 'fixture', $uid )['inodes']['used'], 'Local account cache' );
		expect( ! $read->invoke( null, $home, 'fixture', $uid + 1 ), 'Wrong cache owner' );
		rename( $file, $file . '.original' );
		symlink( $file . '.original', $file );
		clearstatcache( true );
		expect( ! $read->invoke( null, $home, 'fixture', $uid ), 'No symlink' );
		unlink( $file );
		link( $file . '.original', $file );
		clearstatcache( true );
		expect( ! $read->invoke( null, $home, 'fixture', $uid ), 'No hard link' );
		unlink( $file );
		file_put_contents( $file, str_repeat( ' ', 4096 ) . $sample );
		clearstatcache( true );
		expect( ! $read->invoke( null, $home, 'fixture', $uid ), 'Bounded read' );
	} finally {
		foreach ( array( $file, $file . '.original' ) as $entry ) {
			if ( is_link( $entry ) || is_file( $entry ) ) {
				unlink( $entry );
			}
		}
		rmdir( $dir );
		rmdir( dirname( $dir ) );
		rmdir( $home );
	}
	echo "HAR Linux filesystem checks passed\n";
}
