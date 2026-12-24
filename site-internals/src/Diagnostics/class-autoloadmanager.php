<?php
/**
 * Autoload manager definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Diagnostics;

if (!defined( 'ABSPATH' )) {
exit;
}

/** POL-07: explicit site-local metadata inspection and one-row flag changes.
 * Never select, deserialize, export or change option values.
 */
final class AutoloadManager
{
    const STATE = 'uibms_wpi_autoload_state';
    const WINDOW = 64;
    const TTL = 300;
    const HISTORY = 20;
    const MAX_VALUE = 1048576;
    const MAX_ENABLE = 65536;
    const FLAGS = array('yes','no','on','off','auto','auto-on','auto-off');
    const DEFAULT_AUTO = array('yes','on','auto-on','auto');

    /**
     * Db.
     *
     * @var mixed
     */
    private $db;
    /**
     * Table.
     *
     * @var mixed
     */
    private $table;
    /**
     * Lock.
     *
     * @var mixed
     */
    private $lock;
    /**
     * Prefix.
     *
     * @var mixed
     */
    private $prefix;

    /**
     * Permitted.
     *
     * @return bool
     */
    public static function permitted(): bool
    {
        return PHP_INT_SIZE >= 8 && current_user_can( 'manage_options' )
            && current_user_can( 'view_site_health_checks' ) && !is_multisite();
    }

    /**
     * Initialize the instance.
     *
     * @param mixed $db Db.
     * @throws \RuntimeException On failure.
     */
    public function __construct($db)
    {
        if (!self::permitted() || !is_object( $db ) || get_class( $db ) !== 'wpdb'
            || (defined( 'WP_CONTENT_DIR' ) && is_file( WP_CONTENT_DIR.'/db.php' ))) {
            throw new \RuntimeException( 'restricted' );
        }
        $p = $db->prefix ?? null;
        if (!is_string( $p ) || !preg_match( '/\A[A-Za-z0-9_]+\z/D',$p )
            || ($db->options ?? null) !== $p.'options' || strlen( $p.'options' ) > 64) {
            throw new \RuntimeException( 'restricted' );
        }
        $this->db = $db;
        $this->prefix = $p;
        $this->table = chr( 96 ).$p.'options'.chr( 96 );
        // Share POL-06's site-specific advisory lock.
        $this->lock = 'wpi_db_'.substr( hash( 'sha256',(defined( 'DB_NAME' )?DB_NAME:'')."\0".$p ),0,56 );
    }

    /**
     * Id.
     *
     * @param mixed $value Value.
     * @return int|null
     */
    public static function id($value): ?int
    {
        return (is_string( $value )||is_int( $value )) && preg_match( '/\A[0-9]{1,15}\z/D',(string) $value )
            ? (int) $value : null;
    }

    /**
     * Autoload values.
     *
     * @throws \RuntimeException On failure.
     * @return array
     */
    public static function autoload_values(): array
    {
        $values = function_exists( 'wp_autoload_values_to_autoload' )
            ? wp_autoload_values_to_autoload() : array('yes');
        if (!is_array( $values ) || count( $values )>4) {
throw new \RuntimeException( 'restricted' );
        }
        foreach ($values as $v) {
            if (!is_string( $v ) || !in_array( $v,self::DEFAULT_AUTO,true )) {
throw new \RuntimeException( 'restricted' );
            }
        }
        $values = array_values( array_unique( $values ) );
        sort( $values );
        return $values;
    }

    /**
     * Status.
     *
     * @param string $flag Flag.
     * @param array  $values Values.
     * @return string
     */
    public static function status(string $flag, array $values): string
    {
        if (!in_array( $flag,self::FLAGS,true )) {
return 'unknown';
        }
        return in_array( $flag,$values,true ) ? 'enabled' : 'disabled';
    }

