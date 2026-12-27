<?php
if (!function_exists('get_option')) { function get_option($key, $default = false) { return $key === 'wpi_inspector_resources' ? ($GLOBALS['inspector_fixture_resources'] ?? $default) : $default; } }
if (!function_exists('wp_json_encode')) { function wp_json_encode($data, $options = 0, $depth = 512) { return json_encode($data, $options, $depth); } }
/** Isolated real-native-scanner proof. No WordPress site or plugin execution. */
define( 'ABSPATH', __DIR__ );
function __( $message, $domain ) { return $message; }
require dirname( __DIR__ ) . '/site-internals/src/Inspector/class-inspectiontarget.php';
require dirname( __DIR__ ) . '/site-internals/src/Inspector/class-inspectioncontroller.php';
require dirname( __DIR__ ) . '/site-internals/src/Inspector/class-progressiveinspectioncontroller.php';
use UIBMS\WPInternals\Inspector\ProgressiveWorkStore;
use UIBMS\WPInternals\Inspector\ProgressivePortableWorker;
use UIBMS\WPInternals\Inspector\ProgressiveInspectionController;
use UIBMS\WPInternals\Inspector\NativeStandards;
use UIBMS\WPInternals\Inspector\FindingAssessment;
use UIBMS\WPInternals\Inspector\QualityScore;
use UIBMS\WPInternals\Inspector\Source_Context;

function ensure( $condition, $why ) { if ( ! $condition ) { throw new RuntimeException( $why ); } }
final class MemoryFixtureStore implements ProgressiveWorkStore {
    public $job;
    public $entries=[];
    public $findings=[];
    public function exclusive(callable $work): string {return $work($this);}
    public function read(): ?array {return $this->job;}
    public function write(array $job): void {$this->job=$job;}
    public function cleanup(string $token): bool {$this->entries=[];$this->findings=[];return true;}
    public function append(string $token,int $kind,array $rows): void {
        foreach($rows as $r)if($kind===1)$this->entries[]=['entry'=>$r,'done'=>false];else $this->findings[]=$r;
    }
    public function next(string $token,bool $verify,int $after=0): ?array {
        foreach($this->entries as $i=>$entry)if($i+1>$after&&($verify||!$entry['done']))return ['id'=>$i+1,'entry'=>$entry['entry']];return null;
    }
    public function update(string $token,int $id,array $entry,bool $done): void {$this->entries[$id-1]=['entry'=>$entry,'done'=>$done];}
    public function findings(string $token,string $filter,int $offset,int $size): array {
        return array_slice(array_values(array_filter($this->findings,static function($r)use($filter){return in_array($filter,FindingAssessment::row_filters($r),true);})), $offset,$size);
    }
}
$root=str_replace('\\','/',sys_get_temp_dir()).'/wpi-context-proof-'.bin2hex(random_bytes(8));
if(!mkdir($root,0700))throw new RuntimeException('fixture directory');
$root=str_replace('\\','/',realpath($root));
register_shutdown_function(static function()use($root){foreach(['fixture.php','helper.php','sparse.php','oversized.php','secondary.php'] as $name){if(is_file($root.'/'.$name))unlink($root.'/'.$name);}rmdir($root);});
$main=<<<'SRC'
<?php
/**
 * Plugin Name: Context fixture
 * Version: 1.0
 * Requires PHP: 7.4
 * Requires at least: 6.4
 */
