<?php
/**
 * Settings definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }

require_once dirname( __DIR__ ) . '/Support/class-requestinput.php';
use UIBMS\WPInternals\Support\RequestInput;

/** Shared Settings navigation; independent forms and permissions per section. */
final class Settings {

	const INFRA_SECTIONS = array(
		'monitoring'   => array( 'Infrastructure', 'Discovery and monitoring' ),
		'display'      => array( 'Information display', 'Layout and availability' ),
		'privacy'      => array( 'Data & privacy', 'Read-only monitoring policy' ),
		'integrations' => array( 'Integrations', 'Cache service connectivity' ),
	);
	const INSPECTOR      = array( 'Plugin Inspector', 'Resources and inspection data' );
	const AUTOMATION     = array( 'Automation', 'Schedules and notifications' );
	/**
	 * T.
	 *
	 * @param string $s S.
	 * @return string
	 */
	private static function t( string $s ): string {
		return TextCatalog::get( $s );}
	/**
	 * E.
	 *
	 * @param mixed $s S.
	 */
	private static function e( $s ): void {
		echo esc_html( (string) $s );}
	/**
	 * Is automation.
	 *
	 * @param array $query Query.
	 * @return bool
	 */
	public static function is_automation( array $query ): bool {
		return ( $query['wpi_view'] ?? '' ) === 'automation' ||
			( ( $query['wpi_view'] ?? '' ) === 'settings' && ( $query['wpi_settings_category'] ?? '' ) === 'automation' );
	}
	/**
	 * Url.
	 *
	 * @param string $section Section.
	 * @param string $tab Tab.
	 * @return string
	 */
	public static function url( string $section, string $tab = 'schedules' ): string {
		if ( ! in_array( $section, array( 'automation', 'inspector', 'modules' ), true ) && ! isset( self::INFRA_SECTIONS[ $section ] ) ) {
			$section = 'monitoring';
		}
		$path = 'admin.php?page=wp-internals&wpi_view=settings&wpi_settings_category=' . $section;
		if ( 'automation' === $section ) {
			$path .= '&wpi_tab=' . ( 'notifications' === $tab ? 'notifications' : 'schedules' );
		}
		return admin_url( $path );
	}
	/**
	 * Infrastructure allowed.
	 *
	 * @return bool
	 */
	public static function infrastructure_allowed(): bool {
		return current_user_can( 'manage_options' ) && current_user_can( 'view_site_health_checks' )
			&& ( ! is_multisite() || ( function_exists( 'is_super_admin' ) && is_super_admin() ) );
	}
	/**
	 * Inspector allowed.
	 *
	 * @return bool
	 */
	public static function inspector_allowed(): bool {
		require_once dirname( __DIR__ ) . '/Diagnostics/class-componentaccess.php';
		return ! is_multisite() && \UIBMS\WPInternals\Diagnostics\ComponentAccess::allowed( 'components.plugins' );
	}
	/**
	 * Icon.
	 *
	 * @param string $name Name.
	 */
	public static function icon( string $name ): void {
		echo '<svg class="wpi-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">';
		switch ( is_string( $name ) ? $name : '' ) {
			case 'monitoring':
				echo '<path d="M2 12h5l3-8 4 16 3-8h5"/>';
				break;
			case 'display':
				echo '<rect x="3" y="4" width="18" height="16"/><path d="M3 9h18M10 9v11"/>';
				break;
			case 'privacy':
				echo '<path d="M12 3 4 6v6c0 4 3 7 8 9 5-2 8-5 8-9V6zM9 12l2 2 4-4"/>';
				break;
			case 'integrations':
				echo '<rect x="9" y="2" width="6" height="6"/><rect x="2" y="16" width="6" height="6"/><rect x="16" y="16" width="6" height="6"/><path d="M12 8v4H5v4m7-4h7v4"/>';
				break;
			case 'inspector':
				echo '<circle cx="10" cy="10" r="6"/><path d="m15 15 6 6M7 10h6"/>';
				break;
			case 'automation':
				echo '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18m-9 3v4l3 2"/>';
				break;
			case 'settings':
				echo '<circle cx="12" cy="12" r="3"/><path d="M12 2v3m0 14v3M2 12h3m14 0h3M5 5l2 2m10 10 2 2M5 19l2-2M17 7l2-2"/><circle cx="12" cy="12" r="8"/>';
				break;
			default:
				echo '<circle cx="12" cy="12" r="3"/><path d="M12 2v3m0 14v3M2 12h3m14 0h3M5 5l2 2m10 10 2 2M5 19l2-2M17 7l2-2"/><circle cx="12" cy="12" r="8"/>';
				break;
		}
		echo '</svg>';
	}

