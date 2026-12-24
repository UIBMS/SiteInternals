<?php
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
register_shutdown_function(static function()use($root){foreach(['fixture.php','helper.php'] as $name){if(is_file($root.'/'.$name))unlink($root.'/'.$name);}rmdir($root);});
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
$r=$controller->dispatch(1,1,'start',$target['file'],$target['version']);ensure($r['code']==='ready','start '.json_encode($r));
for($i=0;$i<30&&$r['code']==='ready';++$i){$j=$r['job'];$r=$controller->dispatch(1,1,'advance',$target['file'],$target['version'],$j['token'],$j['generation']);}
ensure($r['code']==='incomplete','completed '.json_encode($r));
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
