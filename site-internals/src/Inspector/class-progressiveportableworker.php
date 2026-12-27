<?php
/**
 * Progressive portable worker definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Inspector;

if ( ! defined( 'ABSPATH' )) {
exit;
}
require_once __DIR__ . '/interface-inspectionworker.php';
require_once __DIR__ . '/class-nativestandards.php';
require_once __DIR__ . '/class-qualityscore.php';
require_once __DIR__ . '/class-nativeprogressivestore.php';
require_once __DIR__ . '/class-php-compatibility.php';
require_once __DIR__ . '/class-inspectorresources.php';
use UIBMS\WPInternals\Diagnostics\LocalFilesystem as FS;

/** Stable installed source as data. Each request stops at a committed work cursor. */
final class ProgressivePortableWorker
{
    const OMITTED = array('PluginCheck.standalone_and_runtime','Advanced.context_and_dataflow','Compatibility.cross_version');
    /** PHP parser peak estimate, in bytes per source byte. */
    private const TOKEN_MEMORY_FACTOR = 512;
    /** Conservative lexer-only bound; the upstream analyzer is substantially heavier. */
    private const LEXER_MEMORY_FACTOR = 256;
    private const ANALYSIS_BYTES_FACTOR = 32;
    private const ANALYSIS_TOKEN_FACTOR = 4096;
    /** Reserve memory for request state, scanner and report handling. */
    private const MEMORY_RESERVE = 16777216;
    private const MINIMUM_HEADROOM = 8388608;
    private const READ_CHUNK_BYTES = 65536;
    private const HEADER_BYTES = 8192; // Native WordPress plugin header window.
    private const DISCOVERY_SLICE = 64;
    private const VERIFY_SLICE = 256;
    /**
     * Until.
     *
     * @var mixed
     */
    private $until;
    /**
     * Available.
     *
     * @return bool
     */
    public function available(): bool
    {
        foreach (array('hash','hrtime','memory_get_usage','ini_get','fopen','fstat','fread','fclose','lstat','realpath','opendir','readdir','closedir') as $f) {
if ( ! is_callable( $f )) {
return false;
        }
        }
        return PHP_INT_SIZE >= 8 && NativeStandards::available();
    }
    /**
     * Need.
     *
     * @param bool   $ok Ok.
     * @param string $why Why.
     * @throws InspectionWorkerFailure On failure.
     */
    private static function need( bool $ok, string $why ): void
    {
        if ($ok) {
return;
        }
        switch ( $why ) {
            case 'stale': 
                throw new InspectionWorkerFailure( 'stale' );
            case 'unsupported': 
                throw new InspectionWorkerFailure( 'unsupported' );
            case 'limited': 
                throw new InspectionWorkerFailure( 'limited' );
            case 'unavailable': 
                throw new InspectionWorkerFailure( 'unavailable' );
            default: 
                throw new InspectionWorkerFailure( 'failed' );
        }
    }
    /**
     * Relative.
     *
     * @param string $path Path.
     * @return bool
     */
    public static function relative( string $path ): bool
    {
        return '' !== $path && strlen( $path ) <= 4096 && preg_match( '//u',$path ) === 1 && ! preg_match( '/[\x00-\x1f\x7f\\\\]/',$path )
            && ! array_intersect( explode( '/',$path ),array('','.','..') );
    }
    /**
     * Meta.
     *
     * @param array $s S.
     * @return array
     */
    private static function meta( array $s ): array
    {
$out = array();
foreach (array('dev','ino','mode','size','mtime','ctime','uid','gid','nlink') as $k) {
$out[ $k ] = $s[ $k ];
    }return $out;}
    /**
     * Canonical.
     *
     * @param string $path Path.
     * @return bool
     */
    private static function canonical( string $path ): bool
    {
clearstatcache( true,$path );
$r = realpath( $path );
return is_string( $r ) && str_replace( '\\','/',$r ) === $path;}
    /**
     * Path.
     *
     * @param array  $target Target.
     * @param string $relative Relative.
     * @return string
     */
    private static function path( array $target, string $relative ): string
    {
        if ( $target['single'] ) {
            self::need( basename( $target['main'] ) === $relative,'stale' );
$p = $target['main'];} else {
            self::need( '' === $relative || self::relative( $relative ),'unsupported' );
$p = $target['scope'] . ('' === $relative ? '' : '/' . $relative);}
            self::need( self::canonical( $p ),'stale' );
return $p;
    }
    /**
     * Entry.
     *
     * @param string $path Path.
     * @param string $kind Kind.
     * @param array  $stat Stat.
     * @return array
     */
    private static function entry( string $path, string $kind, array $stat ): array
    {
return array(
        'path' => $path,
        'type' => $kind,
        'meta' => self::meta( $stat ),
        'offset' => 0,
        'cursor' => null,
        'digest' => null,
        'omitted' => false,
        'verify_offset' => 0,
        'verify_digest' => null,
    );}
    /**
     * Root.
     *
     * @param array $target Target.
     * @return array
     */
    public function root( array $target ): array
    {
        $p = $target['scope'];
$s = FS::stat( $p );
$kind = $target['single'] ? 'file' : 'directory';
        self::need( null !== $s && FS::kind( $s ) === $kind && self::canonical( $p ),'unsupported' );
        if ('file' === $kind) {
self::need( 1 === $s['nlink'],'unsupported' );
        }
        return self::entry( $target['single'] ? basename( $p ) : '',$kind,$s );
    }
    /**
     * Remaining.
     *
     * @return bool
     */
    private function remaining(): bool{
return hrtime( true ) < $this->until;}
    /**
     * Directory.
     *
     * @param array                $target Target.
     * @param array                $e E.
     * @param array                $job Job.
     * @param ProgressiveWorkStore $store Store.
     * @return bool
     */
    private function directory( array $target, array &$e, array &$job, ProgressiveWorkStore $store ): bool
    {
        $p = self::path( $target,$e['path'] );
$dir = @opendir( $p );
self::need( is_resource( $dir ),'unsupported' );
        $entries = array();
$old = $e['offset'];
$done = false;
$seen = 0;
        $digest = $e['digest'] ?? hash( 'sha256','directory' );
        try {
            // PHP has no portable persistent directory cookie. Replay the stable directory cursor without retaining a full list.
            for ( $i = 0;$i < $old;++$i ) {
                self::need( readdir( $dir ) !== false,'stale' );}
            while ( $seen < self::DISCOVERY_SLICE && (0 === $seen || $this->remaining()) ) {
                $name = readdir( $dir );if ( false === $name ) {
                    $done = true;
break;
}++$e['offset'];
++$seen;
$digest = hash( 'sha256',$digest . "\0" . $name );
                if ('.' === $name || '..' === $name) {
continue;
                }
                ++$job['discovered'];
$relative = '' === $e['path'] ? $name : $e['path'] . '/' . $name;
                if ( ! self::relative( $relative ) ) {
                    ++$job['unsafe'];
continue;}
                $stat = FS::stat( $p . '/' . $name );
self::need( null !== $stat,'stale' );
$kind = FS::kind( $stat );
                if ( $stat['dev'] !== $job['device'] || ! in_array( $kind,array('directory','file'),true ) || ('file' === $kind && 1 !== $stat['nlink']) ) {
                    ++$job['unsafe'];
continue;}
                if ( 'directory' === $kind ) {
                    ++$job['dirs_pending'];
$entries[] = self::entry( $relative,$kind,$stat );} elseif ( strtolower( substr( $name,-4 ) ) === '.php' ) {
                    ++$job['php_discovered'];
$entries[] = self::entry( $relative,$kind,$stat );}
                // Non-PHP media and other assets are never opened or counted against source coverage.
            }
        } finally {
            closedir( $dir );}
        $s = FS::stat( $p );
        self::need( self::canonical( $p ) && null !== $s && self::meta( $s ) === $e['meta'], 'stale' );
        $e['digest'] = $digest;
$store->append( $job['token'],1,$entries );
if ($done) {
--$job['dirs_pending'];
        }return $done;
    }
    /**
     * Memory limit.
     *
     * @return int
     */
    private static function memory_limit(): int
    {
        $v = trim( (string) ini_get( 'memory_limit' ) );
if ('-1' === $v) {
return PHP_INT_MAX;
        }
        if ( ! preg_match( '/\A(\d+)\s*([KMG]?)\z/i',$v,$m )) {
return 0;
        }
        return (int) min(
            PHP_INT_MAX,
            (float) $m[1] * array(
            '' => 1,
            'K' => 1024,
            'M' => 1048576,
            'G' => 1073741824,
            )[ strtoupper( $m[2] ) ]
        );
    }
    /**
     * Safe estimated request headroom after the reserved application memory.
     *
     * @return int
     */
    private static function headroom( int $memory_mib = 0 ): int
    {
        $limit = self::memory_limit();
        $free = InspectorResources::available_memory( $limit, memory_get_usage( true ), $memory_mib );
        return max( 0, $free - self::MEMORY_RESERVE );
    }

