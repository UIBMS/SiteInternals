<?php
namespace UIBMS\WPInternals\Admin;
if (!defined('ABSPATH')) exit;
require_once dirname(__DIR__).'/Optimization/Settings.php';
require_once __DIR__.'/OptimizationResources.php';
require_once __DIR__.'/OptimizationScopeView.php';
require_once dirname(__DIR__).'/Support/RequestInput.php';
use UIBMS\WPInternals\Optimization\Settings as OptSettings;
use UIBMS\WPInternals\Support\RequestInput;

final class CoreOptimizationView
{
    private static function allowed(): bool
    {
        return current_user_can('manage_options')&&current_user_can('view_site_health_checks')&&!is_multisite();
    }

    private static function catalogue(): array
    {
        return array(
            __('Images and media','site-internals')=>array(
                'co08'=>array(__('Protect above-the-fold image','site-internals'),__('Omit only a WordPress-generated lazy loading attribute for the selected image.','site-internals')),
                'co09'=>array(__('Critical image priority','site-internals'),__('Give the selected eager image high priority when no earlier high-priority image was observed.','site-internals')),
                'co10'=>array(__('Asynchronous image decoding','site-internals'),__('Add an asynchronous decoding hint if no decoding attribute is present.','site-internals')),
            ),
            __('Resource loading','site-internals')=>array(
                'co12'=>array(__('DNS prefetch','site-internals'),__('Resolve an approved origin already present in the native enqueued asset registry.','site-internals')),
                'co13'=>array(__('Preconnect','site-internals'),__('Connect early to an approved origin already enqueued on this page.','site-internals')),
                'co14'=>array(__('Image preload','site-internals'),__('Preload the exact confirmed static image URL. Use only non-responsive critical images.','site-internals')),
                'co15'=>array(__('Local font preload','site-internals'),__('Preload the exact confirmed local WOFF or WOFF2 font.','site-internals')),
                'co16'=>array(__('Stylesheet preload','site-internals'),__('Preload a matching enqueued stylesheet without changing its execution or cascade.','site-internals')),
            ),
            __('Speculative loading','site-internals')=>array(
                'co18'=>array(__('Speculative loading exclusions','site-internals'),__('Exclude one literal path from existing native speculative loading on this page.','site-internals')),
            ),
        );
    }

    private static function redirect(string $code,string $revision=''): void
    {
        require_once __DIR__.'/Navigation.php';
        Navigation::complete(admin_url('admin.php?page=wp-internals&wpi_view=optimization&wpi_opt_section=resources&wpi_opt_result='.$code),array('revision'=>$revision));
    }

    public static function handle(): void
    {
        if (!self::allowed()) { wp_die(esc_html__('Optimization settings are restricted.','site-internals'),'',array('response'=>403)); return; }
        if (!RequestInput::checkPostNonce('wpi_optimization','wpi_opt_nonce')) return;
        $old=OptSettings::read();
        $revision=RequestInput::post('wpi_opt_revision','');
        if (!is_string($revision)||!hash_equals(OptSettings::fingerprint($old),$revision)) { self::redirect('stale'); return; }
        $action=RequestInput::post('wpi_opt_action','');
        if ($action==='restore') {
            $next=array('page'=>0,'modified'=>'','context'=>'','paused'=>false,'rules'=>array());
        } elseif ($action==='pause') {
            $next=$old;$next['paused']=true;
        } elseif ($action==='save') {
            $selected=RequestInput::postList('wpi_opt_enabled',9);
            $values=RequestInput::postList('wpi_opt_value',9);
            $page=RequestInput::post('wpi_opt_page','');
            if (!is_array($selected)||!is_array($values)||!is_string($page)||!preg_match('/\A[0-9]{0,10}\z/D',$page)) { self::redirect('invalid'); return; }
            $rules=array();
            foreach ($selected as $id=>$flag) {
                if (!is_string($id)||!in_array($id,OptSettings::IDS,true)||$flag!=='1'||!isset($values[$id])||!is_string($values[$id])) { self::redirect('invalid'); return; }
                $value=OptSettings::resource($id,$values[$id]);
                if ($value===null||($id==='co18'&&!function_exists('wp_get_speculation_rules'))) { self::redirect('invalid'); return; }
                $rules[$id]=$value;
            }
            $next=array('page'=>0,'modified'=>'','context'=>'','paused'=>false,'rules'=>array());
            if ($rules) {
                $scope=OptimizationScopeView::submitted('wpi_opt_',$old);
                if (OptSettings::bypass()||$scope===null) { self::redirect('review'); return; }
                ksort($rules,SORT_STRING);
                $next=array_replace(array('page'=>0,'modified'=>'','context'=>OptSettings::context(),'paused'=>false,'rules'=>$rules),$scope);
            }
        } else { self::redirect('invalid'); return; }
        if (OptSettings::save($old,$next,$action)) self::redirect('saved',OptSettings::fingerprint($next));
        else self::redirect('unconfirmed');
    }

