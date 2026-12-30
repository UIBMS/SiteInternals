<?php
/** Isolated MOD-02 contract. No network, runtime flags or real database. */
use UIBMS\WPInternals\Modules\Registry;
use UIBMS\WPInternals\Modules\State;
use UIBMS\WPInternals\Admin\ScreenRoutes;

define( 'ABSPATH', dirname( __DIR__ ) . '/' );
$plugin = ABSPATH . 'site-internals/';
require $plugin . 'src/Admin/class-screenroutes.php';

function verify_registry( $ok, $message ) {
	if ( ! $ok ) {
		throw new RuntimeException( $message );
	}
}

$site = 1;
$options = array();
$writes = 0;
$admin = true;
$network = $user = $multi = $switched = $fail = false;
function current_user_can( $cap ) { return 'manage_options' === $cap && $GLOBALS['admin']; }
function is_multisite() { return $GLOBALS['multi']; }
function is_network_admin() { return $GLOBALS['network']; }
function is_user_admin() { return $GLOBALS['user']; }
function ms_is_switched() { return $GLOBALS['switched']; }
function wp_cache_delete( $key, $group ) {}
function get_option( $key, $default ) {
	verify_registry( State::OPTION === $key, 'Unexpected read' );
	return $GLOBALS['options'][ $GLOBALS['site'] ] ?? $default;
}
function update_option( $key, $value, $autoload ) {
	verify_registry( State::OPTION === $key && false === $autoload, 'Only local non-autoloaded state' );
	++$GLOBALS['writes'];
	if ( $GLOBALS['fail'] ) {
		return false;
	}
	$GLOBALS['options'][ $GLOBALS['site'] ] = $value;
	return true;
}
function same_ids( $actual, $expected, $label ) {
	sort( $actual );
	sort( $expected );
	verify_registry( $actual === $expected, $label );
}

