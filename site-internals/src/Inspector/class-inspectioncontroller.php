<?php
/**
 * Inspection controller definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Inspector;

if ( ! defined( 'ABSPATH' )) {
exit;
}
require_once __DIR__ . '/interface-inspectionworker.php';
require_once __DIR__ . '/class-inspectiontarget.php';
require_once __DIR__ . '/interface-inspectionjobstore.php';

/** Bounded, explicitly initiated whole-plugin inspection lifecycle.
 * Only trusted internal callers can provide the store, resolver and worker.
 * WordPress request authorization belongs to PluginInspection::handle(). */
final class InspectionController
{
    const PROFILES = array('wpcs','plugin_check','combined','portable','native');
    const OPERATIONS = array('start','advance','status','cancel');
    const TTL = 900;
    const MAX_FILES = 1000;
    const MAX_SOURCE_BYTES = 20971520;
    const MAX_FILE_BYTES = 1048576;
    const MAX_DEPTH = 16;
    const MAX_FINDINGS = 2000;
    const MAX_REPORT_BYTES = 2097152;
    const MEMORY_BYTES = 67108864;
    const UNIT_SECONDS = 5;
    const HARD_SECONDS = 10;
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
     * @param InspectionJobStore $store Store.
     * @param InspectionWorker   $worker Worker.
     * @param callable           $resolve Resolve.
     * @param callable|null      $clock Clock.
     */
    public function __construct( InspectionJobStore $store, InspectionWorker $worker, callable $resolve, ?callable $clock = null )
    {
        $this->store = $store;
$this->worker = $worker;
$this->resolve = $resolve;
        $this->clock = $clock ?? static function () {
return time();
};
    }

    /**
     * Limits.
     *
     * @return array
     */
    public static function limits(): array
    {
        return array(
        'files' => self::MAX_FILES,
        'bytes' => self::MAX_SOURCE_BYTES,
        'file_bytes' => self::MAX_FILE_BYTES,
            'depth' => self::MAX_DEPTH,
        'findings' => self::MAX_FINDINGS,
        'report_bytes' => self::MAX_REPORT_BYTES,
            'memory_bytes' => self::MEMORY_BYTES,
        'unit_seconds' => self::UNIT_SECONDS,
        'hard_seconds' => self::HARD_SECONDS,);
    }

    /**
     * Now.
     *
     * @return int
     */
    private function now(): int {
 return (int) call_user_func( $this->clock ); }

    /**
     * Digest.
     *
     * @param mixed $value Value.
     * @return bool
     */
    private static function digest( $value ): bool
    {
return is_string( $value ) && preg_match( '/\A[a-f0-9]{64}\z/D',$value ) === 1;}

    /**
     * Valid request.
     *
     * @param string $op Op.
     * @param string $file File.
     * @param string $version Version.
     * @param string $profile Profile.
     * @param string $token Token.
     * @return bool
     */
    public static function valid_request( string $op, string $file, string $version, string $profile, string $token ): bool
    {
        return (in_array( $op,self::OPERATIONS,true ) || ('page' === $op && in_array( $profile,array('portable','native'),true )) || (in_array( $op,array('saved','download'),true ) && 'native' === $profile)) && InspectionTarget::valid( $file,$version )
            && in_array( $profile,self::PROFILES,true ) && (in_array( $op,array('start','saved'),true ) ? '' === $token : self::digest( $token ));
    }

    /**
     * Manifest.
     *
     * @param array $raw Raw.
     * @return array|null
     */
    private static function manifest( array $raw ): ?array
    {
        if ( ! self::digest( $raw['digest'] ?? null ) || ! is_int( $raw['files'] ?? null ) || $raw['files'] < 1 || $raw['files'] > self::MAX_FILES
            || ! is_int( $raw['bytes'] ?? null ) || $raw['bytes'] < 1 || $raw['bytes'] > self::MAX_SOURCE_BYTES) {
return null;
        }
        return array(
        'digest' => $raw['digest'],
        'files' => $raw['files'],
        'bytes' => $raw['bytes'],
        );
    }

