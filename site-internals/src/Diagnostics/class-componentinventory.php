<?php
/**
 * Component inventory definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Diagnostics;

if (!defined( 'ABSPATH' )) {
exit;
}
require_once __DIR__.'/class-localfilesystem.php';

use UIBMS\WPInternals\Diagnostics\LocalFilesystem as FS;

/** Bounded plugin header verification and version parsing; never executes plugin code. */
final class ComponentInventory
{
    const HEADER_CAP=200;
    /**
     * Start.
     *
     * @var mixed
     */
    private $start;
    /**
     * Memory.
     *
     * @var mixed
     */
    private $memory;
    /**
     * Queries.
     *
     * @var mixed
     */
    private $queries;
    /**
     * Headers.
     *
     * @var mixed
     */
    private $headers=0;
    /**
     * Complete.
     *
     * @var mixed
     */
    private $complete=true;
    /**
     * Initialize the instance.
     */
    public function __construct()
    {
        global $wpdb;
        $this->start=hrtime( true );
$this->memory=memory_get_usage();
$this->queries=(int) ($wpdb->num_queries??0);
    }
    /**
     * Budget.
     *
     * @return bool
     */
    public function budget(): bool
    {
        global $wpdb;
        return (hrtime( true )-$this->start)/1000000<470&&memory_get_usage()-$this->memory<900000&&
            (int) ($wpdb->num_queries??0)-$this->queries<18;
    }
    /**
     * Complete.
     *
     * @return bool
     */
    public function complete(): bool {
return $this->complete;}
    /**
     * Version.
     *
     * @param mixed $s S.
     * @return string
     */
    public static function version($s): string
    {
        if (!is_string( $s )||strlen( $s )>64||!preg_match( '/\A[0-9]+(?:\.[0-9]+){0,4}(?:[-+._][A-Za-z0-9][A-Za-z0-9.+_-]{0,40})?\z/D',$s )) {
return '';
        }
        return $s;
    }
    /**
     * Stable.
     *
     * @param mixed $s S.
     * @return bool
     */
    public static function stable($s): bool
    {
return is_string( $s )&&strlen( $s )<=40&&preg_match( '/\A[0-9]{1,6}(?:\.[0-9]{1,6}){0,3}\z/D',$s )===1;}
    /**
     * Display.
     *
     * @param mixed  $s S.
     * @param string $fallback Fallback.
     * @return string
     */
    private static function display($s,string $fallback): string
    {
        if (!is_string( $s )||strlen( $s )>96||!preg_match( '/\A[\p{L}\p{N} .,_()+&!:-]{1,96}\z/uD',$s )) {
return substr( $fallback,0,96 );
        }
        return $s;
    }
    /**
     * Roots.
     *
     * @param string $kind Kind.
     * @return array
     */
    public static function roots(string $kind): array
    {
        if ('plugin' === $kind) {
$roots=array(WP_PLUGIN_DIR);
        } elseif ('theme' === $kind) {
            global $wp_theme_directories;
            $roots=is_array( $wp_theme_directories )&&$wp_theme_directories?$wp_theme_directories:array(WP_CONTENT_DIR.'/themes');
        } else {
return array();
        }
        if (count( $roots )>8) {
return array();
        }
        $out=array();
        foreach ($roots as $root) {
            if (!is_string( $root )) {
return array();
            }
            $real=FS::root( $root );
            if (null === $real) {
return array();
            }
            foreach ($out as $prior) {
if ($prior===$real||strpos( $real,$prior.'/' )===0||strpos( $prior,$real.'/' )===0) {
return array();
            }
            }
            $out[]=$real;
        }
        return $out;
    }
    /**
     * Header.
     *
     * @param string $root Root.
     * @param string $id Id.
     * @param string $kind Kind.
     * @return array|null
     */
    private function header(string $root,string $id,string $kind): ?array
    {
        if ($this->headers>=self::HEADER_CAP||!$this->budget()) {
$this->complete=false;
return null;}
        $file='theme' === $kind?$id.'/style.css':$id;
        $path=FS::location( $root,$file );
$before=null === $path?null:FS::stat( $path );
        if (null === $before||FS::kind( $before )!=='file'||realpath( $path )!==$path||!is_readable( $path )) {
            $this->complete=false;
return null;
        }
        ++$this->headers;
        $fields=array('name'=>'theme' === $kind?'Theme Name':'Plugin Name','version'=>'Version','wp_min'=>'Requires at least','php_min'=>'Requires PHP','tested'=>'Tested up to');
        if ('plugin' === $kind) {
$fields['deps']='Requires Plugins';
        }
        // get_file_data reads at most 8 KiB; empty context avoids custom extra-header filters.
        $raw=get_file_data( $path,$fields,'' );
        if (!FS::same( $before,FS::stat( $path ) )||FS::location( $root,$file )!==$path||realpath( $path )!==$path) {
$this->complete=false;
return null;}
        if (!is_array( $raw )||!is_string( $raw['name']??null )||trim( $raw['name'] )==='') {
return null;
        }
        $row=array('kind'=>$kind,'id'=>$id,'name'=>self::display( $raw['name'],$id ),'version'=>self::version( $raw['version']??'' ),
            'wp_min'=>self::version( $raw['wp_min']??'' ),'php_min'=>self::version( $raw['php_min']??'' ),'tested'=>self::version( $raw['tested']??'' ),
            'state'=>'unknown','parent'=>'','format'=>'unknown','deps'=>array(),'deps_known'=>true,'issue'=>'none','update'=>'unknown',
            'preference'=>'unknown','new_version'=>'',);
        if ('plugin' === $kind) {
            $deps=$raw['deps']??'';
            if (!is_string( $deps )||strlen( $deps )>1024) {
$row['deps_known']=false;} elseif (trim( $deps )!=='') {
                foreach (explode( ',',$deps ) as $slug) {
                    $slug=trim( $slug );
                    if (count( $row['deps'] )>=32||!preg_match( '/\A[a-z0-9][a-z0-9-]{0,63}\z/D',$slug )) {
$row['deps_known']=false;
break;}
                    $row['deps'][]=$slug;
                }
                $row['deps']=array_values( array_unique( $row['deps'] ) );
            }
        }
        return $row;
    }
    /**
     * Read one installed plugin header, without executing it or walking its directory.
     *
     * @param string $id Id.
     * @param string $version Version.
     * @return array|null
     */
    public function installed_plugin_header(string $id,string $version): ?array
    {
        if (!FS::relative( $id )||substr( $id,-4 )!=='.php'||!self::stable( $version )) {
return null;
        }
        $roots=self::roots( 'plugin' );
        if (count( $roots )!==1) {
return null;
        }
        $row=$this->header( $roots[0],$id,'plugin' );
        return null !== $row&&$row['version']===$version&&$this->complete()?$row:null;
    }

    /**
     * Revalidate one metadata identity without traversing its directory.
     * Only the recorded header is read; no vendor code is loaded.
     *
     * @param array $row Row.
     * @return bool
     */
    public function verify_header(array $row): bool
    {
        $kind=$row['kind']??'';
$id=$row['id']??'';
        if ('plugin' !== $kind||!is_string( $id )||!FS::relative( $id )||!self::stable( $row['version']??null )||($row['state']??'')==='missing_reference') {
return false;
        }
        $matches=0;
        foreach (self::roots( 'plugin' ) as $root) {
            // Missing roots are not matches; a present but unsafe candidate is not verified.
            if (@lstat( $root.'/'.$id )===false) {
continue;
            }
            $fresh=$this->header( $root,$id,'plugin' );
            if (null === $fresh||$fresh['name']!==$row['name']||$fresh['version']!==$row['version']) {
return false;
            }
            ++$matches;
        }
        return 1 === $matches&&$this->complete();
    }
}
