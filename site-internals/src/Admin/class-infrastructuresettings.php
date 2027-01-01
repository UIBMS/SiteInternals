<?php
/**
 * Infrastructure settings definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }
require_once __DIR__ . '/class-datedisplay.php';
require_once dirname( __DIR__ ) . '/Support/class-requestinput.php';
use UIBMS\WPInternals\Support\RequestInput;


require_once __DIR__ . '/class-settings.php';
require_once __DIR__ . '/class-monitoringpreferences.php';
require_once dirname( __DIR__ ) . '/Diagnostics/class-infrastructure.php';
use UIBMS\WPInternals\Diagnostics\Infrastructure as Collector;
require_once dirname( __DIR__ ) . '/Diagnostics/class-cacheservices.php';
use UIBMS\WPInternals\Diagnostics\CacheServices;

/** Personal, site-scoped interface defaults; no diagnostic readings stored here. */
final class InfrastructureSettings {

	const KEY          = MonitoringPreferences::KEY;
	const MAX_HOURS    = MonitoringPreferences::MAX_HOURS;
	const MAX_INTERVAL = MonitoringPreferences::MAX_INTERVAL;
	const SECTIONS     = Settings::INFRA_SECTIONS;

	/**
	 * T.
	 *
	 * @param string $s S.
	 * @return string
	 */
	private static function t( string $s ): string {
		return TextCatalog::get( $s ); }
	/**
	 * E.
	 *
	 * @param mixed $s S.
	 */
	private static function e( $s ): void {
		echo esc_html( (string) $s ); }

	/**
	 * Compatibility wrappers for existing Infrastructure renderers and fixtures.
	 *
	 * @return array
	 */    public static function defaults(): array {
		return MonitoringPreferences::infrastructure( MonitoringPreferences::defaults() ); }
	/**
	 * Valid interval.
	 *
	 * @param mixed $n N.
	 * @return bool
	 */
public static function valid_interval( $n ): bool {
	return MonitoringPreferences::valid_interval( $n ); }
	/**
	 * Normalize.
	 *
	 * @param mixed $saved Saved.
	 * @return array
	 */
public static function normalize( $saved ): array {
	return MonitoringPreferences::infrastructure( $saved ); }
	/**
	 * Read.
	 *
	 * @return array
	 */
public static function read(): array {
	return MonitoringPreferences::infrastructure( MonitoringPreferences::read() ); }
	/**
	 * Parse.
	 *
	 * @param array $post Post.
	 * @return array|null
	 */
public static function parse( array $post ): ?array {
	return MonitoringPreferences::parse_infrastructure( $post ); }
	/**
	 * Duration text.
	 *
	 * @param int $seconds Seconds.
	 * @return string
	 */
public static function duration_text( int $seconds ): string {
	return MonitoringPreferences::duration_text( $seconds ); }
	/**
	 * Duration.
	 *
	 * @param int    $seconds Seconds.
	 * @param string $prefix Prefix.
	 * @param bool   $named Named.
	 */
public static function duration( int $seconds, string $prefix, bool $named = false ): void {
	MonitoringPreferences::duration( $seconds, $prefix, $named ); }

	/**
	 * Section head.
	 *
	 * @param string $title Title.
	 * @param string $desc Desc.
	 */
private static function section_head( string $title, string $desc ): void {
	?><header class="wpi-infra-settings-section-head"><h3><?php self::e( TextCatalog::get( $title ) ); ?></h3><p class="wpi-muted"><?php self::e( TextCatalog::get( $desc ) ); ?></p></header>
	<?php
}

	/**
	 * Policies.
	 *
	 * @param string $title Title.
	 * @param string $desc Desc.
	 * @param array  $rows Rows.
	 * @param string $note Note.
	 */
private static function policies( string $title, string $desc, array $rows, string $note = '' ): void {
	?>
		<section class="panel wpi-infra-settings-card"><?php self::section_head( $title, $desc ); ?><dl class="wpi-infra-policy-list">
		<?php
		foreach ( $rows as $row ) :
			?>
<div class="wpi-infra-policy-row"><dt><?php self::e( TextCatalog::get( $row[0] ) ); ?><small><?php self::e( TextCatalog::get( $row[1] ) ); ?></small></dt><dd><?php self::e( TextCatalog::get( $row[2] ) ); ?></dd></div><?php endforeach; ?></dl>
		<?php
		if ( '' !== $note ) :
			?>
<p class="wpi-infra-note"><?php self::e( TextCatalog::get( $note ) ); ?></p><?php endif; ?></section>
		<?php
}

