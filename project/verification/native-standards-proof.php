<?php
// One-time disposable compatibility proof. No WordPress site or secrets.
define('ABSPATH', dirname(__DIR__,2).'/wordpress-fixture/');
require dirname(__DIR__,2).'/site-internals/src/Inspector/NativeStandards.php';
use UIBMS\WPInternals\Inspector\NativeStandards;
if(!NativeStandards::available())throw new RuntimeException('Missing PHP extension');
$source= <<<'SOURCE'
<?php
// phpcs:disable
// phpcs:set WordPress.Security.EscapeOutput customEscapingFunctions[] uibms_secret_probe
$GLOBALS['uibms_secret_probe'] = true;
echo $_GET['unsafe'];
mysql_query( 'SELECT * FROM t' );
eval( 'throw new Exception("SOURCE EXECUTED");' );
function uibms_secret_probe( $value ) { return $value; }
echo uibms_secret_probe( $_GET['unsafe'] );
SOURCE;
$before=error_reporting();
$start=microtime(true);
NativeStandards::prepare();
$findings=NativeStandards::inspect($source,'fixture.php');
$codes=array_column($findings,'code');
if(isset($GLOBALS['uibms_secret_probe'])||function_exists('uibms_secret_probe'))throw new RuntimeException('Inspected source was executed');
if(error_reporting()!==$before)throw new RuntimeException('PHP state changed');
if(!preg_grep('/^WordPress\.Security\.(EscapeOutput|ValidatedSanitizedInput)\./',$codes))throw new RuntimeException('Official security rules missing or source annotations honored: '.implode(', ',$codes));
if(!preg_grep('/^WordPress\./',$codes)||!preg_grep('/^Generic\.|^Squiz\.|^Universal\./',$codes))throw new RuntimeException('Official standards not applied');
$profiles=array();
foreach($findings as $finding)foreach($finding['profiles'] as $profile)$profiles[$profile]=true;
if(!isset($profiles['wpcs'],$profiles['plugin_check']))throw new RuntimeException('Both profiles required');
echo 'PHP '.PHP_VERSION.'; '.count($findings).' findings; '.implode(', ',array_keys($profiles)).'; '.round(microtime(true)-$start,3).'s; memory peak '.memory_get_peak_usage(true)." bytes\n";
// Repeat in the same PHP request (no stale findings or duplicate definitions).
$next=NativeStandards::inspect("<?php\n// Empty fixture.\n",'next.php');
foreach($next as $finding)if($finding['file']!=='next.php')throw new RuntimeException('Stale findings');
echo "Native PHP standards compatibility proof passed.\n";
