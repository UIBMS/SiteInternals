<?php

namespace UIBMS\WPInternals\Admin;

if (!defined('ABSPATH')) {
    exit;
}
require_once __DIR__.'/DateDisplay.php';
require_once dirname(__DIR__).'/Support/RequestInput.php';
use UIBMS\WPInternals\Support\RequestInput;


final class Menu
{
    const CAPABILITY = 'manage_options';
    const SLUG = 'wp-internals';
    const VERSION = '0.0.79';

    public static function register($pluginFile)
    {
        if (!current_user_can(self::CAPABILITY)) {
            return;
        }

        $screen = add_menu_page(
            __('Site Internals by UIBMS', 'site-internals'),
            __('Site Internals', 'site-internals'),
            self::CAPABILITY,
            self::SLUG,
            array(self::class, 'render'),
            'dashicons-chart-area'
        );

        if (!is_string($screen) || $screen === '') {
            return;
        }

        // Use the native screen lifecycle, never a global admin-ajax bootstrap.
        add_action('load-'.$screen, static function () {
            if ((RequestInput::server('HTTP_X_WPI_DATABASE_OBSERVATION',''))==='1') {
                require_once __DIR__.'/DatabaseTaskManager.php';
                DatabaseTaskManager::handle();
                return;
            }
            if ((RequestInput::server('HTTP_X_WPI_PHP_REPORT',''))==='1') {
                require_once __DIR__.'/PhpPerformance.php';
                PhpPerformance::handleReport();
                return;
            }
            if ((RequestInput::server('HTTP_X_WPI_PHP_SAMPLE',''))==='1') {
                require_once __DIR__.'/PhpPerformance.php';
                PhpPerformance::handleSample();
                return;
            }
            if ((RequestInput::server('HTTP_X_WPI_NAVIGATION',''))!=='1') return;
            require_once __DIR__.'/Navigation.php';
            Navigation::serve(array(self::class,'render'));
        });

        add_action('admin_enqueue_scripts', static function ($hookSuffix) use ($screen, $pluginFile) {
            if ($hookSuffix !== $screen || !current_user_can(self::CAPABILITY)) {
                return;
            }

            wp_enqueue_style(
                'wp-internals-uibms',
                plugins_url('assets/css/uibms.scoped.min.css', $pluginFile),
                array(),
                '05aafa60b114'
            );
            wp_enqueue_style(
                'wp-internals-custom',
                plugins_url('assets/css/uibms-custom.css', $pluginFile),
                array('wp-internals-uibms'),
                self::VERSION
            );
            wp_enqueue_style(
                'wp-internals-admin',
                plugins_url('assets/css/admin.css', $pluginFile),
                array('wp-internals-custom'),
                self::VERSION
            );
            wp_enqueue_script('wp-internals-navigation',plugins_url('assets/js/navigation.js',$pluginFile),array(),self::VERSION,true);
            // Native media requires its admin templates in the persistent document.
            // Limit to this plugin screen and users who can use the optimizer/media.
            if (current_user_can('view_site_health_checks') && !is_multisite()) {
                $deps=array('wp-internals-navigation');
                if (current_user_can('upload_files')) {wp_enqueue_media();$deps[]='media-views';}
                if ((RequestInput::get('wpi_view',''))==='optimization' && RequestInput::get('wpi_opt_section','core')==='resources') {
                    wp_enqueue_script('wp-internals-optimization',plugins_url('assets/js/optimization-selectors.js',$pluginFile),$deps,self::VERSION,true);
                }
                wp_localize_script('wp-internals-navigation','wpiOptUI',array(
                    'contentRoot'=>content_url('/'),'selectResource'=>__('Select resource','site-internals'),'selectFont'=>__('Select font','site-internals'),'noImage'=>__('No image selected','site-internals'),
                    'working'=>__('Working…','site-internals'),'failed'=>__('Request failed. Review the current selection before retrying.','site-internals'),
                    'wait'=>__('Wait for the current request to finish.','site-internals'),'selectPage'=>__('Select a page','site-internals'),
                    'results'=>__('Select from the matching items.','site-internals'),'none'=>__('No matching eligible resources found.','site-internals'),
                    'findFirst'=>__('Find page resources first','site-internals'),'assetsReady'=>__('Detected candidates are available in the origin and stylesheet selectors.','site-internals'),
                    'mediaUnavailable'=>__('Media Library unavailable. Enter a reviewed exact image URL.','site-internals'),'selectImage'=>__('Select an image','site-internals'),
                    'useImage'=>__('Use image','site-internals'),'fullSize'=>__('Full size','site-internals'),'ineligible'=>__('This resource is not eligible. Choose a local supported file.','site-internals'),
                    'uploaded'=>__('Font uploaded and selected. Enable its switch to apply the optimization.','site-internals')
                ));
                if ((RequestInput::get('wpi_view',''))==='optimization' && RequestInput::get('wpi_opt_section','core')!=='resources') {
                    wp_enqueue_script('wp-internals-optimization-policies',plugins_url('assets/js/optimization-policies.js',$pluginFile),array('wp-internals-navigation'),self::VERSION,true);
                }
                wp_localize_script('wp-internals-navigation','wpiOptSaveUI',array(
                    'ready'=>__('Changes to enabled rules save automatically. Selections for off rules are temporary.','site-internals'),
                    'active'=>__('Active','site-internals'),'disabled'=>__('Disabled','site-internals'),'configuration'=>__('Configuration required','site-internals'),'notSaved'=>__('Not saved','site-internals'),
                    'saving'=>__('Saving…','site-internals'),'saved'=>__('Saved. Clear affected page caches manually if needed.','site-internals'),
                    'page'=>__('Not saved: select an eligible published page.','site-internals'),'resource'=>__('Not saved: finish selecting the exact resource or asset.','site-internals'),
                    'invalid'=>__('Not saved: check the selected values and exact asset handles.','site-internals'),'review'=>__('Not saved: select an eligible page and make sure emergency bypass is off.','site-internals'),
                    'stale'=>__('Not saved: settings changed elsewhere. Reload before editing.','site-internals'),
                    'failed'=>__('Save could not be confirmed. Reload to review the saved settings; no automatic retry.','site-internals'),
                    'reload'=>__('Reload settings','site-internals'),'wait'=>__('Wait for the current operation to finish.','site-internals')
                ));
                wp_localize_script('wp-internals-navigation','wpiPolicyUI',array(
                    'working'=>__('Working…','site-internals'),'failed'=>__('Request failed. Review current selections.','site-internals'),
                    'selectPage'=>__('Select a page','site-internals'),'results'=>__('Review the matching candidates.','site-internals'),
                    'none'=>__('No matching pages.','site-internals'),'findFirst'=>__('Find page assets first','site-internals'),'selectAsset'=>__('Select a candidate','site-internals')
                ));
            }
            if ((RequestInput::get('wpi_view',''))==='frontend' && current_user_can('view_site_health_checks') && (!is_multisite() || is_super_admin())) {
                wp_enqueue_script('wp-internals-frontend-inventory',plugins_url('assets/js/frontend-inventory.js',$pluginFile),array('wp-internals-navigation'),self::VERSION,true);
            }
            if ((RequestInput::get('wpi_view',''))==='core') {
                wp_enqueue_script('wp-internals-core-scan',plugins_url('assets/js/core-scan.js',$pluginFile),array('wp-internals-navigation'),self::VERSION,true);
            }
            if ((RequestInput::get('wpi_view',''))==='components'&&(RequestInput::get('wpi_category',''))==='components.vulnerabilities') {
                wp_enqueue_script('wp-internals-component-advisory',plugins_url('assets/js/component-advisory.js',$pluginFile),array('wp-internals-navigation'),self::VERSION,true);
            }
            if ((RequestInput::get('wpi_view',''))==='database' && current_user_can('view_site_health_checks') && (!is_multisite() || is_super_admin())) {
                wp_enqueue_script('wp-internals-database-performance',plugins_url('assets/js/database-performance.js',$pluginFile),array('wp-internals-navigation'),self::VERSION,true);
            }
            if ((RequestInput::get('wpi_view',''))==='runtime' && current_user_can('view_site_health_checks') && (!is_multisite() || is_super_admin())) {
                wp_enqueue_script('wp-internals-php-performance', plugins_url('assets/js/php-performance.js',$pluginFile), array('wp-internals-navigation'),self::VERSION,true);
            }
            if ((RequestInput::get('wpi_view',''))==='infrastructure' && current_user_can('view_site_health_checks') && (!is_multisite() || is_super_admin())) {
                wp_enqueue_script('wp-internals-infrastructure', plugins_url('assets/js/infrastructure.js',$pluginFile), array('wp-internals-navigation'),self::VERSION,true);
            }
        });
    }

