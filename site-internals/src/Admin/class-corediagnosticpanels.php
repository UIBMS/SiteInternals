<?php
/**
 * Core diagnostic panels definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

use UIBMS\WPInternals\Diagnostics\CoreAudit;

if (!defined( 'ABSPATH' )) {
exit; }

/** Read-only presentation of Core integrity, configuration, operational and advisory results. */
final class CoreDiagnosticPanels
{
    private const SEVERITIES=array('critical','high','medium','low','unscored');

    /**
     * Severity labels.
     *
     * @return array
     */
    private static function severity_labels(): array
    {
        return array('critical'=>__( 'Critical','site-internals' ),'high'=>__( 'High','site-internals' ),
            'medium'=>__( 'Medium','site-internals' ),'low'=>__( 'Low','site-internals' ),'unscored'=>__( 'Unscored','site-internals' ),);
    }
    /**
     * Metric.
     *
     * @param string   $label Label.
     * @param mixed    $value Value.
     * @param string   $note Note.
     * @param string   $tone Tone.
     * @param callable $icon Icon.
     * @param string   $symbol Symbol.
     */
    private static function metric(string $label,$value,string $note,string $tone,callable $icon,string $symbol='layers'): void
    {
        ?>
        <div class="wpi-core-metric" data-tone="<?php echo esc_attr( $tone ); ?>">
            <div class="wpi-core-metric-label"><?php $icon( $symbol ); ?><span><?php echo esc_html( $label ); ?></span></div>
            <strong><?php echo esc_html( is_int( $value )?number_format_i18n( $value ):$value ); ?></strong>
            <?php
            if ('' !== $note) :
?>
<span class="wpi-muted"><?php echo esc_html( $note ); ?></span><?php endif; ?>
        </div>
        <?php
    }
    /**
     * Property panel.
     *
     * @param string        $title Title.
     * @param array         $keys Keys.
     * @param array         $remaining Remaining.
     * @param callable|null $icon Icon.
     * @param string        $symbol Symbol.
     */
    private static function property_panel(string $title,array $keys,array &$remaining,?callable $icon=null,string $symbol='layers'): void
    {
        $items=array();
        foreach ($keys as $key) {
if (isset( $remaining[$key] )) {
$items[]=$remaining[$key];
unset( $remaining[$key] ); }
        }
        if (!$items) {
            return;
        }
        Dashboard::render_core_card_group( $title, $items );
        return;
        ?>
        <section class="wpi-core-property-panel">
            <h4>
            <?php
            if (null !== $icon) {
$icon( $symbol );}
?>
<?php echo esc_html( $title ); ?></h4>
            <dl>
                <?php foreach ($items as $row) : ?>
                    <div class="wpi-core-property" data-evidence-key="<?php echo esc_attr( $row[4] ); ?>">
                        <dt><strong><?php echo esc_html( $row[0] ); ?></strong>
                            <?php
                            if ('' !== $row[2]) :
?>
<span class="wpi-muted"><?php echo esc_html( $row[2] ); ?></span><?php endif; ?>
                        </dt>
                        <dd class="wpi-diagnostic-value" data-tone="<?php echo esc_attr( $row[5] ); ?>"><?php echo esc_html( $row[1] ); ?></dd>
                    </div>
                <?php endforeach; ?>
            </dl>
        </section>
        <?php
    }
    /**
     * Report matches.
     *
     * @param array $report Report.
     * @param array $finding Finding.
     * @param array $counts Counts.
     * @return bool
     */
    private static function report_matches(array $report,array $finding,array $counts): bool
    {
        if (!isset( $report['counts'],$report['checked_at'],$finding['measured_at'],$report['advisories'] )||!is_array( $report['counts'] )||!is_array( $report['advisories'] )||count( $report['advisories'] )!==array_sum( $counts )) {
return false;
        }
        foreach (self::SEVERITIES as $key) {
if (!isset( $report['counts'][$key] )||$report['counts'][$key]!==$counts[$key]) {
return false;
        }
        }
        $utc=new \DateTimeZone( 'UTC' );
        foreach (array($report['checked_at'],$finding['measured_at']) as $date) {
            if (!is_string( $date )||!preg_match( '/\A\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}\z/D',$date )) {
return false;
            }
        }
        $a=\DateTimeImmutable::createFromFormat( '!Y-m-d H:i:s',$report['checked_at'],$utc );
        $b=\DateTimeImmutable::createFromFormat( '!Y-m-d H:i:s',$finding['measured_at'],$utc );
        return $a&&$b&&$b->getTimestamp()>=$a->getTimestamp()&&$b->getTimestamp()-$a->getTimestamp()<=120;
    }
    /**
     * Severity.
     *
     * @param mixed $score Score.
     * @return string
     */
    private static function severity($score): string
    {
        if ((!is_int( $score )&&!is_float( $score ))||!is_finite( (float) $score )||$score<0||$score>10) {
return 'unscored';
        }
        return $score>=9?'critical':($score>=7?'high':($score>=4?'medium':'low'));
    }
    /**
     * Advisory rows.
     *
     * @param array $report Report.
     */
    private static function advisory_rows(array $report): void
    {
        $labels=self::severity_labels();
        $rows=is_array( $report['advisories']??null )?$report['advisories']:array();
        ?>
        <div class="wpi-core-advisory-list" data-core-advisory-list>
            <label class="wpi-core-advisory-filter" hidden><?php esc_html_e( 'Filter by severity','site-internals' ); ?>
                <select><option value=""><?php esc_html_e( 'All advisories','site-internals' ); ?></option>
                    <?php
                    foreach ($labels as $key=>$label) :
?>
<option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></option><?php endforeach; ?>
                </select>
            </label>
            <?php
            foreach ($rows as $entry) :
if (!is_array( $entry )) {
continue;
} $severity=self::severity( $entry['score']??null );
?>
                <details class="wpi-core-advisory-row" data-severity="<?php echo esc_attr( $severity ); ?>">
                    <?php
                    $adv_name = (string) ( $entry['name'] ?? __( 'Unnamed advisory', 'site-internals' ) );
                    $adv_cves = array();
                    if (!empty( $entry['cves'] ) && is_array( $entry['cves'] )) {
                        foreach ($entry['cves'] as $cve) {
                            if (is_string( $cve ) && $cve !== $adv_name) {
                                $adv_cves[] = $cve;
                            }
                        }
                    }
                    ?>
                    <summary><span class="wpi-core-advisory-name"><strong><?php echo esc_html( $adv_name ); ?></strong>
                        <?php if ($adv_cves) : ?>
                        <span class="wpi-muted"><?php echo esc_html( implode( ', ', $adv_cves ) ); ?></span><?php endif; ?></span>
                        <span class="wpi-core-severity" data-tone="<?php echo esc_attr( $severity ); ?>"><?php echo esc_html( $labels[$severity] ); ?></span>
                    </summary>
                    <div class="wpi-core-advisory-body">
                        <p><?php esc_html_e( 'CVSS','site-internals' ); ?> · <?php echo esc_html( $entry['score']??__( 'Not scored','site-internals' ) ); ?></p>
                        <?php
                        if (isset( $entry['epss'] )&&(is_float( $entry['epss'] )||is_int( $entry['epss'] ))) :
?>
<p>EPSS · <?php echo esc_html( number_format_i18n( $entry['epss']*100,1 ).'%' ); ?></p><?php endif; ?>
                        <?php $range=trim( ($entry['min_operator']??'').' '.($entry['min_version']??'').' '.($entry['max_operator']??'').' '.($entry['max_version']??'') ); ?>
                        <p><?php esc_html_e( 'Affected range','site-internals' ); ?> · <?php echo esc_html( '' !== $range?$range:__( 'Version-specific provider match','site-internals' ) ); ?></p>
                        <?php
                        if (($entry['unfixed']??null)===true) :
?>
<p><?php esc_html_e( 'No known fix reported','site-internals' ); ?></p><?php endif; ?>
                        <?php
                        if (!empty( $entry['kev'] )) :
?>
<p><?php esc_html_e( 'CISA known exploited','site-internals' ); ?></p><?php endif; ?>
                        <?php
                        foreach (array('providers'=>__( 'Providers','site-internals' ),'origins'=>__( 'Referenced sources','site-internals' )) as $key=>$label) :
if (!empty( $entry[$key] )&&is_array( $entry[$key] )) :
?>
                            <p><?php echo esc_html( $label.' · '.implode( ', ',array_filter( $entry[$key],'is_string' ) ) ); ?></p>
                        <?php
                        endif;
endforeach;
?>
                        <?php
                        $links=array_merge( array($entry['link']??null),is_array( $entry['references']??null )?$entry['references']:array() );
                        foreach (array_unique( array_filter( $links,'is_string' ) ) as $link) :
if (strpos( $link,'https://' )!==0) {
continue;
                        }
                        ?>
                            <a href="<?php echo esc_url( $link ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Advisory reference','site-internals' ); ?></a>
                        <?php endforeach; ?>
                    </div>
                </details>
            <?php endforeach; ?>
            <p class="wpi-muted" role="status" data-severity-empty hidden><?php esc_html_e( 'No advisories match this severity.','site-internals' ); ?></p>
        </div>
        <?php
    }
    /**
     * Vulnerabilities.
     *
     * @param array    $finding Finding.
     * @param array    $e E.
     * @param array    $rows Rows.
     * @param array    $state State.
     * @param callable $icon Icon.
     * @return bool
     */
    private static function vulnerabilities(array $finding,array $e,array $rows,array $state,callable $icon): bool
    {
        $counts=array();
        foreach (self::SEVERITIES as $key) {
            $value=$e[$key.'_vulnerabilities']??null;
            if (!is_int( $value )||$value<0) {
return false;
            }
            $counts[$key]=$value;
        }
        $total=array_sum( $counts );
        if (!isset( $e['vulnerability_count'] )||$e['vulnerability_count']!==$total) {
return false;
        }
        $labels=self::severity_labels();
        $report=($state['detail_key']??'')==='vulnerabilities'&&is_array( $state['detail']??null )?$state['detail']:null;
        $matching=null !== $report&&self::report_matches( $report,$finding,$counts );
        $can_load=$total>0&&CoreAudit::network_access();
        $url=admin_url( 'admin.php?'.http_build_query( array('page'=>'wp-internals','wpi_view'=>'core','wpi_category'=>'core.audit_vulnerabilities','wpi_detail'=>'vulnerabilities'),'','&',PHP_QUERY_RFC3986 ) );
        $severity_notes = array(
            'critical' => __( 'Highest-urgency advisories (typically CVSS 9.0–10.0), often remotely exploitable without authentication.', 'site-internals' ),
            'high'     => __( 'Serious flaws (CVSS 7.0–8.9) that can expose data or allow significant unintended control.', 'site-internals' ),
            'medium'   => __( 'Moderate-impact issues (CVSS 4.0–6.9) usually requiring specific conditions or privileges.', 'site-internals' ),
            'low'      => __( 'Lower-impact advisories (CVSS 0.1–3.9) with limited exposure or hard-to-meet prerequisites.', 'site-internals' ),
            'unscored' => __( 'Advisories returned without a CVSS score — common for older CVEs. Review applicability manually.', 'site-internals' ),
        );
        ?>
        <div class="wpi-core-special" data-core-special="vulnerabilities">
            <div class="wpi-core-severity-strip">
                <details class="wpi-core-card wpi-core-sev-card" data-tone="<?php echo $total > 0 ? 'warning' : 'zero'; ?>">
                    <summary>
                        <div class="wpi-core-card-top">
                            <span class="wpi-core-card-label"><?php esc_html_e( 'Total', 'site-internals' ); ?></span>
                            <span class="wpi-core-dot" data-tone="<?php echo $total > 0 ? 'warning' : 'zero'; ?>" aria-hidden="true"></span>
                        </div>
                        <div class="wpi-core-card-val"><strong class="wpi-core-card-metric"><?php echo esc_html( number_format_i18n( $total ) ); ?></strong></div>
                    </summary>
                    <div class="wpi-core-card-body"><?php esc_html_e( 'All matched WordPress core advisories reported across responding feeds for your version.', 'site-internals' ); ?></div>
                </details>
                <?php foreach ($counts as $key => $count) : ?>
                    <details class="wpi-core-card wpi-core-sev-card" data-sev="<?php echo esc_attr( $key ); ?>">
                        <summary>
                            <div class="wpi-core-card-top">
                                <span class="wpi-core-card-label"><?php echo esc_html( $labels[ $key ] ); ?></span>
                            </div>
                            <div class="wpi-core-card-val"><strong class="wpi-core-card-metric" data-tone="<?php echo $count > 0 ? 'metric' : 'zero'; ?>"><?php echo esc_html( number_format_i18n( $count ) ); ?></strong></div>
                        </summary>
                        <div class="wpi-core-card-body"><?php echo esc_html( $severity_notes[ $key ] ?? '' ); ?></div>
                    </details>
                <?php endforeach; ?>
            </div>
            <?php
            $cov_rows = array(
                array( __( 'Source', 'site-internals' ), ( $finding['source'] ?? '' ) === 'core_advisory_sources' ? __( 'WPVulnerability and NVD', 'site-internals' ) : __( 'WPVulnerability', 'site-internals' ), __( 'External vulnerability databases queried for WordPress core advisories.', 'site-internals' ), true, 'advisory_source', 'neutral' ),
            );
            if (isset( $e['providers_complete'] ) && is_int( $e['providers_complete'] )) {
                $cov_rows[] = array( __( 'Complete provider responses', 'site-internals' ), number_format_i18n( $e['providers_complete'] ) . ' / 2', __( 'Number of configured advisory feeds returning a complete response.', 'site-internals' ), true, 'providers_complete', $e['providers_complete'] < 2 ? 'attention' : 'positive' );
            }
            if (isset( $e['advisory_omitted'] ) && is_int( $e['advisory_omitted'] )) {
                $cov_rows[] = array( __( 'Records omitted', 'site-internals' ), number_format_i18n( $e['advisory_omitted'] ), __( 'Advisory entries omitted due to response bounds or filtering.', 'site-internals' ), true, 'advisory_omitted', 'neutral' );
            }
            $cov_rows[] = array( __( 'Coverage', 'site-internals' ), __( 'WordPress version only', 'site-internals' ), __( 'Covers WordPress core version advisories, not plugins or themes.', 'site-internals' ), true, 'advisory_coverage', 'neutral' );
            $cov_rows[] = array( __( 'Response recency at recording', 'site-internals' ), isset( $e['advisory_data_fresh'] ) && is_bool( $e['advisory_data_fresh'] ) ? ( $e['advisory_data_fresh'] ? __( 'Recent within scope', 'site-internals' ) : __( 'Incomplete or stale', 'site-internals' ) ) : __( 'Not verified', 'site-internals' ), __( 'Flags incomplete or stale provider responses recorded during this scan.', 'site-internals' ), true, 'advisory_data_fresh', isset( $e['advisory_data_fresh'] ) && true === $e['advisory_data_fresh'] ? 'positive' : 'attention' );
            $cov_rows[] = array( __( 'Recorded', 'site-internals' ), DateDisplay::format( $finding['measured_at'] ?? null ), __( 'Timestamp when these advisory responses were saved locally.', 'site-internals' ), true, 'advisory_recorded', 'neutral' );
            Dashboard::render_core_card_group( __( 'Provider coverage & freshness', 'site-internals' ), $cov_rows );
            ?>
            <?php
            $other=array();
            foreach ($rows as $row) {
if (!in_array( $row[4],array('vulnerability_count','critical_vulnerabilities','high_vulnerabilities','medium_vulnerabilities','low_vulnerabilities','unscored_vulnerabilities','providers_complete','advisory_data_fresh','advisory_omitted'),true )) {
$other[$row[4]]=$row;
            }
            }
            if ($other) {
self::property_panel( __( 'Additional observations','site-internals' ),array_keys( $other ),$other );
            }
            ?>
            <section class="wpi-core-advisories" 
            <?php
            if ($can_load&&!$matching&&null === $report) :
?>
data-core-preview-url="<?php echo esc_url( $url.'&wpi_core_preview=1' ); ?>"<?php endif; ?>>
                <h4>
                <?php
                echo esc_html(
                    sprintf(
                    /* translators: Number of recorded advisory findings. */
                        __( 'Advisory findings (%d)','site-internals' ),
                        $total
                    )
                );
                    ?>
                    </h4>
                <?php if ($matching) : ?>
                    <p class="wpi-muted">
                    <?php
                    echo esc_html(
                        sprintf(
                        /* translators: Formatted date and time when the advisory report was recorded. */
                            __( 'Saved report recorded %s','site-internals' ),
                            DateDisplay::format( $report['checked_at'] )
                        )
                    );
                    ?>
                    </p>
                    <?php self::advisory_rows( $report ); ?>
                <?php elseif (0 === $total) : ?>
                    <p class="wpi-muted"><?php esc_html_e( 'No applicable advisories were recorded in this result. Coverage may be incomplete.','site-internals' ); ?></p>
                <?php else : ?>
                    <p class="wpi-muted" data-core-preview-message data-failed="<?php esc_attr_e( 'Saved advisory details could not be loaded. Open the saved report or retry.','site-internals' ); ?>"><?php esc_html_e( 'Open the saved report to review individual advisories.','site-internals' ); ?></p>
                    <?php
                    if ($can_load) :
?>
<button type="button" data-core-preview-retry hidden><?php esc_html_e( 'Retry loading','site-internals' ); ?></button><?php endif; ?>
                    <?php
                    if ($can_load) :
?>
<a href="<?php echo esc_url( $url.'#wpi-core-report' ); ?>"><?php esc_html_e( 'Open saved advisory report','site-internals' ); ?></a><?php endif; ?>
                <?php endif; ?>
            </section>
            <p class="wpi-muted"><?php esc_html_e( 'Version-level candidates only. Review affected ranges and vendor patches. Coverage does not establish exploitability or site security.','site-internals' ); ?></p>
        </div>
        <?php
        return true;
    }
    /**
     * Recorded metric.
     *
     * @param array    $rows Rows.
     * @param string   $key Key.
     * @param string   $label Label.
     * @param string   $symbol Symbol.
     * @param callable $icon Icon.
     */
    private static function recorded_metric(array $rows,string $key,string $label,string $symbol,callable $icon): void
    {
        if (isset( $rows[$key] )) {
self::metric( $label,$rows[$key][1],'',$rows[$key][5],$icon,$symbol );
        }
    }