    public static function render(callable $icon): void
    {
        $config=OptSettings::read();$rules=$config['rules'];$available=function_exists('wp_get_speculation_rules')?9:8;
        $allowed=self::allowed();if (!$allowed) $available=0;
        $active=$allowed&&$rules&&!$config['paused']&&OptSettings::eligible($config);
        $result=RequestInput::get('wpi_opt_result','');
        $messages=array(
            'saved'=>__('Optimization settings saved. Existing cached pages may need to expire or be purged manually.','site-internals'),
            'stale'=>__('Settings changed in another request. Review the current configuration before retrying.','site-internals'),
            'invalid'=>__('Nothing was applied. Check the selected values, exact URLs and WordPress version.','site-internals'),
            'review'=>__('Nothing was applied. Select an eligible published page. Emergency bypass must be off.','site-internals'),
            'unconfirmed'=>__('The saved configuration could not be confirmed. Review the current settings before retrying.','site-internals'),
        );
        ?>
        <section id="wpi-core-optimization" class="wpi-opt-workspace" data-wpi-opt-configured="<?php echo esc_attr(count($rules)); ?>">
            <header class="wpi-opt-heading">
                <div class="wpi-module-intro"><span class="wpi-module-icon"><?php $icon('core'); ?></span><div><h2><?php esc_html_e('Resource Optimization','site-internals'); ?></h2><p class="wpi-muted"><?php esc_html_e('Improve resource loading on a selected public WordPress page.','site-internals'); ?></p></div></div>
                <?php if ($allowed): ?>
                    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="wpi-opt-actions">
                        <?php self::fields($config); ?>
                        <?php if ($rules&&$active): ?><button type="submit" name="wpi_opt_action" value="pause"><?php esc_html_e('Pause all','site-internals'); ?></button><?php elseif ($rules): ?><button type="button" data-opt-resume><?php esc_html_e('Resume','site-internals'); ?></button><?php endif; ?>
                        <button type="submit" name="wpi_opt_action" value="restore"><?php $icon('refresh'); esc_html_e('Restore defaults','site-internals'); ?></button>
                    </form>
                <?php endif; ?>
            </header>
            <?php if ($allowed): ?><p data-opt-autosave-status role="status" aria-live="polite" class="wpi-muted"><?php esc_html_e('Automatic saving requires JavaScript.','site-internals'); ?></p><?php endif; ?>
            <?php if (is_string($result)&&isset($messages[$result])): ?><div data-opt-result class="wpi-notice" role="status"<?php if ($result==='saved'): ?> data-wpi-success<?php endif; ?>><p><?php echo esc_html($messages[$result]); ?></p></div><?php endif; ?>
            <div class="wpi-opt-summary">
                <section class="panel"><span class="wpi-module-icon"><?php $icon('settings'); ?></span><div><p><?php esc_html_e('Available controls','site-internals'); ?></p><strong><?php echo esc_html($available); ?></strong></div></section>
                <section class="panel"><span class="wpi-module-icon"><?php $icon('check'); ?></span><div><p><?php esc_html_e('Enabled controls','site-internals'); ?></p><strong><?php echo esc_html($active?count($rules):0); ?></strong><p class="wpi-muted"><?php esc_html_e('Subject to runtime eligibility.','site-internals'); ?></p></div></section>
            </div>
            <?php if (!$allowed): ?><p class="panel"><?php esc_html_e('These controls require a permitted administrator on a single-site installation.','site-internals'); ?></p><?php return; endif; ?>
            <?php if (OptSettings::bypass()): ?><p data-opt-state class="wpi-notice"><?php esc_html_e('Emergency bypass is active. No optimization hooks will run.','site-internals'); ?></p>
            <?php elseif ($rules&&!$active): ?><p data-opt-state class="wpi-notice"><?php esc_html_e('Saved controls are paused or the site configuration/page has changed. Review the configuration and use Resume to apply it again.','site-internals'); ?></p><?php endif; ?>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="wpi-opt-form" data-opt-endpoint="<?php echo esc_url(admin_url('admin-post.php')); ?>" data-opt-nonce="<?php echo esc_attr(wp_create_nonce('wpi_opt_resources')); ?>">
                <?php self::fields($config); ?>
                <?php OptimizationScopeView::render('wpi_opt_',$config); ?>
                <section class="panel wpi-opt-scope">
                    <div><h3><?php esc_html_e('Resource discovery','site-internals'); ?></h3><p class="wpi-muted"><?php esc_html_e('Choose content to discover resources. Optimization scope is configured separately. Review compatibility and visitor consent before enabling external origins; cached pages may need manual refresh.','site-internals'); ?></p></div>
                    <div class="wpi-opt-page-tools">
                        <label for="wpi-opt-page"><?php esc_html_e('Public page','site-internals'); ?></label>
                        <select id="wpi-opt-page" >
                            <option value=""><?php esc_html_e('Select content','site-internals'); ?></option><option value="home"><?php esc_html_e('Homepage','site-internals'); ?></option>
                            <?php $pages=OptimizationResources::pages();$saved=(string)$config['page'];if ($config['page']&& !in_array($saved,array_column($pages,'value'),true)&&($savedPost=OptSettings::page($config['page']))!==null) $pages[]=array('value'=>$saved,'label'=>$savedPost->post_title);foreach ($pages as $page): ?>
                                <option value="<?php echo esc_attr($page['value']); ?>" <?php selected($saved,$page['value']); ?>><?php echo esc_html($page['label']); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="wpi-opt-pick-actions" data-opt-js hidden><input type="search" data-opt-page-search maxlength="100" aria-label="<?php esc_attr_e('Search published content','site-internals'); ?>" placeholder="<?php esc_attr_e('Search content','site-internals'); ?>"><button type="button" class="wpi-opt-scope-button" data-opt-search><?php esc_html_e('Search','site-internals'); ?></button><button type="button" class="wpi-opt-scope-button" data-opt-assets><?php esc_html_e('Find page resources','site-internals'); ?></button></div>
                        <p class="wpi-muted"><?php esc_html_e('Find resources performs one bounded anonymous page inspection only when requested.','site-internals'); ?> <a href="<?php echo esc_url(admin_url('admin.php?page=wp-internals&wpi_view=frontend')); ?>"><?php esc_html_e('Frontend Diagnostics','site-internals'); ?></a></p>
                        <p data-opt-page-status role="status" class="wpi-muted"></p>
                    </div>
                </section>
                <?php foreach (self::catalogue() as $heading=>$items): ?>
                    <section class="panel wpi-opt-group">
                        <h3><?php $icon('layers'); echo esc_html($heading); ?></h3>
                        <?php foreach ($items as $id=>$labels): $supported=$id!=='co18'||function_exists('wp_get_speculation_rules');$enabled=isset($rules[$id]); ?>
                            <div class="wpi-opt-row" data-opt-row="<?php echo esc_attr($id); ?>">
                                <div class="wpi-opt-row-icon"><?php $icon(in_array($id,array('co08','co09','co10','co14'),true)?'frontend':($id==='co15'?'findings':($id==='co18'?'shield':'link'))); ?></div>
                                <label class="wpi-opt-name" for="wpi-opt-<?php echo esc_attr($id); ?>"><?php echo esc_html($labels[0]); ?></label>
                                <div class="wpi-opt-description"><p id="wpi-opt-help-<?php echo esc_attr($id); ?>"><?php echo esc_html($labels[1]); ?></p><?php if (!$supported): ?><p class="wpi-muted"><?php esc_html_e('Requires WordPress 6.8 or later.','site-internals'); ?></p><?php endif; ?></div>
                                <details class="wpi-opt-picker" <?php if ($enabled): ?>open<?php endif; ?>>
                                    <summary><span data-opt-label><?php echo esc_html(isset($rules[$id])?($id==='co12'||$id==='co13'||$id==='co18'?$rules[$id]:basename((string)wp_parse_url($rules[$id],PHP_URL_PATH))):(in_array($id,array('co08','co09','co10','co14'),true)?__('Select image','site-internals'):($id==='co15'?__('Select font','site-internals'):__('Select resource','site-internals')))); ?></span></summary>
                                    <div class="wpi-opt-picker-body">
                                        <?php if (in_array($id,array('co08','co09','co10','co14'),true)&&current_user_can('upload_files')): ?>
                                            <div data-opt-js hidden>
                                                <div class="wpi-opt-preview"><img data-opt-thumb alt="" hidden><span data-opt-filename><?php esc_html_e('No image selected','site-internals'); ?></span></div>
                                                <div class="wpi-opt-pick-actions"><button type="button" class="button" data-opt-image="browse"><?php esc_html_e('Browse Media Library','site-internals'); ?></button><button type="button" class="button" data-opt-image="upload"><?php esc_html_e('Upload image','site-internals'); ?></button><button type="button" class="button" data-opt-clear><?php esc_html_e('Remove','site-internals'); ?></button></div>
                                                <label data-opt-sizes hidden><?php esc_html_e('Image size','site-internals'); ?><select data-opt-image-size></select></label>
                                            </div>
                                        <?php elseif ($id==='co15'): ?>
                                            <div data-opt-js hidden>
                                                <div class="wpi-opt-pick-actions"><button type="button" class="button" data-opt-fonts><?php esc_html_e('Browse local fonts','site-internals'); ?></button>
                                                <?php if (current_user_can('upload_files')): ?><button type="button" class="button" data-opt-font-upload><?php esc_html_e('Upload font','site-internals'); ?></button><input type="file" data-opt-font-file accept=".woff,.woff2,font/woff,font/woff2" hidden><?php endif; ?>
                                                <button type="button" class="button" data-opt-clear><?php esc_html_e('Remove','site-internals'); ?></button></div>
                                                <label data-opt-font-list hidden><?php esc_html_e('Local font','site-internals'); ?><select data-opt-font-select></select></label>
                                                <p class="wpi-muted"><?php esc_html_e('WOFF/WOFF2, up to 5 MB. Uploading adds a Media Library file; it does not install a font family or change the theme.','site-internals'); ?></p>
                                            </div>
                                        <?php elseif (in_array($id,array('co12','co13','co16'),true)): ?>
                                            <label data-opt-js hidden><?php esc_html_e('Available resources','site-internals'); ?><select data-opt-detected disabled><option value=""><?php esc_html_e('Find page resources first','site-internals'); ?></option></select></label>
                                        <?php endif; ?>
                                        <details><summary><?php esc_html_e('Advanced: exact resource value','site-internals'); ?></summary><label class="wpi-opt-value"><span><?php echo esc_html($id==='co18'?__('Path relative to site root','site-internals'):(in_array($id,array('co12','co13'),true)?__('Exact HTTPS origin','site-internals'):__('Exact HTTPS resource URL','site-internals'))); ?></span>
                                            <input type="text" name="wpi_opt_value[<?php echo esc_attr($id); ?>]" value="<?php echo esc_attr($rules[$id]??''); ?>" placeholder="<?php echo esc_attr($id==='co18'?'/example/':(in_array($id,array('co12','co13'),true)?'https://static.example.com':'https://example.com/wp-content/…')); ?>" maxlength="512"<?php disabled(!$supported); ?>>
                                        </label></details>
                                        <p data-opt-status role="status" class="wpi-muted"></p>
                                    </div>
                                </details>
                                <div class="wpi-opt-switch-cell"><label class="wpi-opt-toggle"><input type="checkbox" role="switch" data-opt-scope-required  id="wpi-opt-<?php echo esc_attr($id); ?>" name="wpi_opt_enabled[<?php echo esc_attr($id); ?>]" value="1" aria-describedby="wpi-opt-help-<?php echo esc_attr($id); ?>"<?php checked($enabled); disabled(!$supported); ?>><span class="wpi-opt-switch" aria-hidden="true"></span><span class="wpi-opt-toggle-off"><?php esc_html_e('Off','site-internals'); ?></span><span class="wpi-opt-toggle-on"><?php esc_html_e('On','site-internals'); ?></span></label><span data-opt-switch-status role="status" aria-live="polite" class="wpi-opt-switch-status"></span></div>
                            </div>
                        <?php endforeach; ?>
                    </section>
                <?php endforeach; ?>

            </form>
            <details class="panel wpi-opt-history"><summary><?php esc_html_e('Recent configuration changes','site-internals'); ?></summary>
                <?php $history=OptSettings::history(); if (!$history): ?><p><?php esc_html_e('No changes recorded.','site-internals'); ?></p><?php endif; ?>
                <?php foreach ($history as $row): if (!is_array($row)||!is_int($row['at']??null)||!is_array($row['before']??null)||!is_array($row['after']??null)) continue; ?>
                    <p><?php echo esc_html(DateDisplay::format($row['at']).' · '.count($row['before']).' → '.count($row['after']).' · '.($row['action']??'')); ?></p>
                    <details><summary><?php esc_html_e('Previous and resulting rules','site-internals'); ?></summary><?php foreach (array('before'=>__('Previous','site-internals'),'after'=>__('Resulting','site-internals')) as $key=>$label): ?><p><strong><?php echo esc_html($label); ?></strong></p><dl><?php foreach ($row[$key] as $id=>$value): if (!is_string($id)||!is_string($value)||!in_array($id,OptSettings::IDS,true)) continue; ?><dt><?php echo esc_html(strtoupper($id)); ?></dt><dd><?php echo esc_html($value); ?></dd><?php endforeach; ?></dl><?php endforeach; ?></details>
                <?php endforeach; ?>
            </details>
        </section>
        <?php
    }

    private static function fields(array $config): void
    {
        ?><input type="hidden" name="action" value="wpi_optimization"><input type="hidden" name="wpi_opt_revision" value="<?php echo esc_attr(OptSettings::fingerprint($config)); ?>"><?php wp_nonce_field('wpi_optimization','wpi_opt_nonce',false);
    }
}
