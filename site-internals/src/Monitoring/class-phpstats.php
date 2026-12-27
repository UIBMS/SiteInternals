<?php
/**
 * Php stats definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Monitoring;

if (!defined( 'ABSPATH' )) {
exit;
}
require_once dirname( __DIR__ ).'/Support/class-requestinput.php';
use UIBMS\WPInternals\Support\RequestInput;


/** POL-03 candidate. Numeric-only, bounded PHP observations; no per-request log. */
final class PhpStats
{
    const OPTION='uibms_wpi_php_passive_rate';
    const SCHEMA='uibms_wpi_php_passive_schema';
    const RATES=array(1,5,10,100);
    const LANES=array('frontend','admin','ajax','rest','cron','cli','internals');
    const METRICS=array('duration','memory','peak');
    const SLOTS=12;
    const SECONDS=300;
    const MAX_COUNT=100000;
    const MAX_DURATION=86400000000; // Microseconds, 24 hours.
    const MAX_MEMORY=68719476736; // 64 GiB
    /**
     * Excluded.
     *
     * @var mixed
     */
    private static $excluded=false;

    /**
     * Rate.
     *
     * @param mixed $value Value.
     * @return int
     */
    public static function rate($value): int
    {
        foreach (self::RATES as $r) {
if ($value===$r||$value===(string) $r) {
return $r;
        }
        }
        return 0;
    }
    /**
     * Configured.
     *
     * @return int
     */
    public static function configured(): int
    {
        if (PHP_INT_SIZE<8||!function_exists( 'wp_load_alloptions' )||
            !function_exists( 'is_multisite' )||is_multisite()) {
return 0;
        }
        $all=wp_load_alloptions();
        return is_array( $all )?self::rate( $all[self::OPTION]??null ):0;
    }
    /**
     * Exclude current.
     */
    public static function exclude_current(): void {
self::$excluded=true;}
    /**
     * Category.
     *
     * @param bool $cli Cli.
     * @param bool $cron Cron.
     * @param bool $internals Internals.
     * @param bool $ajax Ajax.
     * @param bool $rest Rest.
     * @param bool $admin Admin.
     * @return int
     */
    public static function category(bool $cli,bool $cron,bool $internals,bool $ajax,bool $rest,bool $admin): int
    {
        if ($cli) {
return 5;
        }
        if ($cron) {
return 4;
        }
        if ($internals) {
return 6;
        }
        if ($ajax) {
return 2;
        }
        if ($rest) {
return 3;
        }
        return $admin?1:0;
    }
    /**
     * Lane.
     *
     * @return int
     */
    private static function lane(): int
    {
        $admin=is_admin();
        // Classify a sampled request only: these untrusted markers never grant
        // access, invoke an action, or persist the original request data.
        $own=$admin&&((RequestInput::get( 'page' ))==='wp-internals'||
            in_array(
                RequestInput::post( 'action',RequestInput::get( 'action' ) ),
                array(
                    'wpi_run_diagnostics',
                    'wpi_infra_sample',
                    'wpi_automation',
                    'wpi_plugin_manage',
                    'wpi_settings',
                    'wpi_security',
                    'wpi_optimization',
                    'wpi_inspector_start',
                    'wpi_inspector_step',
                    'wpi_inspector_cancel',
                    'wpi_inspector_reset',
                    'wpi_inspector_download',
                ),
                true
            )||
            '1' === RequestInput::server( 'HTTP_X_WPI_NAVIGATION','' )||
            '1' === RequestInput::server( 'HTTP_X_WPI_DATABASE_OBSERVATION','' )||
            '1' === RequestInput::server( 'HTTP_X_WPI_PHP_REPORT','' )||
            '1' === RequestInput::server( 'HTTP_X_WPI_PHP_SAMPLE','' ));
        return self::category(
            defined( 'WP_CLI' )&&WP_CLI,
            defined( 'DOING_CRON' )&&DOING_CRON,
            $own,
            wp_doing_ajax(),
            defined( 'REST_REQUEST' )&&REST_REQUEST,
            $admin
        );
    }
    /**
     * Limit must belong to the same observed request, not the dashboard SAPI.
     *
     * @param mixed $value Value.
     * @return int
     */
    public static function memory_limit($value): int
    {
        if (!is_string( $value ) && !is_int( $value )) {
return -2;
        }
        $value=trim( (string) $value );
        if ('-1' === $value) {
return -1;
        }
        if (!preg_match( '/\A([0-9]{1,12})([KMG]?)\z/iD',$value,$m )) {
return -2;
        }
        $scale=array(''=>1,'K'=>1024,'M'=>1048576,'G'=>1073741824)[strtoupper( $m[2] )];
        $n=(int) $m[1];
        return $n>intdiv( self::MAX_MEMORY,$scale )?-2:$n*$scale;
    }
    /**
     * Observation.
     *
     * @param mixed $start Start.
     * @param mixed $now Now.
     * @param mixed $memory Memory.
     * @param mixed $peak Peak.
     * @param mixed $limit Limit.
     * @return array|null
     */
    public static function observation($start,$now,$memory,$peak,$limit=-2): ?array
    {
        if (PHP_INT_SIZE<8||(!is_int( $start )&&!is_float( $start ))||(!is_int( $now )&&!is_float( $now ))||
            !is_finite( (float) $start )||!is_finite( (float) $now )||$start<=0||$now<$start||
            !is_int( $memory )||!is_int( $peak )||$memory<0||$peak<$memory||$peak>self::MAX_MEMORY) {
return null;
        }
        $elapsed=($now-$start)*1000000;
        if (!is_finite( $elapsed )||$elapsed>self::MAX_DURATION||$now>9007199254740) {
return null;
        }
        return array('at'=>(int) $now,'duration'=>(int) round( $elapsed ),'memory'=>$memory,'peak'=>$peak,'limit'=>is_int( $limit )&&$limit>=-2&&$limit<=self::MAX_MEMORY?$limit:-2);
    }
    /**
     * Register only a selected, explicitly opted-in request. Late binding of
     * AJAX/REST classification; no request payload, raw error or user identity.
     *
     * @param int $rate Rate.
     */
    public static function register(int $rate): void
    {
        if (self::configured()!==$rate||0 === $rate) {
return;
        }
        global $wpdb;
        if (!is_object( $wpdb )||self::table( $wpdb )===null) {
return;
        }
        $prefix=$wpdb->prefix;
$site=(int) get_current_blog_id();
        add_action(
            'shutdown',
            static function () use ($rate,$prefix,$site) {
            if (self::$excluded||is_multisite()||(int) get_current_blog_id()!==$site) {
            return;
            }
            global $wpdb;
            if (!is_object( $wpdb )||$wpdb->prefix!==$prefix||self::configured()!==$rate) {
            return;
            }
            $o=self::observation( RequestInput::number( 'REQUEST_TIME_FLOAT' ),microtime( true ),memory_get_usage( true ),memory_get_peak_usage( true ),self::memory_limit( ini_get( 'memory_limit' ) ) );
            if (null === $o) {
            return;
            }
            try {
            self::record_isolated( $wpdb,self::lane(),$o );
            } catch ( \Throwable $e ) {
            /* Non-fatal fallback; keep caller resilient. */ unset( $e ); }
            },
            PHP_INT_MAX
        );
    }
    /**
     * Table.
     *
     * @param mixed $db Db.
     * @return string|null
     */
    private static function table($db): ?string
    {
        if (!is_object( $db )||!is_string( $db->prefix??null )||
            !is_callable( array($db,'has_cap') )||!$db->has_cap( 'identifier_placeholders' )) {
return null;
        }
        $name=$db->prefix.'uibms_wpi_php_stats';
        return strlen( $name )<=64&&preg_match( '/\A[A-Za-z0-9_]+\z/D',$name )
            ?$name:null;
    }
    /**
     * Allowed.
     *
     * @return bool
     */
    private static function allowed(): bool
    {
        return PHP_INT_SIZE>=8&&function_exists( 'current_user_can' )&&current_user_can( 'manage_options' )
            &&current_user_can( 'view_site_health_checks' )&&function_exists( 'is_multisite' )&&!is_multisite();
    }
    /**
     * Fields.
     *
     * @return array
     */
    private static function fields(): array
    {
        $f=array('lane','slot','bucket','n','last_at','limit_last');
        foreach (self::METRICS as $m) {
foreach (array('sum','min','max','last') as $s) {
$f[]=$m.'_'.$s;
        }
        }
        return $f;
    }
    /**
     * Called only by the explicit nonce-checked site settings action.
     * Disabled or ordinary report reads never initialize tables.
     *
     * @param mixed $value Value.
     * @return bool
     */
    public static function configure($value): bool
    {
        if (!self::allowed()||!in_array( $value,array('0','1','5','10','100'),true )) {
return false;
        }
        if ('0' === $value) {
            delete_option( self::OPTION );
            return self::configured()===0;
        }
        global $wpdb;
        $table=self::table( $wpdb );
        if (null === $table||!self::writer_supported( $wpdb )) {
return false;
        }
        $old=$wpdb->suppress_errors( true );
        try {
            if ((string) get_option( self::SCHEMA,'' )!=='1') {
                // Explicit opt-in schema initialization only. Never migrate or alter an existing table.
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Plugin-owned bounded schema initialization on explicit opt-in; DDL cannot be cached.
                if ($wpdb->query(
                    $wpdb->prepare(
                        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange -- Plugin-owned bounded schema initialization on explicit opt-in; never migrates or alters existing tables.
                        'CREATE TABLE IF NOT EXISTS %i (
                    lane TINYINT UNSIGNED NOT NULL, slot TINYINT UNSIGNED NOT NULL,
                    bucket BIGINT UNSIGNED NOT NULL, n INT UNSIGNED NOT NULL,
                    last_at BIGINT UNSIGNED NOT NULL, limit_last BIGINT NOT NULL,
                    duration_sum BIGINT UNSIGNED NOT NULL, duration_min BIGINT UNSIGNED NOT NULL,
                    duration_max BIGINT UNSIGNED NOT NULL, duration_last BIGINT UNSIGNED NOT NULL,
                    memory_sum BIGINT UNSIGNED NOT NULL, memory_min BIGINT UNSIGNED NOT NULL,
                    memory_max BIGINT UNSIGNED NOT NULL, memory_last BIGINT UNSIGNED NOT NULL,
                    peak_sum BIGINT UNSIGNED NOT NULL, peak_min BIGINT UNSIGNED NOT NULL,
                    peak_max BIGINT UNSIGNED NOT NULL, peak_last BIGINT UNSIGNED NOT NULL,
                    PRIMARY KEY (lane,slot)) ENGINE=InnoDB',
                        $table
                    )
                )===false) {
return false;
                }
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Verify actual schema immediately after opt-in; stale metadata is unsafe.
                $columns=$wpdb->get_results( $wpdb->prepare( 'SHOW COLUMNS FROM %i',$table ),ARRAY_A );
                if ('' !== $wpdb->last_error||!is_array( $columns )||array_column( $columns,'Field' )!==self::fields()) {
return false;
                }
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Verify actual schema immediately after opt-in; stale metadata is unsafe.
                $meta=$wpdb->get_row( $wpdb->prepare( 'SHOW TABLE STATUS LIKE %s',$wpdb->esc_like( $table ) ),ARRAY_A );
                if ('' !== $wpdb->last_error||!is_array( $meta )||($meta['Name']??null)!==$table||strtolower( (string) ($meta['Engine']??'') )!=='innodb') {
return false;
                }
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Verify actual schema immediately after opt-in; stale metadata is unsafe.
                $indexes=$wpdb->get_results( $wpdb->prepare( 'SHOW INDEX FROM %i',$table ),ARRAY_A );
                if ('' !== $wpdb->last_error||!is_array( $indexes )) {
return false;
                }
                $primary=array_values(
                    array_filter(
                        $indexes?$indexes:array(),
                        static function ($r) {
                        return ($r['Key_name']??null)==='PRIMARY';
                        } 
                    ) 
                );
                if (array_column( $primary,'Column_name' )!==array('lane','slot')) {
return false;
                }
                update_option( self::SCHEMA,'1',false );
                if ((string) get_option( self::SCHEMA,'' )!=='1') {
return false;
                }
            }
            update_option( self::OPTION,$value,true );
            return self::configured()===(int) $value;
        } catch (\Throwable $e) {
return false;} finally {
$wpdb->suppress_errors( $old );}
    }
    /**
     * Single-site candidate. Fresh activation must not silently re-enable.
     */
    public static function lifecycle(): void
    {
        if (function_exists( 'is_multisite' )&&!is_multisite()&&function_exists( 'delete_option' )) {
delete_option( self::OPTION );
        }
    }
    /**
     * Number.
     *
     * @param mixed $v V.
     * @param int   $max Max.
     * @return int|null
     */
    private static function number($v,int $max): ?int
    {
        if (!is_int( $v )&&(!is_string( $v )||!preg_match( '/\A(?:0|[1-9][0-9]{0,18})\z/D',$v ))) {
return null;
        }
        $n=filter_var( $v,FILTER_VALIDATE_INT,array('options'=>array('min_range'=>0,'max_range'=>$max)) );
        return false === $n?null:$n;
    }
    /**
     * Valid.
     *
     * @param array $o O.
     * @return bool
     */
    private static function valid(array $o): bool
    {
        return self::number( $o['at']??null,9007199254740 )!==null&&$o['at']>0
            &&self::number( $o['duration']??null,self::MAX_DURATION )!==null
            &&self::number( $o['memory']??null,self::MAX_MEMORY )!==null
            &&self::number( $o['peak']??null,self::MAX_MEMORY )!==null&&$o['memory']<=$o['peak']
            &&is_int( $o['limit']??null )&&$o['limit']>=-2&&$o['limit']<=self::MAX_MEMORY;
    }
    /**
     * One statement updates one fixed recent slot and one fixed extrema row.
     * No SELECT of previous statistics, no growing ID, no per-request rows.
     *
     * @param mixed $db Db.
     * @param int   $lane Lane.
     * @param array $o O.
     * @return string|null
     */
    public static function statement($db,int $lane,array $o): ?string
    {
        $table=self::table( $db );
        if (null === $table||!isset( self::LANES[$lane] )||!self::valid( $o )) {
return null;
        }
        $bucket=intdiv( (int) $o['at'],self::SECONDS );
        $fields=self::fields();
        $row=array($lane,$bucket%self::SLOTS,$bucket,1,(int) $o['at'],$o['limit']);
        $life=array($lane,self::SLOTS,0,1,0,-2);
        foreach (self::METRICS as $m) {
            $v=(int) $o[$m];
            array_push( $row,$v,$v,$v,$v );
            array_push( $life,0,$v,$v,0 );
        }
        $tuple='('.implode( ',',array_fill( 0,count( $fields ),'%d' ) ).')';
        // Never allow a late writer to replace a newer reused slot; capacity
        // exhaustion keeps the consistent completed summary, not partial sums.
        $new='VALUES(bucket)>bucket';
        $same='VALUES(bucket)=bucket AND n<'.self::MAX_COUNT;
        $recent=static function (string $f,string $update) use ($new,$same): string {
            return 'IF('.$new.',VALUES('.$f.'),IF('.$same.','.$update.','.$f.'))';
        };
        $assign=array();
        foreach (self::METRICS as $m) {
            foreach (array('sum','min','max','last') as $s) {
                $f=$m.'_'.$s;
                $update='sum' === $s?$f.'+VALUES('.$f.')':('min' === $s?'LEAST('.$f.',VALUES('.$f.'))':
                    ('max' === $s?'GREATEST('.$f.',VALUES('.$f.'))':'IF(VALUES(last_at)>=last_at,VALUES('.$f.'),'.$f.')'));
                $historic=in_array( $s,array('min','max'),true )?$update:$f;
                $assign[]=$f.'=IF(slot='.self::SLOTS.','.$historic.','.$recent( $f,$update ).')';
            }
        }
        $assign[]='limit_last=IF(slot='.self::SLOTS.',limit_last,'.$recent( 'limit_last','IF(VALUES(last_at)>=last_at,VALUES(limit_last),limit_last)' ).')';
        $assign[]='last_at=IF(slot='.self::SLOTS.',last_at,'.$recent( 'last_at','GREATEST(last_at,VALUES(last_at))' ).')';
        $assign[]='n=IF(slot='.self::SLOTS.',n,'.$recent( 'n','n+1' ).')';
        $assign[]='bucket=IF(slot='.self::SLOTS.',bucket,GREATEST(bucket,VALUES(bucket)))';
        return $db->prepare(
            'INSERT INTO %i ('.implode( ',',$fields ).') VALUES '.$tuple.','.$tuple.
            ' ON DUPLICATE KEY UPDATE '.implode( ',',$assign ),
            array_merge( array($table),$row,$life )
        );
    }
    /**
     * Native WordPress DB only: never bypass a custom routing/DB drop-in.
     *
     * @param mixed $db Db.
     * @return bool
     */
    public static function writer_supported($db): bool
    {
        return is_object( $db )&&get_class( $db )==='wpdb'&&self::table( $db )!==null
            &&defined( 'DB_NAME' )&&defined( 'DB_USER' )&&defined( 'DB_PASSWORD' )&&defined( 'DB_HOST' )
            &&is_string( DB_HOST )&&strpos( DB_HOST,'p:' )!==0&&defined( 'WP_CONTENT_DIR' )
            &&!is_file( WP_CONTENT_DIR.'/db.php' )&&defined( 'MYSQLI_OPT_CONNECT_TIMEOUT' )&&defined( 'MYSQLI_OPT_READ_TIMEOUT' );
    }
    /**
     * A selected observation must not join an application transaction. The
     * isolated writer uses the same native WordPress DB and site prefix only.
     *
     * @param mixed $db Db.
     * @param int   $lane Lane.
     * @param array $o O.
     * @return string
     */
    public static function record_isolated($db,int $lane,array $o): string
    {
        if (!self::writer_supported( $db )||!self::valid( $o )||!isset( self::LANES[$lane] )) {
return 'unavailable';
        }
        require_once __DIR__.'/class-phpstatswriter.php';
        $writer=null;
        try {
            $writer=new PhpStatsWriter( DB_USER,DB_PASSWORD,DB_NAME,DB_HOST );
            if (!$writer->ready||is_wp_error( $writer->set_prefix( $db->prefix ) )) {
return 'unavailable';
            }
            return self::record( $writer,$lane,$o );
        } catch (\Throwable $e) {
return 'unavailable';} finally {
if (null !== $writer) {
try {
$writer->close();
} catch ( \Throwable $e ) {
/* Non-fatal fallback; keep caller resilient. */ unset( $e ); }}}
    }
    /**
     * Nonwaiting advisory lock prevents our writers queuing behind each other.
     * Native SQL/connection/other transaction stalls cannot be hard-interrupted.
     *
     * @param mixed $db Db.
     * @param int   $lane Lane.
     * @param array $o O.
     * @return string
     */
    public static function record($db,int $lane,array $o): string
    {
        $sql=self::statement( $db,$lane,$o );
        if (!is_string( $sql )||'' === $sql||!defined( 'DB_NAME' )) {
return 'invalid';
        }
        $lock='wpi-p:'.substr( hash( 'sha256',DB_NAME.':'.$db->prefix ),0,58 );
        $old=$db->suppress_errors( true );
$held=false;
        try {
            $got=$db->get_var( $db->prepare( 'SELECT GET_LOCK(%s,0)',$lock ) );
            $held='1' === (string) $got;
            if ('' !== $db->last_error||!$held) {
return '0' === (string) $got?'busy':'unavailable';
            }
            return $db->query( $sql )!==false&&'' === $db->last_error?'recorded':'unavailable';
        } catch (\Throwable $e) {
return 'unavailable';} finally {
            try {
if ($held) {
$db->get_var( $db->prepare( 'SELECT RELEASE_LOCK(%s)',$lock ) );
            }} catch ( \Throwable $e ) {
/* Non-fatal fallback; keep caller resilient. */ unset( $e ); } finally {
$db->suppress_errors( $old );}
        }
    }
    /**
     * Report.
     *
     * @throws \RuntimeException On failure.
     * @return array
     */
    public static function report(): array
    {
        $now=time();
$rate=self::configured();
        $result=array('state'=>'disabled','rate'=>$rate,'now'=>$now,'last_at'=>null,'recent'=>array(),'records'=>array());
        if (!self::allowed()) {
$result['state']='unsupported';
return $result;}
        if (!function_exists( 'get_option' )) {
return $result;
        }
        if ((string) get_option( self::SCHEMA,'' )!=='1') {
            $result['state']=$rate?'unavailable':'disabled';
return $result;
        }
        global $wpdb;
$table=self::table( $wpdb );
        if (null === $table) {
$result['state']='unavailable';
return $result;}
        $old=$wpdb->suppress_errors( true );
        try {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Fresh snapshot of bounded plugin-owned counters written by independent connections.
            $rows=$wpdb->get_results(
                $wpdb->prepare(
                    'SELECT lane,slot,bucket,n,last_at,limit_last,
                duration_sum,duration_min,duration_max,duration_last,memory_sum,memory_min,memory_max,memory_last,
                peak_sum,peak_min,peak_max,peak_last FROM %i ORDER BY lane,slot LIMIT 92',
                    $table
                ),
                ARRAY_A
            );
            if ('' !== $wpdb->last_error||!is_array( $rows )||count( $rows )>91) {
throw new \RuntimeException( 'Unavailable' );
            }
            // Establish the report boundary after reading the snapshot.
            $now=time();
$result['now']=$now;
            $window=intdiv( $now,self::SECONDS );
            foreach ($rows as $raw) {
                $lane=self::number( $raw['lane']??null,6 );
$slot=self::number( $raw['slot']??null,self::SLOTS );
                $bucket=self::number( $raw['bucket']??null,9007199254740 );
$n=self::number( $raw['n']??null,self::MAX_COUNT );
                $at=self::number( $raw['last_at']??null,9007199254740 );
                if (null === $lane||null === $slot||null === $bucket||null === $n||0 === $n||null === $at) {
throw new \RuntimeException( 'Invalid row' );
                }
                $life=self::SLOTS === $slot;
                if ($life?(0 !== $bucket||0 !== $at||1 !== $n):($bucket%self::SLOTS!==$slot||intdiv( $at,self::SECONDS )!==$bucket||$bucket>$window)) {
                    throw new \RuntimeException( 'Invalid slot' );
                }
                $limit=filter_var( $raw['limit_last']??null,FILTER_VALIDATE_INT,array('options'=>array('min_range'=>-2,'max_range'=>self::MAX_MEMORY)) );
                if (false === $limit||($life&&-2 !== $limit)) {
throw new \RuntimeException( 'Invalid limit' );
                }
                $row=array('lane'=>self::LANES[$lane],'bucket'=>$bucket,'n'=>$n,'last_at'=>$at,'limit'=>$limit);
                foreach (self::METRICS as $m) {
                    $max='duration' === $m?self::MAX_DURATION:self::MAX_MEMORY;
                    $lo=self::number( $raw[$m.'_min']??null,$max );
$hi=self::number( $raw[$m.'_max']??null,$max );
                    $sum=self::number( $raw[$m.'_sum']??null,$max*$n );
$last=self::number( $raw[$m.'_last']??null,$max );
                    if (null === $lo||null === $hi||null === $sum||null === $last||$lo>$hi||
                        ($life?(0 !== $sum||0 !== $last):($sum<$lo*$n||$sum>$hi*$n||$last<$lo||$last>$hi))) {
                        throw new \RuntimeException( 'Invalid summary' );
                    }
                    $row[$m]=$life?array('min'=>$lo,'max'=>$hi):array('sum'=>$sum,'min'=>$lo,'max'=>$hi,'last'=>$last);
                }
                if ($life) {
$result['records'][]=$row;
                } else {
                    $result['last_at']=max( $result['last_at']??0,$at );
                    if ($bucket>=$window-self::SLOTS+1) {
$result['recent'][]=$row;
                    }
                }
            }
            $result['state']=$rate?'ready':'disabled';
            return $result;
        } catch (\Throwable $e) {
            return array('state'=>'unavailable','rate'=>$rate,'now'=>$now,'last_at'=>null,'recent'=>array(),'records'=>array());
        } finally {
$wpdb->suppress_errors( $old );}
    }
}
