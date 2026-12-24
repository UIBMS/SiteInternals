<?php
/**
 * Optimization policy view definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

if (!defined( 'ABSPATH' )) {
exit;
}
require_once dirname( __DIR__ ).'/Optimization/class-policysettings.php';
require_once __DIR__.'/class-optimizationresources.php';
require_once __DIR__.'/class-optimizationscopeview.php';
require_once dirname( __DIR__ ).'/Support/class-requestinput.php';
use UIBMS\WPInternals\Optimization\PolicySettings as Policy;
use UIBMS\WPInternals\Optimization\Settings;
use UIBMS\WPInternals\Support\RequestInput;

/**
 * Optimization policy view class.
 */
final class OptimizationPolicyView
{
    /**
     * Link.
     *
     * @param string $section Section.
     * @param string $result Result.
     * @return string
     */
    private static function link(string $section,string $result=''): string
    {
        return admin_url( 'admin.php?page=wp-internals&wpi_view=optimization&wpi_opt_section=core'.('' !== $result?'&wpi_policy_result='.$result:'') );
    }

    /**
     * Catalogue.
     *
     * @return array
     */
    private static function catalogue(): array
    {
        return array(
            __( 'Frontend assets','site-internals' )=>array(
                'emoji'=>array(__( 'Disable legacy emoji assets','site-internals' ),__( 'Skip native emoji detection and compatibility assets on eligible public content.','site-internals' ),'frontend'),
                'embeds'=>array(__( 'Disable unused embeds','site-internals' ),__( 'Skip the native embed script only when no embed markup or dependent asset is detected.','site-internals' ),'frontend'),
                'dashicons'=>array(__( 'Optimize Dashicons','site-internals' ),__( 'Skip unreferenced Dashicons for anonymous visitors; review icon appearance.','site-internals' ),'frontend'),
                'migrate'=>array(__( 'Remove jQuery Migrate','site-internals' ),__( 'Remove the native compatibility dependency only when no separate registered dependency requires it. Older scripts can break.','site-internals' ),'frontend'),
            ),
            __( 'Block editor assets','site-internals' )=>array(
                'blocks'=>array(__( 'Conditional block assets','site-internals' ),__( 'Use native separate core block assets where no conflicting filter is present.','site-internals' ),'layers'),
                'global_styles'=>array(__( 'Global block styles','site-internals' ),__( 'Omit native global styles only on a reviewed classic-theme page without blocks or theme.json. Styling can change.','site-internals' ),'layers'),
            ),
            __( 'Content management','site-internals' )=>array(
                'revisions'=>array(__( 'Limit post revisions','site-internals' ),__( 'Native limit for normal posts and pages on future edits. Keep a current restorable backup: older revisions may be permanently deleted on future edits, and turning this off cannot recover them.','site-internals' ),'clock'),
                'autosave'=>array(__( 'Autosave interval','site-internals' ),__( 'Change the default autosave interval in compatible post/page block editors only. Classic editor is unchanged.','site-internals' ),'clock'),
            ),
            __( 'Background activity','site-internals' )=>array(
                'heartbeat_admin'=>array(__( 'Administration Heartbeat','site-internals' ),__( 'Adjust existing polling on the WordPress Dashboard only. Editor locking and other admin screens are untouched.','site-internals' ),'brand'),
                'heartbeat_front'=>array(__( 'Frontend Heartbeat','site-internals' ),__( 'Adjust existing Heartbeat polling on the reviewed anonymous public page; never enqueue Heartbeat.','site-internals' ),'brand'),
            ),
        );
    }

    /**
     * Allowed.
     *
     * @return bool
     */
    private static function allowed(): bool {
return OptimizationResources::permitted();}

