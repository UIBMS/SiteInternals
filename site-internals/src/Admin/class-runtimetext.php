<?php
/**
 * Runtime text definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

if (!defined( 'ABSPATH' )) {
exit; }
require_once __DIR__.'/class-datedisplay.php';

/**
 * Runtime text class.
 */
final class RuntimeText
{
    /**
     * Title.
     *
     * @param string $id Id.
     * @return string
     */
    public static function title(string $id): string
    {
        $titles=array('runtime.php_version'=>__( 'PHP runtime version','site-internals' ),
            'runtime.lifecycle'=>__( 'PHP security support','site-internals' ),
            'runtime.extensions'=>__( 'PHP extensions','site-internals' ),
            'runtime.memory'=>__( 'Memory limits','site-internals' ),
            'runtime.request_limits'=>__( 'Upload and request limits','site-internals' ),
            'runtime.wordpress'=>__( 'WordPress and PHP readiness','site-internals' ),
            'runtime.database_advisor'=>__( 'Database upgrade guidance','site-internals' ),);
        return $titles[$id]??__( 'PHP diagnostic','site-internals' );
    }
    /**
     * Version.
     *
     * @param mixed $id Id.
     * @return string
     */
    private static function version($id): string
    {
 return is_int( $id )&&$id>=10000?sprintf( '%d.%d.%d',intdiv( $id,10000 ),intdiv( $id%10000,100 ),$id%100 ):__( 'Unknown','site-internals' ); }
    /**
     * Date.
     *
     * @param mixed $n N.
     * @return string
     */
    private static function date($n): string
    {
 return DateDisplay::calendar( $n ); }
    /**
     * Bytes.
     *
     * @param mixed $n N.
     * @return string
     */
    private static function bytes($n): string
    {
 return !is_int( $n )?__( 'Not verified','site-internals' ):(-1 === $n?__( 'Unlimited by this setting','site-internals' ):(0 === $n?'0 B':size_format( $n,1 ))); }
    /**
     * Description.
     *
     * @param array $finding Finding.
     * @return string
     */
    public static function description(array $finding): string
    {
        $e=json_decode( $finding['evidence'],true );
if (!is_array( $e )) {
$e=array();}
        $php=self::version( $e['php_version_id']??null );
        $date=self::date( $e['security_end']??null );
        switch ($finding['code']) {
            case 'runtime_version_observed': 
                return sprintf( TextCatalog::get( 'PHP %s was observed in the diagnostic request. This is not a compatibility assessment.' ),$php );
            case 'runtime_php_eol': 
                return sprintf( TextCatalog::get( 'PHP %1$s is past its upstream security-support end date (%2$s). Ask your host about supported packages and plan a tested upgrade. Vendor backports have not been verified.' ),$php,$date );
            case 'runtime_php_near_eol': 
                return sprintf( TextCatalog::get( 'PHP %1$s is approaching its upstream security-support end date (%2$s). Plan an upgrade on a staging copy.' ),$php,$date );
            case 'runtime_php_security_only': 
                return sprintf( TextCatalog::get( 'PHP %1$s is in upstream security-only support through %2$s. Keep patches current and plan a compatible newer branch.' ),$php,$date );
            case 'runtime_php_active': 
                return sprintf( TextCatalog::get( 'PHP %1$s was within upstream active support at measurement time. Published security support ends %2$s; installed patch status is not assessed.' ),$php,$date );
            case 'runtime_reference_stale': 
                return __( 'The bundled reference is outside its review window. Refresh Site Internals or consult official support documentation before making an upgrade decision.','site-internals' );
            case 'runtime_lifecycle_unknown': 
                return __( 'This PHP branch is not covered by the bundled lifecycle reference. Confirm support with PHP and your hosting provider.','site-internals' );
            case 'runtime_extensions_observed':
                $missing=array();
                foreach (array('curl','dom','exif','fileinfo','gd','imagick','intl','json','mbstring','mysqli','openssl','sodium','xml','zip') as $ext) {
if (isset( $e[$ext] )&&false === $e[$ext]) {
$missing[]=$ext;}}
                return $missing?sprintf( TextCatalog::get( 'Selected extensions not loaded: %s. Some are optional or have alternatives; review the Hosting Handbook and Site Health before changing your setup.' ),implode( ', ',$missing ) ):__( 'All selected extensions are loaded. This is not a complete extension or feature compatibility test.','site-internals' );
            case 'runtime_memory_observed': 
                return sprintf( TextCatalog::get( 'Effective PHP memory limit: %1$s. WordPress requested limits: %2$s for regular requests and %3$s for administration. These are configuration values, not measured usage or available RAM.' ),self::bytes( $e['php_memory_bytes']??null ),self::bytes( $e['wp_memory_bytes']??null ),self::bytes( $e['wp_max_memory_bytes']??null ) );
            case 'runtime_request_limits_observed': 
                return sprintf( TextCatalog::get( 'Upload limit: %1$s; POST limit: %2$s; execution limit: %3$s seconds; input variables: %4$s. Zero execution time means no PHP execution-time limit. Zero POST limit may disable that limit for some content types. Web server and host limits can still apply.' ),self::bytes( $e['upload_bytes']??null ),self::bytes( $e['post_bytes']??null ),(string) ($e['execution_seconds']??0),(string) ($e['input_variables']??0) );
            case 'runtime_limit_unknown': 
                return __( 'One or more effective runtime limits could not be interpreted. Available numeric evidence is shown below; no limit change is recommended automatically.','site-internals' );
            case 'runtime_wordpress_php_baseline': 
                return __( 'The reported PHP version is below WordPress.org’s recommended PHP 8.3 baseline (reference reviewed 2026-12-03). Test the installed WordPress, theme and plugins against a maintained PHP version before upgrading.','site-internals' );
            case 'runtime_wordpress_versions': 
                return __( 'The reported PHP version meets the reviewed WordPress.org version baseline. This does not establish support for this exact WordPress release, theme, plugins or installed security patches.','site-internals' );
            case 'runtime_wordpress_unknown': 
                return __( 'The installed WordPress version could not be interpreted. Review the version in the WordPress screen.','site-internals' );
            case 'runtime_mariadb_eol': 
                return sprintf( TextCatalog::get( 'The reported MariaDB branch is past its community maintenance end date (%s). Confirm vendor support and plan a backed-up, tested migration with your host.' ),self::date( $e['community_end']??null ) );
            case 'runtime_mariadb_maintained': 
                return sprintf( TextCatalog::get( 'The reported MariaDB branch was within published community maintenance at measurement time, through %s. Patch status and compatibility remain unverified.' ),self::date( $e['community_end']??null ) );
            case 'runtime_database_below_baseline': 
                return __( 'The MySQL-compatible version is below the reviewed WordPress.org MySQL 8.4 recommendation. Confirm the actual vendor and lifecycle with your host before choosing an upgrade path.','site-internals' );
            case 'runtime_database_vendor_unknown': 
                return __( 'The reported MySQL-compatible version meets the numeric baseline. The server vendor, security-support contract and upgrade compatibility have not been verified.','site-internals' );
            case 'runtime_database_lifecycle_unknown': 
                return __( 'The reported database branch is not covered by the bundled community lifecycle reference. Consult your database vendor or host.','site-internals' );
            case 'runtime_database_unknown': 
                return __( 'The database version could not be verified. No database upgrade recommendation is inferred.','site-internals' );
        }
        return '';
    }
}
