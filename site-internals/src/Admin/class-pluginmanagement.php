<?php
/**
 * Plugin management definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

if (!defined( 'ABSPATH' )) {
exit;
}
require_once dirname( __DIR__ ).'/Support/class-requestinput.php';
require_once dirname( __DIR__ ).'/Diagnostics/class-componentwork.php';
require_once dirname( __DIR__ ).'/Diagnostics/class-componentaccess.php';
require_once dirname( __DIR__ ).'/Diagnostics/class-componentadvisory.php';
require_once __DIR__.'/class-pluginadvisoryview.php';
require_once __DIR__.'/class-plugininspectionview.php';
require_once __DIR__.'/class-monitoringpreferences.php';
use UIBMS\WPInternals\Support\RequestInput;
use UIBMS\WPInternals\Diagnostics\ComponentWork as Work;
use UIBMS\WPInternals\Diagnostics\ComponentAccess;
use UIBMS\WPInternals\Diagnostics\ComponentAdvisory;
use UIBMS\WPInternals\Security\Policy;
use UIBMS\WPInternals\Security\ServerRules;
require_once dirname( __DIR__ ).'/Security/class-serverrules.php';

/** Live installed-plugin metadata and explicit native maintenance only.
 * Plugin Inspector is an explicit isolated static inspection, never a maintenance action. */
final class PluginManagement
{
    /**
     * Url.
     *
     * @param array $args Args.
     * @return string
     */
    private static function url(array $args=array()): string
    {
        return add_query_arg( array('page'=>'wp-internals','wpi_view'=>'plugins')+$args,admin_url( 'admin.php' ) );
    }
    /**
     * Key.
     *
     * @param string $file File.
     * @return string
     */
    private static function key(string $file): string {
return hash( 'sha256',$file );}
    /**
     * Nonce.
     *
     * @param string $file File.
     * @param string $version Version.
     * @param string $op Op.
     * @param string $before Before.
     * @return string
     */
    private static function nonce(string $file,string $version,string $op,string $before): string
    {
return 'wpi_plugin_manage_'.hash( 'sha256',$file."\n".$version."\n".$op."\n".$before );}
    /**
     * Value.
     *
     * @param mixed $value Value.
     * @return string
     */
    private static function value($value): string
    {
return is_string( $value )?wp_strip_all_tags( $value ):'';}
    /**
     * Self plugin.
     *
     * @param string $file File.
     * @return bool
     */
    private static function self_plugin(string $file): bool
    {
return in_array( $file,array(Work::SELF,'wp-internals/wp-internals.php'),true );}
    /**
     * Page.
     *
     * @param mixed $value Value.
     * @return int
     */
    private static function page($value): int
    {
return is_string( $value )&&preg_match( '/\A[1-9][0-9]{0,5}\z/D',$value )?(int) $value:1;}
    /**
     * Keep operation feedback visible when a saved page size or inventory changes.
     *
     * @param array  $plugins Plugins.
     * @param int    $size Size.
     * @param int    $requested Requested.
     * @param string $target Target.
     * @return array
     */
    private static function page_window(array $plugins,int $size,int $requested,string $target=''): array
    {
        $pages=max( 1,(int) ceil( count( $plugins )/$size ) );
        $page=min( $pages,max( 1,$requested ) );
        if (preg_match( '/\A[a-f0-9]{64}\z/D',$target )) {
            $index=0;
            foreach (array_keys( $plugins ) as $file) {
                if (self::key( $file )===$target) {
$page=intdiv( $index,$size )+1;
break;}
                ++$index;
            }
        }
        return array('page'=>$page,'pages'=>$pages,'plugins'=>array_slice( $plugins,($page-1)*$size,$size,true ));
    }
    /**
     * Installed.
     *
     * @return array
     */
    private static function installed(): array
    {
        require_once ABSPATH.'wp-admin/includes/plugin.php';
        $plugins=get_plugins();
        uasort(
            $plugins,
            static function ($a,$b) {
            return strnatcasecmp( (string) ($a['Name']??''),(string) ($b['Name']??'') );
            } 
        );
        return $plugins;
    }
    /**
     * Url value.
     *
     * @param mixed $value Value.
     * @return string
     */
    private static function url_value($value): string
    {
        if (!is_string( $value )||strlen( $value )>2048) {
return '';
        }
        $url=wp_parse_url( $value );
        return is_array( $url )&&in_array( $url['scheme']??'',array('http','https'),true )&&!empty( $url['host'] )&&!isset( $url['user'] )&&!isset( $url['pass'] )?$value:'';
    }
    /**
     * Cached record.
     *
     * @param mixed  $cache Cache.
     * @param string $file File.
     * @param string $version Version.
     * @return array
     */
    private static function cached_record($cache,string $file,string $version): array
    {
        if ('' === $version||!is_object( $cache )||!is_array( $cache->checked??null )||($cache->checked[$file]??null)!==$version) {
return array();
        }
        foreach (array('response','no_update') as $type) {
            $records=$cache->$type??null;
            $record=is_array( $records )?($records[$file]??null):null;
            if (is_object( $record )) {
$record=get_object_vars( $record );
            }
            if (is_array( $record )&&($record['plugin']??$file)===$file) {
return $record;
            }
        }
        return array();
    }
    /**
     * Directory.
     *
     * @param array $data Data.
     * @param array $record Record.
     * @return string
     */
    private static function directory(array $data,array $record): string
    {
        // Do not infer a directory identity simply from a local folder name.
        $id=$record['id']??'';
        if (is_string( $id )&&preg_match( '~\A(?:https?://)?(?:wordpress\.org|w\.org)/plugins/([a-z0-9-]+)/?\z~D',$id,$match )) {
return $match[1];
        }
        $header=$data['PluginURI']??'';
        if (is_string( $header )&&preg_match( '~\Ahttps?://wordpress\.org/plugins/([a-z0-9-]+)/?\z~D',$header,$match )) {
return $match[1];
        }
        return '';
    }
    /**
     * Logo.
     *
     * @param string $slug Slug.
     * @param array  $record Record.
     * @return string
     */
    private static function logo(string $slug,array $record): string
    {
        // Native cached WordPress.org artwork only, including official SVG
        // rendered as an image (never inline executable markup).
        $icons=$record['icons']??null;
        if (is_object( $icons )) {
$icons=get_object_vars( $icons );
        }
        if ('' === $slug||!is_array( $icons )) {
return '';
        }
        foreach (array('svg','2x','1x','default') as $key) {
            $url=$icons[$key]??'';
            if (is_string( $url )&&strlen( $url )<=2048&&preg_match( '~\Ahttps://ps\.w\.org/'.preg_quote( $slug,'~' ).'/assets/icon(?:-[a-zA-Z0-9_.-]+)?\.(?:svg|png|jpe?g|webp)(?:\?[a-zA-Z0-9=&._%-]+)?\z~D',$url )) {
return $url;
            }
        }
        return '';
    }
    /**
     * Form fields.
     *
     * @param string $file File.
     * @param string $version Version.
     * @param string $op Op.
     * @param string $before Before.
     * @param int    $page Page.
     */
    private static function form_fields(string $file,string $version,string $op,string $before,int $page): void
    {
        $fields=array('action'=>'wpi_plugin_manage','wpi_plugin_file'=>$file,'wpi_plugin_version'=>$version,'wpi_plugin_operation'=>$op,'wpi_plugin_before'=>$before,'wpi_plugin_page'=>(string) $page);
        foreach ($fields as $name=>$value) {
            ?><input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>">
            <?php
        }
        wp_nonce_field( self::nonce( $file,$version,$op,$before ),'wpi_plugin_nonce',false );
    }
    /**
     * Only the explicitly completed operation receives maintenance feedback.
     *
     * @param string $key Key.
     * @param string $row Row.
     * @param string $operation Operation.
     * @param string $result Result.
     */
    private static function feedback(string $key,string $row,string $operation,string $result): void
    {
        $scope=in_array( $operation,array('activate','deactivate'),true )?'activation':$operation;
        if ($scope!==$row) {
return;
        }
        $messages=array(
            'saved'=>'activate' === $operation?__( 'Plugin activated.','site-internals' ):('deactivate' === $operation?__( 'Plugin deactivated.','site-internals' ):__( 'Auto-update preference saved.','site-internals' )),
            'requested'=>__( 'Update check requested.','site-internals' ),
            'restricted'=>__( 'Not applied. Check permissions, dependencies and current state.','site-internals' ),
            'busy'=>__( 'Another operation is active. Try again shortly.','site-internals' ),
            'failed'=>__( 'Not confirmed. Review the current state before retrying.','site-internals' ),
            'cached'=>__( 'Using the cached update response.','site-internals' ),
            'unreachable'=>__( 'Update provider unavailable.','site-internals' ),
            'rate_limited'=>__( 'Check temporarily limited. Try again later.','site-internals' ),
        );
        if (!isset( $messages[$result] )) {
return;
        }
        if (('requested' === $result||'cached' === $result)&&'refresh' !== $row) {
return;
        }
        if ('saved' === $result&&'refresh' === $row) {
return;
        }
        $success='saved' === $result||'requested' === $result||'cached' === $result;
        ?>
        <small id="wpi-plugin-feedback-<?php echo esc_attr( $key.'-'.$row ); ?>" class="wpi-plugin-feedback" role="status" data-tone="<?php echo esc_attr( 'saved' === $result?'success':($success?'neutral':'warning') ); ?>" 
        <?php
        if ($success) :
?>
data-wpi-success<?php endif; ?>><?php echo esc_html( $messages[$result] ); ?></small>
        <?php
    }

