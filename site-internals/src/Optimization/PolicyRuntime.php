<?php
namespace UIBMS\WPInternals\Optimization;
if (!defined('ABSPATH')) exit;
require_once __DIR__.'/PolicySettings.php';
require_once dirname(__DIR__).'/Support/RequestInput.php';
use UIBMS\WPInternals\Support\RequestInput;

/** Request-scoped native policies. No generated assets, content deletion by this class, or replay engine. */
final class PolicyRuntime
{
    private static $core=array();
    private static $advanced=array();
    private static $applied=array();

    public static function register(): void
    {
        add_action('init',array(self::class,'editorPolicies'),PHP_INT_MAX);
        add_action('template_redirect',array(self::class,'frontend'),PHP_INT_MAX-1);
        add_action('current_screen',array(self::class,'adminScreen'),PHP_INT_MAX);
    }

    private static function coreRules(): array
    {
        $config=PolicySettings::read()['core'];
        return PolicySettings::contextValid($config)?$config['rules']:array();
    }

    private static function ordinaryPost($post): bool
    {
        if (!$post instanceof \WP_Post||!in_array($post->post_type,array('post','page'),true)||!current_user_can('edit_post',$post->ID)) return false;
        if ($post->post_type==='page'&&function_exists('WC')) foreach (array('woocommerce_cart_page_id','woocommerce_checkout_page_id','woocommerce_myaccount_page_id') as $key) if ((int)get_option($key,0)===(int)$post->ID) return false;
        return true;
    }

    public static function editorPolicies(): void
    {
        if (!is_user_logged_in()||wp_doing_cron()||Settings::bypass()||is_multisite()) return;
        $rules=self::coreRules();
        if (isset($rules['revisions'])&&defined('WP_POST_REVISIONS')&&WP_POST_REVISIONS===true&&!has_filter('wp_revisions_to_keep')&&!has_filter('wp_post_revisions_to_keep')&&!has_filter('wp_page_revisions_to_keep')) {
            $limit=(int)$rules['revisions'];
            // Native WordPress MAY prune older revisions on later edits. Owner must explicitly acknowledge this before saving.
            add_filter('wp_revisions_to_keep',static function($keep,$post) use ($limit) {
                if ($keep!==-1||!self::ordinaryPost($post)||has_filter('wp_'.$post->post_type.'_revisions_to_keep')) return $keep;
                return $limit;
            },10,2);
        }
        if (isset($rules['autosave'])) {
            $interval=(int)$rules['autosave'];
            add_filter('block_editor_settings_all',static function($settings,$context) use ($interval) {
                if (!is_array($settings)||!is_object($context)||!self::ordinaryPost($context->post??null)||!isset($settings['autosaveInterval'])) return $settings;
                if ((int)$settings['autosaveInterval']!==60) return $settings;
                $settings['autosaveInterval']=$interval;
                return $settings;
            },PHP_INT_MAX,2);
        }
    }

    public static function adminScreen($screen): void
    {
        // Never slow editor locking, checkout, plugin management or other authenticated workflows.
        if (!is_object($screen)||($screen->id??'')!=='dashboard'||is_network_admin()||is_user_admin()) return;
        $rules=self::coreRules();
        if (isset($rules['heartbeat_admin'])) self::heartbeat((int)$rules['heartbeat_admin']);
    }

    private static function heartbeat(int $interval): void
    {
        if (has_filter('heartbeat_settings')) return;
        add_filter('heartbeat_settings',static function($settings) use ($interval) {
            if (!is_array($settings)||isset($settings['interval'])) return $settings;
            $settings['interval']=$interval;
            return $settings;
        });
    }

    private static function publicPage(): bool
    {
        if (is_admin()||is_user_logged_in()||is_multisite()||is_feed()||is_embed()||is_preview()||is_customize_preview()||!is_page()||is_404()||
            (defined('REST_REQUEST')&&REST_REQUEST)||wp_doing_ajax()||wp_doing_cron()||Settings::bypass()||RequestInput::server('REQUEST_METHOD','')!=='GET'||RequestInput::server('QUERY_STRING','')!=='') return false;
        foreach (array('is_cart','is_checkout','is_account_page','is_woocommerce') as $check) if (function_exists($check)&&$check()) return false;
        return true;
    }

