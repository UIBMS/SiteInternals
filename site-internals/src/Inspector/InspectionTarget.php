<?php
namespace UIBMS\WPInternals\Inspector;

if (!defined('ABSPATH')) exit;
require_once dirname(__DIR__).'/Diagnostics/LocalFilesystem.php';
use UIBMS\WPInternals\Diagnostics\LocalFilesystem as FS;

/** Exact native regular-plugin header identity; not a source scanner. */
final class InspectionTarget
{
    public static function valid(string $file, string $version): bool
    {
        return FS::relative($file)&&substr($file,-4)==='.php'&&substr_count($file,'/')<=1
            &&strlen($version)<=200&&$version!==''&&preg_match('/\A[^\x00-\x1f\x7f]+\z/uD',$version)===1;
    }

    /** Only the exact native main-file candidate, no unbounded inventory walk. */
    public static function resolve(string $file,string $version): ?array
    {
        if(!self::valid($file,$version)||validate_file($file)!==0)return null;
        $root=FS::root(WP_PLUGIN_DIR);
        if($root===null)return null;
        $path=FS::location($root,$file);
        $before=$path===null?null:FS::stat($path);
        if($before===null||FS::kind($before)!=='file'||realpath($path)!==$path||!is_readable($path))return null;
        // Native header is bounded to 8 KiB; no extra-header filters.
        $header=get_file_data($path,array('name'=>'Plugin Name','version'=>'Version','requires_php'=>'Requires PHP','requires_wp'=>'Requires at least'),'');
        if(!FS::same($before,FS::stat($path))||FS::location($root,$file)!==$path||realpath($path)!==$path||
            !is_string($header['name']??null)||trim($header['name'])===''||($header['version']??null)!==$version)return null;
        // A root single-file plugin is never interpreted as the entire plugin directory.
        $single=strpos($file,'/')===false;
        $scope=$single?$path:dirname($path);
        if(!$single&&FS::root($scope)!==$scope)return null;
        // Metadata checks are not a race-proof snapshot; the isolated worker
        // must independently bind the exact header/identity and reject ambiguous scopes.
        return array('file'=>$file,'version'=>$version,'root'=>$root,'main'=>$path,'scope'=>$scope,'single'=>$single,
            'requires_php'=>is_string($header['requires_php']??null)?$header['requires_php']:'',
            'requires_wp'=>is_string($header['requires_wp']??null)?$header['requires_wp']:'');
    }
}
