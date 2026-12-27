<?php
/** Isolated regression proof; inspected fixtures are never evaluated. */
define( 'ABSPATH', __DIR__ );
function __( $message, $domain ) { return $message; }
require dirname( __DIR__ ) . '/site-internals/src/Inspector/class-source-context.php';
require dirname( __DIR__ ) . '/site-internals/src/Inspector/class-php-compatibility.php';
require dirname( __DIR__ ) . '/site-internals/src/Inspector/class-findingassessment.php';
require dirname( __DIR__ ) . '/site-internals/src/Inspector/class-qualityscore.php';
use UIBMS\WPInternals\Inspector\Source_Context;
use UIBMS\WPInternals\Inspector\PHP_Compatibility;
use UIBMS\WPInternals\Inspector\FindingAssessment;
use UIBMS\WPInternals\Inspector\QualityScore;

function insist( $condition, $message ) {
    if ( ! $condition ) { throw new RuntimeException( $message ); }
}
function row_for( $source, $needle, $code = 'WordPress.Security.EscapeOutput.OutputNotEscaped', $profile = 'wpcs', $last = true ) {
    $offset = $last ? strrpos( $source, $needle ) : strpos( $source, $needle );
    insist( false !== $offset, 'fixture token' );
    $prefix = substr( $source, 0, $offset );
    $line = substr_count( $prefix, "\n" ) + 1;
    $newline = strrpos( $prefix, "\n" );
    return array( 'file'=>'test.php', 'line'=>$line, 'column'=>false === $newline ? $offset + 1 : $offset - $newline, 'type'=>'error', 'code'=>$code, 'severity'=>5, 'message'=>'Fixture observation', 'profiles'=>array($profile) );
}
function assert_proof( $source, $needle, $expected, $code = 'WordPress.Security.EscapeOutput.OutputNotEscaped', $reader = null ) {
    $context = new Source_Context( $source, $reader );
    $row = row_for( $source, $needle, $code );
    $proof = $context->proof( $row );
    insist( $proof === $expected, 'expected ' . var_export($expected,true) . ' got ' . var_export($proof,true) . ' for ' . $source );
    $classified = FindingAssessment::classify( $source, array( $row ), $context )[0];
    insist( ( $expected ? 'exception' : 'review' ) === $classified['status'], 'classification' );
}

