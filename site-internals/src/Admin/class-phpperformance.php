<?php
/**
 * Php performance definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

use UIBMS\WPInternals\Support\EvidencePolicy;
use UIBMS\WPInternals\Diagnostics\Lifecycle;

require_once dirname( __DIR__ ) . '/Diagnostics/class-lifecycle.php';

require_once dirname( __DIR__ ) . '/Support/class-evidencepolicy.php';

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
require_once __DIR__ . '/class-datedisplay.php';
require_once dirname( __DIR__ ) . '/Support/class-requestinput.php';
use UIBMS\WPInternals\Support\RequestInput;

require_once dirname( __DIR__ ) . '/Diagnostics/class-infrastructure.php';
use UIBMS\WPInternals\Diagnostics\Infrastructure as InfrastructureCollector;

/** POL-01: an explicitly started, visible-page-only runtime observation. */
final class PhpPerformance {
	/** Stable machine identifier. */
	private const CORE_SLUG = 'wordpress';


	const NONCE  = 'wpi_php_sample';
	const GROUPS = array(
		'runtime'    => array( 'Runtime & security support', array( 'runtime.php_version', 'runtime.lifecycle' ) ),
		'memory'     => array( 'Memory limits', array( 'runtime.memory' ) ),
		'limits'     => array( 'Execution & request limits', array( 'runtime.request_limits' ) ),
		'extensions' => array( 'PHP extensions', array( 'runtime.extensions' ) ),
		'wordpress'  => array( 'WordPress readiness', array( 'runtime.wordpress' ) ),
		'advisor'    => array( 'Upgrade advisor', array( 'runtime.database_advisor' ) ),
	);

	/**
	 * Permitted.
	 *
	 * @return bool
	 */
	public static function permitted(): bool {
		return InfrastructureCollector::permitted(); }

	/**
	 * Handle sample.
	 */
	public static function handle_sample(): void {
		nocache_headers();
		if ( ! self::permitted() ) {
			wp_send_json_error( array( 'code' => 'restricted' ), 403 );
			return; }
		if ( ( RequestInput::server( 'REQUEST_METHOD', '' ) ) !== 'POST' ) {
			wp_send_json_error( array( 'code' => 'method' ), 405 );
			return; }
		$nonce = RequestInput::server( 'HTTP_X_WPI_PHP_NONCE' );
		if ( ! is_string( $nonce ) || ! wp_verify_nonce( $nonce, self::NONCE ) ) {
			wp_send_json_error( array( 'code' => 'nonce' ), 403 );
			return; }
		if ( count( $_GET ) !== 2 || ( RequestInput::get( 'page' ) ) !== 'wp-internals' || ( RequestInput::get( 'wpi_view' ) ) !== 'runtime' || ! empty( $_POST ) ) {
			wp_send_json_error( array( 'code' => 'route' ), 400 );
			return;
		}
		require_once dirname( __DIR__ ) . '/Monitoring/class-phpstats.php';
		\UIBMS\WPInternals\Monitoring\PhpStats::exclude_current();
		require_once dirname( __DIR__ ) . '/Diagnostics/class-phpperformance.php';
		try {
			$sample = \UIBMS\WPInternals\Diagnostics\PhpPerformance::collect(); } catch ( \Throwable $e ) {
			wp_send_json_error( array( 'code' => 'unavailable' ), 503 );
			return; }
			wp_send_json_success(
				array(
					'version' => Menu::VERSION,
					'sample'  => $sample,
				)
			);
	}

