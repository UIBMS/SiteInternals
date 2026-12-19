<?php
namespace UIBMS\WPInternals\Admin;
use UIBMS\WPInternals\Diagnostics\CoreAudit;

if (!defined('ABSPATH')) { exit; }

/** Read-only presentation of the three Core operational and advisory results. */
final class CoreDiagnosticPanels
{
    private const SEVERITIES=array('critical','high','medium','low','unscored');

    private static function severityLabels(): array
    {
        return array('critical'=>__('Critical','site-internals'),'high'=>__('High','site-internals'),
            'medium'=>__('Medium','site-internals'),'low'=>__('Low','site-internals'),'unscored'=>__('Unscored','site-internals'));
    }
    private static function metric(string $label,int $value,string $note,string $tone,callable $icon): void
    {
        ?>
        <div class="wpi-core-metric" data-tone="<?php echo esc_attr($tone); ?>">
            <div class="wpi-core-metric-label"><?php $icon($tone==='critical'||$tone==='high'?'warning':'layers'); ?><span><?php echo esc_html($label); ?></span></div>
            <strong><?php echo esc_html(number_format_i18n($value)); ?></strong>
            <span class="wpi-muted"><?php echo esc_html($note); ?></span>
        </div>
        <?php
    }
    private static function propertyPanel(string $title,array $keys,array &$remaining): void
    {
        $items=array();
        foreach ($keys as $key) if (isset($remaining[$key])) { $items[]=$remaining[$key];unset($remaining[$key]); }
        if (!$items) return;
        ?>
        <section class="wpi-core-property-panel">
            <h4><?php echo esc_html($title); ?></h4>
            <dl>
                <?php foreach ($items as $row): ?>
                    <div class="wpi-core-property" data-evidence-key="<?php echo esc_attr($row[4]); ?>">
                        <dt><strong><?php echo esc_html($row[0]); ?></strong>
                            <?php if ($row[2]!==''): ?><span class="wpi-muted"><?php echo esc_html($row[2]); ?></span><?php endif; ?>
                        </dt>
                        <dd class="wpi-diagnostic-value" data-tone="<?php echo esc_attr($row[5]); ?>"><?php echo esc_html($row[1]); ?></dd>
                    </div>
                <?php endforeach; ?>
            </dl>
        </section>
        <?php
    }
    private static function reportMatches(array $report,array $finding,array $counts): bool
    {
        if (!isset($report['counts'],$report['checked_at'],$finding['measured_at'],$report['advisories'])||!is_array($report['counts'])||!is_array($report['advisories'])||count($report['advisories'])!==array_sum($counts)) return false;
        foreach (self::SEVERITIES as $key) if (!isset($report['counts'][$key])||$report['counts'][$key]!==$counts[$key]) return false;
        $utc=new \DateTimeZone('UTC');
        foreach (array($report['checked_at'],$finding['measured_at']) as $date) {
            if (!is_string($date)||!preg_match('/\A\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}\z/D',$date)) return false;
        }
        $a=\DateTimeImmutable::createFromFormat('!Y-m-d H:i:s',$report['checked_at'],$utc);
        $b=\DateTimeImmutable::createFromFormat('!Y-m-d H:i:s',$finding['measured_at'],$utc);
        return $a&&$b&&$b->getTimestamp()>=$a->getTimestamp()&&$b->getTimestamp()-$a->getTimestamp()<=120;
    }
    private static function severity($score): string
    {
        if ((!is_int($score)&&!is_float($score))||!is_finite((float)$score)||$score<0||$score>10) return 'unscored';
        return $score>=9?'critical':($score>=7?'high':($score>=4?'medium':'low'));
    }
    private static function advisoryRows(array $report): void
    {
        $labels=self::severityLabels();
        $rows=is_array($report['advisories']??null)?$report['advisories']:array();
        ?>
        <div class="wpi-core-advisory-list" data-core-advisory-list>
            <label class="wpi-core-advisory-filter" hidden><?php esc_html_e('Filter by severity','site-internals'); ?>
                <select><option value=""><?php esc_html_e('All advisories','site-internals'); ?></option>
                    <?php foreach ($labels as $key=>$label): ?><option value="<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></option><?php endforeach; ?>
                </select>
            </label>
            <?php foreach ($rows as $entry): if (!is_array($entry)) continue; $severity=self::severity($entry['score']??null); ?>
                <details class="wpi-core-advisory-row" data-severity="<?php echo esc_attr($severity); ?>">
                    <summary><span class="wpi-core-severity" data-tone="<?php echo esc_attr($severity); ?>"><?php echo esc_html($labels[$severity]); ?></span>
                        <strong><?php echo esc_html($entry['name']??__('Unnamed advisory','site-internals')); ?></strong>
                        <?php if (!empty($entry['cves'])&&is_array($entry['cves'])): ?><span class="wpi-muted"><?php echo esc_html(implode(', ',array_filter($entry['cves'],'is_string'))); ?></span><?php endif; ?>
                    </summary>
                    <div class="wpi-core-advisory-body">
                        <p><?php esc_html_e('CVSS','site-internals'); ?> · <?php echo esc_html($entry['score']??__('Not scored','site-internals')); ?></p>
                        <?php if (isset($entry['epss'])&&(is_float($entry['epss'])||is_int($entry['epss']))): ?><p>EPSS · <?php echo esc_html(number_format_i18n($entry['epss']*100,1).'%'); ?></p><?php endif; ?>
                        <?php $range=trim(($entry['min_operator']??'').' '.($entry['min_version']??'').' '.($entry['max_operator']??'').' '.($entry['max_version']??'')); ?>
                        <p><?php esc_html_e('Affected range','site-internals'); ?> · <?php echo esc_html($range!==''?$range:__('Version-specific provider match','site-internals')); ?></p>
                        <?php if (($entry['unfixed']??null)===true): ?><p><?php esc_html_e('No known fix reported','site-internals'); ?></p><?php endif; ?>
                        <?php if (!empty($entry['kev'])): ?><p><?php esc_html_e('CISA known exploited','site-internals'); ?></p><?php endif; ?>
                        <?php foreach (array('providers'=>__('Providers','site-internals'),'origins'=>__('Referenced sources','site-internals')) as $key=>$label): if (!empty($entry[$key])&&is_array($entry[$key])): ?>
                            <p><?php echo esc_html($label.' · '.implode(', ',array_filter($entry[$key],'is_string'))); ?></p>
                        <?php endif; endforeach; ?>
                        <?php $links=array_merge(array($entry['link']??null),is_array($entry['references']??null)?$entry['references']:array());
                        foreach (array_unique(array_filter($links,'is_string')) as $link): if (strpos($link,'https://')!==0) continue; ?>
                            <a href="<?php echo esc_url($link); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Advisory reference','site-internals'); ?></a>
                        <?php endforeach; ?>
                    </div>
                </details>
            <?php endforeach; ?>
            <p class="wpi-muted" role="status" data-severity-empty hidden><?php esc_html_e('No advisories match this severity.','site-internals'); ?></p>
        </div>
        <?php
    }
    private static function vulnerabilities(array $finding,array $e,array $rows,array $state,callable $icon): bool
    {
        $counts=array();
        foreach (self::SEVERITIES as $key) {
            $value=$e[$key.'_vulnerabilities']??null;
            if (!is_int($value)||$value<0) return false;
            $counts[$key]=$value;
        }
        $total=array_sum($counts);
        if (!isset($e['vulnerability_count'])||$e['vulnerability_count']!==$total) return false;
        $labels=self::severityLabels();
        $report=($state['detail_key']??'')==='vulnerabilities'&&is_array($state['detail']??null)?$state['detail']:null;
        $matching=$report!==null&&self::reportMatches($report,$finding,$counts);
        $canLoad=$total>0&&CoreAudit::networkAccess();
        $url=admin_url('admin.php?'.http_build_query(array('page'=>'wp-internals','wpi_view'=>'core','wpi_category'=>'core.audit_vulnerabilities','wpi_detail'=>'vulnerabilities'),'','&',PHP_QUERY_RFC3986));
        ?>
        <div class="wpi-core-special" data-core-special="vulnerabilities">
            <div class="wpi-core-metrics">
                <?php foreach ($counts as $key=>$count) self::metric($labels[$key],$count,__('Recorded advisories','site-internals'),$key,$icon); ?>
            </div>
            <div class="wpi-core-property-grid">
                <section class="wpi-core-property-panel">
                    <h4><?php echo esc_html(sprintf(__('Advisory distribution (%d)','site-internals'),$total)); ?></h4>
                    <?php if ($total>0): ?>
                        <div class="wpi-core-severity-bar" aria-hidden="true">
                            <?php foreach ($counts as $key=>$count): if ($count===0) continue; ?><span data-tone="<?php echo esc_attr($key); ?>" style="flex-grow:<?php echo esc_attr($count); ?>"></span><?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <ul class="wpi-core-severity-legend">
                        <?php foreach ($counts as $key=>$count): ?><li><span class="wpi-core-severity" data-tone="<?php echo esc_attr($key); ?>"><?php echo esc_html($labels[$key]); ?></span> <?php echo esc_html(number_format_i18n($count)); ?></li><?php endforeach; ?>
                    </ul>
                </section>
                <section class="wpi-core-property-panel">
                    <h4><?php esc_html_e('Source and completeness','site-internals'); ?></h4>
                    <dl>
                        <div class="wpi-core-property"><dt><?php esc_html_e('Source','site-internals'); ?></dt><dd><?php echo esc_html(($finding['source']??'')==='core_advisory_sources'?__('WPVulnerability and NVD','site-internals'):__('WPVulnerability','site-internals')); ?></dd></div>
                        <?php if (isset($e['providers_complete'])&&is_int($e['providers_complete'])): ?><div class="wpi-core-property"><dt><?php esc_html_e('Complete provider responses','site-internals'); ?></dt><dd><?php echo esc_html(number_format_i18n($e['providers_complete']).' / 2'); ?></dd></div><?php endif; ?>
                        <div class="wpi-core-property"><dt><?php esc_html_e('Response recency','site-internals'); ?></dt><dd><?php echo esc_html(isset($e['advisory_data_fresh'])&&is_bool($e['advisory_data_fresh'])?($e['advisory_data_fresh']?__('Recent within scope','site-internals'):__('Incomplete or stale','site-internals')):__('Not verified','site-internals')); ?></dd></div>
                        <?php if (isset($e['advisory_omitted'])&&is_int($e['advisory_omitted'])): ?><div class="wpi-core-property"><dt><?php esc_html_e('Records omitted','site-internals'); ?></dt><dd><?php echo esc_html(number_format_i18n($e['advisory_omitted'])); ?></dd></div><?php endif; ?>
                        <div class="wpi-core-property"><dt><?php esc_html_e('Coverage','site-internals'); ?></dt><dd><?php esc_html_e('WordPress version only','site-internals'); ?></dd></div>
                    </dl>
                </section>
            </div>
            <?php
            $other=array();
            foreach ($rows as $row) if (!in_array($row[4],array('vulnerability_count','critical_vulnerabilities','high_vulnerabilities','medium_vulnerabilities','low_vulnerabilities','unscored_vulnerabilities','providers_complete','advisory_data_fresh','advisory_omitted'),true)) $other[$row[4]]=$row;
            if ($other) self::propertyPanel(__('Additional observations','site-internals'),array_keys($other),$other);
            ?>
            <section class="wpi-core-advisories" <?php if ($canLoad&&!$matching&&$report===null): ?>data-core-preview-url="<?php echo esc_url($url.'&wpi_core_preview=1'); ?>"<?php endif; ?>>
                <h4><?php echo esc_html(sprintf(__('Advisory findings (%d)','site-internals'),$total)); ?></h4>
                <?php if ($matching): ?>
                    <p class="wpi-muted"><?php echo esc_html(sprintf(__('Saved report recorded %s','site-internals'),DateDisplay::format($report['checked_at']))); ?></p>
                    <?php self::advisoryRows($report); ?>
                <?php elseif ($total===0): ?>
                    <p class="wpi-muted"><?php esc_html_e('No applicable advisories were recorded in this result. Coverage may be incomplete.','site-internals'); ?></p>
                <?php else: ?>
                    <p class="wpi-muted" data-core-preview-message data-failed="<?php esc_attr_e('Saved advisory details could not be loaded. Open the saved report or retry.','site-internals'); ?>"><?php esc_html_e('Open the saved report to review individual advisories.','site-internals'); ?></p>
                    <?php if ($canLoad): ?><button type="button" data-core-preview-retry hidden><?php esc_html_e('Retry loading','site-internals'); ?></button><?php endif; ?>
                    <?php if ($canLoad): ?><a href="<?php echo esc_url($url.'#wpi-core-report'); ?>"><?php esc_html_e('Open saved advisory report','site-internals'); ?></a><?php endif; ?>
                <?php endif; ?>
            </section>
            <p class="wpi-muted"><?php esc_html_e('Version-level candidates only. Review affected ranges and vendor patches. Coverage does not establish exploitability or site security.','site-internals'); ?></p>
        </div>
        <?php
        return true;
    }
    public static function render(array $finding,array $rows,array $state,callable $icon): void
    {
        $id=$finding['check_id'];$e=json_decode($finding['evidence']??'',true,3);$e=is_array($e)?$e:array();
        if (!$rows) { echo '<p class="wpi-muted">'.esc_html(__('No measurements available for this result.','site-internals')).'</p>';return; }
        if ($id==='core.audit_vulnerabilities'&&self::vulnerabilities($finding,$e,$rows,$state,$icon)) return;
        $remaining=array();foreach ($rows as $row) $remaining[$row[4]]=$row;
        if ($id==='core.audit_cron') {
            $metrics=array(
                'scheduled_events'=>array(__('Scheduled events','site-internals'),__('Events in the observed inventory','site-internals')),
                'recurring_events'=>array(__('Recurring events','site-internals'),__('Events with recurrence','site-internals')),
                'overdue_events'=>array(__('Overdue events','site-internals'),__('More than five minutes late','site-internals')),
                'very_frequent_events'=>array(__('Very frequent events','site-internals'),__('Intervals below 60 seconds','site-internals')));
            ?>
            <div class="wpi-core-special">
                <div class="wpi-core-metrics">
                    <?php foreach ($metrics as $key=>$meta) if (isset($e[$key])&&is_int($e[$key])&&$e[$key]>=0) self::metric($meta[0],$e[$key],$meta[1],$key==='overdue_events'&&$e[$key]>0?'attention':'neutral',$icon); ?>
                </div>
                <div class="wpi-core-property-grid">
                    <?php self::propertyPanel(__('Event inventory','site-internals'),array('core_events','custom_events','same_hook_time_events','missing_admin_callbacks'),$remaining);
                    self::propertyPanel(__('Scheduler context','site-internals'),array('cron_sample_complete','page_triggered_cron_disabled','alternate_cron'),$remaining); ?>
                </div>
                <p class="wpi-muted"><?php esc_html_e('Counts describe the observed inventory. No tasks were executed. Callback visibility in an admin request does not establish cron execution.','site-internals'); ?></p>
            <?php
            foreach (array_keys($metrics) as $key) if (isset($e[$key])&&is_int($e[$key])&&$e[$key]>=0) unset($remaining[$key]);
        } elseif ($id==='core.audit_maintenance') {
            ?>
            <div class="wpi-core-special">
                <div class="wpi-core-property-grid">
                    <?php self::propertyPanel(__('Update policy','site-internals'),array('automatic_updater_disabled','core_update_policy','file_modifications_allowed','major_update_filter','minor_update_filter','development_update_filter','automatic_update_filter'),$remaining);
                    self::propertyPanel(__('Maintenance state','site-internals'),array('maintenance_present','maintenance_age_seconds','upgrade_directory_present','core_update_lock_present','core_update_lock_age_seconds','auto_update_lock_present','auto_update_lock_age_seconds'),$remaining); ?>
                </div>
                <p class="wpi-muted"><?php esc_html_e('Policy and lock observations are read-only. Host policy and filters may affect effective behaviour.','site-internals'); ?></p>
            <?php
        } else {
            // Older advisory records may lack severity counts. Preserve their original observations.
            echo '<div class="wpi-core-special">';
        }
        if ($remaining) self::propertyPanel(__('Other observations','site-internals'),array_keys($remaining),$remaining);
        echo '</div>';
    }
}
