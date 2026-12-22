<?php
namespace UIBMS\WPInternals\Admin;

if (!defined('ABSPATH')) exit;
require_once dirname(__DIR__).'/Support/RequestInput.php';
require_once dirname(__DIR__).'/Diagnostics/ComponentAccess.php';
require_once dirname(__DIR__).'/Inspector/InspectionController.php';
require_once dirname(__DIR__).'/Inspector/LocalInspectionWorker.php';
require_once dirname(__DIR__).'/Inspector/PortableInspectionWorker.php';
require_once dirname(__DIR__).'/Inspector/ProgressiveInspectionController.php';

use UIBMS\WPInternals\Diagnostics\ComponentAccess;
use UIBMS\WPInternals\Support\RequestInput;
use UIBMS\WPInternals\Support\InspectionPagination;
use UIBMS\WPInternals\Inspector\InspectionController;
use UIBMS\WPInternals\Inspector\InspectionTarget;
use UIBMS\WPInternals\Inspector\NativeInspectionJobStore;
use UIBMS\WPInternals\Inspector\LocalInspectionWorker;
use UIBMS\WPInternals\Inspector\PortableInspectionWorker;
use UIBMS\WPInternals\Inspector\ProgressiveInspectionController;
use UIBMS\WPInternals\Inspector\ProgressivePortableWorker;
use UIBMS\WPInternals\Inspector\NativeProgressiveStore;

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
        // Unsupported hosting fails closed before storage or source resolution.
        $worker=$profile==='portable'?new ProgressivePortableWorker():new LocalInspectionWorker();
        if(!$worker->available()){wp_send_json_error(array('code'=>'unavailable'),503);return;}
        global $wpdb;
        try{
            if($profile==='portable'){
                $generation=RequestInput::post('wpi_inspect_generation','0');$page=RequestInput::post('wpi_inspect_page','1');
                $size=RequestInput::post('wpi_inspect_size',(string)InspectionPagination::DEFAULT_SIZE);$filter=RequestInput::post('wpi_inspect_filter','all');
                foreach(array($generation,$page,$size) as $number)if(!is_string($number)||!preg_match('/\A[0-9]{1,14}\z/D',$number)||((string)(int)$number!==$number))throw new \RuntimeException('Invalid number');
                if(!is_string($filter))throw new \RuntimeException('Invalid filter');
                $controller=new ProgressiveInspectionController(new NativeProgressiveStore($wpdb),$worker,array(InspectionTarget::class,'resolve'));
                $result=$controller->dispatch((int)get_current_user_id(),(int)get_current_blog_id(),$op,$file,$version,$token,(int)$generation,$filter,(int)$page,(int)$size);
            }else{
                $controller=new InspectionController(new NativeInspectionJobStore($wpdb),$worker,array(InspectionTarget::class,'resolve'));
                $result=$controller->dispatch((int)get_current_user_id(),(int)get_current_blog_id(),$op,$file,$version,$profile,$token);
            }
        }catch(\Throwable $e){$result=array('code'=>'restricted');}
        $code=$result['code'];
        // The random lease token is server-created, so subsequent nonces must be issued here.
        if(($code==='ready'||($profile==='portable'&&$code==='incomplete'))&&is_string($result['job']['token']??null)){
            $jobToken=$result['job']['token'];
            foreach($profile==='portable'?array('advance','status','cancel','page'):array('advance','status','cancel') as $next)
                $result['nonces'][$next]=wp_create_nonce(self::nonce($next,$file,$version,$profile,$jobToken));
        }
        if(in_array($code,array('ready','complete','incomplete','cancelled','preparing','running'),true)){wp_send_json_success($result);return;}
        $status=$code==='busy'?409:($code==='unavailable'?503:($code==='expired'?410:($code==='stale'?409:($code==='failed'?422:403))));
        wp_send_json_error($result,$status);
    }
}