    /**
     * Path feedback.
     *
     * @param string $key Key.
     * @param string $result Result.
     * @param string $operation Operation.
     * @param bool   $on On.
     * @param string $path Path.
     * @param bool   $prepared Prepared.
     */
    private static function path_feedback(string $key,string $result,string $operation,bool $on,string $path,bool $prepared): void
    {
        $messages=array(
            'saved'=>'custom_path' === $operation?('' === $path?__( 'Path cleared','site-internals' ):($prepared?__( 'Path saved. Rule prepared.','site-internals' ):__( 'Path saved. Rule not yet confirmed.','site-internals' ))):($on?__( 'Active','site-internals' ):__( 'Disabled','site-internals' )),
            'path_required'=>__( 'Save a custom path before enabling the switch.','site-internals' ),
            'path_conflict'=>__( 'Choose a unique, available top-level path.','site-internals' ),
            'asset_layout'=>__( 'This plugin or host layout does not support the alias.','site-internals' ),
            'probe_preflight'=>__( 'No suitable public asset could be verified. No changes applied.','site-internals' ),
            'asset_discovery'=>__( 'No eligible small CSS or JavaScript file was found within the bounded asset search. The path remains inactive.','site-internals' ),
            'asset_original_unverified'=>__( 'Static assets were found, but the original public URLs could not be verified. The path remains inactive.','site-internals' ),
            'alias_preflight_network'=>__( 'The proposed asset URL could not be reached for the preliminary check. The path remains inactive.','site-internals' ),
            'alias_preflight_claimed'=>__( 'The proposed asset URL is already handled or denied by the server. Choose a different path.','site-internals' ),
            'drift'=>__( 'Site Internals could not identify a single complete rule section. Check its BEGIN and END markers; other server rules were left untouched.','site-internals' ),
            'recovery'=>__( 'Automatic recovery could not be confirmed. Review the security rules before retrying.','site-internals' ),
            'stale'=>__( 'Settings changed. Review the current path and try again.','site-internals' ),
            'restricted'=>__( 'Host or permissions do not permit this change.','site-internals' ),
            'busy'=>__( 'Another security change is active. Try again shortly.','site-internals' ),
            'review'=>__( 'Review the current security settings before retrying.','site-internals' ),
            'rule_write'=>__( 'The host did not permit a safe server-rule replacement. The previous configuration was retained or restored.','site-internals' ),
            'control_unverified'=>__( 'The original public resource could not be verified after the server change. The previous configuration was restored.','site-internals' ),
            'alias_network'=>__( 'The server could not reach the new asset URL. The previous configuration was restored.','site-internals' ),
            'alias_not_found'=>__( 'The web server returned 404 for the new path. The previous configuration was restored.','site-internals' ),
            'alias_denied'=>__( 'The web server denied the new path. The previous configuration was restored.','site-internals' ),
            'alias_unverified'=>__( 'The new URL did not return the same static resource as the original. The previous configuration was restored.','site-internals' ),
            'unconfirmed'=>__( 'The save could not be confirmed. Reload before retrying.','site-internals' ),
        );
        ?>
        <small id="wpi-plugin-feedback-<?php echo esc_attr( $key.'-custom_path' ); ?>" class="wpi-plugin-feedback" role="status" data-tone="<?php echo 'saved' === $result?'success':'warning'; ?>" 
        <?php
        if ('saved' === $result) :
?>
data-wpi-success<?php endif; ?>><?php echo esc_html( $messages[$result]??__( 'Asset path could not be confirmed. Review the current settings before retrying.','site-internals' ) ); ?></small>
        <?php
    }

