<?php
if (!function_exists('wp_json_encode')) { function wp_json_encode($data, $options = 0, $depth = 512) { return json_encode($data, $options, $depth); } }
/**
 * Selected compatibility regressions, entirely inert source strings.
 *
 * @package Site_Internals
 */
require __DIR__ . '/inspector-context-proof.php';
require_once dirname( __DIR__ ) . '/site-internals/src/Inspector/class-inspectionanalysiscache.php';

require_once dirname( __DIR__ ) . '/site-internals/src/Inspector/class-nativestandards.php';

use UIBMS\WPInternals\Inspector\Source_Context;
use UIBMS\WPInternals\Inspector\PHP_Compatibility;
use UIBMS\WPInternals\Inspector\FindingAssessment;
use UIBMS\WPInternals\Inspector\InspectionAnalysisCache;

function compatibility_rows( $fixture, $minimum, $wp = null ) {
	$source = '<?php ' . $fixture;
	$context = new Source_Context( $source );
	return FindingAssessment::classify( $source, PHP_Compatibility::inspect( $context, 'fixture.php', $minimum, $wp ), $context );
}

if ( defined( 'T_ATTRIBUTE' ) ) {
	foreach ( array( '#[ReturnTypeWillChange]', '#[\ReturnTypeWillChange]' ) as $marker ) {
		insist( ! compatibility_rows( "class A {\r\n\t$marker\r\n public function count() {} }", 70400 ), 'Standalone marker' );
	}
	foreach ( array( '#[Other]', '#[ReturnTypeWillChange()]', "#[ReturnTypeWillChange\n]", '#[ReturnTypeWillChange] public' ) as $marker ) {
		$observed = compatibility_rows( "class A {\n$marker\n function count() {} }", 70400 );
		insist( in_array( 'UIBMS.PHPCompatibility.NewSyntax', array_column( $observed, 'code' ), true ), 'Lost attribute warning' );
	}
}
$features = array(
	array( 'class A {public function __construct(public string $name) {}}', 80000, 'Constructor property promotion' ),
	array( 'function a(int|string $v): int|string {return $v;}', 80000, 'Union types' ),
	array( 'function a(A&B &$v): A&B {return $v;}', 80100, 'Intersection types' ),
	array( 'function a((A&B)|C $v): (A&B)|C {return $v;}', 80200, 'Combined intersection and union types' ),
	array( 'function a(mixed $v): mixed {return $v;}', 80000, 'mixed or static type' ),
	array( 'function a(): never {throw new Exception();}', 80100, 'never type' ),
	array( 'function a(): true {return true;}', 80200, 'Standalone literal types' ),
	array( 'enum Status: string {case Ready = "ready";}', 80100, 'Enumerations' ),
	array( 'readonly class A {public string $v;}', 80200, 'Readonly classes' ),
	array( 'class A {public readonly string $v;}', 80100, 'Readonly properties' ),
	array( 'class A {public string $v;}', 70400, 'Typed properties' ),
	array( 'class A {public int|string $v;}', 80000, 'Union types' ),
	array( 'class A {public const string NAME = "site";}', 80300, 'Typed class constants' ),
	array( 'class A {public string $v {get => "site";}}', 80400, 'Property hooks' ),
	array( 'class A {public private(set) string $v;}', 80400, 'Asymmetric property visibility' ),
	array( '$value = "hello" |> strlen(...);', 80500, 'pipe operator' ),
	array( 'foo(value: $x);', 80000, 'Named arguments' ),
	array( '$callable = foo(...);', 80100, 'First-class callable' ),
);
foreach ( $features as list( $fixture, $version, $feature ) ) {
	$rows = compatibility_rows( $fixture, $version - 100 );
	$found = array_filter( $rows, static function ( $row ) use ( $feature ) {
		return false !== stripos( $row['message'], $feature );
	} );
	insist( count( $found ) > 0, 'Expected syntax: ' . $fixture . ' ' . json_encode( $rows ) );
	$rows = compatibility_rows( $fixture, $version );
	$found = array_filter( $rows, static function ( $row ) use ( $feature ) {
		return false !== stripos( $row['message'], $feature );
	} );
	insist( 0 === count( $found ), 'Supported syntax: ' . $fixture );
}
foreach ( array(
	'function a(int &$v, ...$args): int {return $v | 1;}',
	'class A {public $name; const NAME = "x"; public function f() {return $this->name;}}',
	'function a($f = null){return $f ? $f : "x";}',
	'function a(): array {return array("enum", "readonly class", "|>");}',
	'function enum($v){return $v;} enum("value");',
	'foo(...$args);',
	'foo($a ? $b : $c);',
	'$x = "a|b"; // readonly class Example {}',
) as $fixture ) {
	insist( array() === compatibility_rows( $fixture, 70400 ), 'Compatible PHP must not be flagged: ' . $fixture );
}
foreach ( array(
	array( 'str_contains($a,$b);', 50900, 'exception', 'wp_core_polyfill' ),
	array( 'str_starts_with($a,$b);', 50800, 'review', 'context_required' ),
	array( 'str_ends_with($a,$b);', null, 'review', 'context_required' ),
	array( 'array_is_list($a);', 60500, 'exception', 'wp_core_polyfill' ),
	array( 'array_is_list($a);', 60400, 'review', 'context_required' ),
	array( 'array_find($a,$cb);', 60800, 'exception', 'wp_core_polyfill' ),
	array( 'array_find_key($a,$cb);', 60700, 'review', 'context_required' ),
	array( 'array_any($a,$cb);', 60800, 'exception', 'wp_core_polyfill' ),
	array( 'array_all($a,$cb);', 60800, 'exception', 'wp_core_polyfill' ),
	array( 'array_first($a);', 60900, 'exception', 'wp_core_polyfill' ),
	array( 'array_last($a);', 60800, 'review', 'context_required' ),
	array( 'namespace X; use function str_contains as contains; contains($a,$b);', 50900, 'exception', 'wp_core_polyfill' ),
	array( 'namespace X; str_contains($a,$b);', 50900, 'review', 'context_required' ),
	array( 'if(PHP_VERSION_ID > 80299) {json_validate($a);}', null, 'exception', 'php_version_guard' ),
	array( 'namespace X; if(\PHP_VERSION_ID >= 80300) {\json_validate($a);}', null, 'exception', 'php_version_guard' ),
	array( 'namespace X; if(PHP_VERSION_ID >= 80300) {\json_validate($a);}', null, 'review', 'context_required' ),
	array( 'namespace X; if(\version_compare(\PHP_VERSION, "8.3", ">=")) {\json_validate($a);}', null, 'exception', 'php_version_guard' ),
	array( 'if(PHP_VERSION_ID <= 79999) {each($a);}', null, 'exception', 'php_version_guard' ),
	array( 'if(PHP_VERSION_ID <= 80000) {each($a);}', null, 'review', 'context_required' ),
) as list( $fixture, $wp, $status, $basis ) ) {
	$rows = compatibility_rows( $fixture, 70400, $wp );
	insist( 1 === count( $rows ) && $status === $rows[0]['status'] && $basis === $rows[0]['basis'], 'Expected context: ' . $fixture . ' ' . json_encode( $rows ) );
}
$rows = compatibility_rows( '$callable = json_validate(...);', 80100 );
insist( 1 === count( $rows ) && 'UIBMS.PHPCompatibility.IntroducedFunction' === $rows[0]['code'], 'First-class callable reference still depends on API availability' );
$rows = compatibility_rows( 'each($items); json_validate($a); strftime("x");', null );
insist( 2 === count( $rows ) && array( 'UIBMS.PHPCompatibility.RemovedFunction', 'UIBMS.PHPCompatibility.DeprecatedFunction' ) === array_column( $rows, 'code' ), 'Unknown minimum assesses only upper-range removals and deprecations' );
insist( 'wordpress' === FindingAssessment::category( 'WordPress.WP.DeprecatedFunctions.get_currentuserinfoFound' ), 'WordPress API deprecation separation' );
insist( 'compatibility' === FindingAssessment::category( 'Generic.PHP.DeprecatedFunctions.Deprecated' ), 'PHP API deprecation still compatibility' );
insist( 50900 === PHP_Compatibility::wp_version_id( '5.9' ) && 60402 === PHP_Compatibility::wp_version_id( '6.4.2' ) && null === PHP_Compatibility::wp_version_id( '6.4-beta' ), 'WordPress minimum validation' );
insist( InspectionAnalysisCache::key( 'fixture/fixture.php', 'a.php', 'digest', 70400, 50800 ) !== InspectionAnalysisCache::key( 'fixture/fixture.php', 'a.php', 'digest', 70400, 50900 ), 'Cache must distinguish WordPress support targets' );
echo "PASS: selected cross-version syntax, PHP API context, WordPress minimum/polyfills and cache identity\n";
