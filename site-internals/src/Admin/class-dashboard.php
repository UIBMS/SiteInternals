<?php
/**
 * Dashboard definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

if (!defined( 'ABSPATH' )) {
    exit;
}
require_once __DIR__.'/class-datedisplay.php';
require_once __DIR__.'/class-monitoringpreferences.php';
require_once dirname( __DIR__ ).'/Support/class-requestinput.php';
use UIBMS\WPInternals\Support\RequestInput;


/** UI-001 review: presentation only, using the existing bounded findings. */
final class Dashboard
{
    /**
     * Icon.
     *
     * @param mixed $name Name.
     */
    private static function icon($name)
    {
        echo '<svg class="wpi-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">';
        switch (is_string( $name )?$name:'') {
            case 'brand': 
                echo '<path d="M3 12h4l3-7 4 14 3-7h4"/>';
                break;
            case 'overview': 
                echo '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/>';
                break;
            case 'core': 
                echo '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a15 15 0 0 1 0 18M12 3a15 15 0 0 0 0 18"/>';
                break;
            case 'database': 
                echo '<ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v7c0 1.7 3.6 3 8 3s8-1.3 8-3V5M4 12v7c0 1.7 3.6 3 8 3s8-1.3 8-3v-7"/>';
                break;
            case 'runtime': 
                echo '<rect x="6" y="6" width="12" height="12"/><rect x="9" y="9" width="6" height="6"/><path d="M9 2v4m6-4v4M9 18v4m6-4v4M2 9h4m-4 6h4m12-6h4m-4 6h4"/>';
                break;
            case 'optimization': 
                echo '<path d="M4 6h16M4 12h16M4 18h16"/><circle cx="9" cy="6" r="2" fill="currentColor"/><circle cx="15" cy="12" r="2" fill="currentColor"/><circle cx="9" cy="18" r="2" fill="currentColor"/>';
                break;
            case 'frontend': 
                echo '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 8h18M8 12l-2 2 2 2m8-4 2 2-2 2"/>';
                break;
            case 'plugins': 
                echo '<path d="M9 3v4m6-4v4M7 7h10v4a5 5 0 0 1-10 0zM12 16v5m-4 0h8"/>';
                break;
            case 'health': 
                echo '<path d="M3 12h4l3-7 4 14 3-7h4"/><rect x="2" y="2" width="20" height="20" rx="2"/>';
                break;
            case 'site_info': 
                echo '<circle cx="12" cy="12" r="9"/><path d="M12 11v5m0-8h.01"/>';
                break;
            case 'infrastructure': 
                echo '<rect x="3" y="4" width="18" height="7"/><rect x="3" y="13" width="18" height="7"/><path d="M7 7.5h.01M7 16.5h.01M11 7.5h6M11 16.5h6"/>';
                break;
            case 'automation': 
                echo '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18m-9 3v4l3 2"/>';
                break;
            case 'settings': 
                echo '<circle cx="12" cy="12" r="3"/><path d="M12 2v3m0 14v3M2 12h3m14 0h3M5 5l2 2m10 10 2 2M5 19l2-2M17 7l2-2"/><circle cx="12" cy="12" r="8"/>';
                break;
            case 'report':
            case 'findings': 
                echo '<path d="M14 3H5v18h14V8zM14 3v5h5M8 12h8M8 16h8"/>';
                break;
            case 'arrow': 
                echo '<path d="M4 12h15m-6-6 6 6-6 6"/>';
                break;
            case 'copy': 
                echo '<rect x="8" y="8" width="12" height="13" rx="1"/><path d="M16 8V3H4v13h4"/>';
                break;
            case 'external': 
                echo '<path d="M14 3h7v7m0-7L10 14m8-1v8H3V6h8"/>';
                break;
            case 'power': 
                echo '<path d="M12 2v10M7 5a8 8 0 1 0 10 0"/>';
                break;
            case 'download': 
                echo '<path d="M12 3v13m-5-5 5 5 5-5M4 16v5h16v-5"/>';
                break;
            case 'search': 
                echo '<circle cx="10" cy="10" r="6"/><path d="m15 15 6 6"/>';
                break;
            case 'fingerprint': 
                echo '<path d="M4 12a8 8 0 0 1 16 0c0 3-.8 6-2 8M7 12a5 5 0 0 1 10 0c0 3-1 6-2 8M10 12a2 2 0 0 1 4 0c0 4-1 7-3 9M6 17c1-2 1-3 1-5M3 16l1-4M9 17l-2 4"/>';
                break;
            case 'security':
            case 'shield': 
                echo '<path d="M12 3 4 6v6c0 4 3 7 8 9 5-2 8-5 8-9V6zM9 12l2 2 4-4"/>';
                break;
            case 'clock': 
                echo '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>';
                break;
            case 'empty': 
                echo '<circle cx="10" cy="10" r="6"/><path d="m15 15 5 5M8 10h4"/>';
                break;
            case 'check': 
                echo '<path d="m5 12 4 4L19 6"/>';
                break;
            case 'warning': 
                echo '<path d="m12 3 10 18H2zM12 9v4m0 4h.01"/>';
                break;
            case 'refresh': 
                echo '<path d="M20 7v5h-5M4 17v-5h5"/><path d="M5 8a8 8 0 0 1 13-3l2 3M19 16a8 8 0 0 1-13 3l-2-3"/>';
                break;
            case 'folder': 
                echo '<path d="M3 5h6l2 3h10v12H3zM7 12h10M7 16h6"/>';
                break;
            case 'lock': 
                echo '<rect x="5" y="10" width="14" height="11" rx="1"/><path d="M8 10V7a4 4 0 0 1 8 0v3M12 14v3"/>';
                break;
            case 'shield-alert': 
                echo '<path d="M12 3 4 6v6c0 4 3 7 8 9 5-2 8-5 8-9V6zM12 8v5m0 3h.01"/>';
                break;
            case 'wrench': 
                echo '<path d="M14 6a5 5 0 0 0-6 6l-5 5 4 4 5-5a5 5 0 0 0 6-6l-3 3-4-4z"/>';
                break;
            case 'link': 
                echo '<path d="m9 15 6-6M7 17l-1 1a4 4 0 0 1-6-6l5-5a4 4 0 0 1 6 0M17 7l1-1a4 4 0 0 1 6 6l-5 5a4 4 0 0 1-6 0" transform="translate(2 2) scale(.83)"/>';
                break;
            case 'layers': 
                echo '<path d="m12 3 10 5-10 5L2 8zM2 12l10 5 10-5M2 16l10 5 10-5"/>';
                break;
            case 'users': 
                echo '<circle cx="9" cy="7" r="3"/><path d="M3 20v-3a6 6 0 0 1 12 0v3M16 4a3 3 0 0 1 0 6M18 14a5 5 0 0 1 3 5"/>';
                break;
            case 'network': 
                echo '<rect x="9" y="2" width="6" height="5"/><rect x="2" y="17" width="6" height="5"/><rect x="16" y="17" width="6" height="5"/><path d="M12 7v5H5v5M12 12h7v5"/>';
                break;
            case 'table': 
                echo '<rect x="3" y="4" width="18" height="16"/><path d="M3 9h18M3 14h18M10 9v11"/>';
                break;
            case 'info': 
                echo '<circle cx="12" cy="12" r="9"/><path d="M12 11v5m0-8h.01"/>';
                break;
            default: 
                echo '<circle cx="12" cy="12" r="9"/><path d="M12 11v5m0-8h.01"/>';
                break;
        }
        echo '</svg>';
    }

    /**
     * Link.
     *
     * @param mixed $view View.
     * @return mixed
     */
    private static function link($view)
    {
        return admin_url( 'admin.php?page=wp-internals&wpi_view=' . $view );
    }

    /**
     * Group.
     *
     * @param mixed $id Id.
     * @return mixed
     */
    private static function group($id)
    {
        if (strpos( $id, 'health.' ) === 0) {
return 'health'; }
        if (strpos( $id, 'database.' ) === 0) {
return 'database'; }
        if (strpos( $id, 'runtime.' ) === 0) {
return 'runtime'; }
        return 'core';
    }

    /**
     * Status.
     *
     * @param mixed $status Status.
     * @param bool  $compact Compact.
     * @param bool  $not_run Not run.
     */
    private static function status($status,bool $compact=false,bool $not_run=false)
    {
        $labels = array(
            'healthy' => __( 'Healthy', 'site-internals' ), 'information' => __( 'Information', 'site-internals' ),
            'optimization' => __( 'Opportunity', 'site-internals' ), 'warning' => __( 'Needs attention', 'site-internals' ),
            'critical' => __( 'Critical', 'site-internals' ), 'restricted' => __( 'Restricted', 'site-internals' ),
            'not_verified' => __( 'Not verified', 'site-internals' ),
        );
        $key = isset( $labels[$status] ) ? $status : 'not_verified';
        $icon = 'healthy' === $key ? 'check' : (in_array( $key, array('critical', 'warning', 'optimization'), true ) ? 'warning' : 'info');
        $label=$not_run?__( 'Not checked','site-internals' ):$labels[$key];
        echo '<span class="wpi-status" data-status="' . esc_html( $key ) . '"'.($compact?' title="'.esc_html( $label ).'"':'').'>';
self::icon( $icon );
        if ($compact) {
echo '<span class="wpi-nav-status-text">'.esc_html( $label ).'</span>';
        } else {
echo esc_html( $label );
        }
        echo '</span>';
    }