    /**
     * Valid job.
     *
     * @param array $job Job.
     * @return bool
     */
    public static function valid_job( array $job ): bool
    {
        return ($job['schema'] ?? null) === 1 && self::digest( $job['token'] ?? null ) && is_int( $job['actor'] ?? null ) && $job['actor'] > 0
            && is_int( $job['site'] ?? null ) && $job['site'] > 0 && is_string( $job['file'] ?? null ) && is_string( $job['version'] ?? null )
            && InspectionTarget::valid( $job['file'],$job['version'] ) && in_array( $job['profile'] ?? null,self::PROFILES,true )
            && in_array( $job['state'] ?? null,array('preparing','ready','running','complete','incomplete','failed','cancelled','stale','expired'),true )
            && is_int( $job['created'] ?? null ) && $job['created'] > 0 && is_int( $job['expires'] ?? null ) && $job['expires'] === $job['created'] + self::TTL
            && array_key_exists( 'manifest',$job ) && (null === $job['manifest'] || (is_array( $job['manifest'] ) && self::manifest( $job['manifest'] ) === $job['manifest']))
            && ( ! in_array( $job['state'],array('ready','running','complete','incomplete'),true ) || null !== $job['manifest']);
    }

    /**
     * Active.
     *
     * @param array $job Job.
     * @return bool
     */
    public static function active( array $job ): bool
    {
return in_array( $job['state'],array('preparing','ready','running'),true );}

    /**
     * Public job.
     *
     * @param array $job Job.
     * @return array
     */
    private static function public_job( array $job ): array
    {
        // No absolute paths, source, owner identifiers, raw worker output or credentials.
        return array(
        'token' => $job['token'],
        'file' => $job['file'],
        'version' => $job['version'],
        'profile' => $job['profile'],
            'state' => $job['state'],
        'created' => $job['created'],
        'expires' => $job['expires'],
        'manifest' => $job['manifest'],);
    }

    /**
     * Rule.
     *
     * @param mixed $value Value.
     * @return bool
     */
    private static function rule( $value ): bool
    {
return is_string( $value ) && preg_match( '/\A[A-Za-z0-9_.-]{1,160}\z/D',$value ) === 1;}

    /**
     * Finding.
     *
     * @param mixed $row Row.
     * @return array|null
     */
    private static function finding( $row ): ?array
    {
        if ( ! is_array( $row ) || ! is_string( $row['file'] ?? null )) {
return null;
        }
        $file = $row['file'];
        if ('' !== $file && ! \UIBMS\WPInternals\Diagnostics\LocalFilesystem::relative( $file )) {
return null;
        }
        if ( ! is_int( $row['line'] ?? null ) || $row['line'] < 0 || $row['line'] > 10000000 ||
            ! is_int( $row['column'] ?? null ) || $row['column'] < 0 || $row['column'] > 10000000 ||
            ! self::rule( $row['code'] ?? null ) || ! in_array( $row['type'] ?? null,array('error','warning'),true ) ||
            ! is_int( $row['severity'] ?? null ) || $row['severity'] < 1 || $row['severity'] > 10 ||
            ! is_string( $row['message'] ?? null ) || '' === $row['message'] || strlen( $row['message'] ) > 4096 ||
            preg_match( '//u',$row['message'] ) !== 1 || preg_match( '/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/',$row['message'] )) {
return null;
        }
        $finding = array(
        'file' => $file,
        'line' => $row['line'],
        'column' => $row['column'],
        'code' => $row['code'],
            'type' => $row['type'],
        'severity' => $row['severity'],
        'message' => $row['message'],);
        if ( array_key_exists( 'profiles',$row ) ) {
            if ( ! is_array( $row['profiles'] ) || count( $row['profiles'] ) < 1 || count( $row['profiles'] ) > 2) {
return null;
            }
            foreach ($row['profiles'] as $profile) {
if ( ! in_array( $profile,array('wpcs','plugin_check'),true )) {
return null;
            }
            }
            $finding['profiles'] = array_values( array_unique( $row['profiles'] ) );
        }
        return $finding;
    }

