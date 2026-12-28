<?php
/** MOD-05 integration contract. Run via CLI on a disposable Local WordPress site. */
if ( 'cli' !== PHP_SAPI || count( $argv ) !== 2 ) {
	exit( 2 );
}

require $argv[1];
if ( ! defined( 'WP_HOME' ) || ! preg_match( '#^http://127\.0\.0\.1:[0-9]+$#D', WP_HOME ) ||
	! defined( 'DISABLE_WP_CRON' ) || ! DISABLE_WP_CRON || is_multisite() ) {
	throw new RuntimeException( 'Requires a disposable localhost WordPress site with external Cron disabled.' );
}

use UIBMS\WPInternals\Admin\ModuleAccess;
use UIBMS\WPInternals\Automation\Grant;
use UIBMS\WPInternals\Automation\Scheduler;
use UIBMS\WPInternals\Automation\Store;
use UIBMS\WPInternals\Diagnostics\CoreCronProbe;
use UIBMS\WPInternals\Modules\Lifecycle;
use UIBMS\WPInternals\Modules\State;
use UIBMS\WPInternals\Monitoring\PhpStats;
use UIBMS\WPInternals\Optimization\PolicySettings;
use UIBMS\WPInternals\Security\Policy;

require_once ABSPATH . 'wp-admin/includes/plugin.php';
$source = WP_PLUGIN_DIR . '/site-internals/src/';
foreach ( array(
	'Admin/class-moduleaccess',
	'Automation/class-scheduler',
	'Diagnostics/class-corecronprobe',
	'Modules/class-lifecycle',
	'Monitoring/class-phpstats',
	'Optimization/class-policysettings',
	'Security/class-policy',
) as $class ) {
	require_once $source . $class . '.php';
}
$admin = get_user_by( 'login', 'mod05-admin' );
if ( ! $admin || ! is_plugin_active( 'site-internals/site-internals.php' ) || null === State::record() || State::read() ) {
	throw new RuntimeException( 'Install and activate the candidate on a fresh fixture as mod05-admin.' );
}

function verify_transition( $expected, $actual, string $step ): void {
	if ( $expected !== $actual ) {
		throw new RuntimeException( $step . ' expected ' . var_export( $expected, true ) . ', got ' . var_export( $actual, true ) );
	}
}

function submit_transition( string $operation, string $id = '', ?int $revision = null, ?string $nonce = null ): string {
	$revision = $revision ?? ( State::record()['revision'] ?? 0 );
	return Lifecycle::submit( $operation, $id, $revision, $nonce ?? wp_create_nonce( Lifecycle::nonce_action( $operation, $id, $revision ) ) );
}

$_SERVER['REQUEST_METHOD'] = 'POST';
verify_transition( 'restricted', submit_transition( 'deactivate', 'php' ), 'Anonymous mutation' );
wp_set_current_user( $admin->ID );
verify_transition( 'restricted', submit_transition( 'deactivate', 'php', null, 'invalid' ), 'Invalid nonce' );
$_SERVER['REQUEST_METHOD'] = 'GET';
verify_transition( 'restricted', submit_transition( 'deactivate', 'php' ), 'GET rejected' );
$_SERVER['REQUEST_METHOD'] = 'POST';

$lock = 'wpi-mod:' . substr( hash( 'sha256', DB_NAME . '|' . $wpdb->prefix ), 0, 56 );
$other = new wpdb( DB_USER, DB_PASSWORD, DB_NAME, DB_HOST );
verify_transition( '1', $other->get_var( $other->prepare( 'SELECT GET_LOCK(%s,0)', $lock ) ), 'Other connection owns the site lock' );
verify_transition( 'busy', submit_transition( 'deactivate', 'php' ), 'Concurrent transition is rejected' );
$other->get_var( $other->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );
$other->close();

verify_transition( 'saved', Scheduler::configure( 'php', true, 6 ), 'Schedule PHP' );
verify_transition( 'saved', Scheduler::configure( 'wordpress', true, 12 ), 'Schedule WordPress' );
verify_transition( 'saved', Scheduler::configure_mail( true, Grant::fingerprint( $admin->user_email ) ), 'Authorize digest' );
$before = ( new Store( $wpdb ) )->load();
update_option( PhpStats::OPTION, 10, true );

