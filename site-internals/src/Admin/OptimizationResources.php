<?php
namespace UIBMS\WPInternals\Admin;
if (!defined('ABSPATH')) exit;
require_once dirname(__DIR__).'/Optimization/Settings.php';
require_once dirname(__DIR__).'/Optimization/Scope.php';
require_once dirname(__DIR__).'/Support/RequestInput.php';
use UIBMS\WPInternals\Optimization\Settings;
use UIBMS\WPInternals\Support\RequestInput;

/** Explicit admin-only resource discovery and narrowly scoped native font upload. */
final class OptimizationResources
{
    public static function permitted(): bool
    {
        return current_user_can('manage_options')&&current_user_can('view_site_health_checks')&&!is_multisite();
    }

    public static function pages(string $search=''): array
    {
        $posts=get_posts(array('post_type'=>\UIBMS\WPInternals\Optimization\Scope::types(),'post_status'=>'publish','has_password'=>false,'numberposts'=>50,
            's'=>$search,'orderby'=>'title','order'=>'ASC','no_found_rows'=>true,'update_post_meta_cache'=>false,'update_post_term_cache'=>false));
        $rows=array();
        foreach ($posts as $post) if (Settings::page((int)$post->ID)!==null) $rows[]=array('value'=>(string)$post->ID,'label'=>($post->post_title?:sprintf(__('Content %d','site-internals'),$post->ID)).' — '.get_post_type_object($post->post_type)->labels->singular_name);
        return $rows;
    }

    private static function font(array &$rows,$url,string $label): void
    {
        if (!is_string($url)||count($rows)>=80) return;
        $url=Settings::resource('co15',$url);
        if ($url!==null) $rows[$url]=array('value'=>$url,'label'=>$label!==''?$label:basename($url));
    }

    private static function fonts(): array
    {
        $rows=array();
        $attachments=get_posts(array('post_type'=>'attachment','post_status'=>'inherit','post_mime_type'=>array('font/woff','font/woff2','application/font-woff','application/font-woff2','application/x-font-woff'),
            'numberposts'=>50,'orderby'=>'ID','order'=>'DESC','no_found_rows'=>true,'update_post_term_cache'=>false));
        foreach ($attachments as $post) self::font($rows,wp_get_attachment_url($post->ID),$post->post_title);
        // WordPress Font Library face records; no filesystem traversal or external font request.
        if (post_type_exists('wp_font_face')) {
            $faces=get_posts(array('post_type'=>'wp_font_face','post_status'=>'publish','numberposts'=>50,'orderby'=>'ID','order'=>'DESC','no_found_rows'=>true,'update_post_meta_cache'=>false,'update_post_term_cache'=>false));
            foreach ($faces as $face) {
                if (strlen($face->post_content)>16384) continue;
                $data=json_decode($face->post_content,true,8);
                if (!is_array($data)) continue;
                $sources=$data['src']??array();
                if (is_string($sources)) $sources=array($sources);
                if (!is_array($sources)||count($sources)>16) continue;
                foreach ($sources as $url) self::font($rows,$url,$face->post_title);
            }
        }
        return array_values($rows);
    }

    public static function handle(): void
    {
        if (!self::permitted()) {wp_send_json_error(array('message'=>__('Access restricted.','site-internals')),403);return;}
        if (!RequestInput::checkPostNonce('wpi_opt_resources','wpi_opt_resource_nonce')) return;
        $kind=RequestInput::post('kind','');
        if ($kind==='pages') {
            $search=RequestInput::post('search','');
            if (!is_string($search)||strlen($search)>100) {wp_send_json_error(array(),400);return;}
            wp_send_json_success(self::pages($search));
        } elseif ($kind==='fonts') {
            wp_send_json_success(self::fonts());
        } elseif ($kind==='assets'||$kind==='policy_assets') {
            $id=RequestInput::post('page','');
            if ($id!=='home'&&(!is_string($id)||!preg_match('/\A[1-9][0-9]{0,9}\z/D',$id)||Settings::page((int)$id)===null)) {wp_send_json_error(array(),400);return;}
            require_once dirname(__DIR__).'/Diagnostics/Frontend.php';
            $result=\UIBMS\WPInternals\Diagnostics\Frontend::inspect($id,true);
            if (!empty($result['error'])) {wp_send_json_error(array('message'=>__('Page assets could not be inspected. Use Frontend Diagnostics or enter a reviewed exact value.','site-internals')),400);return;}
            if ($kind==='policy_assets') {
                require_once dirname(__DIR__).'/Optimization/PolicySettings.php';
                require_once dirname(__DIR__).'/Optimization/PolicyRuntime.php';
                $candidates=array('script'=>array(),'style'=>array());$inventory=array();
                foreach ($result['rows'] as $row) {
                    $url=$row['candidate']??'';$handle=$row['handle']??'';
                    $index=null;
                    if (in_array($row['kind'],array('stylesheet','script'),true)&&count($inventory)<160) {
                        $index=count($inventory);$identity=$row['identity']??array();
                        $name=basename($row['label']??'');$identifier=is_string($handle)?$handle:'';
                        if ($row['source']==='inline') {
                            $title=$identity['title']??__('Inline asset','site-internals');
                            $signature=$identity['signature']??'';
                            $name=$title.' — '.($identifier!==''?$identifier:($signature!==''?$signature:sprintf(__('Block %d','site-internals'),$index+1)));
                        } elseif ($name==='') {
                            $name=$identifier!==''?$identifier:($row['kind']==='script'?__('Unidentified script','site-internals'):__('Unidentified stylesheet','site-internals'));
                        } elseif ($row['source']==='local'&&preg_match('/\A[a-f0-9]{16,}\.(?:js|css)\z/iD',$name)) {
                            $name=($identifier!==''?$identifier:__('Hashed asset (origin unverified)','site-internals')).' — '.$name;
                        }
                        $inventory[]=array('name'=>$name,'identifier'=>$identifier,'signature'=>$identity['signature']??'','fingerprint'=>$identity['fingerprint']??'','source'=>$row['source'],'kind'=>$row['kind'],'bytes'=>$row['bytes']??null,'mode'=>$row['mode']??'','value'=>'');
                    }
                    if (!is_string($url)||!is_string($handle)||!in_array($row['source'],array('theme','plugin'),true)) continue;
                    $style=$row['kind']==='stylesheet';$suffix=$style?'-css':'-js';
                    if (substr($handle,-strlen($suffix))!==$suffix) continue;
                    $handle=substr($handle,0,-strlen($suffix));
                    // Native version query only. Drop the query for matching the registered source, never arbitrary arguments.
                    $parts=wp_parse_url($url);
                    if (!is_array($parts)||isset($parts['fragment'])||(isset($parts['query'])&&!preg_match('/\Aver=[A-Za-z0-9._-]{1,64}\z/D',$parts['query']))) continue;
                    $url=explode('?',$url,2)[0];
                    $value=\UIBMS\WPInternals\Optimization\PolicySettings::validateAsset($style?'unload_css':'unload_js',$handle.'|'.$url);
                    if ($value!==null) {if ($index!==null) {$inventory[$index]['value']=$value;$inventory[$index]['minified']=\UIBMS\WPInternals\Optimization\PolicyRuntime::minified($url,$style?'css':'js')!==null;}$candidates[$style?'style':'script'][$value]=array('value'=>$value,'label'=>basename($url).' — '.$row['source'].' · '.($row['mode']?:__('default loading','site-internals')));}
                }
                wp_send_json_success(array_map('array_values',$candidates)+array('inventory'=>$inventory));
            }
            $rows=array('origins'=>array(),'styles'=>array());
            foreach ($result['rows'] as $row) {
                $url=$row['candidate']??'';
                if (!is_string($url)) continue;
                if ($row['source']==='external') {
                    $origin=Settings::resource('co12',$url);
                    if ($origin!==null) $rows['origins'][$origin]=$origin;
                } elseif ($row['kind']==='stylesheet') {
                    $style=Settings::resource('co16',$url);
                    if ($style!==null) $rows['styles'][$style]=$style;
                }
            }
            wp_send_json_success(array_map('array_values',$rows));
        } elseif ($kind==='upload_font') {
            self::upload();
        } else wp_send_json_error(array(),400);
    }

