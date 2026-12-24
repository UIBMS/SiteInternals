<?php
/**
 * Inspection scratch definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Inspector;

if ( ! defined( 'ABSPATH' )) {
exit;
}

/** Trusted private local files, outside WordPress and the document root. */
final class InspectionScratch
{
    /**
     * Canonical.
     *
     * @param string $path Path.
     * @return string
     */
    public static function canonical( string $path ): string
    {
 return str_replace( '\\','/',$path ); }

    /**
     * Root.
     *
     * @param string $scope Scope.
     * @param bool   $create Create.
     * @throws \RuntimeException On failure.
     * @return string|null
     */
    public static function root( string $scope, bool $create = true ): ?string
    {
        if ( ! preg_match( '/\A[a-f0-9]{64}\z/D',$scope )) {
throw new \RuntimeException( 'Invalid scratch scope' );
        }
        $temp = realpath( sys_get_temp_dir() );
        if ( ! is_string( $temp ) || ! is_dir( $temp )) {
throw new \RuntimeException( 'Private temporary storage unavailable' );
        }
        $temp = rtrim( self::canonical( $temp ),'/' );
        // The server path must retain its exact bytes. Resolve and validate it, rather than altering a filesystem path with text sanitization.
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Server-provided path, unslashed and validated by realpath below.
        $document_root = isset( $_SERVER['DOCUMENT_ROOT'] ) && is_string( $_SERVER['DOCUMENT_ROOT'] ) ? wp_unslash( $_SERVER['DOCUMENT_ROOT'] ) : '';
        foreach ( array(ABSPATH,$document_root) as $web ) {
            if ('' === $web) {
continue;
            }
            $web = realpath( $web );
            if (false === $web || ! is_dir( $web )) {
throw new \RuntimeException( 'Private temporary storage cannot be verified' );
            }
            $web = rtrim( self::canonical( $web ),'/' );
            if ( DIRECTORY_SEPARATOR === '\\' ) {
                $web = strtolower( $web );
$check = strtolower( $temp );
} else {
$check = $temp;
                }
            if ( $check === $web || strpos( $check,$web . '/' ) === 0 ) {
                if ( ! $create) {
return null; // No safe Inspector storage can be used here.
                }
                throw new \RuntimeException( 'Public temporary storage' );
            }
        }
        $path = $temp . '/uibms-wpi-private-' . $scope;
        return $create ? self::directory( $path ) : self::reset_directory( $path );
    }

    /**
     * Reset never creates a directory or touches a regular-file name collision.
     * A listed but unreadable entry or a symlink is not proof of empty storage.
     *
     * @param string $path Path.
     * @param bool   $listed Listed.
     * @throws \RuntimeException On failure.
     * @return string|null
     */
    public static function reset_directory( string $path, bool $listed = false ): ?string
    {
        clearstatcache( true,$path );
$stat = @lstat( $path );
        if ( false === $stat ) {
            if ( ! $listed && ! file_exists( $path ) && ! is_link( $path )) {
return null;
            }
            throw new \RuntimeException( 'Private reset entry unavailable' );
        }
        if (($stat['mode'] & 0170000) === 0100000 && ! is_link( $path )) {
return null;
        }
        return self::directory( $path,false );
    }

    /**
     * Directory.
     *
     * @param string $path Path.
     * @param bool   $create Create.
     * @throws \RuntimeException On failure.
     * @return string
     */
    public static function directory( string $path, bool $create = true ): string
    {
        clearstatcache( true,$path );
        if ( ! file_exists( $path ) && ! is_link( $path ) && $create ) {
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_mkdir -- Create the private local directory atomically with mode 0700 before validating it.
            if ( ! @mkdir( $path,0700 ) && ! is_dir( $path )) {
throw new \RuntimeException( 'Private directory unavailable' );
            }}
        $stat = @lstat( $path );
$real = realpath( $path );
        if ( ! $stat || ($stat['mode'] & 0170000) !== 0040000 || is_link( $path ) || ! is_string( $real ) || self::canonical( $real ) !== self::canonical( $path ) ||
            (DIRECTORY_SEPARATOR !== '\\' && ($stat['mode'] & 0077) !== 0)) {
throw new \RuntimeException( 'Unsafe private directory' );
        }
        return self::canonical( $real );
    }

    /**
     * Existing regular files only, or an exclusive creation inside a verified private directory.
     *
     * @param string $path Path.
     * @param bool   $create Create.
     * @param bool   $write Write.
     * @param bool   $exclusive Exclusive.
     * @throws \RuntimeException On failure.
     * @return mixed
     */
    public static function open( string $path, bool $create, bool $write = true, bool $exclusive = false )
    {
        clearstatcache( true,$path );
$stat = @lstat( $path );
        if ( false === $stat ) {
            if ( ! $create || ! $write || is_link( $path )) {
throw new \RuntimeException( 'Missing private file' );
            }
            $old = umask( 0077 );try {
                // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- A native local stream is required to verify the opened inode and enforce exclusive creation or a bounded read.
                $handle = @fopen( $path,'x+b' );} finally {
                umask( $old );}
        } else {
            if ($exclusive) {
throw new \RuntimeException( 'Private file already exists' );
            }
            if (($stat['mode'] & 0170000) !== 0100000 || 1 !== $stat['nlink'] || is_link( $path ) ||
                (DIRECTORY_SEPARATOR !== '\\' && ($stat['mode'] & 0077) !== 0)) {
throw new \RuntimeException( 'Unsafe private file' );
            }
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- A native local stream is required to verify the opened inode and enforce exclusive creation or a bounded read.
            $handle = @fopen( $path,$write ? 'r+b' : 'rb' );
        }
        if ( ! is_resource( $handle )) {
throw new \RuntimeException( 'Private file unavailable' );
        }
        $actual = fstat( $handle );
clearstatcache( true,$path );
$current = @lstat( $path );
        if ( ! $actual || ! $current || ($current['mode'] & 0170000) !== 0100000 || 1 !== $current['nlink'] || (DIRECTORY_SEPARATOR !== '\\' && ($current['mode'] & 0077) !== 0) ||
            $actual['dev'] !== $current['dev'] || $actual['ino'] !== $current['ino'] || is_link( $path ) ) {
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close the verified native descriptor; WP_Filesystem does not expose stream handles.
            fclose( $handle );
throw new \RuntimeException( 'Private file changed' );
        }
        return $handle;
    }
}
