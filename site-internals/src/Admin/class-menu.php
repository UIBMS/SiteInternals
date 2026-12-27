<?php
/**
 * Menu definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

if (!defined( 'ABSPATH' )) {
    exit;
}
require_once __DIR__.'/class-datedisplay.php';
require_once dirname( __DIR__ ).'/Support/class-requestinput.php';
use UIBMS\WPInternals\Support\RequestInput;


/**
 * Menu class.
 */
final class Menu
{
    const CAPABILITY = 'manage_options';
    const SLUG = 'wp-internals';
    const VERSION = '0.0.171';

    /**
     * Register.
     *
     * @param mixed $plugin_file Plugin file.
     */
    public static function register($plugin_file)
    {
        if (!current_user_can( 'manage_options' )) {
            return;
        }

        $screen = add_menu_page(
            __( 'Site Internals by UIBMS', 'site-internals' ),
            __( 'Site Internals', 'site-internals' ),
            'manage_options',
            self::SLUG,
            array(self::class, 'render'),
            'dashicons-chart-area'
        );

        if (!is_string( $screen ) || '' === $screen) {
            return;
        }

        // Use the native screen lifecycle, never a global admin-ajax bootstrap.
        add_action(
            'load-'.$screen,
            static function () {
            if ((RequestInput::server( 'HTTP_X_WPI_DATABASE_OBSERVATION','' ))==='1') {
                require_once __DIR__.'/class-databasetaskmanager.php';
                DatabaseTaskManager::handle();
                return;
            }
            if ((RequestInput::server( 'HTTP_X_WPI_PHP_REPORT','' ))==='1') {
                require_once __DIR__.'/class-phpperformance.php';
                PhpPerformance::handle_report();
                return;
            }
            if ((RequestInput::server( 'HTTP_X_WPI_PHP_SAMPLE','' ))==='1') {
                require_once __DIR__.'/class-phpperformance.php';
                PhpPerformance::handle_sample();
                return;
            }
            if ((RequestInput::server( 'HTTP_X_WPI_NAVIGATION','' ))!=='1') {
            return;
            }
            require_once __DIR__.'/class-navigation.php';
            Navigation::serve( array(self::class,'render') );
            }
        );

        add_action(
            'admin_enqueue_scripts',
            static function ($hook_suffix) use ($screen, $plugin_file) {
            if ($hook_suffix !== $screen || !current_user_can( 'manage_options' )) {
                return;
            }

            wp_enqueue_style(
                'wp-internals-uibms',
                plugins_url( 'assets/css/uibms.scoped.min.css', $plugin_file ),
                array(),
                '05aafa60b114'
            );
            wp_enqueue_style(
                'wp-internals-custom',
                plugins_url( 'assets/css/uibms-custom.css', $plugin_file ),
                array('wp-internals-uibms'),
                self::VERSION
            );
            wp_enqueue_style(
                'wp-internals-admin',
                plugins_url( 'assets/css/admin.css', $plugin_file ),
                array('wp-internals-custom'),
                self::VERSION
            );
            wp_enqueue_style( 'wp-internals-quality-grade',plugins_url( 'assets/css/quality-grade.css',$plugin_file ),array('wp-internals-admin'),self::VERSION );
            wp_enqueue_style( 'wp-internals-plugins-redesign',plugins_url( 'assets/css/plugins-redesign.css',$plugin_file ),array('wp-internals-quality-grade'),self::VERSION );
            wp_enqueue_style( 'wp-internals-security-redesign',plugins_url( 'assets/css/security-redesign.css',$plugin_file ),array('wp-internals-plugins-redesign'),self::VERSION );
            wp_enqueue_style( 'wp-internals-optimization-redesign',plugins_url( 'assets/css/optimization-redesign.css',$plugin_file ),array('wp-internals-security-redesign'),self::VERSION );
            wp_enqueue_script( 'wp-internals-navigation',plugins_url( 'assets/js/navigation.js',$plugin_file ),array(),self::VERSION,true );
            wp_enqueue_script( 'wp-internals-plugins-page',plugins_url( 'assets/js/plugins-page.js',$plugin_file ),array('wp-internals-navigation'),self::VERSION,true );
            wp_enqueue_script( 'wp-internals-security-page',plugins_url( 'assets/js/security-page.js',$plugin_file ),array('wp-internals-navigation'),self::VERSION,true );
            wp_enqueue_script( 'wp-internals-optimization-page',plugins_url( 'assets/js/optimization-page.js',$plugin_file ),array('wp-internals-navigation'),self::VERSION,true );
            if (current_user_can( 'activate_plugins' )&&!is_multisite()) {
                require_once __DIR__.'/class-plugininspectionview.php';
                wp_enqueue_script( 'wp-internals-plugin-inspector',plugins_url( 'assets/js/plugin-inspector.js',$plugin_file ),array('wp-internals-navigation'),self::VERSION,true );
                wp_localize_script( 'wp-internals-plugin-inspector','wpiInspectorUI',PluginInspectionView::strings() );
            }

            if (current_user_can( 'view_site_health_checks' ) && !is_multisite()) {
                wp_localize_script(
                    'wp-internals-navigation',
                    'wpiSecurityUI',
                    array(
                    'ready'=>__( 'Changes save automatically.','site-internals' ),
                    'saving'=>__( 'Saving…','site-internals' ),
                    'wait'=>__( 'Wait for the current operation to finish.','site-internals' ),
                    'failed'=>__( 'Save could not be confirmed. Reload before editing again.','site-internals' ),
                    )
                );
                wp_localize_script(
                    'wp-internals-navigation',
                    'wpiOptSaveUI',
                    array(
                    'ready'=>__( 'Changes to enabled rules save automatically. Selections for off rules are temporary.','site-internals' ),
                    'active'=>__( 'Active','site-internals' ),'disabled'=>__( 'Disabled','site-internals' ),'configuration'=>__( 'Configuration required','site-internals' ),'notSaved'=>__( 'Not saved','site-internals' ),
                    'saving'=>__( 'Saving…','site-internals' ),'saved'=>__( 'Saved. Clear affected page caches manually if needed.','site-internals' ),
                    'page'=>__( 'Not saved: choose an eligible optimization scope.','site-internals' ),'resource'=>__( 'Not saved: select the required value.','site-internals' ),
                    'invalid'=>__( 'Not saved: check the selected values.','site-internals' ),'review'=>__( 'Not saved: select an eligible page and make sure emergency bypass is off.','site-internals' ),
                    'stale'=>__( 'Not saved: settings changed elsewhere. Reload before editing.','site-internals' ),
                    'failed'=>__( 'Save could not be confirmed. Reload to review the saved settings; no automatic retry.','site-internals' ),
                    'reload'=>__( 'Reload settings','site-internals' ),'wait'=>__( 'Wait for the current operation to finish.','site-internals' ),
                    )
                );
                wp_localize_script(
                    'wp-internals-navigation',
                    'wpiPolicyUI',
                    array(
                    'working'=>__( 'Working…','site-internals' ),'failed'=>__( 'Request failed. Review current selections.','site-internals' ),
                    'selectPage'=>__( 'Select a page','site-internals' ),'results'=>__( 'Review the matching candidates.','site-internals' ),
                    'none'=>__( 'No matching pages.','site-internals' ),'findFirst'=>__( 'Find page assets first','site-internals' ),'selectAsset'=>__( 'Select a candidate','site-internals' ),
                    )
                );
            }
            if ((RequestInput::get( 'wpi_view','' ))==='frontend' && current_user_can( 'view_site_health_checks' ) && (!is_multisite() || is_super_admin())) {
                wp_enqueue_script( 'wp-internals-frontend-inventory',plugins_url( 'assets/js/frontend-inventory.js',$plugin_file ),array('wp-internals-navigation'),self::VERSION,true );
            }
            if ((RequestInput::get( 'wpi_view','' ))==='core') {
                wp_enqueue_script( 'wp-internals-core-scan',plugins_url( 'assets/js/core-scan.js',$plugin_file ),array('wp-internals-navigation'),self::VERSION,true );
            }
            if ((RequestInput::get( 'wpi_view','' ))==='database' && current_user_can( 'view_site_health_checks' ) && (!is_multisite() || is_super_admin())) {
                wp_enqueue_script( 'wp-internals-database-performance',plugins_url( 'assets/js/database-performance.js',$plugin_file ),array('wp-internals-navigation'),self::VERSION,true );
            }
            if ((RequestInput::get( 'wpi_view','' ))==='runtime' && current_user_can( 'view_site_health_checks' ) && (!is_multisite() || is_super_admin())) {
                wp_enqueue_script( 'wp-internals-php-performance', plugins_url( 'assets/js/php-performance.js',$plugin_file ), array('wp-internals-navigation'),self::VERSION,true );
            }
            if ((RequestInput::get( 'wpi_view','' ))==='infrastructure' && current_user_can( 'view_site_health_checks' ) && (!is_multisite() || is_super_admin())) {
                wp_enqueue_script( 'wp-internals-infrastructure', plugins_url( 'assets/js/infrastructure.js',$plugin_file ), array('wp-internals-navigation'),self::VERSION,true );
            }
            }
        );
    }