    /**
     * Render.
     *
     * @param callable $icon Icon.
     */
    public static function render(callable $icon): void
    {
        if (!ComponentAccess::allowed( 'components.plugins' )) {
            ?>
            <section class="panel"><h2><?php esc_html_e( 'WordPress Plugins','site-internals' ); ?></h2><p><?php esc_html_e( 'Plugin inventory requires installation-wide plugin administration permissions.','site-internals' ); ?></p></section>
            <?php
            return;
        }
        require_once ABSPATH.'wp-admin/includes/update.php';
        $plugins=self::installed();
        $security=Policy::confirmed();
        $path_revision=Policy::revision( $security );
        $rules_present=ServerRules::present( $security );
        $paths_verified=Policy::valid( $security )&&($rules_present||ServerRules::present( $security,false ));
        $can_path=Policy::allowed()&&!Policy::bypass()&&current_user_can( 'activate_plugins' );
        $active_count  = 0;
        $rated_count   = 0;
        $score_sum     = 0;
        $vuln_plugins  = 0;
        $update_offers = 0;
        $single        = ! is_multisite();
        $can_update    = $single && current_user_can( 'update_plugins' );
        $cache         = $can_update ? get_site_transient( 'update_plugins' ) : null;
        $advisory_allowed = $single && ComponentAdvisory::allowed();
        $advisory_cache   = $advisory_allowed ? Work::cache( 'plugin' ) : null;
        $advisory_reports = $advisory_allowed ? ComponentAdvisory::read( true ) : array( 'latest' => array(), 'usable' => array() );
        foreach ( $plugins as $p_file => $p_data ) {
            if ( is_plugin_active( $p_file ) ) {
                ++$active_count;
            }
            $p_ver = self::value( $p_data['Version'] ?? '' );
            if ( $single ) {
                $p_q = PluginQuality::read( $p_file );
                if ( is_array( $p_q ) && is_int( $p_q['score'] ?? null ) && ! PluginQuality::stale( $p_q, $p_ver ) ) {
                    ++$rated_count;
                    $score_sum += $p_q['score'];
                }
            }
            $p_rec = self::cached_record( $cache, $p_file, $p_ver );
            $p_lat = self::value( $p_rec['new_version'] ?? '' );
            if ( '' !== $p_lat && version_compare( $p_lat, $p_ver, '>' ) ) {
                ++$update_offers;
            }
            if ( $advisory_allowed ) {
                $p_slug = ComponentAdvisory::installed_slug( $p_file, $p_ver, $advisory_cache );
                $p_akey = ComponentAdvisory::key( array( 'kind' => 'plugin', 'id' => $p_file, 'version' => $p_ver ) );
                $p_adv  = $advisory_reports['latest'][ $p_akey ] ?? null;
                if ( null !== $p_slug && is_array( $p_adv ) && ( $p_adv['slug'] ?? null ) === $p_slug && ! empty( $p_adv['total'] ) ) {
                    ++$vuln_plugins;
                }
            }
        }
        $avg_score            = $rated_count > 0 ? (int) round( $score_sum / $rated_count ) : null;
        $inspection_supported = $single && PluginInspectionView::supported();
        $display              = MonitoringPreferences::read();
        $inspection_page_size = $display['inspector_page_size'];
        $prefs                = $can_update ? Work::prefs( 'plugin' ) : null;
        $auto_allowed         = $can_update && wp_is_auto_update_enabled_for_type( 'plugin' );
        $target=RequestInput::get( 'wpi_plugin_item','' );
        $result=RequestInput::get( 'wpi_plugin_result','' );
        $window=self::page_window(
            $plugins,
            $display['plugin_inventory_page_size'],
            self::page( RequestInput::get( 'wpi_plugin_page','1' ) ),
            is_string( $target )?$target:''
        );
        $page=$window['page'];
$pages=$window['pages'];
        $feedback_op=RequestInput::get( 'wpi_plugin_feedback','' );
        if (!in_array( $feedback_op,array('activate','deactivate','auto','refresh','custom_path','custom_path_toggle'),true )) {
            // Older requested-result URLs are unambiguously update checks.
            $feedback_op='requested' === $result?'refresh':'';
        }
        $feedback_result=is_string( $result )?$result:'';
        ?>
        <section id="wpi-plugin-management" class="wpi-opt-workspace" aria-labelledby="wpi-plugins-heading">
            <header class="wpi-p-header">
                <div>
                    <div class="wpi-p-title-row">
                        <h2 id="wpi-plugins-heading"><?php esc_html_e( 'Plugins', 'site-internals' ); ?></h2>
                        <span class="wpi-p-title-meta">
                            <?php
                            /* translators: %1$d: installed plugin count; %2$s: active scoring model. */
                            echo esc_html( sprintf( __( '%1$d installed · Model %2$s', 'site-internals' ), count( $plugins ), \UIBMS\WPInternals\Inspector\QualityScore::MODEL ) );
                            ?>
                        </span>
                    </div>
                    <p class="wpi-muted" style="margin:.2rem 0 0;font-size:.8rem;"><?php esc_html_e( 'Static quality analysis, public vulnerability advisories, custom asset aliases, and safe controls.', 'site-internals' ); ?></p>
                </div>
                <div class="wpi-p-header-actions">
                    <button type="button" class="wpi-plugin-command" data-wpi-density-toggle data-label-compact="<?php esc_attr_e( 'Density: Compact', 'site-internals' ); ?>" data-label-comfortable="<?php esc_attr_e( 'Density: Comfortable', 'site-internals' ); ?>"><?php esc_html_e( 'Density: Comfortable', 'site-internals' ); ?></button>
                    <a class="wpi-plugin-native-link" data-wpi-native href="<?php echo esc_url( admin_url( 'plugins.php' ) ); ?>"><?php esc_html_e( 'Open native Plugins', 'site-internals' ); ?><?php $icon( 'external' ); ?></a>
                </div>
            </header>
            <div class="wpi-p-card wpi-p-kpis" role="region" aria-label="<?php esc_attr_e( 'Plugin summary', 'site-internals' ); ?>">
                <div class="wpi-p-kpi"><p class="wpi-p-kpi-label"><?php esc_html_e( 'Installed', 'site-internals' ); ?></p><strong class="wpi-p-kpi-value"><?php echo esc_html( (string) count( $plugins ) ); ?></strong></div>
                <div class="wpi-p-kpi"><p class="wpi-p-kpi-label"><?php esc_html_e( 'Active', 'site-internals' ); ?></p><strong class="wpi-p-kpi-value"><?php echo esc_html( (string) $active_count ); ?></strong></div>
                <div class="wpi-p-kpi"><p class="wpi-p-kpi-label"><?php esc_html_e( 'Rated', 'site-internals' ); ?></p><strong class="wpi-p-kpi-value"><?php echo esc_html( (string) $rated_count ); ?></strong></div>
                <div class="wpi-p-kpi"><p class="wpi-p-kpi-label"><?php esc_html_e( 'Avg. Score', 'site-internals' ); ?></p><strong class="wpi-p-kpi-value"><?php if ( null !== $avg_score ) : ?><?php echo esc_html( (string) $avg_score ); ?><small>/100</small><?php else : ?>—<?php endif; ?></strong></div>
                <div class="wpi-p-kpi"><p class="wpi-p-kpi-label"><?php esc_html_e( 'Vulnerable', 'site-internals' ); ?></p><strong class="wpi-p-kpi-value" <?php echo $vuln_plugins > 0 ? 'data-tone="danger"' : ''; ?>><?php echo esc_html( (string) $vuln_plugins ); ?></strong></div>
                <div class="wpi-p-kpi"><p class="wpi-p-kpi-label"><?php esc_html_e( 'Updates', 'site-internals' ); ?></p><strong class="wpi-p-kpi-value" <?php echo $update_offers > 0 ? 'data-tone="warning"' : ''; ?>><?php echo esc_html( (string) $update_offers ); ?></strong></div>
            </div>
            <?php if ( ! $single ) : ?>
                <p class="wpi-notice"><?php esc_html_e( 'Multisite inventory is read-only here. Manage plugins through native site or network administration.', 'site-internals' ); ?></p>
            <?php endif; ?>
            <?php if ( $plugins ) : ?>
                <div class="wpi-p-card wpi-p-toolbar">
                    <div class="wpi-p-toolbar-left">
                        <input type="search" class="wpi-p-search" data-wpi-plugin-search placeholder="<?php esc_attr_e( 'Filter by plugin name…', 'site-internals' ); ?>" aria-label="<?php esc_attr_e( 'Filter plugins', 'site-internals' ); ?>">
                        <div class="wpi-p-seg" role="group" aria-label="<?php esc_attr_e( 'Plugin filters', 'site-internals' ); ?>">
                            <button type="button" data-wpi-plugin-filter="all" aria-pressed="true"><?php esc_html_e( 'All', 'site-internals' ); ?></button>
                            <button type="button" data-wpi-plugin-filter="active" aria-pressed="false"><?php esc_html_e( 'Active', 'site-internals' ); ?></button>
                            <button type="button" data-wpi-plugin-filter="inactive" aria-pressed="false"><?php esc_html_e( 'Inactive', 'site-internals' ); ?></button>
                            <button type="button" data-wpi-plugin-filter="rated" aria-pressed="false"><?php esc_html_e( 'Rated', 'site-internals' ); ?></button>
                            <button type="button" data-wpi-plugin-filter="vuln" aria-pressed="false"><?php esc_html_e( 'Vulnerable', 'site-internals' ); ?></button>
                            <button type="button" data-wpi-plugin-filter="updates" aria-pressed="false"><?php esc_html_e( 'Updates', 'site-internals' ); ?></button>
                        </div>
                    </div>
                    <select class="wpi-p-sort" data-wpi-plugin-sort aria-label="<?php esc_attr_e( 'Sort plugins', 'site-internals' ); ?>">
                        <option value="name"><?php esc_html_e( 'Sort: Name', 'site-internals' ); ?></option>
                        <option value="score-desc"><?php esc_html_e( 'Sort: Highest score', 'site-internals' ); ?></option>
                        <option value="score-asc"><?php esc_html_e( 'Sort: Lowest score', 'site-internals' ); ?></option>
                        <option value="vuln"><?php esc_html_e( 'Sort: Vulnerabilities', 'site-internals' ); ?></option>
                    </select>
                </div>
                <div class="wpi-p-cols wpi-p-cols-head" aria-hidden="true">
                    <span><?php esc_html_e( 'Plugin', 'site-internals' ); ?></span>
                    <span><?php esc_html_e( 'State', 'site-internals' ); ?></span>
                    <span><?php esc_html_e( 'Advisories', 'site-internals' ); ?></span>
                    <span><?php esc_html_e( 'Quality', 'site-internals' ); ?></span>
                </div>
                <div class="wpi-p-list" data-wpi-plugin-list>
            <?php else : ?>
                <p class="wpi-p-card wpi-p-empty"><?php esc_html_e( 'No installed regular plugins found.', 'site-internals' ); ?></p>
            <?php endif; ?>
            <?php
            foreach ($window['plugins'] as $file=>$data) :
                $key=self::key( $file );
                $folder=Policy::plugin_folder( $file );
                $path_entry=$security['plugin_paths'][$folder]??null;
                if (($path_entry['file']??null)!==$file) {
$path_entry=null;
                }
                $path_draft=$security['plugin_path_drafts'][$folder]??null;
                if (($path_draft['file']??null)!==$file) {
$path_draft=null;
                }
                $path_on=null !== $path_entry;
                $path_active=$path_on&&$paths_verified;
                $path_value=$path_entry['path']??$path_draft['path']??'';
                $path_prepared=null !== $path_draft&&'1' === $security['plugin_path_format']&&$rules_present;
                $path_supported=$can_path&&ServerRules::plugin_source( $file,$plugins );
                $path_feedback=$target===$key&&in_array( $feedback_op,array('custom_path','custom_path_toggle'),true );
                $update_feedback=$target===$key&&'refresh' === $feedback_op;

                $active=is_plugin_active( $file );
                $network=is_plugin_active_for_network( $file );
                $name=self::value( $data['Name']??$file );
                $version=self::value( $data['Version']??'' );
                $owner=self::value( $data['Author']??'' );
                $description=self::value( $data['Description']??'' );
                $website=self::url_value( $data['PluginURI']??'' );
                $owner_url=self::url_value( $data['AuthorURI']??'' );
                $record=self::cached_record( $cache,$file,$version );
                $slug=self::directory( $data,$record );
                $logo=self::logo( $slug,$record );
                $latest=self::value( $record['new_version']??'' );
                $offer='' !== $latest&&version_compare( $latest,$version,'>' );
                $auto=null !== $prefs&&in_array( $file,$prefs,true );
                $can_auto=$can_update&&null !== $prefs&&($auto||($auto_allowed&&!self::self_plugin( $file )));
                $can_activate=$single&&!$network&&!self::self_plugin( $file )&&($active?current_user_can( 'deactivate_plugin',$file ):current_user_can( 'activate_plugin',$file ));
                $op=$active?'deactivate':'activate';
                $advisory_slug=$advisory_allowed?ComponentAdvisory::installed_slug( $file,$version,$advisory_cache ):null;
                $advisory_key=ComponentAdvisory::key( array('kind'=>'plugin','id'=>$file,'version'=>$version) );
                $advisory=$advisory_reports['latest'][$advisory_key]??null;
                $previous=$advisory_reports['usable'][$advisory_key]??null;
                if (null === $advisory_slug||($advisory['slug']??null)!==$advisory_slug) {
$advisory=null;
                }
                if (null === $advisory_slug||($previous['slug']??null)!==$advisory_slug||($previous['at']??0)===($advisory['at']??0)) {
$previous=null;
                }
                $confirmation=$active?sprintf(
                    /* translators: Display name of the plugin to deactivate. */
                    __( 'Deactivate %s? This can affect site functionality.','site-internals' ),
                    $name
                ):sprintf(
                    /* translators: Display name of the plugin to activate. */
                    __( 'Activate %s? This can affect site functionality.','site-internals' ),
                    $name
                );
                $saved_quality = $single ? PluginQuality::read( $file ) : null;
                $card_score    = is_array( $saved_quality ) && is_int( $saved_quality['score'] ?? null ) && ! PluginQuality::stale( $saved_quality, $version ) ? $saved_quality['score'] : -1;
                $vuln_total    = is_array( $advisory ) ? (int) ( $advisory['total'] ?? 0 ) : 0;
                $initials      = strtoupper( substr( preg_replace( '/[^A-Za-z0-9]/', '', $name ), 0, 2 ) );
                if ( '' === $initials ) {
                    $initials = 'PL';
                }
                $adv_label = __( 'Not verified', 'site-internals' );
                $adv_tone  = '';
                if ( null !== $advisory_slug ) {
                    if ( is_array( $advisory ) && $vuln_total > 0 ) {
                        /* translators: %d: number of detected vulnerabilities. */
                        $adv_label = sprintf( _n( '%d vuln', '%d vulns', $vuln_total, 'site-internals' ), $vuln_total );
                        $adv_tone  = 'danger';
                    } elseif ( is_array( $advisory ) && 'recorded' === ( $advisory['state'] ?? '' ) ) {
                        $adv_label = __( 'Clean', 'site-internals' );
                        $adv_tone  = 'success';
                    } else {
                        $adv_label = __( 'Not checked', 'site-internals' );
                    }
                }
                $default_tab = $path_feedback ? 'asset_path' : ( $update_feedback ? 'controls' : ( $target === $key && 'vulnerability' === $feedback_op ? 'vulns' : 'quality' ) );
                ?>
                <details id="wpi-plugin-<?php echo esc_attr( $key ); ?>" class="panel wpi-opt-group wpi-plugin-group"
                    data-wpi-plugin-card
                    data-plugin-name="<?php echo esc_attr( strtolower( $name ) ); ?>"
                    data-plugin-desc="<?php echo esc_attr( strtolower( $description ) ); ?>"
                    data-plugin-active="<?php echo $active ? '1' : '0'; ?>"
                    data-plugin-score="<?php echo esc_attr( (string) $card_score ); ?>"
                    data-plugin-vuln="<?php echo esc_attr( (string) $vuln_total ); ?>"
                    data-plugin-update="<?php echo $offer ? '1' : '0'; ?>"
                    <?php if ( $target === $key ) : ?>open<?php endif; ?>>
                    <summary class="wpi-security-summary wpi-plugin-summary">
                        <span class="wpi-plugin-summary-layout">
                            <span class="wpi-p-row-main">
                                <span class="wpi-p-caret" aria-hidden="true">▸</span>
                                <span class="wpi-p-avatar" aria-hidden="true">
                                    <?php if ( '' !== $logo ) : ?>
                                        <img src="<?php echo esc_url( $logo ); ?>" alt="" width="32" height="32" loading="lazy" decoding="async" referrerpolicy="no-referrer">
                                    <?php else : ?>
                                        <?php echo esc_html( $initials ); ?>
                                    <?php endif; ?>
                                </span>
                                <span class="wpi-p-name-wrap">
                                    <span class="wpi-p-name-line">
                                        <span class="wpi-plugin-name" title="<?php echo esc_attr( $name ); ?>"><?php echo esc_html( $name ); ?></span>
                                        <?php if ( '' !== $version ) : ?><span class="wpi-p-ver"><?php echo esc_html( 'v' . $version ); ?></span><?php endif; ?>
                                        <?php if ( $offer ) : ?><span class="wpi-p-badge" data-tone="warning"><?php echo esc_html( sprintf( /* translators: %s: newer plugin version. */ __( 'Update %s', 'site-internals' ), $latest ) ); ?></span><?php endif; ?>
                                    </span>
                                    <?php if ( '' !== $description ) : ?><span class="wpi-p-desc" style="display:block;"><?php echo esc_html( $description ); ?></span><?php endif; ?>
                                </span>
                            </span>
                            <span class="wpi-p-state" data-active="<?php echo $active ? '1' : '0'; ?>">
                                <span class="wpi-p-dot" data-tone="<?php echo $active ? 'success' : ''; ?>" aria-hidden="true"></span>
                                <?php echo esc_html( $network ? __( 'Network active', 'site-internals' ) : ( $active ? __( 'Active', 'site-internals' ) : __( 'Inactive', 'site-internals' ) ) ); ?>
                            </span>
                            <span class="wpi-p-adv">
                                <?php if ( 'danger' === $adv_tone ) : ?>
                                    <span class="wpi-p-badge" data-tone="danger"><?php echo esc_html( $adv_label ); ?></span>
                                <?php elseif ( 'success' === $adv_tone ) : ?>
                                    <span class="wpi-p-dot" data-tone="success" aria-hidden="true"></span><span style="color:var(--wpi-muted);"><?php echo esc_html( $adv_label ); ?></span>
                                <?php else : ?>
                                    <span><?php echo esc_html( $adv_label ); ?></span>
                                <?php endif; ?>
                            </span>
                            <?php if ( $single ) : ?>
                                <span class="wpi-quality-summary" data-quality-summary><?php PluginQuality::compact( $saved_quality, $version ); ?></span>
                            <?php endif; ?>
                        </span>
                    </summary>
                    <section class="wpi-p-workspace wpi-plugin-inspection" <?php PluginInspectionView::render( $key, $file, $version, $inspection_supported, $icon, $inspection_page_size, 'attrs' ); ?>>
                        <div class="wpi-p-tablist" role="tablist" aria-label="<?php esc_attr_e( 'Plugin sections', 'site-internals' ); ?>">
                            <button type="button" role="tab" class="wpi-p-tab" data-wpi-tab="quality" aria-selected="<?php echo 'quality' === $default_tab ? 'true' : 'false'; ?>"><?php esc_html_e( 'Quality & Inspector', 'site-internals' ); ?></button>
                            <button type="button" role="tab" class="wpi-p-tab" data-wpi-tab="vulns" aria-selected="<?php echo 'vulns' === $default_tab ? 'true' : 'false'; ?>"><?php echo esc_html( $vuln_total > 0 ? sprintf( /* translators: %d: vulnerability count. */ __( 'Vulnerabilities (%d)', 'site-internals' ), $vuln_total ) : __( 'Vulnerabilities', 'site-internals' ) ); ?></button>
                            <button type="button" role="tab" class="wpi-p-tab" data-wpi-tab="findings" aria-selected="<?php echo 'findings' === $default_tab ? 'true' : 'false'; ?>"><?php
                            $findings_total = is_array( $saved_quality ) && is_array( $saved_quality['counts'] ?? null ) ? array_sum( array_filter( array( $saved_quality['counts']['status_confirmed'] ?? 0, $saved_quality['counts']['status_review'] ?? 0, $saved_quality['counts']['status_exception'] ?? 0 ) ) ) : 0;
                            echo esc_html( $findings_total > 0 ? sprintf( /* translators: %s: total unique observations. */ __( 'Findings (%s)', 'site-internals' ), number_format_i18n( $findings_total ) ) : __( 'Findings', 'site-internals' ) );
                            ?></button>
                            <button type="button" role="tab" class="wpi-p-tab" data-wpi-tab="asset_path" aria-selected="<?php echo 'asset_path' === $default_tab ? 'true' : 'false'; ?>"><?php echo esc_html( $path_active ? __( 'Asset Path · On', 'site-internals' ) : __( 'Asset Path', 'site-internals' ) ); ?></button>
                            <button type="button" role="tab" class="wpi-p-tab" data-wpi-tab="controls" aria-selected="<?php echo 'controls' === $default_tab ? 'true' : 'false'; ?>"><?php esc_html_e( 'Controls & Updates', 'site-internals' ); ?></button>
                        </div>

                        <div data-wpi-tab-panel="quality" <?php echo 'quality' === $default_tab ? '' : 'hidden'; ?>>
                            <?php PluginInspectionView::render( $key, $file, $version, $inspection_supported, $icon, $inspection_page_size, 'quality' ); ?>
                        </div>

                        <div data-wpi-tab-panel="vulns" <?php echo 'vulns' === $default_tab ? '' : 'hidden'; ?>>
                            <?php
                            PluginAdvisoryView::render(
                                $name,
                                $advisory_key,
                                $key,
                                $advisory,
                                $previous,
                                null !== $advisory_slug,
                                $advisory_allowed,
                                $target === $key && is_string( $result ) ? $result : '',
                                static function () use ( $file, $version, $page, $key, $advisory_slug, $icon ) {
                                ?>
                                <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><?php self::form_fields( $file, $version, 'vulnerability', '0', $page ); ?><button id="wpi-plugin-vulnerability-<?php echo esc_attr( $key ); ?>" type="submit" class="wpi-plugin-command" <?php disabled( null === $advisory_slug ); ?>>
                                <?php
                                $icon( 'shield' );
                                esc_html_e( 'Check vulnerabilities', 'site-internals' );
                                ?>
                                </button></form>
                                <?php
                                },
                                $icon
                            );
                            ?>
                        </div>

                        <div data-wpi-tab-panel="findings" <?php echo 'findings' === $default_tab ? '' : 'hidden'; ?>>
                            <?php PluginInspectionView::render( $key, $file, $version, $inspection_supported, $icon, $inspection_page_size, 'findings' ); ?>
                        </div>

                        <div data-wpi-tab-panel="asset_path" <?php echo 'asset_path' === $default_tab ? '' : 'hidden'; ?>>
                            <details id="wpi-plugin-custom-path-<?php echo esc_attr( $key ); ?>" class="wpi-plugin-subsection wpi-plugin-custom-path" open>
                                <summary class="wpi-plugin-subsummary"><span><?php esc_html_e( 'Custom asset path', 'site-internals' ); ?></span><span class="wpi-plugin-path-pill wpi-plugin-vulnerability-pill" data-tone="<?php echo $path_active ? 'success' : 'neutral'; ?>"><?php echo esc_html( $path_active ? __( 'Active', 'site-internals' ) : ( $path_on ? __( 'Review', 'site-internals' ) : __( 'Inactive', 'site-internals' ) ) ); ?></span></summary>
                                <div class="wpi-plugin-subbody">
                                    <div class="wpi-plugin-action wpi-plugin-path-row">
                                        <div class="wpi-plugin-action-title"><?php $icon( 'folder' ); ?><div><strong><?php esc_html_e( 'Plugin assets', 'site-internals' ); ?></strong>
                                            <p class="wpi-muted"><?php esc_html_e( 'Alias eligible public static assets. Original URLs and physical plugin files remain unchanged. The individual path takes priority over the global plugin asset path.', 'site-internals' ); ?></p>
                                            <?php if ( $path_on && ! $path_active ) : ?><p class="wpi-muted"><?php esc_html_e( 'The saved mapping is not currently verified. Review or disable it.', 'site-internals' ); ?></p><?php endif; ?>
                                            <?php if ( ! $path_supported ) : ?><p class="wpi-muted"><?php esc_html_e( 'This plugin layout or your permissions do not support individual aliases.', 'site-internals' ); ?></p><?php endif; ?>
                                        </div></div>
                                        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wpi-plugin-action-form" data-wpi-plugin-path-toggle>
                                            <?php self::form_fields( $file, $version, 'custom_path_toggle', $path_on ? '1' : '0', $page ); ?>
                                            <input type="hidden" name="wpi_plugin_revision" value="<?php echo esc_attr( $path_revision ); ?>">
                                            <input type="hidden" name="wpi_plugin_path_enabled" value="<?php echo $path_on ? '0' : '1'; ?>">
                                            <button id="wpi-plugin-path-toggle-<?php echo esc_attr( $key ); ?>" type="submit" class="wpi-plugin-switch" role="switch" aria-checked="<?php echo $path_on ? 'true' : 'false'; ?>" aria-label="<?php echo esc_attr( __( 'Custom asset path', 'site-internals' ) . ' — ' . $name ); ?>" data-wpi-plugin-path-ready="<?php echo ( $path_on ? $can_path : ( $path_supported && '' !== $path_value ) ) ? '1' : '0'; ?>" <?php disabled( $path_on ? ! $can_path : ( ! $path_supported || '' === $path_value ) ); ?>><span class="wpi-opt-switch" aria-hidden="true"></span><span class="wpi-plugin-switch-label"><?php echo esc_html( $path_on ? __( 'On', 'site-internals' ) : __( 'Off', 'site-internals' ) ); ?></span></button>
                                            <?php if ( $path_feedback && 'custom_path_toggle' === $feedback_op && 'saved' === $feedback_result ) { self::path_feedback( $key, $feedback_result, $feedback_op, $path_on, $path_value, $path_prepared || $path_active ); } ?>
                                        </form>
                                    </div>
                                    <?php if ( $path_feedback && 'custom_path_toggle' === $feedback_op && 'saved' !== $feedback_result ) { self::path_feedback( $key, $feedback_result, $feedback_op, $path_on, $path_value, $path_prepared || $path_active ); } ?>
                                    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wpi-security-login wpi-plugin-path-form" data-wpi-plugin-path-save>
                                        <?php self::form_fields( $file, $version, 'custom_path', $path_on ? '1' : '0', $page ); ?>
                                        <input type="hidden" name="wpi_plugin_revision" value="<?php echo esc_attr( $path_revision ); ?>">
                                        <label for="wpi-plugin-path-<?php echo esc_attr( $key ); ?>"><?php esc_html_e( 'Custom path', 'site-internals' ); ?></label>
                                        <span>/</span><input id="wpi-plugin-path-<?php echo esc_attr( $key ); ?>" type="text" name="wpi_plugin_path" value="<?php echo esc_attr( $path_value ); ?>" placeholder="custom-assets" maxlength="63" pattern="[a-z][a-z0-9\-]{2,62}" data-wpi-plugin-path-field <?php disabled( $path_on || ! $path_supported ); ?>><span>/</span>
                                        <?php if ( ! $path_on && $path_supported ) : ?>
                                            <noscript><button type="submit"><?php esc_html_e( 'Apply', 'site-internals' ); ?></button></noscript>
                                            <span class="wpi-muted"><?php echo esc_html( $path_prepared ? __( 'Rule prepared. Enable the switch to verify the mapping.', 'site-internals' ) : ( $path_draft ? __( 'Enable the switch to prepare or verify the saved path.', 'site-internals' ) : __( 'Save a path to prepare its rule, then enable the switch.', 'site-internals' ) ) ); ?></span>
                                        <?php elseif ( $path_on ) : ?>
                                            <span class="wpi-muted"><?php esc_html_e( 'Turn off the switch before editing the path.', 'site-internals' ); ?></span>
                                        <?php endif; ?>
                                        <span data-wpi-plugin-path-status role="status" aria-live="polite"></span>
                                        <?php if ( $path_feedback && 'custom_path' === $feedback_op ) { self::path_feedback( $key, $feedback_result, $feedback_op, $path_on, $path_value, $path_prepared || $path_active ); } ?>
                                    </form>
                                    <dl class="wpi-p-asset-preview">
                                        <dt><?php esc_html_e( 'Original folder', 'site-internals' ); ?></dt>
                                        <dd><?php echo esc_html( '/wp-content/plugins/' . $folder . '/' ); ?></dd>
                                        <dt><?php esc_html_e( 'Public alias', 'site-internals' ); ?></dt>
                                        <dd><?php echo esc_html( '' !== $path_value ? '/' . $path_value . '/' : __( 'Not configured', 'site-internals' ) ); ?></dd>
                                    </dl>
                                </div>
                            </details>
                        </div>

                        <div data-wpi-tab-panel="controls" <?php echo 'controls' === $default_tab ? '' : 'hidden'; ?>>
                            <div class="wpi-p-controls-grid">
                                <div>
                                    <div class="wpi-plugin-action">
                                        <div class="wpi-plugin-action-title"><?php $icon( 'power' ); ?><div><strong><?php esc_html_e( 'Activation', 'site-internals' ); ?></strong><p class="wpi-muted"><?php echo esc_html( self::self_plugin( $file ) ? __( 'Site Internals and its previous package are protected here.', 'site-internals' ) : __( 'Activation changes may affect site functionality.', 'site-internals' ) ); ?></p></div></div>
                                        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wpi-plugin-action-form" data-wpi-plugin-confirm="<?php echo esc_attr( $confirmation ); ?>">
                                            <?php self::form_fields( $file, $version, $op, $active ? '1' : '0', $page ); ?>
                                            <?php if ( $can_activate ) : ?><noscript><label class="wpi-plugin-confirm"><input type="checkbox" name="wpi_plugin_confirm" value="1"><?php esc_html_e( 'Confirm change', 'site-internals' ); ?></label></noscript><?php endif; ?>
                                            <button id="wpi-plugin-activation-<?php echo esc_attr( $key ); ?>" type="submit" class="wpi-plugin-switch" role="switch" aria-checked="<?php echo $active ? 'true' : 'false'; ?>" aria-label="<?php echo esc_attr( __( 'Activation', 'site-internals' ) . ' — ' . $name ); ?>" <?php disabled( ! $can_activate ); ?>><span class="wpi-opt-switch" aria-hidden="true"></span><span class="wpi-plugin-switch-label"><?php echo esc_html( $active ? __( 'On', 'site-internals' ) : __( 'Off', 'site-internals' ) ); ?></span></button>
                                            <?php if ( $target === $key ) { self::feedback( $key, 'activation', $feedback_op, $feedback_result ); } ?>
                                        </form>
                                    </div>
                                    <section class="wpi-plugin-updates" style="padding-block-start:.75rem;border-block-start:1px solid var(--wpi-p-hairline);">
                                        <details id="wpi-plugin-updates-<?php echo esc_attr( $key ); ?>" class="wpi-plugin-subsection" open>
                                            <summary class="wpi-plugin-subsummary"><span><?php esc_html_e( 'Auto-update', 'site-internals' ); ?></span></summary>
                                            <div class="wpi-plugin-subbody">
                                                <div class="wpi-plugin-action wpi-plugin-update-body">
                                                    <div class="wpi-plugin-action-title"><?php $icon( 'download' ); ?><div><strong><?php esc_html_e( 'Updates', 'site-internals' ); ?></strong>
                                                        <p class="wpi-muted"><?php echo esc_html( $offer ? sprintf( /* translators: %s: offered version. */ __( 'Cached update offer: %s', 'site-internals' ), $latest ) : ( $record && '' !== $latest ? __( 'No newer version in the cached response.', 'site-internals' ) : __( 'No verified update result.', 'site-internals' ) ) ); ?></p>
                                                        <p class="wpi-muted"><?php echo esc_html( sprintf( /* translators: %s: installed version. */ __( 'Installed: %s', 'site-internals' ), '' !== $version ? $version : __( 'Not provided', 'site-internals' ) ) ); ?><?php if ( '' !== $latest ) : ?> · <?php echo esc_html( sprintf( /* translators: %s: version in cached response. */ __( 'Latest recorded: %s', 'site-internals' ), $latest ) ); ?><?php endif; ?></p>
                                                        <p class="wpi-muted wpi-plugin-update-meta"><?php esc_html_e( 'Checks all installed plugins.', 'site-internals' ); ?><?php if ( is_object( $cache ) && isset( $cache->last_checked ) && is_numeric( $cache->last_checked ) && (int) $cache->last_checked > 0 ) : ?> · <?php echo esc_html( sprintf( /* translators: %s: last attempted native update check time. */ __( 'Last attempted: %s', 'site-internals' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $cache->last_checked ) ) ); ?><?php endif; ?></p>
                                                    </div></div>
                                                    <form class="wpi-plugin-action-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><?php self::form_fields( $file, $version, 'refresh', '0', $page ); ?><button id="wpi-plugin-refresh-<?php echo esc_attr( $key ); ?>" type="submit" class="wpi-plugin-command" <?php disabled( ! $can_update ); ?>><?php $icon( 'refresh' ); esc_html_e( 'Check for updates', 'site-internals' ); ?></button><?php if ( $target === $key ) { self::feedback( $key, 'refresh', $feedback_op, $feedback_result ); } ?></form>
                                                </div>
                                                <p class="wpi-muted wpi-plugin-disclosure-note"><?php esc_html_e( 'Hosting or WordPress policies may override the auto-update preference.', 'site-internals' ); ?></p>
                                            </div>
                                        </details>
                                        <form class="wpi-plugin-action-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><?php self::form_fields( $file, $version, 'auto', $auto ? '1' : '0', $page ); ?>
                                            <button id="wpi-plugin-auto-<?php echo esc_attr( $key ); ?>" type="submit" class="wpi-plugin-switch" role="switch" aria-checked="<?php echo $auto ? 'true' : 'false'; ?>" aria-label="<?php echo esc_attr( __( 'Auto-update', 'site-internals' ) . ' — ' . $name ); ?>" <?php disabled( ! $can_auto ); ?>><span class="wpi-opt-switch" aria-hidden="true"></span><span class="wpi-plugin-switch-label"><?php echo esc_html( null === $prefs ? __( 'Not verified', 'site-internals' ) : ( $auto ? __( 'On', 'site-internals' ) : __( 'Off', 'site-internals' ) ) ); ?></span></button>
                                            <?php if ( $target === $key ) { self::feedback( $key, 'auto', $feedback_op, $feedback_result ); } ?>
                                        </form>
                                    </section>
                                </div>
                                <div class="wpi-p-meta-col">
                                    <h4><?php esc_html_e( 'Package metadata', 'site-internals' ); ?></h4>
                                    <dl class="wpi-plugin-meta">
                                        <div><?php $icon( 'layers' ); ?><dt><?php esc_html_e( 'Version', 'site-internals' ); ?></dt><dd><?php echo esc_html( '' !== $version ? $version : __( 'Not provided', 'site-internals' ) ); ?></dd></div>
                                        <div><?php $icon( 'users' ); ?><dt><?php esc_html_e( 'Author', 'site-internals' ); ?></dt><dd><?php if ( '' !== $owner_url && '' !== $owner ) : ?><a href="<?php echo esc_url( $owner_url ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $owner ); ?></a><?php else : echo esc_html( '' !== $owner ? $owner : __( 'Not provided', 'site-internals' ) ); endif; ?></dd></div>
                                        <div><?php $icon( 'core' ); ?><dt><?php esc_html_e( 'WordPress.org', 'site-internals' ); ?></dt><dd><?php if ( '' !== $slug ) : ?><a href="<?php echo esc_url( 'https://wordpress.org/plugins/' . $slug . '/' ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Plugin page', 'site-internals' ); ?></a><?php else : esc_html_e( 'Not verified', 'site-internals' ); endif; ?></dd></div>
                                        <?php if ( '' !== $website ) : ?><div><?php $icon( 'external' ); ?><dt><?php esc_html_e( 'Website', 'site-internals' ); ?></dt><dd><a href="<?php echo esc_url( $website ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Visit plugin website', 'site-internals' ); ?></a></dd></div><?php endif; ?>
                                    </dl>
                                </div>
                            </div>
                        </div>
                    </section>
                </details>
            <?php endforeach; ?>
            <?php if ( $plugins ) : ?>
                <p class="wpi-p-card wpi-p-empty" data-wpi-plugin-empty hidden><?php esc_html_e( 'No plugins match your filters.', 'site-internals' ); ?></p>
                </div>
            <?php endif; ?>
            <?php if ( $pages > 1 ) : ?>
            <nav class="wpi-p-card wpi-p-pagination" aria-label="<?php esc_attr_e( 'Plugin pages', 'site-internals' ); ?>">
                <span><?php echo esc_html( sprintf( /* translators: 1: current page, 2: total pages. */ __( 'Page %1$d of %2$d', 'site-internals' ), $page, $pages ) ); ?></span>
                <div style="display:flex;align-items:center;gap:.4rem;">
                    <?php if ( $page > 1 ) : ?><a class="wpi-plugin-command" href="<?php echo esc_url( self::url( array( 'wpi_plugin_page' => $page - 1 ) ) ); ?>"><?php esc_html_e( 'Previous', 'site-internals' ); ?></a><?php endif; ?>
                    <?php if ( $page < $pages ) : ?><a class="wpi-plugin-command" href="<?php echo esc_url( self::url( array( 'wpi_plugin_page' => $page + 1 ) ) ); ?>"><?php esc_html_e( 'Next', 'site-internals' ); ?></a><?php endif; ?>
                </div>
            </nav>
            <?php endif; ?>
            <?php
            if ($single) {
PluginQuality::render_methodology();}
?>
        </section>
        <?php
    }

