<?php
namespace UIBMS\WPInternals\Admin;
if (!defined('ABSPATH')) exit;
require_once dirname(__DIR__).'/Security/Policy.php';
require_once dirname(__DIR__).'/Support/RequestInput.php';
use UIBMS\WPInternals\Security\Policy;
use UIBMS\WPInternals\Support\RequestInput;

/** Single-page, native opt-in security controls. Shared optimizer presentation. */
final class SecurityView
{
    public static function catalogue(): array
    {
        return array(
            __('Core hardening','site-internals')=>array(
                'file_editor'=>array(__('Disable file editor','site-internals'),__('Prevent editing plugin and theme files through WordPress administration. Updates remain available.','site-internals'),'settings'),
                'xmlrpc'=>array(__('Restrict XML-RPC','site-internals'),__('Disable native XML-RPC methods, including pingbacks. Remote publishing and integrations may need these methods.','site-internals'),'lock'),
                'registration'=>array(__('Disable public registration','site-internals'),__('Disable native WordPress self-registration; third-party registration forms may have separate settings.','site-internals'),'users'),
                'debug'=>array(__('Prevent public debug output','site-internals'),__('Hide PHP error display after Site Internals loads. Earlier startup and server errors require hosting configuration.','site-internals'),'warning'),
                'admin_https'=>array(__('Enforce admin HTTPS','site-internals'),__('Require secure administration and login when this request and both configured site addresses already use HTTPS.','site-internals'),'lock')
            ),
            __('Login protection','site-internals')=>array(
                'login_url'=>array(__('Custom login URL','site-internals'),__('Use a verified alternate login route. Anonymous direct login/admin requests return 404; essential AJAX and form endpoints remain available. Review integrations and use the recovery constant if needed.','site-internals'),'link'),
                'rate'=>array(__('Login rate limiting','site-internals'),__('Limit native interactive login to five failures per client address in a fixed 60-second window. Requires trustworthy server client addresses.','site-internals'),'clock'),
                'lockout'=>array(__('Temporary login lockout','site-internals'),__('Limit native interactive login after ten failures in a fixed 15-minute window. Shared addresses can affect several users. No account lockout.','site-internals'),'lock'),
                'login_errors'=>array(__('Generic login errors','site-internals'),__('Return a generic message for native login errors without identifying which credentials failed.','site-internals'),'shield')
            ),
            __('URL customization','site-internals')=>array(
                'content'=>array(__('Content assets','site-internals'),__('Alias eligible public content assets outside the separately controlled plugin, theme and upload directories.','site-internals'),'folder'),
                'plugins'=>array(__('Plugin assets','site-internals'),__('Alias eligible public plugin assets; executable endpoints and directory URLs are unchanged.','site-internals'),'folder'),
                'themes'=>array(__('Theme assets','site-internals'),__('Alias eligible public theme assets; executable endpoints and directory URLs are unchanged.','site-internals'),'folder'),
                'uploads'=>array(__('Media assets','site-internals'),__('Alias eligible local media URLs; stored content and original files are unchanged.','site-internals'),'folder'),
                'includes'=>array(__('Core assets','site-internals'),__('Alias eligible public wp-includes assets; core files and executable routes are unchanged.','site-internals'),'folder')
            ),
            __('Information exposure','site-internals')=>array(
                'generator'=>array(__('Remove generator metadata','site-internals'),__('Remove the native WordPress generator tag and feed generator output.','site-internals'),'info'),
                'rest_users'=>array(__('Restrict public REST user enumeration','site-internals'),__('Restrict anonymous requests to native REST user listing and detail routes. Authenticated requests and other REST routes are unchanged.','site-internals'),'users'),
                'author'=>array(__('Restrict author enumeration','site-internals'),__('Reject anonymous numeric author query requests. Normal author archive URLs are unchanged.','site-internals'),'users'),
                'discovery'=>array(__('Remove unnecessary discovery links','site-internals'),__('Remove native RSD and Windows Live Writer discovery tags where present.','site-internals'),'link')
            ),
            __('Files & directories','site-internals')=>array(
                'directory_listing'=>array(__('Prevent directory listing','site-internals'),__('Disable server directory indexes. This must be enforced by the web server.','site-internals'),'folder'),
                'upload_execution'=>array(__('Prevent PHP execution in uploads','site-internals'),__('Have the web server deny executable requests within the upload directory.','site-internals'),'lock'),
                'sensitive_files'=>array(__('Protect sensitive files','site-internals'),__('Have the web server deny public access to configuration, hidden VCS, debug and backup files.','site-internals'),'shield')
            ),
            __('HTTP security','site-internals')=>array(
                'hsts'=>array(__('Strict Transport Security','site-internals'),__('Add a five-minute HSTS policy on HTTPS WordPress responses if no policy exists. Browsers retain it until expiry. No preload or subdomain policy.','site-internals'),'lock'),
                'frame'=>array(__('Frame protection','site-internals'),__('Set SAMEORIGIN if no frame header exists. External embedding may stop working.','site-internals'),'shield'),
                'nosniff'=>array(__('Content-type protection','site-internals'),__('Set X-Content-Type-Options: nosniff on supported WordPress responses.','site-internals'),'shield'),
                'referrer'=>array(__('Referrer policy','site-internals'),__('Set strict-origin-when-cross-origin if no referrer policy exists.','site-internals'),'link')
            )
        );
    }