    /**
     * Render.
     */
    public static function render()
    {
        if (!current_user_can( 'manage_options' )) {
            wp_die( esc_html__( 'You are not allowed to view Site Internals.', 'site-internals' ), '', array('response' => 403) );
            return;
        }

        require_once __DIR__ . '/class-dashboard.php';
        if (in_array( RequestInput::get( 'wpi_view','' ),array('infrastructure','settings','automation','components','frontend','optimization','security','plugins','report'),true ) || ((RequestInput::get( 'wpi_view','' ))==='findings' && (RequestInput::get( 'wpi_tab','' ))==='history')) {
            Dashboard::render();
            return;
        }
        require_once dirname( __DIR__ ) . '/Diagnostics/class-service.php';
        $view=\UIBMS\WPInternals\Diagnostics\Service::read();
        if ((RequestInput::get( 'wpi_view','' ))==='core') {
            require_once dirname( __DIR__ ).'/Diagnostics/class-coreworkflow.php';
            $detail=RequestInput::get( 'wpi_detail','' );
$history=RequestInput::get( 'wpi_history','' );
            $view['core_audit']=\UIBMS\WPInternals\Diagnostics\CoreWorkflow::read( is_string( $detail )?$detail:'',is_string( $history )?$history:'' );
        }
        Dashboard::render( $view );
    }