    /**
     * Test the existing conservative byte-only estimate, or the lexer preflight bound.
     *
     * @param int $size Source bytes.
     * @param int $factor Estimated memory per byte.
     * @return bool
     */
    private static function fits( int $size, int $factor = self::TOKEN_MEMORY_FACTOR, int $memory_mib = 0 ): bool
    {
        $headroom = self::headroom( $memory_mib );
        return $headroom >= self::MINIMUM_HEADROOM && $size >= 0 && $size <= intdiv( $headroom, $factor );
    }

    /**
     * A larger sparse source can fit even when the worst-case byte estimate fails.
     * Lexer memory is independently bounded; count lines as well as native tokens
     * because upstream tokenizers split multiline tokens. Never parse fragments.
     *
     * @param string $data Verified source bytes.
     * @return bool
     */
    private static function fits_source( string $data, int $memory_mib = 0 ): bool
    {
        $size = strlen( $data );
        if ( self::fits( $size, self::TOKEN_MEMORY_FACTOR, $memory_mib ) ) {
            return true;
        }
        if ( ! self::fits( $size, self::LEXER_MEMORY_FACTOR, $memory_mib ) ) {
            return false;
        }
        $tokens = count( token_get_all( $data ) );
        $units = $tokens + substr_count( $data, "\n" ) + 1;
        $headroom = self::headroom( $memory_mib );
        if ( $size > intdiv( $headroom, self::ANALYSIS_BYTES_FACTOR ) ) {
            return false;
        }
        return $units <= intdiv( $headroom - $size * self::ANALYSIS_BYTES_FACTOR, self::ANALYSIS_TOKEN_FACTOR );
    }

