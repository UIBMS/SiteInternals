<?php
/**
 * Core function tests definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Diagnostics;

if (!defined( 'ABSPATH' )) {
exit; }
require_once __DIR__.'/engine.php';
require_once __DIR__.'/class-corereportstore.php';
require_once __DIR__.'/class-corefunctioncheck.php';

/** Explicit, independent native tests and bounded private report slots. */
final class CoreFunctionTests
{
    const GROUPS=array('core_audit_function_tests'=>'function_latest','core_audit_cache_test'=>'function_cache','core_audit_media_test'=>'function_media');
    const CODES=array('function_test_observed','function_test_mismatch','function_test_metadata_observed','function_test_metadata_unverified','function_test_cache_unverified','function_test_cleanup_unverified','function_test_fixture_unverified','function_test_editor_unavailable','function_test_editor_unverified','function_test_resize_unverified','budget_exhausted','prerequisite_unavailable','check_failed');
    const EVIDENCE=array('duration_ms','matched','option_shape_known','post_type_registered','title_support_observed','external_cache','add_confirmed','read_observed','cleanup_verified','decoded','budget_exceeded');
    /**
     * Allowed.
     *
     * @return bool
     */
    public static function allowed(): bool {
return current_user_can( 'manage_options' )&&(!is_multisite()||is_super_admin());}
    /**
     * Ids.
     *
     * @param string $slot Slot.
     * @throws \InvalidArgumentException On failure.
     * @return array
     */
    private static function ids(string $slot): array
    {
        if ('function_cache' === $slot) {
return array(CoreFunctionCheck::CACHE);
        }
        if ('function_media' === $slot) {
return array(CoreFunctionCheck::MEDIA);
        }
        if (in_array( $slot,array('function_latest','function_usable'),true )) {
return CoreFunctionCheck::LOCAL;
        }
        throw new \InvalidArgumentException( 'Unknown function report' );
    }
    /**
     * Complete.
     *
     * @param array $rows Rows.
     * @return bool
     */
    private static function complete(array $rows): bool
    {
        foreach ($rows as $row) {
if (!in_array( $row['status'],array('healthy','information','warning'),true )) {
return false;
        }
        }
        return true;
    }
    /**
     * Validate.
     *
     * @param string     $slot Slot.
     * @param array|null $report Report.
     * @return array|null
     */
    public static function validate(string $slot,?array $report): ?array
    {
        try {
            $ids=self::ids( $slot );
            if (!is_array( $report )||($report['format']??null)!==1||!is_bool( $report['complete']??null )||!is_array( $report['results']??null )||array_keys( $report['results'] )!==range( 0,count( $ids )-1 )) {
return null;
            }
            $rows=array();
            foreach ($report['results'] as $i=>$row) {
                if (!is_array( $row )) {
return null;
                }
                $data=Finding::from_row( $row )->data();
                if ($data['check_id']!==$ids[$i]||!in_array( $data['code'],self::CODES,true )||!in_array( $data['source'],array('engine','wordpress_function_test'),true )||'site' !== $data['scope']) {
return null;
                }
                $ev=json_decode( $data['evidence'],true );
                if (array_diff( array_keys( $ev ),self::EVIDENCE )) {
return null;
                }
                foreach ($ev as $k=>$v) {
if ('duration_ms' === $k?(!is_numeric( $v )||$v<0||$v>60000):!is_bool( $v )) {
return null;
                }
                }
                $rows[]=$data;
            }
            if (self::complete( $rows )!==$report['complete']) {
return null;
            }
            if ('function_usable' === $slot&&!$report['complete']) {
return null;
            }
            return array('format'=>1,'complete'=>$report['complete'],'checked_at'=>$rows[count( $rows )-1]['measured_at'],'results'=>$rows);
        } catch (\Throwable $e) {
return null;}
    }
    /**
     * Read.
     *
     * @return array
     */
    public static function read(): array
    {
        if (!self::allowed()) {
return array();
        }
        try {
            global $wpdb;
$store=new CoreReportStore( $wpdb,false,true );
$out=array();
            foreach (CoreReportStore::FUNCTION_KEYS as $slot) {
$out[$slot]=self::validate( $slot,$store->get( $slot ) );
            }
            return $out;
        } catch (\Throwable $e) {
return array();}
    }
    /**
     * Preserve cleanup warning even if the cooperative budget was exceeded.
     *
     * @param CoreFunctionCheck $check Check.
     * @param mixed             $db Db.
     * @return Finding
     */
    private static function probe(CoreFunctionCheck $check,$db): Finding
    {
        $start=CoreConfig::monotonic_ms();
$queries=(int) $db->num_queries;
$memory=memory_get_usage();
        try {
$f=$check->available()?$check->run():new Finding( $check->id(),'restricted','prerequisite_unavailable','engine','site','unknown',array() );} catch (\Throwable $e) {
$f=new Finding( $check->id(),'not_verified','check_failed','engine','site','unknown',array() );}
        $media=$check->id()===CoreFunctionCheck::MEDIA;
        if ((CoreConfig::monotonic_ms()-$start)>=($media?2000:500)||(int) $db->num_queries-$queries>=20||memory_get_usage()-$memory>=($media?8388608:1048576)) {
            $d=$f->data();
$e=json_decode( $d['evidence'],true );
$e['budget_exceeded']=true;
            return new Finding(
                $check->id(),
                'function_test_cleanup_unverified' === $d['code']?'warning':'not_verified',
                'function_test_cleanup_unverified' === $d['code']?$d['code']:'budget_exhausted',
                'wordpress_function_test',
                'site',
                'unknown',
                $e
            );
        }
        return $f;
    }
    /**
     * Run.
     *
     * @param string $action Action.
     * @return string
     */
    public static function run(string $action): string
    {
        if (!self::allowed()||!isset( self::GROUPS[$action] )) {
return 'restricted';
        }
        try {
            global $wpdb;
$slot=self::GROUPS[$action];
            return (new CoreReportStore( $wpdb,false,true ))->exclusive(
                static function (CoreReportStore $store) use ($wpdb,$slot) {
                $ids=self::ids( $slot );
                $rows=array();
                if ('function_latest' === $slot) {
                    $registry=new Registry();
                    foreach ($ids as $id) {
                $registry->add( new CoreFunctionCheck( $id ) );
                    }
                    foreach (Runner::execute(
                        $registry,
                        $ids,
                        static function () use ($wpdb) {
                        return $wpdb->num_queries;
                        } 
                    ) as $finding) {
                $rows[]=$finding->data();
                    }
                } else {
                $rows[]=self::probe( new CoreFunctionCheck( $ids[0] ),$wpdb )->data();
                }
                $report=self::validate( $slot,array('format'=>1,'complete'=>self::complete( $rows ),'results'=>$rows) );
                if (null === $report) {
                return 'restricted';
                }
                $store->put( $slot,$report );
                if ('function_latest' === $slot&&$report['complete']) {
                $store->put( 'function_usable',$report );
                }
                return 'saved';
                }
            );
        } catch (\Throwable $e) {
return 'restricted';}
    }
}