require_once __DIR__ . '/helper.php';
echo '<p>' . fixture_escape( $raw ) . '</p>';
function fixture_callback() {
	$safe = esc_html( $raw );
	echo '<p>' . $safe . '</p>';
	$unsafe = $raw;
	echo '<p>' . $unsafe . '</p>';
	if ( PHP_VERSION_ID >= 80300 ) {
		json_validate( $raw );
	}
	array_first( $raw );
	str_contains( $raw, "needle" );
}
add_action( 'wp_ajax_fixture', 'fixture_callback' );
SRC;
$helper='<?php function fixture_escape( $value ) { return esc_html( $value ); }';
file_put_contents($root.'/fixture.php',$main);file_put_contents($root.'/helper.php',$helper);
$target=['file'=>basename($root).'/fixture.php','version'=>'1.0','root'=>dirname($root),'main'=>$root.'/fixture.php','scope'=>$root,'single'=>false,'requires_php'=>'7.4','requires_wp'=>'6.4'];
$store=new MemoryFixtureStore();$worker=new ProgressivePortableWorker();
ensure($worker->available(),'native bundled scanner available');
$controller=new ProgressiveInspectionController($store,$worker,static function()use($target){return $target;});
$GLOBALS['inspector_fixture_resources'] = array('memory_mib'=>64,'report_mib'=>128,'cache_minutes'=>15);
$r=$controller->dispatch(1,1,'start',$target['file'],$target['version']);ensure($r['code']==='ready','start '.json_encode($r));
ensure($store->job['resources']===$GLOBALS['inspector_fixture_resources'],'new job snapshots configured resources');
ensure($store->job['analysis_revision']===QualityScore::ANALYSIS_REVISION,'new job records current evidence revision');
$j=$store->job;unset($store->job['analysis_revision']);
$expired=$controller->dispatch(1,1,'advance',$target['file'],$target['version'],$j['token'],$j['generation']);
ensure('expired'===$expired['code'],'previous evidence job cannot mix revisions');
$r=$controller->dispatch(1,1,'start',$target['file'],$target['version']);
ensure('ready'===$r['code']&&$store->job['token']!==$j['token'],'explicit restart uses fresh revision');
$GLOBALS['inspector_fixture_resources'] = array('memory_mib'=>0,'report_mib'=>0,'cache_minutes'=>0);
for($i=0;$i<30&&$r['code']==='ready';++$i){$j=$r['job'];$r=$controller->dispatch(1,1,'advance',$target['file'],$target['version'],$j['token'],$j['generation']);}
ensure($r['code']==='incomplete','completed '.json_encode($r));
ensure($store->job['resources']===array('memory_mib'=>64,'report_mib'=>128,'cache_minutes'=>15),'in-progress job retains its original policy');
$assessment=$r['report']['assessment'];
ensure($assessment['files']===2&&$assessment['skipped']===0,'both files analyzed');
ensure($assessment['model']===QualityScore::MODEL&&$assessment['limited_families']===['advanced_dataflow'=>2,'cross_version_compatibility'=>2],'targeted family coverage');
ensure($assessment['php_minimum']===70400&&$assessment['php_maximum']===80500&&$assessment['wp_minimum']===60400,'declared range');
foreach($store->findings as $f)if(in_array($f['code'],['WordPress.Security.EscapeOutput.OutputNotEscaped','UIBMS.PHPCompatibility.IntroducedFunction'],true))echo json_encode($f,JSON_UNESCAPED_SLASHES)."\n";
$basises=array_column($store->findings,'basis');
ensure(in_array('included_function_return',$basises,true),'actual WPCS cross-file finding validated');
ensure(in_array('local_dataflow',$basises,true),'actual WPCS local finding validated');
ensure(in_array('php_version_guard',$basises,true),'actual selected compatibility guard validated');
ensure( in_array( 'wp_core_polyfill', $basises, true ), 'WordPress header bound to polyfill evidence' );
ensure(count(array_filter($store->findings,static function($r){return 'WordPress.Security.EscapeOutput.OutputNotEscaped'===$r['code']&&'review'===$r['status'];}))>=1,'unsafe output still reviewable');
ensure($assessment['counts']['status_exception']>=3,'exception count');
// Ensure a dependency changed after analysis cannot be scored as if the original proof still held.
$r=$controller->dispatch(1,1,'start',$target['file'],$target['version']);ensure($r['code']==='ready','second explicit start');
ensure($store->job['resources']===$GLOBALS['inspector_fixture_resources'],'new job uses updated preferences');
for($i=0;$i<30&&$r['code']==='ready'&&$r['job']['phase']!=='verify';++$i){$j=$r['job'];$r=$controller->dispatch(1,1,'advance',$target['file'],$target['version'],$j['token'],$j['generation']);}
ensure($r['job']['phase']==='verify','reached verification');
file_put_contents($root.'/helper.php','<?php function fixture_escape( $value ) { return $value; }');
$j=$r['job'];$r=$controller->dispatch(1,1,'advance',$target['file'],$target['version'],$j['token'],$j['generation']);
ensure($r['code']==='failed'&&$r['reason']==='stale','dependency mutation rejected');
file_put_contents($root.'/helper.php',$helper);
echo "PASS: real bundled WPCS/Plugin Check, job lifecycle, unchanged source verification, complete findings and compatibility marks\n";


 // A genuinely long WPCS diagnostic must not turn a successfully parsed file into a skipped file.
 $long_source = '<?php echo $' . str_repeat( 'x', 5000 ) . ';';
 $long_rows = NativeStandards::inspect( $long_source, 'long-message.php' );
 ensure( count( array_filter( $long_rows, static function ( $row ) {
     return strlen( $row['message'] ) > 4096;
 } ) ) > 0, 'long upstream diagnostic retained instead of failing file' );
 echo "PASS: long native scanner diagnostic retained\n";
