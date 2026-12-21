<?php
namespace UIBMS\WPInternals\Admin;

if (!defined('ABSPATH')) exit;
require_once dirname(__DIR__).'/Support/RequestInput.php';
require_once dirname(__DIR__).'/Diagnostics/ComponentWork.php';
require_once dirname(__DIR__).'/Diagnostics/ComponentAccess.php';
require_once dirname(__DIR__).'/Diagnostics/ComponentAdvisory.php';
require_once __DIR__.'/ComponentActions.php';
use UIBMS\WPInternals\Support\RequestInput;
use UIBMS\WPInternals\Diagnostics\ComponentWork as Work;
use UIBMS\WPInternals\Diagnostics\ComponentAccess;
use UIBMS\WPInternals\Diagnostics\ComponentAdvisory;

/** Live installed-plugin metadata and explicit native maintenance only.
 * Inspector is a non-operational placeholder; no plugin source inspection. */
final class PluginManagement
{
    const PER_PAGE=50;

    private static function url(array $args=array()): string
    {
        return add_query_arg(array('page'=>'wp-internals','wpi_view'=>'plugins')+$args,admin_url('admin.php'));
    }
    private static function key(string $file): string {return hash('sha256',$file);}
    private static function nonce(string $file,string $version,string $op,string $before): string
    {return 'wpi_plugin_manage_'.hash('sha256',$file."\n".$version."\n".$op."\n".$before);}
    private static function value($value): string
    {return is_string($value)?wp_strip_all_tags($value):'';}
    private static function selfPlugin(string $file): bool
    {return in_array($file,array(Work::SELF,'wp-internals/wp-internals.php'),true);}
    private static function page($value): int
    {return is_string($value)&&preg_match('/\A[1-9][0-9]{0,5}\z/D',$value)?(int)$value:1;}
    private static function installed(): array
    {
        require_once ABSPATH.'wp-admin/includes/plugin.php';
        $plugins=get_plugins();
        uasort($plugins,static function($a,$b){return strnatcasecmp((string)($a['Name']??''),(string)($b['Name']??''));});
        return $plugins;
    }
    private static function urlValue($value): string
    {
        if(!is_string($value)||strlen($value)>2048)return '';
        $url=wp_parse_url($value);
        return is_array($url)&&in_array($url['scheme']??'',array('http','https'),true)&&!empty($url['host'])&&!isset($url['user'])&&!isset($url['pass'])?$value:'';
    }
    private static function cachedRecord($cache,string $file,string $version): array
    {
        if($version===''||!is_object($cache)||!is_array($cache->checked??null)||($cache->checked[$file]??null)!==$version)return array();
        foreach(array('response','no_update') as $type){
            $records=$cache->$type??null;
            $record=is_array($records)?($records[$file]??null):null;
            if(is_object($record))$record=get_object_vars($record);
            if(is_array($record)&&($record['plugin']??$file)===$file)return $record;
        }
        return array();
    }
    private static function directory(array $data,array $record): string
    {
        // Do not infer a directory identity simply from a local folder name.
        $id=$record['id']??'';
        if(is_string($id)&&preg_match('~\A(?:https?://)?(?:wordpress\.org|w\.org)/plugins/([a-z0-9-]+)/?\z~D',$id,$match))return $match[1];
        $header=$data['PluginURI']??'';
        if(is_string($header)&&preg_match('~\Ahttps?://wordpress\.org/plugins/([a-z0-9-]+)/?\z~D',$header,$match))return $match[1];
        return '';
    }
    private static function logo(string $slug,array $record): string
    {
        // Native cached directory artwork only. No PHP network requests,
        // third-party image hosts, arbitrary local files or inferred URLs.
        if($slug===''||!is_array($record['icons']??null))return '';
        foreach(array('1x','2x','default') as $key){
            $url=$record['icons'][$key]??'';
            if(is_string($url)&&strlen($url)<=2048&&preg_match('~\Ahttps://ps\.w\.org/'.preg_quote($slug,'~').'/assets/icon-[a-zA-Z0-9_.-]+\.(?:png|jpe?g|webp)(?:\?[a-zA-Z0-9=&._%-]+)?\z~D',$url))return $url;
        }
        return '';
    }
    private static function formFields(string $file,string $version,string $op,string $before,int $page): void
    {
        $fields=array('action'=>'wpi_plugin_manage','wpi_plugin_file'=>$file,'wpi_plugin_version'=>$version,'wpi_plugin_operation'=>$op,'wpi_plugin_before'=>$before,'wpi_plugin_page'=>(string)$page);
        foreach($fields as $name=>$value){
            ?><input type="hidden" name="<?php echo esc_attr($name); ?>" value="<?php echo esc_attr($value); ?>"><?php
        }
        wp_nonce_field(self::nonce($file,$version,$op,$before),'wpi_plugin_nonce',false);
    }
    private static function result(string $result): string
    {
        $messages=array(
            'saved'=>__('Change saved and confirmed.','site-internals'),
            'advisory_saved'=>__('Vulnerability check recorded. Review the result above.','site-internals'),
            'cached'=>__('Recently checked; retained result reused.','site-internals'),
            'unreachable'=>__('Advisory provider unavailable. Previous usable evidence is retained.','site-internals'),
            'rate_limited'=>__('Advisory provider rate limit reached. Previous usable evidence is retained.','site-internals'),
            'requested'=>__('Native update check requested. Review the cached result below; an unavailable response is not proof of no updates.','site-internals'),
            'restricted'=>__('Not applied. Check permissions, dependencies, compatibility and the current plugin state.','site-internals'),
            'busy'=>__('Another maintenance operation is active or storage is unavailable. Nothing was confirmed.','site-internals'),
            'failed'=>__('The operation was not confirmed. Review the current plugin state before retrying.','site-internals')
        );
        return $messages[$result]??'';
    }