verify_registry( ! class_exists( Registry::class, false ), 'Lazy registry' );
verify_registry( array( 'automation' => 'available' ) === ScreenRoutes::observe_modules( 'automation' ), 'Bookmark owner' );
verify_registry( ! ScreenRoutes::observe_modules( 'unknown' ), 'Unknown view has no owner' );
$map = Registry::OWNERS;
same_ids( array_keys( $map['view'] ), array_unique( array_merge( ScreenRoutes::FRAGMENT_VIEWS, array_keys( ScreenRoutes::ALIASES ) ) ), 'Screen parity' );
$hooks = '';
foreach ( glob( $plugin . 'src/Admin/*route*.php' ) as $file ) {
	$hooks .= file_get_contents( $file );
}
preg_match_all( "/'admin_post_(wpi_[a-z_]+)'/", $hooks, $actions );
same_ids( array_keys( $map['action'] ), $actions[1], 'Native action parity' );
preg_match_all( "/'(uibms_wpi_[a-z_]+)'\s*,\s*static function/", file_get_contents( $plugin . 'site-internals.php' ), $jobs );
// Security callbacks register their scheduled names through class constants.
preg_match_all( '/add_action\(\s*Security\\\\([A-Za-z]+)::HOOK\s*,/', file_get_contents( $plugin . 'site-internals.php' ), $security_jobs );
foreach ( $security_jobs[1] as $class ) {
	$source = file_get_contents( $plugin . 'src/Security/class-' . strtolower( $class ) . '.php' );
	verify_registry( 1 === preg_match( "/const\s+HOOK\s*=\s*'(uibms_wpi_[a-z_]+)'/", $source, $job ), 'Security job constant' );
	$jobs[1][] = $job[1];
}
same_ids( array_keys( $map['job'] ), $jobs[1], 'Cron parity' );
preg_match_all( "/'(HTTP_X_WPI_[A-Z_]+)'/", file_get_contents( $plugin . 'src/Admin/class-menu.php' ), $headers );
same_ids( array_keys( $map['header'] ), $headers[1], 'Header parity' );
$diagnostics = file_get_contents( $plugin . 'src/Admin/class-diagnosticaction.php' );
preg_match( '/in_array\( \$group, array\((.*?)\), true/s', $diagnostics, $groups );
preg_match_all( "/'([a-z_]+)'/", $groups[1], $ids );
same_ids( array_keys( $map['group'] ), $ids[1], 'Diagnostic group parity' );
foreach ( $map as $surface => $entries ) {
	foreach ( $entries as $key => $owners ) {
		verify_registry( $owners && ! array_diff( $owners, array_keys( Registry::DEPENDENCIES ) ), $surface . '/' . $key );
	}
}
verify_registry( ! State::observe( 'view', 'missing' ) && ! State::observe( 'invalid', 'core' ), 'Unknown keys' );
verify_registry( array( 'available' ) === array_values( array_unique( Registry::snapshot( State::read(), false ) ) ), 'All providers resolve without cycles' );
verify_registry( State::persist( array() ) && 0 === $writes, 'No initialization write' );
foreach ( array( array( 'shell' ), array( 'x' ), array( 'php', 'php' ), array( 1 ), array( array() ), array( 'bad' => 'php' ) ) as $bad ) {
	verify_registry( ! State::persist( $bad ), 'Reject invalid choice' );
}
$admin = false;
verify_registry( ! State::persist( array( 'php' ) ), 'Capability' );
$admin = true;
$network = true;
verify_registry( ! State::persist( array( 'core' ) ), 'Network admin' );
$network = false;
$user = true;
verify_registry( ! State::persist( array( 'core' ) ), 'User admin' );
$user = false;
$multi = $switched = true;
verify_registry( ! State::persist( array( 'core' ) ) && 0 === $writes, 'Switched blog' );
$multi = $switched = false;
verify_registry( State::persist( array( 'plugins', 'database', 'php' ) ), 'Write' );
verify_registry( State::persist( array( 'php', 'database', 'plugins' ) ) && 1 === $writes, 'Idempotence' );
foreach ( array( 'inspector', 'maintenance', 'monitoring' ) as $id ) {
	verify_registry( 'dependency' === Registry::snapshot( State::read(), false )[ $id ], $id );
}
verify_registry( array( 'plugins' => 'disabled', 'security' => 'available' ) === State::observe( 'plugin', 'custom_path' ), 'Joint alias owner' );
verify_registry( 'disabled' === State::observe( 'profile', 'php' )['php'], 'Profile target' );
$site = 2;
$multi = true;
verify_registry( 'available' === State::observe( 'header', 'HTTP_X_WPI_PHP_REPORT' )['monitoring'] && 'unsupported' === State::observe( 'runtime', 'php_passive' )['monitoring'], 'Live versus passive PHP' );
verify_registry( 'available' === ScreenRoutes::observe_modules( 'plugins' )['plugins'] && 'unsupported' === State::observe( 'plugin', 'activate' )['plugins'], 'Inventory versus mutation' );
verify_registry( array() === State::read() && 'unsupported' === State::observe( 'view', 'security' )['security'], 'Site isolation and scope' );
verify_registry( State::persist( array( 'history' ) ), 'Local multisite preference' );
$site = 1;
$multi = false;
$fail = true;
verify_registry( ! State::persist( array() ), 'Failed write readback' );
$fail = false;
verify_registry( State::persist( array() ) && 'available' === State::observe( 'action', 'wpi_plugin_inspect' )['inspector'], 'Re-enable dependencies' );
foreach ( array( 'bad', array( 'schema' => 2, 'disabled' => array() ), array( 'schema' => 1, 'disabled' => array( 'shell' ) ) ) as $bad ) {
	$options[1] = $bad;
	verify_registry( null === State::read() && ! State::persist( array() ) && $options[1] === $bad, 'No implicit repair' );
	verify_registry( 'invalid' === State::observe( 'view', 'core' )['core'] && 'available' === State::observe( 'view', 'settings' )['shell'], 'Preserve shell' );
}
verify_registry( false !== strpos( file_get_contents( $plugin . 'src/Privacy/class-uninstall.php' ), "'" . State::OPTION . "'" ), 'Uninstall ownership' );
echo "PASS: MOD-02 owners, dependency graph, contexts and storage.\n";
