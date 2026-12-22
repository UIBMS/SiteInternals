<?php
namespace UIBMS\WPInternals\Admin;

if (!defined('ABSPATH')) exit;
require_once __DIR__.'/PluginInspection.php';

use UIBMS\WPInternals\Inspector\InspectionController;
use UIBMS\WPInternals\Support\InspectionPagination;
use UIBMS\WPInternals\Inspector\LocalInspectionWorker;
use UIBMS\WPInternals\Inspector\PortableInspectionWorker;

/** Existing plugin disclosure; lazy user-initiated read-only analysis only. */
final class PluginInspectionView
{
    public static function supported(): bool
    {
        return !is_multisite()&&((new PortableInspectionWorker())->available()||self::official());
    }

    private static function official(): bool
    {
        static $available=null;
        if($available===null){
            try{$available=!is_multisite()&&(new LocalInspectionWorker())->available();}
            catch(\Throwable $e){$available=false;}
        }
        return $available;
    }

    public static function render(string $key,string $file,string $version,bool $supported,callable $icon,int $pageSize=InspectionPagination::DEFAULT_SIZE): void
    {
        $portable=$supported&&(new PortableInspectionWorker())->available();
        $official=$supported&&self::official();
        $profile=$portable?'portable':'combined';
        $eligible=$supported&&InspectionController::validRequest('start',$file,$version,$profile,'');
        ?>
        <section class="wpi-plugin-inspection" data-wpi-inspection
            data-endpoint="<?php echo esc_url(admin_url('admin-post.php')); ?>"
            data-file="<?php echo esc_attr($file); ?>" data-version="<?php echo esc_attr($version); ?>"
            data-profile="<?php echo esc_attr($profile); ?>"
            data-portable-nonce="<?php echo esc_attr($portable?wp_create_nonce(PluginInspection::nonce('start',$file,$version,'portable')):''); ?>"
            data-official-nonce="<?php echo esc_attr($official?wp_create_nonce(PluginInspection::nonce('start',$file,$version,'combined')):''); ?>"
            data-nonce="<?php echo esc_attr($eligible?wp_create_nonce(PluginInspection::nonce('start',$file,$version,$profile)):''); ?>">
            <div class="wpi-plugin-action">
                <div class="wpi-plugin-action-title"><?php $icon('search'); ?><div><strong><?php esc_html_e('Plugin Inspector','site-internals'); ?></strong><p class="wpi-muted"><?php esc_html_e('Static code and best-practice analysis of the plugin.','site-internals'); ?></p></div></div>
                <div class="wpi-plugin-inspector"><button id="wpi-plugin-inspect-<?php echo esc_attr($key); ?>" type="button" class="wpi-plugin-command" data-wpi-inspect-start <?php disabled(!$eligible); ?>><?php $icon('search'); ?><span data-wpi-inspect-label><?php esc_html_e('Inspect plugin','site-internals'); ?></span></button><small class="wpi-plugin-planned" data-wpi-inspect-status role="status" aria-live="polite"><?php echo esc_html($eligible?__('Not inspected','site-internals'):($supported?__('Plugin identity unsupported','site-internals'):__('Inspection unavailable','site-internals'))); ?></small></div>
            </div>
            <?php if($eligible&&$portable&&$official): ?>
                <p class="wpi-muted"><label><?php esc_html_e('Inspection mode','site-internals'); ?>
                    <select data-wpi-inspect-mode><option value="portable" selected><?php esc_html_e('Portable static checks','site-internals'); ?></option><option value="combined"><?php esc_html_e('Official rulesets (isolated)','site-internals'); ?></option></select>
                </label></p>
            <?php endif; ?>
            <?php if($eligible&&$portable): ?>
                <p class="wpi-muted" data-wpi-inspect-mode-note><?php echo esc_html(__('Portable mode checks selected WordPress standards references in progressive batches without server dependencies; broader official ruleset analysis requires the isolated worker and retains its separate safety limits.','site-internals')); ?></p>
            <?php endif; ?>
            <p class="wpi-plugin-inspection-unavailable wpi-muted" <?php if($eligible)echo 'hidden'; ?>><?php esc_html_e('Inspection requires native PHP tokenization or a supported isolated worker, and a regular plugin with an exact version. No inspection was performed.','site-internals'); ?></p>
            <noscript><p class="wpi-plugin-inspection-unavailable wpi-muted"><?php esc_html_e('Inspection requires JavaScript.','site-internals'); ?></p></noscript>
            <div id="wpi-plugin-inspection-results-<?php echo esc_attr($key); ?>" class="wpi-plugin-inspection-results" data-wpi-inspect-results hidden>
                <div class="wpi-inspect-result-head">
                    <div class="wpi-inspect-result-source"><span class="wpi-inspect-status-pill" data-wpi-inspect-summary></span><strong data-wpi-inspect-source><?php esc_html_e('WordPress Coding Standards · Plugin Check (static)','site-internals'); ?></strong></div>
                    <span class="wpi-muted" data-wpi-inspect-identity></span>
                </div>
                <div class="wpi-inspect-metrics">
                    <div class="wpi-inspect-metric"><span><?php esc_html_e('PHP files evaluated/submitted','site-internals'); ?></span><strong data-wpi-inspect-files>—</strong></div>
                    <div class="wpi-inspect-metric" data-tone="danger"><span><?php esc_html_e('Errors','site-internals'); ?></span><strong data-wpi-inspect-errors>—</strong></div>
                    <div class="wpi-inspect-metric" data-tone="warning"><span><?php esc_html_e('Warnings','site-internals'); ?></span><strong data-wpi-inspect-warnings>—</strong></div>
                    <div class="wpi-inspect-metric"><span><?php esc_html_e('Inspection status','site-internals'); ?></span><strong class="wpi-inspect-metric-text" data-wpi-inspect-result-state>—</strong></div>
                </div>
                <p class="wpi-muted wpi-inspect-note"><?php esc_html_e('Coding-standard findings are not confirmed vulnerabilities. No source files are modified.','site-internals'); ?></p>
                <p class="wpi-inspect-coverage" data-wpi-inspect-coverage hidden></p>
                <div class="wpi-inspect-findings-heading">
                    <h3><?php esc_html_e('Findings','site-internals'); ?></h3>
                    <div class="wpi-inspect-filters" role="group" aria-label="<?php esc_attr_e('Filter findings','site-internals'); ?>">
                        <button type="button" data-wpi-inspect-filter="all" aria-pressed="true"><?php esc_html_e('All','site-internals'); ?></button>
                        <button type="button" data-wpi-inspect-filter="error" aria-pressed="false"><?php esc_html_e('Errors','site-internals'); ?></button>
                        <button type="button" data-wpi-inspect-filter="warning" aria-pressed="false"><?php esc_html_e('Warnings','site-internals'); ?></button>
                    </div>
                </div>
                <div class="wpi-inspect-table-wrap"><table class="wpi-inspect-table">
                    <thead><tr><th scope="col"><?php esc_html_e('Severity','site-internals'); ?></th><th scope="col"><?php esc_html_e('Finding','site-internals'); ?></th><th scope="col"><?php esc_html_e('File / line','site-internals'); ?></th></tr></thead>
                    <tbody data-wpi-inspect-rows></tbody>
                </table></div>
                <div class="wpi-inspect-pagination">
                    <span class="wpi-muted" data-wpi-inspect-range role="status" aria-live="polite"></span>
                    <div class="wpi-inspect-paging-controls">
                        <label for="wpi-inspect-size-<?php echo esc_attr($key); ?>"><?php esc_html_e('Items per page','site-internals'); ?></label>
                        <select id="wpi-inspect-size-<?php echo esc_attr($key); ?>" data-wpi-inspect-size>
                            <?php foreach(InspectionPagination::SIZES as $size): ?><option value="<?php echo esc_attr((string)$size); ?>"<?php if(InspectionPagination::normalize($pageSize)===$size)echo ' selected'; ?>><?php echo esc_html((string)$size); ?></option><?php endforeach; ?>
                        </select>
                        <button class="wpi-plugin-small-action" type="button" data-wpi-inspect-page="-1"><?php esc_html_e('Previous','site-internals'); ?></button>
                        <button class="wpi-plugin-small-action" type="button" data-wpi-inspect-page="1"><?php esc_html_e('Next','site-internals'); ?></button>
                    </div>
                    <div class="wpi-inspect-export-controls">
                        <select data-wpi-inspect-export-format aria-label="<?php esc_attr_e('Export format','site-internals'); ?>">
                            <option value=""><?php esc_html_e('Export as','site-internals'); ?></option>
                            <option value="csv">CSV</option>
                            <option value="json">JSON</option>
                            <option value="markdown">Markdown</option>
                        </select>
                        <button class="wpi-plugin-small-action" type="button" data-wpi-inspect-export disabled><?php esc_html_e('Export','site-internals'); ?></button>
                        <small class="wpi-muted" data-wpi-inspect-export-status role="status" aria-live="polite"></small>
                    </div>
                </div>
                <div class="wpi-inspect-footer"><span class="wpi-muted"><?php esc_html_e('Static analysis only · portable results available until the next inspection','site-internals'); ?></span><span class="wpi-muted"><?php esc_html_e('Full Site Report integration planned','site-internals'); ?></span></div>
            </div>
        </section>
        <?php
    }

