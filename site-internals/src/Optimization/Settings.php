<?php
namespace UIBMS\WPInternals\Optimization;
if (!defined('ABSPATH')) exit;

/** Small, site-local configuration. No content, source, cache or server writes. */
final class Settings
{
    const OPTION='uibms_wpi_optimization';
    const HISTORY='uibms_wpi_optimization_history';
    const IDS=array('co08','co09','co10','co12','co13','co14','co15','co16','co18');

    public static function bypass(): bool
    {
        return defined('UIBMS_WPI_OPTIMIZATION_BYPASS') && UIBMS_WPI_OPTIMIZATION_BYPASS;
    }

    public static function context(): string
    {
        $plugins=(array)get_option('active_plugins',array());
        sort($plugins,SORT_STRING);
        return hash('sha256',serialize(array(get_bloginfo('version'),get_option('stylesheet'),get_option('template'),$plugins,home_url('/'))));
    }

    public static function page(int $id): ?\WP_Post
    {
        if ($id<1) return null;
        $post=get_post($id);
        if (!$post instanceof \WP_Post || !in_array($post->post_type,array_diff(array_values(get_post_types(array('public'=>true),'names')),array('attachment')),true) || $post->post_status!=='publish' || $post->post_password!=='') return null;
        // Never allow known transactional pages even when selected as ordinary pages.
        if (function_exists('WC')) foreach (array('woocommerce_cart_page_id','woocommerce_checkout_page_id','woocommerce_myaccount_page_id') as $key) {
            if ((int)get_option($key,0)===$id) return null;
        }
        return $post;
    }

    /** Exact, unencoded static URL; never download or probe the supplied address. */
    public static function resource(string $id,string $value): ?string
    {
        if ($value===''||strlen($value)>512) return null;
        if ($id==='co18') {
            // Restrict exclusions to literal same-site paths, no query/fragment/wildcards.
            if (!preg_match('~\A/[A-Za-z0-9._/-]+/?\z~D',$value)||strpos($value,'//')!==false||preg_match('~(?:^|/)\.{1,2}(?:/|$)~',$value)) return null;
            return $value;
        }
        $parts=wp_parse_url($value);
        if (!is_array($parts)||($parts['scheme']??'')!=='https'||empty($parts['host'])||isset($parts['user'])||isset($parts['pass'])||isset($parts['fragment'])||isset($parts['port'])) return null;
        $host=strtolower($parts['host']);
        if (!preg_match('~\A(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}\z~D',$host)||preg_match('~\.(?:local|localhost|test|invalid|internal|onion)\z~D',$host)) return null;
        if (in_array($id,array('co12','co13'),true)) {
            if (isset($parts['query'])||!in_array($parts['path']??'',array('','/'),true)||$host===strtolower((string)wp_parse_url(home_url('/'),PHP_URL_HOST))) return null;
            return 'https://'.$host;
        }
        $home=wp_parse_url(home_url('/'));$content=wp_parse_url(content_url('/'));
        if (!is_array($home)||!is_array($content)||($home['scheme']??'')!=='https'||isset($home['port'])||$host!==strtolower($home['host']??'')||$host!==strtolower($content['host']??'')) return null;
        $path=$parts['path']??'';$prefix=rtrim($content['path']??'/wp-content','/').'/';
        if (strpos($path,$prefix)!==0||!preg_match('~\A/[A-Za-z0-9._/-]+\z~D',$path)||strpos($path,'//')!==false||preg_match('~(?:^|/)\.{1,2}(?:/|$)~',$path)) return null;
        $ext=strtolower(pathinfo($path,PATHINFO_EXTENSION));
        $allowed=$id==='co15'?array('woff2','woff'):($id==='co16'?array('css'):array('jpg','jpeg','png','webp','avif','gif'));
        if (!in_array($ext,$allowed,true)) return null;
        $query=$parts['query']??'';
        if (isset($parts['query'])&&($id!=='co16'||!preg_match('~\Aver=[A-Za-z0-9._-]{1,64}\z~D',$query))) return null;
        return 'https://'.$host.$path.($query!==''?'?'.$query:'');
    }

    public static function read(): array
    {
        $raw=get_option(self::OPTION,array());
        $empty=array('page'=>0,'modified'=>'','context'=>'','paused'=>false,'rules'=>array());
        if (!is_array($raw)||!is_array($raw['rules']??null)||count($raw['rules'])>count(self::IDS)||!is_int($raw['page']??null)||!is_bool($raw['paused']??null)||!is_string($raw['modified']??null)||!is_string($raw['context']??null)) return $empty;
        foreach ($raw['rules'] as $id=>$value) if (!in_array($id,self::IDS,true)||!is_string($value)||self::resource($id,$value)!==$value) return $empty;
        if (isset($raw['scope'])) {require_once __DIR__.'/Scope.php';if (!Scope::valid($raw)) return $empty;$empty['scope']=array();}
        return array_intersect_key($raw,$empty);
    }

    public static function fingerprint(array $config): string
    {
        return hash('sha256',serialize($config));
    }

    public static function eligible(array $config): bool
    {
        if (isset($config['scope'])) {require_once __DIR__.'/Scope.php';return Scope::valid($config)&&!is_multisite()&&!self::bypass()&&self::context()===$config['context'];}
        $page=self::page($config['page']);
        return !is_multisite()&&!self::bypass()&&$page!==null&&$page->post_modified_gmt===$config['modified']&&self::context()===$config['context'];
    }

    public static function history(): array
    {
        $rows=get_option(self::HISTORY,array());
        return is_array($rows)?array_slice($rows,0,10):array();
    }

    /** Native lifecycle revokes consent, retaining rules for explicit review. */
    public static function lifecycle(): void
    {
        $old=self::read();
        if (!$old['rules']||$old['paused']) return;
        $next=$old;$next['paused']=true;
        self::save($old,$next,'pause');
    }

    public static function save(array $old,array $next,string $action): bool
    {
        if (self::fingerprint(self::read())!==self::fingerprint($old)) return false;
        if ($old===$next) return true;
        // Keep only small enabled rules in the existing alloptions cache; no default lookup.
        update_option(self::OPTION,$next,true);
        if (self::read()!==$next) return false;
        $rows=self::history();
        array_unshift($rows,array('at'=>time(),'action'=>$action,'before'=>$old['rules'],'after'=>$next['rules']));
        update_option(self::HISTORY,array_slice($rows,0,10),false);
        return true;
    }
}