    /**
     * Visible name.
     *
     * @param string $name Name.
     * @return bool
     */
    public static function visible_name(string $name): bool
    {
        return preg_match( '/\A[A-Za-z0-9_.-]{1,120}\z/D',$name ) === 1
            && !preg_match( '/(?:password|passwd|secret|token|credential|license|session|api[_-]?key|private[_-]?key|_transient_|[a-f0-9]{24,})/i',$name );
    }

    /**
     * Conservative policy: no core/reserved/registered/credential-like or
     * unscoped names. A namespace is not proof of ownership or safe usage.
     *
     * @param string $name Name.
     * @param string $prefix Prefix.
     * @return bool
     */
    public static function eligible_name(string $name,string $prefix): bool
    {
        if (!self::visible_name( $name ) || !preg_match( '/\A[a-z][a-z0-9-]{2,40}_[a-z0-9_.-]+\z/D',$name )) {
return false;
        }
        if (stripos( $name,$prefix )===0 || preg_match( '/\A(?:wp_|wordpress_|uibms_|wpi_|site_|blog_|admin_|active_|auto_|default_|comment_|comments_|mailserver_|rss_|posts_|rewrite_|permalink_|theme_|widget_|sidebars_|upload_|uploads_|thumbnail_|medium_|large_|image_|page_|show_|close_|thread_|link_|links_|use_|update_|users_|user_|initial_|finished_|recently_|uninstall_|moderation_|category_|ping_|db_|gmt_|date_|time_|timezone_|start_|require_|sticky_|disallowed_|html_|avatar_|hack_|can_|doing_|recovery_|core_|privacy_|paused_|fresh_|dismissed_|new_|registration_)/i',$name )) {
return false;
        }
        if (preg_match( '/(?:^|[_-])(?:roles|capabilities|auth|salt|nonce|cron|cache|key|pass|login|security|checkout|payment)(?:$|[_-])/i',$name )) {
return false;
        }
        if (function_exists( 'get_registered_settings' )) {
            $settings = get_registered_settings();
            if (isset( $settings[$name] )) {
return false;
            }
        }
        return true;
    }

    /**
     * Mutation supported.
     *
     * @return bool
     */
    public static function mutation_supported(): bool
    {
        if (!self::permitted() || wp_using_ext_object_cache() || !empty( $GLOBALS['_wp_suspend_cache_invalidation'] )) {
return false;
        }
        $expected = function_exists( 'wp_autoload_values_to_autoload' ) ? self::DEFAULT_AUTO : array('yes');
        sort( $expected );
        try {
return self::autoload_values() === $expected;
} catch (\Throwable $e) {
return false; }
    }

    /**
     * Rows.
     *
     * @param string $sql Sql.
     * @param array  $args Args.
     * @throws \RuntimeException On failure.
     * @return array
     */
    private function rows(string $sql,array $args=array()): array
    {
        $rows = $this->db->get_results( $args?$this->db->prepare( $sql,$args ):$sql,ARRAY_A );
        if (!is_array( $rows ) || '' !== $this->db->last_error) {
throw new \RuntimeException( 'unavailable' );
        }
        return $rows;
    }
    /**
     * Scalar.
     *
     * @param string $sql Sql.
     * @param array  $args Args.
     * @throws \RuntimeException On failure.
     * @return mixed
     */
    private function scalar(string $sql,array $args)
    {
        $r = $this->db->get_var( $this->db->prepare( $sql,$args ) );
        if ('' !== $this->db->last_error) {
throw new \RuntimeException( 'unavailable' );
        }
        return $r;
    }
    /**
     * Change.
     *
     * @param string $sql Sql.
     * @param array  $args Args.
     * @throws \RuntimeException On failure.
     * @return int
     */
    private function change(string $sql,array $args): int
    {
        $n = $this->db->query( $this->db->prepare( $sql,$args ) );
        if (!is_int( $n ) || '' !== $this->db->last_error) {
throw new \RuntimeException( 'unavailable' );
        }
        return $n;
    }
    /**
     * Decoded row.
     *
     * @param array $r R.
     * @param bool  $hash Hash.
     * @throws \RuntimeException On failure.
     * @return array
     */
    private static function decoded_row(array $r,bool $hash=false): array
    {
        $id = self::id( $r['option_id']??null );
        $bytes = self::id( $r['bytes']??null );
        if (!$id || null === $bytes || !is_string( $r['option_name']??null )
            || strlen( $r['option_name'] )>764 || !is_string( $r['autoload']??null ) || strlen( $r['autoload'] )>20) {
            throw new \RuntimeException( 'unavailable' );
        }
        $out = array('id'=>$id,'name'=>$r['option_name'],'bytes'=>$bytes,'flag'=>$r['autoload']);
        if ($hash) {
            if (!is_string( $r['digest']??null )||!preg_match( '/\A[a-f0-9]{64}\z/D',$r['digest'] )) {
throw new \RuntimeException( 'protected' );
            }
            $out['digest']=$r['digest'];
        }
        return $out;
    }

