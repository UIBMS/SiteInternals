<?php
/**
 * Database maintenance view definitions.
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

require_once dirname( __DIR__ ).'/Diagnostics/class-databasemaintenance.php';
use UIBMS\WPInternals\Diagnostics\DatabaseMaintenance as Work;

/**
 * Database maintenance view class.
 */
final class DatabaseMaintenanceView
{
    const LABELS=array(
        'transients'=>array('Clear expired transients','Expired local database timeout/value pairs. External object caches are not touched.'),
        'spam'=>array('Delete spam comments','Permanently remove comments currently marked as spam.'),
        'trash_comments'=>array('Empty trashed comments','Permanently remove comments already in Trash.'),
        'auto_drafts'=>array('Clean old auto-drafts','Core posts/pages automatically drafted over seven days ago.'),
        'trash_posts'=>array('Empty trashed posts','Only core posts and pages in Trash; native deletion can remove associated data.'),
        'revisions'=>array('Clean old revisions','Retain at least the selected number of newer regular revisions per post/page. Autosaves are excluded.'),
        'autosaves'=>array('Clean old autosaves','Over 30 days old, only if a newer autosave by the same author exists.'),
        'orphan_postmeta'=>array('Clean orphaned post metadata','Metadata whose referenced post does not exist.'),
        'orphan_commentmeta'=>array('Clean orphaned comment metadata','Metadata whose referenced comment does not exist.'),
        'orphan_termmeta'=>array('Clean orphaned term metadata','Metadata whose referenced term does not exist.'),
        'orphan_relationships'=>array('Clean orphaned term relationships','Only confirmed missing posts in registered post-only core taxonomies.'),
        'check'=>array('Check table integrity','Request a native QUICK check on one known core table.'),
        'analyze'=>array('Analyze table','Refresh optimizer statistics for one known core table.'),
        'optimize'=>array('Optimize table','May rebuild a table and reclaim space; additional disk space and locks may be required.'),
        'repair'=>array('Repair selected table','MyISAM only, after a recent check reports corruption. InnoDB repair is not supported.'),
    );
    /**
     * E.
     *
     * @param mixed $s S.
     */
    private static function e($s): void {
echo esc_html( (string) $s );}
    /**
     * T.
     *
     * @param string $s S.
     * @return string
     */
    private static function t(string $s): string{
return TextCatalog::get( $s );}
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
        echo '<form method="post" class="wpi-db-maint-form" action="'.esc_url( admin_url( 'admin-post.php' ) ).'">';
        self::hidden( 'action','wpi_database_maintenance' );
self::hidden( 'wpi_db_intent',$intent );
        self::hidden( 'wpi_nonce',wp_create_nonce( 'wpi_db_maintenance_'.$intent.('' !== $token?'_'.$token:'') ) );
    }
    /**
     * Url.
     *
     * @return string
     */
    private static function url(): string{
return admin_url( 'admin.php?page=wp-internals&wpi_view=database' );}
    /**
     * Label.
     *
     * @param string $op Op.
     * @return string
     */
    private static function label(string $op): string{
return TextCatalog::get( self::LABELS[$op][0]??'Unknown operation' );}
    /**
     * Message.
     *
     * @param string $code Code.
     * @return string
     */
    private static function message(string $code): string
    {
        return TextCatalog::get(
            array('preview'=>'Preview prepared. No cleanup or table maintenance has run.',
            'completed'=>'The selected operation was verified. Review the retained result below.',
            'cancelled'=>'Preview cancelled. No maintenance operation executed.',
            'partial'=>'Operation stopped after partial progress. Review the result and make a fresh preview.',
            'unconfirmed'=>'Completion was not confirmed. Inspect the database and recovery backup; do not retry blindly.',
            'attention'=>'The database engine did not report an unqualified OK. Review table status and hosting guidance.',
            'busy'=>'Another maintenance operation is active or the connection lock is unavailable.',
            'stale'=>'Preview expired, changed, or was already consumed. Prepare a new preview.',
            'cache'=>'Expired transient cleanup is unavailable while an external object cache is active.',
            'table_limit'=>'Table is unavailable, has an unsupported engine, unknown size or exceeds the 32 MiB safety limit.',
            'repair_engine'=>'Only MyISAM table repair is supported.',
            'repair_check'=>'A recent corruption indication from the selected table check is required.',
            'confirmation'=>'Explicit operation authorization and backup confirmation are required.',
            'restricted'=>'Maintenance is restricted or this database configuration is unsupported.',
            'storage'=>'Operation state could not be stored or verified. Review the database before retrying.',
            'budget'=>'Preview or execution budget reached. Review the retained result.',
            'invalid'=>'Invalid maintenance selection.',
            'unavailable'=>'Database operation unavailable. No success is assumed.',)[$code]??'Operation not verified.'
        );
    }
    /**
     * Handle.
     */
    public static function handle(): void
    {
        if (!Work::permitted()) {
wp_die( esc_html( self::message( 'restricted' ) ),'',array('response'=>403) );
return;}
        if ((RequestInput::server( 'REQUEST_METHOD','' ))!=='POST') {
wp_die( esc_html( self::message( 'invalid' ) ),'',array('response'=>405) );
return;}
        $intent=RequestInput::post( 'wpi_db_intent' );
$token=RequestInput::post( 'wpi_db_token','' );
        if (!is_string( $intent )||!in_array( $intent,array('preview','execute','cancel'),true )||!is_string( $token )
            ||('preview' !== $intent&&!preg_match( '/\A[a-f0-9]{48}\z/D',$token ))||('preview' === $intent&&'' !== $token)) {
            wp_die( esc_html( self::message( 'invalid' ) ),'',array('response'=>400) );
return;
        }
        if (!RequestInput::check_post_nonce( 'wpi_db_maintenance_'.$intent.('' !== $token?'_'.$token:''),'wpi_nonce' )) {
return;
        }
        $allowed='preview' === $intent?array('action','wpi_db_intent','wpi_nonce','operation','table','keep','cursor'):('cancel' === $intent?array('action','wpi_db_intent','wpi_nonce','wpi_db_token'):array('action','wpi_db_intent','wpi_nonce','wpi_db_token','wpi_db_confirm','wpi_db_backup'));
        foreach (RequestInput::post_fields() as $k=>$v) {
if (!in_array( $k,$allowed,true )||!is_string( $v )) {
wp_die( esc_html( self::message( 'invalid' ) ),'',array('response'=>400) );
return;}
        }
        require_once dirname( __DIR__ ).'/Monitoring/class-phpstats.php';
\UIBMS\WPInternals\Monitoring\PhpStats::exclude_current();
        global $wpdb;
$result='unavailable';
        try {
            $work=new Work( $wpdb );
            if ('preview' === $intent) {
$work->preview( RequestInput::post_fields() );
$result='preview';} elseif ('cancel' === $intent) {
$work->cancel( $token );
$result='cancelled';} else {
$r=$work->execute( $token,(RequestInput::post( 'wpi_db_confirm','' ))==='1',(RequestInput::post( 'wpi_db_backup','' ))==='1' );
$result=$r['state'];}
        } catch (\Throwable $e) {
            // Only our fixed status identifiers, never raw native/plugin errors.
            $code=$e->getMessage();
            if ($e instanceof \RuntimeException&&in_array( $code,array('busy','stale','cache','table_limit','repair_engine','repair_check','confirmation','restricted','storage','budget','invalid','unavailable'),true )) {
$result=$code;
            }
        }
        require_once __DIR__.'/class-navigation.php';
Navigation::complete( self::url().'&wpi_db_result='.$result.(isset( $r )&&is_array( $r )?'&wpi_db_record='.$r['token']:'') );
    }
    /**
     * Choices.
     *
     * @param array $keys Keys.
     */
    private static function choices(array $keys): void
    {
        foreach ($keys as $op) {
?><div class="wpi-db-maint-choice"><label><input type="radio" name="operation" value="<?php self::e( $op ); ?>" required><strong><?php self::e( self::label( $op ) ); ?></strong></label><small><?php self::e( TextCatalog::get( self::LABELS[$op][1] ) ); ?></small></div>
<?php
        }
    }
    /**
     * Display only the current bounded preview or retained, verified operation.
     * A missing record is unknown, never a zero count or a clean database.
     *
     * @param array|null $plan Plan.
     * @param array|null $last Last.
     * @return array
     */
    private static function cleanup_status(?array $plan,?array $last): array
    {
        if ($plan) {
            $count=count( $plan['items'] );
            return array('state'=>'preview','text'=>sprintf(
                /* translators: %d: number of eligible targets. */
                __( '%d eligible in this window', 'site-internals' ),
                $count
            ),'at'=>$plan['at'],);
        }
        if (!$last) {
return array('state'=>'unknown','text'=>__( 'No recorded result', 'site-internals' ),'at'=>null);
        }
        $done=$last['done'];
$requested=$last['requested'];
        $state=$last['state'];
        $label='completed' === $state?sprintf(
            /* translators: %d: number of removed targets. */
            __( '%d removed in last operation', 'site-internals' ),
            $done
        ):
            ('partial' === $state?sprintf(
                /* translators: %1$d: confirmed removals; %2$d: requested removals. */
                __( '%1$d of %2$d confirmed removed — partial', 'site-internals' ),
                $done,
                $requested
            ):
            sprintf(
                /* translators: %1$d: confirmed removals; %2$d: requested removals. */
                __( '%1$d of %2$d confirmed removed — completion not confirmed', 'site-internals' ),
                $done,
                $requested
            ));
        return array('state'=>$state,'text'=>$label,'at'=>$last['at']);
    }
    /**
     * Next window.
     *
     * @param array $r R.
     */
    private static function next_window(array $r): void
    {
        self::begin( 'preview' );
        foreach (array('operation'=>$r['operation'],'keep'=>(string) $r['keep'],'cursor'=>$r['next']) as $k=>$v) {
self::hidden( $k,$v );
        }
        ?>
        <button type="submit"><?php self::e( __( 'Preview next window', 'site-internals' ) ); ?></button></form>
        <?php
    }
    /**
     * Cleanup rows.
     *
     * @param array|null $plan Plan.
     * @param array      $history History.
     * @param array|null $record Record.
     */
    private static function cleanup_rows(?array $plan,array $history,?array $record): void
    {
        $latest=array();
        foreach (array_reverse( $history ) as $r) {
if (in_array( $r['operation'],Work::CLEAN,true )&&!isset( $latest[$r['operation']] )) {
$latest[$r['operation']]=$r;
        }
        }
        ?>
        <div class="wpi-db-cleanup-list">
        <?php
        foreach (Work::CLEAN as $op) {
            $active=$plan&&($plan['selection']['operation']??null)===$op?$plan:null;
            $last=$latest[$op]??null;
            $status=self::cleanup_status( $active,$last );
            $keep=$active?Work::id( $active['selection']['keep']??null ):($last?Work::id( $last['keep']??null ):null);
            if (null === $keep||$keep<1||$keep>50) {
$keep=5;
            }
            $id='wpi-cleanup-'.$op;
            ?>
            <section class="wpi-db-cleanup-row" id="<?php self::e( $id ); ?>" data-db-cleanup="<?php self::e( $op ); ?>" aria-labelledby="<?php self::e( $id.'-title' ); ?>">
                <div class="wpi-db-cleanup-line">
                    <div class="wpi-db-cleanup-description">
                        <h3 id="<?php self::e( $id.'-title' ); ?>"><?php self::e( self::label( $op ) ); ?></h3>
                        <small><?php self::e( TextCatalog::get( self::LABELS[$op][1] ) ); ?></small>
                    </div>
                    <div class="wpi-db-cleanup-status" data-db-cleanup-status="<?php self::e( $status['state'] ); ?>" tabindex="-1">
                        <strong><?php self::e( $status['text'] ); ?></strong>
                        <?php
                        if (null !== $status['at']) :
?>
<small><?php self::e( DateDisplay::format( $status['at'] ) ); ?></small><?php endif; ?>
                    </div>
                    <div class="wpi-db-cleanup-action">
                        <?php
                        self::begin( 'preview' );
self::hidden( 'operation',$op );
?>
                        <?php
                        if ('revisions' === $op) :
?>
<label class="wpi-db-cleanup-retention" for="<?php self::e( $id.'-keep' ); ?>"><?php self::e( __( 'Keep revisions', 'site-internals' ) ); ?> <input id="<?php self::e( $id.'-keep' ); ?>" name="keep" type="number" min="1" max="50" value="<?php self::e( $keep ); ?>" required></label><?php endif; ?>
                        <button id="<?php self::e( $id.'-button' ); ?>" type="submit" class="primary" data-db-cleanup-button="<?php self::e( $op ); ?>" aria-label="<?php self::e( __( 'Preview cleanup', 'site-internals' ).' — '.self::label( $op ) ); ?>"><?php self::e( __( 'Review & clean', 'site-internals' ) ); ?></button>
                        </form>
                    </div>
                </div>
                <?php
                if ($active) {
self::preview( $active );}
?>
                <?php if (!$plan&&$record&&$last&&$last['token']===$record['token']&&$record['operation']===$op&&'completed' === $record['state']&&'' !== $record['next']&&get_current_user_id() === $record['user']) : ?>
                    <div class="wpi-db-cleanup-next"><small><?php self::e( __( 'Continue through the next bounded window, or start a fresh review above.', 'site-internals' ) ); ?></small><?php self::next_window( $record ); ?></div>
                <?php endif; ?>
            </section>
        <?php } ?></div>
        <?php
    }
    /**
     * Render.
     */
    public static function render(): void
    {
        ?>
        <section class="panel stack wpi-db-maintenance" id="wpi-db-maintenance">
            <h2><?php self::e( __( 'Database Maintenance & Optimization', 'site-internals' ) ); ?></h2>
            <p class="wpi-muted"><?php self::e( __( 'Preview specific cleanup or table actions before authorizing a bounded operation. Nothing runs automatically.', 'site-internals' ) ); ?></p>
            <?php
            if (!Work::permitted()) :
?>
<p><?php self::e( __( 'Maintenance is restricted to authorized single-site administrators on supported native databases.', 'site-internals' ) ); ?></p></section>
<?php
return;
endif;
?>
            <?php
            $result=RequestInput::get( 'wpi_db_result','' );
$plan=Work::view_plan();
$history=Work::history();
$record=null;
                $record_token=RequestInput::get( 'wpi_db_record' );
                foreach ($history as $r) {
if ($r['token']===$record_token) {
$record=$r;
                }
                }
                if (in_array( $result,array('completed','partial','unconfirmed','attention'),true )&&(!$record||$record['state']!==$result)) {
$result='';
                }
                if ('preview' === $result&&!$plan) {
$result='';
                }
                if (is_string( $result )&&'' !== $result) :
                ?>
                <p class="wpi-notice" role="status"
                <?php
                if ('completed' === $result) {
echo ' data-wpi-success';}
?>
><?php self::e( self::message( $result ) ); ?></p>
            <?php endif; ?>
            <details class="wpi-db-maint-group" id="wpi-db-cleanup-manager" open><summary><?php self::e( __( 'Cleanup manager', 'site-internals' ) ); ?></summary>
                <p><?php self::e( __( 'Choose a cleanup action. Each button prepares its own preview; confirm the exact targets before deleting. Results refresh after your action, not through background scans. Counts refer to the current bounded window or last operation, not the whole database.', 'site-internals' ) ); ?></p>
                <?php self::cleanup_rows( $plan,$history,$record ); ?>
                <p class="wpi-muted"><?php self::e( __( 'Published content, attachments, custom post types and network data are excluded from post deletion. Parents with children or comments and larger dependent sets require native WordPress review.', 'site-internals' ) ); ?></p>
            </details>
            <details class="wpi-db-maint-group"
            <?php
            if ($plan&&in_array( $plan['selection']['operation']??'',Work::MAINT,true )) {
echo ' open';}
?>
><summary><?php self::e( __( 'Table maintenance', 'site-internals' ) ); ?></summary>
                <p><?php self::e( __( 'Choose one of ten known site tables, up to 32 MiB of estimated data and indexes, on InnoDB or MyISAM. Commands may block traffic or run longer than the browser request. No arbitrary SQL, plugin tables, table conversion or automatic index changes.', 'site-internals' ) ); ?></p>
                <?php self::begin( 'preview' ); ?>
                <div class="wpi-db-maint-choices"><?php self::choices( Work::MAINT ); ?></div>
                <div class="cluster"><label><?php self::e( __( 'Site table', 'site-internals' ) ); ?> <select name="table">
                <?php
                foreach (Work::TABLES as $table) :
?>
<option value="<?php self::e( $table ); ?>"><?php self::e( $table ); ?></option><?php endforeach; ?></select></label><button type="submit"><?php self::e( __( 'Preview table action', 'site-internals' ) ); ?></button></div>
                </form>
            </details>
            <?php
            if ($plan&&in_array( $plan['selection']['operation']??null,Work::MAINT,true )) {
self::preview( $plan );}
?>
            <?php self::history( $history,null !== $record ); ?>
            <details><summary><?php self::e( __( 'Safety and coverage', 'site-internals' ) ); ?></summary>
                <p><?php self::e( __( 'Keep a current, independently restorable full-site/database backup before confirming. This tool does not create or verify backups. Use a quiet maintenance window; native deletion hooks and table operations may have effects beyond a selected row. Row payload estimates exclude indexes, related rows and filesystem space. Physical disk recovery is not guaranteed. A consumed preview cannot be replayed. Interrupted or partial operations require inspection and a fresh preview.', 'site-internals' ) ); ?></p>
                <p><?php self::e( __( 'Unknown/custom taxonomies and plugin tables are not deleted. Autoload changes, index changes, engine conversion and collation changes require separate review.', 'site-internals' ) ); ?></p>
            </details>
        </section>
        <?php
    }
    /**
     * Preview.
     *
     * @param array $p P.
     */
    private static function preview(array $p): void
    {
        try {
$sel=Work::selection( $p['selection'] );
} catch (\Throwable $e) {
return;}
        $op=$sel['operation'];
$table=in_array( $op,Work::MAINT,true );
$items=$p['items'];
$bytes=0;
        foreach ($items as $r) {
$n=Work::id( $r['bytes']??null );
if (null === $n) {
return;
        }$bytes+=$n;}
        ?>
        <section class="wpi-db-maint-preview stack" data-db-maint-preview>
            <h3 data-db-maint-review-heading tabindex="-1"><?php self::e( __( 'Review', 'site-internals' ).' — '.self::label( $op ) ); ?></h3>
            <p class="wpi-muted"><?php self::e( __( 'Preview created', 'site-internals' ).' '.DateDisplay::format( $p['at'] ).' · '.__( 'Valid for five minutes.', 'site-internals' ) ); ?></p>
            <?php
            if ($table&&count( $items )===1) :
$r=$items[0];
?>
                <p><?php self::e( $sel['table'].' · '.($r['engine']??'').' · '.number_format( $bytes/1048576,2 ).' MiB' ); ?></p>
                <p><?php self::e( __( 'Reported free bytes (may be shared or reusable, not guaranteed reclaimable)', 'site-internals' ).': '.(isset( $r['free'] )?number_format( (float) $r['free'] ):'—') ); ?></p>
            <?php else : ?>
                <p>
                <?php
                self::e(
                    sprintf(
                    /* translators: %1$d: number of previewed targets; %2$d: examined rows; %3$.2f: estimated payload in KiB. */
                        __( '%1$d previewed targets; %2$d rows examined in this window; %3$.2f KiB of selected payload (estimate).', 'site-internals' ),
                        count( $items ),
                        $p['scanned'],
                        $bytes/1024
                    )
                );
                    ?>
                    </p>
                <?php
                if ('revisions' === $op) :
?>
<p>
<?php
                self::e(
                    sprintf(
                    /* translators: %d: minimum number of newer regular revisions to retain per parent. */
                        __( 'Retention: at least %d newer regular revisions per parent.', 'site-internals' ),
                        $sel['keep']
                    )
                );
                    ?>
                    </p><?php endif; ?>
                <?php
                if ($items) :
?>
<details><summary><?php self::e( __( 'Exact target IDs', 'site-internals' ) ); ?></summary><ul>
<?php
foreach ($items as $r) :
?>
<li><?php self::e( (string) ($r['id']??'').(!empty( $r['second'] )?' / '.(string) $r['second']:'') ); ?></li><?php endforeach; ?></ul></details><?php endif; ?>
                <?php
                if (!$items) :
?>
<p><?php self::e( __( 'No eligible target in this window. This does not certify the entire database.', 'site-internals' ) ); ?></p><?php endif; ?>
            <?php endif; ?>
            <?php
            if ($items) :
self::begin( 'execute',$p['token'] );
self::hidden( 'wpi_db_token',$p['token'] );
?>
                <p><strong><?php self::e( __( 'Review the impact before proceeding.', 'site-internals' ) ); ?></strong> <?php self::e( TextCatalog::get( self::LABELS[$op][1] ) ); ?></p>
                <label><input type="checkbox" name="wpi_db_backup" value="1" required> <?php self::e( __( 'I have a current restorable backup, a quiet maintenance window and sufficient disk space.', 'site-internals' ) ); ?></label>
                <label><input type="checkbox" name="wpi_db_confirm" value="1" required> <?php self::e( __( 'I authorize this exact previewed operation and understand it may be irreversible.', 'site-internals' ) ); ?></label>
                <button type="submit" class="primary" data-db-maint-execute><?php self::e( __( 'Confirm and execute', 'site-internals' ) ); ?></button>
                </form>
            <?php endif; ?>
            <?php
            if ('' !== $p['next']) :
self::begin( 'preview' );
foreach (array('operation'=>$op,'table'=>$sel['table'],'keep'=>(string) $sel['keep'],'cursor'=>$p['next']) as $k=>$v) {
self::hidden( $k,$v );}
?>
                <button type="submit"><?php self::e( __( 'Preview next window instead', 'site-internals' ) ); ?></button></form>
            <?php endif; ?>
            <?php
            self::begin( 'cancel',$p['token'] );
self::hidden( 'wpi_db_token',$p['token'] );
?>
<button type="submit"><?php self::e( __( 'Cancel preview', 'site-internals' ) ); ?></button></form>
            <p class="wpi-muted"><?php self::e( __( 'A new preview replaces the previous one. Each next window requires explicit preview and confirmation.', 'site-internals' ) ); ?></p>
        </section>
        <?php
    }
    /**
     * History.
     *
     * @param array $rows Rows.
     * @param bool  $open Open.
     */
    private static function history(array $rows,bool $open=false): void
    {
        ?>
        <details class="wpi-db-maint-history"
        <?php
        if ($open) {
echo ' open';
        }
        ?>
        ><summary><?php self::e( __( 'Recent maintenance operations', 'site-internals' ) ); ?></summary>
        <?php
        if (!$rows) :
?>
<p><?php self::e( __( 'No retained operation records.', 'site-internals' ) ); ?></p><?php else : ?>
            <div class="wpi-db-maint-results"><?php foreach (array_reverse( $rows ) as $r) : ?>
                <div class="wpi-db-maint-result"><strong><?php self::e( self::label( $r['operation'] ).('' !== $r['table']?' · '.$r['table']:'') ); ?></strong><small><?php self::e( DateDisplay::format( $r['at'] ) ); ?></small>
                    <span><?php self::e( $r['done'].' / '.$r['requested'].' · '.TextCatalog::get( 'started' === $r['state']?'Started; completion not confirmed':ucfirst( $r['state'] ) ) ); ?></span>
                    <progress max="<?php self::e( $r['requested'] ); ?>" value="<?php self::e( $r['done'] ); ?>" aria-label="<?php self::e( __( 'Confirmed targets', 'site-internals' ) ); ?>"></progress>
                    <?php
                    if ($r['targets']) :
?>
<details><summary><?php self::e( __( 'Previewed target IDs', 'site-internals' ) ); ?></summary><p><?php self::e( implode( ', ',$r['targets'] ) ); ?></p><small><?php self::e( __( 'Confirmed targets are the first reported number in this order; an interrupted target may require independent verification.', 'site-internals' ) ); ?></small></details><?php endif; ?>
                    <?php
                    if (null !== $r['before']) :
?>
<small><?php self::e( __( 'Reported data + index size before/after', 'site-internals' ).': '.number_format( $r['before']/1048576,2 ).' / '.(null === $r['after']?'—':number_format( $r['after']/1048576,2 )).' MiB' ); ?></small><?php endif; ?>
                    <?php
                    if ($r['corruption']) :
?>
<small><?php self::e( __( 'Engine reported possible corruption. Review host guidance before repair.', 'site-internals' ) ); ?></small><?php endif; ?>
                </div>
            <?php endforeach; ?></div>
        <?php endif; ?></details>
        <?php
    }
}