    /**
     * Title.
     *
     * @param mixed $finding Finding.
     * @return mixed
     */
    private static function title($finding)
    {
        $id = $finding['check_id'];
        if (strpos( $id, 'runtime.' ) === 0) {
return RuntimeText::title( $id ); }
        if (strpos( $id, 'health.' ) === 0) {
return HealthText::title( $id ); }
        return strpos( $id, 'database.' ) === 0 ? DatabaseText::title( $id ) : CoreText::title( $id );
    }

    /**
     * Explanation.
     *
     * @param mixed $finding Finding.
     * @return mixed
     */
    private static function explanation($finding)
    {
        $id = $finding['check_id'];
        $description = strpos( $id, 'health.' ) === 0 ? HealthText::description( $finding ) : (strpos( $id, 'runtime.' ) === 0 ? RuntimeText::description( $finding ) : (strpos( $id, 'database.' ) === 0 ? DatabaseText::description( $finding ) : CoreText::description( $finding['code'] )));
        if ('' !== $description) {
return $description; }
        if ('budget_exhausted' === $finding['code']) {
return __( 'The diagnostic limit was reached before this check could be verified.', 'site-internals' ); }
        if ('restricted' === $finding['status']) {
return __( 'A required capability was unavailable. Review the environment before retrying.', 'site-internals' ); }
        return __( 'No verified conclusion is available for this check.', 'site-internals' );
    }

    /**
     * Form.
     *
     * @param mixed $group Group.
     * @param mixed $label Label.
     * @param mixed $primary Primary.
     */
    private static function form($group, $label, $primary = true)
    {
        ?>
        <form class="wpi-action" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <input type="hidden" name="action" value="wpi_run_diagnostics">
            <?php wp_nonce_field( 'wpi_run_diagnostics', 'wpi_nonce', false ); ?>
            <button type="submit" name="wpi_group" value="<?php echo esc_html( $group ); ?>"
            <?php
            if ($primary) {
echo ' class="primary"';}
?>
><?php echo esc_html( $label ); ?><?php self::icon( 'arrow' ); ?></button>
        </form>
        <?php
    }

    /**
     * Findings.
     *
     * @param mixed $records Records.
     * @param mixed $heading Heading.
     * @param mixed $empty_message Empty message.
     */
    private static function findings($records, $heading, $empty_message)
    {
        ?>
        <section class="panel wpi-results" aria-labelledby="wpi-results-heading">
            <header class="wpi-section-head"><div><h2 id="wpi-results-heading"><?php echo esc_html( $heading ); ?></h2><p class="wpi-muted"><?php esc_html_e( 'Latest available records, not a complete site assessment.', 'site-internals' ); ?></p></div><span class="wpi-count"><?php echo esc_html( count( $records ) ); ?></span></header>
            <?php if (!$records) : ?>
                <div class="wpi-empty"><?php self::icon( 'empty' ); ?><h3><?php esc_html_e( 'Nothing to review yet', 'site-internals' ); ?></h3><p><?php echo esc_html( $empty_message ); ?></p></div>
            <?php else : ?>
                <div class="wpi-result-list">
                    <?php foreach ($records as $finding) : ?>
                        <article class="wpi-result">
                            <div class="wpi-result-heading"><h3><?php echo esc_html( self::title( $finding ) ); ?></h3><?php self::status( $finding['status'] ); ?></div>
                            <p><?php echo esc_html( self::explanation( $finding ) ); ?></p>
                            <p class="wpi-muted"><?php echo esc_html( sprintf( TextCatalog::get( 'Recorded %s' ), DateDisplay::format( $finding['measured_at'] ) ) ); ?>
                            <?php
                            if ('wordpress_site_health' === $finding['source']) {
echo ' · ' . esc_html( __( 'WordPress Site Health','site-internals' ) );}
?>
</p>
                            <details class="wpi-measurements"><summary><?php esc_html_e( 'Measurements', 'site-internals' ); ?></summary>
                                <?php $measurements=EvidenceText::rows( $finding ); if ($measurements) : ?>
                                    <dl class="wpi-evidence-list">
                                    <?php
                                    foreach ($measurements as $row) :
?>
<div><dt><?php echo esc_html( $row[0] ); ?>
<?php
if ('' !== $row[2]) :
?>
<span class="wpi-measurement-help"><?php echo esc_html( $row[2] ); ?></span><?php endif; ?></dt><dd><?php echo esc_html( $row[1] ); ?></dd></div><?php endforeach; ?></dl>
                                <?php
                                else :
?>
<p class="wpi-muted"><?php esc_html_e( 'No interpretable measurements are recorded for this result.','site-internals' ); ?></p><?php endif; ?>
                                <details class="wpi-developer"><summary><?php esc_html_e( 'Developer details', 'site-internals' ); ?></summary>
                                    <dl><?php foreach (array('check_id' => __( 'Check', 'site-internals' ), 'code' => __( 'Result code', 'site-internals' ), 'source' => __( 'Source', 'site-internals' ), 'scope' => __( 'Scope', 'site-internals' ), 'confidence' => __( 'Confidence', 'site-internals' ), 'evidence' => __( 'Raw evidence', 'site-internals' )) as $key => $label) : ?>
                                        <div><dt><?php echo esc_html( $label ); ?></dt><dd><?php echo esc_html( $finding[$key] ); ?></dd></div>
                                    <?php endforeach; ?></dl>
                                </details>
                            </details>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
        <?php
    }