	/**
	 * Read stored statistics and native runtime status, never record this request.
	 */
	public static function handle_report(): void {
		nocache_headers();
		if ( ! self::permitted() ) {
			wp_send_json_error( array( 'code' => 'restricted' ), 403 );
			return;}
		if ( ( RequestInput::server( 'REQUEST_METHOD', '' ) ) !== 'GET' ) {
			wp_send_json_error( array( 'code' => 'method' ), 405 );
			return;}
		$nonce = RequestInput::server( 'HTTP_X_WPI_PHP_NONCE' );
		if ( ! is_string( $nonce ) || ! wp_verify_nonce( $nonce, self::NONCE ) ) {
			wp_send_json_error( array( 'code' => 'nonce' ), 403 );
			return;}
		if ( count( $_GET ) !== 2 || ( RequestInput::get( 'page' ) ) !== 'wp-internals' || ( RequestInput::get( 'wpi_view' ) ) !== 'runtime' || ! empty( $_POST ) ) {
			wp_send_json_error( array( 'code' => 'route' ), 400 );
			return;
		}
		require_once dirname( __DIR__ ) . '/Monitoring/class-phpstats.php';
		require_once dirname( __DIR__ ) . '/Diagnostics/class-phpperformance.php';
		\UIBMS\WPInternals\Monitoring\PhpStats::exclude_current();
		try {
			$report                 = \UIBMS\WPInternals\Monitoring\PhpStats::report();
			$runtime                = \UIBMS\WPInternals\Diagnostics\PhpPerformance::collect( false );
			$runtime['time_label']  = DateDisplay::format( $runtime['time'] );
			$runtime['clock_label'] = DateDisplay::clock( $runtime['time'] );
			$report['last_label']   = DateDisplay::format( $report['last_at'] ?? null );
			$report['clock_labels'] = array();
			$report['date_labels']  = array();
			$bucket                 = intdiv( $report['now'], EvidencePolicy::PHP_SECONDS );
			for ( $i = 0;$i < EvidencePolicy::PHP_SLOTS;++$i ) {
				$at                            = ( $bucket - $i ) * EvidencePolicy::PHP_SECONDS;
				$report['clock_labels'][ $at ] = DateDisplay::clock( $at );
				$report['date_labels'][ $at ]  = DateDisplay::format( $at );}
			wp_send_json_success(
				array(
					'version' => Menu::VERSION,
					'report'  => $report,
					'runtime' => $runtime,
				)
			);
		} catch ( \Throwable $e ) {
			wp_send_json_error( array( 'code' => 'unavailable' ), 503 );}
	}

	/**
	 * Status text.
	 *
	 * @param string $status Status.
	 * @return string
	 */
	private static function status_text( string $status ): string {
		$labels = array(
			'healthy'      => __( 'Healthy', 'site-internals' ),
			'information'  => __( 'Information', 'site-internals' ),
			'optimization' => __( 'Opportunity', 'site-internals' ),
			'warning'      => __( 'Needs attention', 'site-internals' ),
			'critical'     => __( 'Critical', 'site-internals' ),
			'restricted'   => __( 'Restricted', 'site-internals' ),
			'not_verified' => __( 'Not verified', 'site-internals' ),
		);
		return $labels[ $status ] ?? __( 'Not verified', 'site-internals' );
	}

	/**
	 * Format binary byte measurement keys consistently in MiB for the PHP workspace.
	 *
	 * @param array  $row Evidence row.
	 * @param string $raw Raw evidence JSON.
	 * @return string
	 */
	private static function format_unit_value( array $row, string $raw ): string {
		$byte_keys = array( 'php_memory_bytes', 'wp_memory_bytes', 'wp_max_memory_bytes', 'upload_bytes', 'post_bytes' );
		$key       = $row[4] ?? '';
		if ( in_array( $key, $byte_keys, true ) && $row[3] ) {
			$e     = json_decode( $raw, true );
			$bytes = $e[ $key ] ?? null;
			if ( is_int( $bytes ) && $bytes >= 0 ) {
				if ( $bytes >= 1048576 ) {
					$mib = $bytes / 1048576;
					return number_format_i18n( $mib, fmod( $mib, 1.0 ) === 0.0 ? 0 : 1 ) . ' MiB';
				}
				if ( $bytes >= 1024 ) {
					return number_format_i18n( $bytes / 1024, 0 ) . ' KiB';
				}
				return number_format_i18n( $bytes, 0 ) . ' B';
			}
			if ( -1 === $bytes ) {
				return __( 'Unlimited', 'site-internals' );
			}
		}
		return (string) $row[1];
	}