    private static function fields(array $state,string $operation,string $id=''): void
    {
        ?><input type="hidden" name="action" value="wpi_security"><input type="hidden" name="wpi_security_action" value="<?php echo esc_attr($operation); ?>"><input type="hidden" name="wpi_security_id" value="<?php echo esc_attr($id); ?>"><input type="hidden" name="wpi_security_revision" value="<?php echo esc_attr(Policy::revision($state)); ?>"><?php wp_nonce_field('wpi_security','wpi_security_nonce',false);
    }
    public static function handle(): void
    {
        if (!Policy::allowed()) {wp_die(esc_html__('Security settings are restricted.','site-internals'),'',array('response'=>403));return;}
        if (!RequestInput::checkPostNonce('wpi_security','wpi_security_nonce')) return;
        $op=RequestInput::post('wpi_security_action','');$id=RequestInput::post('wpi_security_id','');$revision=RequestInput::post('wpi_security_revision','');$slug=RequestInput::post('wpi_security_slug','');
        $enabled=RequestInput::post('wpi_security_enabled','0');
        $result='invalid';
        if (is_string($op)&&is_string($id)&&is_string($revision)&&is_string($slug)&&is_string($enabled)) $result=Policy::mutate($revision,$op,$id,$enabled,$slug);
        require_once __DIR__.'/Navigation.php';
        Navigation::complete(admin_url('admin.php?page=wp-internals&wpi_view=security&wpi_security_result='.$result));
    }
    private static function explanation(string $id,array $state): string
    {
        if (isset(Policy::ALIASES[$id])) {
            $aliases=Policy::aliases();
            return isset($aliases[$id])?sprintf(__('Host-declared alias: /%s/. Enable only after the host has verified the internal static mapping and original-URL redirects.','site-internals'),$aliases[$id]):__('Ask the host to configure a static-only alias and original-URL redirects, then declare it in UIBMS_WPI_SECURITY_ALIASES in wp-config.php.','site-internals');
        }
        if ($id==='rate'||$id==='lockout') return __('Set UIBMS_WPI_SECURITY_DIRECT_CLIENT_IP to true only after confirming REMOTE_ADDR is the client address or has been securely normalized by your host. Limits fail open if the bounded counter or database lock is unavailable.','site-internals');
        if ($id==='login_url') return __('Configure the slug, verify the route, then enable. Verification confirms route reachability only, not a successful login. Keep wp-config.php access available for emergency recovery.','site-internals');
        if ($id==='admin_https'||$id==='hsts') return __('Requires an HTTPS administration request and HTTPS site configuration; confirm certificate and proxy behavior first.','site-internals');
        return '';
    }
    public static function render(callable $icon): void
    {
        $allowed=Policy::allowed();$state=$allowed?Policy::read():Policy::blank();$valid=$allowed&&Policy::valid($state);
        $host=$allowed?Policy::hostControls():array();$configured=count($state['rules']);$enabled=0;foreach (array_keys($state['rules']) as $id) if (Policy::effective($state,$id)) ++$enabled;
        $result=RequestInput::get('wpi_security_result','');
        $messages=array('saved'=>__('Settings saved.','site-internals'),'stale'=>__('Settings changed in another request. Review before retrying.','site-internals'),'review'=>__('Nothing was applied. Complete the required configuration or recovery review first.','site-internals'),'busy'=>__('Another operation is in progress or the database lock is unavailable. No settings were changed.','site-internals'),'invalid'=>__('Nothing was applied. Review the selected settings.','site-internals'),'unconfirmed'=>__('The saved configuration could not be confirmed. Reload before retrying.','site-internals'));
        ?>
        <section id="wpi-security" class="wpi-opt-workspace" data-wpi-security>
            <header class="wpi-opt-heading">
                <div class="wpi-module-intro"><span class="wpi-module-icon"><?php $icon('shield'); ?></span><div><h2><?php esc_html_e('WordPress Security','site-internals'); ?></h2><p class="wpi-muted"><?php esc_html_e('Opt-in native hardening controls. Changes are saved automatically.','site-internals'); ?></p></div></div>
                <?php if ($allowed): ?><form method="post" class="wpi-opt-actions" action="<?php echo esc_url(admin_url('admin-post.php')); ?>"><?php self::fields($state,'restore'); ?><button type="submit"><?php $icon('refresh'); esc_html_e('Restore defaults','site-internals'); ?></button></form><?php endif; ?>
            </header>
            <?php if (!$allowed): ?><p class="panel"><?php esc_html_e('These controls require a permitted administrator on a single-site installation.','site-internals'); ?></p><?php return; endif; ?>
            <p data-security-save-status role="status" aria-live="polite" class="wpi-muted"><?php esc_html_e('Automatic saving requires JavaScript.','site-internals'); ?></p>
            <?php if (is_string($result)&&isset($messages[$result])): ?><div class="wpi-notice" role="status" <?php if ($result==='saved'): ?>data-wpi-success<?php endif; ?>><p><?php echo esc_html($messages[$result]); ?></p></div><?php endif; ?>
            <?php if (Policy::bypass()||($configured&&!$valid)): ?><p class="wpi-notice"><?php esc_html_e('Security runtime is bypassed or site identity changed. Saved rules are not running. Restore defaults or review your recovery configuration.','site-internals'); ?></p><?php endif; ?>
            <div class="wpi-opt-summary"><section class="panel"><span class="wpi-module-icon"><?php $icon('settings'); ?></span><div><p><?php esc_html_e('Available controls','site-internals'); ?></p><strong><?php echo esc_html((string)count(Policy::IDS)); ?></strong></div></section><section class="panel"><span class="wpi-module-icon"><?php $icon('check'); ?></span><div><p><?php esc_html_e('Enabled controls','site-internals'); ?></p><strong><?php echo esc_html((string)$enabled); ?></strong></div></section></div>
            <?php $index=0;foreach (self::catalogue() as $heading=>$items): $index++; ?>
                <details id="wpi-security-group-<?php echo esc_attr((string)$index); ?>" class="panel wpi-opt-group wpi-security-group" <?php if ($index<=2): ?>open<?php endif; ?>>
                    <summary class="wpi-security-summary"><span><?php $icon('layers'); echo esc_html($heading); ?></span></summary>
                    <?php foreach ($items as $id=>$item): $on=isset($state['rules'][$id]);$hostOnly=in_array($id,Policy::HOST,true); ?>
                        <?php if ($hostOnly): ?>
                            <div class="wpi-opt-row wpi-security-row"><div class="wpi-opt-row-icon"><?php $icon($item[2]); ?></div><strong class="wpi-opt-name"><?php echo esc_html($item[0]); ?></strong><div class="wpi-opt-description"><p><?php echo esc_html($item[1]); ?></p></div><div class="wpi-opt-switch-cell"><?php echo esc_html(in_array($id,$host,true)?__('Host declared','site-internals'):__('Host setup required','site-internals')); ?></div></div>
                            <?php continue; ?>
                        <?php endif; ?>
                        <?php $available=$on||Policy::available($id,$state); ?>
                        <form class="wpi-opt-row wpi-security-row" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" data-security-toggle>
                            <?php self::fields($state,'toggle',$id); ?>
                            <div class="wpi-opt-row-icon"><?php $icon($item[2]); ?></div>
                            <label class="wpi-opt-name" for="wpi-security-<?php echo esc_attr($id); ?>"><?php echo esc_html($item[0]); ?></label>
                            <div class="wpi-opt-description"><p id="wpi-security-help-<?php echo esc_attr($id); ?>"><?php echo esc_html($item[1]); ?></p><?php if (!$available||isset(Policy::ALIASES[$id])||in_array($id,array('login_url','rate','lockout'),true)||($on&&!Policy::effective($state,$id))): ?><p class="wpi-muted"><?php echo esc_html(($on&&!Policy::effective($state,$id)?__('Configured but inactive. ','site-internals'):'').self::explanation($id,$state)); ?></p><?php endif; ?></div>
                            <div class="wpi-opt-switch-cell"><label class="wpi-opt-toggle"><input role="switch" type="checkbox" id="wpi-security-<?php echo esc_attr($id); ?>" name="wpi_security_enabled" value="1" aria-describedby="wpi-security-help-<?php echo esc_attr($id); ?>" <?php checked($on); ?> <?php disabled(!$available); ?> data-security-confirmed="<?php echo esc_attr($on?'1':'0'); ?>"><span class="wpi-opt-switch" aria-hidden="true"></span><span class="wpi-opt-toggle-off"><?php esc_html_e('Off','site-internals'); ?></span><span class="wpi-opt-toggle-on"><?php esc_html_e('On','site-internals'); ?></span></label><span data-security-switch-status class="wpi-opt-switch-status" role="status" aria-live="polite"></span><?php if ($available): ?><noscript><button type="submit"><?php esc_html_e('Apply','site-internals'); ?></button></noscript><?php endif; ?></div>
                        </form>
                        <?php if ($id==='login_url'): ?>
                            <form method="post" class="wpi-security-login" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" data-security-slug>
                                <?php self::fields($state,'slug'); ?>
                                <label for="wpi-security-slug"><?php esc_html_e('Custom login slug','site-internals'); ?></label>
                                <input id="wpi-security-slug" name="wpi_security_slug" type="text" value="<?php echo esc_attr($state['slug']); ?>" maxlength="63" pattern="[a-z][a-z0-9-]{2,62}" <?php disabled($on||Policy::bypass()); ?>>
                                <?php if (!$on&&!Policy::bypass()): ?><noscript><button type="submit"><?php esc_html_e('Apply','site-internals'); ?></button></noscript><a data-wpi-native target="_blank" rel="noopener noreferrer" href="<?php echo esc_url(add_query_arg('wpi_login_probe',wp_create_nonce('wpi_login_probe_'.$state['slug']),home_url('/'.$state['slug'].'/'))); ?>"><?php esc_html_e('Verify login route','site-internals'); ?></a><span class="wpi-muted"><?php esc_html_e('Refresh this page after verification.','site-internals'); ?></span><?php endif; ?>
                            </form>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    <?php if ($index===5): ?><p class="wpi-security-login wpi-muted"><?php esc_html_e('Host controls are declared with UIBMS_WPI_SECURITY_SERVER_CONTROLS in wp-config.php after the hosting provider verifies them. Site Internals does not edit server configuration.','site-internals'); ?></p><?php endif; ?>
                </details>
            <?php endforeach; ?>
            <details class="panel wpi-security-guide">
                <summary><?php esc_html_e('Compatibility and emergency recovery','site-internals'); ?></summary>
                <p><?php esc_html_e('To disable all Site Internals security runtime rules, add the following constant above the WordPress bootstrap in wp-config.php. Removing it allows saved rules to run again; restore defaults before removing the bypass if necessary. Host rules and HSTS cached by browsers must be reverted separately.','site-internals'); ?></p>
                <code>define('UIBMS_WPI_SECURITY_BYPASS', true);</code>
                <p><?php esc_html_e('Host aliases require static-only internal mappings, original public asset redirects, no executable path aliases, independent rollback, and a standard single-site root layout. Example host declarations (only after verification):','site-internals'); ?></p>
                <code>define('UIBMS_WPI_SECURITY_ALIASES', array('uploads' =&gt; 'media'));</code>
                <p><code>define('UIBMS_WPI_SECURITY_SERVER_CONTROLS', array('directory_listing', 'upload_execution', 'sensitive_files'));</code></p>
                <p><?php esc_html_e('These declarations do not install or verify server rules. A host must check collisions, HTTPS, static file handling, redirects, caches and CDN behavior before enabling aliases. Disable aliases and revert the host redirects together.','site-internals'); ?></p>
                <p><?php esc_html_e('Review diagnostic evidence in WordPress, Plugins & Themes and Site Health. Full Site Report includes configuration only; it does not expose the login slug, aliases or client identifiers.','site-internals'); ?></p>
            </details>
            <p class="wpi-muted"><a href="<?php echo esc_url(admin_url('admin.php?page=wp-internals&wpi_view=core&wpi_category=core.audit_security')); ?>"><?php esc_html_e('Security configuration diagnostics','site-internals'); ?></a> · <a href="<?php echo esc_url(admin_url('admin.php?page=wp-internals&wpi_view=core&wpi_category=core.audit_vulnerabilities')); ?>"><?php esc_html_e('Known vulnerabilities','site-internals'); ?></a> · <a href="<?php echo esc_url(admin_url('admin.php?page=wp-internals&wpi_view=core&wpi_category=core.audit_integrity')); ?>"><?php esc_html_e('Core integrity','site-internals'); ?></a> · <a href="<?php echo esc_url(admin_url('admin.php?page=wp-internals&wpi_view=report')); ?>"><?php esc_html_e('Full Site Report','site-internals'); ?></a></p>
        </section>
        <?php
    }
}
