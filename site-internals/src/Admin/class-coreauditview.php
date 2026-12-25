<?php
/**
 * Core audit view definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

if (!defined( 'ABSPATH' )) {
exit; }
require_once __DIR__.'/class-datedisplay.php';
require_once dirname( __DIR__ ).'/Support/class-requestinput.php';
use UIBMS\WPInternals\Support\RequestInput;

require_once dirname( __DIR__ ).'/Diagnostics/class-coreaudit.php';
require_once dirname( __DIR__ ).'/Diagnostics/class-coreintegrityscan.php';
use UIBMS\WPInternals\Diagnostics\CoreAudit;

/**
 * Core audit view class.
 */
final class CoreAuditView
{
    const REPORTS=array('core.audit_version'=>'updates','core.audit_integrity'=>'integrity','core.audit_vulnerabilities'=>'vulnerabilities','core.audit_cron'=>'cron');
    /**
     * Prepare.
     *
     * @param array $records Records.
     * @return array
     */
    public static function prepare(array $records): array
    {
        $current=array();
$legacy=array();
$ordered=array();
        foreach ($records as $record) {
            if (in_array( $record['check_id'],CoreAudit::CATEGORIES,true )) {
$current[$record['check_id']]=$record;
            } else {
$legacy[]=$record;
            }
        }
        foreach (CoreAudit::CATEGORIES as $id) {
            $ordered[]=$current[$id]??array('check_id'=>$id,'status'=>'not_verified','code'=>'core_audit_not_run','source'=>'wordpress','scope'=>'site','confidence'=>'unknown','evidence'=>'{}','measured_at'=>'');
        }
        return array('actual'=>array_values( $current ),'ordered'=>$ordered,'legacy'=>$legacy);
    }
    /**
     * Url.
     *
     * @param array  $query Query.
     * @param string $anchor Anchor.
     * @return string
     */
    private static function url(array $query,string $anchor=''): string
    {
 return admin_url( 'admin.php?'.http_build_query( array_merge( array('page'=>'wp-internals','wpi_view'=>'core'),$query ),'','&',PHP_QUERY_RFC3986 ) ).$anchor; }
    /**
     * Phase.
     *
     * @param string $phase Phase.
     * @return string
     */
    public static function phase(string $phase): string
    {
        $phases=array('quick_a'=>__( 'Configuration and installation','site-internals' ),'quick_b'=>__( 'Scheduled tasks, URLs, functionality and roles','site-internals' ),'security_audit'=>__( 'Security policies and stored account privileges','site-internals' ),'updates'=>__( 'WordPress update intelligence','site-internals' ),'manifest'=>__( 'Fetch official checksums','site-internals' ),'hash'=>__( 'Compare expected core files','site-internals' ),'inventory'=>__( 'Inventory unexpected core files','site-internals' ),'finalize'=>__( 'Save integrity report','site-internals' ),'file_survey'=>__( 'Core file and permission survey','site-internals' ),'file_finalize'=>__( 'Save file changes and permissions','site-internals' ),'vulnerabilities'=>__( 'WPVulnerability core advisories','site-internals' ),'vulnerability_nvd'=>__( 'NVD core advisory lookup','site-internals' ),'complete'=>__( 'Finished','site-internals' ),'cancelled'=>__( 'Cancelled','site-internals' ),'invalidated'=>__( 'Installation version or locale changed','site-internals' ));
        return $phases[$phase]??__( 'Unknown scan state','site-internals' );
    }
    /**
     * Start form.
     *
     * @param string $id Id.
     */
    private static function start_form(string $id=''): void
    {
        echo '<form class="wpi-action wpi-core-action" method="post" action="'.esc_url( admin_url( 'admin-post.php' ) ).'">';
        echo '<input type="hidden" name="action" value="wpi_run_diagnostics">';
        wp_nonce_field( 'wpi_run_diagnostics','wpi_nonce',false );
        if ('' !== $id) {
            echo '<input type="hidden" name="wpi_scan_id" value="'.esc_html( $id ).'">';
            $choice=RequestInput::get( 'wpi_category','' );
            if (is_string( $choice )&&in_array( $choice,CoreAudit::CATEGORIES,true )) {
echo '<input type="hidden" name="wpi_choice" value="'.esc_html( $choice ).'">';
            }
        }
    }
    /**
     * Button.
     *
     * @param string $group Group.
     * @param string $label Label.
     * @param bool   $primary Primary.
     * @param bool   $disabled Disabled.
     */
    private static function button(string $group,string $label,bool $primary=false,bool $disabled=false): void
    {
        echo '<button type="submit" name="wpi_group" value="'.esc_html( $group ).'"'.($primary?' class="primary"':'').($disabled?' disabled':'').'>'.esc_html( $label ).'</button>';
    }
    /**
     * Active phase.
     *
     * @param string $phase Phase.
     * @return bool
     */
    private static function active_phase(string $phase): bool
    {
        return in_array( $phase,array('quick_a','quick_b','security_audit','updates','manifest','hash','inventory','finalize','file_survey','file_finalize','vulnerabilities','vulnerability_nvd'),true );
    }
    /**
     * Mode name.
     *
     * @param string $mode Mode.
     * @return string
     */
    private static function mode_name(string $mode): string
    {
        $names=array('deep'=>__( 'Deep scan','site-internals' ),'quick'=>__( 'Quick check','site-internals' ),'updates'=>__( 'Update check','site-internals' ),'integrity'=>__( 'Core integrity','site-internals' ),'permissions'=>__( 'Core filesystem survey','site-internals' ),'vulnerabilities'=>__( 'Vulnerability check','site-internals' ));
        return $names[$mode]??__( 'Diagnostic scan','site-internals' );
    }
    /**
     * Controls.
     *
     * @param array $state State.
     */
    public static function controls(array $state): void
    {
        $phase=$state['session']['phase']??'';
$active=self::active_phase( $phase );
$network=CoreAudit::network_access();
        ?>
        <section class="panel wpi-core-controls wpi-core-command" aria-labelledby="wpi-core-controls-heading">
            <header class="wpi-core-compact-head">
                <div><h2 id="wpi-core-controls-heading"><?php esc_html_e( 'WordPress Diagnostics','site-internals' ); ?></h2><p class="wpi-muted"><?php esc_html_e( 'Installation, integrity and configuration. Results are saved locally.','site-internals' ); ?></p></div>
                <?php if ($active) : ?>
                    <p class="wpi-muted"><?php esc_html_e( 'A detailed scan is saved. Resume it, take the next step, or run a separate Quick check.','site-internals' ); ?></p>
                    <?php self::start_form(); ?><button type="submit" id="wpi-core-quick-paused" name="wpi_group" value="core_audit_quick"><?php esc_html_e( 'Quick check','site-internals' ); ?></button></form>

                <?php
                else :
self::start_form();
?>
                    <label class="wpi-core-select-label" for="wpi-core-mode"><?php esc_html_e( 'Scan mode','site-internals' ); ?></label>
                    <select id="wpi-core-mode" name="wpi_group">
                        <option value="core_audit_quick"><?php esc_html_e( 'Quick check','site-internals' ); ?></option>
                        <option value="core_audit_deep"
                        <?php
                        if (!$network) {
echo ' disabled';}
?>
><?php esc_html_e( 'Deep scan','site-internals' ); ?></option>
                        <option value="core_audit_custom"><?php esc_html_e( 'Custom check','site-internals' ); ?></option>
                        <option value="core_audit_refresh"
                        <?php
                        if (!$network) {
echo ' disabled';}
?>
><?php esc_html_e( 'Check for updates','site-internals' ); ?></option>
                    </select>
                    <label class="wpi-core-select-label" for="wpi-core-choice" data-core-custom><?php esc_html_e( 'Category','site-internals' ); ?></label>
                    <select id="wpi-core-choice" name="wpi_choice" data-core-custom>
                    <?php
                    foreach (CoreAudit::CATEGORIES as $id) :
?>
<option value="<?php echo esc_html( $id ); ?>"
<?php
if (!$network&&in_array( $id,\UIBMS\WPInternals\Diagnostics\CoreAccess::NETWORK_CHECKS,true )) {
echo ' disabled';}
?>
><?php echo esc_html( CoreText::title( $id ) ); ?></option><?php endforeach; ?></select>
                    <label class="wpi-core-auto-choice" id="wpi-core-auto-choice" hidden><input type="checkbox" id="wpi-core-autocontinue" checked> <?php esc_html_e( 'Run automatically','site-internals' ); ?></label>
                    <button class="primary" type="submit" id="wpi-core-start"><?php esc_html_e( 'Run check','site-internals' ); ?></button>
                    </form>
                <?php endif; ?>
            </header>
            <p class="wpi-muted wpi-core-command-note" id="wpi-core-external-note"><?php esc_html_e( 'External scans use WordPress.org, WPVulnerability and NVD; see privacy below.','site-internals' ); ?></p>
            <?php
            if (!$network) :
?>
<p class="wpi-muted"><?php esc_html_e( 'Installation-wide scans require a multisite super administrator. Site-level checks remain available.','site-internals' ); ?></p><?php endif; ?>
            <?php $quick=$state['quick']??null;if (is_array( $quick )) : ?>
                <p id="wpi-core-quick-result" class="wpi-muted" role="status">
                <?php
                    $qstate=$quick['state']??'incomplete';
                    $qlabels=array('complete'=>__( 'Finished','site-internals' ),'partial'=>__( 'Finished with unavailable checks','site-internals' ),'incomplete'=>__( 'Incomplete; retry if needed','site-internals' ),'running'=>__( 'Started; completion not confirmed','site-internals' ));
                    echo esc_html( sprintf( TextCatalog::get( 'Last Quick check: %s · %d / %d recorded · %d unavailable · %s' ),$qlabels[$qstate]??$qlabels['incomplete'],(int) ($quick['recorded']??0),(int) ($quick['intended']??11),(int) ($quick['unavailable']??0),DateDisplay::format( $quick['updated_at']??null ) ) );
                ?>
                </p>
            <?php endif; ?>
        </section>
        <?php
    }
    /**
     * Help.
     */
    public static function help(): void
    {
        ?>
            <details class="wpi-core-mode-help"><summary><?php esc_html_e( 'Scan modes and privacy','site-internals' ); ?></summary>
                <div class="wpi-core-detailbody wpi-core-help-grid">
                    <div><strong><?php esc_html_e( 'Quick check','site-internals' ); ?></strong><p><?php esc_html_e( 'Eleven local categories in two bounded groups. No explicit external requests or recursive file scan.','site-internals' ); ?></p></div>
                    <div><strong><?php esc_html_e( 'Deep scan','site-internals' ); ?></strong><p><?php esc_html_e( 'Local checks, advanced security policies and account privileges, updates, scoped core checksums, recursive core permissions, file-change comparison and core advisories. Runs bounded steps automatically after an explicit start, or choose manual Next step. Leaving or hiding this page pauses continuation.','site-internals' ); ?></p></div>
                    <div><strong><?php esc_html_e( 'Custom check','site-internals' ); ?></strong><p><?php esc_html_e( 'Select a category. Integrity and vulnerability checks contact external services; the filesystem permissions and advanced security surveys are local.','site-internals' ); ?></p></div>
                    <div><strong><?php esc_html_e( 'Privacy','site-internals' ); ?></strong><p><?php esc_html_e( 'WordPress.org receives core version and locale (PHP version for updates). WPVulnerability and NVD receive only the core version/product identifier. Destinations see network metadata. No site content or credentials are sent. Opening the page runs no checks.','site-internals' ); ?></p></div>
                </div>
            </details>
        <?php
    }
    /**
     * Session.
     *
     * @param array $state State.
     */
    public static function session(array $state): void
    {
        $session=$state['session']??null;
$phase=$session['phase']??'';
if ('' === $phase) {
return;
        }
        $active=self::active_phase( $phase );
        $network=CoreAudit::network_access();
        $label=$active?__( 'Awaiting continuation','site-internals' ):('complete' === $phase?__( 'Finished','site-internals' ):('cancelled' === $phase?__( 'Cancelled','site-internals' ):__( 'Invalidated','site-internals' )));
        $state_tone=$active?'warning':('complete' === $phase?'success':'muted');
        $expected=max( 0,(int) ($session['expected']??0) );
        $processed=max( 0,min( $expected,(int) ($session['processed']??0) ) );
        $mode=(string) ($session['mode']??'');
        $total_stages=array('deep'=>!empty( $session['security_plan'] )?8:7,'integrity'=>2,'permissions'=>1,'vulnerabilities'=>2,'updates'=>1)[$mode]??0;
        $completed_stages=max( 0,(int) ($session['completed_stages']??0) );
        $unavailable_stages=max( 0,(int) ($session['unavailable_stages']??0) );
        $saved_steps=max( 0,(int) ($session['saved_steps']??0) );
        $inventory_entries=max( 0,(int) ($session['inventory_entries']??0) );
        $has_file=in_array( $phase,array('file_survey','file_finalize'),true )||array_key_exists( 'file_entries',$session )||array_key_exists( 'file_bytes',$session );
        $has_nvd='vulnerability_nvd' === $phase||array_key_exists( 'nvd_pages',$session )||array_key_exists( 'nvd_received',$session );
        $file_entries=max( 0,(int) ($session['file_entries']??0) );
        $file_bytes=max( 0,(int) ($session['file_bytes']??0) );
        $file_dirs_done=max( 0,(int) ($session['file_dirs_done']??0) );
        $nvd_pages=max( 0,(int) ($session['nvd_pages']??0) );
        $nvd_received=max( 0,(int) ($session['nvd_received']??0) );
        $nvd_total_raw=$session['nvd_total']??null;
        $nvd_total_label=isset( $nvd_total_raw )&&is_scalar( $nvd_total_raw )?(string) $nvd_total_raw:'—';
        $file_bytes_human=function_exists( 'size_format' )?size_format( $file_bytes,1 ):number_format_i18n( $file_bytes ).' B';
        $card_count=2+($has_file?1:0)+($has_nvd?1:0);
        $stages=array();
        if ('deep' === $mode) {
            $stages[]=array(__( 'Quick A','site-internals' ),array('quick_a'));
            $stages[]=array(__( 'Quick B','site-internals' ),array('quick_b'));
            if (!empty( $session['security_plan'] )) {
                $stages[]=array(__( 'Security','site-internals' ),array('security_audit'));
            }
            $stages[]=array(__( 'Updates','site-internals' ),array('updates'));
            $stages[]=array(__( 'Integrity','site-internals' ),array('manifest','hash','inventory','finalize'),'integrity');
            $stages[]=array(__( 'Filesystem','site-internals' ),array('file_survey','file_finalize'));
            $stages[]=array(__( 'WPVuln','site-internals' ),array('vulnerabilities'));
            $stages[]=array(__( 'NVD','site-internals' ),array('vulnerability_nvd'),'nvd');
        } elseif ('integrity' === $mode) {
            $stages[]=array(__( 'Manifest','site-internals' ),array('manifest'));
            $stages[]=array(__( 'Integrity','site-internals' ),array('hash','inventory','finalize'),'integrity');
        } elseif ('vulnerabilities' === $mode) {
            $stages[]=array(__( 'WPVuln','site-internals' ),array('vulnerabilities'));
            $stages[]=array(__( 'NVD','site-internals' ),array('vulnerability_nvd'),'nvd');
        }
        $current_stage_idx=-1;
        if ($active&&$stages) {
            foreach ($stages as $idx=>$stage_def) {
                if (in_array( $phase,$stage_def[1],true )) {
                    $current_stage_idx=$idx;
                    break;
                }
            }
        }
        $stage_icons=array('done'=>'✓','unavailable'=>'▲','running'=>'●','pending'=>'○');
        ?>
        <section id="wpi-core-session" class="panel wpi-core-session wpi-core-session-compact" aria-labelledby="wpi-core-session-heading" data-active="<?php echo $active?'1':'0'; ?>" data-phase="<?php echo esc_attr( $phase ); ?>" data-saved="<?php echo esc_attr( $session['updated_at']??'' ); ?>" data-wait-seconds="<?php echo esc_attr( (string) ('vulnerability_nvd' === $phase?max( 0,min( 6,(int) ($session['nvd_next_at']??0)-time() ) ):0) ); ?>" data-scan-id="<?php echo esc_attr( $session['scan_id']??'' ); ?>">
            <div class="wpi-core-session-top">
                <div class="wpi-core-session-main">
                    <div class="wpi-core-session-title">
                        <h2 id="wpi-core-session-heading"><?php echo esc_html( self::mode_name( $mode ) ); ?></h2>
                        <span id="wpi-core-state" class="wpi-core-state wpi-session-pill" data-tone="<?php echo esc_attr( $state_tone ); ?>" data-running="<?php esc_attr_e( 'Running','site-internals' ); ?>" data-paused="<?php esc_attr_e( 'Awaiting continuation','site-internals' ); ?>"><?php echo esc_html( $label ); ?></span>
                        <?php if ($total_stages>0) : ?>
                            <span class="wpi-session-pill wpi-session-pill-mono" data-tone="info"><span data-core-field="completed_stages"><?php echo esc_html( (string) $completed_stages ); ?></span> / <?php echo esc_html( (string) $total_stages ); ?> <?php esc_html_e( 'stages','site-internals' ); ?></span>
                        <?php else : ?>
                            <span class="wpi-session-pill wpi-session-pill-mono" data-tone="info"><span data-core-field="completed_stages"><?php echo esc_html( (string) $completed_stages ); ?></span> <?php esc_html_e( 'stages','site-internals' ); ?></span>
                        <?php endif; ?>
                        <span class="wpi-session-pill" data-tone="warning"<?php echo 0 === $unavailable_stages?' hidden':''; ?>><span aria-hidden="true">&#9650;</span> <span data-core-field="unavailable_stages"><?php echo esc_html( (string) $unavailable_stages ); ?></span> <?php esc_html_e( 'unavailable','site-internals' ); ?></span>
                        <span class="wpi-session-meta-inline"><span data-core-field="saved_steps"><?php echo esc_html( (string) $saved_steps ); ?></span> <?php esc_html_e( 'saved steps','site-internals' ); ?> · <?php esc_html_e( 'Saved','site-internals' ); ?> <time data-core-field="updated_at"><?php echo esc_html( DateDisplay::format( $session['updated_at']??null ) ); ?></time></span>
                    </div>
                    <?php
                    $phase_label = self::phase( $phase );
                    if ($phase_label !== $label) :
                    ?>
                    <p class="wpi-core-phase"><strong><?php echo esc_html( $phase_label ); ?></strong></p>
                    <?php endif; ?>
                </div>
                <?php if ($active&&$network&&is_string( $session['scan_id']??null )) : ?>
                    <div class="wpi-core-session-actions wpi-core-resume-actions">
                        <button type="button" class="primary" id="wpi-core-auto" hidden><?php esc_html_e( 'Resume scan','site-internals' ); ?></button>
                        <button type="button" id="wpi-core-pause" hidden><?php esc_html_e( 'Pause scan','site-internals' ); ?></button>
                        <?php
                        self::start_form( $session['scan_id'] );
                        self::button( 'core_audit_continue',__( 'Next step','site-internals' ) );
                        echo '</form>';
                        self::start_form( $session['scan_id'] );
                        self::button( 'core_audit_cancel',__( 'Cancel scan','site-internals' ) );
                        echo '</form>';
                        ?>
                    </div>
                <?php endif; ?>
            </div>
            <div class="wpi-core-progress" data-progress-phase="hash"
            <?php
            if ('hash' !== $phase||0 === $expected) {
                echo ' hidden';
            }
            ?>
>
                <label for="wpi-core-progress-bar"><?php esc_html_e( 'Expected files processed','site-internals' ); ?> <span id="wpi-core-progress-label"><?php echo esc_html( $processed.' / '.$expected ); ?></span></label>
                <progress id="wpi-core-progress-bar" max="<?php echo esc_attr( (string) max( 1,$expected ) ); ?>" value="<?php echo esc_attr( (string) $processed ); ?>"><?php echo esc_html( $processed.' / '.$expected ); ?></progress>
            </div>
            <p class="wpi-core-phase-metrics" data-progress-phase="inventory"
            <?php
            if ('inventory' !== $phase) {
                echo ' hidden';
            }
            ?>
><?php esc_html_e( 'Inventory entries visited:','site-internals' ); ?> <strong data-core-field="inventory_entries"><?php echo esc_html( number_format_i18n( $inventory_entries ) ); ?></strong></p>
            <p class="wpi-core-phase-metrics" data-progress-phase="file"
            <?php
            if (!in_array( $phase,array('file_survey','file_finalize'),true )) {
                echo ' hidden';
            }
            ?>
><?php esc_html_e( 'Filesystem paths:','site-internals' ); ?> <strong data-core-field="file_entries"><?php echo esc_html( number_format_i18n( $file_entries ) ); ?></strong> · <?php esc_html_e( 'Data read:','site-internals' ); ?> <strong data-core-bytes="file_bytes"><?php echo esc_html( $file_bytes_human ); ?></strong> (<span data-core-field="file_bytes"><?php echo esc_html( number_format_i18n( $file_bytes ) ); ?></span> B) · <?php esc_html_e( 'Directories visited:','site-internals' ); ?> <strong data-core-field="file_dirs_done"><?php echo esc_html( number_format_i18n( $file_dirs_done ) ); ?></strong></p>
            <p class="wpi-core-phase-metrics" data-progress-phase="nvd"
            <?php
            if ('vulnerability_nvd' !== $phase) {
                echo ' hidden';
            }
            ?>
><?php esc_html_e( 'NVD records:','site-internals' ); ?> <strong data-core-field="nvd_received"><?php echo esc_html( (string) $nvd_received ); ?></strong> / <span data-core-field="nvd_total"><?php echo esc_html( $nvd_total_label ); ?></span> · <?php esc_html_e( 'Pages:','site-internals' ); ?> <span data-core-field="nvd_pages"><?php echo esc_html( (string) $nvd_pages ); ?></span></p>
            <?php if ($active&&$network&&is_string( $session['scan_id']??null )) : ?>
                <p id="wpi-core-auto-status" class="wpi-muted" role="status" aria-live="polite" data-running="<?php esc_attr_e( 'Running next bounded step…','site-internals' ); ?>" data-waiting="<?php esc_attr_e( 'Waiting for the next permitted NVD request…','site-internals' ); ?>" data-paused="<?php esc_attr_e( 'Paused. Completed steps are saved.','site-internals' ); ?>" data-error="<?php esc_attr_e( 'Response not confirmed. Refresh to see the saved position before retrying.','site-internals' ); ?>"
                    data-busy="<?php esc_attr_e( 'Another request is running. Progress is retained; try again after it finishes.','site-internals' ); ?>"
                    data-session-changed="<?php esc_attr_e( 'The saved scan has changed. Refresh before continuing.','site-internals' ); ?>"
                    data-no-progress="<?php esc_attr_e( 'The scanner made no progress in this step. Progress is retained; retry once or review the host limits.','site-internals' ); ?>"
                    data-working-state-missing="<?php esc_attr_e( 'Required working data is missing. Previous reports are preserved; cancel and start a fresh scan if necessary.','site-internals' ); ?>"
                    data-storage-unavailable="<?php esc_attr_e( 'The server could not save this step. Check diagnostic storage or server resource limits.','site-internals' ); ?>"
                    data-capability="<?php esc_attr_e( 'The required permission is unavailable.','site-internals' ); ?>"
                    data-auth="<?php esc_attr_e( 'Request rejected. Refresh to renew the WordPress session and nonce.','site-internals' ); ?>"
                    data-http="<?php esc_attr_e( 'Unexpected HTTP response:','site-internals' ); ?>"
                    data-step="<?php esc_attr_e( 'One step saved. Use Next step or Resume scan.','site-internals' ); ?>">
                    <?php
                    if ('vulnerability_nvd' === $phase&&(int) ($session['nvd_next_at']??0)>time()) {
                        esc_html_e( 'Waiting for the next permitted NVD request…','site-internals' );
                    }
                    ?>
</p>
            <?php endif; ?>
            <details class="wpi-core-session-detail">
                <summary class="wpi-session-toggle">
                    <span class="wpi-session-toggle-closed"><?php esc_html_e( 'Session details','site-internals' ); ?></span>
                    <span class="wpi-session-toggle-open"><?php esc_html_e( 'Hide session details','site-internals' ); ?></span>
                </summary>
                <div class="wpi-core-detailbody wpi-session-detail-body">
                    <?php if ($stages) : ?>
                        <div class="wpi-session-pipeline">
                            <div class="wpi-session-pipeline-head">
                                <span class="wpi-session-pipeline-label"><?php esc_html_e( 'Stage pipeline','site-internals' ); ?></span>
                                <span class="wpi-session-pipeline-legend">
                                    <?php
                                    echo esc_html(
                                        sprintf(
                                            /* translators: 1: completed stage count, 2: total stage count, 3: unavailable stage count. */
                                            __( '%1$d / %2$d stages completed · %3$d unavailable','site-internals' ),
                                            $completed_stages,
                                            $total_stages,
                                            $unavailable_stages
                                        )
                                    );
                                    ?>
                                </span>
                            </div>
                            <div class="wpi-session-stages" data-cols="<?php echo esc_attr( (string) count( $stages ) ); ?>">
                                <?php
                                foreach ($stages as $idx=>$stage_def) :
                                    $stage_state='pending';
                                    $stage_key=$stage_def[2]??'';
                                    if ($active) {
                                        if ($current_stage_idx>=0&&$idx<$current_stage_idx) {
                                            $stage_state='done';
                                        } elseif ($idx===$current_stage_idx) {
                                            $stage_state='running';
                                        }
                                    } elseif ('complete' === $phase) {
                                        $stage_state='done';
                                        if ('integrity' === $stage_key&&0 === $expected&&0 === $inventory_entries) {
                                            $stage_state='unavailable';
                                        } elseif ('nvd' === $stage_key&&!array_key_exists( 'nvd_received',$session )) {
                                            $stage_state='unavailable';
                                        }
                                    } elseif ($idx<$completed_stages) {
                                        $stage_state='done';
                                    }
                                    ?>
                                    <div class="wpi-session-stage" data-state="<?php echo esc_attr( $stage_state ); ?>">
                                        <span class="wpi-session-stage-name"><?php echo esc_html( (string) ($idx+1).'. '.$stage_def[0] ); ?></span>
                                        <span class="wpi-session-stage-icon" aria-hidden="true"><?php echo esc_html( $stage_icons[$stage_state]??'○' ); ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="wpi-session-cards" data-cols="<?php echo esc_attr( (string) $card_count ); ?>">
                        <section class="wpi-session-card" data-tone="info">
                            <div class="wpi-session-card-head">
                                <h3><?php esc_html_e( 'Run overview','site-internals' ); ?></h3>
                                <span class="wpi-session-pill wpi-session-pill-mono" data-tone="muted">WP <span data-core-field="version"><?php echo esc_html( isset( $session['version'] )&&is_scalar( $session['version'] )?(string) $session['version']:__( 'N/A','site-internals' ) ); ?></span></span>
                            </div>
                            <dl class="wpi-session-kv">
                                <div><dt><?php esc_html_e( 'Mode','site-internals' ); ?></dt><dd><?php echo esc_html( self::mode_name( $mode ) ); ?></dd></div>
                                <div><dt><?php esc_html_e( 'Started','site-internals' ); ?></dt><dd data-core-field="started_at"><?php echo esc_html( DateDisplay::format( $session['started_at']??null ) ); ?></dd></div>
                                <div><dt><?php esc_html_e( 'Last saved','site-internals' ); ?></dt><dd data-core-field="updated_at"><?php echo esc_html( DateDisplay::format( $session['updated_at']??null ) ); ?></dd></div>
                            </dl>
                        </section>

                        <section class="wpi-session-card" data-tone="<?php echo $unavailable_stages>0?'warning':'success'; ?>">
                            <div class="wpi-session-card-head">
                                <h3><?php esc_html_e( 'Stage coverage','site-internals' ); ?></h3>
                                <?php if ($unavailable_stages>0) : ?>
                                    <span class="wpi-session-pill" data-tone="warning">
                                        <?php
                                        echo esc_html(
                                            sprintf(
                                                /* translators: Number of unavailable stages. */
                                                __( '%d unavailable','site-internals' ),
                                                $unavailable_stages
                                            )
                                        );
                                        ?>
                                    </span>
                                <?php else : ?>
                                    <span class="wpi-session-pill" data-tone="<?php echo $active?'info':'success'; ?>"><?php echo esc_html( $active?__( 'In progress','site-internals' ):__( 'Complete','site-internals' ) ); ?></span>
                                <?php endif; ?>
                            </div>
                            <dl class="wpi-session-kv">
                                <div><dt><?php esc_html_e( 'Stages completed','site-internals' ); ?></dt><dd><span data-core-field="completed_stages"><?php echo esc_html( (string) $completed_stages ); ?></span><?php if ($total_stages>0) : ?> / <?php echo esc_html( (string) $total_stages ); ?><?php endif; ?></dd></div>
                                <div><dt><?php esc_html_e( 'Saved steps','site-internals' ); ?></dt><dd data-core-field="saved_steps"><?php echo esc_html( (string) $saved_steps ); ?></dd></div>
                                <div><dt><?php esc_html_e( 'Core inventory','site-internals' ); ?></dt><dd><span data-core-field="inventory_entries"><?php echo esc_html( number_format_i18n( $inventory_entries ) ); ?></span></dd></div>
                            </dl>
                        </section>

                        <?php if ($has_file) : ?>
                            <section class="wpi-session-card" data-tone="<?php echo in_array( $phase,array('file_survey','file_finalize'),true )?'info':'success'; ?>">
                                <div class="wpi-session-card-head">
                                    <h3><?php esc_html_e( 'Filesystem survey','site-internals' ); ?></h3>
                                    <span class="wpi-session-pill" data-tone="<?php echo in_array( $phase,array('file_survey','file_finalize'),true )?'info':'success'; ?>"><?php echo esc_html( in_array( $phase,array('file_survey','file_finalize'),true )?__( 'Scanning…','site-internals' ):__( 'Complete','site-internals' ) ); ?></span>
                                </div>
                                <dl class="wpi-session-kv">
                                    <div><dt><?php esc_html_e( 'Paths visited','site-internals' ); ?></dt><dd data-core-field="file_entries"><?php echo esc_html( number_format_i18n( $file_entries ) ); ?></dd></div>
                                    <div><dt><?php esc_html_e( 'Data read','site-internals' ); ?></dt><dd data-core-bytes="file_bytes"><?php echo esc_html( $file_bytes_human ); ?></dd></div>
                                    <div><dt><?php esc_html_e( 'Exact bytes','site-internals' ); ?></dt><dd class="wpi-session-mono-muted"><span data-core-field="file_bytes"><?php echo esc_html( number_format_i18n( $file_bytes ) ); ?></span> B</dd></div>
                                </dl>
                            </section>
                        <?php endif; ?>

                        <?php if ($has_nvd) : ?>
                            <section class="wpi-session-card" data-tone="<?php echo 'vulnerability_nvd' === $phase?'info':(array_key_exists( 'nvd_received',$session )?'info':'muted'); ?>">
                                <div class="wpi-session-card-head">
                                    <h3><?php esc_html_e( 'NVD advisory lookup','site-internals' ); ?></h3>
                                    <span class="wpi-session-pill wpi-session-pill-mono" data-tone="<?php echo array_key_exists( 'nvd_received',$session )?'success':'muted'; ?>"><?php echo esc_html( array_key_exists( 'nvd_received',$session )?$nvd_received.' / '.$nvd_total_label:__( 'Pending','site-internals' ) ); ?></span>
                                </div>
                                <dl class="wpi-session-kv">
                                    <div><dt><?php esc_html_e( 'Records read','site-internals' ); ?></dt><dd><span data-core-field="nvd_received"><?php echo esc_html( (string) $nvd_received ); ?></span> / <span data-core-field="nvd_total"><?php echo esc_html( $nvd_total_label ); ?></span></dd></div>
                                    <div><dt><?php esc_html_e( 'Pages fetched','site-internals' ); ?></dt><dd data-core-field="nvd_pages"><?php echo esc_html( (string) $nvd_pages ); ?></dd></div>
                                    <div><dt><?php esc_html_e( 'Reported total','site-internals' ); ?></dt><dd data-core-field="nvd_total"><?php echo esc_html( $nvd_total_label ); ?></dd></div>
                                </dl>
                            </section>
                        <?php endif; ?>
                    </div>

                    <?php if ($active&&$network&&is_string( $session['scan_id']??null )) : ?>
                        <p class="wpi-session-note"><?php esc_html_e( 'Next step advances one bounded request, not an entire stage. Saved step counts from older releases were not recorded. Cancelling leaves previous completed reports intact. A finished scan may contain incomplete or unavailable results. The unavailable count includes incomplete observations even when a warning was recorded.','site-internals' ); ?></p>
                    <?php elseif ('invalidated' === $phase) : ?>
                        <p class="wpi-session-note"><?php esc_html_e( 'The installed version or locale changed. Start another scan; previous evidence remains dated.','site-internals' ); ?></p>
                    <?php endif; ?>
                </div>
            </details>
        </section>
        <?php
    }
    /**
     * Provider reason.
     *
     * @param array $attempt Attempt.
     * @return string
     */
    private static function provider_reason(array $attempt): string
    {
        $labels=array(
            'invalid_envelope'=>__( 'Unexpected API response envelope','site-internals' ),
            'provider_error'=>__( 'Provider reported an API error','site-internals' ),
            'missing_product_data'=>__( 'No product data returned; coverage unknown','site-internals' ),
            'version_mismatch'=>__( 'Returned product version could not be matched','site-internals' ),
            'missing_advisory_list'=>__( 'Expected advisory list missing','site-internals' ),
            'null_advisory_list'=>__( 'The provider replied for this version but returned no advisory list. Coverage remains unverified.','site-internals' ),
            'unconfirmed_product'=>__( 'A null list did not identify the requested core version','site-internals' ),
            'complete'=>__( 'All reported NVD pages observed','site-internals' ),
            'invalid_advisory_list'=>__( 'Invalid advisory list type','site-internals' ),
            'record_limit'=>__( 'Provider record limit exceeded','site-internals' ),
            'invalid_timestamp'=>__( 'Missing or invalid provider timestamp','site-internals' ),
            'empty_body'=>__( 'Empty response body','site-internals' ),
            'invalid_json'=>__( 'Response was not supported JSON','site-internals' ),
            'response_limit'=>__( 'Response exceeded the safe size limit','site-internals' ),
            'invalid_nvd_page'=>__( 'NVD pagination or response format could not be validated','site-internals' ),
            'more_pages'=>__( 'More NVD pages remain; use a vulnerability scan to retrieve them','site-internals' ),
            'last_page'=>__( 'Last page observed','site-internals' ),
            'inconsistent'=>__( 'NVD result set changed or contained duplicate records','site-internals' ),
            'page_failed'=>__( 'A later NVD page was unavailable; earlier observations retained','site-internals' ),
            'page_limit'=>__( 'Maximum pages reached; coverage incomplete','site-internals' ),
            'storage_limit'=>__( 'Local report capacity reached; coverage incomplete','site-internals' ),
        );
        return $labels[$attempt['reason']??'']??'';
    }
    /**
     * Provider labels.
     *
     * @return array
     */
    private static function provider_labels(): array
    {
        return array('parsed'=>__( 'Response parsed','site-internals' ),'no_advisory_list'=>__( 'No advisory list returned','site-internals' ),'partial'=>__( 'Partial response','site-internals' ),'stale'=>__( 'Parsed; source timestamp stale','site-internals' ),'unreachable'=>__( 'Connection unavailable','site-internals' ),'http_error'=>__( 'HTTP error','site-internals' ),'rate_limited'=>__( 'Rate limited','site-internals' ),'invalid_response'=>__( 'Unsupported or invalid response','site-internals' ),'unsupported_version'=>__( 'Version not supported','site-internals' ),'not_tested'=>__( 'Not tested','site-internals' ));
    }
    /**
     * Manual advisory links.
     */
    private static function manual_advisory_links(): void
    {
        ?>
        <div class="wpi-core-links" id="wpi-advisory-reference-links">
            <a href="https://www.wordfence.com/threat-intel/vulnerabilities/wordpress-core" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Wordfence core advisories','site-internals' ); ?></a>
            <a href="https://www.patchstack.com/database/wordpress/wordpress/wordpress/vulnerabilities" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Patchstack core advisories','site-internals' ); ?></a>
            <a href="https://nvd.nist.gov/vuln/search" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'NVD search','site-internals' ); ?></a>
            <a href="https://www.wpvulnerability.com/sources/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'WPVulnerability sources','site-internals' ); ?></a>
        </div>
        <?php
    }
    /**
     * Providers.
     *
     * @param array $state State.
     */
    public static function providers(array $state): void
    {
        if (!CoreAudit::network_access()) {
return;
        }
        $names=array('wpvulnerability'=>'WPVulnerability','nvd'=>'NIST NVD');
        $labels=self::provider_labels();
        ?>
        <details class="wpi-core-provider-details"><summary><?php esc_html_e( 'Advisory providers','site-internals' ); ?></summary>
            <div class="wpi-core-detailbody">
                <p><?php esc_html_e( 'Verify a provider from this server without advancing a scan or replacing saved findings. Only the installed core version is sent. WordPress HTTP hooks may affect the response.','site-internals' ); ?></p>
                <?php
                foreach ($names as $provider=>$name) :
                    $attempt=$state['providers'][$provider]??null;
$status=$attempt['state']??'not_tested';
if (!isset( $labels[$status] )) {
$status='not_tested';
                    }
                    ?>
                    <div class="wpi-core-provider" id="wpi-provider-<?php echo esc_html( $provider ); ?>" data-state="<?php echo esc_html( $status ); ?>" data-reason="<?php echo esc_html( is_array( $attempt )&&self::provider_reason( $attempt )!==''?($attempt['reason']??''):'' ); ?>" data-attempt="<?php echo esc_html( $attempt['attempt_id']??'' ); ?>">
                        <div><strong><?php echo esc_html( $name ); ?></strong><p><?php echo esc_html( $labels[$status] ); ?>
                        <?php
                        if (isset( $attempt['http_status'] )) {
echo ' · HTTP '.esc_html( (int) $attempt['http_status'] );}
?>
</p>
                        <?php
                        if (is_array( $attempt )&&self::provider_reason( $attempt )!=='') :
?>
<p><?php echo esc_html( self::provider_reason( $attempt ) ); ?></p><?php endif; ?>
                        <?php
                        if (isset( $attempt['received'],$attempt['total'] )) :
?>
<p class="wpi-muted"><?php echo esc_html( sprintf( TextCatalog::get( '%d / %d records observed · %d page(s)' ),$attempt['received'],$attempt['total'],$attempt['pages']??1 ) ); ?></p><?php endif; ?>
                        <?php
                        if (isset( $attempt['checked_at'] )) :
?>
<p class="wpi-muted"><?php echo esc_html( DateDisplay::format( $attempt['checked_at'] ).' · '.($attempt['version']??__( 'Unknown version','site-internals' )) ); ?></p><?php endif; ?></div>
                        <?php self::start_form(); ?><input type="hidden" name="wpi_choice" value="<?php echo esc_html( $provider ); ?>">
                        <?php
                        self::button( 'core_audit_provider_probe',__( 'Verify','site-internals' ) );
echo '</form>';
?>
                    </div>
                <?php endforeach; ?>
                <p><?php esc_html_e( 'Automatic checks use only WPVulnerability and NVD. The aggregator may attribute records to Wordfence, Patchstack, WPScan, CVE, EUVD and JVN. External references open in your browser for manual verification; no feed is downloaded and no API key is required.','site-internals' ); ?></p>
                <?php self::manual_advisory_links(); ?>
                <p><?php esc_html_e( 'This product uses data from the NVD API but is not endorsed or certified by the NVD.','site-internals' ); ?></p>
            </div>
        </details>
        <?php
    }
    /**
     * Links.
     *
     * @param array $finding Finding.
     */
    public static function links(array $finding): void
    {
        $id=$finding['check_id'];
        if (!in_array( $id,CoreAudit::CATEGORIES,true )) {
return;
        }
        ?>
        <div class="wpi-core-links">
            <?php
            if (CoreAudit::network_access() || !in_array( $id,\UIBMS\WPInternals\Diagnostics\CoreAccess::NETWORK_CHECKS,true )) :
?>
<a href="<?php echo esc_url( self::url( array('wpi_history'=>$id,'wpi_category'=>$id),'#wpi-core-history' ) ); ?>"><?php esc_html_e( 'Saved check history','site-internals' ); ?></a><?php endif; ?>
            <?php
            if (isset( self::REPORTS[$id] )&&('core.audit_cron' === $id||CoreAudit::network_access())) :
$key=self::REPORTS[$id];
?>
                <a href="<?php echo esc_url( self::url( array('wpi_detail'=>$key,'wpi_category'=>$id),'#wpi-core-report' ) ); ?>"><?php esc_html_e( 'Open saved detailed report','site-internals' ); ?></a>
            <?php endif; ?>
            <?php
            if (in_array( $id,array('core.audit_integrity','core.audit_permissions'),true )&&CoreAudit::network_access()) :
?>
<a href="<?php echo esc_url( self::url( array('wpi_detail'=>'file_latest','wpi_category'=>$id),'#wpi-core-report' ) ); ?>"><?php esc_html_e( 'File changes and recursive permissions','site-internals' ); ?></a><?php endif; ?>
            <?php
            if (in_array( $id,array('core.audit_security','core.audit_roles'),true )&&CoreAudit::network_access()&&current_user_can( 'list_users' )) :
?>
<a href="<?php echo esc_url( self::url( array('wpi_detail'=>'security_latest','wpi_category'=>$id),'#wpi-core-report' ) ); ?>"><?php esc_html_e( 'Advanced security and account privileges','site-internals' ); ?></a><?php endif; ?>
            <?php
            if ('core.audit_vulnerabilities' === $id) :
?>
<a href="https://www.wpvulnerability.com/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Advisory source: WPVulnerability','site-internals' ); ?></a><?php endif; ?>
            <?php
            if ('core.audit_functionality' === $id&&CoreAudit::network_access()) :
?>
<a href="<?php echo esc_url( self::url( array('wpi_detail'=>'functions','wpi_category'=>$id),'#wpi-core-report' ) ); ?>"><?php esc_html_e( 'Open internal function tests','site-internals' ); ?></a><?php endif; ?>
            <?php
            if (in_array( $id,array('core.audit_cron','core.audit_functionality','core.audit_urls'),true )&&current_user_can( 'view_site_health_checks' )) :
?>
<a href="<?php echo esc_url( admin_url( 'admin.php?page=wp-internals&wpi_view=health' ) ); ?>"><?php esc_html_e( 'Related native Site Health tests','site-internals' ); ?></a><?php endif; ?>
        </div>
        <?php
    }
    /**
     * Row.
     *
     * @param array $values Values.
     */
    private static function row(array $values): void
    {
 echo '<tr>';
foreach ($values as $v) {
echo '<td>'.esc_html( is_scalar( $v )?$v:__( 'Not available','site-internals' ) ).'</td>';
    }echo '</tr>'; }
    /**
     * Table start.
     *
     * @param array $headers Headers.
     */
    private static function table_start(array $headers): void
    {
 echo '<div class="wpi-core-table-scroll"><table class="wpi-core-table"><thead><tr>';
foreach ($headers as $h) {
echo '<th scope="col">'.esc_html( $h ).'</th>';
    }echo '</tr></thead><tbody>'; }
    /**
     * Table end.
     */
    private static function table_end(): void {
 echo '</tbody></table></div>'; }
    /**
     * Paginate.
     *
     * @param array  $rows Rows.
     * @param string $detail Detail.
     * @param string $category Category.
     * @param string $filter Filter.
     * @return array
     */
    private static function paginate(array $rows,string $detail,string $category,string $filter): array
    {
        $requested=RequestInput::get( 'wpi_page','1' );
        $page=is_string( $requested )&&preg_match( '/\A[1-9]\d{0,3}\z/D',$requested )?(int) $requested:1;
        $pages=max( 1,(int) ceil( count( $rows )/50 ) );
$page=min( $page,$pages );
        $links=array('wpi_detail'=>$detail,'wpi_category'=>$category,'wpi_filter'=>$filter);
        echo '<div class="wpi-core-pagination"><span>'.esc_html( sprintf( TextCatalog::get( '%d records · Page %d of %d' ),count( $rows ),$page,$pages ) ).'</span>';
        if ($page>1) {
echo '<a href="'.esc_url( self::url( $links+array('wpi_page'=>$page-1),'#wpi-core-report' ) ).'">'.esc_html( __( 'Previous','site-internals' ) ).'</a>';
        }
        if ($page<$pages) {
echo '<a href="'.esc_url( self::url( $links+array('wpi_page'=>$page+1),'#wpi-core-report' ) ).'">'.esc_html( __( 'Next','site-internals' ) ).'</a>';
        }
        echo '</div>';
        return array_slice( $rows,($page-1)*50,50,true );
    }
    /**
     * Integrity.
     *
     * @param array  $report Report.
     * @param string $key Key.
     */
    private static function integrity(array $report,string $key): void
    {
        $category='core.audit_integrity';
        $filter=RequestInput::get( 'wpi_filter','issues' );
        if (!is_string( $filter )||!in_array( $filter,array('issues','all','matching','unexpected'),true )) {
$filter='issues';
        }
        echo '<p>'.esc_html( sprintf( TextCatalog::get( 'Expected files: %d; matching: %d; modified: %d; missing: %d; unverified: %d; unexpected observations: %d.' ),$report['expected_count']??0,$report['counts']['matching']??0,$report['counts']['modified']??0,$report['counts']['missing']??0,$report['counts']['unverified']??0,$report['unexpected_total']??0 ) ).'</p>';
        $complete=\UIBMS\WPInternals\Diagnostics\CoreIntegrityScan::complete( $report );
        echo '<p class="wpi-muted" data-integrity-coverage="'.($complete?'complete':'partial').'">'.esc_html( $complete?__( 'Checksum and inventory coverage complete within the bounded scope.','site-internals' ):__( 'Incomplete coverage: an observed warning can coexist with unverified files or inventory. Do not treat omitted observations as clean results.','site-internals' ) ).'</p>';
        echo '<p class="wpi-muted">'.esc_html( __( 'Root and WordPress core directories only. Content, plugins, themes, configuration file contents and arbitrary external paths are excluded. Results are an incremental snapshot, not independent malware detection.','site-internals' ) ).'</p>';
        echo '<div class="wpi-core-links">';
        foreach (array('issues'=>__( 'Nonmatching / unverified / permissions','site-internals' ),'all'=>__( 'All expected results','site-internals' ),'matching'=>__( 'Matching','site-internals' ),'unexpected'=>__( 'Unexpected entries','site-internals' )) as $f=>$label) {
echo '<a href="'.esc_url( self::url( array('wpi_detail'=>$key,'wpi_category'=>$category,'wpi_filter'=>$f),'#wpi-core-report' ) ).'"'.($filter===$f?' aria-current="true"':'').'>'.esc_html( $label ).'</a>';
        }
        echo '</div>';
        $rows=array();
        if ('unexpected' === $filter) {
$rows=is_array( $report['unexpected']??null )?$report['unexpected']:array();
        } elseif (is_array( $report['results']??null )) {
$flagged=array_fill_keys( is_array( $report['world_writable']??null )?$report['world_writable']:array(),true );
foreach ($report['results'] as $path=>$result) {
if ('all' === $filter||('matching' === $filter&&'matching' === $result)||('issues' === $filter&&('matching' !== $result||isset( $flagged[$path] )))) {
$rows[$path]=$result;
        }
} }
        $page=self::paginate( $rows,$key,$category,$filter );
        self::table_start( array(__( 'Relative core path','site-internals' ),__( 'Observation','site-internals' ),__( 'World writable','site-internals' )) );
        $world=is_array( $report['world_writable']??null )?array_fill_keys( $report['world_writable'],true ):array();
        foreach ($page as $path=>$result) {
self::row( array($path,$result,'unexpected' === $filter?__( 'Not assessed','site-internals' ):(isset( $world[$path] )?__( 'Yes','site-internals' ):__( 'Not flagged','site-internals' ))) );
        }
        self::table_end();
        if (!$rows) {
echo '<p class="wpi-muted">'.esc_html( __( 'No retained entries in this filter. Check the report completeness before drawing a conclusion.','site-internals' ) ).'</p>';
        }
    }
    /**
     * Vulnerabilities.
     *
     * @param array  $report Report.
     * @param string $key Key.
     */
    private static function vulnerabilities(array $report,string $key): void
    {
        $rows=is_array( $report['advisories']??null )?$report['advisories']:array();
        echo '<p>'.esc_html( sprintf( TextCatalog::get( '%d advisory records reported for the stored core version.' ),count( $rows ) ) ).' ';
        echo esc_html( !empty( $report['fresh'] )&&empty( $report['partial'] )?__( 'Recorded response complete within its scope.','site-internals' ):__( 'Provider data is stale or incomplete.','site-internals' ) ).'</p>';
        if (isset( $report['provider_attempts'] )&&is_array( $report['provider_attempts'] )) {
            echo '<div class="wpi-core-provider-summary">';
            foreach ($report['provider_attempts'] as $attempt) {
if (is_array( $attempt )) {
                echo '<p>'.esc_html( ('nvd' === $attempt['provider']?'NVD':'WPVulnerability').' · '.(self::provider_labels()[$attempt['state']??'']??__( 'Unknown response','site-internals' )).' · '.DateDisplay::format( $attempt['checked_at']??null ) );
                if (isset( $attempt['received'],$attempt['total'] )) {
echo ' · '.esc_html( sprintf( TextCatalog::get( '%d / %d records, %d pages' ),$attempt['received'],$attempt['total'],$attempt['pages']??1 ) );
                }
                $reason=self::provider_reason( $attempt );
if ('' !== $reason) {
echo ' · '.esc_html( $reason );
                }
                echo '</p>';
            }
            }
            echo '</div>';
        }
        if (isset( $report['source_updated'] )&&is_int( $report['source_updated'] )) {
echo '<p class="wpi-muted">'.esc_html( sprintf( (($report['timestamp_kind']??'')==='response_generated'?TextCatalog::get( 'NVD response generated: %s' ):TextCatalog::get( 'Provider data timestamp: %s' )),DateDisplay::format( $report['source_updated'] ) ) ).'</p>';
        }
        echo '<p class="wpi-muted">'.esc_html( __( 'Known version-level advisory candidates, not proof of exploitability or compromise. Product/configuration prerequisites may apply. CVSS and CISA KEV indicators reflect reported data; review vendor patches. NVD response generation time does not certify database freshness. No report is a security guarantee.','site-internals' ) ).'</p>';
        $page=self::paginate( $rows,$key,'core.audit_vulnerabilities','all' );
        self::table_start( array(__( 'Advisory','site-internals' ),__( 'CVSS','site-internals' ),__( 'Affected range','site-internals' ),__( 'References','site-internals' )) );
        foreach ($page as $entry) {
            if (!is_array( $entry )) {
continue;
            }
            $range=trim( ($entry['min_operator']??'').' '.($entry['min_version']??'').' '.($entry['max_operator']??'').' '.($entry['max_version']??'') );
            $range='' !== $range?$range:__( 'Version-specific provider match','site-internals' );
            echo '<tr><td><strong>'.esc_html( $entry['name']??'' ).'</strong>';
            if (is_array( $entry['cves']??null )&&$entry['cves']) {
echo '<div>'.esc_html( implode( ', ',$entry['cves'] ) ).'</div>';
            }
            if (!empty( $entry['providers'] )&&is_array( $entry['providers'] )) {
echo '<div class="wpi-muted">'.esc_html( implode( ', ',$entry['providers'] ) ).'</div>';
            }
            if (!empty( $entry['origins'] )&&is_array( $entry['origins'] )) {
echo '<div class="wpi-muted">'.esc_html( sprintf( TextCatalog::get( 'Referenced sources: %s' ),implode( ', ',$entry['origins'] ) ) ).'</div>';
            }
            if (!empty( $entry['kev'] )) {
echo '<div class="wpi-core-kev">'.esc_html( __( 'CISA known exploited','site-internals' ) ).'</div>';
            }
            echo '</td><td>'.esc_html( $entry['score']??__( 'Not scored','site-internals' ) );
            if (isset( $entry['epss'] )&&(is_float( $entry['epss'] )||is_int( $entry['epss'] ))) {
echo '<div class="wpi-muted">'.esc_html( sprintf( TextCatalog::get( 'EPSS %s%%' ),number_format_i18n( $entry['epss']*100,1 ) ) ).'</div>';
            }
            echo '</td><td>'.esc_html( $range );
            if (($entry['unfixed']??null)===true) {
echo '<div>'.esc_html( __( 'No known fix reported','site-internals' ) ).'</div>';
            }
            echo '</td><td>';
            $links=array_merge( array($entry['link']??null),is_array( $entry['references']??null )?$entry['references']:array() );
            foreach (array_unique( array_filter( $links,'is_string' ) ) as $url) {
                if (strpos( $url,'https://' )!==0) {
continue;
                }
                echo '<a href="'.esc_url( $url ).'" target="_blank" rel="noopener noreferrer">'.esc_html( __( 'Advisory reference','site-internals' ) ).'</a> ';
            }
            echo '</td></tr>';
        }
        self::table_end();
    }
    /**
     * File survey.
     *
     * @param array  $r R.
     * @param string $key Key.
     */
    private static function file_survey(array $r,string $key): void
    {
        $category='core.audit_permissions';
$counts=$r['counts']??array();
        echo '<div class="wpi-core-links"><a href="'.esc_url( self::url( array('wpi_detail'=>'file_latest','wpi_category'=>$category),'#wpi-core-report' ) ).'">'.esc_html( __( 'Latest survey','site-internals' ) ).'</a><a href="'.esc_url( self::url( array('wpi_detail'=>'file_usable','wpi_category'=>$category),'#wpi-core-report' ) ).'">'.esc_html( __( 'Last complete survey','site-internals' ) ).'</a></div>';
        echo '<p>'.esc_html( !empty( $r['complete'] )?__( 'Core filesystem survey complete within its scope.','site-internals' ):__( 'Core filesystem survey incomplete; unavailable evidence remains unknown.','site-internals' ) ).'</p>';
        echo '<p class="wpi-muted">'.esc_html( __( 'Scope: standard root core files and recursive wp-admin/wp-includes. No uploads, plugin/theme files, configuration contents, unrelated root files or followed symbolic links. SHA-256 based fingerprints compare local contents (files over 8 MiB use fixed-size chunk fingerprints); official checksum verification remains a separate report. Mode bits and process access do not establish ACLs or hosting-account isolation.','site-internals' ) ).'</p>';
        echo '<p>'.esc_html( sprintf( TextCatalog::get( '%d paths observed · %d files hashed · %d hashes unavailable · %d permission/access observations' ),$counts['survey_paths']??0,$counts['survey_hashed']??0,$counts['survey_hash_unverified']??0,$r['issue_total']??0 ) ).'</p>';
        $reasons=array('root_changed'=>__( 'Installation root changed or unavailable','site-internals' ),'entry_unavailable'=>__( 'A path was unavailable','site-internals' ),'entry_changed'=>__( 'An entry changed during observation','site-internals' ),'directory_changed'=>__( 'Directory changed during inventory','site-internals' ),'directory_unavailable'=>__( 'Directory unavailable','site-internals' ),'directory_listing_limit'=>__( 'Directory listing limit reached','site-internals' ),'directory_limit'=>__( 'Directory count limit reached','site-internals' ),'entry_limit'=>__( 'Entry limit reached','site-internals' ),'snapshot_limit'=>__( 'Snapshot size limit reached','site-internals' ),'unsupported_path'=>__( 'Unsupported relative path','site-internals' ),'unfollowed_entry'=>__( 'Symbolic link or special file not followed','site-internals' ));
        if (isset( $reasons[$r['reason']??''] )) {
echo '<p class="wpi-muted">'.esc_html( $reasons[$r['reason']] ).'</p>';
        }
        $comparison=$r['comparison']??'no_baseline';
        $labels=array('no_baseline'=>__( 'No earlier comparable complete survey; a complete result establishes the baseline.','site-internals' ),'incompatible'=>__( 'Earlier baseline belongs to a different core version, locale or installation identity; no direct comparison.','site-internals' ),'complete'=>__( 'Compared with the last complete survey of this version and locale.','site-internals' ),'partial'=>__( 'Partial comparison. Missing entries are not classified as removed when inventory coverage is incomplete.','site-internals' ));
        echo '<p>'.esc_html( $labels[$comparison]??$labels['no_baseline'] ).'</p>';
        if (in_array( $comparison,array('complete','partial'),true )) {
            $c=$r['change_counts']??array();
            echo '<p>'.esc_html( sprintf( TextCatalog::get( 'Baseline: %s · %d changed paths (%d added, %d removed, %d content, %d mode, %d type, %d access/ownership observations). Categories can overlap.' ),DateDisplay::format( $r['baseline_at']??null ),$r['change_total']??0,$c['added']??0,$c['removed']??0,$c['content']??0,$c['mode']??0,$c['type']??0,$c['access']??0 ) ).'</p>';
        }
        if (!empty( $r['details_limited'] )) {
echo '<p class="wpi-muted">'.esc_html( __( 'Detail retention limited to 1,000 entries per list; aggregate counts include all observed entries.','site-internals' ) ).'</p>';
        }
        $filter=RequestInput::get( 'wpi_filter','permissions' );
if (!is_string( $filter )||!in_array( $filter,array('permissions','changes'),true )) {
$filter='permissions';
        }
        echo '<div class="wpi-core-links">';
        foreach (array('permissions'=>__( 'Permission observations','site-internals' ),'changes'=>__( 'File changes','site-internals' )) as $f=>$label) {
echo '<a href="'.esc_url( self::url( array('wpi_detail'=>$key,'wpi_category'=>$category,'wpi_filter'=>$f),'#wpi-core-report' ) ).'"'.($filter===$f?' aria-current="true"':'').'>'.esc_html( $label ).'</a>';
        }
        echo '</div>';
        $rows=$r['changes' === $filter?'changes':'issues']??array();
        $names=array('added'=>__( 'Added','site-internals' ),'removed'=>__( 'Removed','site-internals' ),'content'=>__( 'Content fingerprint changed','site-internals' ),'mode'=>__( 'Mode changed','site-internals' ),'type'=>__( 'Entry type changed','site-internals' ),'access'=>__( 'Access/ownership observations changed','site-internals' ),'world_write'=>__( 'Other-write mode','site-internals' ),'group_write'=>__( 'Group-write mode','site-internals' ),'owner_difference'=>__( 'Owner differs from root','site-internals' ),'group_difference'=>__( 'Group differs from root','site-internals' ),'unreadable'=>__( 'Unreadable to PHP','site-internals' ),'owner_unknown'=>__( 'Ownership unavailable','site-internals' ),'hash_unverified'=>__( 'Fingerprint unavailable','site-internals' ),'symlink'=>__( 'Symbolic link not followed','site-internals' ),'special'=>__( 'Special entry not opened','site-internals' ),'unknown'=>__( 'Entry not verified','site-internals' ));
        $page=self::paginate( $rows,$key,$category,$filter );
        self::table_start( 'changes' === $filter?array(__( 'Relative core path','site-internals' ),__( 'Changes','site-internals' )):array(__( 'Relative core path','site-internals' ),__( 'Type','site-internals' ),__( 'Mode','site-internals' ),__( 'Observations','site-internals' )) );
        foreach ($page as $path=>$row) {
            $types='changes' === $filter?$row:$row[2];
$description=array();
foreach ($types as $t) {
$description[]=$names[$t]??__( 'Unverified','site-internals' );
            }
            if ('changes' === $filter) {
self::row( array($path,implode( ' · ',$description )) );
            } else {
self::row( array($path,$row[0],is_int( $row[1] )?sprintf( '%04o',$row[1] ):__( 'Not available','site-internals' ),implode( ' · ',$description )) );
            }
        }
        self::table_end();
        if (!$rows) {
echo '<p class="wpi-muted">'.esc_html( __( 'No retained observations in this view. Review comparison and coverage before drawing conclusions.','site-internals' ) ).'</p>';
        }
        if (is_array( $r['fixed_path_sample']??null )) {
            echo '<details class="wpi-core-history-row"><summary>'.esc_html( __( 'Selected installation paths (nonrecursive sample)','site-internals' ) ).'</summary>';
            echo '<p class="wpi-muted">'.esc_html( __( 'The original fixed-path check includes configuration mode metadata and selected content directories without reading their contents.','site-internals' ) ).'</p>';
            $sample=array('check_id'=>'core.audit_permissions','status'=>'information','code'=>'core_audit_permission_observed','source'=>'wordpress','scope'=>'site','confidence'=>'limited','evidence'=>wp_json_encode( $r['fixed_path_sample'] ),'measured_at'=>$r['completed_at']??'');
            self::table_start( array(__( 'Measurement','site-internals' ),__( 'Value','site-internals' ),__( 'Explanation','site-internals' )) );
            foreach (DiagnosticPresentation::rows( $sample ) as $row) {
self::row( array_slice( $row,0,3 ) );
            }
            self::table_end();
echo '</details>';
        }
        echo '<p class="wpi-muted">'.esc_html( __( 'Differences are observations, not proof of compromise. No files or permissions were changed.','site-internals' ) ).'</p>';
    }
    /**
     * Security report.
     *
     * @param array $r R.
     */
    private static function security_report(array $r): void
    {
        $category='core.audit_security';
        echo '<div class="wpi-core-links"><a href="'.esc_url( self::url( array('wpi_detail'=>'security_latest','wpi_category'=>$category),'#wpi-core-report' ) ).'">'.esc_html( __( 'Latest security survey','site-internals' ) ).'</a><a href="'.esc_url( self::url( array('wpi_detail'=>'security_usable','wpi_category'=>$category),'#wpi-core-report' ) ).'">'.esc_html( __( 'Last complete security survey','site-internals' ) ).'</a></div>';
        echo '<p>'.esc_html( !empty( $r['complete'] )?__( 'Security survey complete within its bounded scope.','site-internals' ):__( 'Security survey partial; unavailable observations are not clean results.','site-internals' ) ).'</p>';
        echo '<p class="wpi-muted">'.esc_html( __( 'Stored grants merge roles and individual overrides before runtime authorization. Up to 128 current-site membership records; no network-wide enumeration. Session and application-password metadata row presence does not establish active sessions or valid credentials. No identifiers, credential values, passwords, session payloads or account names are retained.','site-internals' ) ).'</p>';
        foreach (array('policies'=>__( 'Authentication and hardening policies','site-internals' ),'roles'=>__( 'Role definitions','site-internals' ),'members'=>__( 'Membership and direct grants','site-internals' )) as $section=>$title) {
            echo '<h3>'.esc_html( $title ).'</h3>';
            self::table_start( array(__( 'Measurement','site-internals' ),__( 'Observation','site-internals' ),__( 'Scope','site-internals' )) );
            $values=$r[$section]??array();
            // The renderer uses the same fixed field labels and evidence formatter
            // as other diagnostics, in chunks within the Finding contract.
            foreach (array_chunk( is_array( $values )?$values:array(),12,true ) as $chunk) {
                $finding=array('check_id'=>'core.audit_security','status'=>'information','code'=>'core_security_policy_observed','source'=>'core_security_audit','scope'=>'site','confidence'=>'limited','evidence'=>wp_json_encode( $chunk ),'measured_at'=>$r['checked_at']??'');
                foreach (DiagnosticPresentation::rows( $finding ) as $row) {
self::row( array_slice( $row,0,3 ) );
                }
            }
            self::table_end();
        }
        echo '<h3>'.esc_html( __( 'Selected stored primitive grants','site-internals' ) ).'</h3>';
        $caps=array('manage_options'=>__( 'Manage options','site-internals' ),'promote_users'=>__( 'Promote users','site-internals' ),'edit_users'=>__( 'Edit users','site-internals' ),'create_users'=>__( 'Create users','site-internals' ),'delete_users'=>__( 'Delete users','site-internals' ),'remove_users'=>__( 'Remove users','site-internals' ),'install_plugins'=>__( 'Install plugins','site-internals' ),'activate_plugins'=>__( 'Activate plugins','site-internals' ),'update_plugins'=>__( 'Update plugins','site-internals' ),'delete_plugins'=>__( 'Delete plugins','site-internals' ),'edit_plugins'=>__( 'Edit plugins','site-internals' ),'install_themes'=>__( 'Install themes','site-internals' ),'switch_themes'=>__( 'Switch themes','site-internals' ),'edit_themes'=>__( 'Edit themes','site-internals' ),'update_core'=>__( 'Update core','site-internals' ),'manage_network'=>__( 'Manage network','site-internals' ),'unfiltered_html'=>__( 'Unfiltered HTML','site-internals' ));
        self::table_start( array(__( 'Capability','site-internals' ),__( 'Evaluated members with stored grant','site-internals' )) );
        foreach ($caps as $cap=>$label) {
self::row( array($label,$r['capabilities'][$cap]??__( 'Not available','site-internals' )) );
        }
        self::table_end();
        echo '<p class="wpi-muted">'.esc_html( __( 'Filter presence, mode bits and stored grants are observations, not proof of effective policy or external exposure. No login, password-strength, REST, XML-RPC or session validity test was performed. No repairs were made.','site-internals' ) ).'</p>';
    }
    /**
     * Cron context.
     *
     * @param array $r R.
     */
    private static function cron_context(array $r): void
    {
        $c=$r['execution_context']??null;
        echo '<h3>'.esc_html( __( 'Scheduler and execution context','site-internals' ) ).'</h3>';
        if (!is_array( $c )) {
echo '<p>'.esc_html( __( 'Run a new Scheduled tasks check to collect execution context.','site-internals' ) ).'</p>';
return;}
        $scheduler=array('external_required'=>'Page-triggered Cron disabled; an external scheduler is required but not verified','alternate'=>'Alternate WP-Cron configured; execution not established','page_triggered'=>'Page-triggered WP-Cron not disabled; execution not established');
        $lock=array('unavailable'=>'Not verified','not_observed'=>'No lock observed','observed'=>'Lock observed; timeout not verified','recent'=>'Recent lock observed','possibly_stale'=>'Potentially stale lock; not proof of failure','future_timestamp'=>'Future timestamp; clock or lock anomaly');
        self::table_start( array(__( 'Observation','site-internals' ),__( 'Recorded value','site-internals' )) );
        self::row( array(__( 'Scheduler configuration','site-internals' ),TextCatalog::get( $scheduler[$c['scheduler']??'']??'Not verified' )) );
        self::row( array(__( 'Cron lock','site-internals' ),TextCatalog::get( $lock[$c['lock_state']??'']??'Not verified' )) );
        $sources=array('option'=>'Native option snapshot','object_cache'=>'External object-cache snapshot','unavailable'=>'Not verified');
        self::row( array(__( 'Lock observation source','site-internals' ),TextCatalog::get( $sources[$c['lock_source']??'']??'Not verified' )) );
        foreach (array('lock_age_seconds'=>'Lock age (seconds)','lock_timeout_seconds'=>'Lock timeout (seconds)','due_events'=>'Due sampled events','overdue_recurring'=>'Overdue recurring sampled events','oldest_overdue_seconds'=>'Oldest sampled overdue delay (seconds)','invalid_intervals'=>'Invalid or missing recurring intervals') as $k=>$label) {
            self::row( array(TextCatalog::get( $label ),$c[$k]??__( 'Not available','site-internals' )) );
        }
        foreach (array('unregistered_schedules'=>'Recurring schedules not visible in admin','interval_mismatches'=>'Differences from current registered interval') as $k=>$label) {
            self::row( array(TextCatalog::get( $label ),!empty( $c['schedule_reference_available'] )?($c[$k]??__( 'Not available','site-internals' )):__( 'Not verified','site-internals' )) );
        }
        self::table_end();
        echo '<p class="wpi-muted">'.esc_html( __( 'Snapshot only. Counts describe the visited sample, not execution history. A lock may belong to a legitimate running task. Schedule definitions and callback visibility may differ in Cron context. Do not infer a broken scheduler or clear a lock from these observations.','site-internals' ) ).'</p>';
    }
    /**
     * Cron probe.
     *
     * @param array|null $r R.
     */
    private static function cron_probe(?array $r): void
    {
        if (!CoreAudit::network_access()) {
return;
        }
        $status=$r['status']??'not_verified';
        $labels=array('not_verified'=>'No readable test record','pending'=>'Awaiting execution','not_observed'=>'Execution not observed within the test window','observed'=>'Test callback observed','observed_late'=>'Test callback observed after the test window','cancelled'=>'Test cancelled','schedule_failed'=>'Test scheduling not verified');
        echo '<section id="wpi-cron-test"><h3>'.esc_html( __( 'Isolated Cron execution test','site-internals' ) ).'</h3><p class="wpi-muted">'.esc_html( __( 'Explicitly schedules one Site Internals callback, due in 15 seconds. The normal WordPress or external scheduler must execute it; Site Internals does not trigger other jobs or run Cron itself. The test window is ten minutes after the due time. One record is retained, and this is not continuous monitoring.','site-internals' ) ).'</p>';
        echo '<p id="wpi-cron-test-status" role="status" data-state="'.esc_html( $status ).'">'.esc_html( TextCatalog::get( $labels[$status]??'Not verified' ) ).'</p>';
        if (is_array( $r )) {
            self::table_start( array(__( 'Test observation','site-internals' ),__( 'Value','site-internals' )) );
            foreach (array('requested_at'=>'Requested','scheduled_at'=>'Due','deadline'=>'Observation deadline','executed_at'=>'Callback observed') as $k=>$label) {
                self::row( array(TextCatalog::get( $label ),isset( $r[$k] )&&is_int( $r[$k] )?DateDisplay::format( $r[$k] ):__( 'Not observed','site-internals' )) );
            }
            if (isset( $r['executed_at'],$r['scheduled_at'] )) {
self::row( array(__( 'Execution delay (seconds)','site-internals' ),max( 0,$r['executed_at']-$r['scheduled_at'] )) );
            }
            self::table_end();
        }
        echo '<p class="wpi-muted">'.esc_html( __( 'Refresh this report to read the saved result. A missing observation does not identify the cause; an observed test does not certify other jobs, frequency, duration or external scheduler identity.','site-internals' ) ).'</p>';
        if ('pending' !== $status) {
self::start_form();
self::button( 'core_audit_cron_test_start',__( 'Schedule isolated test','site-internals' ) );
echo '</form>';}
        if (in_array( $status,array('pending','not_observed'),true )&&isset( $r['id'] )) {
            self::start_form();
echo '<input type="hidden" name="wpi_choice" value="'.esc_html( $r['id'] ).'">';
            self::button( 'core_audit_cron_test_cancel',__( 'Cancel this test','site-internals' ) );
echo '</form>';
        }
        echo '</section>';
    }
    /**
     * Function report.
     *
     * @param array $state State.
     */
    private static function function_report(array $state): void
    {
        $reports=$state['function_reports']??array();
        $labels=array('function.json'=>'JSON round-trip','function.serialization'=>'Serialization round-trip','function.text_html'=>'Text, UTF-8 and HTML processing','function.blocks'=>'Block parser and serializer','function.shortcode'=>'Shortcode attribute parser','function.url_date'=>'URL and date utilities','function.metadata'=>'Options and content metadata','function.cache'=>'Object cache round-trip','function.media'=>'Media editor resize');
        $status=array('healthy'=>'Observed success','information'=>'Observed information','warning'=>'Observed mismatch or cleanup concern','restricted'=>'Prerequisite restricted or unavailable','not_verified'=>'Not verified');
        $explain=array('function_test_observed'=>'Controlled operation matched the expected result.','function_test_mismatch'=>'Controlled result differed from the expected fixture. Review native filters, overrides and runtime support.','function_test_metadata_observed'=>'Selected native metadata APIs returned valid shapes; feature settings may legitimately vary.','function_test_metadata_unverified'=>'Selected metadata was unavailable or unexpected. Review site configuration.','function_test_cache_unverified'=>'Cache add or read was not confirmed. If add was uncertain, cleanup cannot be confirmed; a 60-second expiry was requested. No existing application key was overwritten or deleted.','function_test_cleanup_unverified'=>'Deletion of the exact owned cache key was not confirmed. Review the cache backend; no flush was attempted.','function_test_fixture_unverified'=>'Bundled fixture could not be verified. Check plugin installation.','function_test_editor_unavailable'=>'Native PNG editor support unavailable; optional support is not assumed.','function_test_editor_unverified'=>'The native editor could not open the fixed image. Review media capabilities.','function_test_resize_unverified'=>'In-memory resize could not be verified. Review native editor support.','budget_exhausted'=>'Cooperative test budget exceeded; this result is incomplete.','prerequisite_unavailable'=>'Required native functions unavailable.','check_failed'=>'Test did not return verifiable evidence. Review the relevant native API.');
        echo '<section id="wpi-function-tests"><h3>'.esc_html( __( 'Internal function tests','site-internals' ) ).'</h3><p class="wpi-muted">'.esc_html( __( 'These explicit tests use small synthetic fixtures. Routine scans only observe configuration. Results are saved for this site and do not certify every WordPress operation.','site-internals' ) ).'</p>';
        foreach (array('function_latest'=>array('Local functional tests','core_audit_function_tests','Run local function tests','Seven bounded local operations; no active cache or media probe.'),
                      'function_usable'=>array('Last usable local result','','','Retained when a newer local suite is incomplete.'),
                      'function_cache'=>array('Isolated object cache test','core_audit_cache_test','Test object cache','Adds one synthetic key with a requested 60-second expiry, reads and removes only that key. Same-request evidence does not establish cross-request persistence.'),
                      'function_media'=>array('Isolated media processing test','core_audit_media_test','Test media processing','Decodes and resizes one bundled 16 × 16 PNG in memory. No upload, attachment, output file or user media access.'),) as $slot=>$group) {
            $r=$reports[$slot]??null;
            echo '<section class="wpi-core-history-row" id="wpi-'.esc_attr( $slot ).'" data-state="'.(is_array( $r )?(!empty( $r['complete'] )?'complete':'partial'):'not_tested').'"><h3>'.esc_html( TextCatalog::get( $group[0] ) ).'</h3><p class="wpi-muted">'.esc_html( TextCatalog::get( $group[3] ) ).'</p>';
            if (is_array( $r )) {
                echo '<p class="wpi-muted">'.esc_html( sprintf( TextCatalog::get( 'Recorded %s · current site' ),DateDisplay::format( $r['checked_at']??null ) ) ).' · '.esc_html( !empty( $r['complete'] )?__( 'All test outcomes recorded','site-internals' ):__( 'Incomplete evidence','site-internals' ) ).'</p>';
                self::table_start( array(__( 'Test','site-internals' ),__( 'Result','site-internals' ),__( 'Explanation','site-internals' ),__( 'Duration (ms)','site-internals' )) );
                $rows=$r['results']??array();
                usort(
                    $rows,
                    static function ($a,$b) {
                    $rank=static function ($r) {
                    return in_array( $r['status']??'',array('restricted','not_verified'),true )?1:0;
                    };
                    return $rank( $a )<=>$rank( $b );
                    } 
                );
                foreach ($rows as $row) {
                    $id=$row['check_id']??'';
if (!isset( $labels[$id] )) {
continue;
                    }
                    $e=json_decode( $row['evidence']??'{}',true );
                    $note=TextCatalog::get( $explain[$row['code']??'']??'Not verified' );
                    if ('function.cache' === $id&&isset( $e['cleanup_verified'] )) {
$note.=' '.TextCatalog::get( $e['cleanup_verified']?'Owned key cleanup verified.':'Owned key cleanup not verified.' );
                    }
                    if ('function.cache' === $id&&isset( $e['external_cache'] )) {
$note.=' '.TextCatalog::get( $e['external_cache']?'External object cache active.':'Native request cache context.' );
                    }
                    self::row( array(TextCatalog::get( $labels[$id] ),TextCatalog::get( $status[$row['status']??'']??'Not verified' ),$note,$e['duration_ms']??__( 'Not available','site-internals' )) );
                }
                self::table_end();
            } else {
echo '<p>'.esc_html( __( 'Not tested — no readable saved result.','site-internals' ) ).'</p>';
            }
            if ('' !== $group[1]) {
self::start_form();
self::button( $group[1],TextCatalog::get( $group[2] ),'function_latest' === $slot );
echo '</form>';}
            echo '</section>';
        }
        echo '<h3>'.esc_html( __( 'Related existing diagnostics','site-internals' ) ).'</h3><p class="wpi-muted">'.esc_html( __( 'These are previously saved results from their original modules, not new functional tests.','site-internals' ) ).'</p>';
        self::table_start( array(__( 'Check','site-internals' ),__( 'Saved status','site-internals' ),__( 'Recorded','site-internals' ),__( 'Scope','site-internals' )) );
        foreach (array('database.connection'=>'Database connection','health.rest_availability'=>'REST API','health.loopback_requests'=>'Loopback','health.dotorg_communication'=>'WordPress.org connection') as $id=>$label) {
            $r=$state['function_related'][$id]??null;
            self::row( array(TextCatalog::get( $label ),$r['status']??__( 'Not tested','site-internals' ),DateDisplay::format( $r['measured_at']??null ),$r['scope']??__( 'Not available','site-internals' )) );
        }
        self::table_end();
        echo '<div class="wpi-core-links"><a href="'.esc_url( admin_url( 'admin.php?page=wp-internals&wpi_view=database' ) ).'">'.esc_html( __( 'Open Database diagnostics','site-internals' ) ).'</a><a href="'.esc_url( admin_url( 'admin.php?page=wp-internals&wpi_view=health' ) ).'">'.esc_html( __( 'Open native Site Health tests','site-internals' ) ).'</a></div></section>';
    }
    /**
     * Details.
     *
     * @param array $state State.
     */
    public static function details(array $state): void
    {
        $key=$state['detail_key']??'';
        if (in_array( $key,array('integrity','integrity_previous','vulnerabilities','vulnerabilities_previous','vulnerabilities_wpv','vulnerabilities_nvd','cron','updates','file_latest','file_usable','security_latest','security_usable','functions'),true )) {
            $r=$state['detail']??null;
            echo '<section id="wpi-core-report" class="panel wpi-core-report"><h2>'.esc_html( __( 'Saved detailed report','site-internals' ) ).'</h2>';
            if ('functions' === $key) {
self::function_report( $state );} else {
            if (strpos( $key,'integrity' )===0||strpos( $key,'vulnerabilities' )===0) {
                $base=strpos( $key,'integrity' )===0?'integrity':'vulnerabilities';
$category='core.audit_'.$base;
                echo '<div class="wpi-core-links"><a href="'.esc_url( self::url( array('wpi_detail'=>$base,'wpi_category'=>$category),'#wpi-core-report' ) ).'">'.esc_html( __( 'Latest report','site-internals' ) ).'</a><a href="'.esc_url( self::url( array('wpi_detail'=>$base.'_previous','wpi_category'=>$category),'#wpi-core-report' ) ).'">'.esc_html( __( 'Previous usable report','site-internals' ) ).'</a>';
                if ('vulnerabilities' === $base) {
foreach (array('vulnerabilities_wpv'=>'WPVulnerability last usable','vulnerabilities_nvd'=>'NVD last usable') as $slot=>$label) {
echo '<a href="'.esc_url( self::url( array('wpi_detail'=>$slot,'wpi_category'=>$category),'#wpi-core-report' ) ).'">'.esc_html( TextCatalog::get( $label ) ).'</a>';
                }
                }
                echo '</div>';
            }
            if (!is_array( $r )) {
echo '<p>'.esc_html( __( 'No readable report in this slot. Run the corresponding check explicitly.','site-internals' ) ).'</p>';
            } else {
                if (isset( $r['version'] )) {
echo '<p class="wpi-muted">'.esc_html( sprintf( TextCatalog::get( 'Recorded WordPress version: %s. Verify that it still matches your installation.' ),$r['version'] ) ).'</p>';
                }
                $time=$r['completed_at']??$r['checked_at']??'';
                echo '<p class="wpi-muted">'.esc_html( sprintf( TextCatalog::get( 'Recorded %s' ),DateDisplay::format( $time ) ) ).'</p>';
                if (strpos( $key,'integrity' )===0) {
self::integrity( $r,$key );
                } elseif (strpos( $key,'vulnerabilities' )===0) {
self::vulnerabilities( $r,$key );
                } elseif (in_array( $key,array('file_latest','file_usable'),true )) {
self::file_survey( $r,$key );
                } elseif (in_array( $key,array('security_latest','security_usable'),true )) {
self::security_report( $r );
                } elseif ('cron' === $key) {
                    self::cron_context( $r );
                    echo '<p class="wpi-muted">'.esc_html( __( 'Up to 100 recognized WordPress core events are retained from the bounded inventory. Custom events are counted only; arguments and custom names are not stored. Lateness is not proof of failure.','site-internals' ) ).'</p>';
                    self::table_start( array(__( 'Core hook','site-internals' ),__( 'Scheduled','site-internals' ),__( 'Recurrence (seconds)','site-internals' ),__( 'Overdue observation','site-internals' )) );
                    foreach (is_array( $r['events']??null )?$r['events']:array() as $event) {
self::row( array($event['hook']??'',isset( $event['scheduled_at'] )?DateDisplay::format( (int) $event['scheduled_at'] ):'', $event['interval']??__( 'Single / unknown','site-internals' ),!empty( $event['overdue'] )?__( 'Yes','site-internals' ):__( 'No','site-internals' )) );
                    }
                    self::table_end();
                } else {
                    self::table_start( array(__( 'Offer type','site-internals' ),__( 'Reported version','site-internals' )) );
                    foreach (is_array( $r['offers']??null )?$r['offers']:array() as $offer) {
self::row( array($offer['type']??'',$offer['version']??'') );
                    }
                    self::table_end();
                }
            }
            if ('cron' === $key) {
self::cron_probe( $state['cron_probe']??null );
            }
            }
            echo '</section>';
        }
        if (isset( $state['history_key'] )&&in_array( $state['history_key'],CoreAudit::CATEGORIES,true )) {
            echo '<section id="wpi-core-history" class="panel wpi-core-report"><h2>'.esc_html( sprintf( TextCatalog::get( 'Saved history — %s' ),CoreText::title( $state['history_key'] ) ) ).'</h2><p class="wpi-muted">'.esc_html( __( 'Up to twenty stored results for this check, including the latest attempt and previous usable evidence. Dates are retained; old records are not fresh assessments.','site-internals' ) ).'</p>';
            foreach ($state['history']??array() as $record) {
                echo '<details class="wpi-core-history-row"><summary>'.esc_html( DateDisplay::format( $record['measured_at'] ).' · '.$record['status'] ).'</summary><p>'.esc_html( CoreText::description( $record['code'] ) ).'</p>';
                self::table_start( array(__( 'Measurement','site-internals' ),__( 'Value','site-internals' ),__( 'Explanation','site-internals' )) );
                foreach (DiagnosticPresentation::rows( $record ) as $row) {
self::row( array_slice( $row,0,3 ) );
                }
                self::table_end();
echo '</details>';
            }
            echo '</section>';
        }
    }
    /**
     * Legacy.
     *
     * @param array $records Records.
     */
    public static function legacy(array $records): void
    {
        $labels=array(
            'healthy'=>__( 'Healthy','site-internals' ), 'information'=>__( 'Information','site-internals' ),
            'optimization'=>__( 'Opportunity','site-internals' ), 'warning'=>__( 'Needs attention','site-internals' ),
            'critical'=>__( 'Critical','site-internals' ), 'restricted'=>__( 'Restricted','site-internals' ),
            'not_verified'=>__( 'Not verified','site-internals' ),
        );
        $latest='';
$measurements=0;
$entries=array();
$present=array();
        foreach ($records as $record) {
            $rows=DiagnosticPresentation::rows( $record );
            $status=isset( $labels[$record['status']] )?$record['status']:'not_verified';
            $present[$status]=true;
            $entries[]=array($record,$rows,$status);
            $measurements+=count( $rows );
            if (strcmp( $record['measured_at'],$latest )>0) {
$latest=$record['measured_at'];
            }
        }
        ?>
        <section id="wpi-core-baseline" class="panel wpi-core-legacy wpi-core-baseline" aria-labelledby="wpi-core-baseline-heading">
            <header class="wpi-baseline-heading">
                <div>
                    <h2 id="wpi-core-baseline-heading"><?php esc_html_e( 'Baseline Diagnostics','site-internals' ); ?></h2>
                    <p class="wpi-muted"><?php esc_html_e( 'Earlier baseline checks and sampled verification','site-internals' ); ?></p>
                </div>
                <p class="wpi-muted"><?php esc_html_e( 'Run the original eight diagnostic checks or verify a six-file sample for a limited integrity comparison. Existing records are retained.','site-internals' ); ?></p>
            </header>
            <div class="wpi-baseline-command">
                <div class="wpi-baseline-actions">
                    <?php
                    self::start_form();
self::button( 'core',__( 'Run baseline diagnostics','site-internals' ),true );
echo '</form>';
?>
                    <?php
                    self::start_form();
self::button( 'integrity',__( 'Verify sample files','site-internals' ) );
echo '</form>';
?>
                </div>
                <dl class="wpi-baseline-metrics">
                    <div><dt><?php esc_html_e( 'Latest recorded','site-internals' ); ?></dt><dd><?php echo esc_html( '' !== $latest?DateDisplay::format( $latest ):__( 'Not recorded','site-internals' ) ); ?></dd></div>
                    <div><dt><?php esc_html_e( 'Recorded checks','site-internals' ); ?></dt><dd><?php echo esc_html( number_format_i18n( count( $entries ) ) ); ?></dd></div>
                    <div><dt><?php esc_html_e( 'Measurements','site-internals' ); ?></dt><dd><?php echo esc_html( number_format_i18n( $measurements ) ); ?></dd></div>
                </dl>
            </div>
            <?php if ($entries) : ?>
                <div class="wpi-baseline-toolbar" data-baseline-toolbar hidden>
                    <div class="wpi-baseline-actions">
                        <button type="button" data-baseline-expand><?php esc_html_e( 'Expand all','site-internals' ); ?></button>
                        <button type="button" data-baseline-collapse><?php esc_html_e( 'Collapse all','site-internals' ); ?></button>
                    </div>
                    <label class="wpi-baseline-filter" for="wpi-baseline-status"><?php esc_html_e( 'Filter by status','site-internals' ); ?>
                        <select id="wpi-baseline-status">
                            <option value=""><?php esc_html_e( 'All results','site-internals' ); ?></option>
                            <?php
                            foreach ($labels as $status=>$label) :
if (isset( $present[$status] )) :
?>
                                <option value="<?php echo esc_attr( $status ); ?>"><?php echo esc_html( $label ); ?></option>
                            <?php
                            endif;
endforeach;
?>
                        </select>
                    </label>
                </div>
                <div class="wpi-baseline-results">
                    <?php foreach ($entries as list($record,$rows,$status)) : ?>
                        <details class="wpi-baseline-row" data-baseline-status="<?php echo esc_attr( $status ); ?>">
                            <summary>
                                <span class="wpi-baseline-title"><?php echo esc_html( CoreText::title( $record['check_id'] ) ); ?></span>
                                <span class="wpi-status" data-status="<?php echo esc_attr( $status ); ?>"><?php echo esc_html( $labels[$status] ); ?></span>
                                <span class="wpi-baseline-date"><?php echo esc_html( DateDisplay::format( $record['measured_at'] ) ); ?></span>
                            </summary>
                            <div class="wpi-baseline-detail">
                                <p><?php echo esc_html( CoreText::description( $record['code'] ) ); ?></p>
                                <?php
                                self::table_start( array(__( 'Measurement','site-internals' ),__( 'Value','site-internals' ),__( 'Explanation','site-internals' )) );
foreach ($rows as $row) {
self::row( array_slice( $row,0,3 ) );
}self::table_end();
?>
                                <details class="wpi-baseline-technical">
                                    <summary><?php esc_html_e( 'Technical details','site-internals' ); ?></summary>
                                    <dl><dt><?php esc_html_e( 'Check ID','site-internals' ); ?></dt><dd><?php echo esc_html( $record['check_id'] ); ?></dd><dt><?php esc_html_e( 'Result code','site-internals' ); ?></dt><dd><?php echo esc_html( $record['code'] ); ?></dd><dt><?php esc_html_e( 'Recorded status','site-internals' ); ?></dt><dd><?php echo esc_html( $record['status'] ); ?></dd></dl>
                                </details>
                            </div>
                        </details>
                    <?php endforeach; ?>
                </div>
                <p class="wpi-muted" role="status" data-baseline-empty hidden><?php esc_html_e( 'No recorded checks match this status.','site-internals' ); ?></p>
            <?php else : ?>
                <p class="wpi-muted"><?php esc_html_e( 'No baseline or sampled verification records yet.','site-internals' ); ?></p>
            <?php endif; ?>
        </section>
        <?php
    }
}