	/**
	 * Summary.
	 *
	 * @param array $ids Ids.
	 * @param array $records Records.
	 * @return string
	 */
	private static function summary( array $ids, array $records ): string {
		$parts = array();
		foreach ( $ids as $id ) {
			if ( ! isset( $records[ $id ] ) ) {
				continue;
			}
			$r = $records[ $id ];
			if ( in_array( $r['status'], array( 'critical', 'warning', 'optimization', 'restricted', 'not_verified' ), true ) ) {
				$parts[] = self::status_text( $r['status'] );
			}
			$rows = DiagnosticPresentation::rows( $r );
			$key  = array(
				'runtime.php_version'      => 'php_version_id',
				'runtime.lifecycle'        => 'security_end',
				'runtime.memory'           => 'php_memory_bytes',
				'runtime.request_limits'   => 'upload_bytes',
				'runtime.wordpress'        => 'wp_version',
				'runtime.database_advisor' => 'version',
			)[ $id ] ?? '';
			if ( 'runtime.extensions' === $id ) {
				$e       = json_decode( $r['evidence'], true );
				$loaded  = 0;
				$missing = 0;
				foreach ( \UIBMS\WPInternals\Diagnostics\RuntimeDiagnostics::EXTENSIONS as $ext ) {
					if ( ( $e[ $ext ] ?? null ) === true ) {
						++$loaded;
					} elseif ( ( $e[ $ext ] ?? null ) === false ) {
						++$missing;
					}
				}
				$unknown = count( \UIBMS\WPInternals\Diagnostics\RuntimeDiagnostics::EXTENSIONS ) - $loaded - $missing;
				if ( $loaded + $missing > 0 ) {
					$parts[] = sprintf( TextCatalog::get( '%1$d loaded / %2$d not loaded' ), $loaded, $missing );
				}
				if ( $unknown > 0 ) {
					$parts[] = sprintf( TextCatalog::get( '%d unverified' ), $unknown );
				}
			} elseif ( 'runtime.request_limits' === $id ) {
				$wanted = array( 'upload_bytes', 'execution_seconds', 'input_variables' );
				foreach ( $wanted as $wk ) {
					foreach ( $rows as $row ) {
						if ( $row[4] === $wk && $row[3] ) {
							$parts[] = self::format_unit_value( $row, $r['evidence'] ) . ( 'input_variables' === $wk ? ' ' . __( 'vars', 'site-internals' ) : '' );
							break;
						}
					}
				}
			} else {
				foreach ( $rows as $row ) {
					if ( $row[4] === $key && $row[3] ) {
						$parts[] = self::format_unit_value( $row, $r['evidence'] );
						break; }
				}
			}
		}
		if ( ! $parts ) {
			return count( array_intersect( $ids, array_keys( $records ) ) ) ? __( 'Recorded; review evidence', 'site-internals' ) : __( 'Not checked', 'site-internals' );
		}
		return implode( ' · ', array_unique( $parts ) );
	}