	/**
	 * Read-only summary counts for the Settings KPI strip and left-rail pills.
	 *
	 * @return array
	 */
	public static function summary_metrics(): array {
		static $cache = null;
		if ( null !== $cache ) {
			return $cache;
		}
		$unavailable = __( 'Unavailable', 'site-internals' );
		$out         = array();
		foreach ( array( 'discovery', 'php', 'cache', 'auto', 'mods', 'privacy' ) as $key ) {
			$out[ $key . '_val' ]  = '—';
			$out[ $key . '_sub' ]  = $unavailable;
			$out[ $key . '_pill' ] = '—';
		}
		try {
			if ( self::infrastructure_allowed() && ModuleAccess::allows( 'view', 'infrastructure' ) ) {
				require_once __DIR__ . '/class-infrastructurediscovery.php';
				require_once __DIR__ . '/class-platformview.php';
				$states               = InfrastructureDiscovery::profile();
				$out['discovery_sub'] = __( 'scan pending', 'site-internals' );
				if ( $states ) {
					$tested                = array_diff( $states, array( 'provider', 'inapplicable', 'untested' ) );
					$api_keys              = array_merge( array_keys( PlatformView::labels() ), array( 'fpm', 'database', 'db-monitor', 'db-maintenance', 'php-handler', 'object-cache', 'cgroup' ) );
					$api                   = array_intersect_key( $tested, array_flip( $api_keys ) );
					$data                  = array_diff_key( $tested, $api );
					$primary               = $data ? $data : $tested;
					$available             = count( array_keys( $primary, 'available', true ) );
					$total                 = count( $primary );
					$out['discovery_val']  = $available . ' / ' . $total;
					$out['discovery_pill'] = $available . '/' . $total;
					if ( $data && $api ) {
						$api_ok               = count( array_keys( $api, 'available', true ) );
						$out['discovery_sub'] = sprintf( /* translators: 1: observed interfaces, 2: total interfaces. */ __( '%1$d/%2$d interfaces observed', 'site-internals' ), $api_ok, count( $api ) );
					} else {
						$out['discovery_sub'] = __( 'sources available', 'site-internals' );
					}
				}
			}
		} catch ( \Throwable $e ) {
			$out['discovery_val']  = '—';
			$out['discovery_sub']  = $unavailable;
			$out['discovery_pill'] = '—';
		}
		try {
			if ( ModuleAccess::allows( 'section', 'runtime.monitoring' ) ) {
				$php_file = dirname( __DIR__ ) . '/Monitoring/class-phpstats.php';
				if ( is_readable( $php_file ) ) {
					require_once $php_file;
					$rate           = \UIBMS\WPInternals\Monitoring\PhpStats::configured();
					$out['php_val'] = __( 'Off', 'site-internals' );
					$out['php_sub'] = __( 'sampling disabled', 'site-internals' );
					if ( $rate > 0 ) {
						$out['php_val'] = $rate . '%';
						$out['php_sub'] = __( 'site-wide active', 'site-internals' );
					}
				}
			}
		} catch ( \Throwable $e ) {
			$out['php_val']  = '—';
			$out['php_sub']  = $unavailable;
			$out['php_pill'] = '—';
		}
		try {
			if ( self::infrastructure_allowed() ) {
				require_once dirname( __DIR__ ) . '/Diagnostics/class-infrastructure.php';
				require_once dirname( __DIR__ ) . '/Diagnostics/class-cacheservices.php';
				$cp  = \UIBMS\WPInternals\Diagnostics\CacheServices::preferences();
				$on  = 0;
				$lbl = 'Off';
				foreach ( array( 'redis', 'memcached' ) as $svc ) {
					if ( ! empty( $cp[ $svc ]['monitor'] ) && 'disabled' !== ( $cp[ $svc ]['mode'] ?? 'disabled' ) ) {
						++$on;
						if ( 'Off' === $lbl ) {
							$lbl = ucfirst( $cp[ $svc ]['mode'] ?? 'auto' );
						}
					}
				}
				$out['cache_val']  = $on > 0 ? $lbl : __( 'Off', 'site-internals' );
				$out['cache_sub']  = $on > 0 ? __( 'monitoring enabled', 'site-internals' ) : __( 'monitoring paused', 'site-internals' );
				$out['cache_pill'] = $on . ' on';
			}
		} catch ( \Throwable $e ) {
			$out['cache_val']  = '—';
			$out['cache_sub']  = $unavailable;
			$out['cache_pill'] = '—';
		}
		try {
			if ( ModuleAccess::allows( 'view', 'automation' ) ) {
				$sched_file = dirname( __DIR__ ) . '/Automation/class-scheduler.php';
				if ( is_readable( $sched_file ) ) {
					require_once $sched_file;
					$auto = \UIBMS\WPInternals\Automation\Scheduler::read();
					if ( isset( $auto['state']['profiles'] ) && is_array( $auto['state']['profiles'] ) ) {
						$tot    = count( $auto['state']['profiles'] );
						$active = 0;
						foreach ( $auto['state']['profiles'] as $p ) {
							if ( ! empty( $p['enabled'] ) ) {
								++$active;
							}
						}
						$out['auto_val']  = $active . ' / ' . $tot;
						$out['auto_pill'] = $active . '/' . $tot;
						$out['auto_sub']  = $active > 0 ? __( 'schedules active', 'site-internals' ) : __( 'all currently paused', 'site-internals' );
					}
				}
			}
		} catch ( \Throwable $e ) {
			$out['auto_val']  = '—';
			$out['auto_sub']  = $unavailable;
			$out['auto_pill'] = '—';
		}
		try {
			require_once dirname( __DIR__ ) . '/Modules/class-state.php';
			require_once dirname( __DIR__ ) . '/Modules/class-registry.php';
			$rec = \UIBMS\WPInternals\Modules\State::record();
			if ( is_array( $rec ) ) {
				$snap             = \UIBMS\WPInternals\Modules\Registry::snapshot( $rec['disabled'] ?? null, is_multisite() );
				$tot              = count( $snap );
				$enabled          = count( array_keys( $snap, 'available', true ) );
				$out['mods_val']  = $enabled . ' / ' . $tot;
				$out['mods_pill'] = $enabled . '/' . $tot;
				$out['mods_sub']  = __( '1 always available', 'site-internals' );
			}
		} catch ( \Throwable $e ) {
			$out['mods_val']  = '—';
			$out['mods_sub']  = $unavailable;
			$out['mods_pill'] = '—';
		}
		try {
			$priv_file = dirname( __DIR__ ) . '/Privacy/class-preferences.php';
			if ( is_readable( $priv_file ) ) {
				require_once $priv_file;
				$priv                = \UIBMS\WPInternals\Privacy\Preferences::read();
				$remove              = '1' === ( $priv['uninstall_data'] ?? '0' );
				$out['privacy_val']  = $remove ? __( 'Remove', 'site-internals' ) : __( 'Retain', 'site-internals' );
				$out['privacy_sub']  = $remove ? __( 'on plugin uninstall', 'site-internals' ) : __( 'keep data on uninstall', 'site-internals' );
				$out['privacy_pill'] = $remove ? __( 'Remove', 'site-internals' ) : __( 'Retain', 'site-internals' );
			}
		} catch ( \Throwable $e ) {
			$out['privacy_val']  = '—';
			$out['privacy_sub']  = $unavailable;
			$out['privacy_pill'] = '—';
		}
		$cache = $out;
		return $out;
	}