	/**
	 * Render.
	 */
public static function render(): void {
	$allowed     = current_user_can( 'manage_options' );
	$infra       = Settings::infrastructure_allowed() && ModuleAccess::allows( 'section', 'settings.monitoring' );
	$prefs       = MonitoringPreferences::defaults();
	$notice      = '';
	$section     = RequestInput::post( 'wpi_settings_category', RequestInput::get( 'wpi_settings_category', $infra ? 'monitoring' : 'display' ) );
	$cache_prefs = CacheServices::defaults();
	$test        = array();
	if ( ! is_string( $section ) || ! isset( self::SECTIONS[ $section ] ) ) {
		$section = 'monitoring';
	}
	if ( $allowed ) {
		$prefs = MonitoringPreferences::read();
		if ( $infra ) {
			$cache_prefs = CacheServices::preferences();
		}
		$action = RequestInput::post( 'wpi_settings_action', '' );
		if ( ( RequestInput::server( 'REQUEST_METHOD', '' ) ) === 'POST' && in_array( $action, array( 'save', 'restore' ), true ) ) {
			if ( ! RequestInput::check_post_nonce( 'wpi_infrastructure_settings', 'wpi_settings_nonce' ) ) {
				return;
			}
			if ( $infra ) {
				$new = 'restore' === $action ? MonitoringPreferences::defaults() : MonitoringPreferences::parse( RequestInput::post_fields(), $prefs );
			} else {
				$base    = 'restore' === $action ? MonitoringPreferences::defaults() : $prefs;
				$display = MonitoringPreferences::parse_display( 'restore' === $action ? array() : RequestInput::post_fields(), $base );
				$new     = null === $display ? null : array_replace( $prefs, $display );
			}
			if ( null === $new ) {
				$notice = __( 'Invalid monitoring or display preferences. Nothing was changed.', 'site-internals' ); } else {
				if ( $new !== $prefs ) {
					$record = $new;
					if ( ! $infra ) {
						$record = array_replace( MonitoringPreferences::stored(), $display );
					}
					update_user_option( get_current_user_id(), self::KEY, $record, false );
				}
					$prefs  = MonitoringPreferences::read();
					$notice = $prefs === $new ? ( 'restore' === $action ? 'Default preferences restored.' : 'Preferences saved.' ) : 'Preferences could not be saved.';
				}
		}
		if ( ( RequestInput::server( 'REQUEST_METHOD', '' ) ) === 'POST' && 'save_privacy' === $action ) {
			require_once dirname( __DIR__ ) . '/Privacy/class-preferences.php';
			$section = 'privacy';
			$ok      = \UIBMS\WPInternals\Privacy\Preferences::save_request();
			$notice  = $ok ? __( 'Privacy preferences saved.', 'site-internals' ) : __( 'Privacy preferences could not be saved.', 'site-internals' );
		}
		if ( ( RequestInput::server( 'REQUEST_METHOD', '' ) ) === 'POST' && $infra && 'save_php_passive' === $action ) {
			if ( ! RequestInput::check_post_nonce( 'wpi_infrastructure_settings', 'wpi_settings_nonce' ) ) {
				return;
			}
			require_once dirname( __DIR__ ) . '/Monitoring/class-phpstats.php';
			$section = 'monitoring';
			require_once dirname( __DIR__ ) . '/Modules/class-lifecycle.php';
			$rate   = RequestInput::post( 'wpi_php_passive_rate' );
			$ok     = \UIBMS\WPInternals\Modules\Lifecycle::write_if_available(
				'post',
				'settings.save_php_passive',
				static function () use ( $rate ): bool {
					return \UIBMS\WPInternals\Monitoring\PhpStats::configure( $rate );
				}
			);
			$notice = $ok ? 'PHP collection preference saved.' : 'PHP collection preference could not be saved.';
		}
		if ( ( RequestInput::server( 'REQUEST_METHOD', '' ) ) === 'POST' && $infra && in_array( $action, array( 'save_cache', 'test_redis', 'test_memcached' ), true ) ) {
			if ( ! RequestInput::check_post_nonce( 'wpi_infrastructure_settings', 'wpi_settings_nonce' ) ) {
				return;
			}
			$section = 'integrations';
			$new     = CacheServices::parse( RequestInput::post_fields() );
			if ( null === $new ) {
				$notice = 'Invalid service preferences. Nothing was changed.';} elseif ( 'save_cache' === $action ) {
				if ( function_exists( 'update_option' ) ) {
					update_option( CacheServices::OPTION, $new, false );
				}
					$cache_prefs = CacheServices::preferences();
					$notice      = $cache_prefs === $new ? 'Site-wide cache monitoring preferences saved.' : 'Cache monitoring preferences could not be saved.';
				} else {
					$cache_prefs      = $new;
					$service          = 'test_redis' === $action ? 'redis' : 'memcached';
					$test[ $service ] = CacheServices::probe( $service, $new[ $service ]['mode'] );
					$notice           = 'Connection test completed. See measured statistics and diagnostic details below. No preferences or cache data were changed.';
				}
		}
	}
	self::workspace( $prefs, $section, $allowed, $notice, $cache_prefs, $test );
}

