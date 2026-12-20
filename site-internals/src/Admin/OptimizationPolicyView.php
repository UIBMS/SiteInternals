<?php
namespace UIBMS\WPInternals\Admin;
if (!defined('ABSPATH')) exit;
require_once dirname(__DIR__).'/Optimization/PolicySettings.php';
require_once __DIR__.'/OptimizationResources.php';
require_once __DIR__.'/OptimizationScopeView.php';
require_once dirname(__DIR__).'/Support/RequestInput.php';
use UIBMS\WPInternals\Optimization\PolicySettings as Policy;
use UIBMS\WPInternals\Optimization\Settings;
use UIBMS\WPInternals\Support\RequestInput;

final class OptimizationPolicyView
{
    private static function sections(): array
    {
        return array('core'=>__('Core Optimization','site-internals'),'javascript'=>__('JavaScript Optimization','site-internals'),'css'=>__('CSS Optimization','site-internals'),'resources'=>__('Resource Optimization','site-internals'),'assets'=>__('Asset Manager','site-internals'));
    }

    public static function section(): string
    {
        $section=RequestInput::get('wpi_opt_section','core');
        return is_string($section)&&isset(self::sections()[$section])?$section:'core';
    }

    private static function link(string $section,string $result=''): string
    {
        return admin_url('admin.php?page=wp-internals&wpi_view=optimization&wpi_opt_section='.$section.($result!==''?'&wpi_policy_result='.$result:''));
    }

    public static function tabs(string $section): void
    {
        ?><details class="wpi-header-menu wpi-opt-section-menu" data-wpi-opt-menu><summary class="wpi-header-menu-summary"><span class="wpi-nav-current"><?php echo esc_html(self::sections()[$section]); ?></span><span class="wpi-muted"><?php esc_html_e('Sections','site-internals'); ?></span><span class="wpi-menu-icon" aria-hidden="true"><span></span><span></span></span></summary><nav class="wpi-nav wpi-opt-section-tabs" aria-label="<?php esc_attr_e('Optimization sections','site-internals'); ?>"><?php foreach (self::sections() as $key=>$name): ?><a href="<?php echo esc_url(self::link($key)); ?>"<?php if ($section===$key): ?> aria-current="page"<?php endif; ?>><span><?php echo esc_html($name); ?></span></a><?php endforeach; ?></nav></details><?php
    }

