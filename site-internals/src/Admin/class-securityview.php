<?php
/**
 * Security view definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

if (!defined( 'ABSPATH' )) {
exit;
}
require_once dirname( __DIR__ ).'/Security/class-policy.php';
require_once dirname( __DIR__ ).'/Security/class-serverrules.php';
require_once dirname( __DIR__ ).'/Security/class-clientaddress.php';
require_once dirname( __DIR__ ).'/Support/class-requestinput.php';
use UIBMS\WPInternals\Security\Policy;
use UIBMS\WPInternals\Security\ServerRules;
use UIBMS\WPInternals\Support\RequestInput;

/** Single-page, native opt-in security controls. Shared optimizer presentation. */
final class SecurityView
{
    /**
     * Catalogue.
     *
     * @return array
     */
    public static function catalogue(): array
    {
        return array(
            __( 'Core hardening','site-internals' )=>array(
                'file_editor'=>array(__( 'Disable file editor','site-internals' ),__( 'Prevent editing plugin and theme files through WordPress administration. Updates remain available.','site-internals' ),'settings'),
                'xmlrpc'=>array(__( 'Restrict XML-RPC','site-internals' ),__( 'Disable native XML-RPC methods, including pingbacks. Remote publishing and integrations may need these methods.','site-internals' ),'lock'),
                'registration'=>array(__( 'Disable public registration','site-internals' ),__( 'Disable native WordPress self-registration; third-party registration forms may have separate settings.','site-internals' ),'users'),
                'debug'=>array(__( 'Prevent public debug output','site-internals' ),__( 'Hide PHP error display after Site Internals loads. Earlier startup and server errors require hosting configuration.','site-internals' ),'warning'),
                'admin_https'=>array(__( 'Enforce admin HTTPS','site-internals' ),__( 'Require secure administration and login when this request and both configured site addresses already use HTTPS.','site-internals' ),'lock'),
            ),
            __( 'Login protection','site-internals' )=>array(
                'login_url'=>array(__( 'Custom login URL','site-internals' ),__( 'Use a verified alternate login route. Anonymous direct login/admin requests return 404; essential AJAX and form endpoints remain available. Review integrations and retain independent recovery access.','site-internals' ),'link'),
                'rate'=>array(__( 'Login rate limiting','site-internals' ),__( 'Limit native interactive login to five failures per client address in a fixed 60-second window. Requires trustworthy server client addresses.','site-internals' ),'clock'),
                'lockout'=>array(__( 'Temporary login lockout','site-internals' ),__( 'Limit native interactive login after ten failures in a fixed 15-minute window. Shared addresses can affect several users. No account lockout.','site-internals' ),'lock'),
                'login_errors'=>array(__( 'Generic login errors','site-internals' ),__( 'Return a generic message for native login errors without identifying which credentials failed.','site-internals' ),'shield'),
            ),
            __( 'URL customization','site-internals' )=>array(
                'content'=>array(__( 'WordPress content','site-internals' ),__( 'Change public URLs for static content files outside the plugin, theme and media directories.','site-internals' ),'folder'),
                'plugins'=>array(__( 'Plugin files','site-internals' ),__( 'Change public URLs for plugin stylesheets, scripts, images and other eligible static files. Executable files and folders are unchanged.','site-internals' ),'folder'),
                'themes'=>array(__( 'Theme files','site-internals' ),__( 'Change public URLs for theme stylesheets, scripts, images and other eligible static files. Executable files and folders are unchanged.','site-internals' ),'folder'),
                'uploads'=>array(__( 'Media uploads','site-internals' ),__( 'Change public URLs for eligible uploaded images, documents and media. Stored content and original files are unchanged.','site-internals' ),'folder'),
                'includes'=>array(__( 'WordPress core files','site-internals' ),__( 'Change public URLs for eligible static WordPress library files. Core files and executable routes are unchanged.','site-internals' ),'folder'),
            ),
            __( 'Information exposure','site-internals' )=>array(
                'generator'=>array(__( 'Remove generator metadata','site-internals' ),__( 'Remove the native WordPress generator tag and feed generator output.','site-internals' ),'info'),
                'rest_users'=>array(__( 'Restrict public REST user enumeration','site-internals' ),__( 'Restrict anonymous requests to native REST user listing and detail routes. Authenticated requests and other REST routes are unchanged.','site-internals' ),'users'),
                'author'=>array(__( 'Restrict author enumeration','site-internals' ),__( 'Reject anonymous numeric author query requests. Normal author archive URLs are unchanged.','site-internals' ),'users'),
                'discovery'=>array(__( 'Remove unnecessary discovery links','site-internals' ),__( 'Remove native RSD and Windows Live Writer discovery tags where present.','site-internals' ),'link'),
            ),
            __( 'Files & directories','site-internals' )=>array(
                'directory_listing'=>array(__( 'Prevent directory listing','site-internals' ),__( 'Disable server directory indexes. This must be enforced by the web server.','site-internals' ),'folder'),
                'upload_execution'=>array(__( 'Prevent PHP execution in uploads','site-internals' ),__( 'Have the web server deny executable requests within the upload directory.','site-internals' ),'lock'),
                'sensitive_files'=>array(__( 'Protect sensitive files','site-internals' ),__( 'Have the web server deny public access to configuration, hidden VCS, debug and backup files.','site-internals' ),'shield'),
            ),
            __( 'HTTP security','site-internals' )=>array(
                'hsts'=>array(__( 'Strict Transport Security','site-internals' ),__( 'Add a five-minute HSTS policy on HTTPS WordPress responses if no policy exists. Browsers retain it until expiry. No preload or subdomain policy.','site-internals' ),'lock'),
                'frame'=>array(__( 'Frame protection','site-internals' ),__( 'Set SAMEORIGIN if no frame header exists. External embedding may stop working.','site-internals' ),'shield'),
                'nosniff'=>array(__( 'Content-type protection','site-internals' ),__( 'Set X-Content-Type-Options: nosniff on supported WordPress responses.','site-internals' ),'shield'),
                'referrer'=>array(__( 'Referrer policy','site-internals' ),__( 'Set strict-origin-when-cross-origin if no referrer policy exists.','site-internals' ),'link'),
            ),
        );
    }

