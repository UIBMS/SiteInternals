<?php
/**
 * Inspection report storage definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Inspector;

if ( ! defined( 'ABSPATH' )) {
exit;
}
require_once __DIR__ . '/class-inspectionfindingfiles.php';

/** Fixed server-derived candidates; never accept a browser-supplied path. */
final class InspectionReportStorage
{
    const LOCATIONS = array('web-parent','wp-parent','wp-temp','system-temp');

    /**
     * Web roots.
     *
     * @throws InspectionReportFailure On failure.
     * @return array
     */
    private static function web_roots(): array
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
    /**
     * Base.
     *
     * @param string $location Location.
     * @return string|null
     */
    private static function base( string $location ): ?string
    {
        $roots = self::web_roots();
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
    /**
     * Site root.
     *
     * @param string $scope Scope.
     * @param string $location Location.
     * @param bool   $create Create.
     * @param bool   $reset Reset.
     * @throws InspectionReportFailure On failure.
     * @return string|null
     */
    public static function site_root( string $scope, string $location, bool $create, bool $reset = false ): ?string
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
            return $reset ? InspectionScratch::reset_directory( $path ) : InspectionScratch::directory( $path,$create );} catch ( \Throwable $e ) {
            throw new InspectionReportFailure( 'storage_report_path' );}
    }
    /**
     * Plugin root.
     *
     * @param string $scope Scope.
     * @param string $plugin Plugin.
     * @param string $location Location.
     * @param bool   $create Create.
     * @throws InspectionReportFailure On failure.
     * @return string|null
     */
    public static function plugin_root( string $scope, string $plugin, string $location, bool $create ): ?string
    {
        if ( ! preg_match( '/\A[a-f0-9]{64}\z/D',$plugin )) {
throw new InspectionReportFailure( 'storage_report_path' );
        }
        $root = self::site_root( $scope,$location,$create );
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