    public static function render()
    {
        if (!current_user_can(self::CAPABILITY)) {
            wp_die(esc_html__('You are not allowed to view Site Internals.', 'site-internals'), '', array('response' => 403));
            return;
        }

        require_once __DIR__ . '/Dashboard.php';
        if (in_array(RequestInput::get('wpi_view',''),array('infrastructure','settings','automation','components','frontend','optimization'),true) || ((RequestInput::get('wpi_view',''))==='findings' && (RequestInput::get('wpi_tab',''))==='history')) {
            Dashboard::render();
            return;
        }
        require_once dirname(__DIR__) . '/Diagnostics/Service.php';
        $view=\UIBMS\WPInternals\Diagnostics\Service::read();
        if ((RequestInput::get('wpi_view',''))==='core') {
            require_once dirname(__DIR__).'/Diagnostics/CoreWorkflow.php';
            $detail=RequestInput::get('wpi_detail',''); $history=RequestInput::get('wpi_history','');
            $view['core_audit']=\UIBMS\WPInternals\Diagnostics\CoreWorkflow::read(is_string($detail)?$detail:'',is_string($history)?$history:'');
        }
        Dashboard::render($view);
    }

    public static function handleRun()
    {
        if (!current_user_can(self::CAPABILITY)) {
            wp_die(esc_html__('You are not allowed to run diagnostics.', 'site-internals'), '', array('response' => 403));
            return;
        }
        if ((RequestInput::server('REQUEST_METHOD','')) !== 'POST') {
            wp_die(esc_html__('A POST request is required.', 'site-internals'), '', array('response' => 405));
            return;
        }
        $group = RequestInput::post('wpi_group','runtime');
        if (!is_string($group) || !in_array($group, array('runtime', 'core', 'integrity', 'database', 'php', 'health_local', 'health_rest', 'health_loopback', 'health_dotorg','core_audit_quick','core_audit_custom','core_audit_deep','core_audit_continue','core_audit_cancel','core_audit_refresh','core_audit_provider_probe','core_audit_cron_test_start','core_audit_cron_test_cancel','core_audit_function_tests','core_audit_cache_test','core_audit_media_test','components.plugins','components.special','components.themes','components.requirements','components.dependencies','components.updates','components.files','components.ownership'), true)) {
            wp_die(esc_html__('Unknown diagnostic group.', 'site-internals'), '', array('response' => 400));
            return;
        }
        if (!RequestInput::checkPostNonce(strpos($group,'components.')===0?'wpi_run_components_'.$group:'wpi_run_diagnostics','wpi_nonce')) return;
        require_once dirname(__DIR__) . '/Diagnostics/Service.php';
        $choice=RequestInput::post('wpi_choice','');$scanId=RequestInput::post('wpi_scan_id','');
        if (!is_string($choice)||!is_string($scanId)) { wp_die(esc_html__('Invalid diagnostic selection.','site-internals'),'',array('response'=>400));return; }
        $async=(RequestInput::post('wpi_async',''))==='1';
        if ($async&&$group!=='core_audit_continue') { wp_die(esc_html__('Unsupported asynchronous action.','site-internals'),'',array('response'=>400));return; }
        $outcome = \UIBMS\WPInternals\Diagnostics\Service::run($group,$choice,$scanId);
        if ($async) {
            require_once __DIR__.'/CoreAuditView.php';
            $state=\UIBMS\WPInternals\Diagnostics\CoreWorkflow::read();
            $session=$state['session']??null;
            if ($outcome!=='saved'||!is_array($session)||($session['scan_id']??null)!==$scanId) { wp_send_json_error(array('outcome'=>$outcome,'reason'=>\UIBMS\WPInternals\Diagnostics\CoreWorkflow::reason()),409);return; }
            wp_send_json_success(array('session'=>$session,'date_labels'=>array('started_at'=>DateDisplay::format($session['started_at']??null),'updated_at'=>DateDisplay::format($session['updated_at']??null)),'phase_label'=>CoreAuditView::phase($session['phase']),'active'=>\UIBMS\WPInternals\Diagnostics\CoreWorkflow::active($session),'wait_seconds'=>\UIBMS\WPInternals\Diagnostics\CoreWorkflow::continuationDelay($session)));return;
        }
        // Internal allowlisted codes only, not request-controlled redirect destinations.
        if (!in_array($outcome, array('saved', 'busy', 'restricted'), true)) {
            $outcome = 'restricted';
        }
        $view = strpos($group, 'health_') === 0 ? 'health' : ($group === 'integrity' || strpos($group,'core_audit_')===0 ? 'core' : ($group === 'php' ? 'runtime' : $group));
        if(strpos($group,'components.')===0)$view='components';
        $category=$group==='core_audit_provider_probe'?'&wpi_category=core.audit_vulnerabilities':'';
        if(in_array($group,array('core_audit_custom','core_audit_continue','core_audit_cancel'),true)&&in_array($choice,\UIBMS\WPInternals\Diagnostics\CoreAudit::CATEGORIES,true))$category='&wpi_category='.rawurlencode($choice);
        if($group==='core_audit_refresh')$category='&wpi_category=core.audit_version';
        if(in_array($group,array('core_audit_cron_test_start','core_audit_cron_test_cancel'),true))$category='&wpi_category=core.audit_cron&wpi_detail=cron';
        if(in_array($group,array('core_audit_function_tests','core_audit_cache_test','core_audit_media_test'),true))$category='&wpi_category=core.audit_functionality&wpi_detail=functions';
        if(strpos($group,'components.')===0)$category='&wpi_category='.rawurlencode($group);
        $extra='';
        if(strpos($group,'core_audit_')===0){
            if($outcome==='restricted')$extra.='&wpi_reason='.\UIBMS\WPInternals\Diagnostics\CoreWorkflow::reason();
            if($outcome==='saved'&&$group==='core_audit_quick')$extra.='&wpi_quick=1';
            $token=RequestInput::post('wpi_auto_token','');
            if($outcome==='saved'&&in_array($group,array('core_audit_deep','core_audit_custom'),true)&&is_string($token)&&preg_match('/\A[a-f0-9]{32}\z/D',$token)){
                $state=\UIBMS\WPInternals\Diagnostics\CoreWorkflow::read();
                $session=$state['session']??null;
                if(\UIBMS\WPInternals\Diagnostics\CoreWorkflow::active($session))$extra.='&wpi_autostart='.$token.'&wpi_auto_scan='.$session['scan_id'];
            }
        }
        require_once __DIR__.'/Navigation.php';
        Navigation::complete(admin_url('admin.php?page=wp-internals&wpi_view=' . $view . '&wpi_run=' . $outcome . $category . $extra));
    }
}
