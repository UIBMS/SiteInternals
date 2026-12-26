<?php
/**
 * State definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Automation;

if (!defined( 'ABSPATH' )) {
exit; }
require_once dirname( __DIR__ ).'/Diagnostics/engine.php';

use UIBMS\WPInternals\Diagnostics\Finding;

/** Bounded, versioned data contract. Never trust a persisted callback or grant. */
final class State
{
    const FORMAT=1;
    const MIN_HOURS=1;
    const MAX_HOURS=168;
    const DEFAULT_HOURS=24;
    const DEFAULT_SEVERITY='warning';
    const ALERT_SEVERITIES=array('warning','critical');
    const GAP=300;
    const MAIL_GAP=86400;
    const MAX_SNAPSHOT=16384;
    const MAX_BYTES=65536;
    const PROFILES=array(
        'wordpress'=>array('core.audit_version','core.audit_configuration'),
        'database'=>array('database.version','database.connection','database.tables','database.options','database.transients','database.revisions'),
        'php'=>array('runtime.php_version','runtime.lifecycle','runtime.extensions','runtime.memory','runtime.request_limits','runtime.wordpress','runtime.database_advisor'),
    );
    const OUTCOMES=array('never','disabled','pending','running','saved','partial','failed','restricted','deferred','indeterminate');
    const MAIL_OUTCOMES=array('disabled','pending','accepted','failed','suppressed','unknown');
    /**
     * Token.
     *
     * @return string
     */
    public static function token(): string {
 return bin2hex( random_bytes( 16 ) ); }
    /**
     * Valid token.
     *
     * @param mixed $v V.
     * @return bool
     */
    public static function valid_token($v): bool {
 return is_string( $v )&&preg_match( '/\A[a-f0-9]{32}\z/D',$v )===1; }
    /**
     * Valid time.
     *
     * @param mixed $v V.
     * @return bool
     */
    public static function valid_time($v): bool {
 return is_int( $v )&&$v>=0; }
    /**
     * Hours.
     *
     * @param mixed $v V.
     * @return int|null
     */
    public static function hours($v): ?int
    {
        return is_string( $v ) && preg_match( '/\A[1-9][0-9]{0,2}\z/D', $v ) && self::valid_hours( (int) $v ) ? (int) $v : null;
    }