	/**
	 * Record.
	 *
	 * @param string   $id Id.
	 * @param array    $records Records.
	 * @param callable $status Status.
	 * @param callable $explain Explain.
	 */
	private static function record( string $id, array $records, callable $status, callable $explain ): void {
		if ( ! isset( $records[ $id ] ) ) { ?>
			<p data-php-check="<?php echo esc_html( $id ); ?>"><strong><?php echo esc_html( RuntimeText::title( $id ) ); ?></strong> · <?php esc_html_e( 'Not checked yet', 'site-internals' ); ?></p>
			<?php
			return; }
		$r    = $records[ $id ];
		$rows = DiagnosticPresentation::rows( $r );
		?>
		<article class="wpi-result php-record" data-php-check="<?php echo esc_html( $id ); ?>">
			<div class="record-head"><h3><?php echo esc_html( RuntimeText::title( $id ) ); ?></h3><?php $status( $r ); ?></div>
			<p class="muted"><?php echo esc_html( sprintf( TextCatalog::get( 'Recorded %s · PHP runtime' ), DateDisplay::format( $r['measured_at'] ) ) ); ?></p>
		<?php
		echo "\t";
		if ( 'runtime.extensions' === $id ) :
				$e = json_decode( $r['evidence'], true );

			?>
				<div class="wpi-php-ext-grid">
			<?php
			echo "\t";
			foreach ( \UIBMS\WPInternals\Diagnostics\RuntimeDiagnostics::EXTENSIONS as $name ) :
				$state = $e[ $name ] ?? null;
				$tone  = true === $state ? 'success' : ( false === $state ? 'danger' : 'muted' );
				$label = true === $state ? __( 'Loaded', 'site-internals' ) : ( false === $state ? __( 'Not loaded', 'site-internals' ) : __( 'Not verified', 'site-internals' ) );

				?>
					<div class="wpi-php-ext-chip" data-evidence-key="<?php echo esc_attr( $name ); ?>" data-tone="<?php echo esc_attr( $tone ); ?>" title="<?php echo esc_attr( $label ); ?>"><span class="wpi-php-ext-name"><?php echo esc_html( $name ); ?></span><span class="wpi-php-ext-dot" aria-label="<?php echo esc_attr( $label ); ?>"></span></div>
				<?php endforeach; ?>
				</div>
			<?php elseif ( $rows ) : ?>
				<div class="wpi-php-cards">
				<?php
				echo '';
				foreach ( $rows as $row ) :
					$val  = self::format_unit_value( $row, $r['evidence'] );
					$mono = in_array( $row[4], array( 'php_version_id', 'php_memory_bytes', 'wp_memory_bytes', 'wp_max_memory_bytes', 'upload_bytes', 'post_bytes', 'execution_seconds', 'input_variables', 'wp_version', 'version' ), true );

					?>
					<details class="wpi-php-mcard" data-evidence-key="<?php echo esc_attr( $row[4] ); ?>">
						<summary>
							<span class="wpi-php-mcard-name"><?php echo esc_html( $row[0] ); ?></span>
							<strong class="wpi-php-mcard-value"<?php echo $mono ? ' data-mono="1"' : ''; ?>><?php echo esc_html( $val ); ?></strong>
							<span class="wpi-php-mcard-meta"><span class="wpi-php-pill" data-tone="muted"><?php esc_html_e( 'PHP runtime', 'site-internals' ); ?></span></span>
						</summary>
						<div class="wpi-php-mcard-body"><?php echo esc_html( $row[2] ); ?></div>
					</details>
				<?php endforeach; ?>
				</div>
			<?php else : ?>
				<p class="muted"><?php esc_html_e( 'No interpretable measurements are recorded for this result.', 'site-internals' ); ?></p>
			<?php endif; ?>
			<p class="wpi-php-record-explain"><?php echo esc_html( $explain( $r ) ); ?></p>
			<details class="wpi-developer" id="<?php echo esc_html( 'wpi-php-' . str_replace( '.', '-', $id ) . '-technical' ); ?>"><summary><?php esc_html_e( 'Developer details', 'site-internals' ); ?></summary><dl>
			<?php
			foreach ( array(
				'check_id'   => __( 'Check', 'site-internals' ),
				'code'       => __( 'Result code', 'site-internals' ),
				'source'     => __( 'Source', 'site-internals' ),
				'scope'      => __( 'Scope', 'site-internals' ),
				'confidence' => __( 'Confidence', 'site-internals' ),
				'evidence'   => __( 'Raw evidence', 'site-internals' ),
			) as $key => $label ) :
				?>
<div><dt><?php echo esc_html( $label ); ?></dt><dd><?php echo esc_html( $r[ $key ] ); ?></dd></div><?php endforeach; ?>
			</dl></details>
		</article>
		<?php
	}