    /**
     * Keep a typed, paginated observation for each omitted file without claiming
     * it was analyzed. No raw exception text or absolute filesystem path is retained.
     *
     * @param array $entry Source entry.
     * @param array $job Committed scan state.
     * @param ProgressiveWorkStore $store Work store.
     * @param string $reason Fixed omission reason.
     * @return bool
     */
    private static function omit( array &$entry, array &$job, ProgressiveWorkStore $store, string $reason ): bool
    {
        $entry['omitted'] = true;
        ++$job['skipped'];
        $memory = 'memory' === $reason;
        $job['omissions'] = $job['omissions'] ?? array( 'memory' => 0, 'analysis' => 0 );
        ++$job['omissions'][ $memory ? 'memory' : 'analysis' ];
        $code = $memory ? 'UIBMS.Inspection.MemoryBudget' : 'UIBMS.Inspection.AnalysisFailure';
        $message = $memory
            ? __( 'File not analyzed: the estimated parser and ruleset memory exceeds safe request headroom.', 'site-internals' )
            : __( 'File not analyzed: the static analyzer could not finish this source. Other files were inspected independently.', 'site-internals' );
        $row = array(
            'file' => $entry['path'], 'line' => 1, 'column' => 0,
            'type' => 'warning', 'severity' => 1, 'code' => $code, 'message' => $message,
            'profiles' => array( 'uibms' ), 'category' => 'php_validation',
            'status' => 'review', 'level' => 'informational', 'documented' => false,
            'basis' => $memory ? 'host_memory_budget' : 'scanner_failure',
            'evidence' => array( array(
                'type' => 'warning', 'severity' => 1, 'column' => 0, 'tab_width' => null,
                'profiles' => array( 'uibms' ), 'code' => $code, 'message' => $message,
            ) ),
        );
        QualityScore::collect( $job, array( 'unknown' => 0, 'syntax' => false ), array( $row ), $entry['path'], null );
        $store->append( $job['token'], 2, array( $row ) );
        ++$job['warnings'];
        return true;
    }