    /**
     * Validate the typed interval used by stored profiles and the scheduler.
     *
     * @param mixed $value Interval in hours.
     * @return bool
     */
    public static function valid_hours($value): bool
    {
        return is_int( $value ) && $value >= self::MIN_HOURS && $value <= self::MAX_HOURS;
    }
    /**
     * Profile.
     *
     * @return array
     */
    public static function profile(): array
    {
        return array('enabled'=>false,'hours'=>self::DEFAULT_HOURS,'actor'=>0,'life'=>'','network'=>'','generation'=>'','due'=>0,
            'started'=>0,'finished'=>0,'outcome'=>'never','snapshot'=>null,'attempt'=>null,'conditions'=>array(),);
    }
    /**
     * Defaults.
     *
     * @param int $site Site.
     * @return array
     */
    public static function defaults(int $site): array
    {
        return array('format'=>self::FORMAT,'site'=>$site,'profiles'=>array_fill_keys( array_keys( self::PROFILES ),self::profile() ),
            'event'=>null,'retired'=>null,'digest'=>null,'retired_digest'=>null,'severity'=>self::DEFAULT_SEVERITY,'mail'=>array('enabled'=>false,'actor'=>0,
            'life'=>'','network'=>'','generation'=>'','fingerprint'=>'','last_attempt'=>0,'outcome'=>'disabled',),
            'alert_status'=>'ready','last_dispatch'=>0,);
    }
    /**
     * Event.
     *
     * @param mixed $v V.
     * @return bool
     */
    public static function event($v): bool
    {
        return null === $v||(is_array( $v )&&array_keys( $v )===array('token','at')&&self::valid_token( $v['token'] )&&self::valid_time( $v['at'] )&&$v['at']>0);
    }
    /**
     * Snapshot.
     *
     * @param mixed  $v V.
     * @param string $profile Profile.
     * @return bool
     */
    public static function snapshot($v,string $profile): bool
    {
        if (null === $v) {
return true;
        }
        if (!is_array( $v )||array_keys( $v )!==array('run','context','at','findings')||!self::valid_token( $v['run'] )
            ||!in_array( $v['context'],array('cron','cli'),true )||!self::valid_time( $v['at'] )||0 === $v['at']
            ||!is_array( $v['findings'] )||count( $v['findings'] )!==count( self::PROFILES[$profile] )) {
return false;
        }
        $ids=array();
        foreach ($v['findings'] as $row) {
            if (!is_array( $row )) {
return false;
            }
            try {
$normalized=Finding::from_row( $row )->data();
if ($normalized!==$row) {
return false;
            } $ids[]=$normalized['check_id'];
} catch (\Throwable $e) {
return false;}
        }
        $json=wp_json_encode( $v );
        return self::PROFILES[$profile] === $ids&&is_string( $json )&&strlen( $json )<=self::MAX_SNAPSHOT;
    }
    /**
     * Fits snapshots.
     *
     * @param mixed $retained Retained.
     * @param mixed $attempt Attempt.
     * @return bool
     */
    public static function fits_snapshots($retained,$attempt): bool
    {
        $json=wp_json_encode( array($retained,$attempt) );
        return is_string( $json )&&strlen( $json )<=self::MAX_SNAPSHOT;
    }
    /**
     * Condition key.
     *
     * @param string $profile Profile.
     * @param string $check Check.
     * @param string $context Context.
     * @throws \InvalidArgumentException On failure.
     * @return string
     */
    public static function condition_key(string $profile,string $check,string $context): string
    {
        if (!isset( self::PROFILES[$profile] )||!in_array( $check,self::PROFILES[$profile],true )||!in_array( $context,array('cron','cli'),true )) {
            throw new \InvalidArgumentException( 'Invalid notification condition context' );
        }
        return 'php' === $profile?$check.':'.$context:$check;
    }
    /**
     * Condition keys.
     *
     * @param string $profile Profile.
     * @return array
     */
    private static function condition_keys(string $profile): array
    {
        if ('php' !== $profile) {
return self::PROFILES[$profile];
        }
        $keys=array();
        foreach (self::PROFILES[$profile] as $id) {
$keys[]=$id.':cron';
$keys[]=$id.':cli';}
        return $keys;
    }
    /**
     * Validate.
     *
     * @param array $s S.
     * @param int   $site Site.
     * @return bool
     */
    public static function validate(array $s,int $site): bool
    {
        $d=self::defaults( $site );
        if (array_keys( $s )!==array_keys( $d )||self::FORMAT !== $s['format']||$s['site']!==$site
            ||!is_array( $s['profiles'] )||array_keys( $s['profiles'] )!==array_keys( self::PROFILES )
            ||!self::event( $s['event'] )||!self::event( $s['retired'] )||!self::event( $s['digest'] )||!self::event( $s['retired_digest'] )||(null !== $s['event']&&null !== $s['retired'])||(null !== $s['digest']&&null !== $s['retired_digest'])||!in_array( $s['severity'],self::ALERT_SEVERITIES,true )
            ||!in_array( $s['alert_status'],array('ready','restricted','capacity'),true )||!self::valid_time( $s['last_dispatch'] )) {
return false;
        }
        foreach ($s['profiles'] as $id=>$p) {
            if (!is_array( $p )||array_keys( $p )!==array_keys( self::profile() )||!is_bool( $p['enabled'] )
                ||!self::valid_hours( $p['hours'] )
                ||!self::valid_time( $p['actor'] )||!self::valid_time( $p['due'] )||!self::valid_time( $p['started'] )||!self::valid_time( $p['finished'] )
                ||!in_array( $p['outcome'],self::OUTCOMES,true )||!self::snapshot( $p['snapshot'],$id )||!self::snapshot( $p['attempt'],$id )
                ||!self::fits_snapshots( $p['snapshot'],$p['attempt'] )
                ||!is_array( $p['conditions'] )||count( $p['conditions'] )>count( self::PROFILES[$id] )*('php' === $id?2:1)) {
return false;
            }
            if (!self::grant_shape( $p )) {
return false;
            }
            if ($p['enabled']&&0 === $p['due']) {
return false;
            }
            foreach ($p['conditions'] as $check=>$condition) {
                if (!in_array( $check,self::condition_keys( $id ),true )||!is_array( $condition )
                    ||array_keys( $condition )!==array('code','severity')||!is_string( $condition['code'] )
                    ||!Finding::valid_identifier( $condition['code'] )||!in_array( $condition['severity'],self::ALERT_SEVERITIES,true )) {
return false;
                }
            }
        }
        $m=$s['mail'];
        if (!is_array( $m )||array_keys( $m )!==array_keys( $d['mail'] )||!is_bool( $m['enabled'] )||!self::valid_time( $m['actor'] )
            ||!self::valid_time( $m['last_attempt'] )||!in_array( $m['outcome'],self::MAIL_OUTCOMES,true )
            ||!is_string( $m['fingerprint'] )||('' !== $m['fingerprint']&&!preg_match( '/\A[a-f0-9]{64}\z/D',$m['fingerprint'] ))||($m['enabled']&&'' === $m['fingerprint'])
            ||!self::grant_shape( $m )) {
return false;
        }
        $encoded=wp_json_encode( $s );
        return is_string( $encoded )&&strlen( $encoded )<=self::MAX_BYTES;
    }
    /**
     * Grant shape.
     *
     * @param array $p P.
     * @return bool
     */
    private static function grant_shape(array $p): bool
    {
        return is_string( $p['life'] )&&is_string( $p['network'] )&&is_string( $p['generation'] )&&('' === $p['generation']||self::valid_token( $p['generation'] ))
            &&('' === $p['life']||self::valid_token( $p['life'] ))&&('' === $p['network']||self::valid_token( $p['network'] ))
            &&(!$p['enabled']||($p['actor']>0&&self::valid_token( $p['life'] )&&self::valid_token( $p['generation'] )));
    }
    /**
     * Coalesce all missed intervals; advance from actual start, never catch up.
     *
     * @param int $now Now.
     * @param int $hours Hours.
     * @return int
     */
    public static function next(int $now,int $hours): int {
 return $now+$hours*3600; }
    /**
     * Due.
     *
     * @param array $s S.
     * @param int   $now Now.
     * @return string|null
     */
    public static function due(array $s,int $now): ?string
    {
        $key=null;
$at=PHP_INT_MAX;
        foreach ($s['profiles'] as $id=>$p) {
if ($p['enabled']&&$p['due']<=$now&&$p['due']<$at) {
$key=$id;
$at=$p['due'];}}
        return $key;
    }
    /**
     * Next due.
     *
     * @param array $s S.
     * @param int   $now Now.
     * @return int|null
     */
    public static function next_due(array $s,int $now): ?int
    {
        $times=array();
        foreach ($s['profiles'] as $p) {
if ($p['enabled']) {
$times[]=$p['due'];
        }
        }
        if (!$times) {
return null;
        }
        return max( $now+1,$s['last_dispatch']+self::GAP,min( $times ) );
    }
    /**
     * Strict future local date; reject nonexistent or ambiguous DST wall times.
     *
     * @param mixed         $text Text.
     * @param int           $now Now.
     * @param \DateTimeZone $zone Zone.
     * @return int|null
     */
    public static function first_time($text,int $now,\DateTimeZone $zone): ?int
    {
        if (!is_string( $text )||!preg_match( '/\A\d{4}-\d{2}-\d{2}T\d{2}:\d{2}\z/D',$text )) {
return null;
        }
        $dt=\DateTimeImmutable::createFromFormat( '!Y-m-d\TH:i',$text,$zone );
        if (!$dt||$dt->format( 'Y-m-d\TH:i' )!==$text) {
return null;
        }
        $at=$dt->getTimestamp();
        if ($at<=$now||$at>$now+31536000) {
return null;
        }
        $utc=\DateTimeImmutable::createFromFormat( '!Y-m-d\TH:i',$text,new \DateTimeZone( 'UTC' ) );
        $wall=$utc->getTimestamp();
        $transitions=$zone->getTransitions( $at-86400,$at+86400 );
        if (is_array( $transitions )) {
            $offsets=array_unique( array_column( $transitions,'offset' ) );
            $matches=0;
            foreach ($offsets as $offset) {
if ((new \DateTimeImmutable( '@'.($wall-$offset) ))->setTimezone( $zone )->format( 'Y-m-d\TH:i' )===$text) {
++$matches;
            }}
            if (1 !== $matches) {
return null;
            }
        }
        return $at;
    }
}