    /**
     * UI-019: summary describes only the records currently available to this view.
     *
     * @param array    $records Records.
     * @param int|null $expected Expected.
     * @param bool     $core_audit Whether rendering the WordPress Diagnostics summary cards.
     * @param array    $audit_state Optional core audit session state.
     */
    private static function diagnostic_summary(array $records,?int $expected=null,bool $core_audit=false,array $audit_state=array())
    {
        $attention = 0;
        $unverified = 0;
        $info = 0;
        $last = '';
        $attention_names = array();
        $unverified_names = array();
        foreach ($records as $record) {
            if (in_array( $record['status'],array('critical','warning','optimization'),true )) {
                ++$attention;
                $attention_names[] = self::title( $record );
            } elseif (in_array( $record['status'],array('not_verified','restricted'),true )) {
                ++$unverified;
                $unverified_names[] = self::title( $record );
            } else {
                ++$info;
            }
            if ($record['measured_at'] > $last) {
                $last = $record['measured_at'];
            }
        }
        if ($core_audit) {
            $recorded_count = count( $records );
            $total_expected = null !== $expected && $expected > 0 ? $expected : max( 1, $recorded_count );
            $pct = (int) round( min( 100, ( $recorded_count / $total_expected ) * 100 ) );
            $session = is_array( $audit_state['session'] ?? null ) ? $audit_state['session'] : array();
            $mode = (string) ( $session['mode'] ?? '' );
            $mode_names = array(
                'deep'            => __( 'Deep scan', 'site-internals' ),
                'quick'           => __( 'Quick check', 'site-internals' ),
                'updates'         => __( 'Update check', 'site-internals' ),
                'integrity'       => __( 'Core integrity', 'site-internals' ),
                'permissions'     => __( 'Filesystem survey', 'site-internals' ),
                'vulnerabilities' => __( 'Advisory scan', 'site-internals' ),
            );
            $scan_label = $mode_names[ $mode ] ?? __( 'Recorded snapshot', 'site-internals' );
            $total_stages = 'deep' === $mode ? ( ! empty( $session['security_plan'] ) ? 8 : 7 ) : 0;
            $completed_stages = isset( $session['completed_stages'] ) ? max( 0, (int) $session['completed_stages'] ) : 0;
            $saved_steps = isset( $session['saved_steps'] ) ? max( 0, (int) $session['saved_steps'] ) : 0;
            $scan_time = ! empty( $session['updated_at'] ) ? DateDisplay::format( $session['updated_at'] ) : ( '' !== $last ? DateDisplay::format( $last ) : __( 'No scan yet', 'site-internals' ) );
            $attention_preview = $attention_names ? implode( ' · ', array_slice( $attention_names, 0, 2 ) ) : __( 'No flagged checks recorded', 'site-internals' );
            $unverified_preview = $unverified_names ? implode( ' · ', array_slice( $unverified_names, 0, 2 ) ) : __( 'All recorded checks verified', 'site-internals' );
            ?>
            <section id="wpi-diagnostic-summary" class="wpi-core-kpi-grid" aria-label="<?php esc_attr_e( 'Recorded diagnostic summary', 'site-internals' ); ?>">
                <button type="button" class="wpi-core-kpi" data-kpi-filter="all" data-tone="info" data-active="true">
                    <div class="wpi-core-kpi-top">
                        <div class="wpi-core-kpi-head">
                            <span class="wpi-core-kpi-label"><?php esc_html_e( 'Check coverage', 'site-internals' ); ?></span>
                            <span class="wpi-core-kpi-pill"><?php echo esc_html( $pct . '%' ); ?></span>
                        </div>
                        <div class="wpi-core-kpi-value">
                            <strong><?php echo esc_html( (string) $recorded_count ); ?></strong>
                            <span>/ <?php echo esc_html( (string) ( null === $expected ? $recorded_count : $expected ) ); ?> <?php esc_html_e( 'checks', 'site-internals' ); ?></span>
                        </div>
                        <div class="wpi-core-kpi-bar" aria-hidden="true">
                            <?php if ($info > 0) : ?>
                                <span data-seg="info" style="flex:<?php echo esc_attr( (string) $info ); ?>"></span>
                            <?php endif; ?>
                            <?php if ($attention > 0) : ?>
                                <span data-seg="warning" style="flex:<?php echo esc_attr( (string) $attention ); ?>"></span>
                            <?php endif; ?>
                            <?php if ($unverified > 0) : ?>
                                <span data-seg="muted" style="flex:<?php echo esc_attr( (string) $unverified ); ?>"></span>
                            <?php endif; ?>
                            <?php if (0 === $recorded_count) : ?>
                                <span data-seg="empty" style="flex:1"></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="wpi-core-kpi-foot">
                        <span><?php echo esc_html( sprintf( /* translators: 1: info count, 2: attention count, 3: unverified count. */ __( '%1$d info · %2$d attention · %3$d unverified', 'site-internals' ), $info, $attention, $unverified ) ); ?></span>
                    </div>
                </button>

                <button type="button" class="wpi-core-kpi" data-kpi-filter="warning" data-tone="warning" data-active="false">
                    <div class="wpi-core-kpi-top">
                        <div class="wpi-core-kpi-head">
                            <span class="wpi-core-kpi-label"><?php esc_html_e( 'Needs attention', 'site-internals' ); ?></span>
                            <span class="wpi-core-kpi-icon" data-tone="warning" aria-hidden="true">&#9650;</span>
                        </div>
                        <div class="wpi-core-kpi-value">
                            <strong><?php echo esc_html( (string) $attention ); ?></strong>
                            <span><?php echo esc_html( _n( 'flagged check', 'flagged checks', $attention, 'site-internals' ) ); ?></span>
                        </div>
                        <div class="wpi-core-kpi-detail" title="<?php echo esc_attr( $attention_preview ); ?>"><?php echo esc_html( $attention_preview ); ?></div>
                    </div>
                    <div class="wpi-core-kpi-foot">
                        <span><?php esc_html_e( 'Issues & opportunities', 'site-internals' ); ?></span>
                        <span class="wpi-core-kpi-cta"><?php esc_html_e( 'Filter →', 'site-internals' ); ?></span>
                    </div>
                </button>

                <button type="button" class="wpi-core-kpi" data-kpi-filter="not_verified" data-tone="muted" data-active="false">
                    <div class="wpi-core-kpi-top">
                        <div class="wpi-core-kpi-head">
                            <span class="wpi-core-kpi-label"><?php esc_html_e( 'Not verified', 'site-internals' ); ?></span>
                            <span class="wpi-core-kpi-icon" data-tone="muted" aria-hidden="true">&#9675;</span>
                        </div>
                        <div class="wpi-core-kpi-value">
                            <strong><?php echo esc_html( (string) $unverified ); ?></strong>
                            <span><?php echo esc_html( _n( 'incomplete check', 'incomplete checks', $unverified, 'site-internals' ) ); ?></span>
                        </div>
                        <div class="wpi-core-kpi-detail" title="<?php echo esc_attr( $unverified_preview ); ?>"><?php echo esc_html( $unverified_preview ); ?></div>
                    </div>
                    <div class="wpi-core-kpi-foot">
                        <span><?php esc_html_e( 'Unavailable evidence', 'site-internals' ); ?></span>
                        <span class="wpi-core-kpi-cta"><?php esc_html_e( 'Filter →', 'site-internals' ); ?></span>
                    </div>
                </button>

                <div class="wpi-core-kpi" data-tone="success">
                    <div class="wpi-core-kpi-top">
                        <div class="wpi-core-kpi-head">
                            <span class="wpi-core-kpi-label"><?php esc_html_e( 'Latest scan', 'site-internals' ); ?></span>
                            <?php if ($total_stages > 0) : ?>
                                <span class="wpi-core-kpi-pill" data-tone="success"><?php echo esc_html( $completed_stages . ' / ' . $total_stages ); ?></span>
                            <?php else : ?>
                                <span class="wpi-core-kpi-pill" data-tone="success"><?php echo esc_html( (string) $recorded_count ); ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="wpi-core-kpi-value wpi-core-kpi-value--text">
                            <strong><?php echo esc_html( $scan_label ); ?></strong>
                            <?php if ($saved_steps > 0) : ?>
                                <span><?php echo esc_html( sprintf( /* translators: Number of saved steps. */ __( '%d steps', 'site-internals' ), $saved_steps ) ); ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="wpi-core-kpi-bar" aria-hidden="true">
                            <?php
                            $bar_total = $total_stages > 0 ? $total_stages : $total_expected;
                            $bar_done = $total_stages > 0 ? min( $bar_total, $completed_stages ) : min( $bar_total, $recorded_count );
                            for ( $s = 0; $s < $bar_total; $s++ ) :
                                ?>
                                <span data-seg="<?php echo $s < $bar_done ? 'success' : 'empty'; ?>" style="flex:1"></span>
                            <?php endfor; ?>
                        </div>
                    </div>
                    <div class="wpi-core-kpi-foot">
                        <span><?php echo esc_html( $scan_time ); ?></span>
                        <span class="wpi-core-kpi-note"><?php esc_html_e( 'Local read-only', 'site-internals' ); ?></span>
                    </div>
                </div>
            </section>
            <?php
            return;
        }
        ?>
        <section id="wpi-diagnostic-summary" class="panel wpi-diagnostic-stats" aria-label="<?php esc_html_e( 'Recorded diagnostic summary','site-internals' ); ?>">
            <dl>
                <div><dt><?php esc_html_e( 'Recorded checks','site-internals' ); ?></dt><dd><?php echo esc_html( null === $expected?(string) count( $records ):count( $records ).' / '.$expected ); ?></dd><dd class="wpi-diagnostic-stat-note"><?php echo esc_html( null !== $expected&&$expected>count( $records )?sprintf( TextCatalog::get( '%d not checked yet' ),$expected-count( $records ) ):__( 'Latest available records','site-internals' ) ); ?></dd></div>
                <div><dt><?php esc_html_e( 'Attention','site-internals' ); ?></dt><dd><?php echo esc_html( $attention ); ?></dd><dd class="wpi-diagnostic-stat-note"><?php esc_html_e( 'Issues and opportunities','site-internals' ); ?></dd></div>
                <div><dt><?php esc_html_e( 'Not verified / restricted','site-internals' ); ?></dt><dd><?php echo esc_html( $unverified ); ?></dd><dd class="wpi-diagnostic-stat-note"><?php esc_html_e( 'Unavailable evidence','site-internals' ); ?></dd></div>
                <div><dt><?php esc_html_e( 'Latest recorded','site-internals' ); ?></dt><dd class="wpi-diagnostic-date"><?php echo esc_html( '' !== $last ? DateDisplay::format( $last ) : __( 'No recorded findings','site-internals' ) ); ?></dd><dd class="wpi-diagnostic-stat-note"><?php esc_html_e( 'Not a complete site assessment','site-internals' ); ?></dd></div>
            </dl>
        </section>
        <?php
    }

    /**
     * Stable evidence identifiers select one observed fact; no inferred status or invented value.
     *
     * @param array $finding Finding.
     * @param array $rows Rows.
     * @return array|null
     */
    private static function diagnostic_fact(array $finding,array $rows): ?array
    {
        $keys = array(
            'core.version'=>'version','core.https'=>'both_urls_https','core.debug'=>'wp_debug',
            'core.memory'=>'php_limit_bytes','core.cron'=>'page_triggered_cron_disabled',
            'core.filesystem'=>'core_root_writable','core.dropins'=>'external_object_cache_active',
            'core.connectivity'=>'actual_connectivity','core.integrity'=>'matched',
            'core.audit_version'=>'version','core.audit_integrity'=>'matched','core.audit_installation'=>'config_file_present','core.audit_configuration'=>'environment_code','core.audit_permissions'=>'world_writable_paths','core.audit_security'=>'default_role_privileged','core.audit_vulnerabilities'=>'vulnerability_count','core.audit_cron'=>'overdue_events','core.audit_maintenance'=>'core_update_policy','core.audit_urls'=>'both_urls_https','core.audit_functionality'=>'registered_image_sizes','core.audit_roles'=>'administrator_count','core.audit_multisite'=>'multisite_enabled',
            'database.version'=>'version','database.connection'=>'round_trip_ms',
            'database.tables'=>'estimated_data_index_bytes','database.options'=>'autoload_bytes',
            'database.transients'=>'expired_markers','database.revisions'=>'revisions',
            'runtime.php_version'=>'php_version_id','runtime.lifecycle'=>'security_end',
            'runtime.memory'=>'php_memory_bytes','runtime.request_limits'=>'upload_bytes',
            'runtime.wordpress'=>'wp_version','runtime.database_advisor'=>'community_end',
        );
        $key = $keys[$finding['check_id']] ?? (strpos( $finding['check_id'],'health.' ) === 0 ? 'native_status' : '');
        foreach ($rows as $row) {
            if ('' !== $key && $row[4] === $key) {
return $row; }
        }
        return null;
    }