    public static function strings(): array
    {
        return array(
            'starting'=>__('Preparing inspection…','site-internals'),
            'running'=>__('Inspecting plugin…','site-internals'),
            /* translators: %1$s number of evaluated PHP files, %2$s number of findings. */
            'progress'=>__('Inspecting… %1$s PHP files · %2$s findings','site-internals'),
            'verifying'=>__('Verifying inspected source…','site-internals'),
            'paused'=>__('Inspection paused. Select Inspect plugin to resume the last saved batch.','site-internals'),
            'replaced'=>__('Another inspection has replaced these temporary results.','site-internals'),
            'page_failed'=>__('Findings page unavailable. Select Inspect plugin to start again.','site-internals'),
            /* translators: %1$s individual PHP files omitted, %2$s unsafe or unsupported directory entries. */
            'skipped'=>__('%1$s PHP files and %2$s unsupported filesystem entries were not evaluated.','site-internals'),
            'again'=>__('Inspect again','site-internals'),
            'inspect'=>__('Inspect plugin','site-internals'),
            'wait'=>__('Another inspection is in progress.','site-internals'),
            'complete'=>__('Complete','site-internals'),
            'incomplete'=>__('Limited coverage','site-internals'),
            'review'=>__('Review recommended','site-internals'),
            'clear'=>__('No findings in evaluated checks','site-internals'),
            'all'=>__('All','site-internals'),'errors'=>__('Errors','site-internals'),'warnings'=>__('Warnings','site-internals'),
            'error'=>__('Error','site-internals'),'warning'=>__('Warning','site-internals'),
            'empty'=>__('No findings match this filter.','site-internals'),
            'unavailable'=>__('The selected inspection mode is unavailable on this host. No result was produced.','site-internals'),
            'limited'=>__('The host could not complete this inspection step. No complete result was produced.','site-internals'),
            'unsupported'=>__('This plugin contains an unsupported file layout. No result was produced.','site-internals'),
            'stale'=>__('Plugin files or version changed. Reload the page before inspecting again.','site-internals'),
            'busy'=>__('An inspection is already in progress. Wait for it to finish or expire.','site-internals'),
            'expired'=>__('Inspection expired. Start a new inspection.','site-internals'),
            'failed'=>__('Inspection could not be completed. No result was produced.','site-internals'),
            'truncated'=>__('Results were truncated at the inspection limit.','site-internals'),
            'omitted'=>__('Not evaluated:','site-internals'),
            'version'=>__('Version','site-internals'),
            'portable_source'=>__('Portable checks · selected WordPress standards references','site-internals'),
            'official_source'=>__('WordPress Coding Standards · Plugin Check (static)','site-internals'),
            'portable_note'=>__('Portable mode checks selected WordPress standards references in progressive batches without server dependencies; broader official ruleset analysis requires the isolated worker and retains its separate safety limits.','site-internals'),
            'official_note'=>__('Official ruleset mode requires a working OS-isolated worker.','site-internals'),
            'not_inspected'=>__('Not inspected','site-internals'),
            /* translators: %1$s first item, %2$s last item, %3$s total items. */
            'range'=>__('%1$s–%2$s of %3$s findings','site-internals'),
            'zero'=>__('0 findings','site-internals'),
            'exporting'=>__('Preparing export…','site-internals'),
            'export_progress'=>__('Exporting %1$s / %2$s findings…','site-internals'),
            'export_ready'=>__('Download prepared.','site-internals'),
            'export_failed'=>__('Export unavailable. The inspection may have expired or changed. No partial file was downloaded.','site-internals'),
            'export_large'=>__('Export exceeds the 64 MiB browser download limit. No partial file was downloaded.','site-internals'),
            'export_busy'=>__('An export is in progress.','site-internals')
        );
    }
}
