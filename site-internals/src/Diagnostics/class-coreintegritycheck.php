<?php
/**
 * Core integrity check definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Diagnostics;

if (!defined( 'ABSPATH' )) {
    exit;
}

/** Explicit opt-in sample against the official, version/locale-specific manifest. */
final class CoreIntegrityCheck implements Check
{
    const ID = 'core.integrity';
    const MAX_RESPONSE = 1048576;
    const MAX_FILE = 262144;
    const FILES = array('wp-settings.php', 'wp-includes/version.php', 'wp-includes/load.php',
        'wp-admin/admin.php', 'wp-includes/default-constants.php', 'wp-blog-header.php',);

    /**
     * Id.
     *
     * @return string
     */
    public function id(): string {
 return self::ID; }
    /**
     * Available.
     *
     * @return bool
     */
    public function available(): bool {
 return function_exists( 'wp_safe_remote_get' ) && function_exists( 'hash_init' ); }

    /**
     * Result.
     *
     * @param string $status Status.
     * @param string $code Code.
     * @param array  $evidence Evidence.
     * @param string $confidence Confidence.
     * @return Finding
     */
    private function result(string $status, string $code, array $evidence, string $confidence = 'limited'): Finding
    {
        return new Finding( self::ID, $status, $code, 'wordpress_checksums', 'site', $confidence, $evidence );
    }

    /**
     * Run.
     *
     * @return Finding
     */
    public function run(): Finding
    {
        if (!CoreAccess::network()) {
return $this->result( 'restricted','core_audit_network_restricted',array(),'unknown' );
        }
        $version = CoreConfig::wp_version();
        $locale = get_locale();
        if (!is_string( $version ) || !preg_match( '/\A\d{1,3}\.\d{1,3}(?:\.\d{1,3})?\z/D', $version )
            || !is_string( $locale ) || !preg_match( '/\A[A-Za-z0-9_]{2,20}\z/D', $locale )) {
            return $this->result( 'not_verified', 'core_integrity_manifest_unavailable', array(), 'unknown' );
        }
        $url = CoreConfig::endpoint( 'checksums' ) . '?' . http_build_query(
            array('version' => $version, 'locale' => $locale),
            '',
            '&',
            PHP_QUERY_RFC3986
        );
        $response = wp_safe_remote_get(
            $url,
            array('timeout' => CoreConfig::http_timeout(), 'redirection' => 0,
            'sslverify' => true, 'limit_response_size' => self::MAX_RESPONSE,
            'user-agent' => CoreConfig::user_agent(),
            'cookies' => array(),)
        );
        if (is_wp_error( $response ) || (int) wp_remote_retrieve_response_code( $response ) !== 200) {
            return $this->result( 'not_verified', 'core_integrity_manifest_unavailable', array(), 'unknown' );
        }
        $body = wp_remote_retrieve_body( $response );
        if (!is_string( $body ) || strlen( $body ) >= self::MAX_RESPONSE) {
            return $this->result( 'not_verified', 'core_integrity_manifest_unavailable', array(), 'unknown' );
        }
        $manifest = json_decode( $body, true, 4 );
        unset( $body, $response );
        if (!is_array( $manifest ) || !isset( $manifest['checksums'] ) || !is_array( $manifest['checksums'] )) {
            return $this->result( 'not_verified', 'core_integrity_manifest_unavailable', array(), 'unknown' );
        }
        $root = realpath( ABSPATH );
        if (false === $root) {
            return $this->result( 'restricted', 'core_integrity_files_unavailable', array(), 'unknown' );
        }
        $root = rtrim( $root, DIRECTORY_SEPARATOR ) . DIRECTORY_SEPARATOR;
        $matched = 0;
        $mismatch = 0;
        $unavailable = 0;
        foreach (self::FILES as $file) {
            $expected = $manifest['checksums'][$file] ?? null;
            if (!is_string( $expected ) || !preg_match( '/\A[a-f0-9]{32}\z/iD', $expected )) {
                ++$unavailable;
                continue;
            }
            $path = $root . str_replace( '/', DIRECTORY_SEPARATOR, $file );
            $resolved = realpath( $path );
            // Reject external and symlinked paths, special files, and oversized files.
            if ($resolved !== $path || !is_file( $resolved ) || !is_readable( $resolved )) {
                ++$unavailable;
                continue;
            }
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- The integrity check needs a bounded stream and metadata from the opened descriptor; WP_Filesystem::get_contents() would buffer the whole file.
            $handle = @fopen( $resolved, 'rb' );
            if (!$handle) {
                ++$unavailable;
                continue;
            }
            try {
                $stat = fstat( $handle );
                if (!$stat || ($stat['mode'] & 0170000) !== 0100000 || $stat['size'] > self::MAX_FILE) {
                    ++$unavailable;
                    continue;
                }
                $hash = hash_init( 'md5' );
                $bytes = hash_update_stream( $hash, $handle, self::MAX_FILE + 1 );
                $actual = hash_final( $hash );
                $after = fstat( $handle );
                if ($bytes > self::MAX_FILE || $bytes !== $stat['size'] || !$after
                    || $after['size'] !== $stat['size'] || $after['mtime'] !== $stat['mtime']) {
                    ++$unavailable;
                    continue;
                }
                if (hash_equals( strtolower( $expected ), $actual )) {
                    ++$matched;
                } else {
                    ++$mismatch;
                }
            } finally {
                // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close the same bounded read stream deterministically.
                fclose( $handle );
            }
        }
        $evidence = array('sample_files' => count( self::FILES ), 'matched' => $matched,
            'mismatched' => $mismatch, 'unverified' => $unavailable,);
        if ($mismatch > 0) {
            return $this->result( 'warning', 'core_integrity_sample_mismatch', $evidence );
        }
        if ($unavailable > 0) {
            return $this->result( 'not_verified', 'core_integrity_sample_incomplete', $evidence );
        }
        return $this->result( 'information', 'core_integrity_sample_matched', $evidence );
    }
}
