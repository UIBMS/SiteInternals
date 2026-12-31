<?php
/**
 * Overview definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
require_once __DIR__ . '/class-datedisplay.php';
require_once __DIR__ . '/class-infrastructurediscovery.php';
require_once __DIR__ . '/class-moduleaccess.php';

/** Overview reads retained, permission-filtered evidence only. No diagnostic
 * execution, host sampling, external requests, or new storage. */
final class Overview {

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
	 * @param mixed $v V.
	 */
	private static function e( $v ): void {
		echo esc_html( (string) $v );}
	/**
	 * Number.
	 *
	 * @param mixed $v V.
	 * @return float|null
	 */
	private static function number( $v ): ?float {
		return ( is_int( $v ) || is_float( $v ) ) && is_finite( (float) $v ) && $v >= 0 ? (float) $v : null;}
	/**
	 * Format.
	 *
	 * @param float|null $v V.
	 * @param int        $places Places.
	 * @return string
	 */
	private static function format( ?float $v, int $places = 0 ): string {
		return null === $v ? __( 'Not measured', 'site-internals' ) : number_format_i18n( $v, $places );}
	/**
	 * Bytes.
	 *
	 * @param float|null $v V.
	 * @return string
	 */
	private static function bytes( ?float $v ): string {
		if ( null === $v ) {
			return __( 'Not measured', 'site-internals' );
		}
		$units    = array( 'B', 'KiB', 'MiB', 'GiB', 'TiB', 'PiB' );
		$i        = 0;
		$max_unit = count( $units ) - 1;
		while ( $v >= 1024 && $i < $max_unit ) {
			$v /= 1024;
			++$i;}
		return self::format( $v, $i ? 1 : 0 ) . ' ' . $units[ $i ];
	}
	/**
	 * Evidence.
	 *
	 * @param array  $latest Latest.
	 * @param string $id Id.
	 * @return array
	 */
	private static function evidence( array $latest, string $id ): array {
		$r = $latest[ $id ] ?? null;
		if ( ! is_array( $r ) || empty( $r['measured_at'] ) || ( $r['status'] ?? '' ) === 'restricted' ) {
			return array();
		}
		$e = json_decode( $r['evidence'] ?? '', true );
		return is_array( $e ) ? $e : array();
	}
	/**
	 * Value.
	 *
	 * @param array  $e E.
	 * @param string $key Key.
	 * @return float|null
	 */
	private static function value( array $e, string $key ): ?float {
		return self::number( $e[ $key ] ?? null );}
	/**
	 * Stamp.
	 *
	 * @param array $records Records.
	 * @return string
	 */
	private static function stamp( array $records ): string {
		$last = '';
		foreach ( $records as $r ) {
			if ( is_string( $r['measured_at'] ?? null ) && $r['measured_at'] > $last ) {
				$last = $r['measured_at'];
			}
		}
		return '' !== $last ? __( 'Latest group record:', 'site-internals' ) . ' ' . DateDisplay::format( $last ) : __( 'No recorded observations', 'site-internals' );
	}
	/**
	 * Meta.
	 *
	 * @param string $text Text.
	 */
	private static function meta( string $text ): void {
		?><p class="wpi-overview-note"><?php self::e( $text ); ?></p>
		<?php
	}
	/**
	 * Fact.
	 *
	 * @param string $label Label.
	 * @param string $value Value.
	 * @param string $note Note.
	 */
	private static function fact( string $label, string $value, string $note = '' ): void {

		?>
	<div><dt><?php self::e( TextCatalog::get( $label ) ); ?></dt><dd><?php self::e( $value ); ?></dd>
		<?php
		if ( '' !== $note ) :
			?>
<small><?php self::e( $note ); ?></small><?php endif; ?></div>
		<?php
	}
	/**
	 * Bar.
	 *
	 * @param string      $label Label.
	 * @param float|null  $value Value.
	 * @param float|null  $total Total.
	 * @param string      $tone Tone.
	 * @param string|null $display Display.
	 */
	private static function bar( string $label, ?float $value, ?float $total, string $tone = 'neutral', ?string $display = null ): void {
		$pct = null !== $value && null !== $total && $total > 0 ? min( 100, max( 0, 100 * $value / $total ) ) : null;
		?>
		<div class="wpi-overview-bar" data-tone="<?php self::e( $tone ); ?>"><div class="wpi-overview-bar-label"><span><?php self::e( TextCatalog::get( $label ) ); ?></span><strong><?php self::e( $display ?? self::format( $value ) ); ?></strong></div><div class="wpi-overview-track" aria-hidden="true">
		<?php
		if ( null !== $pct ) :
			?>
<i style="inline-size:<?php self::e( number_format( $pct, 3, '.', '' ) ); ?>%"></i><?php endif; ?></div></div>
		<?php
	}
	/**
	 * Information is distinct from healthy; unavailable is never counted as a pass.
	 *
	 * @param array $records Records.
	 * @return array
	 */
	public static function counts( array $records ): array {
		$counts = array(
			'healthy'     => 0,
			'information' => 0,
			'attention'   => 0,
			'critical'    => 0,
			'unavailable' => 0,
		);
		foreach ( $records as $r ) {
			if ( empty( $r['measured_at'] ) ) {
				continue;
			}
			$s   = $r['status'] ?? '';
			$key = in_array( $s, array( 'healthy', 'information', 'critical' ), true ) ? $s : ( in_array( $s, array( 'optimization', 'warning' ), true ) ? 'attention' : 'unavailable' );
			++$counts[ $key ];
		}
		return $counts;
	}
	/**
	 * Donut.
	 *
	 * @param array $records Records.
	 */
	private static function donut( array $records ): void {
		$c      = self::counts( $records );
		$n      = array_sum( $c );
		$labels = array(
			'healthy'     => 'Healthy',
			'information' => 'Information',
			'attention'   => 'Needs review',
			'critical'    => 'Critical',
			'unavailable' => 'Not verified / restricted',
		);
		?>
		<div class="wpi-overview-donut">
			<svg viewBox="0 0 120 120" class="wpi-overview-ring" aria-hidden="true" focusable="false">
				<circle class="wpi-overview-ring-track" cx="60" cy="60" r="44" />
				<?php
				$offset = 0;
				foreach ( $c as $key => $v ) :
					if ( ! $v || ! $n ) {
						continue;
					} $length = 100 * $v / $n;
					?>
					<circle class="wpi-overview-ring-segment" data-tone="<?php self::e( $key ); ?>" cx="60" cy="60" r="44" pathLength="100" stroke-dasharray="<?php self::e( number_format( $length, 5, '.', '' ) . ' ' . number_format( 100 - $length, 5, '.', '' ) ); ?>" stroke-dashoffset="<?php self::e( number_format( -$offset, 5, '.', '' ) ); ?>" transform="rotate(-90 60 60)" />
					<?php
								$offset += $length;
endforeach;
				?>
				<text x="60" y="58" text-anchor="middle" class="wpi-overview-ring-number"><?php self::e( $n ? $n : '—' ); ?></text><text x="60" y="74" text-anchor="middle" class="wpi-overview-ring-caption"><?php self::e( __( 'Recorded', 'site-internals' ) ); ?></text>
			</svg>
			<dl class="wpi-overview-legend">
			<?php
			foreach ( $labels as $key => $label ) :
				?>
<div data-tone="<?php self::e( $key ); ?>"><dt><i aria-hidden="true"></i><?php self::e( TextCatalog::get( $label ) ); ?></dt><dd><?php self::e( $n ? $c[ $key ] : '—' ); ?></dd></div><?php endforeach; ?></dl>
		</div>
		<?php
		if ( ! $n ) {
			self::meta( __( 'Run checks in this section to collect evidence.', 'site-internals' ) );
		}
	}
	/**
	 * Exactly the existing fixed-size report read, not the native runtime collector.
	 *
	 * @return array
	 */
	public static function php_report(): array {
		if ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'view_site_health_checks' ) || ! ModuleAccess::allows( 'section', 'runtime.monitoring' ) ) {
			return array( 'state' => 'unsupported' );
		}
		require_once dirname( __DIR__ ) . '/Monitoring/class-phpstats.php';
		try {
			return \UIBMS\WPInternals\Monitoring\PhpStats::report();} catch ( \Throwable $e ) {
			return array( 'state' => 'unavailable' );}
	}
	/**
	 * Weighted observed request averages in the existing five-minute slots.
	 * Empty slots are null, never fabricated zero.
	 *
	 * @param array $report Report.
	 * @return array
	 */
	public static function series( array $report ): array {
		$now      = $report['now'] ?? 0;
		$first    = is_int( $now ) && $now > 0 ? intdiv( $now, 300 ) - 11 : 0;
		$slots    = array_fill( 0, 12, null );
		$n        = 0;
		$duration = 0.0;
		$memory   = 0.0;
		if ( $first > 0 && is_array( $report['recent'] ?? null ) && count( $report['recent'] ) <= 84 ) {
			foreach ( $report['recent'] as $r ) {
				$b     = $r['bucket'] ?? null;
				$count = $r['n'] ?? null;
				$d     = self::number( $r['duration']['sum'] ?? null );
				$m     = self::number( $r['memory']['sum'] ?? null );
				if ( ! is_int( $b ) || $b < $first || $b > $first + 11 || ! is_int( $count ) || $count < 1 || $count > 100000 || null === $d || null === $m ) {
					continue;
				}
				$i           = $b - $first;
				$s           = $slots[ $i ] ?? array(
					'n'        => 0,
					'duration' => 0.0,
				);
				$slots[ $i ] = array(
					'n'        => $s['n'] + $count,
					'duration' => $s['duration'] + $d,
				);
				$n          += $count;
				$duration   += $d;
				$memory     += $m;
			}
		}
		foreach ( $slots as &$s ) {
			if ( null !== $s ) {
				$s = $s['duration'] / $s['n'] / 1000;
			}
		}
		unset( $s );
		return array(
			'first'    => $first,
			'points'   => $slots,
			'count'    => $n,
			'duration' => $n ? $duration / $n / 1000 : null,
			'memory'   => $n ? $memory / $n : null,
		);
	}
	/**
	 * Trend.
	 *
	 * @param array $s S.
	 */
	private static function trend( array $s ): void {
		$v = array_values(
			array_filter(
				$s['points'],
				static function ( $x ) {
					return null !== $x;
				}
			)
		);
		if ( ! $v ) {
			return;
		}
		$max = max( 1, max( $v ) );
		?>
		<svg class="wpi-overview-trend" viewBox="0 0 300 64" aria-hidden="true" focusable="false">
			<path d="M3 59H297" class="wpi-overview-axis"/>
			<?php
			foreach ( $s['points'] as $i => $value ) :
				if ( null === $value ) {
					continue;
				}$h = 52 * $value / $max;
				$x  = 4 + $i * 24.5;
				?>
				<?php
				if ( $h > 0 ) :
					?>
<rect x="<?php self::e( $x ); ?>" y="<?php self::e( number_format( 59 - $h, 3, '.', '' ) ); ?>" width="18" height="<?php self::e( number_format( $h, 3, '.', '' ) ); ?>" />
					<?php
else :
	?>
<circle cx="<?php self::e( $x + 9 ); ?>" cy="59" r="2" /><?php endif; ?>
			<?php endforeach; ?>
		</svg><div class="wpi-overview-trend-times"><span><?php self::e( DateDisplay::clock( $s['first'] * 300 ) ); ?></span><span><?php self::e( DateDisplay::clock( ( $s['first'] + 11 ) * 300 ) ); ?></span></div>
		<span class="wpi-overview-sr">
		<?php
		foreach ( $s['points'] as $i => $value ) {
			self::e( DateDisplay::format( ( $s['first'] + $i ) * 300 ) . ': ' . ( null === $value ? __( 'Not measured', 'site-internals' ) : self::format( $value, 1 ) . ' ms' ) . '; ' );}
		?>
</span>
		<?php
	}
	/**
	 * Read-only installed-plugin summary and retained advisory counts. Never scans or refreshes.
	 *
	 * @return array|null
	 */
	private static function plugin_summary(): ?array {
		require_once dirname( __DIR__ ) . '/Diagnostics/class-componentaccess.php';
		if ( ! \UIBMS\WPInternals\Diagnostics\ComponentAccess::allowed( 'components.plugins' ) ) {
			return null;
		}
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$plugins = get_plugins();
		if ( ! is_array( $plugins ) ) {
			return null;
		}
		$total  = count( $plugins );
		$active = 0;
		foreach ( array_keys( $plugins ) as $file ) {
			if ( function_exists( 'is_plugin_active' ) && is_plugin_active( $file ) ) {
				++$active;
			}
		}
		$updates = null;
		$cache   = function_exists( 'get_site_transient' ) ? get_site_transient( 'update_plugins' ) : null;
		if ( is_object( $cache ) && is_array( $cache->checked ?? null ) && is_array( $cache->response ?? null ) ) {
			$updates = 0;
			foreach ( $plugins as $file => $data ) {
				$version = is_string( $data['Version'] ?? null ) ? $data['Version'] : '';
				if ( '' !== $version && ( $cache->checked[ $file ] ?? null ) === $version && isset( $cache->response[ $file ] ) ) {
					++$updates;
				}
			}
		}
		$advisories = null;
		if ( ! is_multisite() ) {
			require_once dirname( __DIR__ ) . '/Diagnostics/class-componentadvisory.php';
			try {
				if ( \UIBMS\WPInternals\Diagnostics\ComponentAdvisory::allowed() ) {
					$reports = \UIBMS\WPInternals\Diagnostics\ComponentAdvisory::read();
					$now     = time();
					$checked = 0;
					$matches = 0;
					foreach ( $plugins as $file => $data ) {
						$version = is_string( $data['Version'] ?? null ) ? $data['Version'] : '';
						if ( '' === $version ) {
							continue;
						}
						$key = \UIBMS\WPInternals\Diagnostics\ComponentAdvisory::key(
							array(
								'kind'    => 'plugin',
								'id'      => $file,
								'version' => $version,
							)
						);
						$r   = $reports['latest'][ $key ] ?? null;
						if ( $r && 'recorded' === $r['state'] && $now - $r['at'] <= \UIBMS\WPInternals\Diagnostics\ComponentAdvisory::MAX_AGE && $r['source_at'] > 0 && $now - $r['source_at'] <= \UIBMS\WPInternals\Diagnostics\CoreIntelligence::FRESH_SECONDS ) {
							++$checked;
							if ( $r['total'] ) {
								++$matches;
							}
						}
					}
					$advisories = array(
						'checked' => $checked,
						'total'   => $total,
						'matches' => $matches,
					);
				}
			} catch ( \Throwable $e ) {
				/* Non-fatal fallback; keep caller resilient. */ unset( $e ); }
		}
		return array(
			'total'      => $total,
			'active'     => $active,
			'inactive'   => max( 0, $total - $active ),
			'updates'    => $updates,
			'advisories' => $advisories,
		);
	}
	/**
	 * Card start.
	 *
	 * @param string   $id Id.
	 * @param string   $label Label.
	 * @param callable $icon Icon.
	 * @param callable $link Link.
	 * @param bool     $native Native.
	 */
	private static function card_start( string $id, string $label, callable $icon, callable $link, bool $native = false ): void {
		// Native attributes are emitted explicitly; no raw attribute fragment.
		?>
		<a class="panel wpi-overview-card" data-overview-card="<?php self::e( $id ); ?>" href="<?php echo esc_url( $link( $id ) ); ?>"
		<?php
		if ( $native ) :
			?>
data-overview-native="1"
			<?php
			if ( 'runtime' === $id ) :
				?>
data-overview-unavailable="<?php echo esc_attr( __( 'Not available', 'site-internals' ) ); ?>" data-overview-cache-scope="<?php echo esc_attr( __( 'Shared cache instance', 'site-internals' ) ); ?>"<?php endif; ?><?php endif; ?> aria-labelledby="wpi-overview-title-<?php self::e( $id ); ?>"><header><span class="wpi-module-icon"><?php $icon( $id ); ?></span><h3 id="wpi-overview-title-<?php self::e( $id ); ?>"><?php self::e( TextCatalog::get( $label ) ); ?></h3><?php $icon( 'arrow' ); ?></header>
		<?php
	}
	/**
	 * Render.
	 *
	 * @param array    $latest Latest.
	 * @param array    $groups Groups.
	 * @param string   $last Last.
	 * @param array    $php Php.
	 * @param callable $icon Icon.
	 * @param callable $link Link.
	 */
	public static function render( array $latest, array $groups, string $last, array $php, callable $icon, callable $link ): void {
		$host_allowed = current_user_can( 'manage_options' ) && current_user_can( 'view_site_health_checks' ) && ( ! is_multisite() || ( function_exists( 'is_super_admin' ) && is_super_admin() ) );
		$core         = array_values(
			array_filter(
				$groups['core'],
				static function ( $r ) {
					return strpos( $r['check_id'], 'core.audit_' ) === 0;
				}
			)
		);
		$legacy       = ! $core && $groups['core'];
		if ( $legacy ) {
			$core = $groups['core'];
		}
		?>
		<section class="wpi-overview-grid" aria-label="<?php self::e( __( 'Website metrics', 'site-internals' ) ); ?>">
		<?php
		if ( ModuleAccess::allows( 'view', 'core' ) ) :
			self::card_start( 'core', 'WordPress', $icon, $link );
			self::donut( $core );
			$updates = self::evidence( $latest, 'core.audit_version' );
			?>
		<dl class="wpi-overview-facts"><?php self::fact( 'Reported core updates', ( $updates['fresh_version_response'] ?? false ) === true ? self::format( self::value( $updates, 'available_core_updates' ) ) : __( 'Not verified', 'site-internals' ) ); ?></dl>
			<?php self::meta( ( $legacy ? __( 'Legacy checks · ', 'site-internals' ) : '' ) . self::stamp( $core ) ); ?></a>
		<?php endif; ?>
		<?php
		if ( ModuleAccess::allows( 'view', 'plugins' ) ) :
			self::card_start( 'plugins', 'Plugins', $icon, $link );
			$ps = self::plugin_summary();
			self::bar( 'Active plugins', null !== $ps ? (float) $ps['active'] : null, null !== $ps ? (float) $ps['total'] : null, 'information' );
			self::bar( 'Inactive plugins', null !== $ps ? (float) $ps['inactive'] : null, null !== $ps ? (float) $ps['total'] : null, 'neutral' );
			self::bar( 'Reported updates', null !== $ps && null !== $ps['updates'] ? (float) $ps['updates'] : null, null !== $ps ? (float) $ps['total'] : null, 'attention' );
			?>
		<dl class="wpi-overview-facts">
			<?php
			self::fact( 'Installed plugins', null !== $ps ? self::format( (float) $ps['total'] ) : __( 'Restricted', 'site-internals' ) );
			$advisories = $ps['advisories'] ?? null;
			self::fact(
				'Plugins with matching advisories',
				$advisories && $advisories['checked'] ? self::format( (float) $advisories['matches'] ) : __( 'Not verified', 'site-internals' ),
				/* translators: %1$d: verified installed plugins; %2$d: total installed plugins. */
				$advisories && $advisories['checked'] ? sprintf( __( '%1$d of %2$d installed plugins verified by current recorded source results', 'site-internals' ), $advisories['checked'], $advisories['total'] ) : __( 'No current recorded advisory coverage', 'site-internals' )
			);
			?>
		</dl>
			<?php
			self::meta( __( 'Live installed plugin metadata and cached update results; no scan runs here.', 'site-internals' ) );
			?>
		</a>
		<?php endif; ?>
		<?php
		if ( ModuleAccess::allows( 'view', 'database' ) ) :
			self::card_start( 'database', 'Database', $icon, $link );
			$tables  = self::evidence( $latest, 'database.tables' );
			$options = self::evidence( $latest, 'database.options' );
			?>
		<div class="wpi-overview-primary"><span><?php self::e( __( 'Estimated observed core-table size', 'site-internals' ) ); ?></span><strong><?php self::e( self::bytes( self::value( $tables, 'estimated_data_index_bytes' ) ) ); ?></strong></div>
			<?php
			$expected = self::value( $tables, 'expected_tables' );
			$sized    = self::value( $tables, 'tables_with_size' );
			self::bar( 'Core tables with reported size', $sized, $expected, 'information', null !== $sized && null !== $expected ? self::format( $sized ) . ' / ' . self::format( $expected ) : __( 'Not measured', 'site-internals' ) );
			?>
		<dl class="wpi-overview-facts">
			<?php
			self::fact( 'Sampled autoload payload', self::bytes( self::value( $options, 'autoload_bytes' ) ) );
			self::fact( 'Sampled option rows', self::format( self::value( $options, 'sampled_rows' ) ) );
			?>
</dl>
			<?php
			self::meta( __( 'Core-table data + indexes only; not total database size or hosting quota.', 'site-internals' ) );
			self::meta( self::stamp( $groups['database'] ) );
			?>
</a>
		<?php endif; ?>
		<?php
		if ( ModuleAccess::allows( 'view', 'runtime' ) ) :
			self::card_start( 'runtime', 'PHP', $icon, $link, $host_allowed );
			$s = self::series( $php );
			?>
		<div class="wpi-overview-primary"><span><?php self::e( __( 'Average observed request execution', 'site-internals' ) ); ?></span><strong><?php self::e( null === $s['duration'] ? __( 'Not measured', 'site-internals' ) : self::format( $s['duration'], 1 ) . ' ms' ); ?></strong></div>
			<?php self::trend( $s ); ?>
		<dl class="wpi-overview-facts">
			<?php
			self::fact( 'Average observed request memory', self::bytes( $s['memory'] ) );
			$limit = self::evidence( $latest, 'runtime.memory' )['php_memory_bytes'] ?? null;
			self::fact( 'Recorded PHP memory limit', -1 === $limit ? __( 'Unlimited', 'site-internals' ) : self::bytes( self::number( $limit ) ) );
			?>
		<div <?php echo 'unavailable' === ( InfrastructureDiscovery::profile()['opcache'] ?? '' ) ? 'data-scan-gap hidden' : ''; ?>><dt><?php self::e( __( 'OPcache hit ratio', 'site-internals' ) ); ?></dt><dd data-overview-opcache><?php self::e( __( 'Not measured', 'site-internals' ) ); ?></dd><small data-overview-opcache-scope><?php self::e( __( 'Shared cache · requires an observed PHP snapshot', 'site-internals' ) ); ?></small></div></dl>
			<?php
			self::meta(
				$s['count'] ? sprintf(
				/* translators: %d: observed request count in the last hour. */
					__( '%d observed requests · last 60 minutes · gaps are unmeasured', 'site-internals' ),
					$s['count']
				) : TextCatalog::get( ( $php['state'] ?? '' ) === 'disabled' ? 'Passive collection disabled; no recent recorded samples.' : 'No recent recorded request samples.' )
			);
			?>
			</a>
		<?php endif; ?>
		<?php
		if ( ModuleAccess::allows( 'view', 'infrastructure' ) ) :
			$states = InfrastructureDiscovery::profile();
			self::card_start( 'infrastructure', 'Infrastructure', $icon, $link, $host_allowed );
			foreach ( array(
				'cpu'                 => 'CPU',
				'memory'              => 'Memory',
				'swap'                => 'Swap',
				'filesystem-capacity' => 'Filesystem capacity',
			) as $key => $label ) :
				$gap = $host_allowed && 'unavailable' === ( $states[ $key ] ?? '' );
				?>
			<div class="wpi-overview-bar" <?php echo $gap ? 'data-scan-gap hidden' : ''; ?> data-overview-resource="<?php self::e( $key ); ?>"><div class="wpi-overview-bar-label"><span><?php self::e( TextCatalog::get( $label ) ); ?></span><strong data-overview-value><?php self::e( $host_allowed ? __( 'Not measured', 'site-internals' ) : __( 'Restricted', 'site-internals' ) ); ?></strong></div><div class="wpi-overview-track" aria-hidden="true"><i style="inline-size:0%"></i></div><small data-overview-scope></small></div>
				<?php
		endforeach;
			self::meta( __( 'Last observation in this admin session only. Open Infrastructure to measure; no sampling starts here.', 'site-internals' ) );
			self::meta( __( 'Host / container / filesystem scope, not a hosting-account quota.', 'site-internals' ) );
			?>
</a>
		<?php endif; ?>
		<?php
		if ( ModuleAccess::allows( 'view', 'health' ) ) :
			self::card_start( 'health', 'Site Health', $icon, $link );
			self::donut( $groups['health'] );
			self::meta( __( 'Selected native tests only; not a complete site assessment.', 'site-internals' ) );
			self::meta( self::stamp( $groups['health'] ) );
			?>
</a>
		<?php endif; ?>
		</section>
		<section class="panel wpi-overview-versions" aria-label="<?php self::e( __( 'Reported software versions', 'site-internals' ) ); ?>"><dl>
		<?php
		self::fact( 'WordPress', get_bloginfo( 'version' ) );
		self::fact( 'PHP', PHP_VERSION );
		self::fact( 'Latest finding', $last );
		?>
</dl>
		<?php
		if ( ModuleAccess::allows( 'view', 'site_info' ) ) :
			?>
	<a href="<?php echo esc_url( $link( 'site_info' ) ); ?>"><?php self::e( __( 'Site information', 'site-internals' ) ); ?> <?php $icon( 'arrow' ); ?></a><?php endif; ?></section>
		<?php
	}
}