    private static function removeNative(string $hook,string $name): void
    {
        $priority=has_action($hook,$name);
        if ($priority!==false) remove_action($hook,$name,$priority);
    }

    public static function frontend(): void
    {
        if (!self::publicPage()) return;
        $configs=PolicySettings::read();$page=(int)get_queried_object_id();
        foreach ($configs as $section=>$config) {
            if (!$config['rules']||$config['page']!==$page||!PolicySettings::pageValid($config)) continue;
            if ($section==='core') self::$core=$config['rules'];
            else self::$advanced+= $config['rules'];
        }
        if (!self::$core&&!self::$advanced) return;
        $r=self::$core;$post=get_queried_object();$content=$post instanceof \WP_Post?$post->post_content:'';
        if (isset($r['emoji'])) {
            self::removeNative('wp_head','print_emoji_detection_script');
            self::removeNative('wp_enqueue_scripts','wp_enqueue_emoji_styles');
            self::removeNative('wp_print_styles','print_emoji_styles');
        }
        if (isset($r['embeds'])&&(has_block('core/embed',$content)||stripos($content,'[embed')!==false||stripos($content,'iframe')!==false||stripos($content,'wp-embedded-content')!==false)) unset(self::$core['embeds']);
        if (isset($r['blocks'])&&function_exists('wp_should_load_separate_core_block_assets')&&!has_filter('should_load_separate_core_block_assets')&&!has_filter('should_load_block_assets_on_demand')) {
            add_filter('should_load_separate_core_block_assets','__return_true');
        }
        // Never remove theme.json or block theme/global editor styles. The selected classic page must have no blocks.
        if (isset($r['global_styles'])&&function_exists('wp_theme_has_theme_json')&&!wp_is_block_theme()&&!wp_theme_has_theme_json()&&!has_blocks($content)) {
            self::removeNative('wp_enqueue_scripts','wp_enqueue_global_styles');
            self::removeNative('wp_footer','wp_enqueue_global_styles');
        }
        if (isset($r['heartbeat_front'])) self::heartbeat((int)$r['heartbeat_front']);
        if (array_intersect(array('embeds','dashicons','migrate'),array_keys(self::$core))||self::$advanced) {
            add_action('wp_enqueue_scripts',array(self::class,'assets'),PHP_INT_MAX);
            add_action('wp_print_scripts',array(self::class,'assets'),PHP_INT_MAX);
            add_action('wp_print_styles',array(self::class,'assets'),PHP_INT_MAX);
            add_action('wp_print_footer_scripts',array(self::class,'assets'),0);
        }
    }

    private static function registry($registry): bool
    {
        return is_object($registry)&&is_array($registry->registered??null)&&is_array($registry->queue??null)&&count($registry->registered)<=600&&count($registry->queue)<=160;
    }

    private static function dependent($registry,string $handle,string $except=''): bool
    {
        if (!self::registry($registry)) return true;
        foreach ($registry->registered as $name=>$item) if ($name!==$except&&in_array($handle,(array)($item->deps??array()),true)) return true;
        return false;
    }

    private static function eligibleAsset($registry,string $handle,string $source): bool
    {
        if (!self::registry($registry)||!in_array($handle,$registry->queue,true)||in_array($handle,(array)$registry->done,true)||self::dependent($registry,$handle)) return false;
        $item=$registry->registered[$handle]??null;
        return $item&&is_string($item->src??null)&&$item->src===$source&&empty($item->deps)&&empty($item->extra['before'])&&empty($item->extra['after'])&&empty($item->extra['data'])&&empty($item->extra['conditional'])&&empty($item->extra['strategy'])&&empty($item->textdomain)&&empty($item->translations_path);
    }

    private static function coreDequeue($registry,string $handle,bool $style): void
    {
        if (!self::registry($registry)||!in_array($handle,$registry->queue,true)||in_array($handle,(array)$registry->done,true)||self::dependent($registry,$handle)) return;
        $item=$registry->registered[$handle]??null;
        if (!$item||!empty($item->extra['before'])||!empty($item->extra['after'])||!empty($item->extra['data'])) return;
        if ($style) wp_dequeue_style($handle);else wp_dequeue_script($handle);
    }