    /**
     * Integrity.
     *
     * @param array    $finding Finding.
     * @param array    $remaining Remaining.
     * @param callable $icon Icon.
     */
    private static function integrity(array $finding,array &$remaining,callable $icon): void
    {
        $complete=($finding['code']??'')==='core_audit_integrity_complete';
        $attention=($finding['code']??'')==='core_audit_integrity_attention';
        $state=$complete?__( 'Bounded scan complete','site-internals' ):($attention?__( 'Review observations','site-internals' ):__( 'Verification limited','site-internals' ));
        ?>
        <div class="wpi-core-metrics wpi-core-integrity-metrics">
            <?php
            self::metric( __( 'Core integrity','site-internals' ),$state,'',$attention?'attention':'neutral',$icon,'shield' );
            foreach (array('verified_files'=>array(__( 'Files processed','site-internals' ),'findings'),'matched'=>array(__( 'Matched','site-internals' ),'check'),'mismatched'=>array(__( 'Changed','site-internals' ),'warning'),'unverified'=>array(__( 'Unverified','site-internals' ),'shield')) as $key=>$meta) {
self::recorded_metric( $remaining,$key,$meta[0],$meta[1],$icon );
            }
            ?>
        </div>
        <div class="wpi-core-property-grid">
            <?php
            self::property_panel( __( 'Checksum verification','site-internals' ),array('expected_files','sample_files','verified_files','matched','mismatched','missing_files','unverified','excluded_files','scanned_bytes'),$remaining,$icon,'shield' );
            self::property_panel( __( 'Core inventory observations','site-internals' ),array('unexpected_files','world_writable_paths','inventory_entries','inventory_unverified','inventory_complete'),$remaining,$icon,'layers' );
            ?>
        </div>
        <p class="wpi-muted"><?php esc_html_e( 'The saved detailed report contains retained file-level observations where available. Content, plugins, themes and configuration file contents are outside the checksum scope.','site-internals' ); ?></p>
        <?php
    }