    /**
     * One primary-key window, never a full scan, count or unrestricted sort.
     *
     * @param int $cursor Cursor.
     * @throws \RuntimeException On failure.
     * @return array
     */
    public function inspect(int $cursor=0): array
    {
        if (!self::permitted() || self::id( $cursor )===null) {
throw new \RuntimeException( 'restricted' );
        }
        $values = self::autoload_values();
        $old = $this->db->suppress_errors( true );
        try {
            $sql = 'SELECT option_id, option_name, autoload, OCTET_LENGTH(option_value) AS bytes FROM '.$this->table
                .' FORCE INDEX (PRIMARY)'.($cursor?' WHERE option_id < %d':'').' ORDER BY option_id DESC LIMIT '.(self::WINDOW+1);
            $rows = $this->rows( $sql,$cursor?array($cursor):array() );
            if (count( $rows )>self::WINDOW+1) {
throw new \RuntimeException( 'unavailable' );
            }
            $more = count( $rows )>self::WINDOW;
            $items = array();
$bytes=0;
$count=0;
$unknown=0;
$last=0;
            $can_change=self::mutation_supported();
            foreach (array_slice( $rows,0,self::WINDOW ) as $raw) {
                $r = self::decoded_row( $raw );
                if (($last && $r['id'] >= $last)||($cursor && $r['id'] >= $cursor)) {
throw new \RuntimeException( 'unavailable' );
                }
                $last=$r['id'];
                $r['status']=self::status( $r['flag'],$values );
                if ('enabled' === $r['status']) {
$bytes+=$r['bytes'];
++$count; }
                if ('unknown' === $r['status']) {
++$unknown;
                }
                $r['eligible']=$can_change && self::eligible_name( $r['name'],$this->prefix )
                    && $r['bytes']<=self::MAX_VALUE && ('enabled' === $r['status']||('disabled' === $r['status']&&$r['bytes']<=self::MAX_ENABLE))
                    && in_array( $r['flag'],self::FLAGS,true )
                    && (function_exists( 'wp_autoload_values_to_autoload' )||in_array( $r['flag'],array('yes','no'),true ));
                if (!self::visible_name( $r['name'] )) {
$r['name']='';
                }
                if ('unknown' === $r['status']) {
$r['flag']='';
                }
                $items[]=$r;
            }
            usort(
                $items,
                static function ($a,$b) {
                $cmp=$b['bytes']<=>$a['bytes'];
                return 0!==$cmp?$cmp:($b['id']<=>$a['id']);
                }
            );
            return array('items'=>$items,'bytes'=>$bytes,'enabled'=>$count,'unknown'=>$unknown,'next'=>$more?$last:0,'at'=>time());
        } finally {
$this->db->suppress_errors( $old ); }
    }

