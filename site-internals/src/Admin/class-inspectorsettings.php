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

/** The reset is a separate, explicitly authorized operation, never a preference save. */
final class InspectorSettings
{
    const ACTION='wpi_inspector_reset';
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
