<?php
/**
 * Autoload view definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

if (!defined( 'ABSPATH' )) {
exit;
}
require_once __DIR__.'/class-datedisplay.php';
require_once dirname( __DIR__ ).'/Support/class-requestinput.php';
use UIBMS\WPInternals\Support\RequestInput;

require_once dirname( __DIR__ ).'/Diagnostics/class-autoloadmanager.php';
use UIBMS\WPInternals\Diagnostics\AutoloadManager as Work;

/**
 * Autoload view class.
 */
final class AutoloadView
{
    /**
     * T.
     *
     * @param string $s S.
     * @return string
     */
    private static function t(string $s): string {
return TextCatalog::get( $s );}
    /**
     * E.
     *
     * @param mixed $s S.
     */
    private static function e($s): void {
echo esc_html( (string) $s );}
    /**
     * Url.
     *
     * @return string
     */
    private static function url(): string {
return admin_url( 'admin.php?page=wp-internals&wpi_view=database' );}
    /**
     * Hidden.
     *
     * @param string $k K.
     * @param string $v V.
     */
    private static function hidden(string $k,string $v): void
    {
echo '<input type="hidden" name="'.esc_attr( $k ).'" value="'.esc_attr( $v ).'">';}
    /**
     * Begin.
     *
     * @param string $intent Intent.
     * @param string $token Token.
     */
    private static function begin(string $intent,string $token=''): void
    {
        echo '<form method="post" class="wpi-autoload-form" action="'.esc_url( admin_url( 'admin-post.php' ) ).'">';
        self::hidden( 'action','wpi_autoload' );
self::hidden( 'wpi_al_intent',$intent );
        self::hidden( 'wpi_nonce',wp_create_nonce( 'wpi_autoload_'.$intent.('' !== $token?'_'.$token:'') ) );
        if ('' !== $token) {
self::hidden( 'wpi_al_token',$token );
        }
    }
    /**
     * Text.
     *
     * @param string $code Code.
     * @return string
     */
    private static function text(string $code): string
    {
        return TextCatalog::get(
            array('preview'=>'Review the proposed change below. Nothing has changed.',
            'completed'=>'The autoload flag was changed and the unchanged payload verified.',
            'cancelled'=>'Preview cancelled. Nothing has changed.',
            'restricted'=>'Autoload changes are unavailable for this configuration.',
            'protected'=>'This option is protected or does not meet the safety limits.',
            'stale'=>'The preview or recorded option changed, expired or was already used. Review fresh evidence.',
            'busy'=>'Another database operation is active or the database lock is unavailable.',
            'storage'=>'Recovery state could not be confirmed. Review the current option before retrying.',
            'confirmation'=>'Backup and explicit authorization are required.',
            'started'=>'A change was recorded as started; completion has not been confirmed.',
            'unconfirmed'=>'The outcome could not be confirmed. Inspect the current option and recovery record; do not retry automatically.',
            'unavailable'=>'The requested database reading is unavailable.',
            'invalid'=>'Invalid request.',)[$code]??'Outcome not verified.'
        );
    }
    /**
     * Handle.
     */
    public static function handle(): void
    {
        if (!Work::permitted()) {
wp_die( esc_html( self::text( 'restricted' ) ),'',array('response'=>403) );
return;}
        if ((RequestInput::server( 'REQUEST_METHOD','' ))!=='POST') {
wp_die( esc_html( self::text( 'invalid' ) ),'',array('response'=>405) );
return;}
        $intent=RequestInput::post( 'wpi_al_intent' );
$token=RequestInput::post( 'wpi_al_token','' );
        if (!is_string( $intent )||!in_array( $intent,array('preview','execute','cancel'),true )||!is_string( $token )
            ||('preview' === $intent?'' !== $token:!preg_match( '/\A[a-f0-9]{48}\z/D',$token ))) {
            wp_die( esc_html( self::text( 'invalid' ) ),'',array('response'=>400) );
return;
        }
        if (!RequestInput::check_post_nonce( 'wpi_autoload_'.$intent.('' !== $token?'_'.$token:''),'wpi_nonce' )) {
return;
        }
        $keys=array('action','wpi_al_intent','wpi_nonce');
        $keys=array_merge( $keys,'preview' === $intent?array('wpi_al_id','wpi_al_direction','wpi_al_restore'):('execute' === $intent?array('wpi_al_token','wpi_al_confirm','wpi_al_backup'):array('wpi_al_token')) );
        foreach (RequestInput::post_fields() as $k=>$v) {
if (!in_array( $k,$keys,true )||!is_string( $v )) {
wp_die( esc_html( self::text( 'invalid' ) ),'',array('response'=>400) );
return;}
        }
        $id=Work::id( RequestInput::post( 'wpi_al_id' ) );
$direction=RequestInput::post( 'wpi_al_direction','' );
$restore=RequestInput::post( 'wpi_al_restore','' );
        if ('preview' === $intent&&(!$id||!in_array( $direction,array('enable','disable','restore'),true )
            ||('restore' === $direction?!preg_match( '/\A[a-f0-9]{48}\z/D',$restore ):'' !== $restore))) {
            wp_die( esc_html( self::text( 'invalid' ) ),'',array('response'=>400) );
return;
        }
        require_once dirname( __DIR__ ).'/Monitoring/class-phpstats.php';
\UIBMS\WPInternals\Monitoring\PhpStats::exclude_current();
        global $wpdb;
$result='unavailable';
        try {
            $work=new Work( $wpdb );
            if ('preview' === $intent) {
$work->preview( $id,$direction,$restore );
$result='preview';} elseif ('cancel' === $intent) {
$work->cancel( $token );
$result='cancelled';} else {
$r=$work->execute( $token,(RequestInput::post( 'wpi_al_confirm','' ))==='1',(RequestInput::post( 'wpi_al_backup','' ))==='1' );
$result=$r['status'];}
        } catch (\Throwable $e) {
            if ($e instanceof \RuntimeException&&in_array( $e->getMessage(),array('restricted','protected','stale','busy','storage','confirmation','unavailable'),true )) {
$result=$e->getMessage();
            }
        }
        require_once __DIR__.'/class-navigation.php';
Navigation::complete( self::url().'&wpi_al_result='.$result.(isset( $r )&&is_array( $r )&&isset( $r['token'] )?'&wpi_al_record='.$r['token']:'') );
    }