	/**
	 * Workspace.
	 *
	 * @param array  $prefs Prefs.
	 * @param string $section Section.
	 * @param bool   $allowed Allowed.
	 * @param string $notice Notice.
	 * @param array  $cache_prefs Cache prefs.
	 * @param array  $test Test.
	 */
public static function workspace( array $prefs, string $section = 'monitoring', bool $allowed = true, string $notice = '', array $cache_prefs = array(), array $test = array() ): void {
	$prefs    = MonitoringPreferences::normalize( $prefs );
	$infra    = $allowed && Settings::infrastructure_allowed() && ModuleAccess::allows( 'section', 'settings.monitoring' );
	$sections = $infra ? self::SECTIONS : array_intersect_key(
		self::SECTIONS,
		array(
			'display' => true,
			'privacy' => true,
		)
	);
	$section  = isset( $sections[ $section ] ) ? $section : 'display';
	Settings::header( $infra, $section );
	if ( ! $allowed ) :
		?>
		<div class="wpi-infra-layout"><nav class="wpi-infra-categories" aria-label="<?php self::e( __( 'Settings categories', 'site-internals' ) ); ?>">
		<?php
		Settings::category_link( 'inspector' );
		Settings::category_link( 'automation' );
		Settings::category_link( 'modules' );
		?>
</nav><div class="wpi-infra-panes"><section class="panel"><h3><?php self::e( __( 'Infrastructure settings are restricted', 'site-internals' ) ); ?></h3><p><?php self::e( __( 'Site Health permission and, on multisite, super-administrator access are required.', 'site-internals' ) ); ?></p></section></div></div>
		<?php
		return;
endif;
	?>
		<form class="wpi-infra-settings-form" method="post" novalidate action="<?php echo esc_url( admin_url( 'admin.php?page=wp-internals&wpi_view=settings' ) ); ?>">
		<?php wp_nonce_field( 'wpi_infrastructure_settings', 'wpi_settings_nonce', false ); ?>
		<?php
		if ( '' !== $notice ) :
			?>
<p class="panel wpi-infra-settings-notice" role="status"
			<?php
			if ( in_array( $notice, array( 'Preferences saved.', 'Default preferences restored.', 'PHP collection preference saved.', 'Site-wide cache monitoring preferences saved.', __( 'Privacy preferences saved.', 'site-internals' ) ), true ) ) {
				echo ' data-wpi-success';}
			?>
><?php self::e( TextCatalog::get( $notice ) ); ?></p><?php endif; ?>
		<fieldset class="wpi-infra-settings-workspace"><legend class="wpi-infra-sr"><?php self::e( __( 'Choose a settings category', 'site-internals' ) ); ?></legend>
		<?php
		foreach ( $sections as $id => $row ) :
			?>
<input type="radio" class="wpi-infra-choice" id="wpi-settings-select-<?php self::e( $id ); ?>" name="wpi_settings_category" value="<?php self::e( $id ); ?>" aria-controls="wpi-settings-pane-<?php self::e( $id ); ?>"
			<?php
			if ( $id === $section ) {
				echo ' checked';}
			?>
><?php endforeach; ?>
		<div class="wpi-infra-layout"><div class="wpi-infra-categories">
		<?php
		foreach ( $sections as $id => $row ) :
			?>
<label class="wpi-infra-category" data-wpi-st-cat="<?php self::e( $id ); ?>" for="wpi-settings-select-<?php self::e( $id ); ?>"><?php Settings::icon( $id ); ?><span><strong><?php self::e( TextCatalog::get( $row[0] ) ); ?></strong><small><?php self::e( TextCatalog::get( $row[1] ) ); ?></small></span><?php Settings::category_pill( $id ); ?></label>
			<?php
endforeach;
		Settings::category_link( 'inspector' );
		Settings::category_link( 'automation' );
		Settings::category_link( 'modules' );
		?>
</div>
		<div class="wpi-infra-panes">
		<?php if ( $infra ) : ?>
		<section class="wpi-infra-settings-pane" id="wpi-settings-pane-monitoring">
			<?php
			require_once __DIR__ . '/class-infrastructurediscovery.php';
			InfrastructureDiscovery::panel();
			self::monitoring_card(
				'Infrastructure',
				$prefs,
				'wpi_default_live',
				'wpi-settings-duration',
				'wpi_duration_',
				'Start collecting resource snapshots while you are viewing Infrastructure. Pausing affects only the current page.'
			);
			?>
			<?php
			if ( ModuleAccess::allows( 'section', 'runtime.monitoring' ) ) {
				self::php_card( $prefs['php'] ); }
			?>
			<?php
			self::policies(
				'Monitoring safeguards',
				'Fixed behaviour, not extra settings.',
				array(
					array( 'Hidden tab', 'Infrastructure pauses when hidden. PHP display refresh suspends; passive collection remains independent.', 'Always enabled' ),
					array( 'PHP collection', 'Only explicitly opted-in, sampled WordPress executions. No artificial collection or Cron dependency.', 'Site-wide' ),
					array( 'Concurrent display requests', 'Wait for the current browser request to finish.', 'One per workspace' ),
					array( 'Storage measurements', 'Live view never repeats directory surveys.', 'Manual only' ),
					array( 'Infrastructure trends', 'Browser memory only, cleared when the page is left.', '12 samples' ),
					array( 'PHP trends', 'Up to twelve five-minute aggregate slots per workload and one lifetime extrema row. No individual requests.', 'Maximum 91 rows' ),
				),
				'At intervals below 30 seconds, Infrastructure CPU, memory and swap gauges update separately; detailed snapshots refresh no more often than every 30 seconds. PHP display reads stored aggregates and bounded native runtime observations.'
			);
			?>
		</section>
		<?php endif; ?>
		<section class="wpi-infra-settings-pane" id="wpi-settings-pane-display">
			<section class="panel wpi-infra-settings-card"><?php self::section_head( 'Information display', 'Technical table preferences.' ); ?>
				<div class="wpi-infra-setting-row"><div><strong><?php self::e( __( 'Unavailable readings', 'site-internals' ) ); ?></strong><p><?php self::e( __( 'Available measurements appear first in every expanded card. Unavailable readings retain their scope and explanation.', 'site-internals' ) ); ?></p></div><div class="wpi-infra-setting-control wpi-infra-radio-stack">
				<label><input type="radio" name="wpi_missing_open" value="0"
				<?php
				if ( ! $prefs['missing_open'] ) {
					echo ' checked';}
				?>
><span><?php self::e( __( 'Collapsed by default', 'site-internals' ) ); ?><small><?php self::e( __( 'Keep unavailable readings behind a secondary disclosure.', 'site-internals' ) ); ?></small></span></label>
				<label><input type="radio" name="wpi_missing_open" value="1"
				<?php
				if ( $prefs['missing_open'] ) {
					echo ' checked';}
				?>
><span><?php self::e( __( 'Show details by default', 'site-internals' ) ); ?><small><?php self::e( __( 'Display the full secondary table when opening a card.', 'site-internals' ) ); ?></small></span></label></div></div>
				<?php self::display_select( $prefs, 'success_notice_seconds', __( 'Success notice duration', 'site-internals' ), __( 'Time before confirmed success messages disappear. Does not shorten warning or error messages.', 'site-internals' ), true ); ?>
			</section>
			<section class="panel wpi-infra-settings-card">
				<header class="wpi-infra-settings-section-head"><h3><?php self::e( __( 'Plugins and Inspector', 'site-internals' ) ); ?></h3><p class="wpi-muted"><?php self::e( __( 'Personal display preferences.', 'site-internals' ) ); ?></p></header>
				<?php self::display_select( $prefs, 'plugin_inventory_page_size', __( 'Installed plugins per page', 'site-internals' ), __( 'Controls how many installed plugins appear on each Plugins page.', 'site-internals' ) ); ?>
				<?php self::display_select( $prefs, 'inspector_page_size', __( 'Default findings per page', 'site-internals' ), __( 'Applies when opening the Plugins page. You can still change page size in each inspection report.', 'site-internals' ) ); ?>
			</section>
			<section class="panel wpi-infra-settings-card">
				<header class="wpi-infra-settings-section-head"><h3><?php self::e( __( 'Monitoring workspaces', 'site-internals' ) ); ?></h3><p class="wpi-muted"><?php self::e( __( 'Personal chart defaults. Collection, polling safeguards and stored aggregation remain unchanged.', 'site-internals' ) ); ?></p></header>
	<?php
	echo "\t\t\t";
	self::display_select(
		$prefs,
		'infrastructure_trend_samples',
		__( 'Infrastructure trend length', 'site-internals' ),
		__( 'Maximum readings retained in the current browser page. Leaving or reloading still clears the trend.', 'site-internals' ),
		false,
		array(
			6  => '6 samples',
			12 => '12 samples',
			24 => '24 samples',
			60 => '60 samples',
		)
	);
	echo "\t\t\t\t";
	self::display_select(
		$prefs,
		'php_report_window',
		__( 'PHP report window', 'site-internals' ),
		__( 'Initial five-minute aggregate window. You can still change it temporarily on the PHP page.', 'site-internals' ),
		false,
		array(
			3  => 'Last 15 minutes',
			6  => 'Last 30 minutes',
			12 => 'Last 60 minutes',
		)
	);
	echo "\t\t\t\t";
	self::display_select(
		$prefs,
		'database_chart_samples',
		__( 'Database chart window', 'site-internals' ),
		__( 'Maximum observations retained while explicitly monitoring the visible Database page.', 'site-internals' ),
		false,
		array(
			12 => '2 minutes / 12 samples',
			30 => '5 minutes / 30 samples',
			60 => '10 minutes / 60 samples',
		)
	);
	?>
			</section>
			<section class="panel wpi-infra-settings-card">
				<header class="wpi-infra-settings-section-head"><h3><?php self::e( __( 'History & changes', 'site-internals' ) ); ?></h3></header>
				<?php
				self::display_select(
					$prefs,
					'history_range',
					__( 'Default history period', 'site-internals' ),
					__( 'Initial period in Findings → History & changes. You can choose a different period in the report. Record retention follows the existing storage policy.', 'site-internals' ),
					false,
					MonitoringPreferences::HISTORY_RANGE_LABELS
				);
				?>
			</section>
			<section class="panel wpi-infra-settings-card">
				<header class="wpi-infra-settings-section-head"><h3><?php self::e( __( 'Full Site Report', 'site-internals' ) ); ?></h3></header>
				<?php
				self::display_select(
					$prefs,
					'report_format',
					__( 'Default export format', 'site-internals' ),
					__( 'Preselects the format when opening Full Site Report. You can choose a different format for each export.', 'site-internals' ),
					false,
					MonitoringPreferences::REPORT_FORMAT_LABELS
				);
				self::display_select(
					$prefs,
					'report_detail',
					__( 'Default detail level', 'site-internals' ),
					__( 'Preselects the report detail level. Technical includes technical evidence; privacy redaction remains selected by default. You can change the level for each report.', 'site-internals' ),
					false,
					MonitoringPreferences::REPORT_DETAIL_LABELS
				);
				?>
			</section>
			<?php self::policies( 'Information structure', 'Measurement, value, scope and explanation.', array( array( 'Technical table · Available first', 'Responsive stacked rows on narrow screens.', 'Always enabled' ) ) ); ?>
		</section>
		<section class="wpi-infra-settings-pane" id="wpi-settings-pane-privacy">
			<?php
			require_once dirname( __DIR__ ) . '/Privacy/class-preferences.php';
			$privacy = \UIBMS\WPInternals\Privacy\Preferences::read();
			?>
			<section class="panel wpi-infra-settings-card">
				<header class="wpi-infra-settings-section-head"><h3><?php esc_html_e( 'Privacy preferences', 'site-internals' ); ?></h3></header>
				<div class="wpi-infra-setting-row">
					<div><strong><label for="wpi-privacy-icons"><?php esc_html_e( 'Plugin directory artwork', 'site-internals' ); ?></label></strong>
						<p><?php esc_html_e( 'Optional icons are requested by your browser from WordPress.org and disclose connection metadata and the public plugin identifier. Local initials require no external request.', 'site-internals' ); ?></p></div>
					<select id="wpi-privacy-icons" name="wpi_privacy_icons">
						<option value="0" <?php selected( $privacy['remote_icons'], '0' ); ?>><?php esc_html_e( 'Local initials (default)', 'site-internals' ); ?></option>
						<option value="1" <?php selected( $privacy['remote_icons'], '1' ); ?>><?php esc_html_e( 'Load directory artwork', 'site-internals' ); ?></option>
					</select>
				</div>
				<?php if ( \UIBMS\WPInternals\Privacy\Preferences::removal_allowed() ) : ?>
					<div class="wpi-infra-setting-row">
						<div><strong><label for="wpi-privacy-uninstall"><?php esc_html_e( 'Data on uninstall', 'site-internals' ); ?></label></strong>
							<p><?php esc_html_e( 'Removal is permanent and applies only when you delete the inactive plugin through WordPress, not when you deactivate or update it. Export reports and verify a backup first. Only known site-local plugin data is removed; restricted storage or active inspections may prevent complete cleanup.', 'site-internals' ); ?></p></div>
						<select id="wpi-privacy-uninstall" name="wpi_privacy_uninstall">
							<option value="0" <?php selected( $privacy['uninstall_data'], '0' ); ?>><?php esc_html_e( 'Retain data (default)', 'site-internals' ); ?></option>
							<option value="1" <?php selected( $privacy['uninstall_data'], '1' ); ?>><?php esc_html_e( 'Remove plugin data on uninstall', 'site-internals' ); ?></option>
						</select>
					</div>
				<?php else : ?>
					<p><?php esc_html_e( 'Uninstall data removal is restricted on multisite, with the previous WP Internals package present, or without plugin removal permission.', 'site-internals' ); ?></p>
				<?php endif; ?>
				<button type="submit" class="primary" name="wpi_settings_action" value="save_privacy"><?php esc_html_e( 'Save privacy preferences', 'site-internals' ); ?></button>
			</section>
			<?php
			self::policies(
				'Data & privacy',
				'The read-only boundary remains fixed.',
				array(
					array( 'Server-side PHP history', 'Optional bounded numeric summaries and historical extrema; no individual requests, URLs or visitor identities.', 'Explicit site opt-in' ),
					array( 'Background monitoring', 'No scheduled PHP sampling; actual WordPress requests trigger collection.', 'Request-driven' ),
					array( 'Scope and source', 'Server, container and account resources are not equivalent.', 'Always displayed' ),
					array( 'Unavailable measurements', 'Missing data is not zero or healthy.', 'Never estimated' ),
					array( 'Preference storage', 'Only interface defaults, not collected readings.', 'Per administrator / site' ),
				),
				'No shell access, server configuration or cache mutations. Only explicitly authorized cache endpoints receive fixed diagnostic protocol commands; no telemetry.'
			);
			?>
		</section>
		<?php if ( $infra ) : ?>
		<section class="wpi-infra-settings-pane" id="wpi-settings-pane-integrations">
			<?php self::integration_card( 'redis', 'Redis / Valkey', $cache_prefs['redis'] ?? CacheServices::defaults()['redis'], $test['redis'] ?? array() ); ?>
			<?php self::integration_card( 'memcached', 'Memcached', $cache_prefs['memcached'] ?? CacheServices::defaults()['memcached'], $test['memcached'] ?? array() ); ?>
			<section class="panel wpi-infra-settings-save"><p class="wpi-muted"><?php self::e( __( 'Integration preferences apply to this site, not just this administrator.', 'site-internals' ) ); ?></p><button id="wpi-cache-save" type="submit" class="primary" name="wpi_settings_action" value="save_cache"><?php self::e( __( 'Save integrations', 'site-internals' ) ); ?></button></section>
			<?php
			self::policies(
				'Collection sources',
				'Native local caches need no connection settings.',
				array(
					array( 'OPcache and APCu', 'Existing PHP runtime information.', 'Native' ),
					array( 'Redis / Valkey', 'Single-instance TCP, verified TLS or Unix socket.', 'Supported' ),
					array( 'Memcached', 'Single-instance text protocol, TCP, verified TLS or Unix socket.', 'Supported' ),
					array( 'Provider quotas and inodes', 'No account usage inferred from filesystem capacity.', 'Future adapter' ),
				),
				'No service installation, key access, cache flushes or credentials in the database. Complex Redis topologies, URL-only configuration, client-certificate TLS and Memcached SASL require future adapters.'
			);
			?>
		</section>
		<?php endif; ?>
		</div></div></fieldset>
		<section class="panel wpi-infra-settings-save" data-wpi-st-shared-save<?php echo in_array( $section, array( 'privacy', 'integrations' ), true ) ? ' hidden' : ''; ?>><p class="wpi-muted" data-wpi-st-save-note data-monitoring-text="<?php esc_attr_e( 'Saves Infrastructure & PHP display preferences (site-wide PHP sampling saves above).', 'site-internals' ); ?>" data-display-text="<?php esc_attr_e( 'Saves personal Information display preferences.', 'site-internals' ); ?>"><?php self::e( 'display' === $section ? __( 'Saves personal Information display preferences.', 'site-internals' ) : __( 'Saves Infrastructure & PHP display preferences (site-wide PHP sampling saves above).', 'site-internals' ) ); ?></p><div class="wpi-infra-actions"><button type="submit" name="wpi_settings_action" value="restore" formnovalidate><?php self::e( __( 'Restore defaults', 'site-internals' ) ); ?></button><button type="submit" name="wpi_settings_action" value="save" class="primary"><?php self::e( __( 'Save preferences', 'site-internals' ) ); ?></button></div></section>
		</form>
		<?php
}
	/**
	 * Display select.
	 *
	 * @param array  $prefs Prefs.
	 * @param string $key Key.
	 * @param string $label Label.
	 * @param string $description Description.
	 * @param bool   $seconds Seconds.
	 * @param array  $labels Labels.
	 */
private static function display_select( array $prefs, string $key, string $label, string $description, bool $seconds = false, array $labels = array() ): void {
	$id = 'wpi-' . str_replace( '_', '-', $key );
	?>
		<div class="wpi-infra-setting-row"><div><label for="<?php self::e( $id ); ?>"><strong><?php self::e( $label ); ?></strong></label><p><?php self::e( $description ); ?></p></div><div class="wpi-infra-setting-control"><select id="<?php self::e( $id ); ?>" name="<?php self::e( 'wpi_' . $key ); ?>">
		<?php
		foreach ( MonitoringPreferences::DISPLAY_OPTIONS[ $key ]['choices'] as $value ) :
			?>
<option value="<?php self::e( $value ); ?>"
			<?php
			if ( $prefs[ $key ] === $value ) {
				echo ' selected';
			}
			?>
		><?php self::e( TextCatalog::get( $labels[ $value ] ?? ( $seconds ? MonitoringPreferences::duration_text( $value ) : $value ) ) ); ?></option><?php endforeach; ?></select></div></div>
		<?php
}