	/**
	 * Build top-level KPI summary values from recorded PHP diagnostics.
	 *
	 * @param array $records Recorded checks keyed by check_id.
	 * @return array
	 */
	private static function kpi_runtime( array $records ): array {
		$out = array(
			'version'       => PHP_VERSION,
			'badge'         => __( 'Not checked', 'site-internals' ),
			'tone'          => 'muted',
			'sub'           => PHP_SAPI,
			'advisor_badge' => '',
			'advisor_tone'  => 'muted',
		);
		if ( isset( $records['runtime.lifecycle'] ) ) {
			$lc                              = $records['runtime.lifecycle'];
			$e                               = json_decode( (string) ( $lc['evidence'] ?? '' ), true, 3 );
			$at                              = ! empty( $lc['measured_at'] ) ? strtotime( $lc['measured_at'] . ' UTC' ) : false;
			$now                             = time();
			$day                             = new \DateTimeImmutable( 'now', new \DateTimeZone( 'UTC' ) );
			list( $status, $code, $current ) = Lifecycle::php( PHP_VERSION_ID, $day );
			$labels                          = array(
				'runtime_php_active'        => array( __( 'Active support', 'site-internals' ), 'success' ),
				'runtime_php_security_only' => array( __( 'Security support only', 'site-internals' ), 'info' ),
				'runtime_php_near_eol'      => array( __( 'Security support ending soon', 'site-internals' ), 'warning' ),
				'runtime_php_eol'           => array( __( 'Security support ended', 'site-internals' ), 'danger' ),
			);
			if ( ! $at || $at > $now || $now - $at > EvidencePolicy::DIAGNOSTIC_DAYS * DAY_IN_SECONDS
				|| gmdate( 'Y-m-d H:i:s', $at ) !== $lc['measured_at']
				|| PHP_VERSION_ID !== ( $e['php_version_id'] ?? null )
				|| Lifecycle::REVIEWED_NUMBER !== ( $e['reference_date'] ?? null )
				|| $code !== ( $lc['code'] ?? '' ) || $status !== ( $lc['status'] ?? '' )
				|| ! isset( $labels[ $code ] ) || $current['security_end'] !== ( $e['security_end'] ?? null ) ) {
				$out['badge']         = __( 'Refresh required', 'site-internals' );
				$out['advisor_badge'] = $out['badge'];
				return $out;
			}
			list( $out['badge'], $out['tone'] ) = $labels[ $code ];
			$out['advisor_badge']               = $out['badge'];
			$out['advisor_tone']                = $out['tone'];
			$end                                = DateDisplay::calendar( $current['security_end'] );
			if ( '' !== $end ) {
				$out['sub'] = sprintf(
					/* translators: %1$s: security end date; %2$s: PHP SAPI handler. */
					__( 'Security until %1$s · %2$s', 'site-internals' ),
					$end,
					PHP_SAPI
				);
			}
		}
		return $out;
	}

