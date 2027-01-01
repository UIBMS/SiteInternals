<?php
/**
 * Infrastructure definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

use UIBMS\WPInternals\Support\ContentLayout;

require_once dirname( __DIR__ ) . '/Support/class-contentlayout.php';

use UIBMS\WPInternals\Support\MonitoringPolicy;

require_once dirname( __DIR__ ) . '/Support/class-monitoringpolicy.php';

if ( ! defined( 'ABSPATH' ) ) {
	exit; }
require_once __DIR__ . '/class-infrastructurediscovery.php';
require_once __DIR__ . '/class-datedisplay.php';
require_once dirname( __DIR__ ) . '/Support/class-requestinput.php';
use UIBMS\WPInternals\Support\RequestInput;


require_once dirname( __DIR__ ) . '/Diagnostics/class-infrastructure.php';
use UIBMS\WPInternals\Diagnostics\Infrastructure as Collector;
use UIBMS\WPInternals\Diagnostics\CacheServices;
require_once __DIR__ . '/class-infrastructuresettings.php';

/** Approved Infrastructure mockup: one workspace, seven categories, scoped data. */
final class Infrastructure {

	private const COMPUTE_SCOPE = 'Linux' === PHP_OS_FAMILY ? 'Visible OS / cgroup' : 'Visible OS';

	/**
	 * Missing open.
	 *
	 * @var mixed
	 */
	private static $missing_open = false;
	/**
	 * Trend samples.
	 *
	 * @var mixed
	 */
	private static $trend_samples = 12;
	const SECTIONS                = array(
		'overview' => array( 'Overview', 'Resource snapshot', 'activity', 'Native resource measurements and available infrastructure.' ),
		'system'   => array( 'System resources', 'CPU, memory, swap', 'cpu', 'Processor, physical memory and workload information.' ),
		'storage'  => array( 'Storage & inodes', 'Capacity and file usage', 'disk', 'Separate filesystem capacity, account quotas and WordPress file inventory.' ),
		'limits'   => array( 'Hosting limits', 'Allocations and faults', 'gauge', 'Native resource measurements. Hosting account limits require provider evidence.' ),
		'cache'    => array( 'Caching services', 'Integration and connectivity', 'database', 'Identify existing cache technology, integration and observable metrics.' ),
		'network'  => array( 'Network & services', 'Observable environment', 'network', 'Read-only information about the visible environment and services.' ),
		'history'  => array( 'Performance history', 'Optional monitoring', 'history', 'Session-only measurements while this dashboard is open.' ),
	);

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
	 * Missing.
	 *
	 * @param array $s S.
	 * @return string
	 */
	private static function missing( array $s ): string {
		return TextCatalog::get( $s ? 'Not available' : 'Not measured' ); }
	/**
	 * Text.
	 *
	 * @param array $s S.
	 * @param mixed $v V.
	 * @return string
	 */
	private static function text( array $s, $v ): string {
		return null === $v || '' === $v ? self::missing( $s ) : (string) $v; }
	/**
	 * Bool.
	 *
	 * @param array  $s S.
	 * @param mixed  $v V.
	 * @param string $yes Yes.
	 * @param string $no No.
	 * @return string
	 */
	private static function bool( array $s, $v, string $yes = 'Enabled', string $no = 'Disabled' ): string {
		return is_bool( $v ) ? TextCatalog::get( $v ? $yes : $no ) : self::missing( $s ); }
	/**
	 * Num.
	 *
	 * @param mixed $v V.
	 * @param int   $decimals Decimals.
	 * @return string
	 */
	private static function num( $v, int $decimals = 0 ): string {
		return number_format_i18n( (float) $v, $decimals ); }
	/**
	 * Bytes.
	 *
	 * @param mixed $n N.
	 * @return string
	 */
	private static function bytes( $n ): string {
		if ( null === $n ) {
			return __( 'Not available', 'site-internals' ); }
		$i        = 0;
		$u        = array( 'B', 'KiB', 'MiB', 'GiB', 'TiB', 'PiB' );
		$max_unit = count( $u ) - 1;
		while ( $n >= 1024 && $i < $max_unit ) {
			$n /= 1024;
			++$i; }
		return self::num( $n, $i > 0 ? 1 : 0 ) . ' ' . $u[ $i ];
	}

	/**
	 * Icon.
	 *
	 * @param string $name Name.
	 */
	private static function icon( string $name ): void {
		echo '<svg class="wpi-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">';
		switch ( is_string( $name ) ? $name : '' ) {
			case 'server':
				echo '<rect x="3" y="4" width="18" height="7"/><rect x="3" y="13" width="18" height="7"/><path d="M7 7.5h.01M7 16.5h.01M11 7.5h6M11 16.5h6"/>';
				break;
			case 'activity':
				echo '<path d="M2 12h5l3-8 4 16 3-8h5"/>';
				break;
			case 'cpu':
				echo '<rect x="6" y="6" width="12" height="12"/><rect x="9" y="9" width="6" height="6"/><path d="M9 2v4m6-4v4M9 18v4m6-4v4M2 9h4m-4 6h4m12-6h4m-4 6h4"/>';
				break;
			case 'disk':
				echo '<path d="M6 4h12l4 11v5H2v-5zM2 15h20M6 17.5h2m4 0h6"/>';
				break;
			case 'gauge':
				echo '<path d="M4 17a8 8 0 1 1 16 0M12 14l4-4"/><circle cx="12" cy="14" r="1"/>';
				break;
			case 'database':
				echo '<ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v7c0 1.7 3.6 3 8 3s8-1.3 8-3V5M4 12v7c0 1.7 3.6 3 8 3s8-1.3 8-3v-7"/>';
				break;
			case 'network':
				echo '<rect x="9" y="2" width="6" height="6"/><rect x="2" y="16" width="6" height="6"/><rect x="16" y="16" width="6" height="6"/><path d="M12 8v4H5v4m7-4h7v4"/>';
				break;
			case 'history':
				echo '<path d="M3 3v18h18M6 16l5-6 4 3 6-8"/>';
				break;
			case 'info':
				echo '<circle cx="12" cy="12" r="9"/><path d="M12 11v5m0-8h.01"/>';
				break;
			case 'alert':
				echo '<path d="m12 3 10 18H2zM12 9v4m0 4h.01"/>';
				break;
			case 'shield':
				echo '<path d="M12 3 4 6v6c0 4 3 7 8 9 5-2 8-5 8-9V6zM9 12l2 2 4-4"/>';
				break;
			case 'refresh':
				echo '<path d="M20 11a8 8 0 0 0-14-5L3 9m0-6v6h6M4 13a8 8 0 0 0 14 5l3-3m0 6v-6h-6"/>';
				break;
			case 'settings':
				echo '<circle cx="12" cy="12" r="3"/><path d="M12 2v3m0 14v3M2 12h3m14 0h3M5 5l2 2m10 10 2 2M5 19l2-2M17 7l2-2"/><circle cx="12" cy="12" r="8"/>';
				break;
			default:
				echo '<circle cx="12" cy="12" r="9"/><path d="M12 11v5m0-8h.01"/>';
				break;
		}
		echo '</svg>';
	}

	/**
	 * Metric.
	 *
	 * @param array      $s S.
	 * @param array|null $m M.
	 * @param string     $kind Kind.
	 * @return string
	 */
	private static function metric( array $s, ?array $m, string $kind = 'bytes' ): string {
		if ( ! $m ) {
			return self::missing( $s ); }
		if ( 'not_configured' === $m['state'] ) {
			return __( 'Not configured', 'site-internals' ); }
		$a = $m['used'];
		$b = $m['limit'];
		if ( null === $a ) {
			return null === $m['percent'] ? self::missing( $s ) : self::num( $m['percent'] ) . '%'; }
		$f = static function ( $v ) use ( $kind ) {
			return 'bytes' === $kind ? self::bytes( $v ) : self::num( $v, 'cpu' === $kind ? 2 : 0 ) . ( 'cpu' === $kind ? ' ' . __( 'cores', 'site-internals' ) : '' );
		};
		return $f( $a ) . ( null !== $b ? ' / ' . $f( $b ) : ' · ' . __( 'Limit not reported', 'site-internals' ) );
	}
	/**
	 * Scope.
	 *
	 * @param array|null $m M.
	 * @param string     $fallback Fallback.
	 * @return string
	 */
	private static function scope( ?array $m, string $fallback ): string {
		return TextCatalog::get( $m['scope'] ?? $fallback ); }
	/**
	 * Cpu.
	 *
	 * @param array $s S.
	 * @return array|null
	 */
	private static function cpu( array $s ): ?array {
		return isset( $s['cg_cpu']['percent'] ) ? $s['cg_cpu'] : ( $s['cpu'] ?? null ); }
	/**
	 * Mem.
	 *
	 * @param array $s S.
	 * @return array|null
	 */
	private static function mem( array $s ): ?array {
		return isset( $s['cg_memory']['percent'] ) ? $s['cg_memory'] : ( $s['memory'] ?? null ); }

	/**
	 * Pill badge helper for crisp UIBMS status and scope labels.
	 *
	 * @param string $label Label text.
	 * @param string $tone  Tone: muted, orange, success, danger.
	 * @param bool   $mono  Use monospace font.
	 */
	private static function pill( string $label, string $tone = 'muted', bool $mono = false ): void {
		$tone = in_array( $tone, array( 'muted', 'orange', 'success', 'danger' ), true ) ? $tone : 'muted';
		echo '<span class="wpi-infra-pill" data-tone="' . esc_attr( $tone ) . '"' . ( $mono ? ' data-mono="1"' : '' ) . '>' . esc_html( $label ) . '</span>';
	}

	/**
	 * Semantic status tone helper.
	 *
	 * @param string $value Display label.
	 * @return string
	 */
	private static function status_tone( string $value ): string {
		if ( in_array( $value, array( __( 'Connected', 'site-internals' ), __( 'In use', 'site-internals' ), __( 'Enabled', 'site-internals' ), __( 'Runtime enabled', 'site-internals' ), __( 'Present', 'site-internals' ), __( 'Loaded', 'site-internals' ), __( 'WordPress running', 'site-internals' ), __( 'Client loaded', 'site-internals' ) ), true ) ) {
			return 'success';
		}
		return 'muted';
	}

	/**
	 * Decide whether a measurement label should use monospace numerals/text.
	 *
	 * @param string $name Measurement name.
	 * @return bool
	 */
	private static function is_mono_metric( string $name ): bool {
		return in_array( $name, array( 'Server version', 'Round-trip time', 'PHP version', 'PHP handler', 'PHP memory limit', 'Load average', 'Hosting environment', 'Platform', 'Memory fragmentation ratio', 'Network input', 'Network output', 'Network receive rate', 'Network send rate', 'Disk I/O', 'IOPS' ), true );
	}

	/**
	 * Fact.
	 *
	 * @param string $label Label.
	 * @param string $v V.
	 */
	private static function fact( string $label, string $v ): void {
		?><span class="wpi-infra-fact"><small><?php self::e( TextCatalog::get( $label ) ); ?></small><strong><?php self::e( $v ); ?></strong></span>
		<?php
	}

	/**
	 * Head.
	 *
	 * @param string $id Id.
	 * @param string $label Label.
	 * @param string $value Value.
	 */
	private static function head( string $id, string $label, string $value ): void {
		$d = self::SECTIONS[ $id ];
		?>
		<header class="panel wpi-infra-pane-head"><div class="wpi-infra-head-copy"><?php self::icon( $d[2] ); ?><div><h3 id="wpi-infra-title-<?php self::e( $id ); ?>"><?php self::e( TextCatalog::get( $d[0] ) ); ?></h3><p class="wpi-muted"><?php self::e( TextCatalog::get( $d[3] ) ); ?></p></div></div><div class="wpi-infra-heading-fact"><?php self::pill( TextCatalog::get( $label ) . ': ' . $value, 'muted' ); ?></div></header>
		<?php
	}

	/**
	 * List panel.
	 *
	 * @param string $title Title.
	 * @param string $sub Sub.
	 * @param array  $rows Rows.
	 * @param string $note Note.
	 */
	private static function list_panel( string $title, string $sub, array $rows, string $note = '' ): void {
		?>
		<section class="panel wpi-infra-list"><div class="wpi-infra-section-head"><h3><?php self::e( TextCatalog::get( $title ) ); ?></h3><p><?php self::e( TextCatalog::get( $sub ) ); ?></p></div>
		<dl>
		<?php
		foreach ( $rows as $r ) :
			$fmt = $r[3] ?? '';
			?>
<div class="wpi-infra-mini-row"><dt><?php self::e( TextCatalog::get( $r[0] ) ); ?>
			<?php
			if ( isset( $r[2] ) && '' !== $r[2] ) :

				echo '<small>';
				self::e( TextCatalog::get( $r[2] ) );
				echo '</small>';
endif;
			echo '</dt><dd';
			echo 'mono' === $fmt ? ' class="wpi-infra-mono"' : '';
			echo '>';
			if ( 'pill' === $fmt ) {
				self::pill( (string) $r[1], self::status_tone( (string) $r[1] ) );
			} elseif ( 'muted_pill' === $fmt ) {
				self::pill( (string) $r[1], 'muted' );
			} else {
				self::e( $r[1] );
			}

			echo '</dd></div>';
endforeach;
		echo "</dl>\n";
		?>
		<?php
		if ( '' !== $note ) :
			?>
<p class="wpi-infra-note"><?php self::e( TextCatalog::get( $note ) ); ?></p><?php endif; ?></section>
		<?php
	}

	/**
	 * Values in this renderer are normalized display values. Only explicit absence
	 * sentinels are grouped away; zero, disabled, not configured and partial
	 * measured values remain visible. Optional fifth field overrides state.
	 *
	 * @param string $value Value.
	 * @return bool
	 */
	private static function reported( string $value ): bool {
		return ! in_array( $value, array( __( 'Not available', 'site-internals' ), __( 'Not measured', 'site-internals' ), __( 'Not verified', 'site-internals' ), __( 'Restricted', 'site-internals' ) ), true );
	}

