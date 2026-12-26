<?php
/**
 * Automation definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

if (!defined( 'ABSPATH' )) {
exit; }
require_once __DIR__.'/class-datedisplay.php';
require_once dirname( __DIR__ ).'/Support/class-requestinput.php';
use UIBMS\WPInternals\Support\RequestInput;

require_once __DIR__.'/class-settings.php';
use UIBMS\WPInternals\Automation\Scheduler;
use UIBMS\WPInternals\Automation\State;
use UIBMS\WPInternals\Automation\Grant;

/**
 * Automation class.
 */
final class Automation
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
     * Title.
     *
     * @param string $id Id.
     * @return string
     */
    private static function title(string $id): string {
return TextCatalog::get( array('wordpress'=>'WordPress','database'=>'Database','php'=>'PHP')[$id]??'Unknown' );}
    /**
     * Status.
     *
     * @param string $s S.
     * @return string
     */
    private static function status(string $s): string
    {
        return TextCatalog::get(
            array('never'=>'Not run yet','disabled'=>'Disabled','pending'=>'Scheduled / pending','running'=>'Running',
            'saved'=>'Recorded','partial'=>'Partial result','failed'=>'Failed','restricted'=>'Restricted / reauthorization required',
            'deferred'=>'Deferred: diagnostic busy','indeterminate'=>'Interrupted / outcome unconfirmed','missing'=>'Native event missing; reconcile',
            'overdue'=>'Overdue','accepted'=>'Accepted by mail transport, not delivery confirmation',
            'suppressed'=>'No email submitted','unknown'=>'Submission outcome unconfirmed','unread'=>'Unread','read'=>'Read',
            'dismissed'=>'Dismissed',
            'claimed'=>'Claimed; outcome not confirmed',
            'ready'=>'Ready',)[$s]??'Not verified'
        );
    }
    /**
     * Date.
     *
     * @param int $at At.
     * @return string
     */
    private static function date(int $at): string
    {
        if (!$at) {
return __( 'Not recorded', 'site-internals' );
        }
        return DateDisplay::format( $at );
    }
    /**
     * Url.
     *
     * @param string $tab Tab.
     * @return string
     */
    private static function url(string $tab): string {
return Settings::url( 'automation',$tab );}
    /**
     * Begin.
     *
     * @param string $action Action.
     */
    private static function begin(string $action): void
    {
        echo '<form method="post" class="wpi-automation-form" action="'.esc_url( admin_url( 'admin-post.php' ) ).'">';
        echo '<input type="hidden" name="action" value="wpi_automation"><input type="hidden" name="wpi_action" value="'.esc_attr( $action ).'">';
        self::hidden( 'wpi_nonce',wp_create_nonce( 'wpi_automation_'.$action ) );
    }
    /**
     * Hidden.
     *
     * @param string $key Key.
     * @param string $value Value.
     */
    private static function hidden(string $key,string $value): void
    {
echo '<input type="hidden" name="'.esc_attr( $key ).'" value="'.esc_attr( $value ).'">';}
    /**
     * Button.
     *
     * @param string $label Label.
     */
    private static function button(string $label): void
    {
echo '<button type="submit">'.esc_html( TextCatalog::get( $label ) ).'</button>';}
    /**
     * Check title.
     *
     * @param string $id Id.
     * @return string
     */
    private static function check_title(string $id): string
    {
        if (strpos( $id,'core.' )===0) {
return CoreText::title( $id );
        }
        if (strpos( $id,'database.' )===0) {
return DatabaseText::title( $id );
        }
        return RuntimeText::title( $id );
    }
    /**
     * Explanation.
     *
     * @param array $row Row.
     * @return string
     */
    private static function explanation(array $row): string
    {
        if (!isset( $row['evidence'] )) {
            // Alerts deliberately do not duplicate measurement values; do not
            // fill missing evidence with zero or pretend older evidence is current.
            $notes=array('runtime_php_eol'=>'A scheduled PHP lifecycle observation reported an upstream security-support end date in the past.',
                'runtime_php_near_eol'=>'A scheduled PHP lifecycle observation reported an approaching support end date.',
                'runtime_mariadb_eol'=>'A scheduled database lifecycle observation reported a branch past its community maintenance end date.',);
            if (strpos( $row['check_id'],'core.' )===0) {
return CoreText::description( $row['code'] );
            }
            return TextCatalog::get( $notes[$row['code']]??'A scheduled check reported an issue. Review the retained scheduled evidence and its timestamp.' );
        }
        if ('budget_exhausted' === $row['code']) {
return __( 'The cooperative diagnostic budget was reached; no verified conclusion is available.', 'site-internals' );
        }
        if (in_array( $row['status'],array('restricted','not_verified'),true )&&'check_failed' === $row['code']) {
return __( 'The check could not be completed. Missing evidence is not a healthy result.', 'site-internals' );
        }
        if (strpos( $row['check_id'],'core.' )===0) {
return CoreText::description( $row['code'] );
        }
        if (strpos( $row['check_id'],'database.' )===0) {
return DatabaseText::description( $row );
        }
        return RuntimeText::description( $row );
    }
    /**
     * Render.
     */
    public static function render(): void
    {
        if (!current_user_can( 'manage_options' )) {
return;
        }
        require_once dirname( __DIR__ ).'/Automation/class-scheduler.php';
        $tab=(RequestInput::get( 'wpi_tab','' ))==='notifications'?'notifications':'schedules';
        $u=wp_get_current_user();
        $email=$u->exists()?(string) $u->user_email:'';
        self::workspace( Scheduler::read(),$tab,$email,Grant::fingerprint( $email ),RequestInput::get( 'wpi_auto_result','' ) );
    }
    /**
     * Presentation contract: use only recorded, already validated data.
     *
     * @param array       $view View.
     * @param string      $tab Tab.
     * @param string      $email Email.
     * @param string|null $confirmation Confirmation.
     * @param mixed       $outcome Outcome.
     */
    public static function workspace(array $view,string $tab,string $email='',?string $confirmation=null,$outcome=''): void
    {
        ?>
        <section id="wpi-automation" class="stack" aria-labelledby="wpi-automation-heading">
            <header class="panel wpi-section-head"><div><h3 id="wpi-automation-heading"><?php self::e( __( 'Automation', 'site-internals' ) ); ?></h3>
                <p class="wpi-muted"><?php self::e( __( 'Optional scheduled diagnostics and local notifications. Nothing runs until you explicitly enable it.', 'site-internals' ) ); ?></p></div></header>
            <nav class="wpi-nav" aria-label="<?php self::e( __( 'Automation sections', 'site-internals' ) ); ?>">
                <?php foreach (array('schedules'=>'Schedules','notifications'=>'Notifications') as $id=>$label) : ?>
                <a href="<?php echo esc_url( self::url( $id ) ); ?>"
                <?php
                if ($tab===$id) {
echo ' aria-current="page"';}
?>
><?php self::e( TextCatalog::get( $label ) ); ?></a>
                <?php endforeach; ?>
            </nav>
            <?php if (in_array( $outcome,array('saved','busy','restricted'),true )) : ?>
            <div class="wpi-notice" role="status"
            <?php
            if ('saved' === $outcome) {
echo ' data-wpi-success';}
?>
><p>
            <?php
            self::e(
                TextCatalog::get(
                    array('saved'=>'Configuration saved. Review the current event and result status.',
                    'busy'=>'Another automation operation is active. No change was confirmed.',
                    'restricted'=>'The operation was not confirmed. Review permissions, stored state and native scheduling before reconciling.',)[$outcome]
                )
            );
                ?>
                </p></div>
            <?php endif; ?>
            <?php if (($view['storage']??'restricted')==='restricted'||!isset( $view['state'] )) : ?>
            <div class="panel" role="status"><h3><?php self::e( __( 'Automation storage unavailable', 'site-internals' ) ); ?></h3><p><?php self::e( __( 'No schedule or notification changes can be confirmed. Existing manual diagnostics are unaffected.', 'site-internals' ) ); ?></p></div>
            <?php
            else :
$s=$view['state'];
?>
                <?php if ('schedules' === $tab) : ?>
                <div class="panel"><h3><?php self::e( __( 'Native scheduling', 'site-internals' ) ); ?></h3>
                    <p class="wpi-muted"><?php self::e( __( 'WordPress Cron is best-effort. Low traffic or hosting restrictions may delay execution. Intervals use elapsed hours, not a fixed wall-clock time. No external requests, repairs or complete Deep scans are scheduled.', 'site-internals' ) ); ?></p>
                    <?php
                    if (defined( 'DISABLE_WP_CRON' )&&DISABLE_WP_CRON) :
?>
<p><?php self::e( __( 'Page-triggered Cron is disabled. Your host may provide a separate Cron trigger; execution has not been tested here.', 'site-internals' ) ); ?></p><?php endif; ?>
                    <?php
                    self::begin( 'reconcile' );
self::button( 'Reconcile existing schedules' );
?>
</form>
                </div>
                <datalist id="wpi-auto-hours">
                    <?php foreach (array( State::MIN_HOURS, 6, 12, State::DEFAULT_HOURS, State::MAX_HOURS ) as $hours) : ?>
                        <option value="<?php echo esc_attr( (string) $hours ); ?>">
                    <?php endforeach; ?>
                </datalist>
                <?php
                foreach (State::PROFILES as $id=>$checks) :
$p=$s['profiles'][$id];
?>
                <article class="panel stack wpi-automation-profile" data-profile="<?php echo esc_attr( $id ); ?>">
                    <header class="wpi-section-head"><h3><?php self::e( self::title( $id ) ); ?></h3><span><?php self::e( self::status( $view['profiles'][$id]??'never' ) ); ?></span></header>
                    <?php
                    self::begin( 'save_profile' );
self::hidden( 'wpi_profile',$id );
?>
                        <label><input type="checkbox" name="wpi_enabled" value="1"
                        <?php
                        if ($p['enabled']) {
echo ' checked';}
?>
> <?php self::e( __( 'Enable scheduled diagnostics', 'site-internals' ) ); ?></label>
                        <label for="wpi-hours-<?php echo esc_attr( $id ); ?>"><?php self::e( sprintf(
                            /* translators: 1: minimum hours, 2: maximum hours. */
                            __( 'Interval (hours, %1$d–%2$d)', 'site-internals' ),
                            State::MIN_HOURS,
                            State::MAX_HOURS
                        ) ); ?></label>
                        <input id="wpi-hours-<?php echo esc_attr( $id ); ?>" name="wpi_hours" type="number" min="<?php echo esc_attr( (string) State::MIN_HOURS ); ?>" max="<?php echo esc_attr( (string) State::MAX_HOURS ); ?>" step="1" list="wpi-auto-hours" value="<?php self::e( $p['hours'] ); ?>" required>
                        <label for="wpi-first-<?php echo esc_attr( $id ); ?>"><?php self::e( __( 'First run in site timezone (optional)', 'site-internals' ) ); ?></label>
                        <input id="wpi-first-<?php echo esc_attr( $id ); ?>" name="wpi_first" type="datetime-local">
                        <p class="wpi-muted"><?php self::e( __( 'Leave empty to start after the interval. Saving an enabled profile authorizes a new schedule. Ambiguous daylight-saving times are rejected.', 'site-internals' ) ); ?></p>
                        <?php self::button( 'Save schedule' ); ?>
                    </form>
                    <?php
                    if ($p['enabled']) :
self::begin( 'disable_profile' );
self::hidden( 'wpi_profile',$id );
self::hidden( 'wpi_hours',(string) $p['hours'] );
self::button( 'Disable schedule' );
?>
</form><?php endif; ?>
                    <dl class="wpi-automation-facts">
                        <?php foreach (array('Next due'=>$p['due'],'Last started'=>$p['started'],'Last finished'=>$p['finished']) as $label=>$at) : ?>
                        <dt><?php self::e( TextCatalog::get( $label ) ); ?></dt><dd><?php self::e( self::date( $at ) ); ?></dd>
                        <?php endforeach; ?>
                        <dt><?php self::e( __( 'Last recorded outcome', 'site-internals' ) ); ?></dt><dd><?php self::e( self::status( $p['outcome'] ) ); ?></dd>
                    </dl>
                    <details><summary><?php self::e( __( 'Scheduled check coverage', 'site-internals' ) ); ?></summary>
                        <ul>
                        <?php
                        foreach ($checks as $check) :
?>
<li><?php self::e( self::check_title( $check ) ); ?></li><?php endforeach; ?></ul>
                        <p class="wpi-muted"><?php self::e( __( 'Limited profile only. Active connectivity, vulnerability, integrity, cache and media tests remain manual.', 'site-internals' ) ); ?></p>
                    </details>
                    <?php
                    foreach (array('attempt'=>'Latest incomplete scheduled attempt','snapshot'=>'Latest retained scheduled evidence') as $slot=>$label) :
if (null === $p[$slot]) {
continue;
} $snap=$p[$slot];
?>
                    <details><summary><?php self::e( TextCatalog::get( $label ) ); ?></summary>
                        <p><?php self::e( self::date( $snap['at'] ) ); ?> · <?php self::e( TextCatalog::get( 'cli' === $snap['context']?'WP-CLI context':'WP-Cron context' ) ); ?></p>
                        <p class="wpi-muted"><?php self::e( __( 'This is scheduled runtime evidence, not an interactive web measurement. An incomplete later attempt may leave earlier usable evidence here.', 'site-internals' ) ); ?></p>
                        <?php foreach ($snap['findings'] as $row) : ?>
                        <div class="panel"><h4><?php self::e( self::check_title( $row['check_id'] ) ); ?></h4>
                            <a class="wpi-text-action" href="<?php echo esc_url( admin_url( 'admin.php?page=wp-internals&wpi_view=findings&wpi_tab=history&wpi_area='.array('wordpress'=>'core','database'=>'database','php'=>'runtime')[$id].'&wpi_check='.$row['check_id'].'&wpi_lane=scheduled_'.$snap['context'] ) ); ?>"><?php self::e( __( 'Review scheduled history', 'site-internals' ) ); ?></a>
                            <p><?php self::e( TextCatalog::get( array('healthy'=>'Healthy','information'=>'Information','optimization'=>'Opportunity','warning'=>'Warning','critical'=>'Critical','restricted'=>'Restricted','not_verified'=>'Not verified')[$row['status']] ) ); ?></p>
                            <p><?php self::e( self::explanation( $row ) ); ?></p>
                            <details><summary><?php self::e( __( 'Measurements', 'site-internals' ) ); ?></summary><dl class="wpi-automation-facts">
                            <?php
                            foreach (EvidenceText::rows( $row ) as $fact) :
?>
<dt><?php self::e( $fact[0] ); ?></dt><dd><?php self::e( $fact[1] ); ?></dd><?php endforeach; ?>
                            </dl></details>
                        </div>
                        <?php endforeach; ?>
                    </details>
                    <?php endforeach; ?>
                </article>
                <?php endforeach; ?>
                <?php else : ?>
                <article class="panel stack"><h3><?php self::e( __( 'Notification preferences', 'site-internals' ) ); ?></h3>
                    <?php self::begin( 'severity' ); ?>
                    <fieldset><legend><?php self::e( __( 'Notify about', 'site-internals' ) ); ?></legend>
                    <?php
                    $severity_labels = array( 'warning' => 'Warnings and critical findings', 'critical' => 'Critical findings only' );
                    foreach (State::ALERT_SEVERITIES as $v) :
                    ?>
                        <label><input type="radio" name="wpi_severity" value="<?php echo esc_attr( $v ); ?>"
                        <?php
                        if ($s['severity']===$v) {
echo ' checked';}
?>
> <?php self::e( TextCatalog::get( $severity_labels[$v] ) ); ?></label>
                    <?php endforeach; ?>
                    </fieldset><?php self::button( 'Save preferences' ); ?></form>
                </article>
                <article class="panel stack"><h3><?php self::e( __( 'Optional email digest', 'site-internals' ) ); ?></h3>
                    <p><?php self::e( self::status( $view['mail_status']??'disabled' ) ); ?></p>
                    <p class="wpi-muted"><?php self::e( __( 'Off by default. At most one daily submission to the confirmed current administrator account, only when new alerts exist. Mail acceptance is not proof of receipt.', 'site-internals' ) ); ?></p>
                    <p><?php self::e( __( 'Last submission attempt', 'site-internals' ) ); ?>: <?php self::e( self::date( $s['mail']['last_attempt'] ) ); ?></p>
                    <?php
                    if (null !== $confirmation) :
self::begin( 'enable_mail' );
self::hidden( 'wpi_confirmation',$confirmation );
?>
                        <label><input type="checkbox" name="wpi_consent" value="1" required> 
                        <?php
                        self::e(
                            sprintf(
                            /* translators: %s: current account email address. */
                                __( 'I authorize daily digests to my current account: %s', 'site-internals' ),
                                $email
                            )
                        );
                            ?>
                            </label>
                        <?php self::button( 'Enable email digest' ); ?></form><?php endif; ?>
                    <?php
                    if ($s['mail']['enabled']) :
self::begin( 'disable_mail' );
self::button( 'Disable email digest' );
?>
</form><?php endif; ?>
                </article>
                <article class="panel stack"><h3><?php self::e( __( 'Local inbox', 'site-internals' ) ); ?></h3>
                    <p class="wpi-muted"><?php self::e( __( 'Up to 100 notifications, retained for 30 days with bounded cleanup. Unchanged issues do not create repeated alerts.', 'site-internals' ) ); ?></p>
                    <?php
                    if ('ready' !== $s['alert_status']) :
?>
<p role="status"><?php self::e( __( 'Some alerts could not be recorded. Review storage capacity or permissions.', 'site-internals' ) ); ?></p><?php endif; ?>
                    <?php
                    if (empty( $view['alerts'] )) :
?>
<p><?php self::e( __( 'No notifications yet.', 'site-internals' ) ); ?></p><?php endif; ?>
                    <?php foreach ($view['alerts']??array() as $row) : ?>
                    <div class="panel stack"><header class="wpi-section-head"><h4><?php self::e( self::check_title( $row['check_id'] ) ); ?></h4><span><?php self::e( TextCatalog::get( 'critical' === $row['severity']?'Critical':'Warning' ) ); ?></span></header>
                        <p><?php self::e( self::title( $row['profile'] ) ); ?> · <?php self::e( TextCatalog::get( 'cli' === $row['context']?'WP-CLI context':'WP-Cron context' ) ); ?> · <?php self::e( self::date( (int) $row['created_at'] ) ); ?> · <?php self::e( self::status( $row['state'] ) ); ?></p>
                        <p><?php self::e( self::explanation( $row ) ); ?></p>
                        <p class="wpi-muted"><?php self::e( __( 'Email', 'site-internals' ) ); ?>: <?php self::e( self::status( $row['delivery'] ) ); ?></p>
                        <?php if ('dismissed' !== $row['state']) : ?>
                        <?php
                        if ('unread' === $row['state']) :
self::begin( 'read' );
self::hidden( 'wpi_alert',$row['id'] );
self::button( 'Mark read' );
?>
</form><?php endif; ?>
                        <?php
                        self::begin( 'dismiss' );
self::hidden( 'wpi_alert',$row['id'] );
self::button( 'Dismiss' );
?>
</form>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </article>
                <?php endif; ?>
            <?php endif; ?>
        </section>
        <?php
    }
    /**
     * Every mutation has a native authenticated POST and command-specific nonce.
     */
    public static function handle(): void
    {
        if (!current_user_can( 'manage_options' )) {
wp_die( esc_html__( 'You are not allowed to manage automation.','site-internals' ),'',array('response'=>403) );
return;}
        if ((RequestInput::server( 'REQUEST_METHOD','' ))!=='POST') {
wp_die( esc_html__( 'A POST request is required.','site-internals' ),'',array('response'=>405) );
return;}
        $action=RequestInput::post( 'wpi_action','' );
        $actions=array('save_profile','disable_profile','reconcile','severity','enable_mail','disable_mail','read','dismiss');
        if (!is_string( $action )||!in_array( $action,$actions,true )) {
wp_die( esc_html__( 'Unknown automation action.','site-internals' ),'',array('response'=>400) );
return;}
        if (!RequestInput::check_post_nonce( 'wpi_automation_'.$action,'wpi_nonce' )) {
return;
        }
        require_once dirname( __DIR__ ).'/Automation/class-scheduler.php';
        $out='restricted';
$tab='schedules';
        if (in_array( $action,array('save_profile','disable_profile'),true )) {
            $profile=RequestInput::post( 'wpi_profile','' );
$hours=State::hours( RequestInput::post( 'wpi_hours' ) );
            $enabled='save_profile' === $action&&(RequestInput::post( 'wpi_enabled','' ))==='1';
            $raw=RequestInput::post( 'wpi_first','' );
$first='' === $raw?null:State::first_time( $raw,time(),wp_timezone() );
            if (is_string( $profile )&&null !== $hours&&('' === $raw||null !== $first)&&in_array( RequestInput::post( 'wpi_enabled','' ),array('','1'),true )) {
                $out=Scheduler::configure( $profile,$enabled,$hours,$first );
            }
        } elseif ('reconcile' === $action) {
$out=Scheduler::reconcile();
        } else {
            $tab='notifications';
            $severity=RequestInput::post( 'wpi_severity' );
$confirmation=RequestInput::post( 'wpi_confirmation' );
$alert=RequestInput::post( 'wpi_alert' );
            if ('severity' === $action&&is_string( $severity )) {
$out=Scheduler::severity( $severity );
            } elseif ('enable_mail' === $action&&(RequestInput::post( 'wpi_consent','' ))==='1'&&is_string( $confirmation )) {
$out=Scheduler::configure_mail( true,$confirmation );
            } elseif ('disable_mail' === $action) {
$out=Scheduler::configure_mail( false );
            } elseif (in_array( $action,array('read','dismiss'),true )&&is_string( $alert )) {
$out=Scheduler::mark( $alert,'read' === $action?'read':'dismissed' );
            }
        }
        if (!in_array( $out,array('saved','busy','restricted'),true )) {
$out='restricted';
        }
        require_once __DIR__.'/class-navigation.php';
        Navigation::complete( self::url( $tab ).'&wpi_auto_result='.$out );
    }
}