    /**
     * Read.
     *
     * @param array $target Target.
     * @param array $e E.
     * @param bool  $full Full.
     * @return string
     */
    private static function read( array $target, array $e, bool $full ): string
    {
        $p = self::path( $target,$e['path'] );
$st = FS::stat( $p );
        self::need( null !== $st && FS::kind( $st ) === 'file' && 1 === $st['nlink'] && self::meta( $st ) === $e['meta'],'stale' );
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- A native local stream is required to verify the opened inode and enforce exclusive creation or a bounded read.
        $handle = @fopen( $p,'rb' );
self::need( is_resource( $handle ),'unsupported' );
        try {
            $start = fstat( $handle );
self::need( is_array( $start ) && self::meta( $start ) === $e['meta'],'stale' );
            $size = $full ? $e['meta']['size'] : min( $e['meta']['size'],self::HEADER_BYTES );
$data = '';
$data_len = 0;
            while ( $data_len < $size ) {
                // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread -- Read a bounded slice from the verified native file descriptor; WP_Filesystem does not expose stream reads.
                $x = fread( $handle,min( self::READ_CHUNK_BYTES,$size - $data_len ) );
self::need( is_string( $x ) && '' !== $x,'stale' );
$data .= $x;
$data_len = strlen( $data );}
            $end = fstat( $handle );
self::need( is_array( $end ) && self::meta( $end ) === $e['meta'],'stale' );
        } finally {
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close the verified native descriptor; WP_Filesystem does not expose stream handles.
            fclose( $handle );}
        $s = FS::stat( $p );
        self::need( self::canonical( $p ) && null !== $s && self::meta( $s ) === $e['meta'], 'stale' );
return $data;
    }
    /**
     * Verify the exact opened source descriptor with bounded memory. Unlike
     * parsing, hashing does not require the full file or token array in memory.
     *
     * @param array $target Verified plugin identity.
     * @param array $entry  Source entry with expected metadata.
     * @return string SHA-256 digest.
     */
    private static function source_digest( array $target, array $entry ): string {
        $path = self::path( $target, $entry['path'] );
        $stat = FS::stat( $path );
        self::need( null !== $stat && 'file' === FS::kind( $stat ) && 1 === $stat['nlink'] && self::meta( $stat ) === $entry['meta'], 'stale' );
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Native descriptor identity and bounded reads are required.
        $handle = @fopen( $path, 'rb' );
        self::need( is_resource( $handle ), 'unsupported' );
        try {
            $start = fstat( $handle );
            self::need( is_array( $start ) && self::meta( $start ) === $entry['meta'], 'stale' );
            $context = hash_init( 'sha256' );
            $remaining = $entry['meta']['size'];
            while ( $remaining > 0 ) {
                // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread -- Hash verified source chunks without loading the complete source.
                $part = fread( $handle, min( self::READ_CHUNK_BYTES, $remaining ) );
                self::need( is_string( $part ) && '' !== $part, 'stale' );
                hash_update( $context, $part );
                $remaining -= strlen( $part );
            }
            $end = fstat( $handle );
            self::need( is_array( $end ) && self::meta( $end ) === $entry['meta'], 'stale' );
            $digest = hash_final( $context );
        } finally {
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close the verified native descriptor.
            fclose( $handle );
        }
        $stat = FS::stat( $path );
        self::need( self::canonical( $path ) && null !== $stat && self::meta( $stat ) === $entry['meta'], 'stale' );
        return $digest;
    }

    /**
     * Header.
     *
     * @param string $data Data.
     * @param string $key Key.
     * @return string
     */
    private static function header( string $data, string $key ): string
    {
        $data = str_replace( "\r","\n",substr( $data,0,self::HEADER_BYTES ) );
        return preg_match( '/^(?:[ \t]*<\?php)?[ \t\/*#@]*' . preg_quote( $key,'/' ) . ':(.*)$/im',$data,$m ) ? trim( preg_replace( '/\s*(?:\*\/|\?>).*/','',$m[1] ) ) : '';
    }

