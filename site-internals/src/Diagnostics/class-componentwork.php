<?php
/**
 * Component work definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Diagnostics;

if (!defined( 'ABSPATH' )) {
exit;
}
require_once __DIR__.'/class-componentinventory.php';
require_once __DIR__.'/class-componentaccess.php';
require_once __DIR__.'/class-corereportstore.php';

/** Explicit native plugin maintenance; never invoked by a diagnostic, Cron or frontend. */
final class ComponentWork
{
    const CATEGORIES=array('components.plugins');
    const MAX_AUDIT=20;
    const SELF='site-internals/site-internals.php';
    /**
     * Allowed.
     *
     * @param string $id Id.
     * @return bool
     */
    public static function allowed(string $id): bool
    {
        // Network-wide mutations from the main site only; preserve native authority.
        if ('components.plugins' !== $id||!ComponentAccess::allowed( $id )) {
return false;
        }
        if (is_multisite()&&(!is_super_admin()||!current_user_can( 'manage_network' )||(int) get_current_blog_id()!==(int) get_main_site_id())) {
return false;
        }
        return current_user_can( 'update_plugins' );
    }
    /**
     * Store.
     *
     * @return CoreReportStore
     */
    public static function store(): CoreReportStore
    {
global $wpdb;
return new CoreReportStore( $wpdb,false,false,false,true );}
    /**
     * Valid token.
     *
     * @param mixed $token Token.
     * @return bool
     */
    public static function valid_token($token): bool
    {
return is_string( $token )&&preg_match( '/\A[a-f0-9]{64}\z/D',$token )===1;}
    /**
     * Valid row.
     *
     * @param array $row Row.
     * @return bool
     */
    public static function valid_row(array $row): bool
    {
        $keys=array('kind','id','name','version','wp_min','php_min','tested','state','parent','format','deps','deps_known','issue','update','preference','new_version');
        if (array_keys( $row )!==$keys||'plugin' !== $row['kind']||!is_string( $row['id'] )||
            !LocalFilesystem::relative( $row['id'] )||substr( $row['id'],-4 )!=='.php'||!is_string( $row['name'] )||strlen( $row['name'] )>96||
            (substr( $row['id'],0,96 ) !== $row['name']&&!preg_match( '/\A[\p{L}\p{N} .,_()+&!:-]{1,96}\z/uD',$row['name'] ))||
            !ComponentInventory::stable( $row['version'] )||'missing_reference' === $row['state']) {
return false;
        }
        foreach (array('version','wp_min','php_min','tested','new_version') as $k) {
            if (!is_string( $row[$k] )||('' !== $row[$k]&&ComponentInventory::version( $row[$k] )!==$row[$k])) {
return false;
            }
        }
        return true;
    }
    /**
     * Prefs.
     *
     * @param string $kind Kind.
     * @return array|null
     */
    public static function prefs(string $kind): ?array
    {
        if (!in_array( $kind,array('plugin','theme'),true )) {
return null;
        }
        $p=get_site_option( 'auto_update_'.$kind.'s',array() );
        return is_array( $p )&&count( $p )<=2000&&count( array_filter( $p,'is_string' ) )===count( $p )?array_values( $p ):null;
    }
    /**
     * Cache.
     *
     * @param string $kind Kind.
     * @return array|null
     */
    public static function cache(string $kind): ?array
    {
        if (!in_array( $kind,array('plugin','theme'),true )) {
return null;
        }
        $v=get_site_transient( 'update_'.$kind.'s' );
        if (!is_object( $v )) {
return null;
        }$c=get_object_vars( $v );
        if (!is_int( $c['last_checked']??null )&&!is_numeric( $c['last_checked']??null )) {
return null;
        }
        $at=(int) $c['last_checked'];
        if ($at<=0||$at>time()+300||time()-$at>86400||!is_array( $c['checked']??null )||!is_array( $c['response']??null )||count( $c['checked'] )>2000||count( $c['response'] )>2000) {
return null;
        }
        return $c;
    }
    /**
     * Audit data.
     *
     * @param array|null $data Data.
     * @throws \RuntimeException On failure.
     * @return array
     */
    private static function audit_data(?array $data): array
    {
        if (null === $data) {
return array();
        }
        if (($data['schema']??null)!==1||!is_array( $data['rows']??null )||count( $data['rows'] )>self::MAX_AUDIT) {
throw new \RuntimeException( 'Invalid maintenance ledger' );
        }
        $rows=array();
        foreach ($data['rows'] as $r) {
            if (!is_array( $r )||array_keys( $r )!==array('at','op','kind','id','name','before','after','state')||
                !is_int( $r['at'] )||$r['at']<=0||$r['at']>time()+300||!in_array( $r['op'],array('auto','update','refresh','activate','deactivate'),true )||
                !in_array( $r['kind'],array('plugin','theme','both'),true )||!in_array( $r['state'],array('started','saved','requested','failed','restricted'),true )) {
throw new \RuntimeException( 'Invalid maintenance entry' );
            }
            foreach (array('id','name','before','after') as $k) {
if (!is_string( $r[$k] )||strlen( $r[$k] )>200||preg_match( '/[\x00-\x1f\x7f]/',$r[$k] )) {
throw new \RuntimeException( 'Invalid maintenance text' );
            }
            }
            if ($r['at']>=time()-2592000) {
$rows[]=$r;
            }
        }
        return $rows;
    }
    /**
     * Entry.
     *
     * @param string $op Op.
     * @param array  $row Row.
     * @param string $before Before.
     * @param string $after After.
     * @param string $state State.
     * @return array
     */
    private static function entry(string $op,array $row,string $before,string $after,string $state): array
    {
        return array('at'=>time(),'op'=>$op,'kind'=>$row['kind'],'id'=>substr( $row['id'],0,200 ),'name'=>substr( $row['name'],0,200 ),'before'=>$before,'after'=>$after,'state'=>$state);
    }
    /**
     * Append.
     *
     * @param CoreReportStore $store Store.
     * @param array           $entry Entry.
     */
    private static function append(CoreReportStore $store,array $entry): void
    {
        $rows=self::audit_data( $store->get( 'maintenance' ) );
$rows[]=$entry;
        $store->put( 'maintenance',array('schema'=>1,'rows'=>array_slice( $rows,-self::MAX_AUDIT )) );
    }
    /**
     * Finish.
     *
     * @param CoreReportStore $store Store.
     * @param array           $entry Entry.
     * @param string          $state State.
     * @throws \RuntimeException On failure.
     */
    private static function finish(CoreReportStore $store,array $entry,string $state): void
    {
        $rows=self::audit_data( $store->get( 'maintenance' ) );
        if (!$rows||end( $rows )!==$entry) {
throw new \RuntimeException( 'Maintenance claim lost' );
        }
        $rows[count( $rows )-1]['state']=$state;
        $store->put( 'maintenance',array('schema'=>1,'rows'=>$rows) );
    }
    /**
     * Live native plugin management. No saved diagnostic inventory or
     * package download is needed; use the same bounded maintenance ledger.
     *
     * @param string $id Id.
     * @param string $version Version.
     * @param string $op Op.
     * @param bool   $expected Expected.
     * @return string
     */
    public static function installed_plugin_action(string $id,string $version,string $op,bool $expected): string
    {
        if (is_multisite()||!ComponentAccess::allowed( 'components.plugins' )||
            !in_array( $op,array('activate','deactivate','auto'),true )||
            validate_file( $id )!==0||strlen( $id )>200||strlen( $version )>200) {
return 'restricted';
        }
        require_once ABSPATH.'wp-admin/includes/plugin.php';
        require_once ABSPATH.'wp-admin/includes/update.php';
        $store=self::store();
        return $store->exclusive(
            static function (CoreReportStore $s) use ($id,$version,$op,$expected) {
            if (is_multisite()||!ComponentAccess::allowed( 'components.plugins' )) {
            return 'restricted';
            }
            wp_clean_plugins_cache( false );
            $plugins=get_plugins();
            $plugin=$plugins[$id]??null;
            if (!is_array( $plugin )||($plugin['Version']??null)!==$version||is_wp_error( validate_plugin( $id ) )) {
            return 'restricted';
            }
            $self=in_array( $id,array(self::SELF,'wp-internals/wp-internals.php'),true );
            if ('auto' === $op) {
                $prefs=self::prefs( 'plugin' );
                if (!current_user_can( 'update_plugins' )||null === $prefs||in_array( $id,$prefs,true )!==$expected||
                    (!$expected&&($self||!wp_is_auto_update_enabled_for_type( 'plugin' )))) {
            return 'restricted';
                }
                $next=$expected?array_values( array_diff( $prefs,array($id) ) ):array_values( array_unique( array_merge( $prefs,array($id) ) ) );
                if (count( $next )>2000) {
            return 'restricted';
                }
            } else {
                $active=is_plugin_active( $id );
                if ($self||$active!==$expected||('activate' === $op)===$active||
                    !('activate' === $op?current_user_can( 'activate_plugin',$id ):current_user_can( 'deactivate_plugin',$id ))) {
            return 'restricted';
                }
                if ('activate' === $op&&is_wp_error( validate_plugin_requirements( $id ) )) {
            return 'restricted';
                }
                if (!class_exists( 'WP_Plugin_Dependencies' )) {
                    // Older core does not enforce Requires Plugins metadata.
                    // Restrict activation when declared dependencies cannot
                    // be verified by core; protect declared active dependents.
                    if ('activate' === $op) {
                        $header=get_file_data( WP_PLUGIN_DIR.'/'.$id,array('requires'=>'Requires Plugins') );
                        if (trim( (string) $header['requires'] )!=='') {
            return 'restricted';
                        }
                    } else {
                        $slug=dirname( $id )==='.'?basename( $id,'.php' ):dirname( $id );
                        foreach (array_keys( $plugins ) as $dependent) {
                            if ($dependent===$id||!is_plugin_active( $dependent )) {
            continue;
                            }
                            $header=get_file_data( WP_PLUGIN_DIR.'/'.$dependent,array('requires'=>'Requires Plugins') );
                            if (in_array( $slug,array_map( 'trim',explode( ',',(string) $header['requires'] ) ),true )) {
            return 'restricted';
                            }
                        }
                    }
                }
                if ('deactivate' === $op&&class_exists( 'WP_Plugin_Dependencies' )) {
                    // Core dependency initialization is performed only for an
                    // explicit action, never during list rendering.
                    \WP_Plugin_Dependencies::initialize();
                    if (\WP_Plugin_Dependencies::has_active_dependents( $id )) {
            return 'restricted';
                    }
                }
            }
            $row=array('kind'=>'plugin','id'=>$id,'name'=>sanitize_text_field( wp_strip_all_tags( (string) ($plugin['Name']??$id) ) ));
            $entry=self::entry( $op,$row,$expected?'enabled':'disabled',$expected?'disabled':'enabled','started' );
            self::append( $s,$entry );
            $state='failed';
            $level=ob_get_level();
            ob_start();
            try {
                if ('auto' === $op) {
                    update_site_option( 'auto_update_plugins',$next );
                    if (self::prefs( 'plugin' )===$next) {
            $state='saved';
                    }
                } elseif ('activate' === $op) {
                    // Native activation validates requirements and runs the
                    // installed plugin's own activation hooks.
                    $result=activate_plugin( $id,'',false,false );
                    if (!is_wp_error( $result )&&is_plugin_active( $id )) {
            $state='saved';
                    }
                } else {
                    deactivate_plugins( $id,false,false );
                    if (!is_plugin_active( $id )) {
            $state='saved';
                    }
                }
            } catch (\Throwable $error) {
            $state='failed';} finally {
            while (ob_get_level()>$level) {
            if (!ob_end_clean()) {
            break;
                        }}}
            self::finish( $s,$entry,$state );
            return $state;
            }
        );
    }

    /**
     * Returns closed state vocabulary. Every actual change has a prior persisted claim.
     *
     * @param string $category Category.
     * @param string $op Op.
     * @param array  $tokens Tokens.
     * @return string
     */
    public static function perform(string $category,string $op,array $tokens): string
    {
        if ('components.plugins' !== $category||!self::allowed( $category )||'refresh' !== $op||$tokens) {
return 'restricted';
        }
        $store=self::store();
        return $store->exclusive(
            static function (CoreReportStore $s) use ($category) {
            if (!self::allowed( $category )) {
            return 'restricted';
            }
            $entry=self::entry( 'refresh',array('kind'=>'plugin','id'=>'','name'=>'Native update check'),'','','started' );
            self::append( $s,$entry );
            try {
                delete_site_transient( 'update_plugins' );
            wp_update_plugins();
                $state='requested';
            } catch (\Throwable $e) {
            $state='failed';}
            self::finish( $s,$entry,$state );
            return $state;
            }
        );
    }
}