	/**
	 * Technical table.
	 *
	 * @param array  $rows Rows.
	 * @param string $caption Caption.
	 */
	private static function technical_table( array $rows, string $caption ): void {
		?>
		<table class="wpi-infra-tech-table"><caption class="wpi-infra-sr"><?php self::e( TextCatalog::get( $caption ) ); ?></caption><thead><tr>
		<?php
		foreach ( array( 'Measurement', 'Value', 'Scope', 'Explanation' ) as $label ) :
			?>
<th scope="col"><?php self::e( TextCatalog::get( $label ) ); ?></th><?php endforeach; ?>
		</tr></thead><tbody>
		<?php
		foreach ( $rows as $r ) :
			?>
<tr><th scope="row"><?php self::e( TextCatalog::get( $r[0] ) ); ?></th><td data-label="<?php self::e( __( 'Value', 'site-internals' ) ); ?>"><?php self::e( $r[1] ); ?></td><td data-label="<?php self::e( __( 'Scope', 'site-internals' ) ); ?>"><?php self::e( TextCatalog::get( $r[3] ) ); ?></td><td data-label="<?php self::e( __( 'Explanation', 'site-internals' ) ); ?>"><?php self::e( TextCatalog::get( $r[2] ) ); ?></td></tr><?php endforeach; ?></tbody></table>
		<?php
	}

	/**
	 * Equal-size clickable explanation cards for Infrastructure detail accordions.
	 * Retains class wpi-infra-tech-table for CI fragment verification.
	 *
	 * @param array $rows    Measurement rows.
	 * @param bool  $compact Cap grid at 2 columns inside paired accordions.
	 */
	private static function measurement_cards( array $rows, bool $compact = false ): void {
		$count = count( $rows );
		$cols  = $count <= 1 ? 'is-one' : ( $compact || 2 === $count ? 'is-two' : 'is-auto' );
		?>
		<div class="wpi-infra-cards wpi-infra-tech-table <?php echo esc_attr( $cols ); ?>">
		<?php
		foreach ( $rows as $r ) :
			$label = TextCatalog::get( $r[0] );
			$val   = (string) $r[1];
			$scope = TextCatalog::get( $r[3] );
			$note  = TextCatalog::get( $r[2] );
			$mono  = self::is_mono_metric( (string) $r[0] );
			?>
			<details class="wpi-infra-mcard">
				<summary>
					<span class="wpi-infra-mcard-name"><?php self::e( $label ); ?></span>
					<strong class="wpi-infra-mcard-value"<?php echo $mono ? ' data-mono="1"' : ''; ?>><?php self::e( $val ); ?></strong>
					<span class="wpi-infra-mcard-meta"><?php self::pill( $scope, 'muted' ); ?></span>
				</summary>
				<div class="wpi-infra-mcard-body"><?php self::e( $note ); ?></div>
			</details>
			<?php
		endforeach;
		?>
		</div>
		<?php
	}

	/**
	 * Detail.
	 *
	 * @param string $id Id.
	 * @param string $title Title.
	 * @param string $icon Icon.
	 * @param array  $facts Facts.
	 * @param array  $rows Rows.
	 * @param bool   $open Open.
	 * @param bool   $compact Compact 2-column card layout inside paired grids.
	 */
	private static function detail( string $id, string $title, string $icon, array $facts, array $rows, bool $open = false, bool $compact = false ): void {
		$reported = array();
		$missing  = array();
		foreach ( $rows as $r ) {
			if ( 'Linux' !== PHP_OS_FAMILY && 'Current cgroup' === ( $r[3] ?? '' ) && ! self::reported( $r[1] ) ) {
				continue;
			}
			if ( $r[4] ?? self::reported( $r[1] ) ) {
				$reported[] = $r;
			} else {
				$missing[] = $r;
			}
		}
		$sources = array(
			'processor' => array( 'cpu', 'cores', 'load-average', 'uptime' ),
			'network'   => array( 'network' ),
			'inode'     => array( 'account-inodes' ),
			'limits-io' => array( 'io' ),
		);
		if ( ! $reported && isset( $sources[ $id ] ) ) {
			$states  = InfrastructureDiscovery::profile();
			$missing = array_filter(
				$states,
				static function ( $state ) {
					return in_array( $state, array( 'provider', 'unavailable' ), true );
				}
			);
			if ( ! array_diff( $sources[ $id ], array_keys( $missing ) ) ) {
				return;
			}
		}
		// Keep useful headline facts, but never let repeated unavailable labels
		// dominate collapsed cards. Every omitted fact remains in the cards.
		$facts = array_values(
			array_filter(
				$facts,
				static function ( $f ) {
					return self::reported( $f[1] );
				}
			)
		);
		if ( ! $reported ) {
			$scopes = array_values( array_unique( array_column( $rows, 3 ) ) );
			$facts  = array(
				array(
					'Available readings',
					sprintf(
							/* translators: %1$s: number of available readings; %2$s: total readings. */
						__( '%1$s of %2$s', 'site-internals' ),
						0,
						count( $rows )
					),
				),
				array( 'Scope', count( $scopes ) === 1 ? TextCatalog::get( $scopes[0] ) : __( 'Host-dependent', 'site-internals' ) ),
			);
		} else {
			if ( ! $facts ) {
				$facts = array(
					array(
						'Available readings',
						sprintf(
							/* translators: %1$s: number of available readings; %2$s: total readings. */
							__( '%1$s of %2$s', 'site-internals' ),
							count( $reported ),
							count( $rows )
						),
					),
				);
			}
			if ( count( $facts ) < 2 ) {
				$facts[] = array( 'Scope', count( array_unique( array_column( $reported, 3 ) ) ) === 1 ? TextCatalog::get( $reported[0][3] ) : __( 'See measurements', 'site-internals' ) );
			}
		}
		?>
		<details class="panel wpi-infra-detail" data-infra-detail="<?php self::e( $id ); ?>"
		<?php
		if ( $open ) {
			echo ' open';
		}
		?>
		><summary><span class="wpi-infra-detail-title"><?php self::icon( $icon ); ?><span><?php self::e( TextCatalog::get( $title ) ); ?></span></span><span class="wpi-infra-summary-facts">
		<?php
		foreach ( array_slice( $facts, 0, 2 ) as $idx => $f ) {
			self::pill( TextCatalog::get( $f[0] ) . ': ' . $f[1], 0 === $idx && $reported && 'success' === self::status_tone( (string) $f[1] ) ? 'success' : 'muted' );
		}
		?>
		</span><span class="wpi-infra-chevron" aria-hidden="true"></span></summary>
		<div class="wpi-infra-detail-body<?php echo $compact ? ' is-compact' : ''; ?>">
			<?php
			if ( $reported ) :
				self::measurement_cards( $reported, $compact ); else :
					?>
<p class="wpi-infra-no-readings"><?php self::e( __( 'No verified measurements in this section.', 'site-internals' ) ); ?></p><?php endif; ?>
			<?php
			if ( $missing ) :
				?>
<details class="wpi-infra-missing" data-infra-detail="<?php self::e( $id . '-unavailable' ); ?>"
				<?php
				if ( self::$missing_open ) {
					echo ' open';}
				?>
><summary><span>
				<?php
				self::e(
					sprintf(
					/* translators: %s: number of unavailable readings. */
						__( 'Unavailable readings (%s)', 'site-internals' ),
						count( $missing )
					)
				);
				?>
				</span><span class="wpi-infra-chevron" aria-hidden="true"></span></summary><div class="wpi-infra-missing-body"><?php self::measurement_cards( $missing, $compact ); ?></div></details><?php endif; ?>
		</div></details>
		<?php
	}

	/**
	 * Gauge.
	 *
	 * @param array      $s S.
	 * @param string     $title Title.
	 * @param array|null $m M.
	 * @param string     $kind Kind.
	 * @param string     $fallback Fallback.
	 * @param string     $context Context.
	 * @param bool       $hidden  Keep a mount point for recovered live measurements.
	 */
	private static function gauge( array $s, string $title, ?array $m, string $kind, string $fallback, string $context = '', bool $hidden = false ): void {
		$p       = $m['percent'] ?? null;
		$valid   = is_numeric( $p ) && is_finite( (float) $p ) && $p >= 0;
		$label   = $valid ? self::num( $p ) . '%' : ( $m && 'not_configured' === $m['state'] ? __( 'Not configured', 'site-internals' ) : self::missing( $s ) );
		$circ    = 2 * M_PI * 44;
		$arc     = $valid ? min( 100, max( 0, $p ) ) * $circ / 100 : 0;
		$warn    = MonitoringPolicy::warning( $p );
		$classes = 'wpi-infra-metric' . ( $warn ? ' is-warning' : '' ) . ( ! $valid ? ' is-empty' : '' );
		?>
		<div <?php echo $hidden ? 'hidden ' : ''; ?>data-infra-missing="<?php echo null === $m ? '1' : '0'; ?>" data-infra-gauge="<?php self::e( strtolower( str_replace( ' ', '-', $title ) ) ); ?>" data-wpi-overview-time="<?php self::e( $s['time'] ?? '' ); ?>" data-wpi-overview-time-label="<?php self::e( DateDisplay::format( $s['time'] ?? null ) ); ?>" data-wpi-overview-percent="<?php self::e( $valid ? $p : '' ); ?>" data-wpi-overview-label="<?php self::e( $label ); ?>" data-wpi-overview-scope="<?php self::e( self::scope( $m, $fallback ) ); ?>" class="<?php echo esc_attr( $classes ); ?>"><strong class="wpi-infra-metric-title"><?php self::e( TextCatalog::get( $title ) ); ?></strong><svg class="wpi-infra-ring" viewBox="0 0 120 120" aria-hidden="true" focusable="false"><circle cx="60" cy="60" r="44" class="wpi-infra-ring-track"/>
		<?php
		if ( $valid && $arc > 0 ) :
			?>
<circle cx="60" cy="60" r="44" class="wpi-infra-ring-value" stroke-dasharray="<?php self::e( number_format( $arc, 4, '.', '' ) . ' ' . number_format( $circ, 4, '.', '' ) ); ?>" transform="rotate(-90 60 60)"/><?php endif; ?><text x="60" y="66" text-anchor="middle" class="wpi-infra-ring-text">
		<?php
		if ( $valid ) {
			self::e( self::num( $p ) );
			?>
<tspan class="wpi-infra-ring-percent">%</tspan>
			<?php
		} else {
			echo '&#8212;';}
		?>
		</text></svg>
		<?php if ( $valid ) : ?>
			<span class="wpi-infra-sr"><?php self::e( $label ); ?></span>
		<?php endif; ?>
		<span class="wpi-infra-metric-value"><?php self::e( self::metric( $s, $m, $kind ) ); ?></span>
		<?php
		if ( '' !== $context ) :
			?>
<small class="wpi-infra-gauge-context"><?php self::e( TextCatalog::get( $context ) ); ?></small><?php endif; ?><div class="wpi-infra-metric-scope"><?php self::pill( self::scope( $m, $fallback ), $warn ? 'danger' : 'muted' ); ?></div></div>
		<?php
	}

	/**
	 * Load average card for System resources (replaces duplicate Filesystem ring).
	 *
	 * @param array $s Snapshot data.
	 * @param bool  $hidden Hide the placeholder until a rescan.
	 */
	private static function load_card( array $s, bool $hidden ): void {
		$load   = isset( $s['load'] ) && is_array( $s['load'] ) && count( $s['load'] ) >= 3 ? $s['load'] : null;
		$cores  = isset( $s['cores'] ) && is_numeric( $s['cores'] ) && $s['cores'] > 0 ? (float) $s['cores'] : 1.0;
		$labels = array( __( '1 min', 'site-internals' ), __( '5 min', 'site-internals' ), __( '15 min', 'site-internals' ) );
		?>
		<div <?php echo $hidden ? 'hidden ' : ''; ?>class="wpi-infra-load-card<?php echo $load ? '' : ' is-empty'; ?>">
			<strong class="wpi-infra-metric-title"><?php self::e( __( 'Load average', 'site-internals' ) ); ?></strong>
			<?php if ( $load ) : ?>
			<div class="wpi-infra-load-bars">
				<?php
				for ( $i = 0;$i < 3;++$i ) :
					$val = max( 0.0, (float) $load[ $i ] );
					$pct = min( 100.0, ( $val / $cores ) * 100.0 );
					?>
					<div class="wpi-infra-load-row">
						<div><span><?php self::e( $labels[ $i ] ); ?></span><strong class="wpi-infra-mono"><?php self::e( self::num( $val, 2 ) ); ?></strong></div>
						<div class="wpi-infra-bar-css"><span style="inline-size:<?php echo esc_attr( number_format( $pct, 1, '.', '' ) ); ?>%"></span></div>
					</div>
				<?php endfor; ?>
			</div>
			<?php else : ?>
			<p class="wpi-infra-load-empty"><?php self::e( self::missing( $s ) ); ?></p>
			<?php endif; ?>
		<?php
		echo "\t<small class=\"wpi-infra-gauge-context\">";
			self::e(
				isset( $s['cores'] ) ? sprintf(
					/* translators: %s: visible logical CPU count. */
					_n( 'Relative to %s visible logical CPU', 'Relative to %s visible logical CPUs', (int) $s['cores'], 'site-internals' ),
					self::num( $s['cores'] )
				) : __( '1 / 5 / 15 min workload', 'site-internals' )
			);

		echo "</small>\n";
		?>
			<div class="wpi-infra-metric-scope"><?php self::pill( TextCatalog::get( 'Visible OS' ), 'muted' ); ?></div>
		</div>
		<?php
	}

	/**
	 * Compact KPI card strip used on Hosting limits and Network & services.
	 *
	 * @param array $items List of array(label, value, note, mono, muted_border).
	 */
	private static function kpi_strip( array $items ): void {
		?>
		<section class="wpi-infra-kpi-strip">
		<?php
		echo '';
		foreach ( $items as $item ) :
			$mono  = ! empty( $item[3] );
			$muted = ! empty( $item[4] );

			?>
			<div class="wpi-infra-kpi-card<?php echo $muted ? ' is-muted' : ''; ?>">
				<span class="wpi-infra-kpi-label"><?php self::e( $item[0] ); ?></span>
				<strong class="wpi-infra-kpi-value"<?php echo $mono ? ' data-mono="1"' : ''; ?>><?php self::e( $item[1] ); ?></strong>
				<small class="wpi-infra-kpi-note"><?php self::e( $item[2] ); ?></small>
			</div>
		<?php endforeach; ?>
		</section>
		<?php
	}