    /** Substitute only an existing same-package minified counterpart; no generated or rewritten files. */
    private static function minified(string $url,string $extension): ?string
    {
        if (substr($url,-strlen('.min.'.$extension))==='.min.'.$extension) return null;
        $candidate=substr($url,0,-strlen('.'.$extension)).'.min.'.$extension;
        foreach (array(array(plugins_url('/'),WP_PLUGIN_DIR),array(get_theme_root_uri(),get_theme_root())) as $root) {
            $prefix=rtrim($root[0],'/').'/';
            if (strpos($url,$prefix)!==0) continue;
            $base=realpath($root[1]);if ($base===false) return null;
            $from=realpath($base.DIRECTORY_SEPARATOR.substr($url,strlen($prefix)));
            $to=realpath($base.DIRECTORY_SEPARATOR.substr($candidate,strlen($prefix)));
            if ($from===false||$to===false||strpos($from,$base.DIRECTORY_SEPARATOR)!==0||strpos($to,$base.DIRECTORY_SEPARATOR)!==0||dirname($from)!==dirname($to)||!is_file($from)||!is_file($to)||!is_readable($to)) return null;
            $before=filesize($from);$after=filesize($to);
            return is_int($before)&&is_int($after)&&$after>0&&$after<=$before?$candidate:null;
        }
        return null;
    }

    public static function assets(): void
    {
        global $wp_scripts,$wp_styles;
        if (isset(self::$core['embeds'])) self::coreDequeue($wp_scripts,'wp-embed',false);
        if (isset(self::$core['dashicons'])) self::coreDequeue($wp_styles,'dashicons',true);
        if (isset(self::$core['migrate'])&&self::registry($wp_scripts)&&!in_array('jquery-migrate',$wp_scripts->queue,true)&&!in_array('jquery-migrate',(array)$wp_scripts->done,true)&&!self::dependent($wp_scripts,'jquery-migrate','jquery')) {
            $jquery=$wp_scripts->registered['jquery']??null;
            if ($jquery&&$jquery->deps===array('jquery-core','jquery-migrate')&&!in_array('jquery',(array)$wp_scripts->done,true)) $jquery->deps=array('jquery-core');
        }
        $counts=array();
        foreach (self::$advanced as $id=>$rule) {list($handle)=explode('|',$rule,2);$type=in_array($id,array('min_css','unload_css'),true)?'style':'script';$key=$type.'|'.$handle;$counts[$key]=($counts[$key]??0)+1;}
        foreach (self::$advanced as $id=>$rule) {
            if (isset(self::$applied[$id])) continue;
            list($handle,$source)=explode('|',$rule,2);
            $style=in_array($id,array('min_css','unload_css'),true);$registry=$style?$wp_styles:$wp_scripts;
            if ($counts[($style?'style':'script').'|'.$handle]!==1||!self::eligibleAsset($registry,$handle,$source)) continue;
            if ($style&&(has_filter('style_loader_src')||has_filter('style_loader_tag')||!empty($registry->registered[$handle]->extra['path'])||!empty($registry->registered[$handle]->extra['rtl'])||!empty($registry->registered[$handle]->extra['alt'])||!empty($registry->registered[$handle]->extra['suffix'])||!in_array($registry->registered[$handle]->args??null,array(null,'','all'),true))) continue;
            if (!$style&&(has_filter('script_loader_src')||has_filter('script_loader_tag'))) continue;
            if ($id==='defer'||$id==='async') {if (!wp_script_add_data($handle,'strategy',$id)) continue;}
            elseif ($id==='footer') {if (!wp_script_add_data($handle,'group',1)) continue;}
            elseif ($id==='min_js'||$id==='min_css') {
                $min=self::minified($source,$style?'css':'js');
                if ($min===null) continue;
                $registry->registered[$handle]->src=$min;
            } elseif ($id==='unload_js') wp_dequeue_script($handle);
            elseif ($id==='unload_css') wp_dequeue_style($handle);
            self::$applied[$id]=true;
        }
    }
}