	/**
	 * Monitoring card.
	 *
	 * @param string $name Name.
	 * @param array  $profile Profile.
	 * @param string $live_key Live key.
	 * @param string $prefix Prefix.
	 * @param string $field_prefix Field prefix.
	 * @param string $description Description.
	 */
private static function monitoring_card( string $name, array $profile, string $live_key, string $prefix, string $field_prefix, string $description ): void {
	?>
		<section class="panel wpi-infra-settings-card" id="<?php self::e( 'wpi-monitoring-' . strtolower( $name ) ); ?>">
		<?php self::section_head( $name, 'Personal monitoring preferences.' ); ?>
		<div class="wpi-infra-setting-row"><div><strong><?php self::e( __( 'Enable live monitoring by default', 'site-internals' ) ); ?></strong><p><?php self::e( TextCatalog::get( $description ) ); ?></p></div><div class="wpi-infra-setting-control"><label class="wpi-infra-check"><input type="checkbox" name="<?php self::e( $live_key ); ?>" value="1"
		<?php
		if ( $profile['live'] ) {
			echo ' checked';}
		?>
><?php self::e( __( 'Enable by default', 'site-internals' ) ); ?></label></div></div>
		<div class="wpi-infra-setting-row"><div><strong><?php self::e( __( 'Default refresh interval', 'site-internals' ) ); ?></strong><p><?php self::e( __( 'Choose any duration of at least one second. The initial setting is 30 seconds. The dashboard can override it temporarily.', 'site-internals' ) ); ?></p></div><div class="wpi-infra-setting-control"><?php MonitoringPreferences::duration( $profile['interval'], $prefix, true, $field_prefix ); ?><small><?php self::e( __( 'Minimum 1 second · Maximum 99 h 59 min 59 s', 'site-internals' ) ); ?></small><p class="wpi-infra-note"><?php self::e( __( 'Very short intervals may increase server load. A request must finish before the next refresh.', 'site-internals' ) ); ?></p></div></div>
		</section>
		<?php
}