	/**
	 * Render.
	 *
	 * @param array    $findings Findings.
	 * @param callable $form Form.
	 * @param callable $status Status.
	 * @param callable $explain Explain.
	 */
	public static function render( array $findings, callable $form, callable $status, callable $explain ): void {
		require_once dirname( __DIR__ ) . '/Diagnostics/engine.php';
		require_once dirname( __DIR__ ) . '/Diagnostics/class-runtimediagnostics.php';
		require_once dirname( __DIR__ ) . '/Diagnostics/class-lifecycle.php';
		$records = array_column( $findings, null, 'check_id' );
		$allowed = self::permitted() && function_exists( 'wp_create_nonce' ) && ModuleAccess::allows( 'section', 'runtime.monitoring' );
		$nonce   = $allowed ? wp_create_nonce( self::NONCE ) : '';
		require_once __DIR__ . '/class-monitoringpreferences.php';
		$all_prefs = $allowed ? MonitoringPreferences::read() : MonitoringPreferences::defaults();
		$prefs     = $all_prefs['php'];
		require_once __DIR__ . '/class-phptaskmanager.php';
		$kpi         = self::kpi_runtime( $records );
		$diag_groups = array( 'runtime', 'memory', 'limits', 'extensions', 'wordpress' );
		?>
		<div class="wpi-php-shell"><section class="wpi-php layout design-c" id="wpi-php-performance" data-bucket-seconds="<?php echo esc_attr( EvidencePolicy::PHP_SECONDS ); ?>" data-bucket-count="<?php echo esc_attr( EvidencePolicy::PHP_SLOTS ); ?>" data-window-default="<?php echo esc_attr( EvidencePolicy::PHP_DEFAULT ); ?>" data-interval="<?php echo esc_html( $prefs['interval'] ); ?>" data-live-default="<?php echo esc_html( $prefs['live'] ? '1' : '0' ); ?>" data-php-nonce="<?php echo esc_html( $nonce ); ?>" data-report-url="<?php echo esc_url( admin_url( 'admin.php?page=wp-internals&wpi_view=runtime' ) ); ?>">
		<?php PhpTaskManager::render( $allowed, $form, $all_prefs['php_report_window'], $kpi, count( $records ) ); ?>

		<div class="diagnostics wpi-php-tab-panel" data-php-tab="diagnostics"<?php echo $allowed ? ' data-php-tab-hidden="1"' : ''; ?>>
			<div class="section-heading"><h2><?php esc_html_e( 'Recorded PHP diagnostics', 'site-internals' ); ?></h2><span class="wpi-php-pill" data-tone="muted"><?php echo esc_html( sprintf( TextCatalog::get( '%d / 7 recorded checks' ), count( $records ) ) ); ?></span></div>
			<?php
			foreach ( $diag_groups as $key ) :
				$group = self::GROUPS[ $key ];
				?>
<details class="panel disclosure" id="<?php echo esc_html( 'wpi-php-' . $key ); ?>" open><summary>
				<?php self::group_icon( $key ); ?><span class="disclosure-title"><?php echo esc_html( TextCatalog::get( $group[0] ) ); ?></span><span class="disclosure-summary wpi-php-pill" data-tone="muted"><?php echo esc_html( self::summary( $group[1], $records ) ); ?></span><span class="chevron" aria-hidden="true"></span></summary><div class="disclosure-body">
				<?php
				echo '';
				foreach ( $group[1] as $id ) {
					self::record( $id, $records, $status, $explain );}
				echo '</div></details>';
endforeach;
			?>
		</div>

		<div class="diagnostics wpi-php-tab-panel" data-php-tab="advisor" data-php-tab-hidden="1">
			<?php
			$db_record = $records['runtime.database_advisor'] ?? array();
			$db_ev     = json_decode( $db_record['evidence'] ?? '', true, 3 );
			$db_ver    = '';
			foreach ( $db_record ? DiagnosticPresentation::rows( $db_record ) : array() as $row ) {
				if ( 'version' === $row[4] && $row[3] ) {
					$db_ver = $row[1];
					break;
				}
			}
			$db_maria = true === ( $db_ev['mariadb_reported'] ?? null );
			$db_label = '' === $db_ver ? __( 'Not recorded', 'site-internals' ) : ( $db_maria ? 'MariaDB ' : __( 'MySQL-compatible', 'site-internals' ) . ' ' ) . $db_ver;
			$db_tone  = 'muted';
			$db_badge = $db_record ? __( 'Not verified', 'site-internals' ) : __( 'Not checked', 'site-internals' );
			$db_note  = __( 'Run PHP diagnostics for current database evidence.', 'site-internals' );
			$db_at    = ! empty( $db_record['measured_at'] ) ? strtotime( $db_record['measured_at'] . ' UTC' ) : false;
			$db_now   = time();
			if ( '' !== $db_ver && ! empty( $db_record['measured_at'] ) && $db_at && $db_at <= $db_now && $db_now - $db_at <= EvidencePolicy::DIAGNOSTIC_DAYS * DAY_IN_SECONDS ) {
				$db_note = __( 'Community lifecycle unverified. Confirm vendor coverage with your host.', 'site-internals' );
				if ( $db_maria && Lifecycle::REVIEWED_NUMBER === ( $db_ev['reference_date'] ?? null ) && isset( $db_ev['community_end'] ) ) {
					list( $db_status, , $db_current ) = Lifecycle::database( array_diff_key( $db_ev, array( 'community_end' => true ) ), new \DateTimeImmutable( 'now', new \DateTimeZone( 'UTC' ) ) );
					if ( ( $db_current['community_end'] ?? null ) === $db_ev['community_end'] && in_array( $db_status, array( 'information', 'warning' ), true ) && $db_status === $db_record['status'] ) {
						$db_tone  = 'warning' === $db_status ? 'danger' : 'success';
						$db_badge = self::status_text( $db_status );
						/* translators: %s: MariaDB maintenance end date. */
						$db_note = sprintf( __( 'Community maintenance end date: %s', 'site-internals' ), DateDisplay::calendar( $db_ev['community_end'] ) );
					}
				}
			} elseif ( '' !== $db_ver ) {
				$db_badge = __( 'Refresh required', 'site-internals' );
			}
			?>
			<div class="wpi-php-lifecycle-grid">
				<div class="panel wpi-php-lifecycle-card" data-tone="<?php echo esc_attr( $kpi['tone'] ); ?>">
					<div class="wpi-php-kpi-top"><span class="wpi-php-kpi-label"><?php esc_html_e( 'PHP branch lifecycle', 'site-internals' ); ?></span><span class="wpi-php-pill" data-tone="<?php echo esc_attr( $kpi['tone'] ); ?>"><?php echo esc_html( $kpi['badge'] ); ?></span></div>
					<strong class="wpi-php-kpi-value" data-mono="1">PHP <?php echo esc_html( PHP_VERSION ); ?></strong>
					<small class="wpi-php-kpi-sub"><?php echo esc_html( $kpi['sub'] ); ?></small>
				</div>
				<div class="panel wpi-php-lifecycle-card" data-tone="<?php echo esc_attr( $db_tone ); ?>">
					<div class="wpi-php-kpi-top"><span class="wpi-php-kpi-label"><?php esc_html_e( 'Database lifecycle', 'site-internals' ); ?></span><span class="wpi-php-pill" data-tone="<?php echo esc_attr( $db_tone ); ?>"><?php echo esc_html( $db_badge ); ?></span></div>
					<strong class="wpi-php-kpi-value" data-mono="1"><?php echo esc_html( $db_label ); ?></strong>
					<small class="wpi-php-kpi-sub"><?php echo esc_html( $db_note ); ?></small>
				</div>
			</div>
			<?php $adv = self::GROUPS['advisor']; ?>
			<details class="panel disclosure" id="wpi-php-advisor" open><summary>
				<?php self::group_icon( 'advisor' ); ?><span class="disclosure-title"><?php echo esc_html( TextCatalog::get( $adv[0] ) ); ?></span><span class="disclosure-summary wpi-php-pill" data-tone="muted"><?php echo esc_html( self::summary( $adv[1], $records ) ); ?></span><span class="chevron" aria-hidden="true"></span></summary><div class="disclosure-body">
		<?php
		echo "\t\t";
		foreach ( $adv[1] as $id ) {
					self::record( $id, $records, $status, $explain ); }
		?>
				<ol class="wpi-upgrade-steps wpi-php-steps">
					<li><?php esc_html_e( 'Confirm supported PHP and database versions with your host, including any vendor security backports.', 'site-internals' ); ?></li>
					<li><?php esc_html_e( 'Back up your files and database and confirm that you can restore them.', 'site-internals' ); ?></li>
					<li><?php esc_html_e( 'Test compatible WordPress, plugin and theme updates on a staging copy, then test one runtime upgrade at a time.', 'site-internals' ); ?></li>
					<li><?php esc_html_e( 'Verify key website functions, administration, errors and performance before applying the tested change to production. Keep a rollback plan.', 'site-internals' ); ?></li>
				</ol>
		<?php
		echo "\t\t<p class=\"wpi-muted\">";
				echo esc_html(
					sprintf(
						/* translators: %1$s: reference review date; %2$d: validity window in days. */
						__( 'Bundled upstream reference reviewed %1$s; refresh within %2$d days. Recorded support assessments apply to the measurement date. The advisor does not test installed plugin/theme compatibility or patch status.', 'site-internals' ),
						\UIBMS\WPInternals\Diagnostics\Lifecycle::REVIEWED,
						\UIBMS\WPInternals\Diagnostics\Lifecycle::VALID_DAYS
					)
				);

		echo "</p>\n";
		?>
				<p class="cluster"><a href="https://www.php.net/supported-versions.php"><?php esc_html_e( 'PHP support dates', 'site-internals' ); ?></a><a href="https://wordpress.org/about/requirements/"><?php esc_html_e( 'WordPress requirements', 'site-internals' ); ?></a><a href="https://mariadb.org/about/"><?php esc_html_e( 'MariaDB maintenance', 'site-internals' ); ?></a><a href="https://make.wordpress.org/hosting/handbook/server-environment/"><?php esc_html_e( 'Hosting Handbook', 'site-internals' ); ?></a></p>
			</div></details>

			<div class="panel related"><strong><?php esc_html_e( 'Related existing sections', 'site-internals' ); ?></strong>
				<span><a href="<?php echo esc_url( admin_url( 'admin.php?page=wp-internals&wpi_view=site_info' ) ); ?>"><?php esc_html_e( 'Site Information → PHP', 'site-internals' ); ?></a><small><?php esc_html_e( 'Detailed configuration and extension versions', 'site-internals' ); ?></small></span>
				<?php
				if ( self::permitted() ) :
					?>
<span><a href="<?php echo esc_url( admin_url( 'admin.php?page=wp-internals&wpi_view=infrastructure' ) ); ?>"><?php esc_html_e( 'Infrastructure → OPcache', 'site-internals' ); ?></a><small><?php esc_html_e( 'Cache runtime evidence', 'site-internals' ); ?></small></span><?php endif; ?>
				<span><a href="<?php echo esc_url( admin_url( 'admin.php?page=wp-internals&wpi_view=findings&wpi_tab=history&wpi_area=runtime' ) ); ?>"><?php esc_html_e( 'Findings → History & changes', 'site-internals' ); ?></a><small><?php esc_html_e( 'Recorded diagnostic results', 'site-internals' ); ?></small></span>
			</div>
		</div>
		</section></div>
		<?php
	}