    /**
     * Fields.
     *
     * @param array  $state State.
     * @param string $operation Operation.
     * @param string $id Id.
     */
    private static function fields(array $state,string $operation,string $id=''): void
    {
        ?><input type="hidden" name="action" value="wpi_security"><input type="hidden" name="wpi_security_action" value="<?php echo esc_attr( $operation ); ?>"><input type="hidden" name="wpi_security_id" value="<?php echo esc_attr( $id ); ?>"><input type="hidden" name="wpi_security_revision" value="<?php echo esc_attr( Policy::revision( $state ) ); ?>">
        <?php
        wp_nonce_field( 'wpi_security','wpi_security_nonce',false );
    }
    /**
     * Handle.
     */
    public static function handle(): void
    {
        if (!Policy::allowed()) {
wp_die( esc_html__( 'Security settings are restricted.','site-internals' ),'',array('response'=>403) );
return;}
        if (!RequestInput::check_post_nonce( 'wpi_security','wpi_security_nonce' )) {
return;
        }
        $op=RequestInput::post( 'wpi_security_action','' );
$id=RequestInput::post( 'wpi_security_id','' );
$revision=RequestInput::post( 'wpi_security_revision','' );
$slug=RequestInput::post( 'wpi_security_slug','' );
        $enabled=RequestInput::post( 'wpi_security_enabled','0' );
        $result='invalid';
        if (is_string( $op )&&is_string( $id )&&is_string( $revision )&&is_string( $slug )&&is_string( $enabled )) {
$result=Policy::mutate( $revision,$op,$id,$enabled,$slug );
        }
        require_once __DIR__.'/class-navigation.php';
        $item=is_string( $id )&&in_array( $id,Policy::IDS,true )?'&wpi_security_item='.$id:'';
        if ($item&&in_array( $op,array('toggle','alias_path'),true )) {
$item.='&wpi_security_kind='.$op;
        }
        Navigation::complete( admin_url( 'admin.php?page=wp-internals&wpi_view=security&wpi_security_result='.$result.$item ) );
    }
    /**
     * Server message.
     *
     * @param string $status Status.
     * @return string
     */
    private static function server_message(string $status): string
    {
        $messages=array(
            'host_layout'=>__( 'This host or WordPress layout does not support automatic root server rules.','site-internals' ),
            'host_file'=>__( 'The existing root .htaccess or its directory is not safely writable.','site-internals' ),
            'asset_layout'=>__( 'The source uses a non-standard or unsupported directory layout.','site-internals' ),
            'path_conflict'=>__( 'Choose a unique, unreserved path that is not already in use.','site-internals' ),
            'drift'=>__( 'Site Internals could not identify a single complete rule section. Check its BEGIN and END markers.','site-internals' ),
            'probe_preflight'=>__( 'The original static resource or preliminary public request could not be verified. No rule was installed.','site-internals' ),
            'rule_write'=>__( 'The host did not permit a safe server-rule replacement. The previous configuration was retained or restored.','site-internals' ),
            'control_unverified'=>__( 'The public control resource could not be verified after the server change. The previous configuration was restored.','site-internals' ),
            'alias_network'=>__( 'The server could not reach the new asset URL. The previous configuration was restored.','site-internals' ),
            'alias_not_found'=>__( 'The web server returned 404 for the new path. The previous configuration was restored.','site-internals' ),
            'alias_denied'=>__( 'The web server denied the new path. The previous configuration was restored.','site-internals' ),
            'alias_unverified'=>__( 'The new URL did not return the same static resource as the original. The previous configuration was restored.','site-internals' ),
            'restricted'=>__( 'Automatic server configuration is unavailable.','site-internals' ),
        );
        return $messages[$status]??'';
    }
    /**
     * Explanation.
     *
     * @param string $id Id.
     * @param array  $state State.
     * @param bool   $intact Intact.
     * @return string
     */
    private static function explanation(string $id,array $state,bool $intact): string
    {
        if (isset( Policy::ALIASES[$id] )||in_array( $id,Policy::HOST,true )) {
            $status=ServerRules::status( $id,$state );
            if ('available' !== $status) {
return self::server_message( $status );
            }
            if (isset( Policy::ALIASES[$id] )) {
                if (in_array( $id,$state['managed'],true )) {
return __( 'Original URLs stay available.','site-internals' );
                }
                return in_array( $id,$state['alias_path_staged'],true )
                    ?($intact?__( 'Rule prepared but inactive. Original URLs stay available.','site-internals' ):__( 'Path saved. The next path or server-control change will refresh the rule.','site-internals' ))
                    :__( 'No rule prepared yet. Save a path or turn on the switch to prepare it.','site-internals' );
            }
            return __( 'Site Internals installs and checks its own reversible server rule on activation. Verification covers a limited synthetic request.','site-internals' );
        }
        if ('rate' === $id||'lockout' === $id) {
return __( 'Select a trusted client address source below. Limits fail open if the address, bounded counter or database lock is unavailable.','site-internals' );
        }
        if ('login_url' === $id) {
return __( 'Configure the slug, verify the route, then enable. Verification confirms reachability only, not a successful login. Retain hosting-panel access for recovery.','site-internals' );
        }
        if ('admin_https' === $id||'hsts' === $id) {
return __( 'Requires an HTTPS administration request and HTTPS site configuration; confirm certificate and proxy behavior first.','site-internals' );
        }
        return '';
    }
    /**
     * Render.
     *
     * @param callable $icon Icon.
     */
    public static function render(callable $icon): void
    {
        $allowed=Policy::allowed();
$state=$allowed?Policy::confirmed():Policy::blank();
$valid=$allowed&&Policy::valid( $state );
        $intact=$allowed&&ServerRules::matches( $state );
$configured=count( $state['rules'] );
$enabled=0;
foreach (array_keys( $state['rules'] ) as $id) {
if (Policy::effective( $state,$id )&&(!in_array( $id,ServerRules::ids(),true )||$intact)) {
++$enabled;
        }
}
        $result=RequestInput::get( 'wpi_security_result','' );
$item_result=RequestInput::get( 'wpi_security_item','' );
$item_kind=RequestInput::get( 'wpi_security_kind','' );
        $messages=array('saved'=>__( 'Settings saved.','site-internals' ),'stale'=>__( 'Settings changed in another request. Review before retrying.','site-internals' ),'review'=>__( 'Nothing was applied. Complete the required configuration or recovery review first.','site-internals' ),'busy'=>__( 'Another operation is in progress or the database lock is unavailable. No settings were changed.','site-internals' ),'invalid'=>__( 'Nothing was applied. Review the selected settings.','site-internals' ),'unconfirmed'=>__( 'The saved configuration could not be confirmed. Reload before retrying.','site-internals' ),'restricted'=>__( 'The host does not permit the required operation or the preliminary check failed. The rule was not enabled.','site-internals' ),'drift'=>__( 'Site Internals could not identify a single complete rule section. Check its BEGIN and END markers; other server rules were left untouched.','site-internals' ),'verification_failed'=>__( 'Verification failed. The previous configuration was retained or restored.','site-internals' ),'recovery'=>__( 'Automatic recovery could not be confirmed. Review the managed server-rule block before retrying.','site-internals' ));
        foreach (array('host_layout','host_file','asset_layout','path_conflict','probe_preflight','rule_write','control_unverified','alias_network','alias_not_found','alias_denied','alias_unverified') as $code) {
$messages[$code]=self::server_message( $code );
        }
        ?>
        <section id="wpi-security" class="wpi-opt-workspace" data-wpi-security data-security-result="<?php echo esc_attr( is_string( $result )&&isset( $messages[$result] )?$result:'' ); ?>" data-security-result-item="<?php echo esc_attr( in_array( $item_result,Policy::IDS,true )?$item_result:'' ); ?>">
            <header class="wpi-opt-heading">
                <div class="wpi-module-intro"><span class="wpi-module-icon"><?php $icon( 'shield' ); ?></span><div><h2><?php esc_html_e( 'WordPress Security','site-internals' ); ?></h2><p class="wpi-muted"><?php esc_html_e( 'Opt-in native hardening controls. Changes are saved automatically.','site-internals' ); ?></p></div></div>
                <?php
                if ($allowed) :
?>
<form method="post" class="wpi-opt-actions" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><?php self::fields( $state,'restore' ); ?><button type="submit">
<?php
$icon( 'refresh' );
esc_html_e( 'Restore defaults','site-internals' );
?>
</button></form><?php endif; ?>
            </header>
            <?php
            if (!$allowed) :
?>
<p class="panel"><?php esc_html_e( 'These controls require a permitted administrator on a single-site installation.','site-internals' ); ?></p>
<?php
return;
endif;
?>
            <p data-security-save-status role="status" aria-live="polite" class="wpi-muted"><?php esc_html_e( 'Automatic saving requires JavaScript.','site-internals' ); ?></p>
            <?php
            if (is_string( $result )&&isset( $messages[$result] )&&!in_array( $item_result,Policy::IDS,true )) :
?>
<div class="wpi-notice" role="status" 
<?php
if ('saved' === $result) :
?>
data-wpi-success<?php endif; ?>><p><?php echo esc_html( $messages[$result] ); ?></p></div><?php endif; ?>
            <?php
            if (Policy::bypass()||($configured&&!$valid)) :
?>
<p class="wpi-notice"><?php esc_html_e( 'WordPress security runtime is bypassed or site identity changed. Managed server rules may remain in effect. Restore defaults or review recovery.','site-internals' ); ?></p><?php endif; ?>
            <?php
            if (Policy::has_server_block( $state )&&!$intact) :
?>
<p class="wpi-notice"><?php esc_html_e( 'The managed rules do not match the saved settings. The next path or server-control change will refresh the Site Internals section; other sections remain unchanged.','site-internals' ); ?></p><?php endif; ?>
            <div class="wpi-opt-summary"><section class="panel"><span class="wpi-module-icon"><?php $icon( 'settings' ); ?></span><div><p><?php esc_html_e( 'Security controls','site-internals' ); ?></p><strong><?php echo esc_html( (string) count( Policy::IDS ) ); ?></strong></div></section><section class="panel"><span class="wpi-module-icon"><?php $icon( 'check' ); ?></span><div><p><?php esc_html_e( 'Enabled controls','site-internals' ); ?></p><strong><?php echo esc_html( (string) $enabled ); ?></strong></div></section></div>
            <?php
            $index=0;
foreach (self::catalogue() as $heading=>$items) :
++$index;
?>
                <details id="wpi-security-group-<?php echo esc_attr( (string) $index ); ?>" class="panel wpi-opt-group wpi-security-group" 
                <?php
                if ($index<=2) :
?>
open<?php endif; ?>>
                    <summary class="wpi-security-summary"><span>
                    <?php
                    $icon( 'layers' );
echo esc_html( $heading );
?>
</span></summary>
                    <?php
                    foreach ($items as $id=>$item) :
$on=isset( $state['rules'][$id] );
$server=in_array( $id,ServerRules::ids(),true );
$active=Policy::effective( $state,$id )&&(!$server||$intact);
$available=$on||Policy::available( $id,$state );
$row_message=$item_result===$id&&is_string( $result )&&isset( $messages[$result] )?$messages[$result]:'';
$server_status=$server?ServerRules::status( $id,$state ):'';
?>
                        <form class="wpi-opt-row wpi-security-row" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-security-toggle>
                            <?php self::fields( $state,'toggle',$id ); ?>
                            <div class="wpi-opt-row-icon"><?php $icon( $item[2] ); ?></div>
                            <label class="wpi-opt-name" for="wpi-security-<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $item[0] ); ?></label>
                            <div class="wpi-opt-description"><p id="wpi-security-help-<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $item[1] ); ?></p>
                            <?php
                            if (!$available||$server||in_array( $id,array('login_url','rate','lockout'),true )||($on&&!$active)) :
?>
<p class="wpi-muted"><?php echo esc_html( ($on&&!$active?__( 'Configured; enforcement not confirmed. ','site-internals' ):'').self::explanation( $id,$state,$intact ).($on&&$active&&$server?' '.__( 'Last activation verified the managed rule; current enforcement is not continuously tested.','site-internals' ):'') ); ?></p><?php endif; ?>
<?php
if ('' !== $row_message&&'saved' !== $result) :
?>
<p class="wpi-muted" role="status"><?php echo esc_html( $row_message ); ?></p><?php endif; ?></div>
                            <div class="wpi-opt-switch-cell"><label class="wpi-opt-toggle"><input role="switch" type="checkbox" id="wpi-security-<?php echo esc_attr( $id ); ?>" name="wpi_security_enabled" value="1" aria-describedby="wpi-security-help-<?php echo esc_attr( $id ); ?>" <?php checked( $on ); ?> <?php disabled( !$available ); ?> data-security-confirmed="<?php echo esc_attr( $on?'1':'0' ); ?>" 
                            <?php
                            if ($server) :
?>
data-security-availability="<?php echo esc_attr( $server_status ); ?>"<?php endif; ?>><span class="wpi-opt-switch" aria-hidden="true"></span><span class="wpi-opt-toggle-off"><?php esc_html_e( 'Off','site-internals' ); ?></span><span class="wpi-opt-toggle-on"><?php esc_html_e( 'On','site-internals' ); ?></span></label><span data-security-switch-status class="wpi-opt-switch-status" role="status" aria-live="polite" 
<?php
if ('' !== $row_message) :
?>
data-tone="<?php echo esc_attr( 'saved' === $result?($on?'active':'configuration'):'notSaved' ); ?>"<?php endif; ?>
<?php
if ('' !== $row_message&&'saved' === $result) :
?>
data-wpi-security-success<?php endif; ?>>
<?php
if ('' !== $row_message) {
echo esc_html( 'saved' !== $result?__( 'Not saved','site-internals' ):('alias_path' === $item_kind?__( 'Path saved','site-internals' ):($on?__( 'Active','site-internals' ):__( 'Disabled','site-internals' ))) );}
?>
</span>
<?php
if ($available) :
?>
<noscript><button type="submit"><?php esc_html_e( 'Apply','site-internals' ); ?></button></noscript><?php endif; ?></div>
                        </form>
                        <?php if ('login_url' === $id) : ?>
                            <form method="post" class="wpi-security-login" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-security-slug>
                                <?php self::fields( $state,'slug' ); ?>
                                <label for="wpi-security-slug"><?php esc_html_e( 'Custom login slug','site-internals' ); ?></label>
                                <input id="wpi-security-slug" name="wpi_security_slug" type="text" value="<?php echo esc_attr( $state['slug'] ); ?>" maxlength="63" pattern="[a-z][a-z0-9-]{2,62}" <?php disabled( $on||Policy::bypass() ); ?>>
                                <?php
                                if (!$on&&!Policy::bypass()) :
?>
<noscript><button type="submit"><?php esc_html_e( 'Apply','site-internals' ); ?></button></noscript><a data-wpi-native target="_blank" rel="noopener noreferrer" href="<?php echo esc_url( add_query_arg( 'wpi_login_probe',wp_create_nonce( 'wpi_login_probe_'.$state['slug'] ),home_url( '/'.$state['slug'].'/' ) ) ); ?>"><?php esc_html_e( 'Verify login route','site-internals' ); ?></a><span class="wpi-muted"><?php esc_html_e( 'Refresh this page after verification.','site-internals' ); ?></span><?php endif; ?>
                            </form>
                        <?php endif; ?>
                        <?php if (isset( Policy::ALIASES[$id] )) : ?>
                            <form method="post" class="wpi-security-login" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-security-slug>
                                <?php self::fields( $state,'alias_path',$id ); ?>
                                <span class="wpi-muted"><?php esc_html_e( 'Original path','site-internals' ); ?></span><code id="wpi-security-original-<?php echo esc_attr( $id ); ?>" data-security-original-path="<?php echo esc_attr( '/'.Policy::ALIASES[$id].'/' ); ?>"><?php echo esc_html( '/'.Policy::ALIASES[$id].'/' ); ?></code><span aria-hidden="true">→</span>
                                <label for="wpi-security-path-<?php echo esc_attr( $id ); ?>"><?php esc_html_e( 'Custom public path','site-internals' ); ?></label>
                                <span aria-hidden="true">/</span><input id="wpi-security-path-<?php echo esc_attr( $id ); ?>" name="wpi_security_slug" type="text" value="<?php echo esc_attr( $state['paths'][$id] ); ?>" maxlength="63" pattern="[a-z][a-z0-9-]{2,62}" required data-security-path <?php disabled( $on||Policy::bypass() ); ?>><span aria-hidden="true">/</span>
                                <?php
                                if (!$on&&!Policy::bypass()) :
?>
<noscript><button type="submit"><?php esc_html_e( 'Apply','site-internals' ); ?></button></noscript><span class="wpi-muted"><?php esc_html_e( 'Saving prepares the inactive rule. Enable the switch to verify and activate it.','site-internals' ); ?></span>
<?php
else :
?>
<span class="wpi-muted"><?php esc_html_e( 'Turn off the switch before editing the path.','site-internals' ); ?></span><?php endif; ?>
                            </form>
                        <?php endif; ?>
                        <?php if ('lockout' === $id) : ?>
                            <form method="post" class="wpi-security-login" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                                <?php self::fields( $state,'client' ); ?>
                                <label for="wpi-security-client"><?php esc_html_e( 'Client address source','site-internals' ); ?></label>
                                <select id="wpi-security-client" name="wpi_security_slug" <?php disabled( Policy::bypass() ); ?>>
                                    <option value="none" <?php selected( $state['client']['mode'],'none' ); ?>><?php esc_html_e( 'Not configured','site-internals' ); ?></option>
                                    <option value="direct" <?php selected( $state['client']['mode'],'direct' ); ?>><?php esc_html_e( 'Direct / securely normalized (I confirm)','site-internals' ); ?></option>
                                    <option value="cloudflare" <?php selected( $state['client']['mode'],'cloudflare' ); ?>><?php esc_html_e( 'Cloudflare (verify edge addresses)','site-internals' ); ?></option>
                                </select>
                                <button type="submit" <?php disabled( Policy::bypass() ); ?>><?php esc_html_e( 'Apply / refresh','site-internals' ); ?></button>
                                <span class="wpi-muted"><?php esc_html_e( 'Select Direct only when the server reliably provides the visitor address. Cloudflare verifies the connection peer against its published ranges; refresh within 30 days. Changing source disables both limits until re-enabled.','site-internals' ); ?></span>
                            </form>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </details>
            <?php endforeach; ?>
            <details class="panel wpi-security-guide">
                <summary><?php esc_html_e( 'Compatibility and emergency recovery','site-internals' ); ?></summary>
                <p><?php esc_html_e( 'Use Restore defaults to turn off all Site Internals security options and remove its managed server-rule section. If you cannot log in, use your hosting panel to deactivate the plugin. Normal WordPress deactivation removes its managed server rules; filesystem-only deactivation may leave them in place.','site-internals' ); ?></p>
                <p><?php esc_html_e( 'If automatic removal is unavailable, use your hosting file manager to remove only the Site Internals Security marker block from the root .htaccess, preserving every other directive. Site Internals refreshes only its marked section and preserves other plugins’ sections. Browser HSTS may remain cached until it expires.','site-internals' ); ?></p>
                <p><?php esc_html_e( 'Automatic server rules require a standard HTTPS single-site layout and compatible Apache/LiteSpeed configuration. Nginx-only, OpenLiteSpeed and restricted hosts require server-level support. No wp-config.php edit is needed.','site-internals' ); ?></p>
                <p><?php esc_html_e( 'Custom public paths apply to eligible static files in the standard WordPress directories shown above. Original URLs, stored content and physical files remain unchanged. Saved inactive rules are comments only. Review compatibility and clear affected caches after changing paths. Custom locations and handlers may still require host configuration.','site-internals' ); ?></p>
                <p><?php esc_html_e( 'Review diagnostic evidence in WordPress, Plugins & Themes and Site Health. Full Site Report includes configuration only; it does not expose the login slug, aliases or client identifiers.','site-internals' ); ?></p>
            </details>
            <p class="wpi-muted"><a href="<?php echo esc_url( admin_url( 'admin.php?page=wp-internals&wpi_view=core&wpi_category=core.audit_security' ) ); ?>"><?php esc_html_e( 'Security configuration diagnostics','site-internals' ); ?></a> · <a href="<?php echo esc_url( admin_url( 'admin.php?page=wp-internals&wpi_view=core&wpi_category=core.audit_vulnerabilities' ) ); ?>"><?php esc_html_e( 'Known vulnerabilities','site-internals' ); ?></a> · <a href="<?php echo esc_url( admin_url( 'admin.php?page=wp-internals&wpi_view=core&wpi_category=core.audit_integrity' ) ); ?>"><?php esc_html_e( 'Core integrity','site-internals' ); ?></a> · <a href="<?php echo esc_url( admin_url( 'admin.php?page=wp-internals&wpi_view=report' ) ); ?>"><?php esc_html_e( 'Full Site Report','site-internals' ); ?></a></p>
        </section>
        <?php
    }
}