    /**
     * Core observation source.
     *
     * @param array $finding Finding.
     * @return string
     */
    private static function core_observation_source(array $finding): string
    {
        if (($finding['measured_at']??'')===''||strpos( $finding['check_id']??'','core.audit_' )!==0) {
return '';
        }
        $source=$finding['source']??'';
        $labels=array('wordpress_checksums'=>'Official checksum comparison','core_filesystem_survey'=>'Bounded local filesystem survey','core_security_audit'=>'Bounded stored-privilege and security survey','core_advisory_sources'=>'Advisory provider responses','wpvulnerability'=>'Advisory provider attempt');
        if (isset( $labels[$source] )) {
return TextCatalog::get( $labels[$source] );
        }
        if ('wordpress' === $source) {
return strpos( $finding['code']??'','core_audit_update_' )===0?__( 'WordPress.org update-service attempt','site-internals' ):__( 'Local configuration snapshot','site-internals' );
        }
        return '';
    }
    /**
     * Diagnostic scope.
     *
     * @param array $finding Finding.
     * @return string
     */
    private static function diagnostic_scope(array $finding): string
    {
        $labels = array('site'=>__( 'WordPress site','site-internals' ),'database'=>__( 'Database','site-internals' ),'runtime'=>__( 'PHP runtime','site-internals' ));
        return $labels[$finding['scope']] ?? $finding['scope'];
    }

    /**
     * Detect whether a measurement label represents a filesystem path or filename.
     *
     * @param string $label Measurement label.
     * @return bool
     */
    public static function core_is_path_label(string $label): bool
    {
        return 1 === preg_match( '/^(wp-|\/|\.)|\.php$/', $label );
    }

    /**
     * Map a formatted evidence row to a compact visual tone for sharp card display.
     *
     * @param array $row Formatted evidence row.
     * @return string
     */
    public static function core_value_tone(array $row): string
    {
        $tone = (string) ( $row[5] ?? 'neutral' );
        $val  = trim( (string) ( $row[1] ?? '' ) );
        if ('attention' === $tone) {
            return 'warning';
        }
        if ('unavailable' === $tone) {
            return 'muted';
        }
        if ('0' === $val || 1 === preg_match( '/^0\s*\/\s*\d+$/', $val )) {
            return 'zero';
        }
        if (1 === preg_match( '/^[\d.,]+(\s*(MB|KB|GB|B|s|days?|\/\s*\d+))?$/', $val ) || 1 === preg_match( '/^\d+\.\d+\.\d+/', $val )) {
            return 'metric';
        }
        if ('positive' === $tone) {
            return 'positive';
        }
        $positives = array( 'Present', 'Completed', 'Valid', 'Match', 'Active', 'Available', 'Configured', 'Known', 'Observed', 'Permitted', 'Published and unprotected', 'Yes', 'Enabled', 'Registered' );
        $muted     = array( 'Not present', 'Disabled', 'No', 'Inactive', 'Not assigned', 'Not configured', 'Not disabled', 'Not disabled by constant', 'Not disabled by constants', 'Not required', 'Not registered' );
        if (in_array( $val, $positives, true )) {
            return 'positive';
        }
        if (in_array( $val, $muted, true )) {
            return 'muted';
        }
        return 'neutral';
    }

    /**
     * Pick a balanced CSS grid column count for a measurement group.
     *
     * @param int $count Number of items in the group.
     * @return string
     */
    public static function core_grid_cols(int $count): string
    {
        if ($count <= 2) {
            return '2';
        }
        if (in_array( $count, array( 4, 7, 8 ), true )) {
            return '4';
        }
        return '3';
    }

    /**
     * Build a concise group summary pill string from formatted measurement rows.
     *
     * @param array $rows Group rows.
     * @return string
     */
    public static function core_group_summary(array $rows): string
    {
        $attention = 0;
        $present   = 0;
        $absent    = 0;
        $yes       = 0;
        $no        = 0;
        foreach ($rows as $row) {
            if ('attention' === ( $row[5] ?? '' )) {
                ++$attention;
            }
            $val = (string) ( $row[1] ?? '' );
            if ('Present' === $val) {
                ++$present;
            } elseif ('Not present' === $val) {
                ++$absent;
            } elseif ('Yes' === $val) {
                ++$yes;
            } elseif ('No' === $val) {
                ++$no;
            }
        }
        $parts = array();
        if ($attention > 0) {
            /* translators: Number of flagged measurements in a group. */
            $parts[] = sprintf( __( '%d attention', 'site-internals' ), $attention );
        }
        if ($present > 0 || $absent > 0) {
            if ($present > 0) {
                /* translators: Number of present items in a group. */
                $parts[] = sprintf( __( '%d present', 'site-internals' ), $present );
            }
            if ($absent > 0) {
                /* translators: Number of absent items in a group. */
                $parts[] = sprintf( __( '%d not present', 'site-internals' ), $absent );
            }
        } elseif ($yes >= 2 || $no >= 2) {
            if ($yes > 0) {
                /* translators: Number of Yes values in a group. */
                $parts[] = sprintf( __( '%d yes', 'site-internals' ), $yes );
            }
            if ($no > 0) {
                /* translators: Number of No values in a group. */
                $parts[] = sprintf( __( '%d no', 'site-internals' ), $no );
            }
        }
        if ($parts) {
            return implode( ' · ', $parts );
        }
        /* translators: Total number of measurements in a group. */
        return sprintf( __( '%d items', 'site-internals' ), count( $rows ) );
    }

    /**
     * Render one balanced grid of sharp clickable core measurement cards.
     *
     * @param string $title Group title.
     * @param array  $rows Formatted rows.
     */
    public static function render_core_card_group(string $title,array $rows): void
    {
        if (!$rows) {
            return;
        }
        $cols = self::core_grid_cols( count( $rows ) );
        ?>
        <section class="wpi-core-group">
            <header class="wpi-core-group-head">
                <h4><?php echo esc_html( $title ); ?></h4>
                <span class="wpi-core-group-pill"><?php echo esc_html( self::core_group_summary( $rows ) ); ?></span>
            </header>
            <div class="wpi-core-card-grid" data-cols="<?php echo esc_attr( $cols ); ?>">
                <?php
                foreach ($rows as $row) :
                    $tone      = self::core_value_tone( $row );
                    $is_metric = 'metric' === $tone || 'zero' === $tone;
                    $is_path   = self::core_is_path_label( (string) $row[0] );
                    $explain   = '' !== ( $row[2] ?? '' )
                        ? (string) $row[2]
                        : sprintf(
                            /* translators: 1: measurement label, 2: recorded value. */
                            __( 'Read-only observation for %1$s recorded as %2$s.', 'site-internals' ),
                            (string) $row[0],
                            (string) $row[1]
                        );
                    ?>
                    <details class="wpi-core-card" data-evidence-key="<?php echo esc_attr( $row[4] ); ?>" data-tone="<?php echo esc_attr( $tone ); ?>"<?php echo 'warning' === $tone ? ' data-flag="warning"' : ''; ?>>
                        <summary>
                            <div class="wpi-core-card-top">
                                <span class="wpi-core-card-label<?php echo $is_path ? ' is-path' : ''; ?>"><?php echo esc_html( $row[0] ); ?></span>
                                <span class="wpi-core-dot" data-tone="<?php echo esc_attr( $tone ); ?>" aria-hidden="true"></span>
                            </div>
                            <div class="wpi-core-card-val">
                                <?php if ($is_metric) : ?>
                                    <strong class="wpi-core-card-metric" data-tone="<?php echo esc_attr( $tone ); ?>"><?php echo esc_html( $row[1] ); ?></strong>
                                <?php else : ?>
                                    <span class="wpi-core-val-tag" data-tone="<?php echo esc_attr( $tone ); ?>">
                                        <?php if ('warning' === $tone) : ?>
                                            <span aria-hidden="true">&#9650;</span>
                                        <?php endif; ?>
                                        <span><?php echo esc_html( $row[1] ); ?></span>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </summary>
                        <div class="wpi-core-card-body"><?php echo esc_html( $explain ); ?></div>
                    </details>
                <?php endforeach; ?>
            </div>
        </section>
        <?php
    }

    /**
     * UI-020 Option B: use compact cards, preserve all recorded measurements.
     *
     * @param array $rows Rows.
     * @param array $finding Finding.
     * @param bool  $core_audit Whether to render sharp UIBMS expandable cards.
     */
    private static function diagnostic_cards(array $rows,array $finding,bool $core_audit=false)
    {
        $groups=DiagnosticPresentation::groups( $finding['check_id'],$rows );
        if (!$groups) {
            return;
        }
        if ($core_audit) {
            echo '<div class="wpi-core-groups">';
            foreach ($groups as $group) {
                self::render_core_card_group( $group['title'], $group['rows'] );
            }
            echo '</div>';
            return;
        }
        ?>
        <div class="panel wpi-evidence-groups"
        <?php
        if (count( $groups )===3&&'core.audit_installation' === $finding['check_id']) {
echo ' data-layout="installation"';}
?>
>
            <?php foreach ($groups as $group) : ?>
                <section class="wpi-evidence-card">
                    <header><h4><?php echo esc_html( $group['title'] ); ?></h4><span class="wpi-muted"><?php echo esc_html( count( $group['rows'] ) ); ?></span></header>
                    <dl class="wpi-evidence-rows">
                        <?php foreach ($group['rows'] as $row) : ?>
                            <div class="wpi-evidence-row" data-evidence-key="<?php echo esc_html( $row[4] ); ?>">
                                <dt><?php echo esc_html( $row[0] ); ?></dt>
                                <dd class="wpi-diagnostic-value" data-tone="<?php echo esc_html( $row[5] ); ?>">
                                <?php
                                if ('positive' === $row[5]) {
self::icon( 'check' );
} elseif ('attention' === $row[5]) {
self::icon( 'warning' );}
?>
<span><?php echo esc_html( $row[1] ); ?></span></dd>
                                <?php
                                if ('' !== $row[2]) :
?>
<dd class="wpi-evidence-note"><?php echo esc_html( $row[2] ); ?></dd><?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </dl>
                </section>
            <?php endforeach; ?>
        </div>
        <?php
    }