	/**
	 * Group icon.
	 *
	 * @param string $key Key.
	 */
	private static function group_icon( string $key ): void {
		switch ( $key ) {
			case 'runtime':
				echo '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 4 6v6c0 5 4 8 8 10 4-2 8-5 8-10V6l-8-3z"/><path d="m9 12 2 2 4-4"/></svg>';
				break;
			case 'memory':
				echo '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="7" width="18" height="10"/><path d="M6 17v3m4-3v3m4-3v3m4-3v3M7 10v4m5-4v4m5-4v4"/></svg>';
				break;
			case 'limits':
				echo '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 18a9 9 0 1 1 16 0M12 14l5-5"/><circle cx="12" cy="14" r="1"/></svg>';
				break;
			case 'extensions':
				echo '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 3 10 5-10 5L2 8l10-5zM2 12l10 5 10-5M2 16l10 5 10-5"/></svg>';
				break;

			case self::CORE_SLUG:
				echo '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a15 15 0 0 1 0 18M12 3a15 15 0 0 0 0 18"/></svg>';
				break;
			case 'advisor':
				echo '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 4 6v6c0 5 4 8 8 10 4-2 8-5 8-10V6l-8-3z"/><path d="m9 12 2 2 4-4"/></svg>';
				break;
		}
	}
}