    /**
     * Row.
     *
     * @param int $id Id.
     * @throws \RuntimeException On failure.
     * @return array
     */
    private function row(int $id): array
    {
        $rows = $this->rows(
            'SELECT option_id,option_name,autoload,OCTET_LENGTH(option_value) AS bytes,'
            .'CASE WHEN OCTET_LENGTH(option_value)<=%d THEN SHA2(option_value,256) ELSE NULL END AS digest FROM '
            .$this->table.' WHERE option_id=%d LIMIT 1',
            array(self::MAX_VALUE,$id)
        );
        if (count( $rows )!==1) {
throw new \RuntimeException( 'stale' );
        }
        $r=self::decoded_row( $rows[0],true );
        if ($r['id']!==$id || !self::eligible_name( $r['name'],$this->prefix ) || $r['bytes']>self::MAX_VALUE
            || !in_array( $r['flag'],self::FLAGS,true )
            || (!function_exists( 'wp_autoload_values_to_autoload' )&&!in_array( $r['flag'],array('yes','no'),true ))) {
            throw new \RuntimeException( 'protected' );
        }
        return $r;
    }

    /**
     * Valid record.
     *
     * @param mixed $r R.
     * @return bool
     */
    public static function valid_record($r): bool
    {
        return is_array( $r ) && is_string( $r['token']??null ) && preg_match( '/\A[a-f0-9]{48}\z/D',$r['token'] )
            && is_int( $r['user']??null ) && $r['user']>0 && is_int( $r['at']??null ) && $r['at']>0
            && is_int( $r['id']??null ) && self::id( $r['id'] )>0 && is_int( $r['bytes']??null ) && $r['bytes']>=0 && $r['bytes']<=self::MAX_VALUE
            && is_string( $r['name']??null ) && self::visible_name( $r['name'] )
            && is_string( $r['digest']??null ) && preg_match( '/\A[a-f0-9]{64}\z/D',$r['digest'] )
            && in_array( $r['from']??null,self::FLAGS,true ) && in_array( $r['to']??null,self::FLAGS,true ) && $r['from']!==$r['to']
            && in_array( $r['status']??null,array('preview','started','completed','unconfirmed','stale'),true );
    }
    /**
     * Decode.
     *
     * @param mixed $raw Raw.
     * @throws \RuntimeException On failure.
     * @return array
     */
    private static function decode($raw): array
    {
        if (null === $raw || false === $raw) {
return array('plan'=>null,'history'=>array());
        }
        if (!is_string( $raw )||strlen( $raw )>32768) {
throw new \RuntimeException( 'storage' );
        }
        $s=json_decode( $raw,true,12 );
        if (!is_array( $s )||!array_key_exists( 'plan',$s )||!is_array( $s['history']??null )||count( $s['history'] )>self::HISTORY
            || (null !== $s['plan']&&(!self::valid_record( $s['plan'] )||'preview' !== $s['plan']['status']))) {
throw new \RuntimeException( 'storage' );
        }
        foreach ($s['history'] as $r) {
if (!self::valid_record( $r )||'preview' === $r['status']) {
throw new \RuntimeException( 'storage' );
        }
        }
        return $s;
    }
    /**
     * View.
     *
     * @return array
     */
    public static function view(): array
    {
        if (!self::permitted()) {
return array('plan'=>null,'history'=>array());
        }
        $s=self::decode( get_option( self::STATE,false ) );
        $p=$s['plan'];
        if ($p && (get_current_user_id() !== $p['user']||$p['at']>time()||time()-$p['at']>self::TTL)) {
$s['plan']=null;
        }
        $s['history']=array_values(
            array_filter(
                $s['history'],
                static function ($r) {
                return get_current_user_id() === $r['user'];
                } 
            ) 
        );
        return $s;
    }
    /**
     * State.
     *
     * @throws \RuntimeException On failure.
     * @return array
     */
    private function state(): array
    {
        $rows=$this->rows(
            'SELECT CASE WHEN OCTET_LENGTH(option_value)<=32768 THEN option_value ELSE NULL END AS state_value, autoload FROM '
            .$this->table.' WHERE option_name=%s LIMIT 1',
            array(self::STATE)
        );
        if (!$rows) {
return self::decode( null );
        }
        if (count( $rows )!==1||!is_string( $rows[0]['state_value']??null )||!in_array( $rows[0]['autoload']??null,array('no','off'),true )) {
throw new \RuntimeException( 'storage' );
        }
        return self::decode( $rows[0]['state_value'] );
    }
    /**
     * Save.
     *
     * @param array $s S.
     * @throws \RuntimeException On failure.
     */
    private function save(array $s): void
    {
        $raw=wp_json_encode( $s );
        if (!is_string( $raw )||strlen( $raw )>32768) {
throw new \RuntimeException( 'storage' );
        }
        update_option( self::STATE,$raw,false );
        if ($this->state()!==$s) {
throw new \RuntimeException( 'storage' );
        }
    }
    /**
     * Guard.
     *
     * @throws \RuntimeException On failure.
     */
    private function guard(): void
    {
        if (!self::mutation_supported()||(string) $this->scalar( 'SELECT IS_USED_LOCK(%s)=CONNECTION_ID()',array($this->lock) )!=='1') {
throw new \RuntimeException( 'busy' );
        }
    }
    /**
     * Locked.
     *
     * @param callable $callback Callback.
     * @throws \RuntimeException On failure.
     * @return array
     */
    private function locked(callable $callback): array
    {
        if (!self::mutation_supported()) {
throw new \RuntimeException( 'restricted' );
        }
        $old=$this->db->suppress_errors( true );
$held=false;
        try {
            if ((string) $this->scalar( 'SELECT GET_LOCK(%s,0)',array($this->lock) )!=='1') {
throw new \RuntimeException( 'busy' );
            }
            $held=true;
            return $callback();
        } finally {
            if ($held) {
try {
$this->scalar( 'SELECT RELEASE_LOCK(%s)',array($this->lock) );
} catch ( \Throwable $e ) {
/* Non-fatal fallback; keep caller resilient. */ unset( $e ); } }
            $this->db->suppress_errors( $old );
        }
    }

