<?php
namespace UIBMS\WPInternals\Admin;

if (!defined('ABSPATH')) exit;
require_once dirname(__DIR__).'/Support/RequestInput.php';
require_once dirname(__DIR__).'/Diagnostics/ComponentAccess.php';
require_once dirname(__DIR__).'/Inspector/InspectionController.php';

use UIBMS\WPInternals\Diagnostics\ComponentAccess;
use UIBMS\WPInternals\Support\RequestInput;
use UIBMS\WPInternals\Inspector\InspectionController;
use UIBMS\WPInternals\Inspector\InspectionTarget;
use UIBMS\WPInternals\Inspector\NativeInspectionJobStore;
use UIBMS\WPInternals\Inspector\UnavailableWorker;

/** Separate JSON endpoint; no maintenance mutation, page redesign or UI injection. */
final class PluginInspection
{
    public static function nonce(string $op,string $file,string $version,string $profile,string $token=''): string
    {return 'wpi_plugin_inspect_'.hash('sha256',implode("\n",array($op,$file,$version,$profile,$token)));}

    public static function handle(): void
    {
        nocache_headers();
        if(!ComponentAccess::allowed('components.plugins')||is_multisite()||get_current_user_id()<1){
            wp_send_json_error(array('code'=>'restricted'),403);return;
        }
        if(RequestInput::server('REQUEST_METHOD','')!=='POST'){
            wp_send_json_error(array('code'=>'method'),405);return;
        }
        $op=RequestInput::post('wpi_inspect_operation','');
        $file=RequestInput::post('wpi_plugin_file','');
        $version=RequestInput::post('wpi_plugin_version','');
        $profile=RequestInput::post('wpi_inspect_profile','');
        $token=RequestInput::post('wpi_inspect_token','');
        $nonce=RequestInput::post('wpi_inspect_nonce','');
        foreach(array($op,$file,$version,$profile,$token,$nonce) as $value){
            if(!is_string($value)){wp_send_json_error(array('code'=>'invalid'),400);return;}
        }
        if(!InspectionController::validRequest($op,$file,$version,$profile,$token)){
            wp_send_json_error(array('code'=>'invalid'),400);return;
        }
        // Verify the exact operation, plugin, version, profile and token using POST only.
        if($nonce===''||!wp_verify_nonce($nonce,self::nonce($op,$file,$version,$profile,$token))){
            wp_send_json_error(array('code'=>'nonce'),403);return;
        }
        // PCI-03 intentionally ships no executable engine. Do not initialize
        // the database, read plugin files or permit an unverified host fallback.
        $worker=new UnavailableWorker();
        if(!$worker->available()){wp_send_json_error(array('code'=>'unavailable'),503);return;}
        global $wpdb;
        try{
            $controller=new InspectionController(new NativeInspectionJobStore($wpdb),$worker,array(InspectionTarget::class,'resolve'));
            $result=$controller->dispatch((int)get_current_user_id(),(int)get_current_blog_id(),$op,$file,$version,$profile,$token);
        }catch(\Throwable $e){$result=array('code'=>'restricted');}
        $code=$result['code'];
        if(in_array($code,array('ready','complete','incomplete','cancelled','preparing','running'),true)){wp_send_json_success($result);return;}
        $status=$code==='busy'?409:($code==='unavailable'?503:($code==='expired'?410:($code==='stale'?409:($code==='failed'?422:403))));
        wp_send_json_error($result,$status);
    }
}
