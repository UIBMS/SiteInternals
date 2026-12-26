<?php
if (!function_exists('wp_json_encode')) { function wp_json_encode($data, $options = 0, $depth = 512) { return json_encode($data, $options, $depth); } }
/**
 * Isolated regression proof for score arithmetic and evidence coverage.
 * No WordPress site, database or inspected plugin is executed.
 */
define( 'ABSPATH', __DIR__ );
function __( $message, $domain ) { return $message; }
require dirname( __DIR__ ) . '/site-internals/src/Inspector/class-nativestandards.php';
require dirname( __DIR__ ) . '/site-internals/src/Inspector/class-qualityscore.php';
require dirname( __DIR__ ) . '/site-internals/src/Admin/class-pluginquality.php';

use UIBMS\WPInternals\Inspector\QualityScore;
use UIBMS\WPInternals\Inspector\FindingAssessment;
use UIBMS\WPInternals\Inspector\InspectionAnalysisCache;
use UIBMS\WPInternals\Admin\PluginQuality;

/** Assert without depending on PHP's assert configuration. */
function verify_score( $condition, $why ) {
	if ( ! $condition ) {
		throw new RuntimeException( $why );
	}
}

/** Make a synthetic classified finding, including the original profile evidence. */
function observation( $category, $status, $level, $profiles = array( 'wpcs' ) ) {
	return array(
		'category' => $category,
		'status' => $status,
		'level' => $level,
		'type' => 'warning',
		'documented' => false,
		'evidence' => array( array( 'profiles' => $profiles ) ),
	);
}

/** Run the same collector and finalizer used in production. */
function result( array $rows = array(), ?int $minimum = 70400, array $job_overrides = array(), array $fact_overrides = array() ): array {
	$job = array_merge(
		array( 'file' => 'fixture/fixture.php', 'version' => '1.0', 'php_files' => 1, 'php_discovered' => 1, 'skipped' => 0, 'unsafe' => 0, 'php_minimum' => $minimum ),
		$job_overrides
	);
	$facts = array_merge( array( 'unknown' => 0, 'syntax' => false, 'context_checked' => true, 'compatibility_checked' => null !== $minimum ), $fact_overrides );
	if ( $job['php_files'] ) {
		QualityScore::collect( $job, $facts, $rows, 'fixture.php', 'digest' );
	}
	return QualityScore::finish( $job, 1700000000 );
}

