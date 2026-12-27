<?php
/**
 * Inspection analysis cache definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Inspector;

if ( ! defined( 'ABSPATH' )) {
exit;
}
require_once __DIR__ . '/class-inspectionscratch.php';
require_once __DIR__ . '/class-inspectorresources.php';

/** Bounded, disposable per-file analysis reuse. No source, executable data or SQL. */
final class InspectionAnalysisCache
{
    const TTL = InspectorResources::CACHE_MAX_MINUTES * 60;
    /** Exclude cached entries from before strict lossless JSON encoding. */
    private const ENCODING_REVISION = '2';
    const MAX_ENTRY = 16384; // 4096 slots x 16 KiB, at most 64 MiB per installation.
    /**
     * Dir.
     *
     * @var mixed
     */
    private $dir;
    /**
     * Secret.
     *
     * @var mixed
     */
    private $secret;
    /**
     * Initialize the instance.
     *
     * @param string $root Root.
     * @param string $secret Secret.
     */
    public function __construct( string $root, string $secret )
    {
        $this->dir = InspectionScratch::directory( $root . '/analysis-cache' );
        $this->secret = $secret;
    }
    /**
     * Key.
     *
     * @param string   $plugin Plugin.
     * @param string   $path Path.
     * @param string   $digest Digest.
     * @param int|null $minimum Minimum.
     * @param int|null $wp_minimum Wp minimum.
     * @param int      $cache_minutes Reuse policy for this inspection.
     * @return string
     */
    public static function key( string $plugin, string $path, string $digest, ?int $minimum = null, ?int $wp_minimum = null, int $cache_minutes = InspectorResources::CACHE_DEFAULT_MINUTES ): string
    {
        $parts = array( $plugin, $path, $digest, PHP_VERSION, QualityScore::MODEL, NativeStandards::ARCHIVE_SHA256, (string) $minimum, (string) $wp_minimum, self::ENCODING_REVISION );
        // Preserve the historical default identity; shorter policies must not
        // read entries written under a longer reuse window.
        if ( InspectorResources::CACHE_DEFAULT_MINUTES !== $cache_minutes ) {
            $parts[] = (string) $cache_minutes;
        }
        return hash( 'sha256', implode( "\0", $parts ) );
    }
    /**
     * Path.
     *
     * @param string $key Key.
     * @throws \RuntimeException On failure.
     * @return string
     */
    private function path( string $key ): string
    {
        if ( ! preg_match( '/\A[a-f0-9]{64}\z/D',$key )) {
throw new \RuntimeException( 'Invalid analysis key' );
        }
        return $this->dir . '/' . substr( $key,0,3 ) . '.json';
    }
    /**
     * Get.
     *
     * @param string $key Key.
     * @param string $relative Relative.
     * @return array|null
     */
    public function get( string $key, string $relative ): ?array
    {
        $h = null;
        try {
            $path = $this->path( $key );
            $h = InspectionScratch::open( $path,false );
$stat = @fstat( $h );
            if ( ! $stat || $stat['size'] < 66 || $stat['size'] > self::MAX_ENTRY) {
return null;
            }
            $raw = @stream_get_contents( $h,self::MAX_ENTRY + 1 );
            if ( ! is_string( $raw ) || strlen( $raw ) !== $stat['size'] || "\n" !== $raw[64]) {
return null;
            }
            $payload = substr( $raw,65 );
            if ( ! hash_equals( hash_hmac( 'sha256',$payload,$this->secret ),substr( $raw,0,64 ) )) {
return null;
            }
            $item = json_decode( $payload,true,16 );
            if ( ! is_array( $item ) || ($item['key'] ?? null) !== $key || ! is_int( $item['expires'] ?? null ) || $item['expires'] <= time() ||
                ! is_array( $item['facts'] ?? null ) || ! is_array( $item['rows'] ?? null )) {
return null;
            }
            $facts = $item['facts'];
            foreach (array('lines','unknown') as $name) {
if ( ! is_int( $facts[ $name ] ?? null ) || $facts[ $name ] < 0) {
return null;
            }
            }
            foreach (array('syntax','security','performance','context_checked','compatibility_checked') as $name) {
if ( ! is_bool( $facts[ $name ] ?? null )) {
return null;
            }
            }
            foreach ( $item['rows'] as $row ) {
                if ( ! is_array( $row ) || ($row['file'] ?? null) !== $relative || ! in_array( $row['type'] ?? null,array('error','warning'),true ) ||
                    ! is_string( $row['code'] ?? null ) || ! preg_match( '/\A[A-Za-z0-9_.-]{1,160}\z/D',$row['code'] ) ||
                    ! is_string( $row['message'] ?? null ) || ! is_int( $row['severity'] ?? null ) || ! is_int( $row['line'] ?? null ) || ! is_int( $row['column'] ?? null ) ||
                    ! is_array( $row['profiles'] ?? null ) || ! in_array( $row['category'] ?? null,FindingAssessment::CATEGORIES,true ) ||
                    ! in_array( $row['status'] ?? null,FindingAssessment::STATUSES,true ) || ! in_array( $row['level'] ?? null,FindingAssessment::LEVELS,true ) ||
                    ! is_bool( $row['documented'] ?? null ) || ! is_string( $row['basis'] ?? null ) || ! is_array( $row['evidence'] ?? null ) ||
                    ( isset( $row['justification'] ) && ( ! is_string( $row['justification'] ) || strlen( $row['justification'] ) > 260 ) )) {
return null;
                }
            }
            return array(
            'facts' => $facts,
            'rows' => $item['rows'],
            );
        } catch ( \Throwable $e ) {
            return null;} finally {
            if ( is_resource( $h ) ) {
                // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close the verified native descriptor; WP_Filesystem does not expose stream handles.
                @fclose( $h );
            }
        }
    }
    /**
     * Put.
     *
     * @param string $key Key.
     * @param array  $facts Facts.
     * @param array  $rows Rows.
     * @param int    $cache_minutes Reuse policy for this inspection.
     */
    public function put( string $key, array $facts, array $rows, int $cache_minutes = InspectorResources::CACHE_DEFAULT_MINUTES ): void
    {
        if ( 0 === $cache_minutes || ! in_array( $cache_minutes, InspectorResources::CACHE_CHOICES, true ) ) {
            return;
        }
        $h = null;
        try {
            // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- Reject invalid UTF-8 rather than cache sanitized evidence that bypasses original-byte report preservation.
            $payload = json_encode(
                array(
                'key' => $key,
                'expires' => time() + $cache_minutes * 60,
                'facts' => $facts,
                'rows' => $rows,
                 ),
                JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
            );
            if ( ! is_string( $payload ) || strlen( $payload ) + 65 > self::MAX_ENTRY) {
return;
            }
            $bytes = hash_hmac( 'sha256',$payload,$this->secret ) . "\n" . $payload;
            $h = InspectionScratch::open( $this->path( $key ),true );
            if ( ! @ftruncate( $h,0 ) || @fseek( $h,0 ) !== 0) {
return;
            }
            // Incomplete writes cannot be reused: the authenticated payload will fail validation.
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Write to the verified native descriptor with the committed byte cursor; WP_Filesystem cannot append to a validated handle.
            @fwrite( $h,$bytes );
@fflush( $h );
        } catch ( \Throwable $e ) {
            /* Non-fatal fallback; keep caller resilient. */ unset( $e );
        } finally {
            if ( is_resource( $h ) ) {
                // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close the verified native descriptor; WP_Filesystem does not expose stream handles.
                @fclose( $h );
            }
        }
    }
    /**
     * Explicit reset: only known disposable cache slots. Reject unsafe paths.
     *
     * @throws \RuntimeException On failure.
     */
    public function clear(): void
    {
        $entries = scandir( $this->dir );
        if ( ! is_array( $entries )) {
throw new \RuntimeException( 'Analysis cache reset unavailable' );
        }
        foreach ( $entries as $name ) {
            if ( ! preg_match( '/\A[a-f0-9]{3}\.json\z/D',$name )) {
continue;
            }
            $path = $this->dir . '/' . $name;
            $h = InspectionScratch::open( $path,false );
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close the verified native descriptor; WP_Filesystem does not expose stream handles.
            @fclose( $h );
            // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- Remove only the verified private file; wp_delete_file() permits filters to redirect the deletion.
            if ( ! unlink( $path )) {
throw new \RuntimeException( 'Analysis cache reset failed' );
            }
        }
        $entries = scandir( $this->dir );
        if ( ! is_array( $entries ) || preg_grep( '/\A[a-f0-9]{3}\.json\z/D',$entries )) {
throw new \RuntimeException( 'Analysis cache reset unconfirmed' );
        }
    }
    /**
     * Expired entries are removed during an explicit scan. Slot collisions are normal misses.
     *
     * @return bool
     */
    public function prune(): bool
    {
        $entries = @scandir( $this->dir );
if ( ! is_array( $entries )) {
return true;
        }$removed = 0;
        foreach ( $entries as $name ) {
            if ( ! preg_match( '/\A[a-f0-9]{3}\.json\z/D',$name )) {
continue;
            }
            $path = $this->dir . '/' . $name;
$modified = @filemtime( $path );
            if (false === $modified || $modified + self::TTL > time()) {
continue;
            }
            try {
                $h = InspectionScratch::open( $path,false );
                // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close the verified native descriptor; WP_Filesystem does not expose stream handles.
                @fclose( $h );
                // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- Remove only the verified private file; wp_delete_file() permits filters to redirect the deletion.
                if ( @unlink( $path ) && ++$removed >= 512 ) {
                    return false;
                }
            } catch ( \Throwable $e ) {
/* Non-fatal fallback; keep caller resilient. */ unset( $e ); }
        }
        return true;
    }
}