    /**
     * Matches.
     *
     * @param array  $row Row.
     * @param array  $p P.
     * @param string $flag Flag.
     * @return bool
     */
    private static function matches(array $row,array $p,string $flag): bool
    {
        return $row['id']===$p['id'] && $row['name']===$p['name'] && $row['bytes']===$p['bytes']
            && hash_equals( $p['digest'],$row['digest'] ) && $row['flag']===$flag;
    }
    /**
     * Preview.
     *
     * @param int    $id Id.
     * @param string $direction Direction.
     * @param string $restore Restore.
     * @throws \RuntimeException On failure.
     * @return array
     */
    public function preview(int $id,string $direction,string $restore=''): array
    {
        return $this->locked(
            function () use ($id,$direction,$restore) {
            $s=$this->state();
            $r=$this->row( $id );
            $values=self::autoload_values();
            $status=self::status( $r['flag'],$values );
            if ('restore' === $direction) {
                $latest=null;
                foreach (array_reverse( $s['history'] ) as $record) {
            if ($record['id']===$id) {
                        $latest=$record;
                        break;}
                }
                if (!$latest||'completed' !== $latest['status']||get_current_user_id() !== $latest['user']||$latest['token']!==$restore
                    || !self::matches( $r,$latest,$latest['to'] )) {
            throw new \RuntimeException( 'stale' );
                }
                $to=$latest['from'];
            } elseif ('enable' === $direction&&'disabled' === $status&&$r['bytes']<=self::MAX_ENABLE) {
                $to=function_exists( 'wp_autoload_values_to_autoload' )?'on':'yes';
            } elseif ('disable' === $direction&&'enabled' === $status) {
                $to=function_exists( 'wp_autoload_values_to_autoload' )?'off':'no';
            } else {
            throw new \RuntimeException( 'protected' );
            }
            if ($to===$r['flag']||self::status( $to,$values )===$status) {
            throw new \RuntimeException( 'protected' );
            }
            if (!function_exists( 'wp_autoload_values_to_autoload' )&&!in_array( $to,array('yes','no'),true )) {
            throw new \RuntimeException( 'restricted' );
            }
            $p=array('token'=>bin2hex( random_bytes( 24 ) ),'user'=>get_current_user_id(),'at'=>time(),
                'id'=>$r['id'],'name'=>$r['name'],'bytes'=>$r['bytes'],'digest'=>$r['digest'],'from'=>$r['flag'],'to'=>$to,'status'=>'preview',);
            $s['plan']=$p;
            $this->guard();
            $this->save( $s );
            return $p;
            }
        );
    }
    /**
     * Check plan.
     *
     * @param array  $s S.
     * @param string $token Token.
     * @throws \RuntimeException On failure.
     * @return array
     */
    private static function check_plan(array $s,string $token): array
    {
        $p=$s['plan'];
        if (!$p||get_current_user_id() !== $p['user']||$p['token']!==$token||$p['at']>time()||time()-$p['at']>self::TTL) {
throw new \RuntimeException( 'stale' );
        }
        return $p;
    }
    /**
     * Cancel.
     *
     * @param string $token Token.
     * @return array
     */
    public function cancel(string $token): array
    {
        return $this->locked(
            function () use ($token) {
            $s=$this->state();
            self::check_plan( $s,$token );
            $s['plan']=null;
            $this->guard();
            $this->save( $s );
            return array('status'=>'cancelled');
            }
        );
    }
    /**
     * Execute.
     *
     * @param string $token Token.
     * @param bool   $confirm Confirm.
     * @param bool   $backup Backup.
     * @throws \RuntimeException On failure.
     * @return array
     */
    public function execute(string $token,bool $confirm,bool $backup): array
    {
        if (!$confirm||!$backup) {
throw new \RuntimeException( 'confirmation' );
        }
        return $this->locked(
            function () use ($token) {
            $s=$this->state();
            $p=self::check_plan( $s,$token );
            if (!self::matches( $this->row( $p['id'] ),$p,$p['from'] )) {
            throw new \RuntimeException( 'stale' );
            }
            $this->guard();
            // Consume preview and persist recovery before touching the target.
            $s['plan']=null;
            $p['status']='started';
            $p['at']=time();
            $s['history'][]=$p;
            $s['history']=array_slice( $s['history'],-self::HISTORY );
            $this->save( $s );
            $index=count( $s['history'] )-1;
            try {
                $this->guard();
                // Core's boolean setter does not offer a conditional write or exact
                // restoration of dynamic/legacy flags. Use one native wpdb CAS, only
                // the flag column, identity, prior flag, length and server-side digest.
                $n=$this->change(
                    'UPDATE '.$this->table.' SET autoload=%s WHERE option_id=%d AND BINARY option_name=%s'
                    .' AND BINARY autoload=%s AND OCTET_LENGTH(option_value)=%d AND SHA2(option_value,256)=%s',
                    array($p['to'],$p['id'],$p['name'],$p['from'],$p['bytes'],$p['digest'])
                );
                wp_cache_delete( $p['name'],'options' );
            wp_cache_delete( 'alloptions','options' );
            wp_cache_delete( 'notoptions','options' );
                $p['status']=1 === $n&&self::matches( $this->row( $p['id'] ),$p,$p['to'] )?'completed':(0 === $n?'stale':'unconfirmed');
            } catch (\Throwable $e) {
            $p['status']='unconfirmed'; }
            $s['history'][$index]=$p;
            $this->guard();
            $this->save( $s );
            return $p;
            }
        );
    }
}
