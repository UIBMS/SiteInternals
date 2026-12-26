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
verify_score( null === $r['marks']['compatibility'] && 90 === $r['rated_weight'] && 100 === $r['score'] && 'A+' === $r['grade'] && 1 === $r['counts']['category_compatibility'], 'Unknown range stays N/A; overall score normalizes over 90% rated weight' );
$r = result( array(), 70400, array(), array( 'compatibility_checked' => false ) );
verify_score( null === $r['marks']['compatibility'] && 90 === $r['rated_weight'] && 100 === $r['score'], 'No compatibility evidence stays N/A while core 90% remains rated' );
foreach ( array( array( 'skipped' => 1, 'php_discovered' => 2 ), array( 'unsafe' => 1 ), array( 'php_discovered' => 2 ), array( 'php_files' => 0, 'php_discovered' => 0 ) ) as $override ) {
	$r = result( array(), 70400, $override );
	verify_score( $r['partial'] && null === $r['score'] && '' === $r['grade'] && '' === PluginQuality::rating( $r, '1.0' )['grade'], 'Withhold incomplete grade' );
}
$r = result( array(), 70400, array(), array( 'syntax' => true, 'context_checked' => false ) );
verify_score( 14 === $r['coverage'] && null === $r['score'] && array_fill_keys( array_keys( QualityScore::WEIGHTS ), null ) === $r['marks'], 'Parser rejection cannot pass static rule families' );
$r = result( array_fill( 0, 100, observation( 'wordpress', 'review', 'moderate' ) ) );
verify_score( $r['marks']['wordpress'] >= 70 && $r['marks']['wordpress'] < 100 && $r['review_deductions']['wordpress'] <= 30, 'Per-rule diminishing returns and review cap' );
foreach ( array( array( 'confirmed', 'high', 69 ), array( 'confirmed', 'critical', 39 ), array( 'review', 'high', 98 ), array( 'review', 'critical', 59 ) ) as list( $status, $level, $score ) ) {
	$r = result( array( observation( 'security', $status, $level ) ) );
	verify_score( $score === $r['score'], 'Security grade cap: ' . $status . ' ' . $level );
}
// Model 4.0 fairness proofs: size normalization, per-rule diminishing returns, documented review relief, vendor isolation, and real critical tier.
$small_many = array();
for ( $i = 0; $i < 20; ++$i ) {
	$small_many[] = array_merge( observation( 'conventions', 'review', 'low' ), array( 'code' => 'Rule.One' ) );
}
$r_small = result( $small_many, 70400, array(), array( 'lines' => 500 ) );
$r_large = result( $small_many, 70400, array(), array( 'lines' => 64000 ) );
verify_score( $r_large['marks']['conventions'] > $r_small['marks']['conventions'], 'Large codebase size normalization improves fairness for non-critical findings' );
verify_score( 1.0 === $r_small['size_divisor'] && 7.0 === $r_large['size_divisor'], 'Logarithmic size divisor matches 1 + log2(KLOC)' );
$r_large_crit = result( array( observation( 'security', 'confirmed', 'critical' ) ), 70400, array(), array( 'lines' => 64000 ) );
verify_score( 39 === $r_large_crit['score'] && 'F' === $r_large_crit['grade'], 'Confirmed critical security defects are never diluted by codebase size' );
$doc_obs = array_merge( observation( 'wordpress', 'review', 'moderate' ), array( 'documented' => true, 'code' => 'WordPress.Test.Rule' ) );
$undoc_obs = array_merge( observation( 'wordpress', 'review', 'moderate' ), array( 'documented' => false, 'code' => 'WordPress.Test.Rule' ) );
$r_doc = result( array( $doc_obs ), 70400, array(), array( 'lines' => 500 ) );
$r_undoc = result( array( $undoc_obs ), 70400, array(), array( 'lines' => 500 ) );
verify_score( $r_doc['review_deductions']['wordpress'] < $r_undoc['review_deductions']['wordpress'], 'Documented phpcs:ignore rationale reduces non-critical review deduction by 50%' );
$vendor_job = array( 'file' => 'fixture/fixture.php', 'version' => '1.0', 'php_files' => 2, 'php_discovered' => 2, 'skipped' => 0, 'unsafe' => 0, 'php_minimum' => 70400 );
$base_facts = array( 'unknown' => 0, 'syntax' => false, 'lines' => 200, 'context_checked' => true, 'compatibility_checked' => true );
QualityScore::collect( $vendor_job, $base_facts, array(), 'fixture.php', 'd1' );
QualityScore::collect( $vendor_job, $base_facts, array( observation( 'conventions', 'confirmed', 'high' ), observation( 'wordpress', 'review', 'moderate' ) ), 'vendor/guzzlehttp/client.php', 'd2' );
$r_vendor = QualityScore::finish( $vendor_job, 1700000000 );
verify_score( 100 === $r_vendor['score'] && 1 === $r_vendor['vendor_files'] && 2 === $r_vendor['vendor_findings'] && 100 === $r_vendor['vendor_mark'], 'Third-party vendor libraries do not penalize first-party WordPress convention marks and score 100 when PHP-safe' );
verify_score( null === result()['vendor_mark'] && 'None' === PluginQuality::vendor_display( result() )['label'], 'Zero vendor files show None' );
$vendor_sec_job = array( 'file' => 'fixture/fixture.php', 'version' => '1.0', 'php_files' => 2, 'php_discovered' => 2, 'skipped' => 0, 'unsafe' => 0, 'php_minimum' => 70400 );
QualityScore::collect( $vendor_sec_job, $base_facts, array(), 'fixture.php', 'd1' );
QualityScore::collect( $vendor_sec_job, $base_facts, array( observation( 'security', 'review', 'critical' ) ), 'library/lib/action-scheduler/bad.php', 'd2' );
$r_vsec = QualityScore::finish( $vendor_sec_job, 1700000000 );
verify_score( 59 === $r_vsec['score'] && 'E' === $r_vsec['grade'] && 1 === $r_vsec['vendor_files'] && 59 === $r_vsec['vendor_mark'] && 1 === $r_vsec['vendor_summary']['critical'], 'Third-party vendor critical PHP security sinks honestly cap both overall and vendor_mark at E (59)' );
$crit_rows = FindingAssessment::classify( '<?php eval($x);', array( array( 'file' => 'a.php', 'line' => 1, 'column' => 7, 'code' => 'Generic.PHP.ForbiddenFunctions.Found', 'type' => 'error', 'severity' => 7, 'message' => 'The use of function eval() is forbidden', 'profiles' => array( 'plugin_check' ) ) ) );
verify_score( 'critical' === $crit_rows[0]['level'] && 'security' === $crit_rows[0]['category'], 'Dangerous sinks resolve to critical security severity' );
$safe_unser = FindingAssessment::classify( "<?php namespace Demo; @unserialize( \$raw, array( 'allowed_classes' => false, 'max_depth' => 4 ) );", array( array( 'file' => 'a.php', 'line' => 1, 'column' => 24, 'code' => 'WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize', 'type' => 'warning', 'severity' => 5, 'message' => 'unserialize() found.', 'profiles' => array( 'wpcs' ) ) ) );
verify_score( 'exception' === $safe_unser[0]['status'] && 'informational' === $safe_unser[0]['level'] && 'unserialize_no_classes' === $safe_unser[0]['basis'], 'unserialize() with allowed_classes => false is proven safe even inside namespaces' );
$unsafe_unser = FindingAssessment::classify( '<?php unserialize( $raw );', array( array( 'file' => 'a.php', 'line' => 1, 'column' => 7, 'code' => 'WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize', 'type' => 'warning', 'severity' => 5, 'message' => 'unserialize() found.', 'profiles' => array( 'wpcs' ) ) ) );
verify_score( 'review' === $unsafe_unser[0]['status'] && 'high' === $unsafe_unser[0]['level'], 'Bare unserialize() is high security review without triggering critical execution-sink cap' );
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