    private static function catalogue(string $section): array
    {
        if ($section==='core') return array(
            __('Frontend assets','site-internals')=>array(
                'emoji'=>array(__('Disable legacy emoji assets','site-internals'),__('Skip native emoji detection and compatibility assets on eligible public content.','site-internals'),'frontend'),
                'embeds'=>array(__('Disable unused embeds','site-internals'),__('Skip the native embed script only when no embed markup or dependent asset is detected.','site-internals'),'frontend'),
                'dashicons'=>array(__('Optimize Dashicons','site-internals'),__('Skip unreferenced Dashicons for anonymous visitors; review icon appearance.','site-internals'),'frontend'),
                'migrate'=>array(__('Remove jQuery Migrate','site-internals'),__('Remove the native compatibility dependency only when no separate registered dependency requires it. Older scripts can break.','site-internals'),'frontend')
            ),
            __('Block editor assets','site-internals')=>array(
                'blocks'=>array(__('Conditional block assets','site-internals'),__('Use native separate core block assets where no conflicting filter is present.','site-internals'),'layers'),
                'global_styles'=>array(__('Global block styles','site-internals'),__('Omit native global styles only on a reviewed classic-theme page without blocks or theme.json. Styling can change.','site-internals'),'layers')
            ),
            __('Content management','site-internals')=>array(
                'revisions'=>array(__('Limit post revisions','site-internals'),__('Native limit for normal posts and pages on future edits. Keep a current restorable backup: older revisions may be permanently deleted on future edits, and turning this off cannot recover them.','site-internals'),'clock'),
                'autosave'=>array(__('Autosave interval','site-internals'),__('Change the default autosave interval in compatible post/page block editors only. Classic editor is unchanged.','site-internals'),'clock')
            ),
            __('Background activity','site-internals')=>array(
                'heartbeat_admin'=>array(__('Administration Heartbeat','site-internals'),__('Adjust existing polling on the WordPress Dashboard only. Editor locking and other admin screens are untouched.','site-internals'),'brand'),
                'heartbeat_front'=>array(__('Frontend Heartbeat','site-internals'),__('Adjust existing Heartbeat polling on the reviewed anonymous public page; never enqueue Heartbeat.','site-internals'),'brand')
            )
        );
        if ($section==='javascript') return array(
            __('Script loading','site-internals')=>array(
                'defer'=>array(__('Defer JavaScript','site-internals'),__('Request the native defer strategy for one reviewed independent script.','site-internals'),'frontend'),
                'async'=>array(__('Asynchronous JavaScript','site-internals'),__('Request native async for one independent script; execution order may change.','site-internals'),'frontend'),
                'footer'=>array(__('Delay script to footer','site-internals'),__('Move one eligible independent script to the native footer group. No interaction-triggered replay.','site-internals'),'clock')
            ),
            __('Minified assets','site-internals')=>array(
                'min_js'=>array(__('Use existing minified JavaScript','site-internals'),__('Use an existing verified same-package .min.js counterpart only; no code transformation.','site-internals'),'findings')
            )
        );
        if ($section==='css') return array(
            __('Minified assets','site-internals')=>array(
                'min_css'=>array(__('Use existing minified CSS','site-internals'),__('Use an existing verified same-package .min.css counterpart only; no code transformation.','site-internals'),'findings')
            )
        );
        return array(
            __('Individual script and stylesheet rules','site-internals')=>array(
                'unload_js'=>array(__('Unload JavaScript','site-internals'),__('Dequeue one explicitly reviewed independent plugin or theme script within the selected scope.','site-internals'),'frontend'),
                'unload_css'=>array(__('Unload stylesheet','site-internals'),__('Dequeue one explicitly reviewed independent plugin or theme stylesheet within the selected scope.','site-internals'),'layers')
            )
        );
    }

    private static function allowed(): bool {return OptimizationResources::permitted();}

    public static function handle(): void
    {
        if (!self::allowed()) {wp_die(esc_html__('Optimization settings are restricted.','site-internals'),'',array('response'=>403));return;}
        if (!RequestInput::checkPostNonce('wpi_opt_policy','wpi_policy_nonce')) return;
        $section=RequestInput::post('wpi_policy_section','');
        if (!is_string($section)||!in_array($section,Policy::SECTIONS,true)) {wp_die(esc_html__('Invalid optimization section.','site-internals'),'',array('response'=>400));return;}
        $old=Policy::read();$next=$old;$config=$old[$section];$action=RequestInput::post('wpi_policy_action','');
        $revision=RequestInput::post('wpi_policy_revision','');
        if (!is_string($revision)||!hash_equals(Policy::fingerprint($old),$revision)) {self::redirect($section,'stale');return;}
        if ($action==='restore') $next[$section]=Policy::blank();
        elseif ($action==='pause') $next[$section]['paused']=true;
        elseif ($action==='save') {
            $selected=RequestInput::postList('wpi_policy_enabled',10);$values=RequestInput::postList('wpi_policy_value',10);$sources=RequestInput::postList('wpi_policy_source',10);
            $page=RequestInput::post('wpi_policy_page','');
            if (!is_array($selected)||!is_array($values)||!is_array($sources)||!is_string($page)) {self::redirect($section,'invalid');return;}
            $rules=array();
            foreach ($selected as $id=>$flag) {
                if (!is_string($id)||$flag!=='1'||!in_array($id,Policy::ids($section),true)) {self::redirect($section,'invalid');return;}
                $value=$section==='core'?($values[$id]??'1'):($values[$id]??'');
                if (!is_string($value)) {self::redirect($section,'invalid');return;}
                $rule=Policy::value($section,$id,$value);
                if ($rule===null) {self::redirect($section,'invalid');return;}
                $rules[$id]=$rule;
            }
            $config=Policy::blank();
            if ($rules) {
                if (Settings::bypass()) {self::redirect($section,'review');return;}
                if (Policy::needsPage($section,$rules)) {
                    $scope=OptimizationScopeView::submitted('wpi_policy_',$old[$section]);
                    if ($scope===null) {self::redirect($section,'review');return;}
                    $config=array_replace($config,$scope);
                }
                if ($section!=='core') {
                    // One operation per exact asset per section. Cross-section collisions are skipped at runtime.
                    $handles=array();
                    foreach ($rules as $id=>$list) foreach (explode(';',$list) as $rule) {list($handle)=explode('|',$rule,2);$kind=in_array($id,array('min_css','unload_css'),true)?'style':'script';$key=$kind.'|'.$handle;if (isset($handles[$key])) {self::redirect($section,'invalid');return;}$handles[$key]=true;}
                }
                ksort($rules,SORT_STRING);$config['rules']=$rules;$config['context']=Settings::context();
            }
            $next[$section]=$config;
        } else {self::redirect($section,'invalid');return;}
        if (Policy::save($old,$next,$section,$action)) self::redirect($section,'saved',Policy::fingerprint($next));
        else self::redirect($section,'unconfirmed');
    }