    /**
     * Report.
     *
     * @param array $raw Raw.
     * @param array $expected Expected.
     * @return array|null
     */
    private static function report( array $raw, array $expected ): ?array
    {
        if (self::manifest( $raw ) !== $expected || ! self::digest( $raw['after_digest'] ?? null ) ||
            ! hash_equals( $expected['digest'],$raw['after_digest'] ) || ! is_bool( $raw['complete'] ?? null ) ||
            ( ! is_int( $raw['php_files'] ?? null ) || $raw['php_files'] < 1 || $raw['php_files'] > $expected['files']) ||
            ! is_bool( $raw['truncated'] ?? null ) || ! is_array( $raw['findings'] ?? null ) || count( $raw['findings'] ) > self::MAX_FINDINGS ||
            ! is_array( $raw['not_evaluated'] ?? null ) || count( $raw['not_evaluated'] ) > 64) {
return null;
        }
        $findings = array();
$errors = 0;
$warnings = 0;
        foreach ( $raw['findings'] as $row ) {
            $finding = self::finding( $row );
if (null === $finding) {
return null;
            }
            $findings[] = $finding;
            if ('error' === $finding['type']) {
++$errors;
} else {
++$warnings;
}
        }
        $omitted = array();
        foreach ( $raw['not_evaluated'] as $rule ) {
            if ( ! self::rule( $rule )) {
return null;
            }$omitted[] = $rule;}
        $report = array(
        'complete' => $raw['complete'] && ! $raw['truncated'] && ! $omitted,
        'truncated' => $raw['truncated'],
            'php_files' => $raw['php_files'],
        'errors' => $errors,
        'warnings' => $warnings,
        'findings' => $findings,
        'not_evaluated' => array_values( array_unique( $omitted ) ),);
        $encoded = wp_json_encode( $report,JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
        return is_string( $encoded ) && strlen( $encoded ) <= self::MAX_REPORT_BYTES - 4096 ? $report : null;
    }

    /**
     * Changed.
     *
     * @param array  $job Job.
     * @param string $state State.
     * @return array
     */
    private function changed( array $job, string $state ): array
    {
$job['state'] = $state;
$this->store->write( $job );
return $job;}

    /**
     * All operations require exact authorized identity supplied by the route.
     * A single job slot is claimed under the native nonblocking DB lock.
     * No reports are persisted here; PCI-06 owns retention/history.
     *
     * @param int    $actor Actor.
     * @param int    $site Site.
     * @param string $op Op.
     * @param string $file File.
     * @param string $version Version.
     * @param string $profile Profile.
     * @param string $token Token.
     * @return array
     */
    public function dispatch( int $actor, int $site, string $op, string $file, string $version, string $profile, string $token = '' ): array
    {
        if ($actor < 1 || $site < 1 || 'page' === $op || 'native' === $profile || ! self::valid_request( $op,$file,$version,$profile,$token )) {
return array('code' => 'restricted');
        }
        // Fail closed BEFORE native inventory, job storage or scanner loading.
        try {
            if ( ! $this->worker->available()) {
return array('code' => 'unavailable');
            }} catch ( \Throwable $e ) {
            return array('code' => 'unavailable');}
            $response = array('code' => 'restricted');
            try {
                $result = $this->store->exclusive(
                    function () use ( $actor, $site, $op, $file, $version, $profile, $token, &$response ) {
                        $job = $this->store->read();
                    $now = $this->now();
                        if ( null !== $job && ($job['schema'] ?? null) === 2 ) {
                            require_once __DIR__ . '/class-progressiveinspectioncontroller.php';
                            if ( ! ProgressiveInspectionController::valid_job( $job ) || 'start' !== $op) {
                    return 'restricted';
                            }
                            if ('ready' === $job['state'] && $job['expires'] > $now) {
                    return 'busy';
                            }$job = null;
                        }
                        if (null !== $job && ! self::valid_job( $job )) {
                    return 'restricted';
                        }
                        if ( 'start' === $op ) {
                            if (null !== $job && self::active( $job ) && $job['expires'] > $now) {
                    return 'busy';
                            }
                            $target = call_user_func( $this->resolve,$file,$version );
                            if ( ! is_array( $target )) {
                    return 'stale';
                            }
                            $job = array(
                            'schema' => 1,
                            'token' => bin2hex( random_bytes( 32 ) ),
                            'actor' => $actor,
                            'site' => $site,
                            'file' => $file,
                            'version' => $version,
                            'profile' => $profile,
                            'state' => 'preparing',
                            'created' => $now,
                            'expires' => $now + self::TTL,
                            'manifest' => null,);
                            $this->store->write( $job );
                            $start = hrtime( true );
                            $reason = 'failed';
                            try {
                                $manifest = self::manifest( $this->worker->snapshot( $target,self::limits() ) );} catch ( InspectionWorkerFailure $e ) {
                                $manifest = null;
                    $reason = $e->reason();} catch ( \Throwable $e ) {
                                    $manifest = null;}
                                if ( null === $manifest || (hrtime( true ) - $start) / 1000000000 > self::HARD_SECONDS ) {
                                    $job = $this->changed( $job,'failed' );
                                } elseif ( $this->now() >= $job['expires'] ) {
                                    $job = $this->changed( $job,'expired' );
                                } else {
                                    $job['manifest'] = $manifest;
                    $job = $this->changed( $job,'ready' );
                                }
                                $response = array(
                                'code' => $job['state'],
                                'job' => self::public_job( $job ),
                            );
                            if ('failed' === $job['state']) {
                    $response['reason'] = $reason;
                            }
                            return $job['state'];
                        }
                        if (null === $job || $job['actor'] !== $actor || $job['site'] !== $site || $job['file'] !== $file ||
                        $job['version'] !== $version || $job['profile'] !== $profile || ! hash_equals( $job['token'],$token )) {
                    return 'restricted';
                        }
                        if ( $job['expires'] <= $now ) {
                            if (self::active( $job )) {
                    $job = $this->changed( $job,'expired' );
                            }
                    // No replay of a terminal result beyond the lease.
                    $response = array('code' => 'expired');
                    return 'expired';
                        }
                        if ( 'status' === $op ) {
                            $response = array(
                            'code' => $job['state'],
                            'job' => self::public_job( $job ),
                            );
                    return $job['state'];}
                        if ( 'cancel' === $op ) {
                            if ('ready' !== $job['state']) {
                    return 'restricted';
                            }
                            $job = $this->changed( $job,'cancelled' );$response = array(
                            'code' => 'cancelled',
                            'job' => self::public_job( $job ),
                            );
                    return 'cancelled';
                        }
                        if ('ready' !== $job['state']) {
                    return 'restricted';
                        }
                        $target = call_user_func( $this->resolve,$file,$version );
                        if ( ! is_array( $target ) ) {
                            $job = $this->changed( $job,'stale' );$response = array(
                            'code' => 'stale',
                            'job' => self::public_job( $job ),
                            );
                    return 'stale';
                        }
                    // Crash or disconnection cannot result in a repeat of an unconfirmed run.
                    $job = $this->changed( $job,'running' );
                    $start = hrtime( true );
                        $report = null;
                    $state = 'failed';
                    $reason = 'failed';
                        try {
                            $raw = $this->worker->inspect( $target,$profile,$job['manifest'],self::limits() );
                            if ( ! self::digest( $raw['digest'] ?? null ) || ! self::digest( $raw['after_digest'] ?? null )) {
                    $state = 'failed';
                            } elseif ( ! hash_equals( $job['manifest']['digest'],$raw['digest'] ) ||
                            ! hash_equals( $job['manifest']['digest'],$raw['after_digest'] )) {
                    $state = 'stale';
                            } elseif ( ! is_array( call_user_func( $this->resolve,$file,$version ) )) {
                    $state = 'stale';
                            } else {
                                $report = self::report( $raw,$job['manifest'] );
                                $state = null === $report ? 'failed' : ($report['complete'] ? 'complete' : 'incomplete');
                            }
                        } catch ( InspectionWorkerFailure $e ) {
                            $report = null;
                    $state = 'failed';
                    $reason = $e->reason();} catch ( \Throwable $e ) {
                            $report = null;
                    $state = 'failed';}
                            if ( (hrtime( true ) - $start) / 1000000000 > self::HARD_SECONDS ) {
                                $state = 'failed';
                    $report = null;}
                            if ( $this->now() >= $job['expires'] ) {
                                $state = 'expired';
                    $report = null;}
                            $job = $this->changed( $job,$state );
                            $response = array(
                            'code' => $state,
                            'job' => self::public_job( $job ),
                        );
                        if ('failed' === $state) {
                    $response['reason'] = $reason;
                        }
                        if (null !== $report && in_array( $state,array('complete','incomplete'),true )) {
                    $response['report'] = $report;
                        }
                        return $state;
                    }
                );
            // The native store verifies lock and persisted bytes before returning.
            return $result === $response['code'] ? $response : array('code' => in_array( $result,array('busy','stale'),true ) ? $result : 'restricted');
            } catch ( \Throwable $e ) {
                return array('code' => 'restricted');}
    }
}
