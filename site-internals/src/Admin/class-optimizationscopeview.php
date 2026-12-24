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
        ?>
        <details class="panel wpi-opt-scope" 
        <?php
        if (!$core||$legacy) :
?>
open<?php endif; ?>><summary><?php esc_html_e( 'Optimization scope','site-internals' ); ?>
<?php
if ($core&&!$legacy) :
?>
· <?php esc_html_e( 'Global by default','site-internals' ); ?><?php endif; ?></summary>
            <div class="wpi-opt-page-tools"><label><?php esc_html_e( 'Apply to','site-internals' ); ?><select name="<?php echo esc_attr( $prefix.'scope' ); ?>" data-opt-scope-mode>
                <option value=""><?php esc_html_e( 'Choose scope','site-internals' ); ?></option>
                <?php
                if ($legacy) :
?>
<option value="legacy" <?php selected( $scope['mode'],'legacy' ); ?>>
<?php
                echo esc_html(
                    sprintf(
                    /* translators: WordPress post ID of the previously selected page. */
                        __( 'Existing selected page (%d)','site-internals' ),
                        $config['page']
                    )
                );
                    ?>
                    </option><?php endif; ?>
                <?php
                $modes=array('global'=>__( 'Entire eligible website','site-internals' ),'home'=>__( 'Homepage','site-internals' ),'selected'=>__( 'Selected content','site-internals' ),'archives'=>__( 'Archives and blog index','site-internals' ));foreach (Scope::types() as $type) {
$modes['type:'.$type]=sprintf(
                    /* translators: Plural label of the selected public post type. */
    __( 'All %s','site-internals' ),
    get_post_type_object( $type )->labels->name
);}
                foreach (get_categories( array('hide_empty'=>false,'number'=>50) ) as $term) {
$modes['category:'.$term->term_id]=sprintf(
                    /* translators: Name of the selected category. */
    __( 'Category: %s','site-internals' ),
    $term->name
);
                }
                foreach ($modes as $value=>$label) :
                ?>
                <option value="<?php echo esc_attr( $value ); ?>" <?php selected( $scope['mode'],$value ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?>
            </select></label>
            <?php
            // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- Local form field labels, not a query.
            foreach (array('include'=>__( 'Included content','site-internals' ),'exclude'=>__( 'Excluded content','site-internals' )) as $key=>$label) :
            ?>
                <label data-opt-scope-list="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?><select multiple size="4" data-opt-scope-select="<?php echo esc_attr( $key ); ?>">
                <?php
                foreach ($rows as $row) :
?>
<option value="<?php echo esc_attr( $row['value'] ); ?>" <?php selected( in_array( (int) $row['value'],Scope::ids( $scope[$key] )??array(),true ) ); ?>><?php echo esc_html( $row['label'] ); ?></option><?php endforeach; ?></select></label>
                <input type="hidden" name="<?php echo esc_attr( $prefix.$key ); ?>" value="<?php echo esc_attr( $scope[$key] ); ?>">
            <?php endforeach; ?>
            <div class="wpi-opt-pick-actions"><input type="search" data-opt-scope-search maxlength="100" placeholder="<?php esc_attr_e( 'Search published content','site-internals' ); ?>"><button type="button" class="wpi-opt-scope-button" data-opt-scope-find><?php esc_html_e( 'Search content','site-internals' ); ?></button></div><p data-opt-scope-status role="status" class="wpi-muted"></p>
            <p class="wpi-muted"><?php esc_html_e( 'Select up to 20 items in each list. Only eligible anonymous public requests are affected; protected requests and compatibility checks still apply. Editor and administration controls retain their native scope.','site-internals' ); ?></p></div>
        </details>
        <?php
    }
}
