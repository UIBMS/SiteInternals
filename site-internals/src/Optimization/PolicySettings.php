<?php
namespace UIBMS\WPInternals\Optimization;
if (!defined('ABSPATH')) exit;
require_once __DIR__.'/Settings.php';
require_once __DIR__.'/Scope.php';

/** Independent, opt-in Core and advanced policy sections. The resource rules retain their existing option. */
final class PolicySettings
{
    const OPTION='uibms_wpi_optimization_policies';
    const HISTORY='uibms_wpi_optimization_policy_history';
    const SECTIONS=array('core','javascript','css','assets');
    const CORE=array('emoji','embeds','dashicons','migrate','blocks','global_styles','revisions','autosave','heartbeat_admin','heartbeat_front');
    const FRONT=array('emoji','embeds','dashicons','migrate','blocks','global_styles','heartbeat_front');
    const JS=array('defer','async','footer','min_js');
    const CSS=array('min_css');
    const ASSETS=array('unload_js','unload_css');

    public static function ids(string $section): array
    {
        switch ($section) {case 'core':return self::CORE;case 'javascript':return self::JS;case 'css':return self::CSS;case 'assets':return self::ASSETS;default:return array();}
    }

    public static function blank(): array {return array('page'=>0,'modified'=>'','context'=>'','paused'=>false,'rules'=>array());}

    public static function needsPage(string $section,array $rules): bool
    {
        return $section==='core'?(bool)array_intersect(self::FRONT,array_keys($rules)):(bool)$rules;
    }

    public static function choices(string $id): array
    {
        if ($id==='revisions') return array('5','10','20','30');
        if ($id==='autosave'||$id==='heartbeat_admin'||$id==='heartbeat_front') return array('60','90','120');
        return array();
    }

    public static function validateAsset(string $id,string $value): ?string
    {
        if (strlen($value)>600||substr_count($value,'|')!==1) return null;
        list($handle,$url)=explode('|',$value,2);
        if (!preg_match('/\A[A-Za-z0-9][A-Za-z0-9_.-]{0,99}\z/D',$handle)||preg_match('/\A(?:wp-|jquery|heartbeat|dashicons|global-styles|classic-theme-styles|woocommerce|wc-|elementor|admin-|site-internals|wp-internals)/i',$handle)) return null;
        $parts=wp_parse_url($url);$home=wp_parse_url(home_url('/'));
        if (!is_array($parts)||!is_array($home)||($parts['scheme']??'')!=='https'||($home['scheme']??'')!=='https'||strtolower($parts['host']??'')!==strtolower($home['host']??'')||isset($parts['port'])||isset($home['port'])||isset($parts['query'])||isset($parts['fragment'])||isset($parts['user'])||isset($parts['pass'])) return null;
        $path=$parts['path']??'';
        if (!preg_match('~\A/[A-Za-z0-9._/-]+\z~D',$path)||strpos($path,'//')!==false||preg_match('~(?:^|/)\.{1,2}(?:/|$)~',$path)) return null;
        $extension=in_array($id,array('min_css','unload_css'),true)?'css':'js';
        if (strtolower(pathinfo($path,PATHINFO_EXTENSION))!==$extension) return null;
        $prefixes=array(plugins_url('/'),get_theme_root_uri());
        foreach ($prefixes as $prefix) {
            $p=wp_parse_url($prefix);
            if (!is_array($p)||($p['scheme']??'')!=='https'||strtolower($p['host']??'')!==strtolower($parts['host']??'')) continue;
            $base=rtrim($p['path']??'','/').'/';
            if ($base!=='/'&&strpos($path,$base)===0) return $handle.'|https://'.strtolower($parts['host']).$path;
        }
        return null;
    }

    public static function value(string $section,string $id,string $value): ?string
    {
        if (!in_array($id,self::ids($section),true)) return null;
        if ($section!=='core') {
            $items=explode(';',$value);if (count($items)>6) return null;$clean=array();
            foreach ($items as $item) { $asset=self::validateAsset($id,$item);if ($asset===null||in_array($asset,$clean,true)) return null;$clean[]=$asset; }
            return implode(';',$clean);
        }
        $choices=self::choices($id);
        return in_array($value,$choices?:array('1'),true)?$value:null;
    }

    public static function read(): array
    {
        $raw=get_option(self::OPTION,array());$out=array();
        foreach (self::SECTIONS as $section) {
            $out[$section]=self::blank();
            $config=is_array($raw)?($raw[$section]??null):null;
            if (!is_array($config)||!is_array($config['rules']??null)||count($config['rules'])>count(self::ids($section))||!is_int($config['page']??null)||!is_string($config['modified']??null)||!is_string($config['context']??null)||!is_bool($config['paused']??null)) continue;
            foreach ($config['rules'] as $id=>$rule) if (!is_string($id)||!is_string($rule)||self::value($section,$id,$rule)!==$rule) continue 2;
            if (isset($config['scope'])&&!Scope::valid($config)) continue;
            $out[$section]=array_intersect_key($config,self::blank()+array('scope'=>null));
        }
        return $out;
    }

    public static function fingerprint(array $config): string {return hash('sha256',serialize($config));}

    public static function contextValid(array $config): bool
    {
        return !is_multisite()&&!Settings::bypass()&&!$config['paused']&&$config['rules']&&hash_equals(Settings::context(),$config['context']);
    }

    public static function pageValid(array $config): bool
    {
        if (isset($config['scope'])) return self::contextValid($config)&&Scope::valid($config);
        $page=Settings::page($config['page']);
        return self::contextValid($config)&&$page!==null&&$page->post_modified_gmt===$config['modified'];
    }

    public static function save(array $old,array $next,string $section,string $action): bool
    {
        if (self::fingerprint(self::read())!==self::fingerprint($old)) return false;
        if ($old===$next) return true;
        update_option(self::OPTION,$next,true);
        if (self::read()!==$next) return false;
        $history=get_option(self::HISTORY,array());
        $history=is_array($history)?array_slice($history,0,9):array();
        array_unshift($history,array('at'=>time(),'section'=>$section,'action'=>$action,'before'=>array_keys($old[$section]['rules']??array()),'after'=>array_keys($next[$section]['rules']??array())));
        update_option(self::HISTORY,$history,false);
        return true;
    }

    public static function lifecycle(): void
    {
        $old=self::read();$next=$old;
        foreach ($next as &$config) if ($config['rules']) $config['paused']=true;
        unset($config);
        if ($next!==$old) self::save($old,$next,'all','pause');
    }
}