    public static function render(callable $icon): void
    {
        if(!ComponentAccess::allowed('components.plugins')){
            ?><section class="panel"><h2><?php esc_html_e('WordPress Plugins','site-internals'); ?></h2><p><?php esc_html_e('Plugin inventory requires installation-wide plugin administration permissions.','site-internals'); ?></p></section><?php
            return;
        }
        require_once ABSPATH.'wp-admin/includes/update.php';
        $plugins=self::installed();
        $activeCount=0;
        foreach(array_keys($plugins) as $file)if(is_plugin_active($file))++$activeCount;
        $single=!is_multisite();
        $canUpdate=$single&&current_user_can('update_plugins');
        $prefs=$canUpdate?Work::prefs('plugin'):null;
        $autoAllowed=$canUpdate&&wp_is_auto_update_enabled_for_type('plugin');
        $cache=$canUpdate?get_site_transient('update_plugins'):null;
        $advisoryAllowed=$single&&ComponentAdvisory::allowed();
        $advisoryCache=$advisoryAllowed?Work::cache('plugin'):null;
        $advisoryReports=$advisoryAllowed?ComponentAdvisory::read():array('latest'=>array(),'usable'=>array());
        $pages=max(1,(int)ceil(count($plugins)/self::PER_PAGE));
        $page=min($pages,self::page(RequestInput::get('wpi_plugin_page','1')));
        $target=RequestInput::get('wpi_plugin_item','');
        $result=RequestInput::get('wpi_plugin_result','');
        $message=is_string($result)?self::result($result):'';
        ?>
        <section id="wpi-plugin-management" class="wpi-opt-workspace" aria-labelledby="wpi-plugins-heading">
            <header class="wpi-opt-heading">
                <div class="wpi-module-intro"><span class="wpi-module-icon"><?php $icon('plugins'); ?></span><div><h2 id="wpi-plugins-heading"><?php esc_html_e('WordPress Plugins','site-internals'); ?></h2><p class="wpi-muted"><?php esc_html_e('Manage installed plugins and their native WordPress settings.','site-internals'); ?></p></div></div>
                <a class="wpi-text-action" data-wpi-native href="<?php echo esc_url(admin_url('plugins.php')); ?>"><?php esc_html_e('Open native Plugins','site-internals'); ?></a>
            </header>
            <div class="wpi-opt-summary">
                <section class="panel"><span class="wpi-module-icon"><?php $icon('plugins'); ?></span><div><p><?php esc_html_e('Installed plugins','site-internals'); ?></p><strong><?php echo esc_html((string)count($plugins)); ?></strong></div></section>
                <section class="panel"><span class="wpi-module-icon"><?php $icon('check'); ?></span><div><p><?php esc_html_e('Active plugins','site-internals'); ?></p><strong><?php echo esc_html((string)$activeCount); ?></strong></div></section>
            </div>
            <?php if(!$single): ?><p class="wpi-notice"><?php esc_html_e('Multisite inventory is read-only here. Manage plugins through native site or network administration.','site-internals'); ?></p><?php endif; ?>
            <?php if(!$plugins): ?><p class="panel"><?php esc_html_e('No installed regular plugins found.','site-internals'); ?></p><?php endif; ?>
            <?php foreach(array_slice($plugins,($page-1)*self::PER_PAGE,self::PER_PAGE,true) as $file=>$data):
                $key=self::key($file);
                $active=is_plugin_active($file);
                $network=is_plugin_active_for_network($file);
                $name=self::value($data['Name']??$file);
                $version=self::value($data['Version']??'');
                $owner=self::value($data['Author']??'');
                $description=self::value($data['Description']??'');
                $website=self::urlValue($data['PluginURI']??'');
                $ownerUrl=self::urlValue($data['AuthorURI']??'');
                $record=self::cachedRecord($cache,$file,$version);
                $slug=self::directory($data,$record);
                $logo=self::logo($slug,$record);
                $latest=self::value($record['new_version']??'');
                $offer=$latest!==''&&version_compare($latest,$version,'>');
                $auto=$prefs!==null&&in_array($file,$prefs,true);
                $canAuto=$canUpdate&&$prefs!==null&&($auto||($autoAllowed&&!self::selfPlugin($file)));
                $canActivate=$single&&!$network&&!self::selfPlugin($file)&&current_user_can($active?'deactivate_plugin':'activate_plugin',$file);
                $op=$active?'deactivate':'activate';
                $advisorySlug=$advisoryAllowed?ComponentAdvisory::installedSlug($file,$version,$advisoryCache):null;
                $advisoryKey=ComponentAdvisory::key(array('kind'=>'plugin','id'=>$file,'version'=>$version));
                $advisory=$advisoryReports['latest'][$advisoryKey]??null;
                $previous=$advisoryReports['usable'][$advisoryKey]??null;
                if($advisorySlug===null||($advisory['slug']??null)!==$advisorySlug)$advisory=null;
                if($advisorySlug===null||($previous['slug']??null)!==$advisorySlug||($previous['at']??0)===($advisory['at']??0))$previous=null;
                $confirmation=$active?sprintf(
                    /* translators: Display name of the plugin to deactivate. */
                    __('Deactivate %s? This can affect site functionality.','site-internals'),$name):sprintf(
                    /* translators: Display name of the plugin to activate. */
                    __('Activate %s? This can affect site functionality.','site-internals'),$name);
                ?>
                <details id="wpi-plugin-<?php echo esc_attr($key); ?>" class="panel wpi-opt-group wpi-plugin-group" <?php if($target===$key): ?>open<?php endif; ?>>
                    <summary class="wpi-security-summary wpi-plugin-summary"><span class="wpi-plugin-title"><?php $icon('plugins'); ?><span><?php echo esc_html($name); ?></span></span><span class="wpi-plugin-chip" data-active="<?php echo $active?'1':'0'; ?>"><?php echo esc_html($network?__('Network active','site-internals'):($active?__('Active','site-internals'):__('Inactive','site-internals'))); ?></span></summary>
                    <div class="wpi-plugin-info">
                        <span class="wpi-plugin-logo">
                            <?php $icon('plugins'); ?>
                            <?php if($logo!==''): ?><img src="<?php echo esc_url($logo); ?>" alt="" width="64" height="64" loading="lazy" decoding="async" referrerpolicy="no-referrer"><?php endif; ?>
                        </span>
                        <div class="wpi-plugin-description"><h3><?php echo esc_html($name); ?></h3><?php if($description!==''): ?><p><?php echo esc_html($description); ?></p><?php endif; ?>
                            <dl class="wpi-plugin-meta">
                                <div><dt><?php esc_html_e('Version','site-internals'); ?></dt><dd><?php echo esc_html($version!==''?$version:__('Not provided','site-internals')); ?></dd></div>
                                <div><dt><?php esc_html_e('Author','site-internals'); ?></dt><dd><?php if($ownerUrl!==''&&$owner!==''): ?><a href="<?php echo esc_url($ownerUrl); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($owner); ?></a><?php else: echo esc_html($owner!==''?$owner:__('Not provided','site-internals')); endif; ?></dd></div>
                                <div><dt><?php esc_html_e('WordPress.org','site-internals'); ?></dt><dd><?php if($slug!==''): ?><a href="<?php echo esc_url('https://wordpress.org/plugins/'.$slug.'/'); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Plugin page','site-internals'); ?></a><?php else: esc_html_e('Not verified','site-internals'); endif; ?></dd></div>
                                <?php if($website!==''): ?><div><dt><?php esc_html_e('Website','site-internals'); ?></dt><dd><a href="<?php echo esc_url($website); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Visit plugin website','site-internals'); ?></a></dd></div><?php endif; ?>
                            </dl>
                        </div>
                    </div>
                    <div class="wpi-plugin-action">
                        <div><strong><?php esc_html_e('Activation','site-internals'); ?></strong><p class="wpi-muted"><?php echo esc_html(self::selfPlugin($file)?__('Site Internals and its previous package are protected here.','site-internals'):__('Changes can affect site functionality. Review compatibility and recovery access first.','site-internals')); ?></p></div>
                        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" data-wpi-plugin-confirm="<?php echo esc_attr($confirmation); ?>">
                            <?php self::formFields($file,$version,$op,$active?'1':'0',$page); ?>
                            <?php if($canActivate): ?><noscript><label class="wpi-plugin-confirm"><input type="checkbox" name="wpi_plugin_confirm" value="1"><?php esc_html_e('Confirm change','site-internals'); ?></label></noscript><?php endif; ?>
                            <button id="wpi-plugin-activation-<?php echo esc_attr($key); ?>" type="submit" class="wpi-plugin-switch" role="switch" aria-checked="<?php echo $active?'true':'false'; ?>" aria-label="<?php echo esc_attr(__('Activation','site-internals').' — '.$name); ?>" <?php disabled(!$canActivate); ?>><span class="wpi-opt-switch" aria-hidden="true"></span><span class="wpi-plugin-switch-label"><?php echo esc_html($active?__('On','site-internals'):__('Off','site-internals')); ?></span></button>
                        </form>
                    </div>
                    <div class="wpi-plugin-action">
                        <div><strong><?php esc_html_e('Updates','site-internals'); ?></strong><p class="wpi-muted"><?php echo esc_html($offer?sprintf(/* translators: %s: offered version. */__('Cached update offer: %s','site-internals'),$latest):($record&&$latest!==''?__('No newer offer in the cached response.','site-internals'):__('No verified cached update result.','site-internals'))); ?></p><p class="wpi-muted"><?php esc_html_e('WordPress checks all installed plugins together through its native update providers.','site-internals'); ?></p><?php if(is_object($cache)&&isset($cache->last_checked)&&is_numeric($cache->last_checked)&&(int)$cache->last_checked>0): ?><p class="wpi-muted"><?php echo esc_html(sprintf(/* translators: %s: last attempted native update check time. */__('Last check attempt: %s','site-internals'),wp_date(get_option('date_format').' '.get_option('time_format'),(int)$cache->last_checked))); ?></p><?php endif; ?></div>
                        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>"><?php self::formFields($file,$version,'refresh','0',$page); ?><button id="wpi-plugin-refresh-<?php echo esc_attr($key); ?>" type="submit" class="wpi-plugin-command" <?php disabled(!$canUpdate); ?>><?php $icon('refresh'); esc_html_e('Check for updates','site-internals'); ?></button></form>
                    </div>
                    <div class="wpi-plugin-action">
                        <div><strong><?php esc_html_e('Auto-update','site-internals'); ?></strong><p class="wpi-muted"><?php esc_html_e('Stored native preference; hosting or WordPress policies can override it.','site-internals'); ?></p></div>
                        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>"><?php self::formFields($file,$version,'auto',$auto?'1':'0',$page); ?>
                            <button id="wpi-plugin-auto-<?php echo esc_attr($key); ?>" type="submit" class="wpi-plugin-switch" role="switch" aria-checked="<?php echo $auto?'true':'false'; ?>" aria-label="<?php echo esc_attr(__('Auto-update','site-internals').' — '.$name); ?>" <?php disabled(!$canAuto); ?>><span class="wpi-opt-switch" aria-hidden="true"></span><span class="wpi-plugin-switch-label"><?php echo esc_html($prefs===null?__('Not verified','site-internals'):($auto?__('On','site-internals'):__('Off','site-internals'))); ?></span></button>
                        </form>
                    </div>
                    <div class="wpi-plugin-action">
                        <div><strong><?php esc_html_e('Known vulnerabilities','site-internals'); ?></strong>
                            <p class="wpi-muted"><?php esc_html_e('Check the installed version against WPVulnerability. Only a verified public plugin identity is queried; absence of matches is not a security guarantee.','site-internals'); ?></p>
                            <?php if($advisorySlug===null): ?><p class="wpi-muted"><?php echo esc_html(!$advisoryAllowed?__('Check unavailable with current permissions or installation scope.','site-internals'):__('Public identity or current update evidence not verified. Check for updates first; private plugins are not queried.','site-internals')); ?></p>
                            <?php else: ?><div class="wpi-plugin-advisory"><?php ComponentActions::advisoryResult($advisory); ?></div>
                            <?php if($previous): ?><details class="wpi-plugin-prior"><summary><?php esc_html_e('Previous usable evidence','site-internals'); ?></summary><?php ComponentActions::advisoryResult($previous); ?></details><?php endif; endif; ?>
                        </div>
                        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>"><?php self::formFields($file,$version,'vulnerability','0',$page); ?><button id="wpi-plugin-vulnerability-<?php echo esc_attr($key); ?>" type="submit" class="wpi-plugin-command" <?php disabled($advisorySlug===null); ?>><?php $icon('shield'); esc_html_e('Check vulnerabilities','site-internals'); ?></button></form>
                    </div>
                    <div class="wpi-plugin-action">
                        <div><strong><?php esc_html_e('Plugin Inspector','site-internals'); ?></strong></div>
                        <div class="wpi-plugin-inspector"><button type="button" disabled><?php esc_html_e('Inspect plugin','site-internals'); ?></button><small class="wpi-muted"><?php esc_html_e('Planned','site-internals'); ?></small></div>
                    </div>
                    <?php if($target===$key&&$message!==''): ?><div class="wpi-notice wpi-plugin-result" role="status" <?php if($result==='saved'): ?>data-wpi-success<?php endif; ?>><?php echo esc_html($message); ?></div><?php endif; ?>
                </details>
            <?php endforeach; ?>
            <?php if($pages>1): ?><nav class="wpi-plugin-pagination" aria-label="<?php esc_attr_e('Plugin pages','site-internals'); ?>">
                <?php if($page>1): ?><a href="<?php echo esc_url(self::url(array('wpi_plugin_page'=>$page-1))); ?>"><?php esc_html_e('Previous','site-internals'); ?></a><?php endif; ?>
                <span><?php echo esc_html(sprintf(/* translators: 1: current page, 2: total pages. */__('Page %1$d of %2$d','site-internals'),$page,$pages)); ?></span>
                <?php if($page<$pages): ?><a href="<?php echo esc_url(self::url(array('wpi_plugin_page'=>$page+1))); ?>"><?php esc_html_e('Next','site-internals'); ?></a><?php endif; ?>
            </nav><?php endif; ?>
        </section>
        <?php
    }