verify_score( array( 30, 30, 10, 10, 10, 10 ) === array_values( QualityScore::WEIGHTS ) && 100 === array_sum( QualityScore::WEIGHTS ), 'Approved weights' );
foreach ( array( 0 => 'F', 39 => 'F', 40 => 'E', 59 => 'E', 60 => 'D', 69 => 'D', 70 => 'C', 79 => 'C', 80 => 'B', 89 => 'B', 90 => 'A', 94 => 'A', 95 => 'A+', 100 => 'A+' ) as $points => $grade ) {
	verify_score( $grade === QualityScore::grade( $points ), 'Grade boundary ' . $points );
}
$r = result();
verify_score( 100 === $r['score'] && 'A+' === $r['grade'] && 57 === $r['coverage'] && 100 === $r['file_coverage'] && 100 === $r['rated_weight'], 'Complete static assessment' );
verify_score( PHP_VERSION === $r['php_runtime'] && ! PluginQuality::stale( $r, '1.0' ), 'Exact runtime and current model' );
verify_score( PluginQuality::stale( array_merge( $r, array( 'php_runtime' => '7.4.0' ) ), '1.0' ), 'Patch runtime change invalidates mark' );
verify_score( PluginQuality::stale( array_merge( $r, array( 'model' => '3.3' ) ), '1.0' ), 'Old marks are historical' );
verify_score( 'A+' === PluginQuality::rating( $r, '1.0' )['grade'], 'Current saved mark' );
$r = result( array( observation( 'wordpress', 'confirmed', 'moderate' ), observation( 'performance', 'review', 'low' ), observation( 'security', 'exception', 'informational', array( 'wpcs', 'plugin_check' ) ) ) );
verify_score( 97 === $r['score'] && 92 === $r['marks']['wordpress'] && 99 === $r['marks']['performance'] && 100 === $r['marks']['security'], 'Exact half-point weighted arithmetic' );
verify_score( 4 === $r['raw_findings'] && 1 === $r['duplicates'] && 1 === $r['counts']['status_exception'], 'Duplicate evidence counted without penalty' );
$r = result( array( observation( 'compatibility', 'review', 'moderate' ) ), null );
verify_score( null === $r['marks']['compatibility'] && 90 === $r['rated_weight'] && null === $r['score'] && '' === $r['grade'] && 1 === $r['counts']['category_compatibility'], 'Unknown range stays N/A; diagnostic remains available' );
$r = result( array(), 70400, array(), array( 'compatibility_checked' => false ) );
verify_score( null === $r['marks']['compatibility'] && 90 === $r['rated_weight'] && null === $r['score'], 'No compatibility evidence cannot pass' );
foreach ( array( array( 'skipped' => 1, 'php_discovered' => 2 ), array( 'unsafe' => 1 ), array( 'php_discovered' => 2 ), array( 'php_files' => 0, 'php_discovered' => 0 ) ) as $override ) {
	$r = result( array(), 70400, $override );
	verify_score( $r['partial'] && null === $r['score'] && '' === $r['grade'] && '' === PluginQuality::rating( $r, '1.0' )['grade'], 'Withhold incomplete grade' );
}
$r = result( array(), 70400, array(), array( 'syntax' => true, 'context_checked' => false ) );
verify_score( 14 === $r['coverage'] && null === $r['score'] && array_fill_keys( array_keys( QualityScore::WEIGHTS ), null ) === $r['marks'], 'Parser rejection cannot pass static rule families' );
$r = result( array_fill( 0, 100, observation( 'wordpress', 'review', 'moderate' ) ) );
verify_score( 70 === $r['marks']['wordpress'] && 30 === $r['review_deductions']['wordpress'], 'Review cap, regardless of report volume' );
foreach ( array( array( 'confirmed', 'high', 69 ), array( 'confirmed', 'critical', 39 ), array( 'review', 'high', 79 ), array( 'review', 'critical', null ) ) as list( $status, $level, $score ) ) {
	$r = result( array( observation( 'security', $status, $level ) ) );
	verify_score( $score === $r['score'], 'Security grade cap: ' . $status . ' ' . $level );
}
foreach ( array(
	'PEAR.Functions.FunctionCallSignature.SpaceAfterOpenBracket' => 'conventions',
	'Squiz.ControlStructures.ControlSignature.NewlineAfterOpenBrace' => 'conventions',
	'Universal.Arrays.DisallowShortArraySyntax.Found' => 'conventions',
	'WordPress.PHP.YodaConditions.NotYoda' => 'conventions',
	'WordPress.WP.DeprecatedFunctions.get_currentuserinfoFound' => 'wordpress',
	'WordPress.Security.NonceVerification.Missing' => 'security',
	'WordPress.DB.DirectDatabaseQuery.NoCaching' => 'performance',
	'WordPress.WP.I18n.TextDomainMismatch' => 'wordpress',
	'PHPCompatibility.FunctionUse.RemovedFunctions.hashFound' => 'compatibility',
	'UIBMS.PHP.DuplicateArrayKey' => 'maintainability',
) as $code => $category ) {
	verify_score( $category === FindingAssessment::category( $code ), 'Category: ' . $code );
}
$old = array_merge( result(), array( 'model' => '3.5' ) );
$index = QualityScore::remember( array(), $old );
$index = QualityScore::remember( $index, result() );
verify_score( '3.5' === $index[ hash( 'sha256', $old['file'] ) ][1]['model'] && isset( $index[ hash( 'sha256', $old['file'] ) ][1]['counts'] ), 'Model 3.5 history remains intact' );
echo "PASS: weights, arithmetic, grade boundaries, evidence coverage, N/A compatibility, security caps, history and classification\n";
