<?php
/**
 * Local fixed decoder, evidence and standards isolation checks.
 *
 * @package SiteInternals
 */

use UIBMS\WPInternals\Diagnostics\NativeProbe;
use UIBMS\WPInternals\Inspector\FindingAssessment;
use UIBMS\WPInternals\Inspector\NativeStandards;

if ( 'cli' !== PHP_SAPI || defined( 'ABSPATH' ) ) {
	exit( 1 );
}
define( 'ABSPATH', __DIR__ . '/' );
$src = dirname( __DIR__, 2 ) . '/site-internals/src/';
require $src . 'Inspector/class-nativestandards.php';
require $src . 'Inspector/class-findingassessment.php';

function acr_expect( $ok, $label ) {
	if ( ! $ok ) {
		throw new RuntimeException( $label );
	}
}

final class AcrObject {
	public static $hydrated = false;

	public function __wakeup() {
		self::$hydrated = true;
	}
}

foreach ( array( 'decode_capabilities' => 4, 'decode_policy' => 16 ) as $method => $limit ) {
	$data = 1;
	for ( $i = 0; $i < $limit; ++$i ) {
		$data = array( $data );
	}
	acr_expect( $data === NativeProbe::$method( serialize( $data ) ), 'Valid depth rejected' );
	acr_expect( null === NativeProbe::$method( serialize( array( $data ) ) ), 'Depth exceeded' );
	acr_expect( null === NativeProbe::$method( 'a:1:{' ), 'Malformed input accepted' );
	NativeProbe::$method( serialize( array( new AcrObject() ) ) );
	acr_expect( ! AcrObject::$hydrated, 'Object wakeup ran' );
}

NativeStandards::prepare();
$source = file_get_contents( $src . 'Diagnostics/class-nativeprobe.php' );
foreach ( array( true, false ) as $safe ) {
	$code = $safe ? $source : str_replace( "'allowed_classes' => false", "'allowed_classes' => true", $source );
	$rows = FindingAssessment::classify( $code, NativeStandards::inspect( $code, 'src/Diagnostics/class-nativeprobe.php' ) );
	$seen = 0;
	foreach ( $rows as $row ) {
		if ( 'WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize' === $row['code'] ) {
			++$seen;
			acr_expect( $safe === ( 'exception' === $row['status'] ), 'Incorrect object safety assessment' );
		}
	}
	acr_expect( 2 === $seen, 'Decoder observation lost' );
}

$isolated = new ReflectionMethod( NativeStandards::class, 'isolated' );
if ( PHP_VERSION_ID < 80100 ) {
	$isolated->setAccessible( true );
}
$previous = libxml_use_internal_errors( true );
libxml_clear_errors();
simplexml_load_string( '<unfinished>' );
$pending = libxml_get_last_error();
ob_start();
echo 'host';
$depth = ob_get_level();
$mask  = error_reporting();
try {
	$isolated->invoke(
		null,
		static function () {
			echo 'internal';
			ob_flush();
			ob_start();
			echo 'nested';
			error_reporting( 0 );
			throw new LogicException( 'fixture' );
		}
	);
	throw new RuntimeException( 'Expected exception' );
} catch ( LogicException $error ) {
	acr_expect( 'fixture' === $error->getMessage(), 'Wrong exception' );
}
acr_expect( $depth === ob_get_level() && 'host' === ob_get_clean(), 'Caller output changed' );
acr_expect( $mask === error_reporting() && libxml_use_internal_errors(), 'Runtime settings changed' );
acr_expect( $pending && $pending == libxml_get_last_error(), 'Caller XML diagnostics lost' );
libxml_clear_errors();
libxml_use_internal_errors( $previous );
echo "ACR fixed decoders, assessment and isolation passed\n";