    /**
     * Inspect link.
     *
     * @param int    $cursor Cursor.
     * @param string $label Label.
     */
    private static function inspect_link(int $cursor,string $label): void
    {
        $url=self::url().'&wpi_al_cursor='.$cursor.'&wpi_al_nonce='.rawurlencode( wp_create_nonce( 'wpi_autoload_inspect_'.$cursor ) );
        echo '<a class="wpi-text-action" href="'.esc_url( $url ).'">';
self::e( $label );
echo '</a>';
    }

    /**
     * Preview button.
     *
     * @param int    $id Id.
     * @param string $direction Direction.
     * @param string $label Label.
     * @param string $restore Restore.
     */
    private static function preview_button(int $id,string $direction,string $label,string $restore=''): void
    {
        self::begin( 'preview' );
        self::hidden( 'wpi_al_id',(string) $id );
self::hidden( 'wpi_al_direction',$direction );
        if ('' !== $restore) {
self::hidden( 'wpi_al_restore',$restore );
        }
        echo '<button type="submit">';
self::e( $label );
echo '</button></form>';
    }

    /**
     * Render plan.
     *
     * @param array $p P.
     */
    private static function render_plan(array $p): void
    {
        ?><section class="panel stack wpi-autoload-review" aria-label="<?php self::e( __( 'Autoload change preview', 'site-internals' ) ); ?>">
            <h3><?php self::e( __( 'Review autoload change', 'site-internals' ) ); ?></h3>
            <p><strong class="wpi-autoload-name"><?php self::e( $p['name'] ); ?></strong> — <?php self::e( $p['from'].' → '.$p['to'] ); ?> (<?php self::e( size_format( $p['bytes'],1 ) ); ?>)</p>
            <p class="wpi-muted"><?php self::e( __( 'Only the autoload flag will change. Disabling may create extra option reads; enabling may add memory and database payload. Confirm the owning component supports this change. A preview is valid for five minutes and one use only.', 'site-internals' ) ); ?></p>
            <?php self::begin( 'execute',$p['token'] ); ?>
            <label><input type="checkbox" name="wpi_al_backup" value="1" required> <?php self::e( __( 'I have a verified recovery backup.', 'site-internals' ) ); ?></label>
            <label><input type="checkbox" name="wpi_al_confirm" value="1" required> <?php self::e( __( 'I authorize this individual flag change and accept the compatibility risk.', 'site-internals' ) ); ?></label>
            <button type="submit" class="primary"><?php self::e( __( 'Apply autoload change', 'site-internals' ) ); ?></button></form>
            <?php self::begin( 'cancel',$p['token'] ); ?><button type="submit"><?php self::e( __( 'Cancel preview', 'site-internals' ) ); ?></button></form>
        </section>
        <?php
    }

