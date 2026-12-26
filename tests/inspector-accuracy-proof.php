<?php
/**
 * Isolated regression cases for Inspector accuracy.
 * All target PHP source is passed as inert strings.
 *
 * @package Site_Internals
 */
require __DIR__ . '/inspector-context-proof.php';
require_once dirname( __DIR__ ) . '/site-internals/src/Inspector/class-qualityrules.php';

use UIBMS\WPInternals\Inspector\Source_Context;
use UIBMS\WPInternals\Inspector\PHP_Compatibility;
use UIBMS\WPInternals\Inspector\FindingAssessment;
use UIBMS\WPInternals\Inspector\QualityRules;

assert_proof( '<?php if ($flag): function helper($raw){return esc_html($raw);} endif; echo "<p>" . helper($raw) . "</p>";', 'helper', null );
assert_proof( '<?php if ($flag) { function helper($raw){return esc_html($raw);} } echo "<p>" . helper($raw) . "</p>";', 'helper', null );
assert_proof( '<?php function cb(){ $safe=esc_html($raw); echo "<p>" . $safe . "</p>"; } switch($x){case 1:break;}', '$safe', 'local_dataflow' );
assert_proof( '<?php switch($x){case 1:$safe=esc_html($raw); echo "<p>" . $safe . "</p>";}', '$safe', null );
assert_proof( '<?php namespace X; use function esc_html as escape_html; $safe=escape_html($raw); echo "<p>" . $safe . "</p>";', '$safe', 'local_dataflow' );
assert_proof( '<?php namespace X; use function Fake\esc_html as escape_html; $safe=escape_html($raw); echo "<p>" . $safe . "</p>";', '$safe', null );
assert_proof( '<?php namespace X; use function esc_html as escape_html; namespace Y; $safe=escape_html($raw); echo "<p>" . $safe . "</p>";', '$safe', null );
assert_proof( '<?php namespace X; function esc_html($raw){return $raw;} $safe=esc_html($raw); echo "<p>" . $safe . "</p>";', '$safe', null );
assert_proof( '<?php if($flag): $safe=esc_html($raw); endif; echo "<p>" . $safe . "</p>";', '$safe', null );
assert_proof( '<?php $safe=esc_html($raw); echo \'<p class="notice">\' . $safe . \'</p>\';', '$safe', 'local_dataflow' );
assert_proof( '<?php namespace Acme; function safe_wrap($raw){return \esc_html($raw);} echo "<p>" . safe_wrap($raw) . "</p>";', 'safe_wrap', 'local_function_return' );

foreach ( array(
    'if (PHP_VERSION_ID >= 070400) {array_key_first($items);}' => 'review',
    'if (PHP_VERSION_ID >= 70400) {array_key_first($items);}' => 'exception',
    'if (PHP_VERSION_ID >= 0x11300) {array_key_first($items);}' => 'review',
    'class Example {public function json_validate($x){return true;}} json_validate($data);' => 'review',
    'trait Example {public function json_validate($x){return true;}} json_validate($data);' => 'review',
    '$x = new class {public function json_validate($x){return true;}}; json_validate($data);' => 'review',
) as $fixture => $expected ) {
    $source  = '<?php ' . $fixture;
    $context = new Source_Context( $source );
    $rows    = FindingAssessment::classify( $source, PHP_Compatibility::inspect( $context, 'fixture.php', 70200 ), $context );
    insist( 1 === count( $rows ) && $expected === $rows[0]['status'], 'Compatibility fixture: ' . $fixture );
}

foreach ( array(
    '$a = [0 => "a", "b", 1 => "c"];' => 1,
    '$a = ["a", 0 => "b"];' => 1,
    '$a = [3 => "a", "b", "c", 5 => "d"];' => 1,
    '$a = ["1" => "a", 1 => "b"];' => 1,
    '$a = ["a", 1 => "b"];' => 0,
    '$a = ["label" => "a", 0 => "b"];' => 0,
    '$a = [$unknown => "a", "b", 1 => "c"];' => 0,
    '$a = [...$unknown, "b", 1 => "c"];' => 0,
    '$a = [-1 => "a", "b", 0 => "c"];' => 0,
) as $fixture => $expected ) {
    $source = '<?php ' . $fixture;
    $facts  = array();
    $rows   = FindingAssessment::classify( $source, QualityRules::inspect( $source, 'fixture.php', $facts ) );
    $duplicates = array_filter( $rows, static function ( $row ) {
        return 'UIBMS.PHP.DuplicateArrayKey' === $row['code'];
    } );
    insist( $expected === count( $duplicates ), 'Array fixture: ' . $fixture );
    foreach ( $rows as $row ) {
        if ( in_array( $row['code'], array( 'UIBMS.Maintainability.MixedKeyTypes', 'UIBMS.Maintainability.MixedIndexes' ), true ) ) {
            insist( 'review' === $row['status'], 'Legal mixed array is not a confirmed defect' );
        }
    }
}

echo "PASS: Batch 1 security proofs, explicit imports, branch scope, native function identity, version literals and array indexing\n";

// Equivalent native cache calls must be detected on both tokenizers.
foreach ( array( 'wp_cache_set', '\wp_cache_set' ) as $name ) {
    $facts = array();
    $rows = QualityRules::inspect( '<?php ' . $name . '("fixture", 1, "test", 60);', 'fixture.php', $facts );
    if ( ! in_array( 'UIBMS.Performance.CacheExpiry', array_column( $rows, 'code' ), true ) ) {
        throw new RuntimeException( 'Native cache call missed: ' . $name );
    }
}
$facts = array();
$rows = QualityRules::inspect( '<?php Other\wp_cache_set("fixture", 1, "test", 60);', 'fixture.php', $facts );
if ( in_array( 'UIBMS.Performance.CacheExpiry', array_column( $rows, 'code' ), true ) ) {
    throw new RuntimeException( 'Non-global cache call treated as WordPress API' );
}
echo "PASS: local native function token parity\n";