    private static function upload(): void
    {
        if (!current_user_can('upload_files')) {wp_send_json_error(array('message'=>__('You cannot upload files.','site-internals')),403);return;}
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Validate native PHP upload metadata and actual temporary file before passing the fixed field to the WordPress upload API.
        $file=$_FILES['wpi_font']??null;
        $error=array('message'=>__('Upload rejected. Select a valid WOFF or WOFF2 font up to 5 MB that WordPress accepts.','site-internals'));
        if (!is_array($file)||($file['error']??null)!==UPLOAD_ERR_OK||!is_string($file['tmp_name']??null)||!is_string($file['name']??null)||!is_int($file['size']??null)||$file['size']<44||$file['size']>5*1024*1024||!is_uploaded_file($file['tmp_name'])) {wp_send_json_error($error,400);return;}
        $name=sanitize_file_name($file['name']);
        $ext=strtolower(pathinfo($name,PATHINFO_EXTENSION));
        if (!in_array($ext,array('woff','woff2'),true)||!preg_match('/\A[A-Za-z0-9][A-Za-z0-9_-]{0,180}\.(?:woff|woff2)\z/iD',$name)||filesize($file['tmp_name'])!==$file['size']) {wp_send_json_error($error,400);return;}
        // Bounded binary header read of a verified PHP upload temporary file only.
        $header=file_get_contents($file['tmp_name'],false,null,0,12);
        $length=is_string($header)&&strlen($header)===12?unpack('Nlength',substr($header,8,4)):array();
        if (!is_string($header)||substr($header,0,4)!==($ext==='woff2'?'wOF2':'wOFF')||($length['length']??0)!==$file['size']) {wp_send_json_error($error,400);return;}
        require_once ABSPATH.'wp-admin/includes/file.php';
        require_once ABSPATH.'wp-admin/includes/media.php';
        require_once ABSPATH.'wp-admin/includes/image.php';
        $mimes=PHP_VERSION_ID>=80112?array('woff'=>'font/woff','woff2'=>'font/woff2'):array('woff'=>'application/font-woff','woff2'=>'application/font-woff2');
        $verified=wp_check_filetype_and_ext($file['tmp_name'],$name,$mimes);
        if (($verified['ext']??null)!==$ext||($verified['type']??null)!==$mimes[$ext]) {wp_send_json_error($error,400);return;}
        $directory=wp_upload_dir(null,false);
        if (!empty($directory['error'])||!is_string($directory['url']??null)||Settings::resource('co15',trailingslashit($directory['url']).$name)===null) {wp_send_json_error($error,400);return;}
        // Only this native attachment upload receives an explicit font MIME allowlist. No global upload filter.
        $id=media_handle_upload('wpi_font',0,array(),array('test_form'=>false,'mimes'=>$mimes));
        if (is_wp_error($id)) {wp_send_json_error($error,400);return;}
        $url=Settings::resource('co15',(string)wp_get_attachment_url($id));
        if ($url===null) {wp_send_json_error(array('message'=>__('Font uploaded to Media Library, but its URL is not eligible for optimization. No rule was saved.','site-internals')),400);return;}
        wp_send_json_success(array('value'=>$url,'label'=>get_the_title($id)));
    }
}
