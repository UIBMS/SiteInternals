<?php
namespace UIBMS\WPInternals\Inspector;

if ( ! defined( 'ABSPATH' )) {
exit;
}
require_once __DIR__ . '/InspectionFindingFiles.php';

/** Fixed server-derived candidates; never accept a browser-supplied path. */
final class InspectionReportStorage
{
    const LOCATIONS = array('web-parent','wp-parent','wp-temp','system-temp');

    private static function webRoots(): array
    {
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Server-provided path, resolved and verified as a local directory, never used as a URL.
        $document = isset( $_SERVER['DOCUMENT_ROOT'] ) && is_string( $_SERVER['DOCUMENT_ROOT'] ) ? wp_unslash( $_SERVER['DOCUMENT_ROOT'] ) : '';
        $roots = array();
        foreach ( array(ABSPATH,$document) as $path ) {
            if ('' === $path) {
continue;
            }
            $real = @realpath( $path );
            if ( ! is_string( $real ) || ! is_dir( $real )) {
throw new InspectionReportFailure( 'storage_report_path' );
            }
            $roots[] = rtrim( InspectionScratch::canonical( $real ),'/' );
        }
        return $roots;
    }
    private static function base( string $location ): ?string
    {
        $roots = self::webRoots();
        $path = 'web-parent' === $location && isset( $roots[1] ) ? dirname( $roots[1] ) :
            ('wp-parent' === $location ? dirname( $roots[0] ) :
            ('wp-temp' === $location && defined( 'WP_TEMP_DIR' ) && is_string( WP_TEMP_DIR ) ? WP_TEMP_DIR :
            ('system-temp' === $location ? sys_get_temp_dir() : '')));
        if ('' === $path) {
return null;
        }
        $real = @realpath( $path );
        if ( ! is_string( $real ) || ! is_dir( $real )) {
return null;
        }
        $real = rtrim( InspectionScratch::canonical( $real ),'/' );
        if ('' === $real || preg_match( '/\A[A-Za-z]:\z/D',$real ) || dirname( $real ) === $real) {
return null;
        }
        $check = DIRECTORY_SEPARATOR === '\\' ? strtolower( $real ) : $real;
        foreach ( $roots as $web ) {
            $web = DIRECTORY_SEPARATOR === '\\' ? strtolower( $web ) : $web;
            if ($check === $web || strpos( $check,$web . '/' ) === 0) {
return null;
            }
        }
        return $real;
    }
    public static function siteRoot( string $scope, string $location, bool $create, bool $reset = false ): ?string
    {
        if ( ! preg_match( '/\A[a-f0-9]{64}\z/D',$scope ) || ! in_array( $location,self::LOCATIONS,true )) {
            throw new InspectionReportFailure( 'storage_report_path' );
        }
        $base = self::base( $location );
if (null === $base) {
return null;
        }
        $path = $base . '/.uibms-wpi-reports-' . $scope;
        clearstatcache( true,$path );
        if ( ! $create && ! file_exists( $path ) && ! is_link( $path )) {
return null;
        }
        try {
            return $reset ? InspectionScratch::resetDirectory( $path ) : InspectionScratch::directory( $path,$create );} catch ( \Throwable $e ) {
            throw new InspectionReportFailure( 'storage_report_path' );}
    }
    public static function pluginRoot( string $scope, string $plugin, string $location, bool $create ): ?string
    {
        if ( ! preg_match( '/\A[a-f0-9]{64}\z/D',$plugin )) {
throw new InspectionReportFailure( 'storage_report_path' );
        }
        $root = self::siteRoot( $scope,$location,$create );
if (null === $root) {
return null;
        }
        $path = $root . '/plugin-' . $plugin;
clearstatcache( true,$path );
        if ( ! $create && ! file_exists( $path ) && ! is_link( $path )) {
return null;
        }
        try {
            return InspectionScratch::directory( $path,$create );} catch ( \Throwable $e ) {
            throw new InspectionReportFailure( 'storage_report_path' );}
    }
}
