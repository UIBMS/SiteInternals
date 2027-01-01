<?php
/**
 * Local fixed decoder, evidence and standards isolation checks.
 *
 * @package SiteInternals
 */

use UIBMS\WPInternals\Admin\PluginQuality;
use UIBMS\WPInternals\Inspector\QualityScore;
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

require $src . 'Admin/class-pluginquality.php';
$mode = $argv[1] ?? '';
spl_autoload_register( static function ( $name ) {} );
$host_loaders = spl_autoload_functions();
$xml_mode = libxml_use_internal_errors( true );
libxml_clear_errors();
simplexml_load_string( '<host><broken></host>' );
$queue = libxml_get_errors();
acr_expect( count( $queue ) >= 2, 'Expected multiple caller diagnostics' );
$initial_mask = error_reporting( E_ERROR | E_WARNING );
ob_start();
echo 'before';
$host_depth = ob_get_level();
if ( 'collision' === $mode ) {
	define( 'PHP_CODESNIFFER_IN_TESTS', true );
	try {
		NativeStandards::prepare();
		exit( 1 );
	} catch ( RuntimeException $error ) {
		acr_expect( 'Another standards library is already loaded' === $error->getMessage(), 'Wrong conflict result' );
	}
} else {
	NativeStandards::prepare();
	acr_expect( $queue == libxml_get_errors(), 'Cold ruleset loader changed caller diagnostics' );
	$fixture = "<?php __( 'Hello', 'site-internals' ); __( '<b>text</b>', 'site-internals' );";
	for ( $i = 0; $i < 2; ++$i ) {
		$observed = NativeStandards::inspect( $fixture, 'test.php' );
		acr_expect( in_array( 'WordPress.WP.I18n.NoHtmlWrappedStrings', array_column( $observed, 'code' ), true ), 'HTML translation warning lost' );
	}
}
acr_expect( $queue == libxml_get_errors() && libxml_use_internal_errors(), 'XML state changed' );
acr_expect( $host_loaders === spl_autoload_functions(), 'Caller autoloaders changed' );
acr_expect( $host_depth === ob_get_level() && 'before' === ob_get_clean(), 'Host buffer changed' );
acr_expect( ( E_ERROR | E_WARNING ) === error_reporting(), 'Host reporting level changed' );
error_reporting( $initial_mask );
libxml_clear_errors();
libxml_use_internal_errors( $xml_mode );
if ( 'collision' === $mode ) {
	echo "Standards conflict isolated\n";
	exit;
}

$grade = array(
	'version'     => '1.0',
	'model'       => QualityScore::MODEL,
	'php_runtime' => PHP_VERSION,
	'bundle'      => 'f054ed2129a61f110b25b6bc2a6e5e4293043df516b0806df63f93b747a29e29',
);
acr_expect( ! PluginQuality::stale( $grade, '1.0' ), 'Prior assessment incorrectly invalidated' );
acr_expect( PluginQuality::stale( $grade, '1.1' ), 'Changed version accepted' );
$grade['bundle'] = NativeStandards::ARCHIVE_SHA256;
acr_expect( ! PluginQuality::stale( $grade, '1.0' ), 'Current assessment invalidated' );
$grade['bundle'] = str_repeat( '0', 64 );
acr_expect( PluginQuality::stale( $grade, '1.0' ), 'Unknown assessment accepted' );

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
libxml_use_internal_errors( false );
ob_start();
echo 'host';
try {
	$isolated->invoke(
		null,
		static function () {
			ob_start(
				static function () {
					error_reporting( 0 );
					throw new LogicException( 'handler' );
				}
			);
			echo 'private';
		}
	);
	exit( 1 );
} catch ( RuntimeException $error ) {
	acr_expect( 'Cannot restore standards output buffer' === $error->getMessage(), 'Wrong handler failure' );
}
acr_expect( $mask === error_reporting() && ! libxml_use_internal_errors(), 'Throwing handler changed runtime' );
acr_expect( 'host' === ob_get_clean(), 'Throwing handler leaked output' );
try {
	$isolated->invoke(
		null,
		static function () {
			ob_end_clean();
			ob_start();
			echo 'replacement';
		}
	);
	exit( 1 );
} catch ( RuntimeException $error ) {
	acr_expect( 'replacement' === ob_get_clean(), 'Unowned replacement buffer removed' );
}
if ( 'nonremovable' === $mode ) {
	try {
		$isolated->invoke(
			null,
			static function () {
				error_reporting( 0 );
				ob_start( null, 0, PHP_OUTPUT_HANDLER_CLEANABLE );
			}
		);
		exit( 1 );
	} catch ( RuntimeException $error ) {
		exit( 'Cannot remove standards output buffer' === $error->getMessage() && $mask === error_reporting() && ! libxml_use_internal_errors() ? 0 : 1 );
	}
}
libxml_use_internal_errors( $previous );
echo "ACR fixed decoders, assessment and isolation passed\n";