    /**
     * Handle run.
     */
    public static function handle_run()
    {
        if (!current_user_can( 'manage_options' )) {
            wp_die( esc_html__( 'You are not allowed to run diagnostics.', 'site-internals' ), '', array('response' => 403) );
            return;
        }
        if ((RequestInput::server( 'REQUEST_METHOD','' )) !== 'POST') {
            wp_die( esc_html__( 'A POST request is required.', 'site-internals' ), '', array('response' => 405) );
            return;
        }
        $group = RequestInput::post( 'wpi_group','runtime' );
        if (!is_string( $group ) || !in_array( $group, array('runtime', 'core', 'integrity', 'database', 'php', 'health_local', 'health_rest', 'health_loopback', 'health_dotorg','core_audit_quick','core_audit_custom','core_audit_deep','core_audit_continue','core_audit_cancel','core_audit_refresh','core_audit_provider_probe','core_audit_cron_test_start','core_audit_cron_test_cancel','core_audit_function_tests','core_audit_cache_test','core_audit_media_test'), true )) {
            wp_die( esc_html__( 'Unknown diagnostic group.', 'site-internals' ), '', array('response' => 400) );
            return;
        }
        if (!RequestInput::check_post_nonce( 'wpi_run_diagnostics','wpi_nonce' )) {
return;
        }
        require_once dirname( __DIR__ ) . '/Diagnostics/class-service.php';
        $choice=RequestInput::post( 'wpi_choice','' );
$scan_id=RequestInput::post( 'wpi_scan_id','' );
        if (!is_string( $choice )||!is_string( $scan_id )) {
wp_die( esc_html__( 'Invalid diagnostic selection.','site-internals' ),'',array('response'=>400) );
return; }
        $async=(RequestInput::post( 'wpi_async','' ))==='1';
        if ($async&&'core_audit_continue' !== $group) {
wp_die( esc_html__( 'Unsupported asynchronous action.','site-internals' ),'',array('response'=>400) );
return; }
        $outcome = \UIBMS\WPInternals\Diagnostics\Service::run( $group,$choice,$scan_id );
        if ($async) {
            require_once __DIR__.'/class-coreauditview.php';
            $state=\UIBMS\WPInternals\Diagnostics\CoreWorkflow::read();
            $session=$state['session']??null;
            if ('saved' !== $outcome||!is_array( $session )||($session['scan_id']??null)!==$scan_id) {
wp_send_json_error( array('outcome'=>$outcome,'reason'=>\UIBMS\WPInternals\Diagnostics\CoreWorkflow::reason()),409 );
return; }
            wp_send_json_success( array('session'=>$session,'date_labels'=>array('started_at'=>DateDisplay::format( $session['started_at']??null ),'updated_at'=>DateDisplay::format( $session['updated_at']??null )),'phase_label'=>CoreAuditView::phase( $session['phase'] ),'active'=>\UIBMS\WPInternals\Diagnostics\CoreWorkflow::active( $session ),'wait_seconds'=>\UIBMS\WPInternals\Diagnostics\CoreWorkflow::continuation_delay( $session )) );
return;
        }
        // Internal allowlisted codes only, not request-controlled redirect destinations.
        if (!in_array( $outcome, array('saved', 'busy', 'restricted'), true )) {
            $outcome = 'restricted';
        }
        $view = strpos( $group, 'health_' ) === 0 ? 'health' : ('integrity' === $group || strpos( $group,'core_audit_' )===0 ? 'core' : ('php' === $group ? 'runtime' : $group));
        $category='core_audit_provider_probe' === $group?'&wpi_category=core.audit_vulnerabilities':'';
        if (in_array( $group,array('core_audit_custom','core_audit_continue','core_audit_cancel'),true )&&in_array( $choice,\UIBMS\WPInternals\Diagnostics\CoreAudit::CATEGORIES,true )) {
$category='&wpi_category='.rawurlencode( $choice );
        }
        if ('core_audit_refresh' === $group) {
$category='&wpi_category=core.audit_version';
        }
        if (in_array( $group,array('core_audit_cron_test_start','core_audit_cron_test_cancel'),true )) {
$category='&wpi_category=core.audit_cron&wpi_detail=cron';
        }
        if (in_array( $group,array('core_audit_function_tests','core_audit_cache_test','core_audit_media_test'),true )) {
$category='&wpi_category=core.audit_functionality&wpi_detail=functions';
        }
        $extra='';
        if (strpos( $group,'core_audit_' )===0) {
            if ('restricted' === $outcome) {
$extra.='&wpi_reason='.\UIBMS\WPInternals\Diagnostics\CoreWorkflow::reason();
            }
            if ('saved' === $outcome&&'core_audit_quick' === $group) {
$extra.='&wpi_quick=1';
            }
            $token=RequestInput::post( 'wpi_auto_token','' );
            if ('saved' === $outcome&&in_array( $group,array('core_audit_deep','core_audit_custom'),true )&&is_string( $token )&&preg_match( '/\A[a-f0-9]{32}\z/D',$token )) {
                $state=\UIBMS\WPInternals\Diagnostics\CoreWorkflow::read();
                $session=$state['session']??null;
                if (\UIBMS\WPInternals\Diagnostics\CoreWorkflow::active( $session )) {
$extra.='&wpi_autostart='.$token.'&wpi_auto_scan='.$session['scan_id'];
                }
            }
        }
        require_once __DIR__.'/class-navigation.php';
        Navigation::complete( admin_url( 'admin.php?page=wp-internals&wpi_view=' . $view . '&wpi_run=' . $outcome . $category . $extra ) );
    }
}