    /**
     * Handle.
     */
    public static function handle(): void
    {
        if (!self::allowed()) {
wp_die( esc_html__( 'Optimization settings are restricted.','site-internals' ),'',array('response'=>403) );
return;}
        if (!RequestInput::check_post_nonce( 'wpi_opt_policy','wpi_policy_nonce' )) {
return;
        }
        $section=RequestInput::post( 'wpi_policy_section','' );
        if (!is_string( $section )||!in_array( $section,Policy::SECTIONS,true )) {
wp_die( esc_html__( 'Invalid optimization section.','site-internals' ),'',array('response'=>400) );
return;}
        $old=Policy::read();
$next=$old;
$config=$old[$section];
$action=RequestInput::post( 'wpi_policy_action','' );
        $revision=RequestInput::post( 'wpi_policy_revision','' );
        if (!is_string( $revision )||!hash_equals( Policy::fingerprint( $old ),$revision )) {
self::redirect( $section,'stale' );
return;}
        if ('restore' === $action) {
$next[$section]=Policy::blank();
        } elseif ('pause' === $action) {
$next[$section]['paused']=true;
        } elseif ('save' === $action) {
            $selected=RequestInput::post_list( 'wpi_policy_enabled',10 );
$values=RequestInput::post_list( 'wpi_policy_value',10 );
            if (!is_array( $selected )||!is_array( $values )) {
self::redirect( $section,'invalid' );
return;}
            $rules=array();
            foreach ($selected as $id=>$flag) {
                if (!is_string( $id )||'1' !== $flag||!in_array( $id,Policy::ids( $section ),true )) {
self::redirect( $section,'invalid' );
return;}
                $value=$values[$id]??'1';
                if (!is_string( $value )) {
self::redirect( $section,'invalid' );
return;}
                $rule=Policy::value( $section,$id,$value );
                if (null === $rule) {
self::redirect( $section,'invalid' );
return;}
                $rules[$id]=$rule;
            }
            $config=Policy::blank();
            if ($rules) {
                if (Settings::bypass()) {
self::redirect( $section,'review' );
return;}
                if (Policy::needs_page( $section,$rules )) {
                    $scope=OptimizationScopeView::submitted( 'wpi_policy_',$old[$section] );
                    if (null === $scope) {
self::redirect( $section,'review' );
return;}
                    $config=array_replace( $config,$scope );
                }
                ksort( $rules,SORT_STRING );
$config['rules']=$rules;
$config['context']=Settings::context();
            }
            $next[$section]=$config;
        } else {
self::redirect( $section,'invalid' );
return;}
        if (Policy::save( $old,$next,$section,$action )) {
self::redirect( $section,'saved',Policy::fingerprint( $next ) );
        } else {
self::redirect( $section,'unconfirmed' );
        }
    }

    /**
     * Redirect.
     *
     * @param string $section Section.
     * @param string $code Code.
     * @param string $revision Revision.
     */
    private static function redirect(string $section,string $code,string $revision=''): void
    {
        require_once __DIR__.'/class-navigation.php';
        Navigation::complete( self::link( $section,$code ),array('revision'=>$revision) );
    }

    /**
     * Fields.
     *
     * @param array  $all All.
     * @param string $section Section.
     */
    private static function fields(array $all,string $section): void
    {
        ?><input type="hidden" name="action" value="wpi_opt_policy"><input type="hidden" name="wpi_policy_section" value="<?php echo esc_attr( $section ); ?>"><input type="hidden" name="wpi_policy_revision" value="<?php echo esc_attr( Policy::fingerprint( $all ) ); ?>">
        <?php
        wp_nonce_field( 'wpi_opt_policy','wpi_policy_nonce',false );
    }