    /**
     * Read a direct literal dependency within the same verified plugin root.
     * Only path and digest enter the existing transactional traversal cursor;
     * no source, symbols or findings are stored in MySQL.
     *
     * @param array  $target Verified plugin identity.
     * @param array  $entry Current source entry.
     * @param array  $job Active inspection.
     * @param string $relative Literal path relative to the source directory.
     * @return array|null Pure return-function summaries.
     */
    private function dependency_summary( array $target, array &$entry, array $job, string $relative ): ?array {
        if ( $target['single'] || ! self::relative( $relative ) || '.php' !== strtolower( substr( $relative, -4 ) ) ) {
            return null;
        }
        $directory = dirname( $entry['path'] );
        $relative = '.' === $directory ? $relative : $directory . '/' . $relative;
        if ( ! self::relative( $relative ) || $relative === $entry['path'] ) {
            return null;
        }
        // Bound each optional proof, not the plugin scan. Keep the existing work-row contract.
        $entry['dependencies'] = $entry['dependencies'] ?? array();
        if ( count( $entry['dependencies'] ) >= 16 || strlen( $relative ) > 512 ) {
            return null;
        }
        try {
            $path = self::path( $target, $relative );
            $stat = FS::stat( $path );
            if ( ! $stat || 'file' !== FS::kind( $stat ) || $stat['dev'] !== $job['device'] || 1 !== $stat['nlink'] || ! self::fits( $stat['size'], self::TOKEN_MEMORY_FACTOR, $job['resources']['memory_mib'] ?? 0 ) ) {
                return null;
            }
            $data = self::read( $target, self::entry( $relative, 'file', $stat ), true );
            // A cross-file proof cannot rely on syntax the installed parser rejects.
            token_get_all( $data, TOKEN_PARSE );
            $context = new Source_Context( $data );
            $summary = $context->summaries();
            $entry['dependencies'][ $relative ] = hash( 'sha256', $data );
            return $summary;
        } catch ( \Throwable $exception ) {
            return null;
        }
    }

    /**
     * Verify every dependency digest before any assessment is committed.
     *
     * @param array $target Target.
     * @param array $entry Entry.
     */
    private function verify_dependencies( array $target, array $entry ): void {
        foreach ( $entry['dependencies'] ?? array() as $relative => $digest ) {
            $path = self::path( $target, $relative );
            $stat = FS::stat( $path );
            self::need( $stat && 'file' === FS::kind( $stat ) && 1 === $stat['nlink'], 'stale' );
            self::need( is_string( $digest ) && hash_equals( $digest, self::source_digest( $target, self::entry( $relative, 'file', $stat ) ) ), 'stale' );
        }
    }
    /**
     * Check whether source contains an actual PHP include or require language token.
     *
     * @param string $data Raw PHP source.
     * @return bool
     */
    private static function has_include_token( string $data ): bool
    {
        if ( false === stripos( $data, 'require' ) && false === stripos( $data, 'include' ) ) {
            return false;
        }
        foreach ( token_get_all( $data ) as $token ) {
            if ( is_array( $token ) && in_array( $token[0], array( T_REQUIRE, T_REQUIRE_ONCE, T_INCLUDE, T_INCLUDE_ONCE ), true ) ) {
                return true;
            }
        }
        return false;
    }