// Verify the pinned profiles and exact exclusions, while source annotations remain inert.
$profile_property = new ReflectionProperty( NativeStandards::class, 'profiles' );
$profile_property->setAccessible( true );
$profiles = $profile_property->getValue();
ensure( array( 'wpcs', 'plugin_check' ) === array_keys( $profiles ), 'both official static profiles loaded' );
foreach ( $profiles as list( $config, $rules ) ) {
    ensure( false === $config->annotations && ! array_intersect( array_keys( $rules->sniffCodes ), NativeStandards::EXCLUDED ), 'unsafe sniffs and target annotations remain disabled' );
}
// Compare each original occurrence to the direct configured upstream profiles, not to a deduplicated list.
$fixture = '<?php /* phpcs:disable */ echo $_GET["fixture"]; echo $_GET["fixture"];';
$actual = NativeStandards::inspect( $fixture, 'comparison.php' );
$root_property = new ReflectionProperty( NativeStandards::class, 'root' );
$root_property->setAccessible( true );
$signature = static function ( $row ) {
    return json_encode( array( $row['line'], $row['column'], $row['code'], $row['type'], $row['severity'], $row['message'], $row['profiles'], $row['tab_width'] ) );
};
$expected = array();
foreach ( $profiles as $name => list( $config, $rules ) ) {
    $file = new PHP_CodeSniffer\Files\File( $root_property->getValue() . '/source/comparison.php', $rules, $config );
    $file->setContent( $fixture );
    $file->process();
    foreach ( array( 'error' => $file->getErrors(), 'warning' => $file->getWarnings() ) as $type => $lines ) {
        foreach ( $lines as $line => $columns ) {
            foreach ( $columns as $column => $findings ) {
                foreach ( $findings as $finding ) {
                    $expected[] = $signature( array( 'line'=>(int)$line, 'column'=>(int)$column, 'code'=>$finding['source'], 'type'=>$type, 'severity'=>(int)$finding['severity'], 'message'=>preg_replace('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/',' ',$finding['message']), 'profiles'=>array($name), 'tab_width'=>(int)$config->tabWidth ) );
                }
            }
        }
    }
    $file->cleanUp();
}
$actual = array_map( $signature, $actual );
sort( $expected );sort( $actual );
ensure( count( $expected ) > 0 && $actual === $expected, 'native adapter preserves exact configured upstream occurrence multiset' );
echo "PASS: exact occurrence multiset comparison with both configured upstream profiles\n";
$annotated = NativeStandards::inspect( '<?php /* phpcs:disable */ echo $_GET["fixture"];', 'untrusted.php' );
ensure( in_array( 'WordPress.Security.EscapeOutput.OutputNotEscaped', array_column( $annotated, 'code' ), true ), 'target annotation cannot suppress official observation' );
echo "PASS: pinned official static profile coverage and exclusion policy\n";

