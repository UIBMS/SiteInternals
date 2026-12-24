<?php
/**
 * Collector definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Automation;

if (!defined( 'ABSPATH' )) {
exit; }
require_once __DIR__.'/class-grant.php';
require_once __DIR__.'/class-scheduledcorecheck.php';

use UIBMS\WPInternals\Diagnostics\Registry;
use UIBMS\WPInternals\Diagnostics\Runner;
use UIBMS\WPInternals\Diagnostics\DatabaseCheck;
use UIBMS\WPInternals\Diagnostics\RuntimeCheck;
use UIBMS\WPInternals\Diagnostics\RuntimeDiagnostics;

/**
 * Collector class.
 */
final class Collector
{
    /**
     * Use the manual writer locks in compatible order without touching existing storage.
     *
     * @param mixed    $db Db.
     * @param callable $work Work.
     * @return mixed
     */
    public static function exclusive($db,callable $work)
    {
        $prefix=$db->prefix;
        if (!is_string( $prefix )||!preg_match( '/\A[A-Za-z0-9_]+\z/D',$prefix )) {
return 'restricted';
        }
        $suffix=substr( hash( 'sha256',DB_NAME.':'.$prefix ),0,60 );
        $held=array();
$previous=$db->suppress_errors( true );
        try {
            foreach (array('wpc:','wpi:','wpt:','wpf:') as $name) {
                $lock=$name.$suffix;
                $got=$db->get_var( $db->prepare( 'SELECT GET_LOCK(%s,0)',$lock ) );
                if ('' !== $db->last_error||'1' !== (string) $got) {
return '0' === (string) $got?'busy':'restricted';
                }
                $held[]=$lock;
            }
            $owned=static function () use ($db,&$held): bool {
                foreach ($held as $lock) {
if ((string) $db->get_var( $db->prepare( 'SELECT IS_USED_LOCK(%s)=CONNECTION_ID()',$lock ) )!=='1'||'' !== $db->last_error) {
return false;
                }
                }
                return true;
            };
            return $work( $owned );
        } finally {
            try {
foreach (array_reverse( $held ) as $lock) {
$db->get_var( $db->prepare( 'SELECT RELEASE_LOCK(%s)',$lock ) );
            }} finally {
$db->suppress_errors( $previous );}
        }
    }
    /**
     * Context.
     *
     * @return string|null
     */
    public static function context(): ?string
    {
        // WP-CLI cron commands may define DOING_CRON too; distinguish the SAPI.
        if (defined( 'WP_CLI' )&&WP_CLI) {
return 'cli';
        }
        if (defined( 'DOING_CRON' )&&DOING_CRON) {
return 'cron';
        }
        return null;
    }
    /**
     * Collect.
     *
     * @param mixed  $db Db.
     * @param string $profile Profile.
     * @param array  $grant Grant.
     * @throws \RuntimeException On failure.
     * @return array
     */
    public static function collect($db,string $profile,array $grant): array
    {
        if (self::context()===null||!isset( State::PROFILES[$profile] )||!Grant::valid( $grant )) {
throw new \RuntimeException( 'Scheduled collection restricted' );
        }
        $registry=new Registry();
        if ('wordpress' === $profile) {
require_once dirname( __DIR__ ).'/Diagnostics/class-coreaudit.php';
        }
        if ('database' === $profile) {
require_once dirname( __DIR__ ).'/Diagnostics/class-databasecheck.php';
        }
        if ('php' === $profile) {
require_once dirname( __DIR__ ).'/Diagnostics/class-runtimediagnostics.php';
        }
        foreach (State::PROFILES[$profile] as $id) {
            if ('wordpress' === $profile) {
$check=new ScheduledCoreCheck( $id,$grant );
            } elseif ('database' === $profile) {
$check=new DatabaseCheck( $db,$id );
            } elseif (RuntimeCheck::ID === $id) {
$check=new RuntimeCheck();
            } else {
$check=new RuntimeDiagnostics( $id,$db );
            }
            $registry->add( $check );
        }
        // Never initiate external diagnostic requests or mail from a scheduled profile.
        $blocked=false;
        $http=static function () use (&$blocked) {
$blocked=true;
return new \WP_Error( 'wpi_automation_http_restricted' );
};
        $mail=static function () use (&$blocked) {
$blocked=true;
return false;
};
        $schedule=static function () use (&$blocked) {
$blocked=true;
return false;
};
        add_filter( 'pre_http_request',$http,PHP_INT_MAX,3 );
        add_filter( 'pre_wp_mail',$mail,PHP_INT_MAX,2 );
        add_filter( 'pre_schedule_event',$schedule,PHP_INT_MAX,3 );
        try {
            $results=Runner::execute(
                $registry,
                State::PROFILES[$profile],
                static function () use ($db) {
                return $db->num_queries;
                } 
            );
            if ($blocked) {
throw new \RuntimeException( 'Scheduled collection attempted side effect' );
            }
            return array_map(
                static function (Finding $f) {
                return $f->data();
                },
                $results 
            );
        } finally {
            remove_filter( 'pre_http_request',$http,PHP_INT_MAX );
            remove_filter( 'pre_wp_mail',$mail,PHP_INT_MAX );
            remove_filter( 'pre_schedule_event',$schedule,PHP_INT_MAX );
        }
    }
}
