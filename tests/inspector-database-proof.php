<?php
/** Isolated scanner proof. Never loads or executes inspected plugin source. */
define( 'ABSPATH', __DIR__ );
function __( $message, $domain = '' ) { return $message; }
require dirname( __DIR__ ) . '/site-internals/src/Inspector/class-nativestandards.php';
require dirname( __DIR__ ) . '/site-internals/src/Inspector/class-qualityscore.php';
use UIBMS\WPInternals\Inspector\Source_Context;
use UIBMS\WPInternals\Inspector\NativeStandards;
use UIBMS\WPInternals\Inspector\FindingAssessment;
use UIBMS\WPInternals\Inspector\QualityRules;
use UIBMS\WPInternals\Inspector\PHP_Compatibility;
use UIBMS\WPInternals\Inspector\QualityScore;

function insist_db( $condition, $message ) {
    if ( ! $condition ) { throw new RuntimeException( $message ); }
}
function classify_db( $source, $needle, $rule, $expected ) {
    $offset = strrpos( $source, $needle );
    insist_db( false !== $offset, 'fixture position' );
    $prefix = substr( $source, 0, $offset );
    $newline = strrpos( $prefix, "\n" );
    $row = array( 'file'=>'fixture.php', 'line'=>substr_count( $prefix,"\n" )+1, 'column'=>false === $newline ? $offset+1 : $offset-$newline, 'type'=>'warning', 'code'=>$rule, 'severity'=>5, 'message'=>'Fixture observation', 'profiles'=>array('wpcs') );
    $finding = FindingAssessment::classify( $source, array( $row ) )[0];
    insist_db( $finding['basis'] === $expected, 'expected ' . $expected . ', got ' . $finding['basis'] . ' for ' . $source );
    insist_db( ( 'context_required' === $expected ? 'review' : 'exception' ) === $finding['status'], 'fixture status' );
}
$direct = 'WordPress.DB.DirectDatabaseQuery.DirectQuery';
$cache = 'WordPress.DB.DirectDatabaseQuery.NoCaching';
classify_db( '<?php function lock() { global $wpdb; $wpdb->query("START TRANSACTION"); }', '$wpdb->query', $direct, 'native_transaction_control' );
classify_db( '<?php function lock($wpdb) { $wpdb->query("START TRANSACTION"); }', '$wpdb->query', $direct, 'context_required' );
classify_db( '<?php function lock() { global $wpdb; $wpdb = get_other(); $wpdb->query("START TRANSACTION"); }', '$wpdb->query', $direct, 'context_required' );
classify_db( '<?php function lock() { global $wpdb; $wpdb->query("START TRANSACTION; DROP TABLE example"); }', '$wpdb->query', $direct, 'context_required' );
classify_db( '<?php function lock($table,$id) { global $wpdb; $wpdb->get_row($wpdb->prepare("SELECT id FROM %i WHERE id = %d FOR UPDATE", $table, $id)); }', '$wpdb->get_row', $cache, 'native_locking_read' );
classify_db( '<?php function lock($table,$id) { global $wpdb; $wpdb->get_row($wpdb->prepare("SELECT id FROM %i WHERE id = %d", $table, $id)); }', '$wpdb->get_row', $cache, 'context_required' );
classify_db( '<?php function lock($table) { global $wpdb; $wpdb->get_row($wpdb->prepare("SELECT id FROM %i WHERE id = %d FOR UPDATE", $table)); }', '$wpdb->get_row', $cache, 'context_required' );
classify_db( '<?php function metadata($table) { global $wpdb; $wpdb->get_results($wpdb->prepare("SHOW INDEX FROM %i", $table)); }', '$wpdb->get_results', $direct, 'native_physical_metadata' );
classify_db( '<?php function v($key) { global $wpdb; $wpdb->get_var($wpdb->prepare("SELECT option_value FROM %i WHERE option_name = %s", $wpdb->options, $key)); }', '$wpdb->get_var', $cache, 'context_required' );
classify_db( '<?php final class T { const K="owned"; static function read(){ global $wpdb; $wpdb->get_var($wpdb->prepare("SELECT option_value FROM %i WHERE option_name = %s",$wpdb->options,self::K)); } static function write($next,$old){global $wpdb;$wpdb->query($wpdb->prepare("UPDATE %i SET option_value = %s WHERE option_name = %s AND BINARY option_value = %s",$wpdb->options,$next,self::K,$old));}}', '$wpdb->get_var', $cache, 'native_raw_cas_read' );
classify_db( '<?php final class T { const K="owned"; const OTHER="other"; static function read(){ global $wpdb; $wpdb->get_var($wpdb->prepare("SELECT option_value FROM %i WHERE option_name = %s",$wpdb->options,self::OTHER)); } static function write($next,$old){global $wpdb;$wpdb->query($wpdb->prepare("UPDATE %i SET option_value = %s WHERE option_name = %s AND BINARY option_value = %s",$wpdb->options,$next,self::K,$old));}}', '$wpdb->get_var', $cache, 'context_required' );
classify_db( '<?php namespace Fixture; function decode($raw){ return \unpack("C*", (string) \base64_decode($raw,true)); }', '\base64_decode', 'WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode', 'strict_binary_unpack_cast' );
classify_db( '<?php namespace Fixture; function decode($raw){ return \unpack("C*", (string) \base64_decode($raw,false)); }', '\base64_decode', 'WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode', 'context_required' );
classify_db( '<?php namespace Fixture; function decode($raw){ return \base64_decode($raw,true); }', '\base64_decode', 'WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode', 'context_required' );
// The upstream finding may start at either the global namespace separator or the identifier.
classify_db( '<?php namespace Fixture; function decode($raw){ return \unpack("C*", (string) \base64_decode($raw,true)); }', 'base64_decode', 'WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode', 'strict_binary_unpack_cast' );
classify_db( '<?php namespace Fixture; function decode($raw){ return \unpack("C*", (string) Other\base64_decode($raw,true)); }', '\base64_decode', 'WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode', 'context_required' );
$schema = '<?php final class Owned { static function tables(){global $wpdb;return array("records"=>$wpdb->prefix . "fixture_records");} static function create(){$tables=self::tables();$name=$tables["records"];\dbDelta(array("CREATE TABLE $name (id bigint)"));} ';
$reader = 'static function read(){global $wpdb;$tables=self::tables();$wpdb->get_row($wpdb->prepare("SELECT id FROM %i WHERE id = %d",$tables["records"],1));}}';
classify_db( $schema . $reader, '$wpdb->get_row', $direct, 'native_custom_table_read' );
classify_db( str_replace('fixture_records','posts',$schema) . $reader, '$wpdb->get_row', $direct, 'context_required' );
classify_db( str_replace('dbDelta','notDbDelta',$schema) . $reader, '$wpdb->get_row', $direct, 'context_required' );
classify_db( $schema . str_replace('$wpdb->get_row','$tables["records"] = $wpdb->posts; $wpdb->get_row',$reader), '$wpdb->get_row', $direct, 'context_required' );
classify_db( $schema . 'static function remove(){global $wpdb;$tables=self::tables();$wpdb->query($wpdb->prepare("DROP TABLE IF EXISTS %i",$tables["records"]));}}', '$wpdb->query', 'WordPress.DB.DirectDatabaseQuery.SchemaChange', 'context_required' );
$uninstall = 'static function remove(){global $wpdb;if (!\defined(\'WP_UNINSTALL_PLUGIN\')) {return false;}$tables=self::tables();$wpdb->query($wpdb->prepare("DROP TABLE IF EXISTS %i",$tables["records"]));}}';
classify_db( $schema . $uninstall, '"DROP TABLE IF EXISTS %i"', 'WordPress.DB.DirectDatabaseQuery.SchemaChange', 'native_owned_uninstall_table' );
classify_db( str_replace('fixture_records','posts',$schema) . $uninstall, '"DROP TABLE IF EXISTS %i"', 'WordPress.DB.DirectDatabaseQuery.SchemaChange', 'context_required' );
classify_db( str_replace('\defined','Other\defined',$schema . $uninstall), '"DROP TABLE IF EXISTS %i"', 'WordPress.DB.DirectDatabaseQuery.SchemaChange', 'context_required' );
echo "PASS: positive and adversarial database and binary fixtures.\n";
if ( empty( $argv[1] ) ) { exit; }
$player = realpath( $argv[1] );
insist_db( is_string( $player ) && is_dir( $player ), 'plugin root' );
$job = array('php_files'=>0,'php_discovered'=>0,'skipped'=>0,'unsafe'=>0,'file'=>'djroxyplayer-lite/djroxyplayer-lite.php','version'=>'1.1.2','php_minimum'=>80300,'wp_minimum'=>60900);
$counts = array();
$files = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $player, FilesystemIterator::SKIP_DOTS ) );
foreach ( $files as $file ) {
    if ( ! $file->isFile() || 'php' !== $file->getExtension() ) { continue; }
    $path = substr( $file->getPathname(), strlen($player)+1 );
    $source = file_get_contents( $file->getPathname() );
    token_get_all( $source, TOKEN_PARSE );
    $facts = array();
    $rows = QualityRules::inspect( $source,$path,$facts );
    if ( ! $facts['syntax'] ) { $rows = array_merge( $rows,NativeStandards::inspect($source,$path) ); }
    $context = new Source_Context( $source, static function ( $relative ) use ( $file, $player ) {
      $dependency = realpath(dirname($file->getPathname()) . '/' . $relative);
      if ( ! $dependency || 0 !== strpos($dependency, $player . DIRECTORY_SEPARATOR) || ! is_file($dependency) || is_link($dependency) ) { return null; }
      $data=file_get_contents($dependency); token_get_all($data,TOKEN_PARSE);
      return (new Source_Context($data))->summaries();
    });
    $rows = array_merge( $rows, PHP_Compatibility::inspect( $context,$path,$job['php_minimum'],$job['wp_minimum'] ) );
    $facts['context_checked'] = true;
    $facts['compatibility_checked'] = true;
    $findings = FindingAssessment::classify( $source,$rows,$context );
    QualityScore::collect( $job,$facts,$findings,$path,hash('sha256',$source) );
    ++$job['php_files']; ++$job['php_discovered'];
    foreach ( $findings as $finding ) {
        $status=$finding['status']; $counts[$status]=($counts[$status]??0)+1;
        echo $status, ' ', $finding['code'], ' ', $path, ':', $finding['line'], ' ', $finding['basis'], "\n";
    }
}
$result = QualityScore::finish( $job,time() );
echo 'ASSESSMENT ' . json_encode(array('files'=>$result['files'],'marks'=>$result['marks'],'score'=>$result['score'],'counts'=>$counts)) . "\n";