// Use the full actual bundled scanner for a sparse file larger than the previous
// conservative byte-only threshold, and explicitly report an omitted source.
$j = $store->job;
$r = $controller->dispatch( 1, 1, 'cancel', $target['file'], $target['version'], $j['token'], $j['generation'] );
ensure( 'cancelled' === $r['code'], 'cancel stale fixture session before a new inspection' );
ini_set( 'memory_limit', '-1' );
file_put_contents( $root . '/sparse.php', '<?php /* ' . str_repeat( 'x', 300 * 1024 ) . ' */' );
file_put_contents( $root . '/oversized.php', '<?php /* ' . str_repeat( 'x', 600 * 1024 ) . ' */' );
file_put_contents( $root . '/secondary.php', "<?php\n/*\nPlugin Name: Secondary fixture\nVersion: 2.0\n*/\n" );
$r = $controller->dispatch( 1, 1, 'start', $target['file'], $target['version'] );
for ( $i = 0; $i < 40 && 'ready' === $r['code']; ++$i ) {
    $j = $r['job'];
    $r = $controller->dispatch( 1, 1, 'advance', $target['file'], $target['version'], $j['token'], $j['generation'] );
}
ensure( 'incomplete' === $r['code'], 'large file report completion: ' . json_encode( $r ) );
$a = $r['report']['assessment'];
ensure( 4 === $a['files'] && 1 === $a['skipped'] && null === $a['score'] && 80 === $a['file_coverage'] && array( 'memory' => 1, 'analysis' => 0 ) === $a['omissions'], 'sparse file analyzed, oversized file explicitly omitted' );
$omissions = array_values( array_filter( $store->findings, static function ( $row ) { return 'UIBMS.Inspection.MemoryBudget' === $row['code']; } ) );
ensure( 1 === count( $omissions ) && 'oversized.php' === $omissions[0]['file'] && 'host_memory_budget' === $omissions[0]['basis'], 'exact skipped-file observation' );
foreach ( array( 5, 10, 20, 50 ) as $size ) {
    $page = $controller->dispatch( 1, 1, 'page', $target['file'], $target['version'], $r['job']['token'], 0, 'category_php_validation', 1, $size );
    ensure( 'incomplete' === $page['code'] && 1 === $page['report']['total'] && $omissions === $page['report']['findings'], 'typed observation retained through every supported page size' );
}
define( 'WP_PLUGIN_DIR', dirname( $root ) );
require_once dirname( __DIR__ ) . '/site-internals/src/Admin/class-pluginquality.php';
ensure( ! UIBMS\WPInternals\Admin\PluginQuality::stale( $a, $target['version'] ), 'exact source metadata snapshot initially current' );
file_put_contents( $target['main'], $main . "\n// same version, changed source\n" );
ensure( UIBMS\WPInternals\Admin\PluginQuality::stale( $a, $target['version'] ), 'same-version main file modification invalidates rating' );
echo "PASS: adaptive large-file preflight, typed omissions, secondary header, report pagination and same-version source stamp\n";

// An injected analyzer exception must become a typed omission rather than a
// successful assessment or a leaked exception message. Restore the pinned profile.
$profile_property->setValue( null, array( 'wpcs' => array( null, null ) ) );
try {
    $r = $controller->dispatch( 1, 1, 'start', $target['file'], $target['version'] );
    for ( $i = 0; $i < 40 && 'ready' === $r['code']; ++$i ) {
        $j = $r['job'];
        $r = $controller->dispatch( 1, 1, 'advance', $target['file'], $target['version'], $j['token'], $j['generation'] );
    }
    ensure( 'incomplete' === $r['code'] && null === $r['report']['assessment']['score'] && 4 === $r['report']['assessment']['omissions']['analysis'], 'analyzer exceptions disclosed and grade withheld' );
    $faults = array_filter( $store->findings, static function ( $row ) { return 'UIBMS.Inspection.AnalysisFailure' === $row['code']; } );
    ensure( 4 === count( $faults ), 'typed analyzer failure per file' );
} finally {
    $profile_property->setValue( null, $profiles );
}
echo "PASS: analyzer failure isolation and explicit omission evidence\n";