	/**
	 * Php card.
	 *
	 * @param array $profile Profile.
	 */
private static function php_card( array $profile ): void {
	require_once dirname( __DIR__ ) . '/Monitoring/class-phpstats.php';
	$rate      = \UIBMS\WPInternals\Monitoring\PhpStats::configured();
	$supported = PHP_INT_SIZE >= 8 && ! is_multisite();
	?>
		<section class="panel wpi-infra-settings-card" id="wpi-monitoring-php">
		<?php self::section_head( 'PHP', 'Site-wide collection and personal display preferences.' ); ?>
		<div class="wpi-infra-setting-row"><div><strong><?php self::e( __( 'Always monitor PHP', 'site-internals' ) ); ?></strong><p><?php self::e( __( 'Collect a bounded statistical sample during actual WordPress requests, even when the administrator is offline. No scheduled jobs or individual request logs.', 'site-internals' ) ); ?></p></div>
		<div class="wpi-infra-setting-control">
		<?php
		if ( $supported ) :
			?>
<label><?php self::e( __( 'Percentage of eligible requests', 'site-internals' ) ); ?><select name="wpi_php_passive_rate" id="wpi-php-passive-rate">
			<?php
			foreach ( array(
				0   => 'Disabled',
				1   => '1% (low overhead candidate)',
				5   => '5%',
				10  => '10%',
				100 => '100% (higher load)',
			) as $n => $label ) :
				?>
<option value="<?php self::e( $n ); ?>"
				<?php
				if ( $rate === $n ) {
					echo ' selected';}
				?>
><?php self::e( TextCatalog::get( $label ) ); ?></option><?php endforeach; ?></select></label>
		<small><?php self::e( __( 'Sampling may miss extremes. Selected requests use an isolated native database connection and may add latency. Custom database drop-ins and persistent connections are not supported. Increase the rate only after measuring overhead.', 'site-internals' ) ); ?></small><button type="submit" class="primary" name="wpi_settings_action" value="save_php_passive"><?php self::e( __( 'Save PHP collection', 'site-internals' ) ); ?></button>
			<?php
		else :
			?>
<span><?php self::e( __( 'Persistent PHP collection is not available in this environment. Native runtime status remains available to permitted administrators.', 'site-internals' ) ); ?></span><?php endif; ?>
		</div></div>
		<input type="hidden" name="wpi_php_default_live" value="<?php self::e( $profile['live'] ? '1' : '0' ); ?>">
		<div class="wpi-infra-setting-row"><div><strong><?php self::e( __( 'Dashboard refresh interval', 'site-internals' ) ); ?></strong><p><?php self::e( __( 'This updates the display only. It never starts or stops passive collection.', 'site-internals' ) ); ?></p></div><div class="wpi-infra-setting-control"><?php MonitoringPreferences::duration( $profile['interval'], 'wpi-settings-php-duration', true, 'wpi_php_duration_' ); ?><small><?php self::e( __( 'Very frequent display requests may increase server load. Save preferences below.', 'site-internals' ) ); ?></small></div></div>
		</section>
		<?php
}