    private static function redirect(string $section,string $code,string $revision=''): void
    {
        require_once __DIR__.'/Navigation.php';
        Navigation::complete(self::link($section,$code),array('revision'=>$revision));
    }

    private static function fields(array $all,string $section): void
    {
        ?><input type="hidden" name="action" value="wpi_opt_policy"><input type="hidden" name="wpi_policy_section" value="<?php echo esc_attr($section); ?>"><input type="hidden" name="wpi_policy_revision" value="<?php echo esc_attr(Policy::fingerprint($all)); ?>"><?php wp_nonce_field('wpi_opt_policy','wpi_policy_nonce',false);
    }

    public static function render(callable $icon): void
    {
        $section=self::section();
        self::tabs($section);
        if ($section==='resources') {require_once __DIR__.'/CoreOptimizationView.php';CoreOptimizationView::render($icon);return;}
        $all=Policy::read();$config=$all[$section];$rules=$config['rules'];$allowed=self::allowed();
        $active=Policy::contextValid($config);
        $enabled=0;foreach ($rules as $id=>$value) if ($active&&(!Policy::needsPage($section,array($id=>$value))||Policy::pageValid($config))) ++$enabled;
        $result=RequestInput::get('wpi_policy_result','');
        $messages=array('saved'=>__('Settings saved. Clear affected page caches manually if required.','site-internals'),'stale'=>__('Settings changed in another request. Review before retrying.','site-internals'),'invalid'=>__('Nothing was applied. Review the selected inputs and exact asset handles.','site-internals'),'review'=>__('Nothing was applied. Select an eligible page when needed. Emergency bypass must be off.','site-internals'),'unconfirmed'=>__('The saved configuration could not be confirmed. Review before retrying.','site-internals'));
        ?>
        <section id="wpi-policy-optimization" data-opt-policy-section="<?php echo esc_attr($section); ?>" data-opt-policy-count="<?php echo esc_attr(count($rules)); ?>" class="wpi-opt-workspace">
            <header class="wpi-opt-heading">
                <div class="wpi-module-intro"><span class="wpi-module-icon"><?php $icon('optimization'); ?></span><div><h2><?php echo esc_html(self::sections()[$section]); ?></h2><p class="wpi-muted"><?php esc_html_e('Opt-in native controls. Off restores the site’s existing behavior; previously deleted revisions cannot be restored.','site-internals'); ?></p></div></div>
                <?php if ($allowed): ?><form method="post" class="wpi-opt-actions" action="<?php echo esc_url(admin_url('admin-post.php')); ?>"><?php self::fields($all,$section); ?><?php if ($rules&&$active&&(!Policy::needsPage($section,$rules)||Policy::pageValid($config))): ?><button type="submit" name="wpi_policy_action" value="pause"><?php esc_html_e('Pause section','site-internals'); ?></button><?php elseif ($rules): ?><button type="button" data-opt-resume><?php esc_html_e('Resume','site-internals'); ?></button><?php endif; ?><button type="submit" name="wpi_policy_action" value="restore"><?php $icon('refresh'); esc_html_e('Restore defaults','site-internals'); ?></button></form><?php endif; ?>
            </header>
            <?php if ($allowed): ?><p data-opt-autosave-status role="status" aria-live="polite" class="wpi-muted"><?php esc_html_e('Automatic saving requires JavaScript.','site-internals'); ?></p><?php endif; ?>
            <?php if (is_string($result)&&isset($messages[$result])): ?><div data-opt-result class="wpi-notice" role="status"><p><?php echo esc_html($messages[$result]); ?></p></div><?php endif; ?>
            <div class="wpi-opt-summary"><section class="panel"><span class="wpi-module-icon"><?php $icon('settings'); ?></span><div><p><?php esc_html_e('Available controls','site-internals'); ?></p><strong><?php echo esc_html($allowed?count(Policy::ids($section)):0); ?></strong></div></section><section class="panel"><span class="wpi-module-icon"><?php $icon('check'); ?></span><div><p><?php esc_html_e('Enabled controls','site-internals'); ?></p><strong><?php echo esc_html($allowed?$enabled:0); ?></strong></div></section></div>
            <?php if (!$allowed): ?><p class="panel"><?php esc_html_e('These controls require a permitted administrator on a single-site installation.','site-internals'); ?></p><?php return; endif; ?>
            <?php if ($rules&&(!$active||(Policy::needsPage($section,$rules)&&!Policy::pageValid($config)))): ?><p data-opt-state class="wpi-notice"><?php esc_html_e('Some configured rules are paused or their site/page has changed. Review the configuration and use Resume to apply it again.','site-internals'); ?></p><?php endif; ?>
            <form method="post" class="wpi-opt-form" data-policy-endpoint="<?php echo esc_url(admin_url('admin-post.php')); ?>" data-policy-nonce="<?php echo esc_attr(wp_create_nonce('wpi_opt_resources')); ?>" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <?php self::fields($all,$section); ?>
                <?php OptimizationScopeView::render('wpi_policy_',$config,$section==='core'); ?>
                <section class="panel wpi-opt-scope" <?php if ($section==='core'): ?>hidden<?php endif; ?>><div><h3><?php esc_html_e('Asset discovery','site-internals'); ?></h3><p class="wpi-muted"><?php esc_html_e('Inspect published content to discover eligible assets. This selection does not determine where optimizations apply.','site-internals'); ?></p><a href="<?php echo esc_url(admin_url('admin.php?page=wp-internals&wpi_view=frontend')); ?>"><?php esc_html_e('Review Frontend Diagnostics','site-internals'); ?></a></div>
                    <div class="wpi-opt-page-tools"><label for="wpi-policy-page"><?php esc_html_e('Inspect content','site-internals'); ?></label><select id="wpi-policy-page"><option value=""><?php esc_html_e('Select content','site-internals'); ?></option><option value="home"><?php esc_html_e('Homepage','site-internals'); ?></option><?php $pages=OptimizationResources::pages();$saved=(string)$config['page'];if ($config['page']&&!in_array($saved,array_column($pages,'value'),true)&&($savedPost=Settings::page($config['page']))!==null) $pages[]=array('value'=>$saved,'label'=>$savedPost->post_title);foreach ($pages as $page): ?><option value="<?php echo esc_attr($page['value']); ?>" <?php selected($saved,$page['value']); ?>><?php echo esc_html($page['label']); ?></option><?php endforeach; ?></select>
                    <div class="wpi-opt-pick-actions" data-policy-js hidden><input type="search" data-policy-search maxlength="100" placeholder="<?php esc_attr_e('Search published content','site-internals'); ?>" aria-label="<?php esc_attr_e('Search published content','site-internals'); ?>"><button type="button" class="wpi-opt-scope-button" data-policy-search-button><?php esc_html_e('Search content','site-internals'); ?></button><?php if ($section!=='core'): ?><button type="button" class="wpi-opt-scope-button" data-policy-discover><?php esc_html_e('Discover assets','site-internals'); ?></button><?php endif; ?></div><p data-policy-status role="status" class="wpi-muted"></p></div>
                </section>
                <?php if ($section!=='core'): ?><section class="panel wpi-opt-inventory" data-policy-inventory hidden><h3><?php esc_html_e('Asset inventory','site-internals'); ?></h3><input type="search" data-policy-filter placeholder="<?php esc_attr_e('Filter discovered assets','site-internals'); ?>" aria-label="<?php esc_attr_e('Filter discovered assets','site-internals'); ?>"><p class="wpi-muted"><?php esc_html_e('Select assets for an operation below, then activate its switch. Eligibility is checked against the native registry at runtime.','site-internals'); ?></p><div data-policy-table></div></section><?php endif; ?>
                <?php foreach (self::catalogue($section) as $heading=>$items): ?>
                    <section class="panel wpi-opt-group">
                        <h3><?php $icon('layers'); echo esc_html($heading); ?></h3>
                        <?php foreach ($items as $id=>$item): $on=isset($rules[$id]);$choices=Policy::choices($id);$assets=$section!=='core'&&$on?explode(';',$rules[$id]):array(); ?>
                            <div class="wpi-opt-row wpi-policy-row" data-policy-row="<?php echo esc_attr($id); ?>">
                                <div class="wpi-opt-row-icon"><?php $icon($item[2]); ?></div>
                                <label class="wpi-opt-name" for="wpi-policy-<?php echo esc_attr($id); ?>"><?php echo esc_html($item[0]); ?></label>
                                <div class="wpi-opt-description"><p id="wpi-policy-help-<?php echo esc_attr($id); ?>"><?php echo esc_html($item[1]); ?></p></div>
                                <?php if ($choices): ?><label class="wpi-opt-picker"><span class="screen-reader-text"><?php echo esc_html($item[0]); ?></span><select name="wpi_policy_value[<?php echo esc_attr($id); ?>]"><?php foreach ($choices as $choice): ?><option value="<?php echo esc_attr($choice); ?>" <?php selected($rules[$id]??$choices[0],$choice); ?>><?php echo esc_html($id==='revisions'?sprintf(__('%s revisions','site-internals'),$choice):sprintf(__('%s seconds','site-internals'),$choice)); ?></option><?php endforeach; ?></select></label>
                                <?php elseif ($section!=='core'): ?><details class="wpi-opt-picker"<?php if ($on): ?> open<?php endif; ?>><summary><span data-policy-label><?php echo esc_html($assets?sprintf(__('%d selected assets','site-internals'),count($assets)):__('Select assets','site-internals')); ?></span></summary><div class="wpi-opt-picker-body"><label data-policy-js hidden><?php esc_html_e('Choose assets (up to six)','site-internals'); ?><select data-policy-candidate multiple size="5"><?php foreach ($assets as $asset): list($handle,$source)=explode('|',$asset,2); ?><option selected value="<?php echo esc_attr($asset); ?>"><?php echo esc_html(basename($source)); ?></option><?php endforeach; ?></select></label><input type="hidden" name="wpi_policy_value[<?php echo esc_attr($id); ?>]" value="<?php echo esc_attr(implode(';',$assets)); ?>"><details><summary><?php esc_html_e('Asset details','site-internals'); ?></summary><p data-policy-details class="wpi-muted"><?php echo esc_html(implode(' · ',$assets)); ?></p></details></div></details><?php endif; ?>
                                <div class="wpi-opt-switch-cell"><label class="wpi-opt-toggle"><input role="switch"<?php if (Policy::needsPage($section,array($id=>'1'))): ?> data-opt-scope-required<?php endif; ?>  type="checkbox" id="wpi-policy-<?php echo esc_attr($id); ?>" name="wpi_policy_enabled[<?php echo esc_attr($id); ?>]" value="1" aria-describedby="wpi-policy-help-<?php echo esc_attr($id); ?>"<?php checked($on); ?>><span class="wpi-opt-switch" aria-hidden="true"></span><span class="wpi-opt-toggle-off"><?php esc_html_e('Off','site-internals'); ?></span><span class="wpi-opt-toggle-on"><?php esc_html_e('On','site-internals'); ?></span></label><span data-opt-switch-status role="status" aria-live="polite" class="wpi-opt-switch-status"></span></div>
                            </div>
                        <?php endforeach; ?>
                    </section>
                <?php endforeach; ?>
                <?php if ($section==='css'): ?><p class="wpi-muted"><?php esc_html_e('For stylesheet preload see Resource Optimization; for reviewed conditional stylesheet unloading see Asset Manager.','site-internals'); ?></p><?php endif; ?>


            </form>
        </section>
        <?php
    }
}
