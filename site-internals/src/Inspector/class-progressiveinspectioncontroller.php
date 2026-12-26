<?php
/**
 * Progressive inspection controller definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Inspector;

if ( ! defined( 'ABSPATH' )) {
exit;
}
require_once __DIR__ . '/class-progressiveportableworker.php';
require_once dirname( __DIR__ ) . '/Support/class-inspectionpagination.php';
use UIBMS\WPInternals\Support\InspectionPagination;

/** Portable inspection lifecycle. Independent per-plugin claims; transactional cursors and findings. */
final class ProgressiveInspectionController
{
    const SCHEMA = 8;
    const TTL = 900; // Inactivity only, refreshed after each acknowledged batch or report page.
    /**
     * Store.
     *
     * @var mixed
     */
    private $store;
    /**
     * Worker.
     *
     * @var mixed
     */
    private $worker;
    /**
     * Resolve.
     *
     * @var mixed
     */
    private $resolve;
    /**
     * Clock.
     *
     * @var mixed
     */
    private $clock;
    /**
     * Initialize the instance.
     *
     * @param ProgressiveWorkStore      $store Store.
     * @param ProgressivePortableWorker $worker Worker.
     * @param callable                  $resolve Resolve.
     * @param callable|null             $clock Clock.
     */
    public function __construct( ProgressiveWorkStore $store, ProgressivePortableWorker $worker, callable $resolve, ?callable $clock = null )
    {
$this->store = $store;
$this->worker = $worker;
$this->resolve = $resolve;
$this->clock = $clock ?? static function () {
return time();
};}
    /**
     * Valid job.
     *
     * @param array $j J.
     * @return bool
     */
    public static function valid_job( array $j ): bool
    {
        if (($j['schema'] ?? null) !== self::SCHEMA || ($j['profile'] ?? null) !== 'native' || ! is_string( $j['token'] ?? null ) || ! preg_match( '/\A[a-f0-9]{64}\z/D',$j['token'] ) ||
            ! is_string( $j['file'] ?? null ) || ! is_string( $j['version'] ?? null ) || ! InspectionTarget::valid( $j['file'],$j['version'] ) ||
            ! in_array( $j['state'] ?? null,array('ready','incomplete','cancelled','stale','failed'),true ) ||
            ! in_array( $j['phase'] ?? null,array('cleanup','scan','verify','done'),true ) || ! is_bool( $j['main_seen'] ?? null ) || ! is_array( $j['root_meta'] ?? null )) {
return false;
        }
        foreach (array('actor','site','created','expires','device','discovered','php_files','bytes','skipped','unsafe','errors','warnings','verify_after','generation','report_bytes','php_discovered','dirs_pending','scan_ms','cache_hits') as $k) {
            if ( ! is_int( $j[ $k ] ?? null ) || $j[ $k ] < 0) {
return false;
            }
        }
        if ( isset( $j['omissions'] ) ) {
            $omissions = $j['omissions'];
            if ( ! is_array( $omissions ) || array_keys( $omissions ) !== array( 'memory', 'analysis' ) ||
                ! is_int( $omissions['memory'] ) || ! is_int( $omissions['analysis'] ) ||
                $omissions['memory'] < 0 || $omissions['analysis'] < 0 || $omissions['memory'] + $omissions['analysis'] !== $j['skipped'] ) {
                return false;
            }
        }
        if ( isset( $j['source_stamp'] ) && ( ! is_string( $j['source_stamp'] ) || ! preg_match( '/\A[a-f0-9]{64}\z/D', $j['source_stamp'] ) ) ) {
            return false;
        }
        if (isset( $j['wp_minimum'] ) && ( ! is_int( $j['wp_minimum'] ) || $j['wp_minimum'] < 10000 || $j['wp_minimum'] > 999999)) {
return false;
        }
        if (array_key_exists( 'report_available',$j ) && ! is_bool( $j['report_available'] )) {
return false;
        }
        if (isset( $j['report_format'] ) && (InspectionJsonlReport::FORMAT !== $j['report_format'] ||
            ( ! in_array( $j['report_location'] ?? null,InspectionReportStorage::LOCATIONS,true ) && ! (($j['report_available'] ?? true) === false && ($j['report_location'] ?? null) === '')))) {
return false;
        }
        if (($j['report_available'] ?? true) === false && 0 !== $j['report_bytes']) {
return false;
        }
        if ( isset( $j['resources'] ) && ! InspectorResources::valid_snapshot( $j['resources'] ) ) {
            return false;
        }
        if (isset( $j['report_fault'] ) && ! in_array( $j['report_fault'],InspectorResources::REPORT_FAULTS,true )) {
return false;
        }
        if ( isset( $j['report_prefix'] ) ) {
            $p = $j['report_prefix'];
            if ( ! is_array( $p ) || array_keys( $p ) !== array('report_bytes','errors','warnings','filter_counts') || ($j['report_available'] ?? true) !== false) {
return false;
            }
            foreach (array('report_bytes','errors','warnings') as $k) {
if ( ! is_int( $p[ $k ] ) || $p[ $k ] < 0) {
return false;
            }
            }
            if (0 === $p['report_bytes'] || $p['errors'] > $j['errors'] || $p['warnings'] > $j['warnings'] || ! is_array( $p['filter_counts'] ) || array_keys( $p['filter_counts'] ) !== array_keys( FindingAssessment::counts() )) {
return false;
            }
            foreach ($p['filter_counts'] as $k => $n) {
if ( ! is_int( $n ) || $n < 0 || $n > ($j['filter_counts'][ $k ] ?? -1)) {
return false;
            }
            }
        }
        if ( ! is_array( $j['filter_counts'] ?? null ) || array_keys( $j['filter_counts'] ) !== array_keys( FindingAssessment::counts() )) {
return false;
        }
        foreach ($j['filter_counts'] as $n) {
if ( ! is_int( $n ) || $n < 0 || $n > $j['errors'] + $j['warnings']) {
return false;
        }
        }
        return $j['actor'] > 0 && $j['site'] > 0 && $j['created'] > 0 && $j['expires'] >= $j['created'] && ('incomplete' !== $j['state'] || 'done' === $j['phase']);
    }
    /**
     * Same.
     *
     * @param array  $j J.
     * @param int    $actor Actor.
     * @param int    $site Site.
     * @param string $file File.
     * @param string $version Version.
     * @return bool
     */
    private static function same( array $j, int $actor, int $site, string $file, string $version ): bool
    {
return $j['actor'] === $actor && $j['site'] === $site && $j['file'] === $file && $j['version'] === $version && 'native' === $j['profile'];}
    /**
     * Now.
     *
     * @return int
     */
    private function now(): int{
return (int) call_user_func( $this->clock );}
    /**
     * Public job.
     *
     * @param array $j J.
     * @return array
     */
    private static function public_job( array $j ): array
    {
return array_intersect_key( $j,array_flip( array('token','file','version','profile','state','phase','created','expires','generation','discovered','php_files','errors','warnings','skipped','unsafe','bytes','php_discovered','dirs_pending','scan_ms','cache_hits','report_available','report_fault') ) );}
    /**
     * Save.
     *
     * @param array $j J.
     */
    private function save( array &$j ): void
    {
        $this->store->write( $j );
        if ($this->store instanceof ParallelInspectionStore) {
$j = $this->store->written_job();
        }
    }
    /**
     * Report.
     *
     * @param array  $j J.
     * @param string $filter Filter.
     * @param int    $page Page.
     * @param int    $size Size.
     * @param string $cursor Cursor.
     * @throws InspectionStorageFailure On failure.
     * @return array
     */
    private function report( array &$j, string $filter, int $page, int $size, string $cursor = '' ): array
    {
        $detail = $this->store instanceof ParallelInspectionStore ? ParallelInspectionStore::detail_job( $j ) : $j;
        $total = 'all' === $filter ? $detail['errors'] + $detail['warnings'] : ('error' === $filter ? $detail['errors'] : ('warning' === $filter ? $detail['warnings'] : $detail['filter_counts'][ $filter ]));
        $page = min( $page,max( 1,(int) ceil( $total / $size ) ) );
$offset = ($page - 1) * $size;
        $rows = array();
$next_cursor = '';
        if ( ($detail['report_available'] ?? true) !== false ) {
            try {
                if ( $this->store instanceof ParallelInspectionStore ) {
                    $result = $this->store->report_page( $detail,$filter,$offset,$size,$cursor );
                    $rows = $result['rows'];
$next_cursor = $result['next_cursor'];
                } else {
$rows = $this->store->findings( $detail['token'],$filter,$offset,$size );
                }
                if (count( $rows ) !== min( $size,max( 0,$total - $offset ) )) {
throw new InspectionStorageFailure( 'storage_report_data' );
                }
                foreach ($rows as $row) {
if ( ! is_array( $row ) || ! is_string( $row['file'] ?? null ) || ! ProgressivePortableWorker::relative( $row['file'] ) ||
                    ! is_string( $row['code'] ?? null ) || ! preg_match( '/\A[A-Za-z0-9_.-]{1,160}\z/D',$row['code'] ) || ! is_string( $row['message'] ?? null ) || ! in_array( $row['type'] ?? null,array('error','warning'),true ) || ! in_array( $row['category'] ?? null,FindingAssessment::CATEGORIES,true ) ||
                    ! in_array( $row['status'] ?? null,FindingAssessment::STATUSES,true ) || ! in_array( $row['level'] ?? null,FindingAssessment::LEVELS,true )) {
throw new InspectionStorageFailure( 'storage_report_data' );
                }
                }
            } catch ( InspectionStorageFailure $e ) {
                if ( ! ($this->store instanceof ParallelInspectionStore) || ! ParallelInspectionStore::is_report_failure( $e )) {
throw $e;
                }
                // The aggregate was calculated from the actual findings. A missing page
                // invalidates only the detail report, never the source-verified score.
                // A read failure is not proof the committed file was lost. Keep the saved
                // reference intact so a subsequent authorized request can retry.
                $j['report_available'] = false;
                $detail = $j;
$detail['report_available'] = false;
$detail['report_fault'] = $e->reason();
                $rows = array();
$next_cursor = '';
            }
        }
        if ( ($detail['report_available'] ?? true) === false ) {
            $filter = 'all';
$page = 1;
$total = $detail['errors'] + $detail['warnings'];}
        $omitted = array_merge( ProgressivePortableWorker::OMITTED,NativeStandards::EXCLUDED,NativeStandards::COSMETIC );
        if ($detail['skipped']) {
$omitted[] = 'PHP.files_not_evaluated_due_to_host_or_rule_limits';
        }if ($detail['unsafe']) {
$omitted[] = 'Filesystem.unsupported_entries';
        }
        return array(
        'assessment' => $detail['assessment'] ?? null,
        'paged' => true,
        'report_available' => $detail['report_available'] ?? true,
        'report_partial' => $detail['report_partial'] ?? false,
        'observed_total' => $detail['observed_total'] ?? ($detail['errors'] + $detail['warnings']),
        'report_fault' => $detail['report_fault'] ?? '',
        'complete' => false,
        'truncated' => false,
        'php_files' => $detail['php_files'],
        'errors' => $detail['errors'],
        'warnings' => $detail['warnings'],
            'skipped' => $detail['skipped'],
        'unsafe' => $detail['unsafe'],
        'findings' => $rows,
        'next_cursor' => $next_cursor,
        'retained' => ($detail['report_format'] ?? null) === 'jsonl1' && ($detail['report_available'] ?? true),
        'filter_counts' => $detail['filter_counts'],
        'not_evaluated' => $omitted,
        'total' => $total,
        'page' => $page,
        'size' => $size,
        'filter' => $filter,);
    }
    /**
     * Dispatch.
     *
     * @param int    $actor Actor.
     * @param int    $site Site.
     * @param string $op Op.
     * @param string $file File.
     * @param string $version Version.
     * @param string $token Token.
     * @param int    $generation Generation.
     * @param string $filter Filter.
     * @param int    $page Page.
     * @param int    $size Size.
     * @param string $cursor Cursor.
     * @return array
     */
    public function dispatch( int $actor, int $site, string $op, string $file, string $version, string $token = '', int $generation = 0, string $filter = 'all', int $page = 1, int $size = InspectionPagination::DEFAULT_SIZE, string $cursor = '' ): array
    {
        if ($actor < 1 || $site < 1 || ! InspectionController::valid_request( $op,$file,$version,'native',$token ) || $generation < 0 || $page < 1 ||
            strlen( $cursor ) > 100 || ! InspectionPagination::valid( $size ) || ! in_array( $filter,FindingAssessment::filters(),true )) {
return array('code' => 'restricted');
        }
        if ('saved' !== $op && 'page' !== $op && ! $this->worker->available()) {
return array('code' => 'unavailable');
        }
        $response = array('code' => 'restricted');
        try {
            $code = $this->store->exclusive(
                function () use ( $actor, $site, $op, $file, $version, $token, $generation, $filter, $page, $size, $cursor, &$response ) {
                    if ( ('saved' === $op || 'page' === $op) && $this->store instanceof ParallelInspectionStore ) {
                        $saved = $this->store->saved_report( $file,$version,$site,$token );
                        if ( null !== $saved ) {
                            if ( ! is_array( call_user_func( $this->resolve,$file,$version ) )) {
                return 'stale';
                            }
                            $report = $this->report( $saved,'saved' === $op ? 'all' : $filter,'saved' === $op ? 1 : $page,$size,$cursor );
                            $response = array(
                            'code' => 'incomplete',
                            'job' => self::public_job( $saved ),
                            'report' => $report,
                            );
                return 'incomplete';
                        }
                        if ('saved' === $op) {
                return 'expired';
                        }
                    }
                    $j = $this->store->read();
                $now = $this->now();
                    if (null !== $j && ($j['state'] ?? null) === 'reset_pending') {
                return 'reset_pending';
                    }
                    if ( null !== $j && ($j['schema'] ?? null) === 1 ) {
                        if ( ! InspectionController::valid_job( $j )) {
                return 'restricted';
                        }
                        if ('start' !== $op) {
                return 'restricted';
                        }
                        if (InspectionController::active( $j ) && $j['expires'] > $now) {
                return 'busy';
                        }$j = null;
                    }
                    // Earlier work tables contain findings; start a fresh model-aware scan, then remove legacy rows.
                    if ( null !== $j && in_array( $j['schema'] ?? null,array(2,3,4,5,6,7),true ) ) {
                        if ('start' !== $op) {
                return 'expired';
                        }
                        if (in_array( $j['state'] ?? null,array('preparing','ready','running'),true ) && ($j['expires'] ?? 0) > $now) {
                return 'busy';
                        }
                        $j = null;
                    }
                    if (null !== $j && ! self::valid_job( $j )) {
                return 'storage_session';
                    }
                    // Never combine committed results from different analysis models.
                    // Historic reports remain available; an explicit start after expiry uses the new model.
                    if ( null !== $j && ($j['analysis_model'] ?? null) !== QualityScore::MODEL && 'ready' === $j['state'] ) {
                        if ('start' !== $op) {
                return 'expired';
                        }
                        if ($j['expires'] > $now && ! self::same( $j,$actor,$site,$file,$version )) {
                return 'busy';
                        }
                        $j = null;
                    }
                    if ( 'start' === $op ) {
                        if ( null !== $j && 'ready' === $j['state'] && ($j['expires'] > $now || self::same( $j,$actor,$site,$file,$version )) ) {
                            if ( ! self::same( $j,$actor,$site,$file,$version )) {
                return 'busy';
                            }
                            // Preserve the committed scan cursor even if optional detail files were lost.
                            if ($this->store instanceof ParallelInspectionStore) {
                $this->store->check_report( $j );
                            }
                            $j['expires'] = $now + self::TTL;
                $this->save( $j );$response = array(
                            'code' => 'ready',
                            'job' => self::public_job( $j ),
                            );
                return 'ready';
                        }
                        $target = call_user_func( $this->resolve,$file,$version );
                if ( ! is_array( $target )) {
                return 'stale';
                                        }
                        try {
                            $root = $this->worker->root( $target );} catch ( InspectionWorkerFailure $e ) {
                            $response = array(
                            'code' => 'failed',
                            'reason' => $e->reason(),
                                );
                return 'failed';}
                            $j = array(
                            'schema' => self::SCHEMA,
                            'token' => bin2hex( random_bytes( 32 ) ),
                            'actor' => $actor,
                            'site' => $site,
                            'file' => $file,
                            'version' => $version,
                            'profile' => 'native',
                            'state' => 'ready',
                            'phase' => 'cleanup',
                            'created' => $now,
                            'expires' => $now + self::TTL,
                            'generation' => 0,
                            'root_meta' => $root['meta'],
                            'device' => $root['meta']['dev'],
                            'discovered' => 0,
                            'php_files' => 0,
                            'bytes' => 0,
                            'skipped' => 0,
                            'unsafe' => 0,
                            'errors' => 0,
                            'warnings' => 0,
                            'verify_after' => 0,
                            'report_bytes' => 0,
                            'report_available' => true,
                            'php_discovered' => 'file' === $root['type'] ? 1 : 0,
                            'dirs_pending' => 'directory' === $root['type'] ? 1 : 0,
                            'scan_ms' => 0,
                            'cache_hits' => 0,
                            'main_seen' => false,
                            'filter_counts' => FindingAssessment::counts(),);
                        $j['analysis_model'] = QualityScore::MODEL;
                        $j['resources'] = InspectorResources::read();
                        $j['php_minimum'] = PHP_Compatibility::version_id( (string) ($target['requires_php'] ?? '') );
                        $j['wp_minimum'] = PHP_Compatibility::wp_version_id( (string) ( $target['requires_wp'] ?? '' ) );
                        if ($this->store instanceof ParallelInspectionStore) {
                $this->store->prepare_report( $j );
                        }
                    } else {
                        if (null === $j || ! self::same( $j,$actor,$site,$file,$version ) || ! hash_equals( $j['token'],$token )) {
                return 'storage_session';
                        }
                        if ($j['expires'] <= $now && 'ready' !== $j['state']) {
                return 'expired';
                        }
                        if ( 'status' === $op ) {
                            $j['expires'] = $now + self::TTL;
                $this->save( $j );$response = array(
                            'code' => $j['state'],
                            'job' => self::public_job( $j ),
                            );
                return $j['state'];}
                        if ( 'page' === $op ) {
                            if ('incomplete' !== $j['state']) {
                return 'restricted';
                            }
                            $j['expires'] = $now + self::TTL;
                $this->save( $j );
                $report = $this->report( $j,$filter,$page,$size,$cursor );$response = array(
                            'code' => 'incomplete',
                            'job' => self::public_job( $j ),
                            'report' => $report,
                            );
                return 'incomplete';
                        }
                        if ('ready' !== $j['state']) {
                return 'restricted';
                        }
                        if ( 'cancel' === $op ) {
                            $j['state'] = 'cancelled';} elseif ( $generation !== $j['generation'] ) {
                            // A replay of an already committed request returns the current cursor, never processes another slice.
                            $response = array(
                            'code' => 'ready',
                            'job' => self::public_job( $j ),
                                );
                return 'ready';
                            } else {
                                $target = call_user_func( $this->resolve,$file,$version );
                                if ( ! is_array( $target ) ) {
                                    $j['state'] = 'stale';} else {
                                                                // DB cursor commits the matching file checkpoint; uncommitted report tails are ignored or truncated.
                                                                $this->worker->advance( $target,$j,$this->store );
                ++$j['generation'];
                                    }
                            }
                    }
                    $j['expires'] = $this->now() + self::TTL;
                $this->save( $j );
                    $report = 'incomplete' === $j['state'] ? $this->report( $j,'all',1,$size ) : null;
                    $response = array(
                    'code' => $j['state'],
                    'job' => self::public_job( $j ),
                    );
                    if (null !== $report) {
                $response['report'] = $report;
                    }
                    return $j['state'];
                }
            );
            return $code === $response['code'] ? $response : array('code' => in_array( $code,array('busy','stale','expired','failed','reset_pending','storage_session','storage_permission'),true ) ? $code : 'restricted');
        } catch ( InspectionWorkerFailure $e ) {
            return array(
            'code' => 'failed',
            'reason' => $e->reason(),
            );} catch ( InspectionStorageFailure $e ) {
            return array('code' => $e->reason());} catch ( \Throwable $e ) {
                return array('code' => 'inspection_internal');}
    }
}