	/**
	 * Integration card.
	 *
	 * @param string $id Id.
	 * @param string $name Name.
	 * @param array  $prefs Prefs.
	 * @param array  $result Result.
	 */
private static function integration_card( string $id, string $name, array $prefs, array $result ): void {
	$sources = CacheServices::availability( $id );
	$mode    = $prefs['mode'] ?? 'auto';
	$monitor = ! empty( $prefs['monitor'] );
	$label   = $sources['auto'] ? __( 'Existing configuration detected', 'site-internals' ) : __( 'No supported automatic endpoint', 'site-internals' );
	?>
		<section class="panel wpi-infra-settings-card wpi-cache-card" id="wpi-cache-<?php self::e( $id ); ?>">
			<header class="wpi-infra-settings-section-head"><div class="wpi-cache-title"><?php Settings::icon( 'integrations' ); ?><h3><?php self::e( TextCatalog::get( $name ) ); ?></h3></div><p class="wpi-muted"><?php self::e( $label ); ?></p></header>
			<div class="wpi-infra-setting-row"><div><strong><?php self::e( __( 'Connection mode', 'site-internals' ) ); ?></strong><p><?php self::e( __( 'Select a supported existing configuration or a server-approved endpoint. No arbitrary host probing.', 'site-internals' ) ); ?></p></div><div class="wpi-infra-setting-control wpi-infra-radio-stack">
				<?php
				foreach ( array(
					'auto'     => array( 'Automatic detection', $sources['auto'] ? 'Supported configuration detected.' : 'No supported explicit configuration detected.' ),
					'manual'   => array( 'Manual connection', $sources['manual'] ? 'Server-approved profile available.' : 'Requires a WPI_CACHE_ENDPOINTS profile in secure server configuration.' ),
					'disabled' => array( 'Disabled', 'Do not connect to this service.' ),
				) as $value => $row ) :
					?>
					<label><input type="radio" name="<?php self::e( 'wpi_cache_' . $id . '_mode' ); ?>" value="<?php self::e( $value ); ?>"
					<?php
					if ( $mode === $value ) {
						echo ' checked';}
					?>
><span><?php self::e( TextCatalog::get( $row[0] ) ); ?><small><?php self::e( TextCatalog::get( $row[1] ) ); ?></small></span></label>
					<?php endforeach; ?>
			</div></div>
			<div class="wpi-infra-setting-row"><div><strong><?php self::e( __( 'Authentication and transport', 'site-internals' ) ); ?></strong><p><?php self::e( __( 'Use credentials and transport from the approved configuration. Passwords are never displayed or saved here. TLS certificates must be verified.', 'site-internals' ) ); ?></p></div><div class="wpi-infra-setting-control"><span><?php self::e( TextCatalog::get( $sources['manual'] ? 'Server-approved profile available' : 'Server-approved profile not configured' ) ); ?></span><small><?php self::e( __( 'Manual endpoints are defined by the site operator, not browser-submitted addresses.', 'site-internals' ) ); ?></small></div></div>
			<div class="wpi-infra-setting-row"><div><strong><?php self::e( __( 'Enable service monitoring', 'site-internals' ) ); ?></strong><p><?php self::e( __( 'After saving, collect a short read-only sample during detailed Infrastructure refreshes. Never during one-second compute-only sampling.', 'site-internals' ) ); ?></p></div><div class="wpi-infra-setting-control"><label class="wpi-infra-check"><input type="checkbox" name="<?php self::e( 'wpi_cache_' . $id . '_monitor' ); ?>" value="1"
			<?php
			if ( $monitor ) {
				echo ' checked';}
			?>
><?php self::e( __( 'Monitor this service', 'site-internals' ) ); ?></label><small><?php self::e( __( 'Disabled mode always takes precedence.', 'site-internals' ) ); ?></small></div></div>
			<?php
			if ( $result ) :
				?>
<div class="wpi-cache-result" role="status"><strong><?php self::e( TextCatalog::get( CacheServices::label( $result ) ) ); ?></strong><small><?php self::e( DateDisplay::format( $result['time'] ?? null ) ); ?>
				<?php
				if ( isset( $result['latency'] ) ) :
					?>
· <?php self::e( number_format_i18n( $result['latency'], 2 ) . ' ms' ); ?><?php endif; ?>
				<?php
				if ( isset( $result['stats']['version'] ) ) :
					?>
· <?php self::e( TextCatalog::get( $result['stats']['engine'] ) . ' ' . $result['stats']['version'] ); ?><?php endif; ?></small></div><?php endif; ?>
			<?php
			if ( $result ) :
				require_once __DIR__ . '/class-infrastructure.php';
				Infrastructure::connection_test_details( $id, $result );
			endif;
			?>
			<div class="wpi-cache-actions"><button class="wpi-infra-plain-button" type="submit" name="wpi_settings_action" value="<?php self::e( 'test_' . $id ); ?>"><?php self::e( __( 'Test connection', 'site-internals' ) ); ?></button><small><?php self::e( __( 'Tests the selected mode once and shows the available measurements. To collect them in Infrastructure, enable monitoring and Save integrations.', 'site-internals' ) ); ?></small></div>
		</section>
		<?php
}
}
