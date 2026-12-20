<?php
namespace UIBMS\WPInternals\Security;
if (!defined('ABSPATH')) exit;

/** Local, explicitly opted-in rules. No default-mode option query. */
final class Policy
{
    const OPTION='uibms_wpi_security';
    const ATTEMPTS='uibms_wpi_security_attempts';
    const IDS=array('file_editor','xmlrpc','registration','debug','admin_https','login_url','rate','lockout','login_errors','content','plugins','themes','uploads','includes','generator','rest_users','author','discovery','hsts','frame','nosniff','referrer');
    const ALIASES=array('content'=>'wp-content','plugins'=>'wp-content/plugins','themes'=>'wp-content/themes','uploads'=>'wp-content/uploads','includes'=>'wp-includes');
    const HOST=array('directory_listing','upload_execution','sensitive_files');

    public static function bypass(): bool {return defined('UIBMS_WPI_SECURITY_BYPASS')&&UIBMS_WPI_SECURITY_BYPASS;}
    public static function blank(): array {return array('rules'=>array(),'slug'=>'private-login','context'=>'');}
    public static function context(): string {return hash('sha256',(string)get_option('home').'|'.(string)get_option('siteurl'));}
    public static function allowed(): bool {return !is_multisite()&&current_user_can('manage_options')&&current_user_can('view_site_health_checks');}
    public static function slug($value): bool
    {
        return is_string($value)&&preg_match('/\A[a-z][a-z0-9-]{2,62}\z/D',$value)===1&&!preg_match('/\A(?:wp-|(?:xmlrpc|index|feed|author|category|tag|search|robots|sitemap|admin|api|login)(?:-|$))/D',$value);
    }
    public static function normalize($raw): array
    {
        if (!is_array($raw)||!is_array($raw['rules']??null)||!self::slug($raw['slug']??null)||!is_string($raw['context']??null)) return self::blank();
        $rules=array();
        foreach ($raw['rules'] as $id=>$value) {
            if (!in_array($id,self::IDS,true)||$value!=='1') return self::blank();
            $rules[$id]='1';
        }
        ksort($rules,SORT_STRING);
        return array('rules'=>$rules,'slug'=>$raw['slug'],'context'=>$raw['context']);
    }
    public static function read(): array {return self::normalize(get_option(self::OPTION,array()));}
    public static function revision(array $state): string {return hash('sha256',serialize($state));}
    public static function valid(array $state): bool {return !is_multisite()&&!self::bypass()&&hash_equals(self::context(),$state['context']);}
    public static function directPeer(): bool {return defined('UIBMS_WPI_SECURITY_DIRECT_CLIENT_IP')&&UIBMS_WPI_SECURITY_DIRECT_CLIENT_IP===true;}
    public static function https(): bool
    {
        return is_ssl()&&strpos((string)get_option('home'),'https://')===0&&strpos((string)get_option('siteurl'),'https://')===0;
    }
    public static function rootLayout(): bool
    {
        $home=rtrim((string)get_option('home'),'/');$site=rtrim((string)get_option('siteurl'),'/');
        return $home===$site&&wp_parse_url($home,PHP_URL_PATH)===null&&!is_multisite();
    }
    public static function aliases(): array
    {
        // This declaration is an operator attestation, not automatic server detection.
        if (!self::rootLayout()||!defined('UIBMS_WPI_SECURITY_ALIASES')||!is_array(UIBMS_WPI_SECURITY_ALIASES)) return array();
        $base=rtrim((string)get_option('home'),'/');
        if (rtrim(WP_CONTENT_URL,'/')!==$base.'/wp-content'||rtrim(WP_PLUGIN_URL,'/')!==$base.'/wp-content/plugins') return array();
        $out=array();
        foreach (UIBMS_WPI_SECURITY_ALIASES as $id=>$slug) {
            if (!isset(self::ALIASES[$id])||!self::slug($slug)||in_array($slug,$out,true)) return array();
            $out[$id]=$slug;
        }
        return $out;
    }
    public static function hostControls(): array
    {
        $raw=defined('UIBMS_WPI_SECURITY_SERVER_CONTROLS')?UIBMS_WPI_SECURITY_SERVER_CONTROLS:null;
        return is_array($raw)?array_values(array_intersect(self::HOST,$raw)):array();
    }
    public static function loginEligible(string $slug): bool
    {
        if (!self::slug($slug)||!self::rootLayout()||!self::https()||!get_option('permalink_structure')||in_array($slug,self::aliases(),true)) return false;
        // A known route owner or reserved physical root path cannot be replaced.
        foreach ((array)get_option('active_plugins',array()) as $plugin) if (strpos((string)$plugin,'wps-hide-login/')===0) return false;
        if (file_exists(ABSPATH.$slug)||file_exists(ABSPATH.$slug.'.php')) return false;
        if (get_page_by_path($slug,OBJECT,array_values(get_post_types(array('public'=>true))))) return false;
        return !url_to_postid(home_url('/'.$slug.'/'));
    }
    public static function proof(string $slug): string {return hash('sha256',self::context().'|'.$slug);}
    public static function proofKey(): string {return 'uibms_wpi_login_proof_'.get_current_user_id();}
    public static function hasProof(string $slug): bool
    {
        $proof=get_transient(self::proofKey());
        return is_string($proof)&&hash_equals(self::proof($slug),$proof);
    }
    public static function available(string $id,array $state): bool
    {
        if (self::bypass()) return false;
        if ($id==='admin_https'||$id==='hsts') return self::https();
        if ($id==='rate'||$id==='lockout') return self::directPeer();
        if (isset(self::ALIASES[$id])) {
            $slug=self::aliases()[$id]??null;
            return is_string($slug)&&$slug!==$state['slug']&&!file_exists(ABSPATH.$slug)&&!get_page_by_path($slug,OBJECT,array_values(get_post_types(array('public'=>true))))&&!url_to_postid(home_url('/'.$slug.'/'));
        }
        if ($id==='login_url') return self::loginEligible($state['slug'])&&self::hasProof($state['slug']);
        return in_array($id,self::IDS,true);
    }
    /** Serialize our settings and the small login counter independently.
     * A nonblocking per-site native advisory lock fails safely on restricted hosts. */
    public static function locked(string $kind,callable $work)
    {
        global $wpdb;
        if (is_multisite()||file_exists(WP_CONTENT_DIR.'/db.php')) return null;
        $name='wpi_security_'.substr(hash('sha256',DB_NAME.'|'.$wpdb->prefix.'|'.$kind),0,40);
        $previous=$wpdb->suppress_errors(true);
        $held=false;
        try {
            // Fixed SQL, prepared lock name scoped to this site.
            $held=(string)$wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s,0)',$name))==='1';
            if (!$held) return null;
            return $work();
        } catch (\Throwable $error) {return null;} finally {
            if ($held) $wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)',$name));
            $wpdb->suppress_errors($previous);
        }
    }
    /** Fresh single-row native option read under our lock. Avoid stale
     * request-local autoload values during a concurrent admin write. */
    public static function fresh(string $key)
    {
        global $wpdb;
        if (!in_array($key,array(self::OPTION,self::ATTEMPTS),true)) return null;
        $raw=$wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name=%s LIMIT 1",$key));
        if ($wpdb->last_error!=='') return null;
        return $raw===null?array():maybe_unserialize($raw);
    }
    public static function write(string $key,array $value,bool $autoload): bool
    {
        if (!in_array($key,array(self::OPTION,self::ATTEMPTS),true)) return false;
        wp_cache_delete($key,'options');wp_cache_delete('notoptions','options');
        if ($autoload) wp_cache_delete('alloptions','options');
        update_option($key,$value,$autoload);
        return self::fresh($key)===$value;
    }
    public static function mutate(string $revision,string $operation,string $id,string $enabled,string $slug): string
    {
        $result=self::locked('settings',static function()use($revision,$operation,$id,$enabled,$slug){
            $raw=self::fresh(self::OPTION);if (!is_array($raw)) return 'unconfirmed';
            $old=self::normalize($raw);$next=$old;
            if (!hash_equals(self::revision($old),$revision)) return 'stale';
            if ($operation==='restore') $next=self::blank();
            elseif ($operation==='slug') {
                if (isset($old['rules']['login_url'])||!self::loginEligible($slug)) return 'review';
                $next['slug']=$slug;
                if (!$old['rules']) $next['context']=self::context();
            } elseif ($operation==='toggle'&&in_array($id,self::IDS,true)&&in_array($enabled,array('0','1'),true)) {
                if ($enabled==='1') {
                    if ($old['rules']&&!self::valid($old)) return 'review';
                    if (!isset($old['rules'][$id])&&!self::available($id,$old)) return 'review';
                    $next['rules'][$id]='1';$next['context']=self::context();
                } else unset($next['rules'][$id]);
            } else return 'invalid';
            ksort($next['rules'],SORT_STRING);
            return $old===$next||self::write(self::OPTION,$next,true)?'saved':'unconfirmed';
        });
        return is_string($result)?$result:'busy';
    }
    public static function effective(array $state,string $id): bool
    {
        if (!self::valid($state)||!isset($state['rules'][$id])) return false;
        if ($id==='rate'||$id==='lockout') return self::directPeer();
        if (isset(self::ALIASES[$id])) return isset(self::aliases()[$id]);
        if ($id==='login_url') return self::rootLayout()&&strpos((string)get_option('home'),'https://')===0&&strpos((string)get_option('siteurl'),'https://')===0;
        if ($id==='admin_https'||$id==='hsts') return strpos((string)get_option('home'),'https://')===0&&strpos((string)get_option('siteurl'),'https://')===0;
        return true;
    }
    public static function lifecycle(): void
    {
        if (is_multisite()) return;
        // No retained grants silently reactivate after native reactivation.
        $state=self::read();
        if ($state['rules']) { $state['rules']=array();$state['context']='';update_option(self::OPTION,$state,true); }
        delete_option(self::ATTEMPTS);
    }
}
