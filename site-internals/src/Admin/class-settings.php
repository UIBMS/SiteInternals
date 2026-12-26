<?php
/**
 * Settings definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

if (!defined( 'ABSPATH' )) {
exit; }

require_once dirname( __DIR__ ).'/Support/class-requestinput.php';
use UIBMS\WPInternals\Support\RequestInput;

/** Shared Settings navigation; independent forms and permissions per section. */
final class Settings
{
    const INFRA_SECTIONS=array(
        'monitoring'=>array('Monitoring','Refresh and session defaults'),
        'display'=>array('Information display','Layout and availability'),
        'privacy'=>array('Data & privacy','Read-only monitoring policy'),
        'integrations'=>array('Integrations','Cache service connectivity'),
    );
    const INSPECTOR=array('Plugin Inspector','Resources and inspection data');
    const AUTOMATION=array('Automation','Schedules and notifications');
    /**
     * T.
     *
     * @param string $s S.
     * @return string
     */
    private static function t(string $s): string {
return TextCatalog::get( $s );}
    /**
     * E.
     *
     * @param mixed $s S.
     */
    private static function e($s): void {
echo esc_html( (string) $s );}
    /**
     * Is automation.
     *
     * @param array $query Query.
     * @return bool
     */
    public static function is_automation(array $query): bool
    {
        return ($query['wpi_view']??'')==='automation' ||
            (($query['wpi_view']??'')==='settings' && ($query['wpi_settings_category']??'')==='automation');
    }
    /**
     * Url.
     *
     * @param string $section Section.
     * @param string $tab Tab.
     * @return string
     */
    public static function url(string $section,string $tab='schedules'): string
    {
        if (!in_array( $section,array('automation','inspector'),true )&&!isset( self::INFRA_SECTIONS[$section] )) {
$section='monitoring';
        }
        $path='admin.php?page=wp-internals&wpi_view=settings&wpi_settings_category='.$section;
        if ('automation' === $section) {
$path.='&wpi_tab='.('notifications' === $tab?'notifications':'schedules');
        }
        return admin_url( $path );
    }
    /**
     * Infrastructure allowed.
     *
     * @return bool
     */
    public static function infrastructure_allowed(): bool
    {
        return current_user_can( 'manage_options' )&&current_user_can( 'view_site_health_checks' )
            &&(!is_multisite()||(function_exists( 'is_super_admin' )&&is_super_admin()));
    }
    /**
     * Inspector allowed.
     *
     * @return bool
     */
    public static function inspector_allowed(): bool
    {
        require_once dirname( __DIR__ ).'/Diagnostics/class-componentaccess.php';
        return !is_multisite()&&\UIBMS\WPInternals\Diagnostics\ComponentAccess::allowed( 'components.plugins' );
    }
    /**
     * Icon.
     *
     * @param string $name Name.
     */
    public static function icon(string $name): void
    {
        echo '<svg class="wpi-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">';
        switch (is_string( $name )?$name:'') {
            case 'monitoring': 
                echo '<path d="M2 12h5l3-8 4 16 3-8h5"/>';
                break;
            case 'display': 
                echo '<rect x="3" y="4" width="18" height="16"/><path d="M3 9h18M10 9v11"/>';
                break;
            case 'privacy': 
                echo '<path d="M12 3 4 6v6c0 4 3 7 8 9 5-2 8-5 8-9V6zM9 12l2 2 4-4"/>';
                break;
            case 'integrations': 
                echo '<rect x="9" y="2" width="6" height="6"/><rect x="2" y="16" width="6" height="6"/><rect x="16" y="16" width="6" height="6"/><path d="M12 8v4H5v4m7-4h7v4"/>';
                break;
            case 'inspector': 
                echo '<circle cx="10" cy="10" r="6"/><path d="m15 15 6 6M7 10h6"/>';
                break;
            case 'automation': 
                echo '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18m-9 3v4l3 2"/>';
                break;
            case 'settings': 
                echo '<circle cx="12" cy="12" r="3"/><path d="M12 2v3m0 14v3M2 12h3m14 0h3M5 5l2 2m10 10 2 2M5 19l2-2M17 7l2-2"/><circle cx="12" cy="12" r="8"/>';
                break;
            default: 
                echo '<circle cx="12" cy="12" r="3"/><path d="M12 2v3m0 14v3M2 12h3m14 0h3M5 5l2 2m10 10 2 2M5 19l2-2M17 7l2-2"/><circle cx="12" cy="12" r="8"/>';
                break;
        }
        echo '</svg>';
    }

