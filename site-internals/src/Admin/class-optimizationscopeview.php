<?php
/**
 * Optimization scope view definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

if (!defined( 'ABSPATH' )) {
exit;
}
require_once __DIR__.'/class-optimizationresources.php';
use UIBMS\WPInternals\Optimization\Scope;
use UIBMS\WPInternals\Optimization\Settings;
use UIBMS\WPInternals\Support\RequestInput;
/**
 * Optimization scope view class.
 */
final class OptimizationScopeView {
    /**
     * Submitted.
     *
     * @param string $prefix Prefix.
     * @param array  $old Old.
     * @return array|null
     */
    public static function submitted(string $prefix,array $old): ?array {
        $mode=RequestInput::post( $prefix.'scope','legacy' );
        if ('legacy' === $mode) {
            $post=Settings::page( $old['page'] );
            return $post?array('page'=>(int) $post->ID,'modified'=>$post->post_modified_gmt):null;
        }
        $include=RequestInput::post( $prefix.'include','' );
$exclude=RequestInput::post( $prefix.'exclude','' );
        if (!is_string( $mode )||!is_string( $include )||!is_string( $exclude )) {
return null;
        }
        $scope=Scope::validate( $mode,$include,$exclude,true );
        return null === $scope?null:array('page'=>0,'modified'=>'','scope'=>$scope);
    }
    /**
     * Render.
     *
     * @param string $prefix Prefix.
     * @param array  $config Config.
     * @param bool   $core Core.
     */
    public static function render(string $prefix,array $config,bool $core=false): void {
        $legacy=!isset( $config['scope'] )&&$config['page']>0;
        // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- Stored optimizer scope, not a WP_Query parameter.
        $scope=$config['scope']??array('mode'=>$legacy?'legacy':($core?'global':''),'include'=>'','exclude'=>'');
        $rows=OptimizationResources::pages();
        foreach (array_merge( Scope::ids( $scope['include'] )??array(),Scope::ids( $scope['exclude'] )??array() ) as $id) {
            if (!in_array( (string) $id,array_column( $rows,'value' ),true )) {
                $post=Settings::page( $id );
                if ($post) {
                    $rows[]=array('value'=>(string) $id,'label'=>$post->post_title);
                }
            }
        }
        $modes=array('global'=>__( 'Entire eligible website','site-internals' ),'home'=>__( 'Homepage only','site-internals' ),'selected'=>__( 'Selected content only','site-internals' ),'archives'=>__( 'Archives and blog index','site-internals' ));
        foreach (Scope::types() as $type) {
            /* translators: Plural label of the selected public post type. */
            $modes['type:'.$type]=sprintf( __( 'All %s','site-internals' ), get_post_type_object( $type )->labels->name );
        }
        foreach (get_categories( array('hide_empty'=>false,'number'=>50) ) as $term) {
            /* translators: Name of the selected category. */
            $modes['category:'.$term->term_id]=sprintf( __( 'Category: %s','site-internals' ), $term->name );
        }
        $mode_key=(string) $scope['mode'];
        $mode_label=$modes[$mode_key]??($legacy?sprintf( /* translators: WordPress post ID of the previously selected page. */ __( 'Existing selected page (%d)','site-internals' ), $config['page'] ):__( 'Global by default','site-internals' ));
        $inc_ids=Scope::ids( $scope['include'] )??array();
        $exc_ids=Scope::ids( $scope['exclude'] )??array();
        $badge_parts=array('global' === $mode_key?__( 'Global','site-internals' ):('selected' === $mode_key?__( 'Custom','site-internals' ):$mode_label));
        if ('selected' === $mode_key) {
            /* translators: %d: number of included content items. */
            $badge_parts[]=sprintf( __( '%d included','site-internals' ), count( $inc_ids ) );
        }
        if ($exc_ids) {
            /* translators: %d: number of excluded content items. */
            $badge_parts[]=sprintf( __( '%d excluded','site-internals' ), count( $exc_ids ) );
        }
        ?>
        <details class="wpi-o-accordion wpi-opt-scope" data-wpi-o-scope-card <?php if ($legacy) : ?>open<?php endif; ?>>
            <summary class="wpi-o-group-head">
                <span class="wpi-o-group-main">
                    <span class="wpi-o-caret" aria-hidden="true">▸</span>
                    <span class="wpi-o-group-copy">
                        <span class="wpi-o-group-title">
                            <strong><?php esc_html_e( 'Optimization scope','site-internals' ); ?></strong>
                            <span class="wpi-o-badge" data-tone="muted" data-wpi-o-scope-badge><?php echo esc_html( implode( ' · ', $badge_parts ) ); ?></span>
                        </span>
                        <span class="wpi-o-group-desc"><?php esc_html_e( 'Choose which anonymous public requests receive eligible frontend optimizations.','site-internals' ); ?></span>
                    </span>
                </span>
                <span class="wpi-o-scope-right" data-wpi-o-scope-right><?php echo esc_html( $mode_label ); ?></span>
            </summary>

            <div class="wpi-o-scope-mode-row">
                <div>
                    <label for="wpi-o-scope-mode-select"><?php esc_html_e( 'Apply frontend rules to','site-internals' ); ?></label>
                    <p><?php esc_html_e( 'Editor, admin, and logged-in requests always keep native WordPress behavior.','site-internals' ); ?></p>
                </div>
                <select id="wpi-o-scope-mode-select" class="wpi-o-select" name="<?php echo esc_attr( $prefix.'scope' ); ?>" data-opt-scope-mode>
                    <option value=""><?php esc_html_e( 'Choose scope','site-internals' ); ?></option>
                    <?php if ($legacy) : ?>
                        <option value="legacy" <?php selected( $scope['mode'],'legacy' ); ?>><?php echo esc_html( sprintf( /* translators: WordPress post ID of the previously selected page. */ __( 'Existing selected page (%d)','site-internals' ), $config['page'] ) ); ?></option>
                    <?php endif; ?>
                    <?php foreach ($modes as $value=>$label) : ?>
                        <option value="<?php echo esc_attr( $value ); ?>" <?php selected( $scope['mode'],$value ); ?>><?php echo esc_html( $label ); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="wpi-o-scope-search-bar">
                <input type="search" class="wpi-o-input" data-opt-scope-search maxlength="100" placeholder="<?php esc_attr_e( 'Search published content to add…','site-internals' ); ?>">
                <button type="button" class="wpi-o-btn" data-opt-scope-find><?php esc_html_e( 'Search content','site-internals' ); ?></button>
            </div>
            <p data-opt-scope-status role="status" class="wpi-o-scope-row-status"></p>

            <div class="wpi-o-scope-lists" data-wpi-o-scope-lists data-mode="<?php echo 'selected' === $mode_key?'selected':'single'; ?>">
                <?php
                // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- Local form field labels, not a query.
                $panes=array(
                    'include'=>array(__( 'Included content','site-internals' ),__( 'Only these pages receive frontend rules.','site-internals' ),$inc_ids),
                    'exclude'=>array(__( 'Excluded content','site-internals' ),__( 'Always skip frontend rules on these pages.','site-internals' ),$exc_ids),
                );
                foreach ($panes as $key=>$pane) :
                    ?>
                    <label class="wpi-o-scope-pane" data-wpi-o-scope-pane="<?php echo esc_attr( $key ); ?>" data-opt-scope-list="<?php echo esc_attr( $key ); ?>" <?php if ('include' === $key&&'selected' !== $mode_key) : ?>hidden<?php endif; ?>>
                        <span class="wpi-o-scope-pane-head">
                            <span>
                                <strong><?php echo esc_html( $pane[0] ); ?></strong>
                                <span class="wpi-o-hint"><?php echo esc_html( $pane[1] ); ?></span>
                            </span>
                            <span class="wpi-o-badge" data-tone="muted" data-wpi-o-pane-count><?php echo esc_html( count( $pane[2] ).' / 20' ); ?></span>
                        </span>
                        <span class="wpi-o-chips" data-wpi-o-chips data-empty-label="<?php esc_attr_e( 'No items selected yet.','site-internals' ); ?>"></span>
                        <span class="wpi-o-scope-checklist" data-wpi-o-checklist></span>
                        <select multiple size="4" class="wpi-o-native-select-hidden" data-opt-scope-select="<?php echo esc_attr( $key ); ?>">
                            <?php foreach ($rows as $row) : ?>
                                <option value="<?php echo esc_attr( $row['value'] ); ?>" <?php selected( in_array( (int) $row['value'],$pane[2],true ) ); ?>><?php echo esc_html( $row['label'] ); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <input type="hidden" name="<?php echo esc_attr( $prefix.$key ); ?>" value="<?php echo esc_attr( $scope[$key] ); ?>">
                    </label>
                <?php endforeach; ?>
            </div>

            <div class="wpi-o-scope-footer">
                <span><?php esc_html_e( 'Up to 20 items per list. Changes apply only to eligible anonymous public requests.','site-internals' ); ?></span>
                <span data-wpi-o-scope-footer-count>
                    <?php
                    echo esc_html(
                        'selected' === $mode_key
                            ? sprintf( /* translators: 1: included count, 2: excluded count. */ __( '%1$d / 20 included · %2$d / 20 excluded','site-internals' ), count( $inc_ids ), count( $exc_ids ) )
                            : sprintf( /* translators: %d: excluded count. */ __( '%d / 20 excluded','site-internals' ), count( $exc_ids ) )
                    );
                    ?>
                </span>
            </div>
        </details>
        <?php
    }
}