    /**
     * File.
     *
     * @param array                $target Target.
     * @param array                $e E.
     * @param array                $job Job.
     * @param ProgressiveWorkStore $store Store.
     * @throws InspectionWorkerFailure On failure.
     * @return bool
     */
    private function file( array $target, array &$e, array &$job, ProgressiveWorkStore $store ): bool
    {
        $fits = self::fits( $e['meta']['size'], self::LEXER_MEMORY_FACTOR, $job['resources']['memory_mib'] ?? 0 );
$data = self::read( $target,$e,$fits );
        if ( basename( $target['main'] ) === $e['path'] ) {
            self::need( self::header( $data,'Plugin Name' ) !== '' && self::header( $data,'Version' ) === $target['version'],'stale' );
$job['main_seen'] = true;
            $job['source_stamp'] = InspectionTarget::stamp( $job['root_meta'], $e['meta'] );
            $header_php = self::header( $data, 'Requires PHP' );
            $header_wp  = self::header( $data, 'Requires at least' );
            if ( ! $target['single'] && ( '' === $header_php || '' === $header_wp ) ) {
                $readme = InspectionTarget::readme_requirements( $target['scope'] );
                if ( '' === $header_php ) {
                    $header_php = $readme['requires_php'];
                }
                if ( '' === $header_wp ) {
                    $header_wp = $readme['requires_wp'];
                }
            }
            self::need( PHP_Compatibility::version_id( $header_php ) === ($job['php_minimum'] ?? null),'stale' );
            self::need( PHP_Compatibility::wp_version_id( $header_wp ) === ( $job['wp_minimum'] ?? null ), 'stale' );
        }
        if ( ! $fits ) {
            // Never drop findings already committed for an interrupted file: a later request can try again with sufficient memory.
            self::need( null === $e['cursor'],'limited' );
return self::omit( $e, $job, $store, 'memory' );
        }
        $digest = hash( 'sha256',$data );
self::need( null === $e['digest'] || hash_equals( $e['digest'],$digest ),'stale' );
$e['digest'] = $digest;
        // Reuse only an authenticated, unexpired analysis for this exact path, source and engine.
        $cache_minutes = $job['resources']['cache_minutes'] ?? InspectorResources::CACHE_DEFAULT_MINUTES;
        $cache = 0 !== $cache_minutes && ($store instanceof NativeProgressiveStore || $store instanceof ParallelInspectionStore) ? $store->analysis_cache() : null;
        // Cross-file proofs depend on other source digests, not just this file.
        // Never reuse a classified result for a file containing an actual include or require token.
        if ( self::has_include_token( $data ) ) {
            $cache = null;
        }
        $key = InspectionAnalysisCache::key( $job['file'],$e['path'],$digest,$job['php_minimum'] ?? null,$job['wp_minimum'] ?? null, $cache_minutes );
        $cached = $cache ? $cache->get( $key,$e['path'] ) : null;
        if ( null !== $cached ) {
            $facts = $cached['facts'];
$findings = $cached['rows'];
++$job['cache_hits'];} else {
            try {
                NativeStandards::prepare();} catch ( \Throwable $exception ) {
                throw new InspectionWorkerFailure( 'unavailable' );}
            // A single PHP file is the atomic unit for upstream static rules.
            try {
                $fits_source = self::fits_source( $data, $job['resources']['memory_mib'] ?? 0 );
            } catch ( \Throwable $exception ) {
                return self::omit( $e, $job, $store, 'analysis' );
            }
            if ( ! $fits_source ) {
                return self::omit( $e, $job, $store, 'memory' );
            }
            try {
                    $facts = array();
                    $findings = QualityRules::inspect( $data,$e['path'],$facts );
                    if ( ! $facts['syntax']) {
$findings = array_merge( $findings,NativeStandards::inspect( $data,$e['path'] ) );
                    }
                    $context = new Source_Context(
                        $data,
                        function ( string $relative ) use ( $target, &$e, $job ) {
                        return $this->dependency_summary( $target,$e,$job,$relative );
                        } 
                    );
                    $minimum = $job['php_minimum'] ?? null;
                    $findings = array_merge( $findings,PHP_Compatibility::inspect( $context,$e['path'],$minimum,$job['wp_minimum'] ?? null ) );
                    $is_vendor = NativeStandards::is_vendor_path( $e['path'] );
                    if ( $is_vendor && ! $facts['syntax'] ) {
                        $findings = array_merge( $findings, $context->vendor_security_findings( $e['path'] ) );
                    }
                    $facts['context_checked'] = ! $facts['syntax'];
                    $facts['compatibility_checked'] = null !== $minimum;
                    $facts['vendor'] = $is_vendor;
                    $findings = FindingAssessment::classify( $data,$findings,$context );
                } catch ( \Throwable $exception ) {
                    if ( $exception instanceof InspectionStorageFailure || $exception instanceof InspectionWorkerFailure ) {
                        throw $exception;
                    }
                    return self::omit( $e, $job, $store, 'analysis' );
                }
                if ($cache) {
$cache->put( $key,$facts,$findings,$cache_minutes );
                }
            }
            QualityScore::collect( $job,$facts,$findings,$e['path'],$digest );
            $store->append( $job['token'],2,$findings );
            foreach ( $findings as $f ) {
                if ('error' === $f['type']) {
++$job['errors'];
} else {
++$job['warnings'];
}}
            ++$job['php_files'];
$job['bytes'] += $e['meta']['size'];
            return true;
    }
    /**
     * Validate.
     *
     * @param array $target Target.
     * @param array $e E.
     * @return bool
     */
    private function validate( array $target, array &$e ): bool
    {
        $p = self::path( $target,$e['path'] );
$st = FS::stat( $p );
self::need( null !== $st && self::meta( $st ) === $e['meta'],'stale' );
        if ( 'file' === $e['type'] ) {
            if ( ! $e['omitted'] || is_string( $e['digest'] ) ) {
                self::need( is_string( $e['digest'] ) && hash_equals( $e['digest'], self::source_digest( $target, $e ) ), 'stale' );
            }
            $this->verify_dependencies( $target,$e );
            return true;
        }
        // Re-enumerate directory names in bounded slices as well as checking metadata;
        // catches same-second additions/removals that coarse stat timestamps may miss.
        $dir = @opendir( $p );
self::need( is_resource( $dir ),'unsupported' );
$done = false;
        $digest = $e['verify_digest'] ?? hash( 'sha256','directory' );
        try {
            for ( $i = 0;$i < $e['verify_offset'];++$i ) {
                self::need( readdir( $dir ) !== false,'stale' );}
            for ( $n = 0;$n < self::VERIFY_SLICE;++$n ) {
                if ( $n > 0 && ! $this->remaining() ) {
                    break;
                }
                $name = readdir( $dir );if ( false === $name ) {
                    $done = true;
break;}
                ++$e['verify_offset'];
self::need( $e['verify_offset'] <= $e['offset'],'stale' );
$digest = hash( 'sha256',$digest . "\0" . $name );
            }
        } finally {
            closedir( $dir );}
        $st = FS::stat( $p );
        self::need( self::canonical( $p ) && null !== $st && self::meta( $st ) === $e['meta'], 'stale' );
        $e['verify_digest'] = $digest;
        if ($done) {
self::need( $e['verify_offset'] === $e['offset'] && hash_equals( $e['digest'],$digest ),'stale' );
        }
        return $done;
    }
    /**
     * Advance.
     *
     * @param array                $target Target.
     * @param array                $job Job.
     * @param ProgressiveWorkStore $store Store.
     */
    public function advance( array $target, array &$job, ProgressiveWorkStore $store ): void
    {
        self::need( PHP_Compatibility::version_id( (string) ($target['requires_php'] ?? '') ) === ($job['php_minimum'] ?? null),'stale' );
        self::need( PHP_Compatibility::wp_version_id( (string) ( $target['requires_wp'] ?? '' ) ) === ( $job['wp_minimum'] ?? null ), 'stale' );
        // Report active PHP scan time, excluding pauses, cleanup and final verification.
        $started = hrtime( true );
$scanning = 'scan' === $job['phase'];
        try {
        // Request budget, not a scan lifetime/size limit. Commit each bounded unit.
        $seconds = (int) ini_get( 'max_execution_time' );
        // Size work to the host request window, not the total inspection duration.
        $budget = $seconds > 0 ? min( 20.0,max( 0.5,$seconds * 0.65 ) ) : 15.0;
            $this->until = hrtime( true ) + (int) ($budget * 1000000000);
            if ( 'cleanup' === $job['phase'] ) {
                for ( $i = 0;;++$i ) {
                    if ($store->cleanup( $job['token'] )) {
break;
                    }if ($i >= 5 || ! $this->remaining()) {
return;
                    }}
                $root = $this->root( $target );
self::need( $root['meta'] === $job['root_meta'],'stale' );
                $store->append( $job['token'],1,array($root) );
$job['phase'] = 'scan';
return;
            }
            self::need( $this->root( $target )['meta'] === $job['root_meta'],'stale' );
        // Time and per-file memory bound the request. Finding count no longer drives SQL work.
        for ( $n = 0;$n < self::VERIFY_SLICE;++$n ) {
                if ( $n > 0 && ! $this->remaining() ) {
                    break;
                }
                $verify = 'verify' === $job['phase'];
$r = $store->next( $job['token'],$verify,$verify ? $job['verify_after'] : 0 );
                if ( null === $r ) {
                    if ( ! $verify ) {
                        self::need( $job['main_seen'],'stale' );
$job['phase'] = 'verify';
return;}
                    $job['assessment'] = QualityScore::finish( $job,time() );
unset( $job['quality'] );
                    $job['phase'] = 'done';
$job['state'] = 'incomplete';
return;
                }
                $e = $r['entry'];
$p = self::path( $target,$e['path'] );
$stat = FS::stat( $p );
self::need( null !== $stat && self::meta( $stat ) === $e['meta'],'stale' );
                if ( $verify ) {
                    $before = $e;
$done = $this->validate( $target,$e );
                    if ('directory' === $e['type'] && $before !== $e) {
$store->update( $job['token'],$r['id'],$e,true );
                    }
                    if ( ! $done) {
continue;
                    }
                    $job['verify_after'] = $r['id'];
continue;
                }
                $done = 'directory' === $e['type'] ? $this->directory( $target,$e,$job,$store ) : $this->file( $target,$e,$job,$store );
                $store->update( $job['token'],$r['id'],$e,$done );
            }
        } finally {
            if ($scanning) {
$job['scan_ms'] += (int) round( (hrtime( true ) - $started) / 1000000 );
            }}
    }
}