$block_rate_removal = static function () {
	return 10;
};
add_filter( 'pre_option_' . PhpStats::OPTION, $block_rate_removal );
verify_transition( 'recovery_required', submit_transition( 'deactivate', 'php' ), 'Failed shutdown pauses the transition' );
verify_transition( array( 'monitoring', 'php' ), State::record()['cleanup'] ?? null, 'Journal includes dependent' );
verify_transition( false, State::allows( 'view', 'runtime' ), 'Fail closed while cleanup remains' );
verify_transition( 'recovery_required', submit_transition( 'activate', 'php' ), 'Enable waits for recovery' );
verify_transition( 'stale', submit_transition( 'recover', '', 0 ), 'Stale receipt rejected' );
$mid = ( new Store( $wpdb ) )->load();
verify_transition( $before['profiles']['wordpress'], $mid['profiles']['wordpress'], 'Unrelated grant preserved' );
verify_transition( $before['mail'], $mid['mail'], 'Digest permission preserved' );
verify_transition( $before['digest'], $mid['digest'], 'Unrelated digest event preserved' );
verify_transition( false, $mid['profiles']['php']['enabled'], 'Affected grant revoked' );
verify_transition( 6, $mid['profiles']['php']['hours'], 'Schedule preference retained' );
remove_filter( 'pre_option_' . PhpStats::OPTION, $block_rate_removal );
verify_transition( 'saved', submit_transition( 'recover' ), 'Cleanup retry succeeds' );
verify_transition( false, isset( State::record()['cleanup'] ), 'Cleanup receipt cleared' );
verify_transition( 'dependency', submit_transition( 'activate', 'monitoring' ), 'Dependent cannot enable first' );
verify_transition( 'saved', submit_transition( 'activate', 'php' ), 'Enable parent' );
verify_transition( false, State::allows( 'runtime', 'php_passive' ), 'Dependent remains disabled' );
verify_transition( 'saved', submit_transition( 'activate', 'monitoring' ), 'Enable dependent explicitly' );
verify_transition( 0, PhpStats::configured(), 'Activation does not restore passive collection' );
verify_transition( $mid, ( new Store( $wpdb ) )->load(), 'Activation does not rearm the retired profile or change history' );

verify_transition( 'saved', CoreCronProbe::start(), 'Schedule native Core probe' );
$probe = CoreCronProbe::read();
verify_transition( 'saved', submit_transition( 'deactivate', 'core' ), 'Disable Core' );
verify_transition( false, wp_next_scheduled( CoreCronProbe::HOOK, array( $probe['id'] ) ), 'Remove matching native event' );
verify_transition( 'cancelled', CoreCronProbe::read()['status'] ?? null, 'Retain Core probe record' );
verify_transition( false, ( new Store( $wpdb ) )->load()['profiles']['wordpress']['enabled'], 'Retire only affected WordPress schedule' );

$config = PolicySettings::blank();
$config['rules'] = array( 'revisions' => '10' );
update_option( PolicySettings::OPTION, array( 'core' => $config ), true );
$freeze_history = static function ( $new, $old ) {
	return $old;
};
add_filter( 'pre_update_option_' . PolicySettings::HISTORY, $freeze_history, 10, 2 );
verify_transition( 'recovery_required', submit_transition( 'deactivate', 'optimization' ), 'History write failure keeps receipt' );
verify_transition( true, PolicySettings::read()['core']['paused'], 'Policy paused without resetting its values' );
remove_filter( 'pre_update_option_' . PolicySettings::HISTORY, $freeze_history, 10 );
verify_transition( 'saved', submit_transition( 'recover' ), 'Retry writes section history' );
verify_transition( 'core', get_option( PolicySettings::HISTORY )[0]['section'] ?? null, 'Correct optimization history section' );
verify_transition( 'saved', submit_transition( 'activate', 'optimization' ), 'Enable Optimization workspace' );
verify_transition( true, PolicySettings::read()['core']['paused'], 'Activation leaves optimization paused' );

$security = Policy::blank();
$security['rules']['file_editor'] = true;
update_option( Policy::OPTION, $security, true );
verify_transition( 'security_review', submit_transition( 'deactivate', 'security' ), 'Require explicit security reversal' );
verify_transition( true, State::allows( 'view', 'security' ), 'Security controls remain reachable' );
verify_transition( $security, get_option( Policy::OPTION ), 'No security settings changed' );
delete_option( Policy::OPTION );
$rules_file = ABSPATH . '.htaccess';
if ( ! file_exists( $rules_file ) ) {
	$orphan = "# BEGIN Site Internals Security\nOptions -Indexes\n# END Site Internals Security\n";
	file_put_contents( $rules_file, $orphan );
	try {
		verify_transition( 'security_review', submit_transition( 'deactivate', 'security' ), 'Guard orphaned managed server rules' );
		verify_transition( $orphan, file_get_contents( $rules_file ), 'Managed server file left untouched' );
	} finally {
		unlink( $rules_file );
	}
}
verify_transition( 'saved', submit_transition( 'deactivate', 'security' ), 'Deactivate after security is clear' );

$freeze_state = static function ( $new, $old ) {
	return $old;
};
add_filter( 'pre_update_option_' . State::OPTION, $freeze_state, 10, 2 );
verify_transition( 'unavailable', submit_transition( 'deactivate', 'infrastructure' ), 'State write failure stops the transition' );
verify_transition( true, State::allows( 'view', 'infrastructure' ), 'Failed state write leaves module available' );
remove_filter( 'pre_update_option_' . State::OPTION, $freeze_state, 10 );
verify_transition( 'saved', submit_transition( 'deactivate', 'infrastructure' ), 'Disable Infrastructure' );
verify_transition( 'display', ModuleAccess::default_settings(), 'Settings keeps a permanent default' );
verify_transition(
	array( 'runtime' => array(), 'database' => array(), 'settings' => array( 'about' ) ),
	ModuleAccess::navigation_groups( array( 'infrastructure' => array( 'runtime', 'database' ), 'settings' => array( 'about' ) ) ),
	'Keep available children reachable without their former parent'
);

echo "PASS WordPress lifecycle, native Cron, failure recovery, authorization and navigation contract\n";