	/**
	 * Compact pill value for a category in the left rail.
	 *
	 * @param string $section Category ID.
	 */
	public static function category_pill( string $section ): void {
		$m    = self::summary_metrics();
		$map  = array(
			'monitoring'   => $m['discovery_pill'],
			'display'      => '9',
			'privacy'      => $m['privacy_pill'],
			'integrations' => $m['cache_pill'],
			'inspector'    => __( 'Auto', 'site-internals' ),
			'automation'   => $m['auto_pill'],
			'modules'      => $m['mods_pill'],
		);
		$text = $map[ $section ] ?? '';
		if ( '' !== $text ) {
			echo '<span class="wpi-st-pill">' . esc_html( $text ) . '</span>';
		}
	}

	/**
	 * Header.
	 *
	 * @param bool   $back Back.
	 * @param string $active Active category ID.
	 */
	public static function header( bool $back = false, string $active = 'monitoring' ): void {
		$m     = self::summary_metrics();
		$infra = self::infrastructure_allowed();
		$kpis  = array(
			array( 'monitoring', __( 'Discovery', 'site-internals' ), $m['discovery_val'], $m['discovery_sub'], true ),
			array( 'monitoring', __( 'PHP Sampling', 'site-internals' ), $m['php_val'], $m['php_sub'], false, '#wpi-monitoring-php' ),
			array( 'integrations', __( 'Cache Monitor', 'site-internals' ), $m['cache_val'], $m['cache_sub'], true ),
			array( 'automation', __( 'Schedules', 'site-internals' ), $m['auto_val'], $m['auto_sub'], true ),
			array( 'modules', __( 'Modules', 'site-internals' ), $m['mods_val'], $m['mods_sub'], true ),
			array( 'privacy', __( 'Privacy', 'site-internals' ), $m['privacy_val'], $m['privacy_sub'], true ),
		);
		?>
		<div class="wpi-st-top">
			<header class="wpi-st-header" aria-labelledby="wpi-settings-heading">
				<div>
					<p class="wpi-st-eyebrow"><?php self::e( __( 'Site Internals · Configuration', 'site-internals' ) ); ?></p>
					<h2 id="wpi-settings-heading" class="wpi-st-title"><?php self::e( __( 'Settings', 'site-internals' ) ); ?></h2>
					<p class="wpi-st-sub">
						<span><?php self::e( __( 'Manage monitoring, display, privacy, cache integrations, automation, and modules.', 'site-internals' ) ); ?></span>
						<span class="wpi-st-badge"><?php self::e( 'v' . Menu::VERSION ); ?></span>
					</p>
				</div>
				<?php if ( $back || $infra ) : ?>
					<div class="wpi-st-head-actions">
						<a class="wpi-st-btn" href="<?php echo esc_url( admin_url( 'admin.php?page=wp-internals&wpi_view=infrastructure' ) ); ?>"><?php self::e( __( 'Back to Infrastructure', 'site-internals' ) ); ?> &rarr;</a>
					</div>
				<?php endif; ?>
			</header>
			<section class="wpi-st-kpis" aria-label="<?php esc_attr_e( 'Settings overview', 'site-internals' ); ?>">
				<?php foreach ( $kpis as $kpi ) : ?>
					<a class="wpi-st-kpi<?php echo ( $kpi[4] && $kpi[0] === $active ) ? ' is-active' : ''; ?>" href="<?php echo esc_url( self::url( $kpi[0] ) . ( $kpi[5] ?? '' ) ); ?>" data-wpi-st-kpi="<?php echo esc_attr( $kpi[0] ); ?>"<?php echo $kpi[4] ? ' data-wpi-st-kpi-primary="1"' : ''; ?><?php echo isset( $kpi[5] ) ? ' data-wpi-st-kpi-target="' . esc_attr( $kpi[5] ) . '"' : ''; ?>>
						<span class="wpi-st-kpi-label"><?php self::e( $kpi[1] ); ?></span>
						<span class="wpi-st-kpi-value"><?php self::e( $kpi[2] ); ?></span>
						<span class="wpi-st-kpi-sub"><?php self::e( $kpi[3] ); ?></span>
					</a>
				<?php endforeach; ?>
			</section>
		</div>
		<?php
	}
	/**
	 * Category link.
	 *
	 * @param string $section Section.
	 * @param bool   $active Active.
	 */
	public static function category_link( string $section, bool $active = false ): void {
		if ( ! ModuleAccess::allows( 'section', 'settings.' . $section ) || ( 'inspector' === $section && ! self::inspector_allowed() ) ) {
			return;
		}
		$special = array(
			'modules'    => array( __( 'Modules', 'site-internals' ), __( 'Feature availability and recovery', 'site-internals' ) ),
			'inspector'  => self::INSPECTOR,
			'automation' => self::AUTOMATION,
		);
		$row     = $special[ $section ] ?? self::INFRA_SECTIONS[ $section ] ?? null;
		if ( null === $row ) {
			return;
		}
		?>
		<a class="wpi-infra-category wpi-settings-category-link" data-wpi-st-cat="<?php echo esc_attr( $section ); ?>" href="<?php echo esc_url( self::url( $section ) ); ?>"
		<?php
		if ( $active ) {
			echo ' aria-current="page"';
		}
		?>
		><?php self::icon( $section ); ?><span><strong><?php self::e( TextCatalog::get( $row[0] ) ); ?></strong><small><?php self::e( TextCatalog::get( $row[1] ) ); ?></small></span><?php self::category_pill( $section ); ?></a>
		<?php
	}
	/**
	 * Shared settings category workspace.
	 *
	 * @param callable $render Render.
	 * @param bool     $infrastructure_allowed Infrastructure allowed.
	 * @param string   $active Active settings category.
	 */
	public static function category_workspace( callable $render, bool $infrastructure_allowed, string $active = 'automation' ): void {
		self::header( $infrastructure_allowed, $active );
		?>
		<div class="wpi-infra-settings-workspace"><div class="wpi-infra-layout">
			<nav class="wpi-infra-categories" aria-label="<?php self::e( __( 'Settings categories', 'site-internals' ) ); ?>">
				<?php
				foreach ( array_keys( self::INFRA_SECTIONS ) as $section ) {
					if ( $infrastructure_allowed || in_array( $section, array( 'display', 'privacy' ), true ) ) {
						self::category_link( $section );
					}
				}
				?>
				<?php
				self::category_link( 'inspector' );
				self::category_link( 'automation', 'automation' === $active );
				self::category_link( 'modules', 'modules' === $active );
				?>
			</nav>
			<div class="wpi-infra-panes wpi-settings-automation-pane"><?php $render(); ?></div>
		</div></div>
		<?php
	}
	/**
	 * Render.
	 */
	public static function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( 'modules' === RequestInput::get( 'wpi_settings_category' ) ) {
			require_once __DIR__ . '/class-modulesettings.php';
			self::category_workspace( array( ModuleSettings::class, 'render' ), self::infrastructure_allowed(), 'modules' );
			return;
		}
		if ( RequestInput::get( 'wpi_settings_category', '' ) === 'inspector' ) {
			require_once __DIR__ . '/class-inspectorsettings.php';
			InspectorSettings::render();
			return;
		}
		if ( self::is_automation( RequestInput::get_fields() ) ) {
			require_once __DIR__ . '/class-automation.php';
			self::category_workspace(
				static function () {
					Automation::render();
				},
				self::infrastructure_allowed()
			);
			return;
		}
		require_once __DIR__ . '/class-infrastructuresettings.php';
		InfrastructureSettings::render();
	}
}