    /**
     * Header.
     *
     * @param bool $back Back.
     */
    public static function header(bool $back=false): void
    {
        ?><section class="panel wpi-infra-header" aria-labelledby="wpi-settings-heading"><div class="wpi-infra-head-copy"><?php self::icon( 'settings' ); ?><div><h2 id="wpi-settings-heading"><?php self::e( __( 'Settings', 'site-internals' ) ); ?></h2><p class="wpi-muted"><?php self::e( __( 'Manage monitoring, display, integrations and automation.', 'site-internals' ) ); ?></p></div></div>
        <?php
        if ($back) :
?>
<a class="wpi-infra-back" href="<?php echo esc_url( admin_url( 'admin.php?page=wp-internals&wpi_view=infrastructure' ) ); ?>"><?php self::e( __( 'Back to Infrastructure', 'site-internals' ) ); ?> &rarr;</a><?php endif; ?></section>
        <?php
    }
    /**
     * Category link.
     *
     * @param string $section Section.
     * @param bool   $active Active.
     */
    public static function category_link(string $section,bool $active=false): void
    {
        if ('inspector' === $section&&!self::inspector_allowed()) {
return;
        }
        $row='automation' === $section?self::AUTOMATION:('inspector' === $section?self::INSPECTOR:(self::INFRA_SECTIONS[$section]??null));
        if (null === $row) {
return;
        }
        ?>
        <a class="wpi-infra-category wpi-settings-category-link" href="<?php echo esc_url( self::url( $section ) ); ?>"
        <?php
        if ($active) {
echo ' aria-current="page"';
        }
        ?>
        ><?php self::icon( $section ); ?><span><strong><?php self::e( TextCatalog::get( $row[0] ) ); ?></strong><small><?php self::e( TextCatalog::get( $row[1] ) ); ?></small></span><span class="wpi-infra-chevron" aria-hidden="true"></span></a>
        <?php
    }
    /**
     * Automation workspace.
     *
     * @param callable $render Render.
     * @param bool     $infrastructure_allowed Infrastructure allowed.
     */
    public static function automation_workspace(callable $render,bool $infrastructure_allowed): void
    {
        self::header( false );
        ?>
        <div class="wpi-infra-settings-workspace"><div class="wpi-infra-layout">
            <nav class="wpi-infra-categories" aria-label="<?php self::e( __( 'Settings categories', 'site-internals' ) ); ?>">
                <?php
                if ($infrastructure_allowed) {
foreach (self::INFRA_SECTIONS as $section=>$row) {
self::category_link( $section );}}
?>
                <?php
                self::category_link( 'inspector' );
self::category_link( 'automation',true );
?>
            </nav>
            <div class="wpi-infra-panes wpi-settings-automation-pane"><?php $render(); ?></div>
        </div></div>
        <?php
    }
    /**
     * Render.
     */
    public static function render(): void
    {
        if (!current_user_can( 'manage_options' )) {
return;
        }
        if (RequestInput::get( 'wpi_settings_category','' )==='inspector') {
            require_once __DIR__.'/class-inspectorsettings.php';
            InspectorSettings::render();
            return;
        }
        if (self::is_automation( RequestInput::get_fields() )) {
            require_once __DIR__.'/class-automation.php';
            self::automation_workspace(
                static function () {
                Automation::render();
                },
                self::infrastructure_allowed() 
            );
            return;
        }
        require_once __DIR__.'/class-infrastructuresettings.php';
        InfrastructureSettings::render();
    }
}