assert_proof( '<?php $safe = esc_html($raw); echo "<p>" . $safe . "</p>";', '$safe', 'local_dataflow' );
assert_proof( '<?php $safe = esc_html($raw); $alias = $safe; echo "<p>" . $alias . "</p>";', '$alias', 'local_dataflow' );
assert_proof( '<?php $safe = esc_html($raw); $safe = $raw; echo "<p>" . $safe . "</p>";', '$safe', null );
assert_proof( '<?php $safe = esc_html($raw); if($x){$safe=$raw;} echo "<p>" . $safe . "</p>";', '$safe', null );
assert_proof( '<?php $alias =& $safe; $safe=esc_html($x); $alias="unsafe"; echo "<p>" . $safe . "</p>";', '$safe', null );
assert_proof( '<?php $safe=esc_attr($raw); echo "<p>" . $safe . "</p>";', '$safe', null );
assert_proof( '<?php $safe=esc_html($raw); echo \'<a href="\' . $safe . \'"></a>\';', '$safe', null );
assert_proof( '<?php $safe=esc_url($raw); echo \'<a href="\' . $safe . \'"></a>\';', '$safe', 'local_dataflow' );
assert_proof( '<?php namespace X; $safe=esc_html($raw); echo "<p>" . $safe . "</p>";', '$safe', null );
assert_proof( '<?php namespace X; $safe=\esc_html($raw); echo "<p>" . $safe . "</p>";', '$safe', 'local_dataflow' );
assert_proof( '<?php $safe=Fake\esc_html($raw); echo "<p>" . $safe . "</p>";', '$safe', null );
assert_proof( '<?php function local_escape($input){return esc_html($input);} echo "<p>" . local_escape($raw) . "</p>";', 'local_escape', 'local_function_return' );
assert_proof( '<?php function local_escape($input){if($input)return esc_html($input);return $input;} echo "<p>" . local_escape($raw) . "</p>";', 'local_escape', null );
assert_proof( '<?php final class Helper { public static function clean($x){return esc_html($x);} } echo "<p>" . Helper::clean($raw) . "</p>";', 'Helper::clean', 'local_function_return' );
$reads=0;
$reader=function($path) use (&$reads) { ++$reads; insist('helper.php'===$path,'literal dependency'); return (new Source_Context('<?php function helper_escape($x){ return esc_html($x); }'))->summaries(); };
assert_proof( '<?php require_once __DIR__ . "/helper.php"; echo "<p>" . helper_escape($raw) . "</p>";', 'helper_escape', 'included_function_return', 'WordPress.Security.EscapeOutput.OutputNotEscaped', $reader );
assert_proof( '<?php if ($x) require_once __DIR__ . "/helper.php"; echo "<p>" . helper_escape($raw) . "</p>";', 'helper_escape', null, 'WordPress.Security.EscapeOutput.OutputNotEscaped', $reader );
insist( 1 === $reads, 'conditional include was not read' );
assert_proof( '<?php $a=sanitize_text_field(wp_unslash($_POST["field"]));', '$_POST', 'wp_sanitization_context', 'WordPress.Security.ValidatedSanitizedInput.InputNotSanitized' );
assert_proof( '<?php $a=wp_unslash($_POST["field"]);', '$_POST', null, 'WordPress.Security.ValidatedSanitizedInput.InputNotSanitized' );
assert_proof( '<?php $a=wp_unslash($_POST["field"]);', '$_POST', 'wp_unslash_context', 'WordPress.Security.ValidatedSanitizedInput.MissingUnslash' );
assert_proof( '<?php check_ajax_referer("action"); $input=$_POST["field"];', '$_POST', 'wp_nonce_context', 'WordPress.Security.NonceVerification.Missing' );
assert_proof( '<?php check_ajax_referer("action", "nonce", false); $input=$_POST["field"];', '$_POST', null, 'WordPress.Security.NonceVerification.Missing' );
assert_proof( '<?php function cb(){ if(!current_user_can("manage_options")){return;} check_ajax_referer("action"); $input=$_POST["field"]; }', '$_POST', 'wp_nonce_capability_context', 'WordPress.Security.NonceVerification.Missing' );
assert_proof( '<?php function cb(){if(!wp_verify_nonce($nonce,"action")){return;} $input=$_POST["field"];}', '$_POST', 'wp_nonce_context', 'WordPress.Security.NonceVerification.Missing' );
assert_proof( '<?php function cb(){if($x) if(!wp_verify_nonce($nonce,"action")){return;} $input=$_POST["field"];}', '$_POST', null, 'WordPress.Security.NonceVerification.Missing' );
assert_proof( '<?php function example(){global $wpdb; $query=$wpdb->prepare("SELECT id FROM fixed_table WHERE id=%d", $id); $wpdb->get_results($query);}', '$query', 'wp_prepared_query', 'WordPress.DB.PreparedSQL.NotPrepared' );
assert_proof( '<?php function example(){global $wpdb; $query=$wpdb->prepare("SELECT id FROM fixed_table WHERE id=%d AND a=%s", $id); $wpdb->get_results($query);}', '$query', null, 'WordPress.DB.PreparedSQL.NotPrepared' );

$unser = 'WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize';
assert_proof( '<?php unserialize($raw, ["allowed_classes"=>false, "max_depth"=>4,]);', 'unserialize', 'unserialize_no_classes', $unser );
assert_proof( '<?php namespace X; \unserialize($raw, ["allowed_classes"=>false]);', '\unserialize', 'unserialize_no_classes', $unser );
assert_proof( '<?php namespace X; unserialize($raw, ["allowed_classes"=>false]);', 'unserialize', null, $unser );
assert_proof( '<?php namespace X; function unserialize($v,$opts){return $v;} unserialize($raw, ["allowed_classes"=>false]);', 'unserialize', null, $unser );
assert_proof( '<?php unserialize($raw, ["allowed_classes"=>false, "allowed_classes"=>true]);', 'unserialize', null, $unser );
assert_proof( '<?php unserialize($raw, ["allowed_classes"=>false, $key=>true]);', 'unserialize', null, $unser );
assert_proof( '<?php unserialize($raw, ["allowed_classes"=>false, ...$options]);', 'unserialize', null, $unser );
$source='<?php add_action("wp_ajax_my_action", "cb"); function cb(){ $value=$_POST["key"]; }';
$r=row_for($source,'$_POST','WordPress.Security.NonceVerification.Missing');
$result=FindingAssessment::classify($source,[$r])[0];
insist('review'===$result['status'] && 'wp_callback_review'===$result['basis'],'hook is not authorization');
$source='<?php register_rest_route("example/v1", "/item", ["callback"=>[Handler::class,"run"],"permission_callback"=>"permissions"]); final class Handler { public static function run(){ $v=$_POST["key"]; } }';
$r=row_for($source,'$_POST','WordPress.Security.NonceVerification.Missing');
insist('wp_callback_review'===FindingAssessment::classify($source,[$r])[0]['basis'],'REST method recognition');
$source="<?php\n// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Intentionally documented exception.\necho \$x;\necho \$y;";
$rows=FindingAssessment::classify($source,[row_for($source,'$x'),row_for($source,'$y')]);
insist($rows[0]['documented'] && 'review'===$rows[0]['status'] && !$rows[1]['documented'],'annotation cannot silence and is line-specific');
$source='<?php echo $a; echo $b;';
$r=row_for($source,'$a');$duplicate=$r;$duplicate['profiles']=['plugin_check'];$duplicate['message']='Equivalent scanner phrasing';$second=row_for($source,'$b','WordPress.Security.EscapeOutput.OutputNotEscaped','plugin_check');
$rows=FindingAssessment::classify($source,[$r,$duplicate,$second]);
insist(count($rows)===2 && count($rows[0]['evidence'])===2 && $rows[0]['evidence'][1]['message']==='Equivalent scanner phrasing','semantic exact-token consolidation');