    /**
     * Configuration.
     *
     * @param array    $remaining Remaining.
     * @param callable $icon Icon.
     */
    private static function configuration(array &$remaining,callable $icon): void
    {
        ?>
        <div class="wpi-core-metrics">
            <?php
            self::recorded_metric( $remaining,'environment_code',__( 'Environment','site-internals' ),'settings',$icon );
            self::recorded_metric( $remaining,'wp_debug',__( 'Debugging','site-internals' ),'warning',$icon );
            self::recorded_metric( $remaining,'wp_admin_limit_bytes',__( 'Admin memory limit','site-internals' ),'database',$icon );
            self::metric( __( 'Recorded settings','site-internals' ),count( $remaining ),'','neutral',$icon,'layers' );
            ?>
        </div>
        <div class="wpi-core-property-grid">
            <?php
            self::property_panel( __( 'Environment and debugging','site-internals' ),array('environment_code','production','wp_debug','debug_display','debug_log','development_mode'),$remaining,$icon,'settings' );
            self::property_panel( __( 'Content and resource policies','site-internals' ),array('wp_limit_bytes','wp_admin_limit_bytes','php_limit_bytes','revisions_enabled','revision_limit','autosave_seconds','trash_days'),$remaining,$icon,'layers' );
            self::property_panel( __( 'Caching and development assets','site-internals' ),array('wp_cache_enabled','script_debug'),$remaining,$icon,'runtime' );
            self::property_panel( __( 'External HTTP restrictions','site-internals' ),array('http_block_external'),$remaining,$icon,'core' );
            ?>
        </div>
        <?php
    }

