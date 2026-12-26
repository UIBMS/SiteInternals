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
     * Short subtitle per optimization group for the accordion header.
     *
     * @param int $index 1-based group index.
     * @return string
     */
    private static function group_subtitle(int $index): string
    {
        $map=array(
            1=>__( 'Trim unused WordPress scripts, styles, and compatibility assets on public pages.','site-internals' ),
            2=>__( 'Load core block CSS selectively and trim unused global styles on eligible pages.','site-internals' ),
            3=>__( 'Control post revision retention and block-editor autosave frequency.','site-internals' ),
            4=>__( 'Reduce unnecessary Heartbeat polling on the Dashboard and anonymous public pages.','site-internals' ),
        );
        return $map[$index]??'';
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
        $total_controls=count( Policy::ids( $section ) );
        $enabled=0;
        foreach ($rules as $id=>$value) {
            if ($active&&(!Policy::needs_page( $section,array($id=>$value) )||Policy::page_valid( $config ))) {
                ++$enabled;
            }
        }
        $scope_mode=$config['scope']['mode']??'global';
        $scope_short='global' === $scope_mode?__( 'Global','site-internals' ):('home' === $scope_mode?__( 'Home','site-internals' ):('selected' === $scope_mode?__( 'Custom','site-internals' ):__( 'Filtered','site-internals' )));
        $revisions_val=isset( $rules['revisions'] )?(string) $rules['revisions']:'∞';
        $autosave_val=isset( $rules['autosave'] )?(string) $rules['autosave']:'';
        $result=RequestInput::get( 'wpi_policy_result','' );
        $messages=array('saved'=>__( 'Settings saved. Clear affected page caches manually if required.','site-internals' ),'stale'=>__( 'Settings changed in another request. Review before retrying.','site-internals' ),'invalid'=>__( 'Nothing was applied. Review the selected settings.','site-internals' ),'review'=>__( 'Nothing was applied. Select an eligible page when needed. Emergency bypass must be off.','site-internals' ),'unconfirmed'=>__( 'The saved configuration could not be confirmed. Review before retrying.','site-internals' ));
        ?>
        <section id="wpi-policy-optimization" data-opt-policy-section="<?php echo esc_attr( $section ); ?>" data-opt-policy-count="<?php echo esc_attr( count( $rules ) ); ?>" class="wpi-opt-workspace">
            <header class="wpi-o-header">
                <div>
                    <div class="wpi-o-title-row">
                        <h2><?php esc_html_e( 'Core Optimization','site-internals' ); ?></h2>
                        <span class="wpi-o-title-meta" data-wpi-o-header-meta>
                            <?php
                            /* translators: 1: total controls, 2: enabled controls. */
                            echo esc_html( sprintf( __( '%1$d controls · %2$d enabled · Auto-save on','site-internals' ), $total_controls, $enabled ) );
                            ?>
                        </span>
                    </div>
                    <p class="wpi-o-subtitle"><?php esc_html_e( 'Opt-in native controls. Turning a control off restores default WordPress behavior; previously deleted revisions cannot be restored.','site-internals' ); ?></p>
                </div>
                <?php if ($allowed) : ?>
                <div class="wpi-o-header-actions">
                    <button type="button" class="wpi-o-btn" data-wpi-o-toggle-all data-label-expand="<?php esc_attr_e( 'Expand all','site-internals' ); ?>" data-label-collapse="<?php esc_attr_e( 'Collapse all','site-internals' ); ?>"><?php esc_html_e( 'Expand all','site-internals' ); ?></button>
                    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                        <?php self::fields( $all,$section ); ?>
                        <?php if ($rules&&$active&&(!Policy::needs_page( $section,$rules )||Policy::page_valid( $config ))) : ?>
                            <button type="submit" class="wpi-o-btn" name="wpi_policy_action" value="pause"><?php esc_html_e( 'Pause optimization','site-internals' ); ?></button>
                        <?php elseif ($rules) : ?>
                            <button type="button" class="wpi-o-btn" data-opt-resume><?php esc_html_e( 'Resume','site-internals' ); ?></button>
                        <?php endif; ?>
                        <button type="submit" class="wpi-o-btn" name="wpi_policy_action" value="restore"><?php esc_html_e( 'Restore defaults','site-internals' ); ?></button>
                    </form>
                </div>
                <?php endif; ?>
            </header>

            <?php if (is_string( $result )&&isset( $messages[$result] )) : ?>
                <div data-opt-result class="wpi-o-notice" role="status"><p><?php echo esc_html( $messages[$result] ); ?></p></div>
            <?php endif; ?>

            <div class="wpi-o-card wpi-o-kpis" role="region" aria-label="<?php esc_attr_e( 'Optimization summary','site-internals' ); ?>">
                <div class="wpi-o-kpi">
                    <div class="wpi-o-kpi-label"><?php esc_html_e( 'Controls','site-internals' ); ?></div>
                    <div class="wpi-o-kpi-val"><?php echo esc_html( (string) ($allowed?$total_controls:0) ); ?></div>
                </div>
                <div class="wpi-o-kpi">
                    <div class="wpi-o-kpi-label"><?php esc_html_e( 'Enabled','site-internals' ); ?></div>
                    <div class="wpi-o-kpi-val" data-tone="success" data-wpi-o-kpi-enabled><?php echo esc_html( (string) ($allowed?$enabled:0) ); ?></div>
                </div>
                <div class="wpi-o-kpi">
                    <div class="wpi-o-kpi-label"><?php esc_html_e( 'Disabled','site-internals' ); ?></div>
                    <div class="wpi-o-kpi-val" data-tone="muted" data-wpi-o-kpi-off><?php echo esc_html( (string) ($allowed?max( 0,$total_controls-$enabled ):0) ); ?></div>
                </div>
                <div class="wpi-o-kpi">
                    <div class="wpi-o-kpi-label"><?php esc_html_e( 'Scope','site-internals' ); ?></div>
                    <div class="wpi-o-kpi-val wpi-o-kpi-val-text"><?php echo esc_html( $scope_short ); ?></div>
                </div>
                <div class="wpi-o-kpi">
                    <div class="wpi-o-kpi-label"><?php esc_html_e( 'Revisions Cap','site-internals' ); ?></div>
                    <div class="wpi-o-kpi-val"><?php echo esc_html( $revisions_val ); ?></div>
                </div>
                <div class="wpi-o-kpi">
                    <div class="wpi-o-kpi-label"><?php esc_html_e( 'Autosave','site-internals' ); ?></div>
                    <div class="wpi-o-kpi-val"><?php if ('' !== $autosave_val) : ?><?php echo esc_html( $autosave_val ); ?><small>s</small><?php else : ?><?php esc_html_e( 'Default','site-internals' ); ?><?php endif; ?></div>
                </div>
            </div>

            <?php if (!$allowed) : ?>
                <p class="wpi-o-card" style="padding:1rem;"><?php esc_html_e( 'These controls require a permitted administrator on a single-site installation.','site-internals' ); ?></p>
                <?php
                return;
            endif;
            ?>

            <?php if ($rules&&(!$active||(Policy::needs_page( $section,$rules )&&!Policy::page_valid( $config )))) : ?>
                <p data-opt-state class="wpi-o-notice"><?php esc_html_e( 'Some configured rules are paused or their site/page has changed. Review the configuration and use Resume to apply it again.','site-internals' ); ?></p>
            <?php endif; ?>

            <div class="wpi-o-card wpi-o-toolbar">
                <div class="wpi-o-toolbar-left">
                    <input type="search" class="wpi-o-input wpi-o-search" placeholder="<?php esc_attr_e( 'Filter optimization controls…','site-internals' ); ?>" aria-label="<?php esc_attr_e( 'Filter optimization controls','site-internals' ); ?>" data-wpi-o-search>
                    <div class="wpi-o-seg" role="group" aria-label="<?php esc_attr_e( 'Filter controls','site-internals' ); ?>">
                        <button type="button" data-wpi-o-filter="all" aria-pressed="true"><?php esc_html_e( 'All','site-internals' ); ?></button>
                        <button type="button" data-wpi-o-filter="on" aria-pressed="false"><?php esc_html_e( 'Enabled','site-internals' ); ?></button>
                        <button type="button" data-wpi-o-filter="off" aria-pressed="false"><?php esc_html_e( 'Off','site-internals' ); ?></button>
                        <button type="button" data-wpi-o-filter="public" aria-pressed="false"><?php esc_html_e( 'Public','site-internals' ); ?></button>
                        <button type="button" data-wpi-o-filter="admin" aria-pressed="false"><?php esc_html_e( 'Editor & Admin','site-internals' ); ?></button>
                    </div>
                </div>
                <p data-opt-autosave-status role="status" aria-live="polite" class="wpi-o-save-status"><?php esc_html_e( 'Automatic saving requires JavaScript.','site-internals' ); ?></p>
            </div>

            <form method="post" class="wpi-opt-form wpi-o-form" data-policy-nonce="<?php echo esc_attr( wp_create_nonce( 'wpi_opt_resources' ) ); ?>" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                <?php self::fields( $all,$section ); ?>
                <?php OptimizationScopeView::render( 'wpi_policy_',$config,'core' === $section ); ?>

                <div class="wpi-o-grid wpi-o-cols-head" aria-hidden="true">
                    <span class="wpi-o-col-label"><?php esc_html_e( 'Control group / setting','site-internals' ); ?></span>
                    <span class="wpi-o-col-label"><?php esc_html_e( 'Scope','site-internals' ); ?></span>
                    <span class="wpi-o-col-label"><?php esc_html_e( 'Value','site-internals' ); ?></span>
                    <span class="wpi-o-col-label"><?php esc_html_e( 'Status','site-internals' ); ?></span>
                </div>

                <?php
                $index=0;
                foreach (self::catalogue() as $heading=>$items) :
                    ++$index;
                    $group_total=count( $items );
                    $group_on=0;
                    foreach ($items as $gid=>$gitem) {
                        if (isset( $rules[$gid] )) {
                            ++$group_on;
                        }
                    }
                    $group_pct=$group_total>0?(int) round( ($group_on/$group_total)*100 ):0;
                    $group_all_on=$group_on===$group_total;
                    ?>
                    <details class="wpi-o-accordion wpi-o-group">
                        <summary class="wpi-o-group-head">
                            <span class="wpi-o-group-main">
                                <span class="wpi-o-caret" aria-hidden="true">▸</span>
                                <span class="wpi-o-group-copy">
                                    <span class="wpi-o-group-title">
                                        <strong><?php echo esc_html( $heading ); ?></strong>
                                        <span class="wpi-o-badge" data-tone="<?php echo $group_all_on?'success':'muted'; ?>" data-wpi-o-group-badge>
                                            <?php
                                            /* translators: 1: enabled controls in group, 2: total controls in group. */
                                            echo esc_html( sprintf( __( '%1$d / %2$d on','site-internals' ), $group_on, $group_total ) );
                                            ?>
                                        </span>
                                    </span>
                                    <span class="wpi-o-group-desc"><?php echo esc_html( self::group_subtitle( $index ) ); ?></span>
                                </span>
                            </span>
                            <span class="wpi-o-group-progress" aria-hidden="true">
                                <span class="wpi-o-meter"><span data-wpi-o-meter-fill style="width:<?php echo esc_attr( (string) $group_pct ); ?>%;"></span></span>
                                <span class="wpi-o-pct" data-wpi-o-pct><?php echo esc_html( $group_pct.'%' ); ?></span>
                            </span>
                        </summary>
                        <div>
                        <?php
                        foreach ($items as $id=>$item) :
                            $on=isset( $rules[$id] );
                            $choices=Policy::choices( $id );
                            $is_admin=in_array( $id,array('revisions','autosave','heartbeat_admin'),true );
                            $scope_slug=$is_admin?'admin':'public';
                            $scope_label=$is_admin?__( 'Editor & Admin','site-internals' ):__( 'Public','site-internals' );
                            ?>
                            <div class="wpi-o-grid wpi-o-row" data-policy-row="<?php echo esc_attr( $id ); ?>" data-wpi-o-row data-o-name="<?php echo esc_attr( strtolower( $item[0] ) ); ?>" data-o-desc="<?php echo esc_attr( strtolower( $item[1] ) ); ?>" data-o-scope="<?php echo esc_attr( $scope_slug ); ?>" data-o-on="<?php echo $on?'1':'0'; ?>">
                                <div class="wpi-o-row-copy">
                                    <label class="wpi-o-name" for="wpi-policy-<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $item[0] ); ?></label>
                                    <p id="wpi-policy-help-<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $item[1] ); ?></p>
                                </div>
                                <div class="wpi-o-scope-text"><?php echo esc_html( $scope_label ); ?></div>
                                <div class="wpi-o-value-cell">
                                    <?php if ($choices) : ?>
                                        <label><span class="screen-reader-text"><?php echo esc_html( $item[0] ); ?></span><select class="wpi-o-select" name="wpi_policy_value[<?php echo esc_attr( $id ); ?>]">
                                        <?php foreach ($choices as $choice) : ?>
                                            <option value="<?php echo esc_attr( $choice ); ?>" <?php selected( $rules[$id]??$choices[0],$choice ); ?>>
                                            <?php
                                            echo esc_html(
                                                'revisions' === $id
                                                    ? sprintf( /* translators: Number of retained post revisions. */ __( '%s revisions','site-internals' ), $choice )
                                                    : sprintf( /* translators: Interval in seconds. */ __( '%s seconds','site-internals' ), $choice )
                                            );
                                            ?>
                                            </option>
                                        <?php endforeach; ?>
                                        </select></label>
                                    <?php else : ?>
                                        <span class="wpi-o-value-default"><?php esc_html_e( 'Default hook','site-internals' ); ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="wpi-o-switch-cell">
                                    <label class="wpi-opt-toggle"><input role="switch" <?php if (Policy::needs_page( $section,array($id=>'1') )) : ?>data-opt-scope-required<?php endif; ?> type="checkbox" id="wpi-policy-<?php echo esc_attr( $id ); ?>" name="wpi_policy_enabled[<?php echo esc_attr( $id ); ?>]" value="1" aria-describedby="wpi-policy-help-<?php echo esc_attr( $id ); ?>"<?php checked( $on ); ?>><span class="wpi-opt-switch" aria-hidden="true"></span><span class="wpi-opt-toggle-off"><?php esc_html_e( 'Off','site-internals' ); ?></span><span class="wpi-opt-toggle-on"><?php esc_html_e( 'On','site-internals' ); ?></span></label>
                                    <span data-opt-switch-status role="status" aria-live="polite" class="wpi-opt-switch-status"></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        </div>
                    </details>
                <?php endforeach; ?>
                <p class="wpi-o-card wpi-o-empty" data-wpi-o-empty hidden><?php esc_html_e( 'No optimization controls match your filters.','site-internals' ); ?></p>
            </form>

            <details class="wpi-o-card wpi-o-guide">
                <summary>
                    <span style="display:inline-flex;align-items:center;gap:.5rem;"><span class="wpi-o-caret" aria-hidden="true">▸</span> <?php esc_html_e( 'Cache & safety notes','site-internals' ); ?></span>
                    <span style="font-weight:400;"><?php esc_html_e( 'Native WordPress filters only','site-internals' ); ?></span>
                </summary>
                <div class="wpi-o-guide-grid">
                    <div>
                        <strong><?php esc_html_e( 'Reversible controls','site-internals' ); ?></strong>
                        <p><?php esc_html_e( 'Use Pause optimization to suspend rules temporarily without losing choices, or Restore defaults to turn everything off cleanly. Previously deleted post revisions cannot be restored.','site-internals' ); ?></p>
                    </div>
                    <div>
                        <strong><?php esc_html_e( 'Page cache clearing','site-internals' ); ?></strong>
                        <p><?php esc_html_e( 'After changing frontend asset rules, clear any page or object cache manually so anonymous visitors receive updated markup.','site-internals' ); ?></p>
                    </div>
                    <div>
                        <strong><?php esc_html_e( 'Compatibility checks','site-internals' ); ?></strong>
                        <p><?php esc_html_e( 'Embeds, jQuery Migrate, and Global block styles automatically step aside when dependencies or classic-theme conditions are not met.','site-internals' ); ?></p>
                    </div>
                </div>
            </details>
        </section>
        <?php
    }
}