    /**
     * Render inventory.
     *
     * @param array $r R.
     */
    private static function render_inventory(array $r): void
    {
        ?>
        <div class="wpi-autoload-summary cluster">
            <div><small><?php self::e( __( 'Inspected options', 'site-internals' ) ); ?></small><strong><?php self::e( count( $r['items'] ) ); ?></strong></div>
            <div><small><?php self::e( __( 'Autoloaded in window', 'site-internals' ) ); ?></small><strong><?php self::e( $r['enabled'] ); ?></strong></div>
            <div><small><?php self::e( __( 'Autoloaded payload in window', 'site-internals' ) ); ?></small><strong><?php self::e( size_format( $r['bytes'],1 ) ); ?></strong></div>
        </div>
        <p class="wpi-muted"><?php self::e( __( 'Stored database bytes, not measured PHP memory. Newest option IDs first, sorted by size inside each window. Other options may exist; these are not site-wide totals.', 'site-internals' ) ); ?> <?php self::e( DateDisplay::format( $r['at'] ) ); ?></p>
        <?php
        if ($r['unknown']) :
?>
<p>
<?php
        self::e(
            sprintf(
            /* translators: %d: number of options with unrecognized autoload flags. */
                __( '%d options have unrecognized autoload flags.', 'site-internals' ),
                $r['unknown']
            )
        );
            ?>
            </p><?php endif; ?>
        <h3><?php self::e( __( 'Optimization advice', 'site-internals' ) ); ?></h3>
        <p>
        <?php
        self::e(
            $r['bytes']>=800000
            ?__( 'This window alone contains at least 800 KB of autoloaded payload. Review the largest rarely used options with their owning component. This is a review threshold, not a diagnosis of site speed.', 'site-internals' )
            :__( 'Review larger autoloaded options only if they are rarely needed. Size does not establish that an option is unused or safe to disable.', 'site-internals' )
        );
            ?>
            </p>
        <p class="wpi-muted"><?php self::e( __( 'When comparing changes, repeat the same inspection and check the affected site functionality. Use the existing database checks for transient, revision and table observations; maintenance remains separately authorized.', 'site-internals' ) ); ?></p>
        <?php
        if (!$r['items']) :
?>
<p><?php self::e( __( 'No option rows were found in this window.', 'site-internals' ) ); ?></p><?php endif; ?>
        <div class="wpi-autoload-list">
        <?php foreach ($r['items'] as $item) : ?>
            <section class="wpi-autoload-row" aria-label="<?php self::e( '' !== $item['name']?$item['name']:__( 'Protected option', 'site-internals' ) ); ?>">
                <div><strong class="wpi-autoload-name"><?php self::e( '' !== $item['name']?$item['name']:__( 'Protected option (name hidden)', 'site-internals' ) ); ?></strong>
                    <small>
                    <?php
                    self::e(
                        sprintf(
                        /* translators: %d: numeric option ID. */
                            __( 'Option ID %d', 'site-internals' ),
                            $item['id']
                        )
                    );
                        ?>
                        </small></div>
                <div><small><?php self::e( __( 'Stored payload', 'site-internals' ) ); ?></small><strong><?php self::e( size_format( $item['bytes'],1 ) ); ?></strong></div>
                <div><small><?php self::e( __( 'Autoload', 'site-internals' ) ); ?></small><strong><?php self::e( TextCatalog::get( array('enabled'=>'Enabled','disabled'=>'Disabled','unknown'=>'Unknown')[$item['status']] ) ); ?></strong>
                    <?php
                    if ('' !== $item['flag']) :
?>
<small><?php self::e( $item['flag'] ); ?></small><?php endif; ?></div>
                <div>
                <?php
                if ($item['eligible']) :
self::preview_button(
    $item['id'],
    'enabled' === $item['status']?'disable':'enable',
    'enabled' === $item['status']?__( 'Review disable', 'site-internals' ):__( 'Review enable', 'site-internals' )
);
                    else :
                    ?>
                    <small><?php self::e( __( 'Inspection only', 'site-internals' ) ); ?></small><?php endif; ?></div>
            </section>
        <?php endforeach; ?>
        </div>
        <div class="cluster">
        <?php
        if ($r['next']) :
self::inspect_link( $r['next'],__( 'Inspect next window', 'site-internals' ) );
endif;
self::inspect_link( 0,__( 'Inspect newest options', 'site-internals' ) );
?>
</div>
        <?php
    }