    /**
     * Render.
     *
     * @param callable $icon Icon.
     */
    public static function render(callable $icon): void
    {
        $section='core';
        $all=Policy::read();
$config=$all[$section];
$rules=$config['rules'];
$allowed=self::allowed();
        $active=Policy::context_valid( $config );
        $enabled=0;
foreach ($rules as $id=>$value) {
if ($active&&(!Policy::needs_page( $section,array($id=>$value) )||Policy::page_valid( $config ))) {
++$enabled;
        }
}
        $result=RequestInput::get( 'wpi_policy_result','' );
        $messages=array('saved'=>__( 'Settings saved. Clear affected page caches manually if required.','site-internals' ),'stale'=>__( 'Settings changed in another request. Review before retrying.','site-internals' ),'invalid'=>__( 'Nothing was applied. Review the selected settings.','site-internals' ),'review'=>__( 'Nothing was applied. Select an eligible page when needed. Emergency bypass must be off.','site-internals' ),'unconfirmed'=>__( 'The saved configuration could not be confirmed. Review before retrying.','site-internals' ));
        ?>
        <section id="wpi-policy-optimization" data-opt-policy-section="<?php echo esc_attr( $section ); ?>" data-opt-policy-count="<?php echo esc_attr( count( $rules ) ); ?>" class="wpi-opt-workspace">
            <header class="wpi-opt-heading">
                <div class="wpi-module-intro"><span class="wpi-module-icon"><?php $icon( 'optimization' ); ?></span><div><h2><?php echo esc_html( __( 'Core Optimization','site-internals' ) ); ?></h2><p class="wpi-muted"><?php esc_html_e( 'Opt-in native controls. Off restores the site’s existing behavior; previously deleted revisions cannot be restored.','site-internals' ); ?></p></div></div>
                <?php
                if ($allowed) :
?>
<form method="post" class="wpi-opt-actions" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><?php self::fields( $all,$section ); ?>
<?php
if ($rules&&$active&&(!Policy::needs_page( $section,$rules )||Policy::page_valid( $config ))) :
?>
<button type="submit" name="wpi_policy_action" value="pause"><?php esc_html_e( 'Pause optimization','site-internals' ); ?></button>
<?php
elseif ($rules) :
?>
<button type="button" data-opt-resume><?php esc_html_e( 'Resume','site-internals' ); ?></button><?php endif; ?><button type="submit" name="wpi_policy_action" value="restore">
<?php
$icon( 'refresh' );
esc_html_e( 'Restore defaults','site-internals' );
?>
</button></form><?php endif; ?>
            </header>
            <?php
            if ($allowed) :
?>
<p data-opt-autosave-status role="status" aria-live="polite" class="wpi-muted"><?php esc_html_e( 'Automatic saving requires JavaScript.','site-internals' ); ?></p><?php endif; ?>
            <?php
            if (is_string( $result )&&isset( $messages[$result] )) :
?>
<div data-opt-result class="wpi-notice" role="status"><p><?php echo esc_html( $messages[$result] ); ?></p></div><?php endif; ?>
            <div class="wpi-opt-summary"><section class="panel"><span class="wpi-module-icon"><?php $icon( 'settings' ); ?></span><div><p><?php esc_html_e( 'Available controls','site-internals' ); ?></p><strong><?php echo esc_html( $allowed?count( Policy::ids( $section ) ):0 ); ?></strong></div></section><section class="panel"><span class="wpi-module-icon"><?php $icon( 'check' ); ?></span><div><p><?php esc_html_e( 'Enabled controls','site-internals' ); ?></p><strong><?php echo esc_html( $allowed?$enabled:0 ); ?></strong></div></section></div>
            <?php
            if (!$allowed) :
?>
<p class="panel"><?php esc_html_e( 'These controls require a permitted administrator on a single-site installation.','site-internals' ); ?></p>
<?php
return;
endif;
?>
            <?php
            if ($rules&&(!$active||(Policy::needs_page( $section,$rules )&&!Policy::page_valid( $config )))) :
?>
<p data-opt-state class="wpi-notice"><?php esc_html_e( 'Some configured rules are paused or their site/page has changed. Review the configuration and use Resume to apply it again.','site-internals' ); ?></p><?php endif; ?>
            <form method="post" class="wpi-opt-form" data-policy-nonce="<?php echo esc_attr( wp_create_nonce( 'wpi_opt_resources' ) ); ?>" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                <?php self::fields( $all,$section ); ?>
                <?php OptimizationScopeView::render( 'wpi_policy_',$config,'core' === $section ); ?>
                <?php foreach (self::catalogue() as $heading=>$items) : ?>
                    <section class="panel wpi-opt-group">
                        <h3>
                        <?php
                        $icon( 'layers' );
echo esc_html( $heading );
?>
</h3>
                        <?php
                        foreach ($items as $id=>$item) :
$on=isset( $rules[$id] );
$choices=Policy::choices( $id );
?>
                            <div class="wpi-opt-row wpi-policy-row" data-policy-row="<?php echo esc_attr( $id ); ?>">
                                <div class="wpi-opt-row-icon"><?php $icon( $item[2] ); ?></div>
                                <label class="wpi-opt-name" for="wpi-policy-<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $item[0] ); ?></label>
                                <div class="wpi-opt-description"><p id="wpi-policy-help-<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $item[1] ); ?></p></div>
                                <?php
                                if ($choices) :
?>
<label class="wpi-opt-picker"><span class="screen-reader-text"><?php echo esc_html( $item[0] ); ?></span><select name="wpi_policy_value[<?php echo esc_attr( $id ); ?>]">
<?php
foreach ($choices as $choice) :
?>
<option value="<?php echo esc_attr( $choice ); ?>" <?php selected( $rules[$id]??$choices[0],$choice ); ?>>
<?php
                                echo esc_html(
                                    'revisions' === $id?sprintf(
                                    /* translators: Number of retained post revisions. */
                                        __( '%s revisions','site-internals' ),
                                        $choice
                                    ):sprintf(
                                    /* translators: Interval in seconds. */
                                        __( '%s seconds','site-internals' ),
                                        $choice
                                    )
                                );
                    ?>
                    </option><?php endforeach; ?></select></label>
                                <?php endif; ?>
                                <div class="wpi-opt-switch-cell"><label class="wpi-opt-toggle"><input role="switch"
                                <?php
                                if (Policy::needs_page( $section,array($id=>'1') )) :
?>
data-opt-scope-required<?php endif; ?>  type="checkbox" id="wpi-policy-<?php echo esc_attr( $id ); ?>" name="wpi_policy_enabled[<?php echo esc_attr( $id ); ?>]" value="1" aria-describedby="wpi-policy-help-<?php echo esc_attr( $id ); ?>"<?php checked( $on ); ?>><span class="wpi-opt-switch" aria-hidden="true"></span><span class="wpi-opt-toggle-off"><?php esc_html_e( 'Off','site-internals' ); ?></span><span class="wpi-opt-toggle-on"><?php esc_html_e( 'On','site-internals' ); ?></span></label><span data-opt-switch-status role="status" aria-live="polite" class="wpi-opt-switch-status"></span></div>
                            </div>
                        <?php endforeach; ?>
                    </section>
                <?php endforeach; ?>
            </form>
        </section>
        <?php
    }
}