	/**
	 * Gauges.
	 *
	 * @param array  $s S.
	 * @param string $title Title.
	 * @param string $subtitle Subtitle.
	 * @param array  $items Items.
	 * @param bool   $attention Attention.
	 */
	private static function gauges( array $s, string $title, string $subtitle, array $items, bool $attention = false ): void {
		$hidden = array();
		$states = InfrastructureDiscovery::profile();
		foreach ( $items as $index => $item ) {
			$key   = strtolower( str_replace( ' ', '-', $item[0] ) );
			$value = '__load__' === $item[2] ? ( $s['load'] ?? null ) : $item[1];
			if ( null === $value && in_array( $states[ $key ] ?? '', array( 'provider', 'unavailable' ), true ) ) {
				if ( in_array( $key, array( 'cpu', 'memory', 'swap', 'load-average' ), true ) ) {
					$hidden[ $item[0] ] = true;
				} else {
					unset( $items[ $index ] );
				}
			}
		}
		if ( ! $items && ! $attention ) {
			return;
		}
		?>
		<section class="panel wpi-infra-gauges-panel"><div class="wpi-infra-section-head"><h3><?php self::e( TextCatalog::get( $title ) ); ?></h3><p><?php self::e( TextCatalog::get( $subtitle ) ); ?></p></div><div class="wpi-infra-gauges
		<?php
		if ( count( $items ) === 2 ) {
			echo ' is-two';
		}
		?>
		">
		<?php
		foreach ( $items as $item ) {
			if ( '__load__' === ( $item[2] ?? '' ) ) {
				self::load_card( $s, isset( $hidden[ $item[0] ] ) );
			} else {
				self::gauge( $s, $item[0], $item[1], $item[2], $item[3], $item[4] ?? '', isset( $hidden[ $item[0] ] ) );
			}
		}
		?>
		</div>
		<?php
		if ( $attention ) :
			$high = array();
			foreach ( array(
				array( 'Filesystem capacity unavailable', $s['disk'] ?? null, 'WordPress filesystem' ),
				array( 'Memory', self::mem( $s ), self::COMPUTE_SCOPE ),
				array( 'CPU sample', self::cpu( $s ), self::COMPUTE_SCOPE ),
			) as $r ) {
				$percent = $r[1]['percent'] ?? null;
				if ( MonitoringPolicy::warning( $percent ) ) {
					$high[] = TextCatalog::get( $r[0] ) . ' (' . self::scope( $r[1], $r[2] ) . ')';
				}
			}
			?>
			<div class="wpi-infra-attention
			<?php
			if ( $high ) {
				echo ' is-warning';}

			echo '" id="wpi-infra-resource-scope">';
			self::icon( $high ? 'alert' : 'info' );
			echo '<div><div class="wpi-infra-attention-head"><strong>';
			self::e( TextCatalog::get( $high ? 'Detailed snapshot · scoped resource attention' : ( $s ? 'Native measurement scope' : 'No snapshot loaded' ) ) );
			echo '</strong>';
			if ( $high && ! empty( $s['time'] ) ) {
				self::pill( __( 'Detailed snapshot', 'site-internals' ) . ' · ' . DateDisplay::format( $s['time'] ), 'danger' ); }
			echo '</div><p>';
			/* translators: %d is the resource warning percentage. */
			self::e( $high ? implode( ', ', $high ) . ' — ' . sprintf( __( 'At or above %d%% in the detailed snapshot. These are not verified hosting-account quotas; a short sample does not establish sustained pressure.', 'site-internals' ), MonitoringPolicy::WARNING_PERCENT ) : TextCatalog::get( $s ? 'Each reading shows its own scope. Visible OS, local cgroup and filesystem readings are not verified hosting-account quotas.' : 'Refresh information to collect a bounded, read-only snapshot.' ) );
			echo '</p><p>';
			self::e( __( 'Account storage comes from the last Settings > Infrastructure scan. Confirm provisional readings with your hosting provider.', 'site-internals' ) );
			echo "</p></div></div>\n";
			?>
		<?php endif; ?></section>
		<?php
	}

	/**
	 * Foot.
	 *
	 * @param string $text Text.
	 * @param string $icon Icon.
	 */
	private static function foot( string $text, string $icon = 'info' ): void {

		?>
	<p class="wpi-infra-foot"><?php self::icon( $icon ); ?><span><?php self::e( TextCatalog::get( $text ) ); ?></span></p>
		<?php
	}

	/**
	 * Cache status.
	 *
	 * @param array $result Result.
	 * @return string
	 */
	private static function cache_status( array $result ): string {
		return TextCatalog::get( CacheServices::label( $result ) ); }

	/**
	 * Shared renderer for a live snapshot and an explicit connection test.
	 *
	 * @param array  $s S.
	 * @param string $id Id.
	 * @param array  $result Result.
	 * @return array
	 */
	private static function service_rows( array $s, string $id, array $result ): array {
		$d        = $result['stats'] ?? array();
		$na       = self::missing( $s );
		$scope    = 'Cache instance';
		$count    = static function ( string $k ) use ( $d, $na ): string {
			return isset( $d[ $k ] ) ? self::num( $d[ $k ] ) : $na;
		};
		$bytes    = static function ( string $k ) use ( $d, $na ): string {
			return isset( $d[ $k ] ) ? self::bytes( $d[ $k ] ) : $na;
		};
		$status   = self::cache_status( $result );
		$version  = isset( $d['version'] ) ? TextCatalog::get( $d['engine'] ) . ' ' . $d['version'] : $na;
		$limit    = isset( $d['limit'] ) ? ( $d['limit'] > 0 ? self::bytes( $d['limit'] ) : __( 'No configured limit', 'site-internals' ) ) : $na;
		$headroom = isset( $d['memory'], $d['limit'] ) && $d['limit'] > 0 ? self::bytes( max( 0, $d['limit'] - $d['memory'] ) ) : $na;
		$ratio    = isset( $d['hits'], $d['misses'] ) ? Collector::percent( $d['hits'], $d['hits'] + $d['misses'] ) : null;
		$rows     = array(
			array( 'Connection', $status, 'Independent diagnostic connection, not proof of the active WordPress backend.', 'Configured service', isset( $result['status'] ) && 'restricted' !== $result['status'] ),
			array( 'Server version', $version, 'Server-reported version. Redis-compatible identity is not assumed to be Redis or Valkey without evidence.', $scope ),
			array( 'Round-trip time', isset( $result['latency'] ) ? self::num( $result['latency'], 2 ) . ' ms' : $na, 'redis' === $id ? 'PING command response time, excluding connect/authentication.' : 'Statistics request response time, excluding connection.', $scope ),
			array( 'Memory used', $bytes( 'memory' ), 'Reported instance memory; not website-specific.', $scope ),
			array( 'Memory limit', $limit, 'redis' === $id ? 'Configured maxmemory; zero means no configured maxmemory.' : 'Configured item-storage limit.', $scope ),
			array( 'Nominal headroom', $headroom, 'Limit minus reported memory, clamped to zero. Not OS free memory or guaranteed writable bytes.', $scope ),
			array( 'Cache hits', $count( 'hits' ), 'Cumulative server-reported hit count.', $scope ),
			array( 'Cache misses', $count( 'misses' ), 'Cumulative server-reported miss count.', $scope ),
			array( 'Hit ratio', null !== $ratio ? self::num( $ratio, 1 ) . '%' : $na, 'Hits divided by hits plus misses; no requests means unavailable.', $scope ),
			array( 'redis' === $id ? 'Keys' : 'Items', $count( 'items' ), 'redis' === $id ? 'Reported key counts across visible databases; no keys enumerated.' : 'Current reported item count.', $scope ),
			array( 'Evictions', $count( 'evictions' ), 'Cumulative reported eviction count.', $scope ),
			array( 'Connected clients', $count( 'clients' ), 'Instance connections, including other workloads and possibly this monitor.', $scope ),
			array( 'Uptime', isset( $d['uptime'] ) ? self::num( $d['uptime'] / 3600, 1 ) . ' h' : $na, 'Reported service uptime.', $scope ),
			array( 'Sample time', isset( $result['time'] ) ? DateDisplay::format( $result['time'] ) : self::missing( $s ), 'Time of the latest connection attempt, not a stored history.', 'Diagnostic sample' ),
		);
		if ( 'redis' === $id ) {
			$rows[] = array( 'Peak allocated memory', $bytes( 'peak' ), 'Reported historical memory peak since service start.', $scope );
			$rows[] = array( 'Expired keys', $count( 'expired' ), 'Cumulative expired key count.', $scope );
			$rows[] = array( 'Keys with expiry', $count( 'with_expiry' ), 'Aggregate keys with a reported expiry.', $scope );
			$rows[] = array( 'Memory fragmentation ratio', isset( $d['fragmentation'] ) ? self::num( $d['fragmentation'], 2 ) : $na, 'Reported RSS divided by allocated memory; includes process overhead, not solely allocator fragmentation.', $scope );
			$rows[] = array( 'Operations per second', $count( 'ops' ), 'Instantaneous reported commands per second.', $scope );
			$rows[] = array( 'Blocked clients', $count( 'blocked' ), 'Clients waiting on blocking operations.', $scope );
			$rows[] = array( 'Network input', isset( $d['input_kbps'] ) ? self::num( $d['input_kbps'], 2 ) . ' KB/s' : $na, 'Service-reported instantaneous receive rate.', $scope );
			$rows[] = array( 'Network output', isset( $d['output_kbps'] ) ? self::num( $d['output_kbps'], 2 ) . ' KB/s' : $na, 'Service-reported instantaneous send rate.', $scope );
		} else {
			$rows[] = array( 'Reclaimed items', $count( 'reclaimed' ), 'Expired entries reclaimed by storage operations; not all expirations.', $scope );
			$rows[] = array( 'Total items stored', $count( 'total_items' ), 'Cumulative items stored, not current item count.', $scope );
			$rows[] = array( 'Get commands', $count( 'get_commands' ), 'Cumulative get commands.', $scope );
			$rows[] = array( 'Set commands', $count( 'set_commands' ), 'Cumulative set commands.', $scope );
			$rows[] = array( 'Bytes received', $bytes( 'bytes_read' ), 'Cumulative bytes received, not a transfer rate.', $scope );
			$rows[] = array( 'Bytes sent', $bytes( 'bytes_written' ), 'Cumulative bytes sent, not a transfer rate.', $scope );
		}
		$checks = array();
		if ( isset( $result['connection'] ) ) {
			$checks[] = array( 'Transport connection', TextCatalog::get( CacheServices::reason( $result['connection'] ) ), 'Socket and, when selected, verified TLS handshake. Protocol success is reported separately.', 'Diagnostic connection', true );
		}
		if ( isset( $result['authentication'] ) ) {
			$checks[] = array( 'Authentication', TextCatalog::get( CacheServices::reason( $result['authentication'] ) ), 'Only supplied credentials are tested; a successful transport alone does not establish authentication.', 'Diagnostic connection', true );
		}
		if ( isset( $result['reason'] ) ) {
			$checks[] = array( 'Diagnostic result', TextCatalog::get( CacheServices::reason( $result['reason'] ) ), 'Safe failure category; raw server errors and credentials are not displayed.', 'Diagnostic connection', true );
		}
		if ( isset( $result['sections'] ) ) {
			$names   = array(
				'server'   => 'Server',
				'memory'   => 'Memory',
				'stats'    => 'Cache statistics',
				'clients'  => 'Clients',
				'keyspace' => 'Keyspace',
			);
			$success = 0;
			foreach ( $names as $section => $label ) {
				$state = $result['sections'][ $section ] ?? 'not_attempted';
				if ( in_array( $state, array( 'reported', 'partial' ), true ) ) {
					++$success;
				}
				$checks[] = array( 'INFO ' . $section, TextCatalog::get( CacheServices::reason( $state ) ), TextCatalog::get( $label ) . ' · ' . __( 'Read-only section response; only approved aggregate fields retained.', 'site-internals' ), 'Cache instance', true );
			}
			array_unshift(
				$checks,
				array(
					'Statistics sections',
					sprintf(
											/* translators: %s: number of returned metrics out of five. */
						__( '%s of 5 returned metrics', 'site-internals' ),
						$success
					),
					'Sections may be restricted or return only some fields. Available values are retained.',
					'Cache instance',
					true,
				)
			);
			if ( ! empty( $result['fallback'] ) ) {
				$checks[] = array( 'Collection method', __( 'Legacy INFO fallback', 'site-internals' ), 'The service rejected section syntax; one bounded compatibility request was used.', 'Diagnostic connection', true );
			}
		}
		// Keep measured statistics ahead of diagnostic explanations.
		return array_merge( $rows, $checks );
	}

