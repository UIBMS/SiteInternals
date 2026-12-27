<?php
/**
 * Inspector settings definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

if (!defined( 'ABSPATH' )) {
exit;
}
require_once __DIR__.'/class-settings.php';
require_once dirname( __DIR__ ).'/Support/class-requestinput.php';
use UIBMS\WPInternals\Support\RequestInput;
require_once dirname( __DIR__ ).'/Inspector/class-inspectorresources.php';
use UIBMS\WPInternals\Inspector\InspectorResources;

/** The reset is a separate, explicitly authorized operation, never a preference save. */
final class InspectorSettings
{
    const ACTION='wpi_inspector_reset';
    const RESOURCE_ACTION = 'wpi_inspector_resources';
    /**
     * Render.
     */
    public static function render(): void
    {
        Settings::header( false );
        ?>
        <div class="wpi-infra-settings-workspace"><div class="wpi-infra-layout">
            <nav class="wpi-infra-categories" aria-label="<?php esc_attr_e( 'Settings categories','site-internals' ); ?>">
                <?php
                if (Settings::infrastructure_allowed()) {
foreach (Settings::INFRA_SECTIONS as $section=>$row) {
Settings::category_link( $section );}}
?>
                <?php
                Settings::category_link( 'inspector',true );
Settings::category_link( 'automation' );
?>
            </nav>
            <div class="wpi-infra-panes">
                <?php if (!Settings::inspector_allowed()) : ?>
                    <section class="panel"><p><?php esc_html_e( 'Plugin Inspector settings are restricted.','site-internals' ); ?></p></section>
                <?php
                else :
                    $result=RequestInput::get( 'wpi_inspector_reset_result','' );
                    $receipt=RequestInput::get( 'wpi_inspector_reset_receipt','' );
                    $messages=array(
                        'reset'=>__( 'All plugin ratings, inspection history, temporary findings and Inspector analysis cache were cleared. No scan was started.','site-internals' ),
                        'busy'=>__( 'At least one inspection is active or has an unexpired claim. Finish it or wait for inactivity expiry before resetting.','site-internals' ),
                        'partial'=>__( 'Ratings were invalidated, but one or more private reports or cache entries could not be safely removed. Check filesystem permissions and select Reset all ratings again to finish. New inspections are blocked until cleanup succeeds.','site-internals' ),
                        'restricted'=>__( 'The reset is restricted. No successful reset was confirmed.','site-internals' ),
                        'storage_schema'=>__( 'Reset could not verify the Inspector database tables. Saved ratings have not been intentionally cleared.','site-internals' ),
                        'storage_database'=>__( 'The database rejected the reset operation. Saved ratings have not been intentionally cleared.','site-internals' ),
                        'storage_retry'=>__( 'The database connection or lock was interrupted. Retry reset.','site-internals' ),
                        'storage_session'=>__( 'The Inspector reset coordination state could not be verified. No successful reset was confirmed.','site-internals' ),
                        'storage_permission'=>__( 'Your current session is not permitted to reset the Inspector.','site-internals' ),
                        'inspection_internal'=>__( 'An unexpected error prevented the reset. No successful reset was confirmed.','site-internals' ),
                    );
                    if (is_string( $result )&&isset( $messages[$result] )&&is_string( $receipt )&&wp_verify_nonce( $receipt,self::ACTION.'_result_'.$result )) :
                        ?>
                        <p class="panel wpi-infra-settings-notice" role="status"
                        <?php
                        if ('reset' === $result) {
echo ' data-wpi-success';
                        }
                        ?>
                        ><?php echo esc_html( $messages[$result] ); ?></p>
                        <?php
                    endif;
                    ?>
                    <?php self::resources(); ?>
                    <section class="panel wpi-infra-settings-card" id="wpi-inspector-reset">
                        <header class="wpi-infra-settings-section-head"><h3><?php esc_html_e( 'Inspection data','site-internals' ); ?></h3></header>
                        <div class="wpi-infra-setting-row">
                            <div><strong><?php esc_html_e( 'Reset all plugin ratings','site-internals' ); ?></strong>
                                <p><?php esc_html_e( 'Clear saved grades, category scores, inspection history, temporary findings and Inspector analysis cache for this site. Plugins will become unrated. This does not change installed plugins, vulnerability advisories or other settings, and does not start a scan. Download any reports you want to keep first.','site-internals' ); ?></p></div>
                            <form method="post" class="wpi-inspector-reset-form" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                                <input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION ); ?>">
                                <?php wp_nonce_field( self::ACTION,'wpi_inspector_reset_nonce',false ); ?>
                                <label><input type="checkbox" name="wpi_inspector_reset_confirm" value="1" required><span><?php esc_html_e( 'I understand that all saved Inspector ratings and reports will be permanently cleared.','site-internals' ); ?></span></label>
                                <button type="submit" class="wpi-inspector-reset-button"><?php esc_html_e( 'Reset all ratings','site-internals' ); ?></button>
                            </form>
                        </div>
                    </section>
                <?php endif; ?>
            </div>
        </div></div>
        <?php
    }

    /** Render site-wide resource preferences separately from the reset. */
    private static function resources(): void {
        $prefs = InspectorResources::read();
        $result = RequestInput::get( 'wpi_inspector_resources_result', '' );
        $receipt = RequestInput::get( 'wpi_inspector_resources_receipt', '' );
        $messages = array(
            'saved' => __( 'Inspector resource preferences saved. They apply to new inspections only.', 'site-internals' ),
            'invalid' => __( 'Invalid resource preferences. Nothing was changed.', 'site-internals' ),
            'failed' => __( 'The Inspector resource preferences could not be confirmed as saved.', 'site-internals' ),
        );
        if ( is_string( $result ) && isset( $messages[ $result ] ) && is_string( $receipt ) && wp_verify_nonce( $receipt, self::RESOURCE_ACTION . '_result_' . $result ) ) : ?>
            <p class="panel wpi-infra-settings-notice" role="status" <?php if ( 'saved' === $result ) { echo 'data-wpi-success'; } ?>><?php echo esc_html( $messages[ $result ] ); ?></p>
        <?php endif; ?>
        <section class="panel wpi-infra-settings-card" id="wpi-inspector-resources">
            <header class="wpi-infra-settings-section-head"><h3><?php esc_html_e( 'Inspection resources', 'site-internals' ); ?></h3><p class="wpi-muted"><?php esc_html_e( 'Site-wide preferences for new inspections. Hosting limits and safe per-request safeguards still apply.', 'site-internals' ); ?></p></header>
            <form class="wpi-infra-settings-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                <input type="hidden" name="action" value="<?php echo esc_attr( self::RESOURCE_ACTION ); ?>">
                <?php wp_nonce_field( self::RESOURCE_ACTION, 'wpi_inspector_resources_nonce', false ); ?>
                <div class="wpi-infra-setting-row">
                    <div><label for="wpi-inspector-memory"><strong><?php esc_html_e( 'Analysis memory budget (MiB)', 'site-internals' ); ?></strong></label>
                    <p id="wpi-inspector-memory-help"><?php /* translators: %1$d automatic allowance in MiB on an unlimited PHP host; %2$d minimum explicit allowance in MiB. */ echo esc_html( sprintf( __( '0 = automatic from available PHP memory (%1$d MiB allowance if PHP reports no limit). Otherwise enter %2$d or more MiB of additional analysis headroom. The lower actual PHP limit and reserved memory always take precedence. Does not change PHP configuration.', 'site-internals' ), InspectorResources::AUTOMATIC_UNLIMITED_HOST_MIB, InspectorResources::MIN_MEMORY_MIB ) ); ?></p></div>
                    <input type="number" id="wpi-inspector-memory" name="memory_mib" min="0" max="<?php echo esc_attr( (string) InspectorResources::maximum_mib() ); ?>" step="1" required aria-describedby="wpi-inspector-memory-help" value="<?php echo esc_attr( (string) $prefs['memory_mib'] ); ?>">
                </div>
                <div class="wpi-infra-setting-row">
                    <div><label for="wpi-inspector-report"><strong><?php esc_html_e( 'Maximum detailed report size (MiB)', 'site-internals' ); ?></strong></label>
                    <p id="wpi-inspector-report-help"><?php esc_html_e( '0 = no administrator-imposed report size limit. Otherwise limit each new report individually. A report that reaches this budget retains only committed findings and is clearly marked partial. Existing reports are not removed. Actual disk quotas and filesystem permissions still apply.', 'site-internals' ); ?></p></div>
                    <input type="number" id="wpi-inspector-report" name="report_mib" min="0" max="<?php echo esc_attr( (string) InspectorResources::maximum_mib() ); ?>" step="1" required aria-describedby="wpi-inspector-report-help" value="<?php echo esc_attr( (string) $prefs['report_mib'] ); ?>">
                </div>
                <div class="wpi-infra-setting-row">
                    <div><label for="wpi-inspector-cache"><strong><?php esc_html_e( 'Reuse file analysis for', 'site-internals' ); ?></strong></label>
                    <p id="wpi-inspector-cache-help"><?php esc_html_e( 'Reuse only matching source and engine results. Choose Disabled to analyze every file afresh. Applies to new inspections only; existing reports and cache files are not deleted by saving.', 'site-internals' ); ?></p></div>
                    <select id="wpi-inspector-cache" name="cache_minutes" aria-describedby="wpi-inspector-cache-help">
                        <?php foreach ( InspectorResources::CACHE_CHOICES as $minutes ) : ?>
                            <option value="<?php echo esc_attr( (string) $minutes ); ?>"<?php selected( $prefs['cache_minutes'], $minutes ); ?>><?php
                            /* translators: %d: minutes of file analysis reuse. */
                            echo esc_html( 0 === $minutes ? __( 'Disabled', 'site-internals' ) : sprintf( __( '%d minutes', 'site-internals' ), $minutes ) );
                            ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="wpi-infra-actions"><button type="submit" class="primary"><?php esc_html_e( 'Save preferences', 'site-internals' ); ?></button></div>
            </form>
        </section>
        <?php
    }

    /** Native authenticated settings write, independent of reset and scans. */
    public static function save_resources(): void {
        if ( ! Settings::inspector_allowed() || get_current_user_id() < 1 || 'POST' !== RequestInput::server( 'REQUEST_METHOD', '' ) || self::RESOURCE_ACTION !== RequestInput::post( 'action', '' ) ) {
            wp_die( esc_html__( 'Inspector resource settings are restricted.', 'site-internals' ), '', array( 'response' => 403 ) );
            return;
        }
        if ( ! RequestInput::check_post_nonce( self::RESOURCE_ACTION, 'wpi_inspector_resources_nonce' ) ) {
            return;
        }
        $new = InspectorResources::parse( RequestInput::post_fields(), InspectorResources::read()['cache_minutes'] );
        $result = 'invalid';
        if ( null !== $new ) {
            $result = InspectorResources::save( $new ) ? 'saved' : 'failed';
        }
        require_once __DIR__ . '/class-navigation.php';
        Navigation::complete( add_query_arg( array(
            'wpi_inspector_resources_result' => $result,
            'wpi_inspector_resources_receipt' => wp_create_nonce( self::RESOURCE_ACTION . '_result_' . $result ),
        ), Settings::url( 'inspector' ) ) );
    }

    /**
     * Handle.
     */
    public static function handle(): void
    {
        if (!Settings::inspector_allowed()||get_current_user_id()<1||RequestInput::server( 'REQUEST_METHOD','' )!=='POST'||
            RequestInput::post( 'action','' )!==self::ACTION||RequestInput::post( 'wpi_inspector_reset_confirm','' )!=='1') {
            wp_die( esc_html__( 'Inspector reset restricted or not confirmed.','site-internals' ),'',array('response'=>403) );
return;
        }
        if (!RequestInput::check_post_nonce( self::ACTION,'wpi_inspector_reset_nonce' )) {
return;
        }
        require_once dirname( __DIR__ ).'/Inspector/class-progressiveinspectioncontroller.php';
        require_once dirname( __DIR__ ).'/Inspector/class-parallelinspectionstore.php';
        global $wpdb;
        try {
$result=(new \UIBMS\WPInternals\Inspector\ParallelInspectionStore( $wpdb ))->reset_ratings();} catch (\UIBMS\WPInternals\Inspector\InspectionStorageFailure $e) {
$result=$e->reason();} catch (\Throwable $e) {
$result='inspection_internal';}
        if (!in_array( $result,array('reset','busy','partial','restricted','storage_schema','storage_database','storage_retry','storage_session','storage_permission','inspection_internal'),true )) {
$result='inspection_internal';
        }
        require_once __DIR__.'/class-navigation.php';
        Navigation::complete(
            add_query_arg(
                array(
                'wpi_inspector_reset_result'=>$result,
                'wpi_inspector_reset_receipt'=>wp_create_nonce( self::ACTION.'_result_'.$result ),
                ),
                Settings::url( 'inspector' )
            )
        );
    }
}