    public static function handle(): void
    {
        if(!ComponentAccess::allowed('components.plugins')||is_multisite()||RequestInput::server('REQUEST_METHOD','')!=='POST'){
            wp_die(esc_html__('Plugin management action restricted.','site-internals'),'',array('response'=>403));return;
        }
        $file=RequestInput::post('wpi_plugin_file','');
        $version=RequestInput::post('wpi_plugin_version','');
        $op=RequestInput::post('wpi_plugin_operation','');
        $before=RequestInput::post('wpi_plugin_before','');
        $page=self::page(RequestInput::post('wpi_plugin_page','1'));
        if(!is_string($file)||$file===''||strlen($file)>200||validate_file($file)!==0||!is_string($version)||strlen($version)>200||
            !in_array($op,array('activate','deactivate','auto','refresh','vulnerability'),true)||!in_array($before,array('0','1'),true)){
            wp_die(esc_html__('Invalid plugin operation.','site-internals'),'',array('response'=>400));return;
        }
        if(!RequestInput::checkPostNonce(self::nonce($file,$version,$op,$before),'wpi_plugin_nonce'))return;
        $result='restricted';
        try{
            if($op==='refresh'){
                $plugins=self::installed();
                if(($plugins[$file]['Version']??null)===$version&&Work::allowed('components.plugins'))$result=Work::perform('components.plugins','refresh',array());
            }elseif($op==='vulnerability'){
                $result=ComponentAdvisory::scanInstalled($file,$version);
                if($result==='saved')$result='advisory_saved';
            }elseif($op==='auto'||RequestInput::post('wpi_plugin_confirm','')==='1'){
                $result=Work::installedPluginAction($file,$version,$op,$before==='1');
            }
        }catch(\Throwable $error){$result='failed';}
        if(!in_array($result,array('saved','requested','restricted','busy','failed','advisory_saved','cached','unreachable','rate_limited'),true))$result='failed';
        require_once __DIR__.'/Navigation.php';
        Navigation::complete(self::url(array('wpi_plugin_page'=>$page,'wpi_plugin_item'=>self::key($file),'wpi_plugin_result'=>$result)));
    }
}
