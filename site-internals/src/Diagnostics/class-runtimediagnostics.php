<?php
/**
 * Runtime definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Diagnostics;

if (!defined( 'ABSPATH' )) {
exit; }
require_once __DIR__.'/class-lifecycle.php';

/**
 * Runtime diagnostics class.
 */
final class RuntimeDiagnostics implements Check
{
    const IDS = array('runtime.lifecycle','runtime.extensions','runtime.memory','runtime.request_limits','runtime.wordpress','runtime.database_advisor');
    const EXTENSIONS = array('curl','dom','exif','fileinfo','gd','imagick','intl','json','mbstring','mysqli','openssl','sodium','xml','zip');
    /**
     * Id.
     *
     * @var mixed
     */
    private $id;
    /**
     * Db.
     *
     * @var mixed
     */
    private $db;
    /**
     * Initialize the instance.
     *
     * @param string $id Id.
     * @param mixed  $db Db.
     * @throws \InvalidArgumentException On failure.
     */
    public function __construct(string $id, $db = null)
    {
        if (!in_array( $id,self::IDS,true )) {
throw new \InvalidArgumentException( 'Unknown runtime check' ); }
        $this->id=$id;
$this->db=$db;
    }
    /**
     * Id.
     *
     * @return string
     */
    public function id(): string {
 return $this->id; }
    /**
     * Available.
     *
     * @return bool
     */
    public function available(): bool
    {
        if ('runtime.extensions' === $this->id) {
return function_exists( 'extension_loaded' ); }
        if (in_array( $this->id,array('runtime.memory','runtime.request_limits'),true )) {
return function_exists( 'ini_get' ); }
        if ('runtime.wordpress' === $this->id) {
return function_exists( 'wp_get_wp_version' ) || function_exists( 'get_bloginfo' ); }
        return 'runtime.database_advisor' !== $this->id || is_object( $this->db );
    }
    /**
     * Result.
     *
     * @param string $status Status.
     * @param string $code Code.
     * @param array  $data Data.
     * @param string $confidence Confidence.
     * @return Finding
     */
    private function result(string $status,string $code,array $data,string $confidence='high'): Finding
    {
 return new Finding( $this->id,$status,$code,'php_runtime','runtime',$confidence,$data ); }

    /**
     * Strict parser for effective byte-limit values. -1 is unlimited only when allowed.
     *
     * @param mixed $value Value.
     * @param bool  $unlimited Unlimited.
     * @return int|null
     */
    public static function bytes($value,bool $unlimited=false): ?int
    {
        if (!is_string( $value ) && !is_int( $value )) {
return null; }
        $value=trim( (string) $value );
        if ($unlimited && '-1' === $value) {
return -1; }
        if (!preg_match( '/\A([0-9]{1,15})([KMG]?)\z/iD',$value,$p )) {
return null; }
        $factor=array(''=>1,'K'=>1024,'M'=>1048576,'G'=>1073741824)[strtoupper( $p[2] )];
        $n=(float) $p[1];
        if ($n > intdiv( PHP_INT_MAX,$factor )) {
return null; }
        return (int) $p[1]*$factor;
    }
    /**
     * Seconds.
     *
     * @param mixed $value Value.
     * @return int|null
     */
    private static function seconds($value): ?int
    {
        if (!is_string( $value ) && !is_int( $value )) {
return null; }
        $value=trim( (string) $value );
        return preg_match( '/\A[0-9]{1,9}\z/D',$value ) ? (int) $value : null;
    }
    /**
     * Add.
     *
     * @param array    $data Data.
     * @param string   $key Key.
     * @param int|null $value Value.
     */
    private static function add(array &$data,string $key,?int $value): void
    {
 if (null !== $value) {
$data[$key]=$value; } }

    /**
     * Run.
     *
     * @throws \LogicException On failure.
     * @return Finding
     */
    public function run(): Finding
    {
        $day=new \DateTimeImmutable( 'now',new \DateTimeZone( 'UTC' ) );
        switch ($this->id) {
            case 'runtime.lifecycle':
                list($status,$code,$data)=Lifecycle::php( PHP_VERSION_ID,$day );
                return $this->result( $status,$code,$data,'limited' );
            case 'runtime.extensions':
                $data=array();
                foreach (self::EXTENSIONS as $extension) {
$data[$extension]=extension_loaded( $extension ); }
                return $this->result( 'information','runtime_extensions_observed',$data );
            case 'runtime.memory':
                $data=array();
                self::add( $data,'php_memory_bytes',self::bytes( ini_get( 'memory_limit' ),true ) );
                if (defined( 'WP_MEMORY_LIMIT' )) {
self::add( $data,'wp_memory_bytes',self::bytes( WP_MEMORY_LIMIT,true ) ); }
                if (defined( 'WP_MAX_MEMORY_LIMIT' )) {
self::add( $data,'wp_max_memory_bytes',self::bytes( WP_MAX_MEMORY_LIMIT,true ) ); }
                return $this->result( isset( $data['php_memory_bytes'] )?'information':'not_verified',isset( $data['php_memory_bytes'] )?'runtime_memory_observed':'runtime_limit_unknown',$data );
            case 'runtime.request_limits':
                $data=array();
                self::add( $data,'upload_bytes',self::bytes( ini_get( 'upload_max_filesize' ) ) );
                self::add( $data,'post_bytes',self::bytes( ini_get( 'post_max_size' ) ) );
                self::add( $data,'execution_seconds',self::seconds( ini_get( 'max_execution_time' ) ) );
                self::add( $data,'input_variables',self::seconds( ini_get( 'max_input_vars' ) ) );
                return $this->result( count( $data )===4?'information':'not_verified',count( $data )===4?'runtime_request_limits_observed':'runtime_limit_unknown',$data );
            case 'runtime.wordpress':
                $v=function_exists( 'wp_get_wp_version' ) ? wp_get_wp_version() : get_bloginfo( 'version' );
                if (!is_string( $v ) || !preg_match( '/\A(\d{1,3})\.(\d{1,3})(?:\.(\d{1,3}))?\z/D',$v,$p )) {
                    return $this->result( 'not_verified','runtime_wordpress_unknown',array(),'unknown' );
                }
                $data=array('wp_major'=>(int) $p[1],'wp_minor'=>(int) $p[2],'wp_patch'=>(int) ($p[3]??0),'php_version_id'=>PHP_VERSION_ID,'reference_date'=>Lifecycle::REVIEWED_NUMBER);
                if (!Lifecycle::fresh( $day )) {
return $this->result( 'not_verified','runtime_reference_stale',$data,'limited' ); }
                return $this->result( PHP_VERSION_ID<Lifecycle::WP_RECOMMENDED_PHP_ID?'optimization':'information',PHP_VERSION_ID<Lifecycle::WP_RECOMMENDED_PHP_ID?'runtime_wordpress_php_baseline':'runtime_wordpress_versions',$data,'limited' );
            case 'runtime.database_advisor':
                require_once __DIR__.'/class-databasecheck.php';
                $finding=(new DatabaseCheck( $this->db,'database.version' ))->run()->data();
                if ('database_version_observed' !== $finding['code']) {
return $this->result( $finding['status'],'runtime_database_unknown',array(),'unknown' ); }
                $data=json_decode( $finding['evidence'],true );
                list($status,$code,$data)=Lifecycle::database( $data,$day );
                return $this->result( $status,$code,$data,'limited' );
        }
        throw new \LogicException( 'Unreachable runtime check' );
    }
}