    /**
     * Native radio selection mirrors Site Information. No JS, requests or saved preference.
     *
     * @param array $records Records.
     * @param mixed $heading Heading.
     * @param mixed $empty_message Empty message.
     * @param bool  $core_audit Core audit.
     * @param array $audit_state Audit state.
     */
    private static function diagnostic_workspace(array $records,$heading,$empty_message,bool $core_audit=false,array $audit_state=array())
    {
        // The current modules have at most nine checks. Keep every record accessible
        // through the original disclosure renderer if a future module exceeds this UI cap.
        if (!$records || count( $records ) > 16) {
self::findings( $records,$heading,$empty_message );
return; }
        $records = array_values( $records );
        if ($core_audit) {
            // Visually float Security checks first while keeping radio/pane indexes paired 1:1.
            $area_rank = array( 'Security' => 0, 'Installation' => 1, 'Operations' => 2, 'Access' => 3 );
            $indexed = array();
            foreach ($records as $idx => $rec) {
                $nav = DiagnosticPresentation::nav( $rec['check_id'], self::group( $rec['check_id'] ) );
                $indexed[] = array( $area_rank[ $nav[0] ] ?? 9, $idx, $rec );
            }
            usort(
                $indexed,
                static function ($a, $b) {
                    return $a[0] === $b[0] ? $a[1] <=> $b[1] : $a[0] <=> $b[0];
                }
            );
            $records = array_column( $indexed, 2 );
        }
        $selected=0;
        $category=$core_audit?RequestInput::get( 'wpi_category' ):null;
        if (is_string( $category )) {
foreach ($records as $i=>$record) {
if ($record['check_id']===$category) {
$selected=$i;
        }
        }
        }
        $core_attention_count = 0;
        $core_unverified_count = 0;
        if ($core_audit) {
            foreach ($records as $rec) {
                if (in_array( $rec['status'], array( 'critical', 'warning', 'optimization' ), true )) {
                    ++$core_attention_count;
                } elseif (in_array( $rec['status'], array( 'not_verified', 'restricted' ), true )) {
                    ++$core_unverified_count;
                }
            }
        }
        ?>
        <section id="wpi-diagnostic-workspace" class="wpi-diagnostic-workspace" aria-labelledby="wpi-results-heading">
            <?php foreach ($records as $i=>$finding) : ?>
                <input class="wpi-diagnostic-choice" type="radio" name="wpi_diagnostic_selection" id="wpi-diagnostic-select-<?php echo esc_html( $i ); ?>" aria-labelledby="wpi-diagnostic-label-<?php echo esc_html( $i ); ?>" aria-controls="wpi-diagnostic-pane-<?php echo esc_html( $i ); ?>"
                <?php
                if ($i===$selected) {
echo ' checked';}
?>
>
            <?php endforeach; ?>
            <div class="wpi-diagnostic-layout">
                <div class="panel wpi-diagnostic-index">
                    <header class="wpi-diagnostic-index-heading"><h2 id="wpi-results-heading"><?php echo esc_html( $heading ); ?> <span class="wpi-count"><?php echo esc_html( count( $records ) ); ?></span></h2></header>
                    <?php
                    if ($core_audit) :
?>
<div class="wpi-diagnostic-search" hidden><label for="wpi-diagnostic-filter"><?php esc_html_e( 'Find a check','site-internals' ); ?></label><input id="wpi-diagnostic-filter" type="search" autocomplete="off" placeholder="<?php esc_html_e( 'Find a check…','site-internals' ); ?>"><div class="wpi-core-filter-chips" role="group" aria-label="<?php esc_attr_e( 'Filter checks by status', 'site-internals' ); ?>"><button type="button" class="wpi-core-chip" data-status-filter="all" aria-pressed="true"><?php echo esc_html( sprintf( /* translators: Total checks. */ __( 'All %d', 'site-internals' ), count( $records ) ) ); ?></button><button type="button" class="wpi-core-chip" data-status-filter="warning" aria-pressed="false"><?php echo esc_html( sprintf( /* translators: Attention checks. */ __( 'Attention %d', 'site-internals' ), $core_attention_count ) ); ?></button><button type="button" class="wpi-core-chip" data-status-filter="not_verified" aria-pressed="false"><?php echo esc_html( sprintf( /* translators: Unverified checks. */ __( 'Unverified %d', 'site-internals' ), $core_unverified_count ) ); ?></button></div><p id="wpi-diagnostic-no-match" class="wpi-muted" role="status" hidden><?php esc_html_e( 'No matching categories. Clear the search or filter to see all checks.','site-internals' ); ?></p></div><?php endif; ?>
                    <?php
                    $area='';
foreach ($records as $i=>$finding) :
$nav=DiagnosticPresentation::nav( $finding['check_id'],self::group( $finding['check_id'] ) );
                        if ('' !== $nav[0]&&$nav[0]!==$area) {
$area=$nav[0];
                        ?>
                        <h3 class="wpi-diagnostic-area"><?php echo esc_html( $area ); ?></h3><?php } ?>
                        <label class="wpi-diagnostic-item" data-area="<?php echo esc_html( $nav[0] ); ?>" data-status="<?php echo esc_attr( in_array( $finding['status'], array( 'critical', 'warning', 'optimization' ), true ) ? 'warning' : ( in_array( $finding['status'], array( 'not_verified', 'restricted' ), true ) ? 'not_verified' : 'info' ) ); ?>" for="wpi-diagnostic-select-<?php echo esc_html( $i ); ?>" id="wpi-diagnostic-label-<?php echo esc_html( $i ); ?>">
                            <span class="wpi-diagnostic-tile"><?php self::icon( $nav[1] ); ?></span>
                            <span class="wpi-diagnostic-item-copy"><strong><?php echo esc_html( self::title( $finding ) ); ?></strong></span>
                            <span class="wpi-diagnostic-nav-status">
                            <?php
                            if (!$core_audit && 'information' === $finding['status']) {
self::icon( 'arrow' );
?>
<span class="wpi-nav-status-text"><?php esc_html_e( 'Information','site-internals' ); ?></span>
<?php
} else {
self::status( $finding['status'],true,'' === $finding['measured_at'] ); }
?>
</span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <div class="wpi-diagnostic-panes">
                    <?php
                    foreach ($records as $i=>$finding) :
                        $rows=DiagnosticPresentation::rows( $finding );
                        $available=array_values(
                            array_filter(
                                $rows,
                                static function ($row) {
                                return $row[3];
                                } 
                            ) 
                        );
                        $unavailable=array_values(
                            array_filter(
                                $rows,
                                static function ($row) {
                                return !$row[3];
                                } 
                            ) 
                        );
                    ?>
                        <article class="wpi-result wpi-diagnostic-pane" id="wpi-diagnostic-pane-<?php echo esc_html( $i ); ?>" aria-labelledby="wpi-diagnostic-title-<?php echo esc_html( $i ); ?>">
                            <header class="panel wpi-diagnostic-selected">
                                <div class="wpi-diagnostic-heading-copy"><div class="wpi-diagnostic-heading-line"><?php self::icon( DiagnosticPresentation::nav( $finding['check_id'],self::group( $finding['check_id'] ) )[1] ); ?><h3 id="wpi-diagnostic-title-<?php echo esc_html( $i ); ?>"><?php echo esc_html( self::title( $finding ) ); ?></h3><?php self::status( $finding['status'],false,'' === $finding['measured_at'] ); ?></div>
                                    <p class="wpi-muted wpi-diagnostic-recorded"><?php echo esc_html( self::diagnostic_scope( $finding ) ); ?> · <?php echo esc_html( '' !== $finding['measured_at']?sprintf( TextCatalog::get( 'Recorded %s' ),DateDisplay::format( $finding['measured_at'] ) ):__( 'Not run yet','site-internals' ) ); ?>
                                    <?php
                                    if ('wordpress_site_health' === $finding['source']) {
echo ' · '.esc_html( __( 'WordPress Site Health','site-internals' ) );
} $observed=self::core_observation_source( $finding );
if ('' !== $observed) {
echo ' · '.esc_html( $observed );}
?>
</p>
                                    <div class="wpi-diagnostic-context"><p><?php echo esc_html( self::explanation( $finding ) ); ?></p>
                                    <?php
                                    if ('core.connectivity' === $finding['check_id'] && current_user_can( 'view_site_health_checks' )) :
?>
<a class="wpi-text-action" href="<?php echo esc_url( self::link( 'health' ) ); ?>"><?php esc_html_e( 'Open Site Health','site-internals' ); ?><?php self::icon( 'arrow' ); ?></a><?php endif; ?>
                                    </div>
                                </div>

                            </header>
                            <section class="wpi-diagnostic-technical" aria-label="<?php esc_html_e( 'Measurements','site-internals' ); ?>">
                                <header class="wpi-evidence-heading"><h3><?php esc_html_e( 'Measurements','site-internals' ); ?></h3><div class="wpi-evidence-heading-tools"><?php if ($core_audit && $available) : ?><button type="button" class="wpi-core-toggle-all" hidden><?php esc_html_e( 'Expand all explanations', 'site-internals' ); ?></button><?php endif; ?><span class="wpi-muted"><?php echo esc_html( sprintf( TextCatalog::get( '%d available' ),count( $available ) ) ); ?>
                                <?php
                                if ($unavailable) {
echo ' · '.esc_html( sprintf( TextCatalog::get( '%d unavailable' ),count( $unavailable ) ) );}
?>
</span></div></header>
                                <?php
                                if ($core_audit&&in_array( $finding['check_id'],array('core.audit_integrity','core.audit_configuration','core.audit_vulnerabilities','core.audit_cron','core.audit_maintenance'),true )) :
                                    require_once __DIR__.'/class-corediagnosticpanels.php';
                                    CoreDiagnosticPanels::render(
                                        $finding,
                                        $available,
                                        $audit_state,
                                        static function ($name) {
                                        self::icon( $name );
                                        } 
                                    );
                                elseif ($available) :
self::diagnostic_cards( $available,$finding,$core_audit ); else :
                                ?>
                                <div class="panel"><p class="wpi-muted"><?php esc_html_e( 'No measurements available for this result.','site-internals' ); ?></p></div><?php endif; ?>
                                <div class="panel wpi-diagnostic-disclosures">
                                <?php if ($unavailable) : ?>
                                    <details class="wpi-diagnostic-unavailable"><summary><?php echo esc_html( sprintf( TextCatalog::get( 'Not available / not verified (%d)' ),count( $unavailable ) ) ); ?></summary><?php self::diagnostic_cards( $unavailable,$finding,$core_audit ); ?></details>
                                <?php endif; ?>
                                <details class="wpi-developer"><summary><?php esc_html_e( 'Developer details','site-internals' ); ?></summary>
                                    <dl><?php foreach (array('check_id'=>__( 'Check','site-internals' ),'code'=>__( 'Result code','site-internals' ),'source'=>__( 'Source','site-internals' ),'scope'=>__( 'Scope','site-internals' ),'confidence'=>__( 'Confidence','site-internals' ),'evidence'=>__( 'Raw evidence','site-internals' )) as $key=>$label) : ?>
                                        <div><dt><?php echo esc_html( $label ); ?></dt><dd><?php echo esc_html( $finding[$key] ); ?></dd></div>
                                    <?php endforeach; ?></dl>
                                </details>
                                <?php
                                if ($core_audit) {
if ('core.audit_vulnerabilities' === $finding['check_id']) {
CoreAuditView::providers( $audit_state );
}CoreAuditView::links( $finding ); }
?>
                                </div>
                            </section>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
        <?php
    }