    /**
     * Existing retained findings only; no new query, scan or recommendation
     * derived from an absent/failed observation.
     *
     * @param array $findings Findings.
     */
    private static function recorded_advice(array $findings): void
    {
        $advice=array();
$seen=array();
        foreach ($findings as $finding) {
            $id=$finding['check_id']??'';
            if (!is_string( $id )||isset( $seen[$id] )) {
continue;
            }
            $seen[$id]=true;
            $e=json_decode( $finding['evidence']??'{}',true );
            if (!is_array( $e )||!is_string( $finding['measured_at']??null )) {
continue;
            }
            $code=$finding['code']??'';
            $text='';
            if ('database_options_observed' === $code&&isset( $e['autoload_bytes'],$e['sampled_rows'] )&&is_numeric( $e['autoload_bytes'] )&&is_int( $e['sampled_rows'] )) {
                $text=sprintf(
                    /* translators: %1$d: number of sampled option rows; %2$s: formatted autoloaded payload size. */
                    __( 'The recorded %1$d-row option sample contained %2$s of autoloaded payload. Inspect individual options before considering changes.', 'site-internals' ),
                    $e['sampled_rows'],
                    size_format( $e['autoload_bytes'],1 )
                );
            } elseif ('database_transients_observed' === $code&&is_int( $e['expired_markers']??null )&&$e['expired_markers']>0) {
                $text=sprintf(
                    /* translators: %d: number of expired timeout markers. */
                    __( '%d expired timeout markers were recorded. Review expired transient cleanup only for verified local pairs; external cache data remains excluded.', 'site-internals' ),
                    $e['expired_markers']
                );
            } elseif ('database_revisions_observed' === $code&&is_int( $e['revisions']??null )&&$e['revisions']>0) {
                $text=sprintf(
                    /* translators: %d: number of recent revision rows. */
                    __( '%d recent revision rows were recorded, including autosaves. Review retention requirements; revisions provide recovery and the sample is not a deletion list.', 'site-internals' ),
                    $e['revisions']
                );
            } elseif (in_array( $code,array('database_tables_observed','database_tables_partial'),true )) {
                if ('database_tables_partial' === $code) {
$text=__( 'Table metadata was incomplete. Confirm database visibility and permissions before considering optimization.', 'site-internals' );
                } elseif (($e['non_innodb_tables']??0)>0||($e['non_utf8mb4_tables']??0)>0||($e['collation_variants']??0)>1) {
                    $text=__( 'The recorded table metadata shows engine or collation differences. Review these with your host; no automatic conversion is recommended.', 'site-internals' );
                }
            }
            if ('' !== $text) {
$advice[]=array($text,$finding['measured_at']);
            }
        }
        if (!$advice) {
return;
        }
        ?>
        <details><summary><?php self::e( __( 'Advice from recorded database checks', 'site-internals' ) ); ?></summary>
            <?php
            foreach ($advice as $a) :
?>
<p><?php self::e( $a[0] ); ?><small class="wpi-muted"> — <?php self::e( DateDisplay::format( $a[1] ) ); ?></small></p><?php endforeach; ?>
        </details>
        <?php
    }