    /**
     * Handle.
     */
    public static function handle(): void
    {
        if (!ComponentAccess::allowed( 'components.plugins' )||is_multisite()||RequestInput::server( 'REQUEST_METHOD','' )!=='POST') {
            wp_die( esc_html__( 'Plugin management action restricted.','site-internals' ),'',array('response'=>403) );
return;
        }
        $file=RequestInput::post( 'wpi_plugin_file','' );
        $version=RequestInput::post( 'wpi_plugin_version','' );
        $op=RequestInput::post( 'wpi_plugin_operation','' );
        $before=RequestInput::post( 'wpi_plugin_before','' );
        $page=self::page( RequestInput::post( 'wpi_plugin_page','1' ) );
        if (!is_string( $file )||'' === $file||strlen( $file )>200||validate_file( $file )!==0||!is_string( $version )||strlen( $version )>200||
            !in_array( $op,array('activate','deactivate','auto','refresh','vulnerability','custom_path','custom_path_toggle'),true )||!in_array( $before,array('0','1'),true )) {
            wp_die( esc_html__( 'Invalid plugin operation.','site-internals' ),'',array('response'=>400) );
return;
        }
        if (!RequestInput::check_post_nonce( self::nonce( $file,$version,$op,$before ),'wpi_plugin_nonce' )) {
return;
        }
        $result='restricted';
        try {
            if ('refresh' === $op) {
                $plugins=self::installed();
                if (($plugins[$file]['Version']??null)===$version&&Work::allowed( 'components.plugins' )) {
$result=Work::perform( 'components.plugins','refresh',array() );
                }
            } elseif (in_array( $op,array('custom_path','custom_path_toggle'),true )) {
                $revision=RequestInput::post( 'wpi_plugin_revision','' );
                $slug=RequestInput::post( 'wpi_plugin_path' );
                $enable=RequestInput::post( 'wpi_plugin_path_enabled','' );
                $is_toggle='custom_path_toggle' === $op;
                // Old combined Save/Disable forms cannot activate or delete a mapping.
                $valid=$is_toggle?(('1' === $before?'0':'1') === $enable):('0' === $before&&'' === $enable&&is_string( $slug )&&('' === $slug||Policy::slug( $slug )));
                if (is_string( $revision )&&preg_match( '/\A[a-f0-9]{64}\z/D',$revision )&&$valid) {
                    $result=Policy::mutate_plugin_path( $revision,$file,$version,$is_toggle?'toggle':'path',$is_toggle?'':$slug,$enable );
                } else {
$result='path_conflict';
                }
            } elseif ('vulnerability' === $op) {
                $result=ComponentAdvisory::scan_installed( $file,$version );

            } elseif ('auto' === $op||RequestInput::post( 'wpi_plugin_confirm','' )==='1') {
                $result=Work::installed_plugin_action( $file,$version,$op,'1' === $before );
            }
        } catch (\Throwable $error) {
$result='failed';}
        if (!in_array( $op,array('custom_path','custom_path_toggle'),true )&&!in_array( $result,array('saved','requested','restricted','busy','failed','cached','unreachable','rate_limited'),true )) {
$result='failed';
        }
        if ('vulnerability' === $op) {
$result='advisory_'.$result;
        }
        require_once __DIR__.'/class-navigation.php';
        $destination=array('wpi_plugin_page'=>$page,'wpi_plugin_item'=>self::key( $file ),'wpi_plugin_result'=>$result);
        if ('vulnerability' !== $op) {
$destination['wpi_plugin_feedback']=$op;
        }
        Navigation::complete( self::url( $destination ) );
    }
}