    /**
     * Render.
     *
     * @param array $view View.
     */
    public static function render(array $view = array('storage' => 'uninitialized', 'findings' => array()))
    {
        if (!current_user_can( 'manage_options' )) {
            wp_die( esc_html__( 'You are not allowed to view Site Internals.', 'site-internals' ), '', array('response' => 403) );
            return;
        }
        require_once __DIR__ . '/class-coretext.php';
        require_once __DIR__ . '/class-databasetext.php';
        require_once __DIR__ . '/class-runtimetext.php';
        require_once __DIR__ . '/class-evidencetext.php';
        require_once __DIR__ . '/class-diagnosticpresentation.php';
        require_once __DIR__ . '/class-healthtext.php';
        $modules = array(
            'core' => array('title' => __( 'WordPress', 'site-internals' ), 'description' => __( 'Core configuration, updates and site functionality.', 'site-internals' ), 'action' => __( 'Run WordPress checks', 'site-internals' ), 'intro' => __( 'Review WordPress settings and observed configuration without changing your site.', 'site-internals' )),
            'database' => array('title' => __( 'Database', 'site-internals' ), 'description' => __( 'Storage, options, transients and revisions.', 'site-internals' ), 'action' => __( 'Run database checks', 'site-internals' ), 'intro' => __( 'Understand the database behind your site with bounded, read-only measurements.', 'site-internals' )),
            'runtime' => array('title' => __( 'PHP', 'site-internals' ), 'description' => __( 'Runtime settings, extensions and upgrade guidance.', 'site-internals' ), 'action' => __( 'Run PHP diagnostics', 'site-internals' ), 'intro' => __( 'Understand your PHP environment and plan safer software upgrades. No configuration is changed.', 'site-internals' )),
        );
        // UI-024: presentation order only; existing route keys remain unchanged.
        $navigation = array('overview' => __( 'Overview', 'site-internals' ), 'site_info' => __( 'Site Information', 'site-internals' ), 'core' => $modules['core']['title'], 'optimization' => __( 'Core Optimization','site-internals' ), 'security' => __( 'WordPress Security','site-internals' ), 'plugins' => __( 'Plugins','site-internals' ), 'frontend' => __( 'Frontend','site-internals' ), 'database' => $modules['database']['title'], 'runtime' => $modules['runtime']['title'], 'infrastructure' => __( 'Infrastructure', 'site-internals' ), 'health' => __( 'Site Health', 'site-internals' ), 'findings' => __( 'Findings', 'site-internals' ), 'report' => __( 'Full Site Report', 'site-internals' ), 'settings' => __( 'Settings', 'site-internals' ));
        $navigation_groups = array(
            'overview'=>array('site_info','findings'),
            'core'=>array('optimization','security','plugins','frontend'),
            'infrastructure'=>array('runtime','database'),
            'health'=>array('findings','report'),
            'settings'=>array(),
        );
        $requested = RequestInput::get( 'wpi_view','overview' );
        // Compatibility aliases for existing bookmarks and earlier mail links.
        if ('automation' === $requested) {
$requested='settings';
        }
        if ('components' === $requested) {
$requested='plugins';
        }
        $active = is_string( $requested ) && isset( $navigation[$requested] ) ? $requested : 'overview';
        $storage = $view['storage'];
        // Preserve only the newest returned record per check. The storage layer remains bounded.
        $latest = array();
        foreach ($view['findings'] as $record) {
            if (!isset( $latest[$record['check_id']] )) {
$latest[$record['check_id']] = $record; }
        }
        // Keep earlier observations accessible even after related native health tests.
        $records = array_values( $latest );
        $groups = array('core' => array(), 'database' => array(), 'runtime' => array(), 'health' => array());
        $attention = 0;
        foreach ($records as $record) {
            $groups[self::group( $record['check_id'] )][] = $record;
            if (in_array( $record['status'], array('critical', 'warning', 'optimization'), true )) {
++$attention; }
        }
        $last = $records ? DateDisplay::format( $records[0]['measured_at'] ) : __( 'No recorded findings', 'site-internals' );
        ?>
        <div class="wrap wpi-wrap">
            <div id="wpi-dashboard" class="stack" data-wpi-view="<?php echo esc_html( $active ); ?>" data-wpi-version="<?php echo esc_html( Menu::VERSION ); ?>" data-wpi-nav-nonce="<?php echo esc_html( function_exists( 'wp_create_nonce' )?wp_create_nonce( 'wpi_navigation' ):'' ); ?>" data-uibms data-theme="light" data-palette="custom" data-density="compact" data-shape="sharp" data-border="subtle" data-shadow="default" data-typography="default" data-effects="minimal" data-material="default">
                <header class="wpi-header panel">
                    <div class="wpi-identity"><span class="wpi-brand"><?php self::icon( 'brand' ); ?></span><div><h1><?php esc_html_e( 'Site Internals', 'site-internals' ); ?></h1><p><?php esc_html_e( 'Website intelligence by UIBMS', 'site-internals' ); ?></p></div></div>
                    <div class="wpi-header-meta"><span class="wpi-version">v<?php echo esc_html( Menu::VERSION ); ?></span><span class="wpi-local"><?php self::icon( 'shield' ); ?><?php esc_html_e( 'Local diagnostics', 'site-internals' ); ?></span></div>
                    <details class="wpi-header-menu" data-wpi-header-menu>
                        <summary class="wpi-header-menu-summary"><span class="wpi-nav-current"><?php echo esc_html( $navigation[$active] ); ?></span><span class="wpi-menu-label"><?php esc_html_e( 'Sections','site-internals' ); ?></span><span class="wpi-menu-icon" aria-hidden="true"><span></span><span></span></span></summary>
                        <nav class="wpi-nav" aria-label="<?php esc_html_e( 'Site Internals sections', 'site-internals' ); ?>">
                            <?php foreach ($navigation_groups as $parent=>$children) : ?>
                                <div class="wpi-nav-group" data-wpi-nav-group="<?php echo esc_html( $parent ); ?>">
                                    <a class="wpi-nav-parent" tabindex="0" data-wpi-nav-key="<?php echo esc_html( $parent ); ?>" href="<?php echo esc_url( self::link( $parent ) ); ?>"
                                    <?php
                                    if ($parent===$active) {
echo ' aria-current="page"';}
?>
><?php self::icon( $parent ); ?><span><?php echo esc_html( $navigation[$parent] ); ?></span></a>
                                    <?php
                                    if ($children) :
?>
<details class="wpi-nav-dropdown">
                                        <summary aria-label="<?php echo esc_html( sprintf( TextCatalog::get( 'Sections under %s' ),$navigation[$parent] ) ); ?>"><svg class="wpi-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true" focusable="false"><path d="m6 9 6 6 6-6"/></svg></summary>
                                        <div class="wpi-nav-group-links">
                                            <?php
                                            foreach ($children as $key) :
$alias='health' === $parent&&'findings' === $key;
?>
                                                <a tabindex="0" data-wpi-nav-key="<?php echo esc_html( $alias?'health-findings':$key ); ?>" href="<?php echo esc_url( self::link( $key ) ); ?>"
                                                <?php
                                                if (!$alias&&$key===$active) {
echo ' aria-current="page"';}
?>
><?php self::icon( $key ); ?><span><?php echo esc_html( $navigation[$key] ); ?></span></a>
                                            <?php endforeach; ?>
                                        </div>
                                    </details><?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </nav>
                    </details>
                </header>
                <?php
                if ('restricted' === $storage) :
?>
<div class="wpi-notice" role="status"><?php self::icon( 'warning' ); ?><p><?php esc_html_e( 'Diagnostic storage is unavailable or restricted. Missing data is not a healthy result.', 'site-internals' ); ?></p></div><?php endif; ?>
                <?php
                $outcome = RequestInput::get( 'wpi_run','' ); if ('saved' === $outcome) :
?>
<div class="wpi-notice" role="status" data-wpi-success><?php self::icon( 'check' ); ?><p><?php esc_html_e( 'Diagnostic results saved. Review the session progress and latest available records below.', 'site-internals' ); ?></p></div>
                <?php
                elseif ('busy' === $outcome) :
?>
<div class="wpi-notice" role="status"><?php self::icon( 'clock' ); ?><p><?php esc_html_e( 'A diagnostic request or saved scan is already active. Resume the saved scan or retry after the request finishes.', 'site-internals' ); ?></p></div>
                <?php
                elseif ('restricted' === $outcome) :
?>
<div class="wpi-notice" role="status"><?php self::icon( 'warning' ); ?><p>
                <?php
                    $reasons=array('session_changed'=>__( 'The saved scan changed. Refresh before continuing.','site-internals' ),'no_progress'=>__( 'The scanner made no progress in this step. Saved evidence is retained; retry once or review host limits.','site-internals' ),'working_state_missing'=>__( 'Required working data is missing. Earlier reports remain intact.','site-internals' ),'capability'=>__( 'Required diagnostic permissions are unavailable.','site-internals' ));
                    $reason=RequestInput::get( 'wpi_reason','' );
                    echo esc_html( is_string( $reason )&&isset( $reasons[$reason] )?$reasons[$reason]:__( 'Results could not be saved. Check storage availability or permissions.','site-internals' ) );
                    ?>
                    </p></div><?php endif; ?>
                <?php if ('overview' === $active) : ?>
                    <section class="panel wpi-hero" aria-labelledby="wpi-overview-heading">
                        <div class="wpi-hero-copy"><span class="wpi-eyebrow"><?php esc_html_e( 'YOUR WEBSITE AT A GLANCE', 'site-internals' ); ?></span><h2 id="wpi-overview-heading"><?php esc_html_e( 'Know your website better.', 'site-internals' ); ?></h2>
                            <p class="wpi-intro"><?php esc_html_e( 'Understand what is working, what needs attention and where to start. You decide when to run a check.', 'site-internals' ); ?></p>
                            <?php self::form( 'core_audit_quick', __( 'Run WordPress quick check', 'site-internals' ) ); ?>
                            <p class="wpi-footnote"><?php self::icon( 'shield' ); ?><?php esc_html_e( 'Automatic diagnostics are optional; no automatic repairs or setting changes.', 'site-internals' ); ?></p>
                        </div>
                        <aside class="wpi-overview-state" aria-label="<?php esc_html_e( 'Recent diagnostic activity', 'site-internals' ); ?>">
                            <span class="wpi-eyebrow"><?php esc_html_e( 'RECENT ACTIVITY', 'site-internals' ); ?></span>
                            <?php if (!$records) : ?>
                                <span class="wpi-state-icon"><?php self::icon( 'empty' ); ?></span><h3><?php echo esc_html( 'uninitialized' === $storage ? __( 'Not yet analyzed', 'site-internals' ) : ('restricted' === $storage ? __( 'Records unavailable', 'site-internals' ) : __( 'No recent records', 'site-internals' )) ); ?></h3><p><?php echo esc_html( 'uninitialized' === $storage ? __( 'Run your first check to start collecting evidence.', 'site-internals' ) : ('restricted' === $storage ? __( 'Check storage availability before interpreting diagnostic results.', 'site-internals' ) : __( 'Run a check to collect or refresh your findings.', 'site-internals' )) ); ?></p>
                            <?php else : ?>
                                <div class="wpi-metrics"><div><strong><?php echo esc_html( count( $records ) ); ?></strong><span><?php esc_html_e( 'Recent checks', 'site-internals' ); ?></span></div><div><strong><?php echo esc_html( $attention ); ?></strong><span><?php esc_html_e( 'Needs review', 'site-internals' ); ?></span></div></div>
                                <p><?php esc_html_e( 'Counts reflect the latest available records only.', 'site-internals' ); ?></p><a class="wpi-text-action" href="<?php echo esc_url( self::link( 'findings' ) ); ?>"><?php esc_html_e( 'Review findings', 'site-internals' ); ?><?php self::icon( 'arrow' ); ?></a>
                            <?php endif; ?>
                        </aside>
                    </section>
                    <?php
                    require_once __DIR__.'/class-overview.php';
                    Overview::render(
                        $latest,
                        $groups,
                        $last,
                        Overview::php_report(),
                        static function ($key) {
                        self::icon( $key );
                        },
                        static function ($key) {
                        return self::link( $key );
                        }
                    );
                        ?>
                <?php
                elseif ('security' === $active) :
require_once __DIR__.'/class-securityview.php';
SecurityView::render(
    static function ($name) {
    self::icon( $name );
    } 
);
?>
                <?php
                elseif ('plugins' === $active) :
require_once __DIR__.'/class-pluginmanagement.php';
PluginManagement::render(
    static function ($name) {
    self::icon( $name );
    } 
);
?>
                <?php
                elseif ('optimization' === $active) :
require_once __DIR__.'/class-optimizationpolicyview.php';
OptimizationPolicyView::render(
    static function ($name) {
    self::icon( $name );
    } 
);
?>
                <?php
                elseif ('frontend' === $active) :
require_once __DIR__ . '/class-frontendview.php';
FrontendView::render();
?>
                <?php
                elseif ('site_info' === $active) :
require_once __DIR__ . '/class-siteinformation.php';
SiteInformation::render();
?>
                <?php
                elseif ('infrastructure' === $active) :
require_once __DIR__ . '/class-infrastructure.php';
Infrastructure::render();
?>
                <?php
                elseif ('settings' === $active) :
require_once __DIR__ . '/class-settings.php';
Settings::render();
?>
                <?php
                elseif ('report' === $active) :
require_once __DIR__.'/class-fullsitereport.php';
FullSiteReport::render();
?>
                <?php
                elseif ('health' === $active) :
$cached=HealthText::cached_summary();
?>
                    <section class="panel wpi-module-hero"><div class="wpi-module-intro"><span class="wpi-module-icon"><?php self::icon( 'health' ); ?></span><div><h2><?php esc_html_e( 'Site Health','site-internals' ); ?></h2><p><?php esc_html_e( 'Review selected native WordPress checks without changing your site.','site-internals' ); ?></p></div></div><span class="wpi-footnote"><?php self::icon( 'shield' ); ?><?php esc_html_e( 'Explicit tests only','site-internals' ); ?></span></section>
                    <?php self::diagnostic_summary( $groups['health'] ); ?>
                    <section class="panel wpi-results" aria-labelledby="wpi-cached-health-heading"><header class="wpi-section-head"><div><h2 id="wpi-cached-health-heading"><?php esc_html_e( 'WordPress health summary','site-internals' ); ?></h2><p class="wpi-muted"><?php esc_html_e( 'Cached native Site Health counts. Collection date is unknown; these are not the results of a new scan.','site-internals' ); ?></p></div></header>
                        <?php
                        if (null !== $cached) :
?>
<dl class="wpi-environment-grid"><div><dt><?php esc_html_e( 'Good results','site-internals' ); ?></dt><dd><?php echo esc_html( $cached['good'] ); ?></dd></div><div><dt><?php esc_html_e( 'Recommended improvements','site-internals' ); ?></dt><dd><?php echo esc_html( $cached['recommended'] ); ?></dd></div><div><dt><?php esc_html_e( 'Critical issues','site-internals' ); ?></dt><dd><?php echo esc_html( $cached['critical'] ); ?></dd></div></dl>
<?php
else :
?>
<p class="wpi-muted"><?php esc_html_e( 'No readable cached summary is available. You can run individual checks below.','site-internals' ); ?></p><?php endif; ?>
                    </section>
                    <section class="wpi-results wpi-diagnostic-health" aria-labelledby="wpi-health-heading"><header class="wpi-section-head"><div><h2 id="wpi-health-heading"><?php esc_html_e( 'Native tests','site-internals' ); ?></h2><p class="wpi-muted"><?php esc_html_e( 'Run selected native WordPress tests directly here. Network checks use a short timeout and verified HTTPS; results cover only the requested test.','site-internals' ); ?></p></div><span class="wpi-module-icon"><?php self::icon( 'health' ); ?></span></header>
                    <?php if (current_user_can( 'view_site_health_checks' )) : ?>
                        <div class="wpi-health-actions">
                            <?php
                            foreach (array(
                                array('health_local',__( 'Scheduled events and TLS capability','site-internals' ),__( 'Review late or missed scheduled events and local HTTPS transport capability.','site-internals' ),__( 'Run local checks','site-internals' )),
                                array('health_rest',__( 'REST API connectivity','site-internals' ),__( 'Send the native authenticated request to your own site.','site-internals' ),__( 'Test REST API','site-internals' )),
                                array('health_loopback',__( 'Loopback requests','site-internals' ),__( 'Check whether WordPress can make a request back to its own server.','site-internals' ),__( 'Test loopback','site-internals' )),
                                array('health_dotorg',__( 'WordPress.org connection','site-internals' ),__( 'Make one request to the official update-service host without sending login credentials.','site-internals' ),__( 'Test connection','site-internals' )),
                            ) as $check) :
                            ?>
                            <div class="panel"><div><h3><?php echo esc_html( $check[1] ); ?></h3><p class="wpi-muted"><?php echo esc_html( $check[2] ); ?></p></div><?php self::form( $check[0],$check[3],'health_local' === $check[0] ); ?></div><?php endforeach; ?>
                        </div>
                    <?php
                    else :
?>
<p><?php esc_html_e( 'The WordPress Site Health capability is required to run these tests.','site-internals' ); ?></p><?php endif; ?>
                    <p class="wpi-muted"><?php esc_html_e( 'A native result is not a full-site assessment. No settings are changed by Site Internals and no third-party Site Health tests are run automatically.','site-internals' ); ?></p></section>
                    <?php self::diagnostic_workspace( $groups['health'],__( 'Native Site Health findings','site-internals' ),__( 'Choose a native check above to start.','site-internals' ) ); ?>
                <?php
                elseif ('core' === $active) :
require_once __DIR__.'/class-coreauditview.php';
$prepared=CoreAuditView::prepare( $groups['core'] );
$audit_state=$view['core_audit']??array();
?>
                    <div class="panel wpi-core-overview"><?php CoreAuditView::controls( $audit_state ); ?><div class="wpi-core-split">
                    <?php
                    self::diagnostic_summary( $prepared['actual'],count( $prepared['ordered'] ),true,$audit_state );
CoreAuditView::session( $audit_state );
?>
</div><?php CoreAuditView::help(); ?></div>
<nav class="panel wpi-core-subtabs" aria-label="<?php esc_attr_e( 'WordPress diagnostics views', 'site-internals' ); ?>" hidden>
    <div role="tablist" class="wpi-core-subtab-list">
        <button type="button" role="tab" data-core-subtab="checks" aria-selected="true"><?php esc_html_e( 'Checks', 'site-internals' ); ?> <span class="wpi-core-subtab-count"><?php echo esc_html( (string) count( $prepared['ordered'] ) ); ?></span></button>
        <button type="button" role="tab" data-core-subtab="baseline" aria-selected="false"><?php esc_html_e( 'Baseline Diagnostics', 'site-internals' ); ?> <span class="wpi-core-subtab-count"><?php echo esc_html( (string) count( $prepared['legacy'] ) ); ?></span></button>
        <button type="button" role="tab" data-core-subtab="reports" aria-selected="false"><?php esc_html_e( 'Saved Reports & History', 'site-internals' ); ?></button>
    </div>
    <div class="wpi-core-subtab-actions">
        <?php if (current_user_can( 'view_site_health_checks' )) : ?>
            <a class="wpi-core-action-link" href="<?php echo esc_url( self::link( 'health' ) ); ?>"><?php esc_html_e( 'Native connectivity checks →', 'site-internals' ); ?></a>
        <?php endif; ?>
    </div>
</nav>
<?php
self::diagnostic_workspace( $prepared['ordered'],__( 'Diagnostics','site-internals' ),__( 'Run a check to collect evidence.','site-internals' ),true,$audit_state );
if (!(RequestInput::get( 'wpi_core_preview','' )==='1'&&RequestInput::get( 'wpi_detail','' )==='vulnerabilities')) {
CoreAuditView::details( $audit_state );
} CoreAuditView::legacy( $prepared['legacy'] );
?>
                <?php
                elseif ('runtime' === $active) :
require_once __DIR__.'/class-phpperformance.php';
                    PhpPerformance::render(
                        $groups['runtime'],
                        static function () {
                        self::form( 'php',__( 'Run PHP diagnostics','site-internals' ) );},
                        static function ($record) {
                        self::status( $record['status'] );
                        },
                        static function ($record) {
                        return self::explanation( $record );
                        }
                    );
                ?>
                <?php
                elseif (isset( $modules[$active] )) :
$module = $modules[$active];
?>
                    <section class="panel wpi-module-hero"><div class="wpi-module-intro"><span class="wpi-module-icon"><?php self::icon( $active ); ?></span><div><h2><?php echo esc_html( $module['title'] ); ?></h2><p><?php echo esc_html( $module['intro'] ); ?></p></div></div><?php self::form( $active, $module['action'] ); ?></section>
                    <?php
                    if ('database' === $active) {
require_once __DIR__.'/class-databasetaskmanager.php';
DatabaseTaskManager::render();
require_once __DIR__.'/class-databasemaintenanceview.php';
DatabaseMaintenanceView::render();
require_once __DIR__.'/class-autoloadview.php';
AutoloadView::render( $groups['database'] );}
?>
                    <?php
                    self::diagnostic_summary( $groups[$active] );
self::diagnostic_workspace( $groups[$active], __( 'Latest findings', 'site-internals' ), __( 'Run the check above to start reviewing this area.', 'site-internals' ) );
?>

                <?php
                elseif ('findings' === $active && (RequestInput::get( 'wpi_tab','' ))==='history') :
require_once __DIR__.'/class-history.php';
History::render();
?>
                <?php else : ?>
                    <div class="cluster" role="group" aria-label="<?php esc_html_e( 'Findings sections','site-internals' ); ?>"><span aria-current="page"><?php esc_html_e( 'Latest findings','site-internals' ); ?></span><a href="<?php echo esc_url( admin_url( 'admin.php?page=wp-internals&wpi_view=findings&wpi_tab=history' ) ); ?>"><?php esc_html_e( 'History & changes','site-internals' ); ?></a></div>
                    <section class="panel wpi-module-hero"><div class="wpi-module-intro"><span class="wpi-module-icon"><?php self::icon( 'findings' ); ?></span><div><h2><?php esc_html_e( 'Recorded findings', 'site-internals' ); ?></h2><p><?php esc_html_e( 'Review evidence from recent diagnostics, with technical details when you need them.', 'site-internals' ); ?></p></div></div><a class="wpi-text-action" href="<?php echo esc_url( self::link( 'overview' ) ); ?>"><?php esc_html_e( 'Explore diagnostics', 'site-internals' ); ?><?php self::icon( 'arrow' ); ?></a></section>
                    <?php self::findings( $records, __( 'Recent findings', 'site-internals' ), __( 'Choose a diagnostic area to collect your first findings.', 'site-internals' ) ); ?>
                <?php endif; ?>
                <?php
                if (in_array( $active,array('core','database','health'),true )) :
?>
<a class="wpi-text-action" href="<?php echo esc_url( admin_url( 'admin.php?page=wp-internals&wpi_view=findings&wpi_tab=history&wpi_area='.$active ) ); ?>"><?php esc_html_e( 'Review recorded history','site-internals' ); ?></a><?php endif; ?>
                <footer class="wpi-footer" data-wpi-success-notice-seconds="<?php echo esc_attr( (string) MonitoringPreferences::read()['success_notice_seconds'] ); ?>"><span><?php self::icon( 'shield' ); ?><?php esc_html_e( 'Site Internals by UIBMS', 'site-internals' ); ?></span>
                <?php
                if ('plugins' !== $active) :
?>
<details><summary><?php esc_html_e( 'About diagnostic data', 'site-internals' ); ?></summary><p><?php esc_html_e( 'Your first run initializes two dedicated database tables. Results stay local to this site. Up to 500 findings are retained. The latest attempt and last usable observation per check are protected from routine pruning; older history has 30-day retention. Detailed core reports use separate bounded storage. Scheduled diagnostics are opt-in and stored separately. History captures only authorized committed observations, with bounded retention and context-specific comparisons. No automatic optimizer or repairs are active.', 'site-internals' ); ?></p></details><?php endif; ?></footer>
            </div>
        </div>
        <?php
    }
}