    /**
     * Render.
     *
     * @param array $findings Findings.
     */
    public static function render(array $findings=array()): void
    {
        ?>
        <section class="panel stack wpi-autoload" id="wpi-autoload">
            <h2><?php self::e( __( 'Autoload Manager & Optimization Advisor', 'site-internals' ) ); ?></h2>
            <p class="wpi-muted"><?php self::e( __( 'Inspect individual stored options and review their autoload flags. WordPress normally loads autoloaded settings together on startup. No option values are displayed or deleted.', 'site-internals' ) ); ?></p>
            <?php
            if (!Work::permitted()) :
?>
<p><?php self::e( self::text( 'restricted' ) ); ?></p>
<?php
            else :
                $allowed=Work::mutation_supported();
                if (!$allowed) :
                ?>
                <p><?php self::e( __( 'Inspection only: changing flags requires native single-site configuration, standard autoload selection and no external object cache.', 'site-internals' ) ); ?></p>
                <?php
                endif;
                self::inspect_link( 0,__( 'Inspect options', 'site-internals' ) );
                self::recorded_advice( $findings );
                $code=RequestInput::get( 'wpi_al_result' );
                if (is_string( $code )&&in_array( $code,array('cancelled','restricted','protected','stale','busy','storage','confirmation','unconfirmed','unavailable'),true )) :
                    ?>
                    <p role="status"><?php self::e( self::text( $code ) ); ?></p>
                    <?php
                endif;
                try {
                    $s=Work::view();
                    if ($s['plan']&&$allowed) {
self::render_plan( $s['plan'] );
                    }
                    $record_token=RequestInput::get( 'wpi_al_record' );
                    if (is_string( $record_token )&&preg_match( '/\A[a-f0-9]{48}\z/D',$record_token )) {
foreach ($s['history'] as $entry) {
                        if ($entry['token']===$record_token&&'completed' === $entry['status']) {
                        ?>
                        <p role="status"><?php self::e( self::text( 'completed' ) ); ?></p>
                        <?php
                        break; }
                    }
                    }
                    if ($s['history']) :
                    ?>
                        <details><summary><?php self::e( __( 'Recent autoload changes & recovery', 'site-internals' ) ); ?></summary>
                        <p class="wpi-muted"><?php self::e( __( 'Up to 20 retained site operations. A restore requires a fresh preview and unchanged option identity, payload and flag. Keep your independent backup.', 'site-internals' ) ); ?></p>
                        <?php
                        $seen=array();foreach (array_reverse( $s['history'] ) as $record) :
                            ?>
                            <div class="wpi-autoload-row"><div><strong class="wpi-autoload-name"><?php self::e( $record['name'] ); ?></strong>
                            <small><?php self::e( DateDisplay::format( $record['at'] ) ); ?></small></div>
                            <div><?php self::e( $record['from'].' → '.$record['to'] ); ?></div>
                            <div><?php self::e( self::text( $record['status'] ) ); ?></div>
                            <div>
                            <?php
                            if ($allowed&&!isset( $seen[$record['id']] )&&'completed' === $record['status']) {
self::preview_button( $record['id'],'restore',__( 'Review restore', 'site-internals' ),$record['token'] );}
?>
</div></div>
                            <?php
                            $seen[$record['id']]=true;
endforeach;
?>
                        </details>
                        <?php
                    endif;
                } catch (\Throwable $e) {
                ?>
                <p><?php self::e( self::text( 'storage' ) ); ?></p>
                <?php
                }
                $cursor=Work::id( RequestInput::get( 'wpi_al_cursor' ) );
$nonce=RequestInput::get( 'wpi_al_nonce' );
                if (null !== $cursor&&is_string( $nonce )&&wp_verify_nonce( $nonce,'wpi_autoload_inspect_'.$cursor )) {
                    try {
                        global $wpdb;
                        $work=new Work( $wpdb );
self::render_inventory( $work->inspect( $cursor ) );
                    } catch (\Throwable $e) {
                    ?>
                    <p><?php self::e( self::text( 'unavailable' ) ); ?></p>
                    <?php
                    }
                }
            endif;
            ?>
        </section>
        <?php
    }
}
