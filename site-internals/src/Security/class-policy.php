<?php
/**
 * Policy definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Security;

if (!defined( 'ABSPATH' )) {
exit;
}

/** Local, explicitly opted-in rules. No default-mode option query. */
final class Policy
{
    const OPTION='uibms_wpi_security';
    const ATTEMPTS='uibms_wpi_security_attempts';
    const IDS=array('file_editor','xmlrpc','registration','debug','admin_https','login_url','rate','lockout','login_errors','content','plugins','themes','uploads','includes','generator','rest_users','author','discovery','hsts','frame','nosniff','referrer','directory_listing','upload_execution','sensitive_files');
    const ALIASES=array('content'=>'wp-content','plugins'=>'wp-content/plugins','themes'=>'wp-content/themes','uploads'=>'wp-content/uploads','includes'=>'wp-includes');
    const DEFAULT_PATHS=array('content'=>'si-resources','plugins'=>'si-modules','themes'=>'si-design','uploads'=>'si-media','includes'=>'si-libraries');
    const HOST=array('directory_listing','upload_execution','sensitive_files');

    /**
     * Bypass.
     *
     * @return bool
     */
    public static function bypass(): bool {
return defined( 'UIBMS_WPI_SECURITY_BYPASS' )&&UIBMS_WPI_SECURITY_BYPASS;}
    /**
     * Blank.
     *
     * @return array
     */
    public static function blank(): array {
return array('rules'=>array(),'slug'=>'private-login','context'=>'','client'=>array('mode'=>'none'),'managed'=>array(),'paths'=>self::DEFAULT_PATHS,'absolute'=>array(),'plugin_paths'=>array(),'plugin_path_drafts'=>array(),'plugin_path_format'=>'0','alias_path_staged'=>array());}
    /**
     * Context.
     *
     * @return string
     */
    public static function context(): string {
return hash( 'sha256',(string) get_option( 'home' ).'|'.(string) get_option( 'siteurl' ) );}
    /**
     * Allowed.
     *
     * @return bool
     */
    public static function allowed(): bool {
return !is_multisite()&&current_user_can( 'manage_options' )&&current_user_can( 'view_site_health_checks' );}
    /**
     * Slug.
     *
     * @param mixed $value Value.
     * @return bool
     */
    public static function slug($value): bool
    {
        return is_string( $value )&&preg_match( '/\A[a-z][a-z0-9-]{2,62}\z/D',$value )===1&&!preg_match( '/\A(?:wp-|(?:xmlrpc|index|feed|author|category|tag|search|robots|sitemap|admin|api|login)(?:-|$))/D',$value );
    }
    /**
     * Normalize.
     *
     * @param mixed $raw Raw.
     * @return array
     */
    public static function normalize($raw): array
    {
        if (!is_array( $raw )||!is_array( $raw['rules']??null )||!self::slug( $raw['slug']??null )||!is_string( $raw['context']??null )) {
return self::blank();
        }
        $rules=array();
        foreach ($raw['rules'] as $id=>$value) {
            if (!in_array( $id,self::IDS,true )||'1' !== $value) {
return self::blank();
            }
            $rules[$id]='1';
        }
        ksort( $rules,SORT_STRING );
        $client=$raw['client']??array('mode'=>'none');
        if (is_array( $client )&&($client['mode']??'none')!=='none') {
            require_once __DIR__.'/class-clientaddress.php';
            if (!ClientAddress::valid( $client )) {
$client=array('mode'=>'none');
            }
        } else {
$client=array('mode'=>'none');
        }
        $managed=$raw['managed']??array();
        if (!is_array( $managed )||count( $managed )>8) {
$managed=array();
        }
        foreach ($managed as $id) {
if (!is_string( $id )||!in_array( $id,array_merge( array_keys( self::ALIASES ),self::HOST ),true )) {
$managed=array();
break;}
        }
        $managed=array_values(
            array_unique(
                array_filter(
                    $managed,
                    static function ($id) use ($rules) {
                    return is_string( $id )&&isset( $rules[$id] );
                    } 
                ) 
            ) 
        );
        sort( $managed,SORT_STRING );
        // Preserve the exact old v0.0.87 marker: previously enabled mappings
        // used the five defaults and relative substitutions. New activations
        // explicitly record absolute-path syntax; never silently rewrite a host.
        $paths=self::DEFAULT_PATHS;
        if (is_array( $raw['paths']??null )) {
foreach (self::DEFAULT_PATHS as $id=>$default) {
            if (self::slug( $raw['paths'][$id]??null )) {
$paths[$id]=$raw['paths'][$id];
            }
        }
        }
        $absolute=array();
        if (is_array( $raw['absolute']??null )) {
foreach ($raw['absolute'] as $id) {
            if (is_string( $id )&&isset( self::ALIASES[$id] )&&in_array( $id,$managed,true )) {
$absolute[]=$id;
            }
        }
        }
        $absolute=array_values( array_unique( $absolute ) );
sort( $absolute,SORT_STRING );
        $plugin_paths=array();
        $raw_paths=$raw['plugin_paths']??array();
        if (is_array( $raw_paths )&&count( $raw_paths )<=32) {
foreach ($raw_paths as $folder=>$entry) {
            if (!is_array( $entry )||'' === $folder||self::plugin_folder( $entry['file']??'' )!==$folder||!self::slug( $entry['path']??null )||in_array( $entry['path'],$paths,true )||$entry['path']===$raw['slug']||in_array( $entry['path'],array_column( $plugin_paths,'path' ),true )) {
$plugin_paths=array();
break;}
            $plugin_paths[$folder]=array('file'=>$entry['file'],'path'=>$entry['path']);
        }
        }
        ksort( $plugin_paths,SORT_STRING );
        // Inactive preferences are never runtime aliases. Legacy .98 markers
        // omitted drafts and names; preserve their exact form until an explicit change.
        $drafts=array();
$raw_drafts=$raw['plugin_path_drafts']??array();
        if (is_array( $raw_drafts )&&count( $raw_drafts )<=32) {
foreach ($raw_drafts as $folder=>$entry) {
            if (count( $plugin_paths )+count( $drafts )>=32) {
break;
            }
            if (isset( $plugin_paths[$folder] )||!is_array( $entry )||'' === $folder||
                self::plugin_folder( $entry['file']??'' )!==$folder||!self::slug( $entry['path']??null )) {
continue;
            }
            $drafts[$folder]=array('file'=>$entry['file'],'path'=>$entry['path']);
        }
        }
        ksort( $drafts,SORT_STRING );
        // Only explicitly prepared global paths own commented sections. Legacy
        // markers keep their exact bytes until an authorized global path change.
        $staged=array();
        if (is_array( $raw['alias_path_staged']??null )) {
foreach ($raw['alias_path_staged'] as $id) {
            if (is_string( $id )&&isset( self::ALIASES[$id] )) {
$staged[]=$id;
            }
        }
        }
        $staged=array_values( array_unique( $staged ) );
sort( $staged,SORT_STRING );
        return array('rules'=>$rules,'slug'=>$raw['slug'],'context'=>$raw['context'],'client'=>$client,'managed'=>$managed,'paths'=>$paths,'absolute'=>$absolute,'plugin_paths'=>$plugin_paths,'plugin_path_drafts'=>$drafts,'plugin_path_format'=>($raw['plugin_path_format']??null)==='1'?'1':'0','alias_path_staged'=>$staged);
    }
    /**
     * Whether this exact state owns a server marker, including staged comments.
     *
     * @param array $state State.
     * @return bool
     */
    public static function has_server_block(array $state): bool
    {
        return (bool) ($state['managed']||$state['plugin_paths']||!empty( $state['alias_path_staged'] )||(($state['plugin_path_format']??'0')==='1'&&!empty( $state['plugin_path_drafts'] )));
    }
    /**
     * Read.
     *
     * @return array
     */
    public static function read(): array {
return self::normalize( get_option( self::OPTION,array() ) );}
    /**
     * Administrative state must reflect the same storage read as mutation, not a stale persistent cache.
     *
     * @return array
     */
    public static function confirmed(): array
    {
        global $wpdb;
        $previous=$wpdb->suppress_errors( true );
        try {
$raw=self::fresh( self::OPTION );
return is_array( $raw ) ? self::normalize( $raw ) : ( '' !== $wpdb->last_error ? self::read() : self::blank() );} finally {
$wpdb->suppress_errors( $previous );}
    }
    /**
     * Revision.
     *
     * @param array $state State.
     * @return string
     */
    public static function revision(array $state): string {
        // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- Preserve the existing exact revision digest used by the autosave concurrency contract.
return hash( 'sha256',serialize( $state ) );}
    /**
     * Valid.
     *
     * @param array $state State.
     * @return bool
     */
    public static function valid(array $state): bool {
return !is_multisite()&&!self::bypass()&&hash_equals( self::context(),$state['context'] );}
    /**
     * Direct peer.
     *
     * @param array|null $state State.
     * @return bool
     */
    public static function direct_peer(?array $state=null): bool
    {
        $state=$state??self::read();
        require_once __DIR__.'/class-clientaddress.php';
        return ClientAddress::ready( $state['client'] );
    }
    /**
     * Https.
     *
     * @return bool
     */
    public static function https(): bool
    {
        return is_ssl()&&strpos( (string) get_option( 'home' ),'https://' )===0&&strpos( (string) get_option( 'siteurl' ),'https://' )===0;
    }
    /**
     * Root layout.
     *
     * @return bool
     */
    public static function root_layout(): bool
    {
        $home=rtrim( (string) get_option( 'home' ),'/' );
$site=rtrim( (string) get_option( 'siteurl' ),'/' );
        return $home===$site&&wp_parse_url( $home,PHP_URL_PATH )===null&&!is_multisite();
    }
    /**
     * Aliases.
     *
     * @param array|null $state State.
     * @return array
     */
    public static function aliases(?array $state=null): array
    {
        $state=$state??self::read();
        // Keep frontend requests entirely free of filesystem inspection or HTTP.
        // Verification is performed when an administrator enables a mapping.
        return self::root_layout()&&self::valid( $state )?array_intersect_key( $state['paths'],array_flip( $state['managed'] ) ):array();
    }
    /**
     * Host controls.
     *
     * @return array
     */
    public static function host_controls(): array
    {
        $state=self::read();
        if (!self::valid( $state )||!$state['managed']) {
return array();
        }
        require_once __DIR__.'/class-serverrules.php';
        return ServerRules::matches( $state,false )?array_values( array_intersect( self::HOST,$state['managed'] ) ):array();
    }
    /**
     * Login eligible.
     *
     * @param string     $slug Slug.
     * @param array|null $state State.
     * @return bool
     */
    public static function login_eligible(string $slug,?array $state=null): bool
    {
        $state=$state??self::read();
        if (!self::slug( $slug )||!self::root_layout()||!self::https()||!get_option( 'permalink_structure' )||in_array( $slug,$state['paths'],true )||in_array( $slug,array_column( $state['plugin_paths'],'path' ),true )) {
return false;
        }
        // A known route owner or reserved physical root path cannot be replaced.
        foreach ((array) get_option( 'active_plugins',array() ) as $plugin) {
if (strpos( (string) $plugin,'wps-hide-login/' )===0) {
return false;
        }
        }
        if (file_exists( ABSPATH.$slug )||file_exists( ABSPATH.$slug.'.php' )) {
return false;
        }
        if (get_page_by_path( $slug,OBJECT,array_values( get_post_types( array('public'=>true) ) ) )) {
return false;
        }
        return !url_to_postid( home_url( '/'.$slug.'/' ) );
    }
    /**
     * Editable, unique top-level slugs. Native public routes always win.
     *
     * @param string $id Id.
     * @param string $slug Slug.
     * @param array  $state State.
     * @return bool
     */
    public static function path_eligible(string $id,string $slug,array $state): bool
    {
        if (!isset( self::ALIASES[$id] )||!self::slug( $slug )||$slug===$state['slug']) {
return false;
        }
        foreach ($state['paths'] as $other=>$path) {
if ($other!==$id&&$slug===$path) {
return false;
        }
        }
        if (in_array( $slug,array_column( $state['plugin_paths'],'path' ),true )) {
return false;
        }
        return self::route_eligible( $slug );
    }
    /**
     * Plugin folder.
     *
     * @param mixed $file File.
     * @return string
     */
    public static function plugin_folder($file): string
    {
        return is_string( $file )&&preg_match( '~\A([A-Za-z0-9_-]{1,80})/[A-Za-z0-9_.-]+\.php\z~D',$file,$match )?$match[1]:'';
    }
    /**
     * Plugin path eligible.
     *
     * @param string $folder Folder.
     * @param string $slug Slug.
     * @param array  $state State.
     * @return bool
     */
    public static function plugin_path_eligible(string $folder,string $slug,array $state): bool
    {
        if ('' === $folder||!self::slug( $slug )||$slug===$state['slug']||in_array( $slug,$state['paths'],true )) {
return false;
        }
        foreach ($state['plugin_paths'] as $other=>$entry) {
if ($other!==$folder&&$slug===$entry['path']) {
return false;
        }
        }
        return self::route_eligible( $slug );
    }
    /**
     * Route eligible.
     *
     * @param string $slug Slug.
     * @return bool
     */
    private static function route_eligible(string $slug): bool
    {
        if (file_exists( ABSPATH.$slug )||is_link( ABSPATH.$slug )||file_exists( ABSPATH.$slug.'.php' )) {
return false;
        }
        // Reserve public rewrite bases even if they contain no posts yet.
        foreach (array_merge( array_values( get_post_types( array('public'=>true),'objects' ) ),array_values( get_taxonomies( array('public'=>true),'objects' ) ) ) as $type) {
            $rewrite=$type->rewrite??false;
            if (is_array( $rewrite )&&isset( $rewrite['slug'] )&&is_string( $rewrite['slug'] )&&strtolower( explode( '/',trim( $rewrite['slug'],'/' ) )[0] ) === $slug) {
return false;
            }
        }
        if (get_page_by_path( $slug,OBJECT,array_values( get_post_types( array('public'=>true) ) ) )) {
return false;
        }
        return !url_to_postid( home_url( '/'.$slug.'/' ) );
    }
    /**
     * Proof.
     *
     * @param string $slug Slug.
     * @return string
     */
    public static function proof(string $slug): string {
return hash( 'sha256',self::context().'|'.$slug );}
    /**
     * Proof key.
     *
     * @return string
     */
    public static function proof_key(): string {
return 'uibms_wpi_login_proof_'.get_current_user_id();}
    /**
     * Has proof.
     *
     * @param string $slug Slug.
     * @return bool
     */
    public static function has_proof(string $slug): bool
    {
        $proof=get_transient( self::proof_key() );
        return is_string( $proof )&&hash_equals( self::proof( $slug ),$proof );
    }
    /**
     * Available.
     *
     * @param string $id Id.
     * @param array  $state State.
     * @return bool
     */
    public static function available(string $id,array $state): bool
    {
        if (self::bypass()) {
return false;
        }
        if ('admin_https' === $id||'hsts' === $id) {
return self::https();
        }
        if ('rate' === $id||'lockout' === $id) {
            require_once __DIR__.'/class-clientaddress.php';
            return ClientAddress::address( $state['client'] )!==null;
        }
        if (isset( self::ALIASES[$id] )||in_array( $id,self::HOST,true )) {
            require_once __DIR__.'/class-serverrules.php';
            return ServerRules::supports( $id,$state );
        }
        if ('login_url' === $id) {
return self::login_eligible( $state['slug'],$state )&&self::has_proof( $state['slug'] );
        }
        return in_array( $id,self::IDS,true );
    }
    /**
     * Serialize our settings and the small login counter independently.
     * A nonblocking per-site native advisory lock fails safely on restricted hosts.
     *
     * @param string   $kind Kind.
     * @param callable $work Work.
     * @return mixed
     */
    public static function locked(string $kind,callable $work)
    {
        global $wpdb;
        if (is_multisite()||file_exists( WP_CONTENT_DIR.'/db.php' )) {
return null;
        }
        $name='wpi_security_'.substr( hash( 'sha256',DB_NAME.'|'.$wpdb->prefix.'|'.$kind ),0,40 );
        $previous=$wpdb->suppress_errors( true );
        $held=false;
        try {
            // Fixed SQL, prepared lock name scoped to this site.
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Connection-scoped nonblocking advisory lock; cached results would not acquire the lock.
            $held=(string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s,0)',$name ) )==='1';
            if (!$held) {
return null;
            }
            return $work();
        } catch (\Throwable $error) {
return null;} finally {
            try {
                if ($held) {
                    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Release the advisory lock on this same connection, never from cache.
                    $wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)',$name ) );
                }
            } finally {
                $wpdb->suppress_errors( $previous );
            }
        }
    }
    /**
     * Fresh single-row native option read under our lock. Avoid stale
     * request-local autoload values during a concurrent admin write.
     *
     * @param string $key Key.
     * @return mixed
     */
    public static function fresh(string $key)
    {
        global $wpdb;
        if (!in_array( $key,array(self::OPTION,self::ATTEMPTS),true )) {
return null;
        }
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Fresh exact single-row read of one of two allowlisted plugin-owned options under the advisory lock; cached values caused stale autosave confirmation.
        $raw=$wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name=%s LIMIT 1",$key ) );
        if ('' !== $wpdb->last_error) {
return null;
        }
        if ( null === $raw ) {
            return array();
        }
        // Both allowlisted options are arrays owned by this plugin. Do not
        // instantiate classes while confirming the raw database value.
        if ( ! is_string( $raw ) || 0 !== strpos( $raw, 'a:' ) ) {
            return null;
        }
        try {
            // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize -- WordPress option format, but object hydration must remain disabled for this exact raw read.
            $value = @unserialize( $raw, array( 'allowed_classes' => false, 'max_depth' => 16 ) );
            if ( ! is_array( $value ) || ! self::primitive_option( $value, 0 ) ) {
                return null;
            }
            // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- Verify the exact canonical WordPress array representation; reject trailing or duplicate entries.
            return serialize( $value ) === $raw ? $value : null;
        } catch ( \Throwable $error ) {
            return null;
        }
    }

    /**
     * Validate the plugin-owned option's scalar/array shape, including cycles.
     *
     * @param array $value Stored array.
     * @param int   $depth Current nesting depth.
     * @return bool
     */
    private static function primitive_option( array $value, int $depth ): bool {
        if ( $depth >= 16 ) {
            return false;
        }
        foreach ( $value as $item ) {
            if ( is_array( $item ) ) {
                if ( ! self::primitive_option( $item, $depth + 1 ) ) {
                    return false;
                }
            } elseif ( null !== $item && ! is_scalar( $item ) ) {
                return false;
            }
        }
        return true;
    }
    /**
     * Write.
     *
     * @param string $key Key.
     * @param array  $value Value.
     * @param bool   $autoload Autoload.
     * @return bool
     */
    public static function write(string $key,array $value,bool $autoload): bool
    {
        if (!in_array( $key,array(self::OPTION,self::ATTEMPTS),true )) {
return false;
        }
        wp_cache_delete( $key,'options' );
wp_cache_delete( 'notoptions','options' );
        if ($autoload) {
wp_cache_delete( 'alloptions','options' );
        }
        update_option( $key,$value,$autoload );
        $confirmed=self::fresh( $key )===$value;
        // Force subsequent requests to read the confirmed native value rather
        // than a persistent cache entry left by a concurrent option load.
        wp_cache_delete( $key,'options' );
wp_cache_delete( 'notoptions','options' );
        if ($autoload) {
wp_cache_delete( 'alloptions','options' );
        }
        return $confirmed;
    }
    /**
     * Mutate.
     *
     * @param string $revision Revision.
     * @param string $operation Operation.
     * @param string $id Id.
     * @param string $enabled Enabled.
     * @param string $slug Slug.
     * @return string
     */
    public static function mutate(string $revision,string $operation,string $id,string $enabled,string $slug): string
    {
        $result=self::locked(
            'settings',
            static function () use ($revision,$operation,$id,$enabled,$slug) {
            $raw=self::fresh( self::OPTION );
            if (!is_array( $raw )) {
            return 'unconfirmed';
                        }
            $old=self::normalize( $raw );
            $next=$old;
            if (!hash_equals( self::revision( $old ),$revision )) {
            return 'stale';
            }
            $server_change=false;
            $enable=false;
            if ('restore' === $operation) {
                $next=self::blank();
            $server_change=self::has_server_block( $old );
            } elseif ('client' === $operation) {
                require_once __DIR__.'/class-clientaddress.php';
                if (self::bypass()||!self::https()||(($old['rules']||$old['plugin_paths'])&&!self::valid( $old ))) {
            return 'review';
                }
                $client=ClientAddress::configure( $slug );
                if (null === $client) {
            return 'verification_failed';
                }
                if ('none' !== $slug&&ClientAddress::address( $client )===null) {
            return 'review';
                }
                $next['client']=$client;
                if ('none' === $slug) {
            unset( $next['rules']['rate'],$next['rules']['lockout'] );} elseif ($old['client']['mode']!==$slug) {
            unset( $next['rules']['rate'],$next['rules']['lockout'] );}
                if (!$old['rules']&&!$old['plugin_paths']) {
            $next['context']=self::context();
                }
            } elseif ('slug' === $operation) {
                if (isset( $old['rules']['login_url'] )||!self::login_eligible( $slug,$old )) {
            return 'review';
                }
                $next['slug']=$slug;
                if (!$old['rules']&&!$old['plugin_paths']) {
            $next['context']=self::context();
                }
            } elseif ('alias_path' === $operation&&isset( self::ALIASES[$id] )) {
                if (self::bypass()||isset( $old['rules'][$id] )||!self::path_eligible( $id,$slug,$old )) {
            return 'path_conflict';
                }
                if (($old['rules']||$old['plugin_paths'])&&!self::valid( $old )) {
            return 'review';
                }
                $next['paths'][$id]=$slug;
                $next=self::stage_alias( $next,$id );
                require_once __DIR__.'/class-serverrules.php';
                $status=ServerRules::status( $id,$next );
                if ('available' !== $status) {
            return $status;
                }
                $server_change=true;
            } elseif ('toggle' === $operation&&in_array( $id,self::IDS,true )&&in_array( $enabled,array('0','1'),true )) {
                $server=isset( self::ALIASES[$id] )||in_array( $id,self::HOST,true );
                if ('1' === $enabled) {
                    if (($old['rules']||$old['plugin_paths'])&&!self::valid( $old )) {
            return 'review';
                    }
                    if ((!isset( $old['rules'][$id] )||($server&&!in_array( $id,$old['managed'],true )))&&!self::available( $id,$old )) {
                        if ($server) {
            require_once __DIR__.'/class-serverrules.php';
            $status=ServerRules::status( $id,$old );
            return 'available' === $status?'review':$status;}
                        return 'review';
                    }
                    // Old saved preferences may not yet have a prepared rule. Stage
                    // before activation, so a failed route check keeps the draft.
                    if (isset( self::ALIASES[$id] )&&!in_array( $id,$old['managed'],true )&&(!in_array( $id,$old['alias_path_staged'],true )||!ServerRules::present( $old ))) {
                        $prepared=self::stage_alias( $old,$id );
                        $staged=self::commit_server_state( $old,$prepared,$id,false );
                        if ('saved' !== $staged) {
            return $staged;
                        }
                        $old=$prepared;
            $next=$prepared;
                    }
                    if ( 'rate' === $id || 'lockout' === $id ) {
                        require_once __DIR__ . '/class-logincounter.php';
                        if ( ! LoginCounter::provision() ) {
                            return 'login_storage';
                        }
                    }
                    $next['rules'][$id]='1';
            $next['context']=self::context();
                    if ($server&&!in_array( $id,$old['managed'],true )) {
            $next['managed'][]=$id;
            if (isset( self::ALIASES[$id] )) {
            $next['absolute'][]=$id;
                                }$server_change=true;
            $enable=true;}
                } else {
                    unset( $next['rules'][$id] );
                    if ($server&&in_array( $id,$old['managed'],true )) {
                        $next['managed']=array_values( array_diff( $old['managed'],array($id) ) );
                        $next['absolute']=array_values( array_diff( $old['absolute'],array($id) ) );
                        if (isset( self::ALIASES[$id] )) {
            $next=self::stage_alias( $next,$id );
                        }
                        $server_change=true;
                    }
                }
            } else {
            return 'invalid';
            }
            ksort( $next['rules'],SORT_STRING );
            sort( $next['managed'],SORT_STRING );
            sort( $next['absolute'],SORT_STRING );
            if ($old===$next&&!$server_change) {
            return 'saved';
            }
            if ($server_change) {
                require_once __DIR__.'/class-serverrules.php';
                $changed=ServerRules::change( $old,$next,$id,$enable );
                if ('saved' !== $changed) {
            return $changed;
                }
            }
            $written=false;
            try {
            $written=self::write( self::OPTION,$next,true );
            } catch ( \Throwable $error ) {
            /* Non-fatal fallback; keep caller resilient. */ unset( $error ); }
            if ($written) {
                if ($server_change) {
            ServerRules::commit();
                }
                return 'saved';
            }
            if ($server_change) {
                $restored=ServerRules::rollback();
                $option_restored=self::write( self::OPTION,$old,true );
                return $restored&&$option_restored?'unconfirmed':'recovery';
            }
            return 'unconfirmed';
            }
        );
        return is_string( $result )?$result:'busy';
    }
    /**
     * Stage alias.
     *
     * @param array  $state State.
     * @param string $id Id.
     * @return array
     */
    private static function stage_alias(array $state,string $id): array
    {
        $state['alias_path_staged']=array_values( array_unique( array_merge( $state['alias_path_staged'],array($id) ) ) );
        sort( $state['alias_path_staged'],SORT_STRING );
        return $state;
    }
    /**
     * Commit the exact candidate marker and its option together, using the
     * existing serialized transaction and rollback. Staging never probes.
     *
     * @param array  $old Old.
     * @param array  $next Next.
     * @param string $id Id.
     * @param bool   $enable Enable.
     * @return string
     */
    private static function commit_server_state(array $old,array $next,string $id,bool $enable): string
    {
        $changed=ServerRules::change( $old,$next,$id,$enable );
        if ('saved' !== $changed) {
return $changed;
        }
        $written=false;
        try {
$written=self::write( self::OPTION,$next,true );
} catch ( \Throwable $error ) {
/* Non-fatal fallback; keep caller resilient. */ unset( $error ); }
        if ($written) {
ServerRules::commit();
return 'saved';}
        $restored=ServerRules::rollback();
        $option_restored=self::write( self::OPTION,$old,true );
        return $restored&&$option_restored?'unconfirmed':'recovery';
    }
    /**
     * Stage an inactive path separately from enabling its server mapping.
     *
     * @param string $revision Revision.
     * @param string $file File.
     * @param string $version Version.
     * @param string $operation Operation.
     * @param string $slug Slug.
     * @param string $enabled Enabled.
     * @return string
     */
    public static function mutate_plugin_path(string $revision,string $file,string $version,string $operation,string $slug,string $enabled): string
    {
        if (!self::allowed()||self::bypass()||!current_user_can( 'activate_plugins' )) {
return 'restricted';
        }
        $result=self::locked(
            'settings',
            static function () use ($revision,$file,$version,$operation,$slug,$enabled) {
            $raw=self::fresh( self::OPTION );
            if (!is_array( $raw )) {
            return 'unconfirmed';
                        }
            $old=self::normalize( $raw );
            $next=$old;
            if (!hash_equals( self::revision( $old ),$revision )) {
            return 'stale';
            }
            $folder=self::plugin_folder( $file );
            if ('' === $folder) {
            return 'restricted';
                        }
            require_once ABSPATH.'wp-admin/includes/plugin.php';
            $plugins=get_plugins();
            if (($plugins[$file]['Version']??null)!==$version) {
            return 'stale';
            }
            $entry=$old['plugin_paths'][$folder]??null;
            $draft=$old['plugin_path_drafts'][$folder]??null;
            if (($entry&&$entry['file']!==$file)||($draft&&$draft['file']!==$file)) {
            return 'restricted';
            }
            $enable=false;
            require_once __DIR__.'/class-serverrules.php';
            if ('path' === $operation) {
                if ($entry||(($old['rules']||$old['plugin_paths'])&&!self::valid( $old ))) {
            return 'review';
                }
                // Clearing a disabled field removes its inert section; saving
                // writes only commented directives, not an active route.
                if ('' === $slug) {
            unset( $next['plugin_path_drafts'][$folder] );
                } else {
                    if (!self::plugin_path_eligible( $folder,$slug,$old )) {
            return 'path_conflict';
                    }
                    if (!$draft&&count( $old['plugin_paths'] )+count( $old['plugin_path_drafts'] )>=32) {
            return 'restricted';
                    }
                    if (!ServerRules::plugin_source( $file,$plugins )) {
            return 'asset_layout';
                    }
                    $next['plugin_path_drafts'][$folder]=array('file'=>$file,'path'=>$slug);
                }
            } elseif ('toggle' === $operation&&'1' === $enabled) {
                if ($entry) {
            return 'saved';
                }
                if (!$draft) {
            return 'path_required';
                }
                if (($old['rules']||$old['plugin_paths'])&&!self::valid( $old )) {
            return 'review';
                }
                if (!self::plugin_path_eligible( $folder,$draft['path'],$old )) {
            return 'path_conflict';
                }
                if (!ServerRules::plugin_source( $file,$plugins )) {
            return 'asset_layout';
                }
                // A preference saved on .98 has no staged block. Prepare it
                // first under the same lock; on activation failure the new
                // commented section remains, without changing active routes.
                if ('1' !== $old['plugin_path_format']||!ServerRules::present( $old )) {
                    $prepared=$old;
            $prepared['plugin_path_format']='1';
                    $staged=self::commit_server_state( $old,$prepared,'plugin:'.$folder,false );
                    if ('saved' !== $staged) {
            return $staged;
                    }
                    $old=$prepared;
            $next=$prepared;
                }
                $next['plugin_paths'][$folder]=$draft;
                unset( $next['plugin_path_drafts'][$folder] );
                $next['context']=self::context();
            $enable=true;
            } elseif ('toggle' === $operation&&'0' === $enabled) {
                if (!$entry) {
            return 'saved';
                }
                $next['plugin_path_drafts'][$folder]=$entry;
                unset( $next['plugin_paths'][$folder] );
            } else {
            return 'invalid';
            }
            ksort( $next['plugin_paths'],SORT_STRING );
            ksort( $next['plugin_path_drafts'],SORT_STRING );
            $next['plugin_path_format']=($next['plugin_paths']||$next['plugin_path_drafts'])?'1':'0';
            // Even a previously saved preference is only confirmed if its
            // exact managed marker can be read back. No HTTP on staging.
            if ($next===$old&&!self::has_server_block( $next )) {
            return 'saved';
            }
            return self::commit_server_state( $old,$next,'plugin:'.$folder,$enable );
            }
        );
        return is_string( $result )?$result:'busy';
    }
    /**
     * Effective.
     *
     * @param array  $state State.
     * @param string $id Id.
     * @return bool
     */
    public static function effective(array $state,string $id): bool
    {
        if (!self::valid( $state )||!isset( $state['rules'][$id] )) {
return false;
        }
        if ('rate' === $id||'lockout' === $id) {
            require_once __DIR__ . '/class-logincounter.php';
            return LoginCounter::available() && self::available( $id, $state );
        }
        if (isset( self::ALIASES[$id] )||in_array( $id,self::HOST,true )) {
return in_array( $id,$state['managed'],true );
        }
        if ('login_url' === $id) {
return self::root_layout()&&strpos( (string) get_option( 'home' ),'https://' )===0&&strpos( (string) get_option( 'siteurl' ),'https://' )===0;
        }
        if ('admin_https' === $id||'hsts' === $id) {
return strpos( (string) get_option( 'home' ),'https://' )===0&&strpos( (string) get_option( 'siteurl' ),'https://' )===0;
        }
        return true;
    }
    /**
     * Lifecycle.
     */
    public static function lifecycle(): void
    {
        if (is_multisite()) {
return;
        }
        // No retained grants silently reactivate after native reactivation.
        $state=self::read();
        if (self::has_server_block( $state )) {
            require_once __DIR__.'/class-serverrules.php';
            if (!ServerRules::deactivate( $state )) {
                // Preserve ownership information for an explicit later restore.
                $state['rules']=array_intersect_key( $state['rules'],array_flip( $state['managed'] ) );
                $state['context']='';
$state['client']=array('mode'=>'none');
                update_option( self::OPTION,$state,true );
delete_option( self::ATTEMPTS );
return;
            }
        }
        if ($state['rules']||$state['plugin_paths']||$state['plugin_path_drafts']||'none' !== $state['client']['mode']||self::DEFAULT_PATHS !== $state['paths']||$state['alias_path_staged']) {
update_option( self::OPTION,self::blank(),true );
        }
        delete_option( self::ATTEMPTS );
    }
}
