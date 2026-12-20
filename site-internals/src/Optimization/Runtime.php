<?php
namespace UIBMS\WPInternals\Optimization;
if (!defined('ABSPATH')) exit;
require_once __DIR__.'/Settings.php';
require_once dirname(__DIR__).'/Support/RequestInput.php';
use UIBMS\WPInternals\Support\RequestInput;

/** Native, request-scoped hints only. No output buffering, remote fetches, or resource deletion. */
final class Runtime
{
    private static $rules=array();
    private static $done=array();
    private static $high=false;

    public static function register(): void
    {
        add_action('template_redirect',array(self::class,'attach'),PHP_INT_MAX);
    }

    public static function attach(): void
    {
        // Do not touch authenticated, parameterized, transactional or non-page traffic.
        if (is_admin()||is_user_logged_in()||is_multisite()||is_feed()||is_embed()||is_preview()||is_customize_preview()||!is_page()||is_404()||
            (defined('REST_REQUEST')&&REST_REQUEST)||wp_doing_ajax()||wp_doing_cron()||Settings::bypass()) return;
        // Read only SAPI method/query metadata; no user-controlled action or destination.
        if (RequestInput::server('REQUEST_METHOD','')!=='GET'||RequestInput::server('QUERY_STRING','')!=='') return;
        foreach (array('is_cart','is_checkout','is_account_page','is_woocommerce') as $check) if (function_exists($check)&&$check()) return;
        $config=Settings::read();
        if ($config['paused']||!$config['rules']||(int)get_queried_object_id()!==$config['page']||!Settings::eligible($config)) return;
        self::$rules=$config['rules'];
        if (!has_filter('wp_get_loading_optimization_attributes')&&!has_filter('pre_wp_get_loading_optimization_attributes')&&!has_filter('wp_get_attachment_image_attributes')&&array_intersect(array('co08','co09','co10'),array_keys(self::$rules))) {
            add_filter('wp_get_loading_optimization_attributes',array(self::class,'image'),10,4);
        }
        if (!has_filter('wp_resource_hints')&&(isset(self::$rules['co12'])||isset(self::$rules['co13']))) add_filter('wp_resource_hints',array(self::class,'hints'),10,2);
        if (!has_filter('wp_preload_resources')&&array_intersect(array('co14','co15','co16'),array_keys(self::$rules))) add_filter('wp_preload_resources',array(self::class,'preloads'),10,1);
        if (isset(self::$rules['co18'])&&function_exists('wp_get_speculation_rules')) add_filter('wp_speculation_rules_href_exclude_paths',array(self::class,'exclude'),10,1);
    }

    public static function image(array $out,string $tag,array $attr,string $context): array
    {
        if ($tag!=='img'||!in_array($context,array('the_content','wp_get_attachment_image','the_post_thumbnail'),true)) return $out;
        $src=$attr['src']??null;
        $priorHigh=($attr['fetchpriority']??$out['fetchpriority']??'')==='high';
        if ($priorHigh) self::$high=true;
        if (!is_string($src)||$src==='') return $out;
        if (isset(self::$rules['co08'])&&self::$rules['co08']===$src&&!isset(self::$done['co08'])&&!array_key_exists('loading',$attr)&&($out['loading']??'')==='lazy') {
            unset($out['loading']);self::$done['co08']=true;
        }
        if (isset(self::$rules['co09'])&&self::$rules['co09']===$src&&!isset(self::$done['co09'])&&!self::$high&&!array_key_exists('fetchpriority',$attr)&&!isset($out['fetchpriority'])&&($attr['loading']??$out['loading']??'')!=='lazy') {
            $out['fetchpriority']='high';self::$high=true;self::$done['co09']=true;
        }
        if (isset(self::$rules['co10'])&&self::$rules['co10']===$src&&!isset(self::$done['co10'])&&!array_key_exists('decoding',$attr)&&!isset($out['decoding'])) {
            $out['decoding']='async';self::$done['co10']=true;
        }
        return $out;
    }

    /** An approved origin must also be present in a bounded native enqueued asset registry. */
    private static function enqueuedOrigin(string $origin): bool
    {
        global $wp_styles,$wp_scripts;
        foreach (array($wp_styles,$wp_scripts) as $registry) {
            if (!is_object($registry)||!is_array($registry->queue??null)||count($registry->queue)>128) continue;
            foreach ($registry->queue as $handle) {
                $src=$registry->registered[$handle]->src??null;
                if (is_string($src)&&strpos($src,$origin.'/')===0) return true;
            }
        }
        return false;
    }

    public static function hints(array $urls,string $rel): array
    {
        $id=$rel==='dns-prefetch'?'co12':($rel==='preconnect'?'co13':'');
        $origin=self::$rules[$id]??'';
        if (!$origin||count($urls)>128||!self::enqueuedOrigin($origin)) return $urls;
        if ($id==='co12'&&(self::$rules['co13']??null)===$origin) return $urls;
        $host=wp_parse_url($origin,PHP_URL_HOST);
        foreach ($urls as $row) {
            $href=is_array($row)?($row['href']??''):$row;
            if (is_string($href)&&strtolower((string)wp_parse_url(strpos($href,'//')===0?'https:'.$href:$href,PHP_URL_HOST))===$host) return $urls;
        }
        $urls[]=$origin;
        return $urls;
    }

    private static function enqueuedStyle(string $url): bool
    {
        global $wp_styles;
        if (has_filter('style_loader_src')||!is_object($wp_styles)||!is_array($wp_styles->queue??null)||count($wp_styles->queue)>128) return false;
        foreach ($wp_styles->queue as $handle) {
            $item=$wp_styles->registered[$handle]??null;
            if (!$item||!is_string($item->src??null)||strpos($item->src,'https://')!==0||strpos($item->src,'?')!==false||!in_array($item->args,array(null,'','all'),true)||!empty($item->extra['path'])||!empty($item->extra['conditional'])) continue;
            $version=$item->ver===null?'':($item->ver?:$wp_styles->default_version);
            $effective=$item->src.($version!==''?'?ver='.rawurlencode((string)$version):'');
            if ($effective===$url) return true;
        }
        return false;
    }

    public static function preloads(array $items): array
    {
        if (count($items)>128) return $items;
        foreach (array('co14'=>'image','co15'=>'font','co16'=>'style') as $id=>$type) {
            $url=self::$rules[$id]??'';
            if ($url===''||($id==='co16'&&!self::enqueuedStyle($url))) continue;
            foreach ($items as $item) {
                if ((is_array($item)?($item['href']??''):$item)===$url) continue 2;
            }
            $hint=array('href'=>$url,'as'=>$type);
            if ($type==='font') {$hint['crossorigin']='anonymous';$hint['type']=substr($url,-6)==='.woff2'?'font/woff2':'font/woff';}
            $items[]=$hint;
        }
        return $items;
    }

    public static function exclude(array $paths): array
    {
        $path=self::$rules['co18']??'';
        if ($path!==''&&count($paths)<128&&!in_array($path,$paths,true)) $paths[]=$path;
        return $paths;
    }
}