$source="<?php\nfunction fixture_tab(){\n\t\$safe=esc_html(\$x);\n\techo '<p>' . \$safe . '</p>';\n}";
$raw=row_for($source,'$safe');$expanded=$raw;$expanded['column']+=3;$expanded['tab_width']=4;$expanded['profiles']=['plugin_check'];$raw['tab_width']=0;
$rows=FindingAssessment::classify($source,[$raw,$expanded]);
insist(count($rows)===1 && count($rows[0]['evidence'])===2 && $rows[0]['status']==='exception','tab-width exact token consolidation');
$raw['type']='warning';$expanded['type']='error';$expanded['message']='Error profile wording';
$rows=FindingAssessment::classify($source,[$raw,$expanded]);
insist(count($rows)===1 && $rows[0]['type']==='error' && $rows[0]['message']===$expanded['message'] && $rows[0]['tab_width']===4 && $rows[0]['column']===$expanded['column'],'promoted finding keeps matching message and coordinate');
$rows=FindingAssessment::classify($source,[$raw,$raw,$expanded]);
insist(count($rows)===3 && array_sum(array_map(static function($row){return count($row['evidence']);},$rows))===3,'same-profile duplicates remain separate; ambiguous cross-profile matches not guessed');
$source="<?php\n\$safe=esc_html(\$x);\n\techo \t\$safe;";$raw=row_for($source,'$safe');$raw['tab_width']=4;
insist((new Source_Context($source))->position($raw)===null,'ambiguous mixed tabs are not guessed');
$source='<?php json_validate($x); if(PHP_VERSION_ID >= 80300){json_validate($x);} if(function_exists("array_find")){array_find($a,$b);} if(version_compare(PHP_VERSION,"8.5",">=")){array_first($a);} if(PHP_VERSION_ID < 80000){each($a);} each($a); $x?->foo(); $x=match($a){1=>2};';
$context=new Source_Context($source);$rows=FindingAssessment::classify($source,PHP_Compatibility::inspect($context,'test.php',70400),$context);
insist(count($rows)===8,'compatibility findings including syntax and removed API');
insist(count(array_filter($rows,static function($r){return 'exception'===$r['status'];}))===4,'exact PHP guards');
$unknown = PHP_Compatibility::inspect( $context, 'test.php', null );
insist( 2 === count( $unknown ) && array_unique( array_column( $unknown, 'code' ) ) === array( 'UIBMS.PHPCompatibility.RemovedFunction' ), 'unknown minimum does not assume target but removal evidence remains' );
$source='<?php if(PHP_VERSION_ID >= 80300){ function fnx(){ json_validate($x); } }';
$context=new Source_Context($source);$rows=FindingAssessment::classify($source,PHP_Compatibility::inspect($context,'test.php',70400),$context);
insist(count($rows)===1 && 'review'===$rows[0]['status'],'guard does not cross callback boundary');
insist(QualityScore::WEIGHTS===['security'=>30,'wordpress'=>30,'performance'=>10,'maintainability'=>10,'conventions'=>10,'compatibility'=>10],'preserved weights');
echo "PASS: targeted context, local and included flow, WordPress callback recognition, annotation scope, token-specific duplicate evidence, PHP version guards\n";