    /**
     * Render.
     *
     * @param array    $finding Finding.
     * @param array    $rows Rows.
     * @param array    $state State.
     * @param callable $icon Icon.
     */
    public static function render(array $finding,array $rows,array $state,callable $icon): void
    {
        $id=$finding['check_id'];
$e=json_decode( $finding['evidence']??'',true,3 );
$e=is_array( $e )?$e:array();
        if (!$rows) {
echo '<p class="wpi-muted">'.esc_html( __( 'No measurements available for this result.','site-internals' ) ).'</p>';
return; }
        if ('core.audit_vulnerabilities' === $id&&self::vulnerabilities( $finding,$e,$rows,$state,$icon )) {
return;
        }
        $remaining=array();
foreach ($rows as $row) {
$remaining[$row[4]]=$row;
        }
        if ('core.audit_integrity' === $id||'core.audit_configuration' === $id) {
            echo '<div class="wpi-core-special" data-core-special="'.esc_attr( 'core.audit_integrity' === $id?'integrity':'configuration' ).'">';
            if ('core.audit_integrity' === $id) {
self::integrity( $finding,$remaining,$icon );
            } else {
self::configuration( $remaining,$icon );
            }
        } elseif ('core.audit_cron' === $id) {
            $metrics=array(
                'scheduled_events'=>array(__( 'Scheduled events','site-internals' ),__( 'Events in the observed inventory','site-internals' ),'clock'),
                'recurring_events'=>array(__( 'Recurring events','site-internals' ),__( 'Events with recurrence','site-internals' ),'refresh'),
                'overdue_events'=>array(__( 'Overdue events','site-internals' ),__( 'More than five minutes late','site-internals' ),'warning'),
                'very_frequent_events'=>array(__( 'Very frequent events','site-internals' ),__( 'Intervals below 60 seconds','site-internals' ),'brand'),);
            ?>
            <div class="wpi-core-special" data-core-special="cron">
                <div class="wpi-core-metrics">
                    <?php
                    foreach ($metrics as $key=>$meta) {
if (isset( $e[$key] )&&is_int( $e[$key] )&&$e[$key]>=0) {
self::metric( $meta[0],$e[$key],$meta[1],'overdue_events' === $key&&$e[$key]>0?'attention':'neutral',$icon,$meta[2] );}}
?>
                </div>
                <div class="wpi-core-property-grid">
                    <?php
                    self::property_panel( __( 'Event inventory','site-internals' ),array('core_events','custom_events','same_hook_time_events','missing_admin_callbacks'),$remaining,$icon,'layers' );
                    self::property_panel( __( 'Scheduler context','site-internals' ),array('cron_sample_complete','page_triggered_cron_disabled','alternate_cron'),$remaining,$icon,'settings' );
                    ?>
                </div>
                <p class="wpi-muted"><?php esc_html_e( 'Counts describe the observed inventory. No tasks were executed. Callback visibility in an admin request does not establish cron execution.','site-internals' ); ?></p>
            <?php
            foreach (array_keys( $metrics ) as $key) {
if (isset( $e[$key] )&&is_int( $e[$key] )&&$e[$key]>=0) {
unset( $remaining[$key] );
            }
            }
        } elseif ('core.audit_maintenance' === $id) {
            ?>
            <div class="wpi-core-special" data-core-special="maintenance">
                <div class="wpi-core-metrics">
                    <?php
                    self::recorded_metric( $remaining,'automatic_updater_disabled',__( 'Automatic updater constant','site-internals' ),'refresh',$icon );
                    $filters=array('major_update_filter','minor_update_filter','development_update_filter','automatic_update_filter');
                    if (count( array_intersect_key( $remaining,array_flip( $filters ) ) )===count( $filters )&&count( array_filter( array_intersect_key( $e,array_flip( $filters ) ),'is_bool' ) )===count( $filters )) {
                        $registered=0;
foreach ($filters as $key) {
if (($e[$key]??null)===true) {
++$registered;
                        }
}
                        self::metric( __( 'Update policy filters','site-internals' ),$registered,__( 'Registered filter types','site-internals' ),'neutral',$icon,'layers' );
                    }
                    self::recorded_metric( $remaining,'maintenance_present',__( 'Maintenance marker','site-internals' ),'findings',$icon );
                    if (isset( $remaining['core_update_lock_present'],$remaining['auto_update_lock_present'] )&&is_bool( $e['core_update_lock_present']??null )&&is_bool( $e['auto_update_lock_present']??null )) {
self::metric( __( 'Recorded locks','site-internals' ),(int) $e['core_update_lock_present']+(int) $e['auto_update_lock_present'],__( 'Lock presence observed','site-internals' ),'neutral',$icon,'shield' );
                    }
                    ?>
                </div>
                <div class="wpi-core-property-grid">
                    <?php
                    self::property_panel( __( 'Update policy','site-internals' ),array('automatic_updater_disabled','core_update_policy','file_modifications_allowed','major_update_filter','minor_update_filter','development_update_filter','automatic_update_filter'),$remaining,$icon,'refresh' );
                    self::property_panel( __( 'Maintenance state','site-internals' ),array('maintenance_present','maintenance_age_seconds','upgrade_directory_present','core_update_lock_present','core_update_lock_age_seconds','auto_update_lock_present','auto_update_lock_age_seconds'),$remaining,$icon,'layers' );
                    ?>
                </div>
                <p class="wpi-muted"><?php esc_html_e( 'Policy and lock observations are read-only. Host policy and filters may affect effective behaviour.','site-internals' ); ?></p>
            <?php
        } else {
            // Older advisory records may lack severity counts. Preserve their original observations.
            echo '<div class="wpi-core-special">';
        }
        if ($remaining) {
self::property_panel( __( 'Other observations','site-internals' ),array_keys( $remaining ),$remaining );
        }
        echo '</div>';
    }
}