	/**
	 * Settings results use the same available-first table as Infrastructure.
	 *
	 * @param string $id Id.
	 * @param array  $result Result.
	 */
	public static function connection_test_details( string $id, array $result ): void {
		$rows      = self::service_rows( array( 'time' => $result['time'] ?? '' ), $id, $result );
		$available = array();
		$missing   = array();
		foreach ( $rows as $r ) {
			if ( $r[4] ?? self::reported( $r[1] ) ) {
				$available[] = $r;
			} else {
				$missing[] = $r;
			}
		}
		?>
		<div class="wpi-cache-test-details">
		<p class="wpi-infra-note"><?php self::e( __( 'Connection test snapshot only. No settings or readings were saved. Instance totals are not website-specific.', 'site-internals' ) ); ?></p>
		<?php
		if ( $available ) {
			self::technical_table( $available, 'Connection test measurements and diagnostics' );}
		?>
		<?php
		if ( $missing ) :
			?>
<details class="wpi-infra-missing"><summary><span>
			<?php
			self::e(
				sprintf(
				/* translators: %s: number of unavailable readings. */
					__( 'Unavailable readings (%s)', 'site-internals' ),
					count( $missing )
				)
			);
			?>
			</span><span class="wpi-infra-chevron" aria-hidden="true"></span></summary><?php self::technical_table( $missing, 'Unavailable readings' ); ?></details><?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Bounded ratios only. Missing denominators must not produce a zero gauge.
	 *
	 * @param mixed $a A.
	 * @param mixed $b B.
	 * @param bool  $bounded Bounded.
	 * @return float|null
	 */
	private static function cache_ratio( $a, $b, bool $bounded = true ): ?float {
		if ( ! is_numeric( $a ) || ! is_numeric( $b ) || ! is_finite( (float) $a ) || ! is_finite( (float) $b ) || $a < 0 || $b <= 0 || ( $bounded && $a > $b ) ) {
			return null;
		}
		return Collector::percent( (float) $a, (float) $b );
	}
	/**
	 * Cache percent.
	 *
	 * @param float|null $p P.
	 * @param string     $na Na.
	 * @return string
	 */
	private static function cache_percent( ?float $p, string $na ): string {
		return null === $p ? $na : self::num( $p, 1 ) . '%'; }

	/**
	 * Option B: same ring geometry and accessible text, no arbitrary health score.
	 * Deliberately separate from fast CPU/RAM gauge IDs.
	 *
	 * @param string $label Label.
	 * @param float  $p     Percent.
	 * @param string $sub   Raw fraction or subtitle.
	 * @param string $tone  Accent tone: orange or success.
	 * @param string $scope Scope pill text.
	 */
	private static function cache_ring( string $label, float $p, string $sub, string $tone = 'orange', string $scope = 'Cache instance' ): void {
		$circ = 2 * M_PI * 44;
		$arc  = min( 100, max( 0, $p ) ) * $circ / 100;
		$tone = in_array( $tone, array( 'orange', 'success', 'danger' ), true ) ? $tone : 'orange';
		?>
		<div class="wpi-cache-ring" data-cache-indicator="<?php self::e( $label ); ?>" data-tone="<?php echo esc_attr( $tone ); ?>">
		<strong class="wpi-infra-metric-title"><?php self::e( TextCatalog::get( $label ) ); ?></strong>
		<svg class="wpi-infra-ring" viewBox="0 0 120 120" aria-hidden="true" focusable="false"><circle cx="60" cy="60" r="44" class="wpi-infra-ring-track"/>
		<?php
		if ( $arc > 0 ) :
			?>
<circle cx="60" cy="60" r="44" class="wpi-infra-ring-value" stroke-dasharray="<?php self::e( number_format( $arc, 4, '.', '' ) . ' ' . number_format( $circ, 4, '.', '' ) ); ?>" transform="rotate(-90 60 60)"/><?php endif; ?><text x="60" y="66" text-anchor="middle" class="wpi-infra-ring-text"><?php self::e( self::num( $p, 1 ) ); ?><tspan class="wpi-infra-ring-percent">%</tspan></text></svg>
		<span class="wpi-infra-sr"><?php self::e( self::num( $p, 1 ) . '%' ); ?></span><span class="wpi-infra-metric-value"><?php self::e( $sub ); ?></span><div class="wpi-infra-metric-scope"><?php self::pill( TextCatalog::get( $scope ), 'muted' ); ?></div></div>
		<?php
	}

	/**
	 * Cache visual.
	 *
	 * @param string $title Title.
	 * @param string $status Status.
	 * @param array  $rings Rings.
	 * @param array  $facts Facts.
	 * @param string $time Time.
	 * @param string $scope Scope.
	 */
	private static function cache_visual( string $title, string $status, array $rings, array $facts, string $time, string $scope ): void {
		$rings = array_values(
			array_filter(
				$rings,
				static function ( $r ) {
					return null !== $r[1];
				}
			)
		);
		$facts = array_values(
			array_filter(
				$facts,
				static function ( $r ) {
					return self::reported( $r[1] );
				}
			)
		);
		?>
		<section class="panel wpi-cache-visual"><div class="wpi-cache-visual-head"><div class="wpi-infra-head-copy"><?php self::icon( 'database' ); ?><div><h3><?php self::e( TextCatalog::get( $title ) ); ?></h3><p class="wpi-muted"><?php self::e( TextCatalog::get( $scope ) ); ?></p></div></div><div class="wpi-cache-status"><?php self::pill( $status, self::status_tone( $status ) ); ?><small><?php self::e( $time ); ?></small></div></div>
		<div class="wpi-cache-visual-body
		<?php
		if ( ! $facts ) {
			echo ' no-facts';}
		?>
">
		<div class="wpi-cache-rings">
		<?php
		foreach ( $rings as $r ) {
			self::cache_ring( $r[0], $r[1], $r[2], $r[3] ?? 'orange', $r[4] ?? 'Cache instance' );}
		?>
		<?php
		if ( ! $rings ) :
			?>
<p class="wpi-cache-no-ratios"><?php self::e( __( 'No ratio indicators available. Reported values and diagnostic details are shown below.', 'site-internals' ) ); ?></p><?php endif; ?></div>
		<?php
		if ( $facts ) :
			?>
<div class="wpi-cache-facts">
			<?php
			foreach ( $facts as $f ) {
				self::fact( $f[0], $f[1] );}
			?>
</div><?php endif; ?></div>
		</section>
		<?php
	}

	/**
	 * Split the existing service table into the approved metric groups without losing fields.
	 *
	 * @param string $id Id.
	 * @param string $title Title.
	 * @param string $icon Icon.
	 * @param array  $rows Rows.
	 * @param array  $labels Labels.
	 * @param array  $facts Facts.
	 * @param bool   $open Open.
	 */
	private static function cache_group( string $id, string $title, string $icon, array $rows, array $labels, array $facts, bool $open = false ): void {
		$group = array_values(
			array_filter(
				$rows,
				static function ( $r ) use ( $labels ) {
					return in_array( $r[0], $labels, true );
				}
			)
		);
		if ( $group ) {
			self::detail( $id, $title, $icon, $facts, $group, $open, true );
		}
	}

	/**
	 * Service dashboard.
	 *
	 * @param array  $s S.
	 * @param string $id Id.
	 * @param string $title Title.
	 * @param array  $result Result.
	 */
	private static function service_dashboard( array $s, string $id, string $title, array $result ): void {
		$d      = $result['stats'] ?? array();
		$na     = self::missing( $s );
		$scope  = 'Cache instance';
		$rows   = self::service_rows( $s, $id, $result );
		$memory = self::cache_ratio( $d['memory'] ?? null, $d['limit'] ?? null, false );
		$hit    = isset( $d['hits'], $d['misses'] ) ? self::cache_ratio( $d['hits'], $d['hits'] + $d['misses'] ) : null;
		$expiry = 'redis' === $id ? self::cache_ratio( $d['with_expiry'] ?? null, $d['items'] ?? null ) : null;
		$used   = isset( $d['memory'] ) ? self::bytes( $d['memory'] ) : $na;
		$limit  = isset( $d['limit'] ) ? ( $d['limit'] > 0 ? self::bytes( $d['limit'] ) : __( 'No configured limit', 'site-internals' ) ) : $na;
		$rows[] = array( 'Memory utilization', self::cache_percent( $memory, $na ), 'Reported memory divided by a positive configured limit; not host RAM capacity.', $scope );
		if ( 'redis' === $id ) {
			$rows[] = array( 'Expiry coverage', self::cache_percent( $expiry, $na ), 'Current keys with expiry divided by the reported key count; not an expiration rate.', $scope );
		}
		$values = array_column( $rows, 1, 0 );
		$facts  = array( array( 'Version', $values['Server version'] ), array( 'Round-trip time', $values['Round-trip time'] ), array( 'Connected clients', $values['Connected clients'] ) );
		if ( null === $memory && isset( $d['memory'] ) ) {
			array_unshift( $facts, array( 'Memory used', $used ) );
		}
		if ( 'memcached' === $id ) {
			$facts[] = array( 'Current items', $values['Items'] );
		}
		$hit_sub = isset( $d['hits'], $d['misses'] ) ? self::num( $d['hits'] ) . ' / ' . self::num( $d['hits'] + $d['misses'] ) : __( 'Cumulative hit ratio', 'site-internals' );
		$rings   = array( array( 'Memory utilization', $memory, $used . ' / ' . $limit, 'orange', 'Cache instance' ), array( 'Cache hit ratio', $hit, $hit_sub, 'success', 'Cumulative' ) );
		if ( 'redis' === $id ) {
			$exp_sub = isset( $d['with_expiry'], $d['items'] ) ? self::num( $d['with_expiry'] ) . ' / ' . self::num( $d['items'] ) . ' ' . __( 'keys', 'site-internals' ) : __( 'Current keys with expiry', 'site-internals' );
			$rings[] = array( 'Expiry coverage', $expiry, $exp_sub, 'orange', 'Keyspace' );
		}
		self::cache_visual( $title, self::cache_status( $result ), $rings, $facts, isset( $result['time'] ) ? DateDisplay::format( $result['time'] ) : self::missing( $s ), 'Independent diagnostic connection · Cache instance' );
		$memory_keys     = array( 'Memory used', 'Memory limit', 'Nominal headroom', 'Peak allocated memory', 'Memory fragmentation ratio', 'Memory utilization' );
		$efficiency_keys = array( 'Cache hits', 'Cache misses', 'Hit ratio', 'Evictions', 'Expired keys', 'Reclaimed items' );
		$activity_keys   = array( 'Connected clients', 'Round-trip time', 'Uptime', 'Blocked clients', 'Operations per second', 'Network input', 'Network output', 'Get commands', 'Set commands', 'Bytes received', 'Bytes sent' );
		$item_keys       = array( 'Keys', 'Items', 'Keys with expiry', 'Expiry coverage', 'Total items stored' );
		echo '<div class="wpi-cache-groups-grid">';
		self::cache_group( $id . '-memory', 'Memory', 'cpu', $rows, $memory_keys, array( array( 'Used memory', $used ), array( 'Configured limit', $limit ) ), true );
		self::cache_group( $id . '-efficiency', 'Cache efficiency', 'gauge', $rows, $efficiency_keys, array( array( 'Hit ratio', self::cache_percent( $hit, $na ) ), array( 'Cache hits', $values['Cache hits'] ) ), ! empty( $d ) );
		self::cache_group( $id . '-activity', 'Clients & activity', 'activity', $rows, $activity_keys, array( array( 'Connected clients', $values['Connected clients'] ), array( 'Round-trip time', $values['Round-trip time'] ) ) );
		self::cache_group( $id . '-items', 'redis' === $id ? 'Keyspace' : 'Item activity', 'database', $rows, $item_keys, array( array( 'redis' === $id ? 'Total keys' : 'Current items', $values[ 'redis' === $id ? 'Keys' : 'Items' ] ), array( 'redis' === $id ? 'Keys with expiry' : 'Total stored', $values[ 'redis' === $id ? 'Keys with expiry' : 'Total items stored' ] ) ) );
		echo '</div>';
		$diagnostics = array_values(
			array_filter(
				$rows,
				static function ( $r ) use ( $memory_keys, $efficiency_keys, $activity_keys, $item_keys ) {
					return ! in_array( $r[0], array_merge( $memory_keys, $efficiency_keys, $activity_keys, $item_keys ), true );
				}
			)
		);
		self::detail( $id . '-diagnostics', 'Connection & diagnostics', 'activity', array( array( 'Connection', self::cache_status( $result ) ), array( 'Statistics sections', $values['Statistics sections'] ?? $na ) ), $diagnostics, empty( $d ) && ! empty( $result ) );
	}

	/**
	 * Opcache dashboard.
	 *
	 * @param array $s S.
	 * @param array $cache Cache.
	 */
	private static function opcache_dashboard( array $s, array $cache ): void {
		$d          = $cache['op_details'] ?? array();
		$na         = self::missing( $s );
		$scope      = 'PHP OPcache instance';
		$reported   = ! empty( $cache['op_status_reported'] );
		$status     = $reported ? self::bool( $s, $cache['opcache'] ?? null, 'Runtime enabled', 'Runtime disabled' ) : TextCatalog::get( $s ? 'Runtime status not reported' : 'Not measured' );
		$n          = static function ( string $k ) use ( $d, $na ): string {
			return isset( $d[ $k ] ) ? self::num( $d[ $k ] ) : $na;
		};
		$bytes      = static function ( string $k ) use ( $d, $na ): string {
			return isset( $d[ $k ] ) ? self::bytes( $d[ $k ] ) : $na;
		};
		$flag       = static function ( string $k ) use ( $d, $s ): string {
			return self::bool( $s, $d[ $k ] ?? null, 'Yes', 'No' );
		};
		$occupied   = isset( $d['used'], $d['wasted'] ) ? self::cache_ratio( $d['used'] + $d['wasted'], $d['total'] ?? null ) : null;
		$wasted     = self::cache_ratio( $d['wasted'] ?? null, $d['total'] ?? null );
		$hit        = isset( $d['hits'], $d['misses'] ) ? self::cache_ratio( $d['hits'], $d['hits'] + $d['misses'] ) : null;
		$scripts    = isset( $cache['op_scripts'] ) ? self::num( $cache['op_scripts'] ) : $na;
		$memory     = isset( $d['used'], $d['wasted'] ) ? self::bytes( $d['used'] + $d['wasted'] ) : $na;
		$op_hit_sub = isset( $d['hits'], $d['misses'] ) ? self::num( $d['hits'] ) . ' / ' . self::num( $d['hits'] + $d['misses'] ) : __( 'Cumulative hit ratio', 'site-internals' );
		self::cache_visual(
			'PHP OPcache',
			$status,
			array(
				array( 'Memory occupied', $occupied, $memory . ' / ' . $bytes( 'total' ), 'orange', 'OPcache' ),
				array( 'Wasted memory', $wasted, $bytes( 'wasted' ) . ' / ' . $bytes( 'total' ), 'orange', 'OPcache' ),
				array( 'Cache hit ratio', $hit, $op_hit_sub, 'success', 'Cumulative' ),
			),
			array( array( 'Cached scripts', $scripts ), array( 'Cached keys', $n( 'keys' ) ), array( 'Restart pending', $flag( 'restart_pending' ) ) ),
			$reported && isset( $s['time'] ) ? DateDisplay::format( $s['time'] ) : self::missing( $s ),
			'Native PHP runtime · In-memory OPcache instance'
		);
		echo '<div class="wpi-cache-groups-grid">';
		self::detail(
			'opcache-memory',
			'Memory',
			'cpu',
			array( array( 'Occupied memory', $memory ), array( 'Total capacity', $bytes( 'total' ) ) ),
			array(
				array( 'Used memory', $bytes( 'used' ), 'Reported used memory, excluding wasted bytes.', $scope ),
				array( 'Wasted memory', $bytes( 'wasted' ), 'Reported unusable allocated memory.', $scope ),
				array( 'Free memory', $bytes( 'free' ), 'Reported free shared memory.', $scope ),
				array( 'Total capacity', $bytes( 'total' ), 'Used plus free plus wasted bytes.', $scope ),
				array( 'Memory occupied', self::cache_percent( $occupied, $na ), 'Used and wasted bytes divided by total capacity.', $scope ),
				array( 'Wasted share', self::cache_percent( $wasted, $na ), 'Wasted bytes divided by total capacity.', $scope ),
			),
			true,
			true
		);
		self::detail(
			'opcache-efficiency',
			'Cache efficiency',
			'gauge',
			array( array( 'Hit ratio', self::cache_percent( $hit, $na ) ), array( 'Cache hits', $n( 'hits' ) ) ),
			array(
				array( 'Cache hits', $n( 'hits' ), 'Cumulative reported hits.', $scope ),
				array( 'Cache misses', $n( 'misses' ), 'Cumulative reported misses.', $scope ),
				array( 'Hit ratio', self::cache_percent( $hit, $na ), 'Hits divided by hits plus misses; no requests means unavailable.', $scope ),
			),
			$reported,
			true
		);
		self::detail(
			'opcache-scripts',
			'Script cache',
			'database',
			array( array( 'Cached scripts', $scripts ), array( 'Cached keys', $n( 'keys' ) ) ),
			array(
				array( 'Cached scripts', $scripts, 'Aggregate cached script count; no paths collected.', $scope ),
				array( 'Cached keys', $n( 'keys' ), 'Reported cached key count.', $scope ),
				array( 'Maximum cached keys', $n( 'key_limit' ), 'Reported hash-table capacity; not a script count limit.', $scope ),
				array( 'Cache full', $flag( 'cache_full' ), 'Reported cache-full flag.', $scope ),
			),
			false,
			true
		);
		self::detail(
			'opcache-restarts',
			'Restart status',
			'activity',
			array( array( 'Pending', $flag( 'restart_pending' ) ), array( 'In progress', $flag( 'restart_in_progress' ) ) ),
			array(
				array( 'Restart pending', $flag( 'restart_pending' ), 'Reported pending restart.', $scope ),
				array( 'Restart in progress', $flag( 'restart_in_progress' ), 'Reported restart in progress.', $scope ),
				array( 'Out-of-memory restarts', $n( 'oom_restarts' ), 'Cumulative reported restart count.', $scope ),
				array( 'Hash restarts', $n( 'hash_restarts' ), 'Cumulative reported hash restarts.', $scope ),
				array( 'Manual restarts', $n( 'manual_restarts' ), 'Cumulative reported manual restarts.', $scope ),
			),
			false,
			true
		);
		echo '</div>';
		self::detail(
			'opcache-diagnostics',
			'Runtime & diagnostics',
			'info',
			array( array( 'Runtime', $status ) ),
			array(
				array( 'Runtime status', $status, 'Native status availability; configuration alone does not establish a working cache.', 'PHP runtime', ! empty( $s ) ),
				array( 'Configured / reported enable state', self::bool( $s, $cache['opcache'] ?? null ), 'Native configuration or runtime flag.', 'PHP runtime' ),
				array( 'JIT enabled', $flag( 'jit_enabled' ), 'Only reported when native status supplies a JIT flag.', 'PHP runtime' ),
				array( 'JIT active', $flag( 'jit_on' ), 'Runtime JIT state when reported.', 'PHP runtime' ),
				array( 'Sample time', $reported && isset( $s['time'] ) ? DateDisplay::format( $s['time'] ) : self::missing( $s ), 'Detailed snapshot timestamp.', 'Diagnostic sample' ),
			)
		);
	}

	/**
	 * Cache workspace.
	 *
	 * @param array $s S.
	 * @param array $cache Cache.
	 * @param array $redis Redis.
	 * @param array $memcached Memcached.
	 */
	private static function cache_workspace( array $s, array $cache, array $redis, array $memcached ): void {
		$services = array(
			'redis'     => array( 'Redis / Valkey', self::cache_status( $redis ), __( 'External service', 'site-internals' ) ),
			'memcached' => array( 'Memcached', self::cache_status( $memcached ), __( 'External service', 'site-internals' ) ),
			'opcache'   => array( 'OPcache', ! empty( $cache['op_status_reported'] ) ? self::bool( $s, $cache['opcache'] ?? null, 'Runtime enabled', 'Runtime disabled' ) : TextCatalog::get( $s ? 'Runtime status not reported' : 'Not measured' ), __( 'Native PHP runtime', 'site-internals' ) ),
		);
		?>
		<fieldset class="wpi-cache-workspace"><legend class="wpi-infra-sr"><?php self::e( __( 'Choose a cache service', 'site-internals' ) ); ?></legend>
		<?php
		foreach ( $services as $key => $service ) :
			?>
<input class="wpi-cache-choice" type="radio" name="wpi_cache_service" id="wpi-cache-select-<?php self::e( $key ); ?>" value="<?php self::e( $key ); ?>" aria-controls="wpi-cache-pane-<?php self::e( $key ); ?>"
			<?php
			if ( 'redis' === $key ) {
				echo ' checked';}
			?>
><?php endforeach; ?>
		<div class="wpi-cache-switch">
		<?php
		foreach ( $services as $key => $service ) :
			?>
<label for="wpi-cache-select-<?php self::e( $key ); ?>"><span class="wpi-cache-switch-copy"><strong><?php self::e( TextCatalog::get( $service[0] ) ); ?></strong><small><?php self::e( $service[2] ); ?></small></span><?php self::pill( $service[1], self::status_tone( $service[1] ) ); ?></label><?php endforeach; ?></div>
		<div class="wpi-cache-panes">
		<section class="wpi-cache-pane" id="wpi-cache-pane-redis" aria-label="Redis / Valkey"><?php self::service_dashboard( $s, 'redis', 'Redis / Valkey', $redis ); ?></section>
		<section class="wpi-cache-pane" id="wpi-cache-pane-memcached" aria-label="Memcached"><?php self::service_dashboard( $s, 'memcached', 'Memcached', $memcached ); ?></section>
		<section class="wpi-cache-pane" id="wpi-cache-pane-opcache" aria-label="OPcache"><?php self::opcache_dashboard( $s, $cache ); ?></section>
		</div></fieldset>
		<?php
	}

	/**
	 * Pane.
	 *
	 * @param string $id Id.
	 * @param array  $s S.
	 */
	private static function pane( string $id, array $s ): void {
		$na                = self::missing( $s );
		$cpu               = self::cpu( $s );
		$mem               = self::mem( $s );
		$disk              = $s['disk'] ?? null;
		$swap              = $s['swap'] ?? null;
		$cg_cpu            = $s['cg_cpu'] ?? null;
		$cg_mem            = $s['cg_memory'] ?? null;
		$pids              = $s['cg_processes'] ?? null;
		$cache             = $s['cache'] ?? array();
		$redis_service     = $cache['services']['redis'] ?? array();
		$memcached_service = $cache['services']['memcached'] ?? array();
		$scope             = $s ? __( 'See individual readings', 'site-internals' ) : $na;
		$cpu_txt           = self::metric( $s, $cpu, 'cpu' );
		$mem_txt           = self::metric( $s, $mem );
		$disk_txt          = self::metric( $s, $disk );
		$swap_txt          = self::metric( $s, $swap );
		$allocation_scope  = isset( $cg_cpu['limit'] ) ? 'Current cgroup' : 'Visible OS';
		$allocation_label  = isset( $cg_cpu['limit'] ) ? 'Local CPU quota' : 'Visible logical CPUs';
		$allocation        = isset( $cg_cpu['limit'] ) ? self::num( $cg_cpu['limit'], 2 ) . ' ' . __( 'cores (cgroup quota)', 'site-internals' ) : ( isset( $s['cores'] ) ? sprintf(
			/* translators: %s: visible logical CPU count. */
			_n( '%s visible logical CPU', '%s visible logical CPUs', (int) $s['cores'], 'site-internals' ),
			self::num( $s['cores'] )
		) : $na );
		$load    = isset( $s['load'] ) ? implode(
			' / ',
			array_map(
				static function ( $x ) {
					return self::num( $x, 2 );
				},
				$s['load']
			)
		) : $na;
		$php     = self::text( $s, $s['php_limit'] ?? null );
		$ext     = self::bool( $s, $cache['external'] ?? null, 'In use', 'Not in use' );
		$op      = self::bool( $s, $cache['opcache'] ?? null );
		$backend = $na;
		if ( $s ) {
			$backend = __( 'Not verified', 'site-internals' ); }
		$io          = isset( $s['io'][0] ) ? self::bytes( $s['io'][0] ) . '/s' : $na;
		$iops        = isset( $s['io'][1] ) ? self::num( $s['io'][1], 1 ) . ' /s' : $na;
		$rx          = isset( $s['network'][0] ) ? self::bytes( $s['network'][0] ) . '/s' : $na;
		$tx          = isset( $s['network'][1] ) ? self::bytes( $s['network'][1] ) . '/s' : $na;
		$integration = ! empty( $cache['integration'] ) ? implode( ', ', $cache['integration'] ) : $na;
		$platform    = $s ? self::text( $s, $s['os'] ?? null ) . ( ! empty( $s['cg_visible'] ) ? ' / ' . __( 'cgroup v2 visible', 'site-internals' ) : '' ) : $na;
		$account     = in_array( $id, array( 'overview', 'storage' ), true ) ? InfrastructureDiscovery::quotas() : array();
		$space       = $account['disk'] ?? null;
		$inodes      = $account['inodes'] ?? null;
		$source      = __( 'Not collected', 'site-internals' );
		if ( $space && $inodes ) {
			$source  = 'cpanel' === $account['source'] ? __( 'cPanel cache · provisional', 'site-internals' ) : __( 'Linux · host reported', 'site-internals' );
			$source .= ' · ' . gmdate( 'Y-m-d H:i:s', $account['time'] ) . ' UTC';
		} elseif ( 'conflict' === ( $account['reason'] ?? '' ) ) {
			$source = __( 'Conflicting limits · rescan', 'site-internals' );
		} elseif ( 'stale' === ( $account['reason'] ?? '' ) ) {
			$source = __( 'Expired source · check host', 'site-internals' );
		} elseif ( $account ) {
			$source = __( 'No consistent account source', 'site-internals' );
		}
		$gauges = array( array( 'CPU', $cpu, 'cpu', self::COMPUTE_SCOPE ), array( 'Memory', $mem, 'bytes', self::COMPUTE_SCOPE ), array( 'Filesystem capacity', $disk, 'bytes', 'WordPress filesystem', 'Used & reserved / total bytes' ), array( 'Account inodes', $inodes, 'count', 'Hosting account', $source ) );
		switch ( $id ) {
			case 'overview':
				self::head( $id, 'Hosting account quotas', $source );
				self::gauges( $s, 'Resource utilization', 'Live compute gauges · other values from detailed snapshot', $gauges, true );
				?>
			<div class="wpi-infra-split" id="wpi-infra-overview-context">
				<?php
				self::list_panel( 'Hosting environment', 'Visible runtime', array( array( 'Platform', $platform, 'OS visible to PHP', 'mono' ), array( $allocation_label, $allocation, $allocation_scope ), array( 'PHP memory limit', $php, 'Per PHP request', 'mono' ), array( 'System load', $load, 'Visible OS · 1 / 5 / 15 min', 'mono' ) ), 'Native environment readings do not establish the hosting type or purchased plan.' );
				self::list_panel( 'Caching infrastructure', 'Existing services only', array( array( 'WordPress object cache', $ext, '', 'pill' ), array( 'Redis / Valkey', self::cache_status( $redis_service ), '', 'pill' ), array( 'Memcached', self::cache_status( $memcached_service ), '', 'pill' ), array( 'OPcache', $op, 'PHP configuration / runtime', 'pill' ) ), 'A loaded client does not prove that the cache server is connected.' );
				?>
			</div>
				<?php
				self::detail(
					'other',
					'Other resource indicators',
					'gauge',
					array( array( 'Swap', $swap_txt ), array( 'Entry processes', $na ) ),
					array(
						array( 'Swap usage', $swap_txt, 'Separate from physical memory.', 'Visible OS' ),
						array( 'Entry processes', $na, 'Requires a permitted provider-reported account limit.', 'Hosting account' ),
						array( 'Disk I/O', $io, 'Short interval delta of reported cgroup device counters. Stacked devices may overlap.', 'Current cgroup' ),
						array( 'IOPS', $iops, 'Operations per second; not a provider limit.', 'Current cgroup' ),
					)
				);
				self::foot( 'Read-only. No shell access. Native readings may refer to a host, VM or container; the hosting-account allocation is not verified.' );
				break;
			case 'system':
				self::head( $id, 'Scope', $scope );
				self::gauges( $s, 'Compute resources', 'Live compute gauges · load average from detailed snapshot', array( $gauges[0], $gauges[1], array( 'Swap', $swap, 'bytes', 'Visible OS' ), array( 'Load average', null, '__load__', 'Visible OS' ) ) );
				$up = isset( $s['uptime'] ) ? self::num( $s['uptime'] / 3600, 1 ) . ' ' . __( 'hours', 'site-internals' ) : $na;
				self::detail(
					'processor',
					'Processor and load',
					'cpu',
					array( array( 'Allocation', $allocation ), array( 'Load average', $load ) ),
					array(
						array( 'CPU utilization', $cpu_txt, 'Two short counter samples; not a load average.', self::scope( $cpu, self::COMPUTE_SCOPE ) ),
						array( 'CPU allocation', $allocation, 'Visible logical CPU count or local cgroup quota, not an account plan.', $allocation_scope ),
						array( 'Load average', $load, 'System workload averages over 1, 5 and 15 minutes.', 'Visible OS' ),
						array( 'Uptime', $up, 'Kernel-reported elapsed time, not website uptime.', 'Visible OS' ),
					),
					true
				);
				self::detail(
					'memory',
					'Memory and PHP',
					'activity',
					array( array( 'Memory', $mem_txt ), array( 'PHP limit', $php ) ),
					array(
						array( 'Memory reading', $mem_txt, 'Visible OS total minus available memory, or current cgroup usage and local limit; not an account memory allowance.', self::scope( $mem, self::COMPUTE_SCOPE ) ),
						array( 'Swap', $swap_txt, 'Zero total means not configured, not an unknown measurement.', 'Visible OS' ),
						array( 'PHP memory limit', $php, 'Maximum configured memory per request; -1 means no PHP limit.', 'PHP runtime' ),
						array( 'PHP peak memory', isset( $s['php_peak'] ) ? self::bytes( $s['php_peak'] ) : $na, 'Peak allocator usage observed during this request, not the site total.', 'WordPress request' ),
					)
				);
				break;
			case 'storage':
				self::head( $id, 'Account storage quotas', $source );
				?>
			<div class="wpi-infra-split">
				<?php
				$notes = array();
				foreach ( array( 'disk', 'inodes' ) as $key ) {
					$reading       = $account[ $key ] ?? null;
					$notes[ $key ] = $source;
					if ( ! $reading ) {
						continue;
					}
					$format        = 'disk' === $key ? 'bytes' : 'num';
					$notes[ $key ] = self::$format( $reading['free'] ) . ' ' . __( 'remaining to reported limit', 'site-internals' );
					if ( ! empty( $reading['soft'] ) ) {
						$notes[ $key ] .= ' · ' . __( 'Soft limit', 'site-internals' ) . ' ' . self::$format( $reading['soft'] );
						if ( $reading['used'] >= $reading['soft'] ) {
							$notes[ $key ] .= ' · ' . __( 'Check grace period with host', 'site-internals' );
							if ( $reading['grace_until'] ) {
								$notes[ $key ] .= ' · ' . gmdate( 'Y-m-d H:i', $reading['grace_until'] ) . ' UTC';
							}
						}
					}
				}
				$storage = array( $gauges[2] );
				if ( $space && $inodes ) {
					$storage[] = array( 'Account disk', $space, 'bytes', 'Hosting account', $source );
					$storage[] = $gauges[3];
				}
				self::gauges( $s, 'Storage capacity', 'Separate filesystem and account scopes', $storage );
				self::list_panel(
					'Capacity sources',
					'Native filesystem readings',
					array(
						array( 'Filesystem capacity', isset( $disk['limit'] ) ? self::bytes( $disk['limit'] ) : $na, 'Mounted filesystem', 'mono' ),
						array( 'Available bytes', isset( $disk['limit'], $disk['used'] ) ? self::bytes( $disk['limit'] - $disk['used'] ) : $na, 'Reported available to PHP', 'mono' ),
						array( 'Unavailable capacity', isset( $disk['used'] ) ? self::bytes( $disk['used'] ) : $na, 'Capacity minus available bytes; may include reservations', 'mono' ),
						array( 'Account disk quota', self::metric( $s, $space, 'bytes' ), $notes['disk'], 'mono' ),
						array( 'Account inode quota', self::metric( $s, $inodes, 'count' ), $notes['inodes'], 'mono' ),
						array( 'Filesystem inode count', $na, 'Mounted filesystem · not collected', 'muted_pill' ),
					),
					'Filesystem capacity is not the storage allowance in your hosting plan.'
				);
				?>
			</div>
				<?php
				$survey     = $s['survey'] ?? null;
				$labels     = array(
					'uploads'       => 'Media uploads',
					'backups'       => 'Recognized backups (Updraft)',
					'plugins'       => 'Plugins',
					'cache'         => 'File caches',
					'themes'        => 'Themes',
					'logs'          => 'Recognized debug log',
					'core_admin'    => 'WordPress admin files',
					'core_includes' => 'WordPress includes',
				);
				$root_paths = array( 'wp-content/uploads', 'wp-content/updraft', 'wp-content/plugins', 'wp-content/cache', 'wp-content/themes', 'wp-content/debug.log', 'wp-admin', 'wp-includes' );
				?>
			<section class="panel wpi-infra-list" id="wpi-infra-storage-survey" data-survey-time="<?php self::e( $survey ? ( $s['time'] ?? '' ) : '' ); ?>"><div class="wpi-infra-section-head wpi-infra-survey-head"><div><h3><?php self::e( __( 'WordPress storage breakdown', 'site-internals' ) ); ?></h3><p><?php self::e( $survey ? __( 'Last manual survey:', 'site-internals' ) . ' ' . DateDisplay::format( $s['time'] ?? null ) : __( 'Bounded inventory · separate from host quota', 'site-internals' ) ); ?></p></div>
				<?php
				if ( $s ) :
					?>
<button type="submit" class="wpi-infra-secondary wpi-infra-measure-btn<?php echo $survey ? '' : ' is-accent'; ?>" form="wpi-infra-refresh" name="wpi_infra_action" value="storage"><?php self::e( $survey ? __( 'Re-measure storage', 'site-internals' ) : __( 'Measure storage', 'site-internals' ) ); ?></button><?php endif; ?></div>
				<?php
				if ( $survey && ! empty( $survey['categories'] ) ) :
					$max = 1;
					foreach ( $survey['categories'] as $r ) {
						$max = max( $max, $r['bytes'] );
					}
					foreach ( $labels as $key => $name ) :
						$r     = $survey['categories'][ $key ] ?? null;
						$valid = $r && 'not_measured' !== $r['state'];
						$v     = $valid ? $r['bytes'] : 0;
						?>
						<div class="wpi-infra-bar-row"><div><span><?php self::e( TextCatalog::get( $name ) ); ?></span><strong><?php self::e( $valid ? self::bytes( $v ) . ( 'partial' === $r['state'] ? ' · ' . __( 'Partial', 'site-internals' ) : '' ) : $na ); ?></strong></div><svg viewBox="0 0 1000 8" preserveAspectRatio="none" aria-hidden="true"><rect width="1000" height="8" class="wpi-infra-bar-track"/>
						<?php
						if ( $valid && $v > 0 ) :
							?>
<rect width="<?php self::e( number_format( 1000 * $v / $max, 2, '.', '' ) ); ?>" height="8" class="wpi-infra-bar-fill"/><?php endif; ?></svg></div>
					<?php endforeach; ?><p class="wpi-infra-note">
					<?php
					self::e(
						sprintf(
						/* translators: %1$s: formatted number of regular files; %2$s: formatted number of examined entries. */
							__( '%1$s regular files observed; %2$s entries examined.', 'site-internals' ),
							self::num( $survey['files'] ),
							self::num( $survey['entries'] )
						)
					);
					?>
						<?php self::e( TextCatalog::get( $survey['partial'] ? 'Partial survey. Additional files may exist.' : 'Only the listed readable roots are included.' ) ); ?></p>
					<?php
					else :

						echo '<div class="wpi-infra-empty"><div>';
						self::e( TextCatalog::get( $survey && ! empty( $survey['restricted'] ) ? 'Shared multisite directories are excluded.' : 'No storage survey collected. Measure selected WordPress directories on demand.' ) );
						echo '</div>';
						if ( empty( $survey['restricted'] ) ) :
							echo '<div class="wpi-infra-dir-chips">';
							foreach ( $root_paths as $rp ) {
								self::pill( str_replace( 'wp-content/', ( '' !== ContentLayout::name() ? ContentLayout::name() : 'wp-content' ) . '/', $rp ), 'muted', true ); }
							echo '</div>';
endif;
						echo '</div>';
endif;
					?>
				<p class="wpi-infra-note"><?php self::e( __( 'Logical file sizes only, not allocated disk blocks. No symlink traversal, file contents, or account-wide inode claims. Database storage is available separately in Database diagnostics. The survey is not repeated by live refresh.', 'site-internals' ) ); ?></p>
			</section>
				<?php
				self::detail(
					'inode',
					'Inode usage and limits',
					'disk',
					array( array( 'Used / limit', self::metric( $s, $inodes, 'count' ) ), array( 'Source', $source ) ),
					array(
						array( 'Account inode utilization', $inodes ? self::num( $inodes['percent'], 2 ) . '%' : $na, $source, 'Hosting account' ),
						array( 'Account inode limit', $inodes ? self::num( $inodes['limit'] ) : $na, $source, 'Hosting account' ),
						array( 'Filesystem inode utilization', $na, 'Not collected; filesystem inode counters would be separate from account inode limits.', 'Mounted filesystem' ),
						array( 'WordPress file inventory', $survey && empty( $survey['restricted'] ) ? self::num( $survey['files'] ) . ' ' . __( 'files observed', 'site-internals' ) : $na, 'Last manual survey; a bounded file count is not an authoritative inode quota.', 'WordPress installation' ),
					)
				);
				break;
			case 'limits':
				if ( 'Linux' !== PHP_OS_FAMILY && empty( $s['cg_visible'] ) ) {
					self::head( $id, 'Account resource limits', __( 'Not collected', 'site-internals' ) );
					self::list_panel(
						__( 'Runtime visibility', 'site-internals' ),
						__( 'Linux cgroup counters are not applicable here. PHP limits do not establish hosting account quotas.', 'site-internals' ),
						array(
							array( __( 'PHP handler', 'site-internals' ), PHP_SAPI ),
							array( __( 'PHP process architecture', 'site-internals' ), sprintf( '%d-bit', PHP_INT_SIZE * 8 ) ),
							array( __( 'Logical CPUs', 'site-internals' ), isset( $s['cores'] ) ? self::num( $s['cores'] ) : $na ),
							array( __( 'PHP memory limit', 'site-internals' ), function_exists( 'ini_get' ) ? (string) ini_get( 'memory_limit' ) : $na ),
						)
					);
					break;
				}
				self::head( $id, 'Account resource limits', __( 'Not collected', 'site-internals' ) );
				self::kpi_strip(
					array(
						array( __( 'Logical CPUs', 'site-internals' ), isset( $s['cores'] ) ? self::num( $s['cores'] ) : $na, __( 'Visible OS (not quota)', 'site-internals' ), false, ! isset( $s['cores'] ) ),
						array( __( 'Cgroup memory', 'site-internals' ), self::metric( $s, $cg_mem ), __( 'Current cgroup reading', 'site-internals' ), false, ! isset( $cg_mem['used'] ) ),
						array( __( 'Cgroup tasks', 'site-internals' ), self::metric( $s, $pids, 'count' ), __( 'PIDs controller count', 'site-internals' ), false, ! isset( $pids['used'] ) ),
						array( __( 'Throttled periods', 'site-internals' ), isset( $s['throttles'] ) ? self::num( $s['throttles'] ) : $na, __( 'Cumulative cgroup counter', 'site-internals' ), false, ! isset( $s['throttles'] ) ),
					)
				);
				self::detail(
					'limits-cpu',
					'Native CPU and memory',
					'cpu',
					array( array( $allocation_label, $allocation ), array( self::scope( $mem, self::COMPUTE_SCOPE ) . ' memory', $mem_txt ) ),
					array(
						array( 'Logical CPUs', isset( $s['cores'] ) ? self::num( $s['cores'] ) : $na, 'Logical processors visible to the runtime; not an account quota.', 'Visible OS' ),
						array( 'Physical memory', self::metric( $s, $s['memory'] ?? null ), 'Used versus total visible RAM.', 'Visible OS' ),
						array( 'Local CPU quota', isset( $cg_cpu['limit'] ) ? self::num( $cg_cpu['limit'], 2 ) . ' ' . __( 'cores', 'site-internals' ) : $na, __( 'Smallest known CPU quota in the visible cgroup hierarchy. Limits outside the visible namespace are not known.', 'site-internals' ) . ' ' . ( $cg_cpu['source'] ?? '' ), 'Current cgroup' ),
						array( 'Cgroup memory', self::metric( $s, $cg_mem ), __( 'Usage and limit from the same visible cgroup level; the least known memory headroom is selected.', 'site-internals' ) . ' ' . ( $cg_mem['source'] ?? '' ), 'Current cgroup' ),
						array( 'Throttled periods', isset( $s['throttles'] ) ? self::num( $s['throttles'] ) : $na, __( 'Cumulative counter at the selected CPU quota level, not a fault count for the last day.', 'site-internals' ) . ' ' . ( $cg_cpu['source'] ?? '' ), 'Current cgroup' ),
					),
					true
				);
				self::detail(
					'limits-process',
					'Concurrent processes',
					'activity',
					array( array( 'Entry processes', $na ), array( 'Tasks', self::metric( $s, $pids, 'count' ) ) ),
					array(
						array( 'Entry processes', $na, 'Concurrent entries reported by the hosting provider.', 'Hosting account' ),
						array( 'Cgroup tasks', self::metric( $s, $pids, 'count' ), __( 'PIDs controller counts tasks, not necessarily distinct processes; the least known task headroom is selected.', 'site-internals' ) . ' ' . ( $pids['source'] ?? '' ), 'Current cgroup' ),
					)
				);
				self::detail(
					'limits-io',
					'Storage throughput',
					'disk',
					array( array( 'Disk I/O', $io ), array( 'IOPS', $iops ) ),
					array(
						array( 'Disk I/O', $io, 'Short interval cgroup counter delta; stacked devices may overlap.', 'Current cgroup' ),
						array( 'IOPS', $iops, 'Observed operations per second, not provider allocation.', 'Current cgroup' ),
						array( 'Account I/O limits', $na, 'Provider-reported limit requires an authorized source.', 'Hosting account' ),
					)
				);
				self::detail(
					'limits-faults',
					'Resource-limit faults',
					'alert',
					array( array( 'Period', $na ), array( 'Faults', $na ) ),
					array(
						array( 'Account faults', $na, 'No provider fault history collected.', 'Hosting account' ),
					)
				);
				self::foot( 'Only visible native limits and counters are shown. Provider account CPU, memory, process and throughput allowances and fault history are not collected.' );
				break;
			case 'cache':
				self::head( $id, 'Read-only service monitoring', __( 'Configured services', 'site-internals' ) );
				self::cache_workspace( $s, $cache, $redis_service, $memcached_service );
				echo '<div class="wpi-cache-groups-grid">';
				self::detail(
					'object-cache',
					'WordPress object cache',
					'database',
					array( array( 'External cache', $ext ), array( 'Connection', $backend ) ),
					array(
						array( 'External object cache', $ext, 'WordPress reports an external cache integration, not connectivity.', 'WordPress' ),
						array( 'Object-cache drop-in', self::bool( $s, $cache['dropin'] ?? null, 'Present', 'Not present' ), 'Presence does not prove a running service.', 'WordPress' ),
						array( 'PhpRedis extension', self::bool( $s, $cache['redis'] ?? null, 'Loaded', 'Not loaded' ), 'Client availability does not establish server availability.', 'PHP runtime' ),
						array( 'Predis class', self::bool( $s, $cache['predis'] ?? null, 'Loaded', 'Not loaded' ), 'A loaded client class is evidence of client availability only.', 'PHP runtime' ),
						array( 'Recognized active integrations', $integration, 'Known active plugin identities are clues, not a verified cache backend.', 'WordPress' ),
						array( 'Service connection', $backend, 'The service cards verify independent authorized connections; they do not prove which backend WordPress uses.', 'Configured service' ),
					),
					false,
					true
				);
				self::detail(
					'other-cache',
					'Other cache technologies',
					'database',
					array( array( 'Memcached', self::bool( $s, $cache['memcached'] ?? null, 'Client loaded', 'Client not loaded' ) ), array( 'APCu', self::bool( $s, $cache['apcu'] ?? null, 'Loaded', 'Not loaded' ) ) ),
					array(
						array( 'Memcached extension', self::bool( $s, $cache['memcached'] ?? null, 'Loaded', 'Not loaded' ), 'Client extension only; see independent service card.', 'PHP runtime' ),
						array( 'Memcache extension', self::bool( $s, $cache['memcache'] ?? null, 'Loaded', 'Not loaded' ), 'No server connection verified.', 'PHP runtime' ),
						array( 'APCu memory', self::metric( $s, $cache['apcu_memory'] ?? null ), 'Only permitted shared-memory statistics, no cache keys.', 'APCu instance' ),
						array( 'APCu entries', isset( $cache['apcu_entries'] ) ? self::num( $cache['apcu_entries'] ) : $na, 'Reported count, not site-specific.', 'APCu instance' ),
						array( 'Page cache', $backend, 'Integration and externally observed cache behavior require separate evidence.', 'Website' ),
					),
					false,
					true
				);
				echo '</div>';
				?>
			<p class="wpi-infra-foot"><a href="<?php echo esc_url( admin_url( 'admin.php?page=wp-internals&wpi_view=settings&wpi_settings_category=integrations' ) ); ?>"><?php self::e( __( 'Configure connections in Settings → Integrations', 'site-internals' ) ); ?></a></p>
				<?php
				self::foot( 'Service statistics refresh with detailed snapshots, not compute-only live samples. A successful Settings test does not enable monitoring; use Save integrations and Refresh information.', 'info' );
				self::foot( 'Instance statistics may include other workloads. No caching engine, cache flushing, service configuration or installation.', 'shield' );
				break;
			case 'network':
				self::head( $id, 'Scope', $scope );
				self::kpi_strip(
					array(
						array( __( 'Web server', 'site-internals' ), self::text( $s, $s['web'] ?? null ), __( 'Reported for this request', 'site-internals' ), true, empty( $s['web'] ) ),
						array( __( 'PHP version', 'site-internals' ), self::text( $s, $s['php'] ?? null ), __( 'Current PHP runtime', 'site-internals' ), true, empty( $s['php'] ) ),
						array( __( 'PHP handler', 'site-internals' ), self::text( $s, $s['sapi'] ?? null ), __( 'Server API reported by PHP', 'site-internals' ), true, empty( $s['sapi'] ) ),
						array( __( 'Platform', 'site-internals' ), $platform, __( 'Visible OS & container', 'site-internals' ), true, empty( $s ) ),
					)
				);
				echo '<div class="wpi-cache-groups-grid">';
				self::detail(
					'network',
					'Network counters',
					'network',
					array( array( 'Receive', $rx ), array( 'Send', $tx ) ),
					array(
						array( 'Network receive rate', $rx, 'Short interval aggregate of visible non-loopback interfaces; virtual interfaces may overlap.', 'Visible network namespace' ),
						array( 'Network send rate', $tx, 'Not website-specific; no interface identities retained.', 'Visible network namespace' ),
						array( 'Account bandwidth quota', $na, 'Requires a permitted account-level source.', 'Hosting account' ),
					),
					true,
					true
				);
				self::detail(
					'services',
					'Service visibility',
					'shield',
					array( array( 'Database', $s ? __( 'WordPress running', 'site-internals' ) : $na ), array( 'Cache', $backend ) ),
					array(
						array( 'Database', $s ? __( 'WordPress running', 'site-internals' ) : $na, 'No extra database connectivity test in this module.', 'WordPress' ),
						array( 'Object cache', $backend, 'No arbitrary network probing.', 'Configured service' ),
						array( 'Other services', $backend, 'No broad port scanning.', 'Host' ),
					),
					true,
					true
				);
				echo '</div>';
				self::detail(
					'runtime',
					'Web server and runtime',
					'server',
					array( array( 'Platform', $platform ), array( 'PHP', self::text( $s, $s['php'] ?? null ) ) ),
					array(
						array( 'Web server', self::text( $s, $s['web'] ?? null ), 'Software reported for this request.', 'Web runtime' ),
						array( 'PHP version', self::text( $s, $s['php'] ?? null ), 'Current PHP runtime.', 'PHP' ),
						array( 'PHP handler', self::text( $s, $s['sapi'] ?? null ), 'Server API reported by PHP.', 'PHP' ),
						array( 'Hosting environment', $platform, 'Visible OS and optional cgroup, not inferred hosting plan.', 'Host / container' ),
					),
					false
				);
				break;
			case 'history':
				self::head( $id, 'Monitoring', __( 'Session only', 'site-internals' ) );
				?>
			<section class="panel wpi-infra-list"><div class="wpi-infra-section-head"><h3><?php self::e( __( 'Resource trend', 'site-internals' ) ); ?></h3><p id="wpi-infra-history-count"><?php self::e( __( 'No saved history', 'site-internals' ) ); ?></p></div>
			<div id="wpi-infra-history"><div class="wpi-infra-empty"><?php self::e( __( 'Enable live view to see a short trend from actual readings. No history is stored on the server.', 'site-internals' ) ); ?></div></div>
			<p class="wpi-infra-note">
				<?php
				self::e(
					sprintf(
					/* translators: %d: configured number of session-only chart samples. */
						__( 'Up to %d samples in this browser page only. Different scopes are not combined. Missing readings remain gaps. Reloading or leaving the page clears the trend.', 'site-internals' ),
						self::$trend_samples
					)
				);
				?>
				</p></section>
				<section class="panel wpi-infra-list"><div class="wpi-infra-section-head"><h3><?php self::e( TextCatalog::get( 'Monitoring policy' ) ); ?></h3><?php self::pill( TextCatalog::get( 'Read-only' ), 'muted' ); ?></div>
				<div class="wpi-infra-policy-grid">
					<div class="wpi-infra-policy-card"><span><?php self::e( TextCatalog::get( 'Default mode' ) ); ?></span><strong><?php self::e( __( 'Live view enabled by default', 'site-internals' ) ); ?></strong></div>
					<div class="wpi-infra-policy-card"><span><?php self::e( TextCatalog::get( 'Live sampling' ) ); ?></span><strong><?php self::e( __( 'Personal duration · visible dashboard only', 'site-internals' ) ); ?></strong></div>
					<div class="wpi-infra-policy-card"><span><?php self::e( TextCatalog::get( 'Historical collection' ) ); ?></span><strong><?php self::e( __( 'No server persistence', 'site-internals' ) ); ?></strong></div>
					<div class="wpi-infra-policy-card"><span><?php self::e( TextCatalog::get( 'Unavailable readings' ) ); ?></span><strong><?php self::e( __( 'Gaps, not zero', 'site-internals' ) ); ?></strong></div>
				<?php
				echo "\t<div class=\"wpi-infra-policy-card\"><span>";
				self::e( TextCatalog::get( 'Retention' ) );
				echo '</span><strong>';
					self::e(
						sprintf(
						/* translators: %d: configured number of session-only chart samples. */
							__( '%d browser-page samples', 'site-internals' ),
							self::$trend_samples
						)
					);

				echo "</strong></div>\n";
				?>
				</div></section>
				<?php
				break;
		}
	}

	/**
	 * Render.
	 */
	public static function render(): void {
		$allowed  = Collector::permitted();
		$data     = array();
		$action   = RequestInput::post( 'wpi_infra_action', '' );
		$selected = RequestInput::post( 'wpi_infra_section', 'overview' );
		if ( ! is_string( $selected ) || ! isset( self::SECTIONS[ $selected ] ) ) {
			$selected = 'overview';
		}
		if ( $allowed && ( RequestInput::server( 'REQUEST_METHOD', '' ) ) === 'POST' && in_array( $action, array( 'refresh', 'storage' ), true ) ) {
			if ( ! RequestInput::check_post_nonce( 'wpi_infra_snapshot', 'wpi_infra_nonce' ) ) {
				return;
			}
			try {
				$data = Collector::collect( 'storage' === $action );
			} catch ( \Throwable $error ) {
				$data = array(); }
			if ( 'storage' === $action ) {
				$selected = 'storage';
			}
		}
		self::workspace( $data, $selected, $allowed, $allowed ? MonitoringPreferences::read() : MonitoringPreferences::defaults() );
	}

	/**
	 * Compact live micro-badges for each of the 7 sidebar categories.
	 *
	 * @param array $data Snapshot data.
	 * @return array
	 */
	private static function sidebar_badges( array $data ): array {
		$cpu         = self::cpu( $data );
		$mem         = self::mem( $data );
		$disk        = $data['disk'] ?? null;
		$pids        = $data['cg_processes'] ?? null;
		$cache       = $data['cache'] ?? array();
		$redis       = $cache['services']['redis'] ?? array();
		$memcached   = $cache['services']['memcached'] ?? array();
		$cache_label = '';
		$cache_tone  = 'muted';
		if ( $data ) {
			$r_status = self::cache_status( $redis );
			$m_status = self::cache_status( $memcached );
			if ( __( 'Connected', 'site-internals' ) === $r_status || __( 'Connected', 'site-internals' ) === $m_status ) {
				$cache_label = __( 'Connected', 'site-internals' );
				$cache_tone  = 'success';
			} elseif ( ! empty( $cache['op_status_reported'] ) && ! empty( $cache['opcache'] ) ) {
				$cache_label = __( 'OPcache', 'site-internals' );
				$cache_tone  = 'success';
			} else {
				$cache_label = __( 'Review', 'site-internals' );
			}
		}
		$web           = isset( $data['web'] ) && is_string( $data['web'] ) ? strtolower( strtok( $data['web'], ' /' ) ) : '';
		$php           = isset( $data['php'] ) && is_string( $data['php'] ) ? implode( '.', array_slice( explode( '.', $data['php'] ), 0, 2 ) ) : '';
		$network_badge = $web && $php ? $web . ' · ' . $php : ( $php ? 'PHP ' . $php : '' );
		$cpu_pct       = isset( $cpu['percent'] ) && is_numeric( $cpu['percent'] ) ? (float) $cpu['percent'] : null;
		$mem_pct       = isset( $mem['percent'] ) && is_numeric( $mem['percent'] ) ? (float) $mem['percent'] : null;
		$disk_pct      = isset( $disk['percent'] ) && is_numeric( $disk['percent'] ) ? (float) $disk['percent'] : null;
		$limits_badge  = isset( $pids['used'] ) ? self::num( $pids['used'] ) . ' ' . __( 'tasks', 'site-internals' ) : ( isset( $data['cores'] ) ? self::num( $data['cores'] ) . ' ' . __( 'CPU', 'site-internals' ) : '' );
		return array(
			'overview' => array( null !== $mem_pct ? self::num( $mem_pct ) . '% ' . __( 'RAM', 'site-internals' ) : '', null !== $mem_pct ? 'orange' : 'muted', false ),
			'system'   => array( null !== $cpu_pct ? self::num( $cpu_pct ) . '% ' . __( 'CPU', 'site-internals' ) : '', MonitoringPolicy::warning( $cpu_pct ) ? 'danger' : 'muted', false ),
			'storage'  => array( null !== $disk_pct ? self::num( $disk_pct ) . '%' : '', null !== $disk_pct ? 'orange' : 'muted', false ),
			'limits'   => array( $limits_badge, 'muted', false ),
			'cache'    => array( $cache_label, $cache_tone, false ),
			'network'  => array( $network_badge, 'muted', true ),
			'history'  => array( ( $data ? 1 : 0 ) . '/' . self::$trend_samples, 'muted', false ),
		);
	}

	/**
	 * Public rendering helper also used by isolated fixture tests; no request-driven data injection.
	 *
	 * @param array  $data Data.
	 * @param string $selected Selected.
	 * @param bool   $allowed Allowed.
	 * @param array  $prefs Prefs.
	 */
	public static function workspace( array $data, string $selected = 'overview', bool $allowed = true, array $prefs = array() ): void {
		$prefs               = MonitoringPreferences::normalize( $prefs );
		self::$missing_open  = $prefs['missing_open'];
		self::$trend_samples = $prefs['infrastructure_trend_samples'];
		$badges              = self::sidebar_badges( $data );
		?>
		<section class="panel wpi-infra-header" aria-labelledby="wpi-infra-heading">
		<div class="wpi-infra-head-copy"><?php self::icon( 'server' ); ?><div><h2 id="wpi-infra-heading"><?php self::e( __( 'Infrastructure', 'site-internals' ) ); ?></h2><p class="wpi-muted"><?php self::e( __( 'Understand hosting resources, capacity and existing services.', 'site-internals' ) ); ?></p></div></div>
		<?php
		if ( $allowed ) :
			?>
<div class="wpi-infra-controls"><form id="wpi-infra-refresh" class="wpi-infra-actions" method="post" action="<?php echo esc_url( admin_url( 'admin.php?page=wp-internals&wpi_view=infrastructure' ) ); ?>" data-sample-url="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-interval="<?php self::e( $prefs['interval'] ); ?>" data-live-default="<?php self::e( $prefs['live'] ? '1' : '0' ); ?>" data-warning-percent="<?php echo esc_attr( MonitoringPolicy::WARNING_PERCENT ); ?>" data-trend-samples="<?php self::e( $prefs['infrastructure_trend_samples'] ); ?>">
			<?php wp_nonce_field( 'wpi_infra_snapshot', 'wpi_infra_nonce', false ); ?><input type="hidden" name="wpi_infra_section" value="<?php self::e( $selected ); ?>">
		<label class="wpi-infra-live<?php echo $prefs['live'] ? ' is-active' : ''; ?>" hidden><input type="checkbox" id="wpi-infra-live"
			<?php
			if ( $prefs['live'] ) {
				echo ' checked';}
			?>
><span class="wpi-infra-status-dot<?php echo $prefs['live'] ? ' is-active' : ''; ?>" id="wpi-infra-status-dot" aria-hidden="true"></span><span id="wpi-infra-live-label-text"><?php self::e( __( 'Live view', 'site-internals' ) ); ?></span></label>
		<details id="wpi-infra-interval" class="wpi-infra-quick-duration" hidden><summary aria-label="<?php self::e( __( 'Change refresh interval', 'site-internals' ) ); ?>"><span id="wpi-infra-interval-label"><?php self::e( InfrastructureSettings::duration_text( $prefs['interval'] ) ); ?></span><span class="wpi-infra-chevron" aria-hidden="true"></span></summary>
			<div class="wpi-infra-quick-pop"><strong><?php self::e( __( 'Custom refresh interval', 'site-internals' ) ); ?></strong><?php InfrastructureSettings::duration( $prefs['interval'], 'wpi-infra-duration' ); ?>
			<p class="wpi-infra-duration-help" id="wpi-infra-duration-help" aria-live="polite"><?php self::e( __( 'Minimum interval: 1 second', 'site-internals' ) ); ?></p>
			<div class="wpi-infra-picker-actions"><button type="button" class="wpi-infra-plain-button" id="wpi-infra-apply"><?php self::e( __( 'Apply', 'site-internals' ) ); ?></button><button type="button" class="wpi-infra-text-button" id="wpi-infra-default"><?php self::e( __( 'Restore saved default', 'site-internals' ) ); ?></button></div><small><?php self::e( __( 'Applies to this page only. Save permanent preferences in Settings.', 'site-internals' ) ); ?></small></div>
		</details>
		<button type="submit" name="wpi_infra_action" value="refresh" class="primary"><?php self::icon( 'refresh' ); ?><?php self::e( __( 'Refresh information', 'site-internals' ) ); ?></button>
		<a class="wpi-infra-settings-link" href="<?php echo esc_url( admin_url( 'admin.php?page=wp-internals&wpi_view=settings' ) ); ?>" aria-label="<?php self::e( __( 'Infrastructure settings', 'site-internals' ) ); ?>" title="<?php self::e( __( 'Infrastructure settings', 'site-internals' ) ); ?>"><?php self::icon( 'settings' ); ?></a></form>
		<div class="wpi-infra-session-status"><span id="wpi-infra-live-status" role="status"><?php self::e( __( 'Manual refresh available', 'site-internals' ) ); ?></span></div></div><?php endif; ?></section>
		<?php
		if ( ! $allowed ) :
			?>
<section class="panel"><h3><?php self::e( __( 'Infrastructure information is restricted', 'site-internals' ) ); ?></h3><p><?php self::e( __( 'The Site Health capability and, on multisite, super-administrator access are required. No measurements were collected.', 'site-internals' ) ); ?></p></section>
			<?php
			return;
endif;
		?>
		<fieldset class="wpi-infra-workspace"><legend class="wpi-infra-sr"><?php self::e( __( 'Select an infrastructure category', 'site-internals' ) ); ?></legend>
		<?php
		foreach ( self::SECTIONS as $id => $d ) :
			?>
<input class="wpi-infra-choice" type="radio" name="wpi_infra_category" id="wpi-infra-select-<?php self::e( $id ); ?>" aria-controls="wpi-infra-pane-<?php self::e( $id ); ?>" value="<?php self::e( $id ); ?>"
			<?php
			if ( $selected === $id ) {
				echo ' checked';}
			?>
><?php endforeach; ?>
		<?php
		echo '<div class="wpi-infra-layout"><div class="wpi-infra-categories"><div class="wpi-infra-sidebar-head"><span>';
		self::e( __( 'Categories', 'site-internals' ) );
		echo '</span><span>';
		self::e(
			sprintf(
				/* translators: %d: number of infrastructure category views. */
				__( '%d views', 'site-internals' ),
				count( self::SECTIONS )
			)
		);

		echo "</span></div>\n";
		?>
		<?php
		foreach ( self::SECTIONS as $id => $d ) :
			$b = $badges[ $id ] ?? array( '', 'muted', false );
			?>
<label class="wpi-infra-category" for="wpi-infra-select-<?php self::e( $id ); ?>"><?php self::icon( $d[2] ); ?><span class="wpi-infra-cat-copy"><strong><?php self::e( TextCatalog::get( $d[0] ) ); ?></strong><small><?php self::e( TextCatalog::get( $d[1] ) ); ?></small></span><span class="wpi-infra-pill wpi-infra-nav-badge" data-infra-badge="<?php self::e( $id ); ?>" data-tone="<?php echo esc_attr( $b[1] ); ?>"<?php echo $b[2] ? ' data-mono="1"' : ''; ?><?php echo '' === $b[0] ? ' hidden' : ''; ?>><?php self::e( $b[0] ); ?></span></label><?php endforeach; ?></div>
		<?php self::panes( $data, $prefs ); ?></div></fieldset>
		<?php self::snapshot( $data ); ?>
		<div class="wpi-infra-bottom"><span id="wpi-infra-fast-time"><?php self::e( __( 'Live compute sample:', 'site-internals' ) . ' ' . ( isset( $data['time'] ) ? DateDisplay::format( $data['time'] ) : __( 'Not measured', 'site-internals' ) ) ); ?></span><span><?php self::e( __( 'Read-only · No shell access · No stored measurements', 'site-internals' ) ); ?></span></div>
		<?php
	}

	/**
	 * Panes.
	 *
	 * @param array $data Data.
	 * @param array $prefs Prefs.
	 */
	private static function panes( array $data, array $prefs ): void {
		$prefs               = MonitoringPreferences::normalize( $prefs );
		self::$missing_open  = $prefs['missing_open'];
		self::$trend_samples = $prefs['infrastructure_trend_samples'];
		?>
		<div class="wpi-infra-panes" id="wpi-infra-panes">
		<?php
		foreach ( self::SECTIONS as $id => $d ) :
			?>
<section class="wpi-infra-pane" id="wpi-infra-pane-<?php self::e( $id ); ?>" aria-labelledby="wpi-infra-title-<?php self::e( $id ); ?>"><?php self::pane( $id, $data ); ?></section><?php endforeach; ?></div>
		<?php
	}

	/**
	 * Snapshot.
	 *
	 * @param array $data Data.
	 */
	private static function snapshot( array $data ): void {
		$cpu    = self::cpu( $data );
		$mem    = self::mem( $data );
		$badges = self::sidebar_badges( $data );
		?>
		<span class="wpi-infra-snapshot" id="wpi-infra-snapshot" data-time="<?php self::e( $data['time'] ?? '' ); ?>" data-time-label="<?php self::e( DateDisplay::format( $data['time'] ?? null ) ); ?>" data-clock-label="<?php self::e( DateDisplay::clock( $data['time'] ?? null ) ); ?>" data-cpu="<?php self::e( $cpu['percent'] ?? '' ); ?>" data-cpu-scope="<?php self::e( $cpu['scope'] ?? '' ); ?>" data-memory="<?php self::e( $mem['percent'] ?? '' ); ?>" data-memory-scope="<?php self::e( $mem['scope'] ?? '' ); ?>" data-badge-overview="<?php self::e( $badges['overview'][0] ); ?>" data-badge-overview-tone="<?php self::e( $badges['overview'][1] ); ?>" data-badge-system="<?php self::e( $badges['system'][0] ); ?>" data-badge-system-tone="<?php self::e( $badges['system'][1] ); ?>" data-badge-storage="<?php self::e( $badges['storage'][0] ); ?>" data-badge-storage-tone="<?php self::e( $badges['storage'][1] ); ?>" data-badge-limits="<?php self::e( $badges['limits'][0] ); ?>" data-badge-cache="<?php self::e( $badges['cache'][0] ); ?>" data-badge-cache-tone="<?php self::e( $badges['cache'][1] ); ?>" data-badge-network="<?php self::e( $badges['network'][0] ); ?>"><?php self::e( $data ? __( 'Detailed snapshot:', 'site-internals' ) . ' ' . DateDisplay::format( $data['time'] ) : __( 'No snapshot loaded', 'site-internals' ) ); ?></span>
		<?php
	}

	/**
	 * The dedicated admin POST returns only the approved fragments, not a full admin page.
	 *
	 * @param array  $data Data.
	 * @param string $mode Mode.
	 * @param array  $prefs Prefs.
	 * @return array
	 */
	public static function payload( array $data, string $mode, array $prefs ): array {
		if ( ! $data || empty( $data['time'] ) ) {
			return array();
		}
		$result           = array(
			'mode'       => $mode,
			'time'       => $data['time'],
			'time_label' => DateDisplay::format( $data['time'] ),
		);
		$cpu              = self::cpu( $data );
		$mem              = self::mem( $data );
		$result['sample'] = array(
			'time'        => $data['time'],
			'time_label'  => DateDisplay::format( $data['time'] ),
			'clock_label' => DateDisplay::clock( $data['time'] ),
			'cpu'         => $cpu['percent'] ?? null,
			'memory'      => $mem['percent'] ?? null,
			'cpuScope'    => $cpu['scope'] ?? '',
			'memoryScope' => $mem['scope'] ?? '',
		);
		if ( 'fast' === $mode ) {
			$states           = InfrastructureDiscovery::profile();
			$result['gauges'] = array();
			foreach ( array(
				'cpu'    => array( 'CPU', $cpu, 'cpu', self::COMPUTE_SCOPE ),
				'memory' => array( 'Memory', $mem, 'bytes', self::COMPUTE_SCOPE ),
				'swap'   => array( 'Swap', $data['swap'] ?? null, 'bytes', 'Visible OS' ),
			) as $key => $g ) {
				ob_start();
				self::gauge( $data, $g[0], $g[1], $g[2], $g[3], '', null === $g[1] && 'unavailable' === ( $states[ $key ] ?? '' ) );
				$result['gauges'][ $key ] = ob_get_clean();
			}
		} else {
			ob_start();
			self::panes( $data, $prefs );
			self::snapshot( $data );
			$result['markup'] = ob_get_clean();
		}
		return $result;
	}

	/**
	 * Handle sample.
	 */
	public static function handle_sample(): void {
		if ( ! Collector::permitted() ) {
			wp_send_json_error( array( 'code' => 'restricted' ), 403 );
			return; }
		if ( ( RequestInput::server( 'REQUEST_METHOD', '' ) ) !== 'POST' ) {
			wp_send_json_error( array( 'code' => 'method' ), 405 );
			return; }
		if ( ! RequestInput::check_post_nonce( 'wpi_infra_snapshot', 'wpi_infra_nonce' ) ) {
			return;
		}
		$mode = RequestInput::post( 'wpi_infra_sample', '' );
		if ( in_array( $mode, array( 'scan', 'confirm' ), true ) ) {
			try {
				$result = InfrastructureDiscovery::scan( $mode, (string) RequestInput::post( 'scan_token', '' ) );
				if ( ! empty( $result['complete'] ) ) {
					ob_start();
					try {
						InfrastructureDiscovery::panel();
						$result['panel'] = ob_get_contents();
					} finally {
						ob_end_clean();
					}
					$result['states'] = InfrastructureDiscovery::profile();
				}
			} catch ( \Throwable $exception ) {
				wp_send_json_error( array( 'code' => 'discovery_failed' ), 503 );
				return;
			}
			wp_send_json_success( $result );
			return;
		}
		if ( ! in_array( $mode, array( 'fast', 'full', 'storage' ), true ) ) {
			wp_send_json_error( array( 'code' => 'mode' ), 400 );
			return; }
		try {
			// No settings read, disk survey, cache inspection or network/I/O sampling for fast compute-only requests.
			$data    = Collector::collect( 'storage' === $mode, 'fast' === $mode );
			$payload = self::payload( $data, $mode, 'fast' === $mode ? MonitoringPreferences::defaults() : MonitoringPreferences::read() );
			if ( ! $payload ) {
				wp_send_json_error( array( 'code' => 'unavailable' ), 503 );
				return; }
		} catch ( \Throwable $e ) {
			wp_send_json_error( array( 'code' => 'unavailable' ), 503 );
			return; }
		wp_send_json_success( $payload );
	}
}
