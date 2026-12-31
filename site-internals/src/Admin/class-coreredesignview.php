<?php
/**
 * WordPress Core page UIBMS redesign view.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-coreauditview.php';
require_once __DIR__ . '/class-coretext.php';
require_once __DIR__ . '/class-datedisplay.php';
require_once __DIR__ . '/class-diagnosticpresentation.php';
require_once dirname( __DIR__ ) . '/Diagnostics/class-coreaudit.php';
require_once dirname( __DIR__ ) . '/Diagnostics/class-coreaccess.php';
require_once dirname( __DIR__ ) . '/Support/class-requestinput.php';

use UIBMS\WPInternals\Diagnostics\CoreAccess;
use UIBMS\WPInternals\Diagnostics\CoreAudit;
use UIBMS\WPInternals\Support\RequestInput;

/**
 * Renders the redesigned WordPress Core diagnostics view matching UIBMS tokens,
 * separated 6-card KPI header, analytical snapshot, 3-tab strip, grouped accordions,
 * Baseline Diagnostics, Saved Reports & History, and Developer details JSON drawer.
 */
final class CoreRedesignView {

	/**
	 * Map a check ID to one of the four UI domain groups.
	 *
	 * @param string $check_id Check identifier.
	 * @return string
	 */
	private static function domain_key( string $check_id ): string {
		$area = DiagnosticPresentation::nav( $check_id, 'core' )[0] ?? '';
		if ( 'Security' === $area ) {
			return 'security';
		}
		if ( 'Installation' === $area ) {
			return 'installation';
		}
		if ( 'Operations' === $area ) {
			return 'operations';
		}
		return 'access';
	}

	/**
	 * Domain metadata definitions.
	 *
	 * @return array<string, string>
	 */
	private static function domains(): array {
		return array(
			'security'     => __( 'Security & Advisories', 'site-internals' ),
			'installation' => __( 'Installation & Files', 'site-internals' ),
			'operations'   => __( 'Operations & Cron', 'site-internals' ),
			'access'       => __( 'Access & Multisite', 'site-internals' ),
		);
	}

	/**
	 * Normalize a check status to the 3 primary filter buckets.
	 *
	 * @param string $status Raw status.
	 * @return string
	 */
	private static function filter_bucket( string $status ): string {
		if ( in_array( $status, array( 'critical', 'warning', 'optimization' ), true ) ) {
			return 'attention';
		}
		if ( in_array( $status, array( 'not_verified', 'restricted' ), true ) ) {
			return 'unverified';
		}
		return 'info';
	}

	/**
	 * Status display label and tone.
	 *
	 * @param string $status Raw status.
	 * @param bool   $unrecorded Whether the check has never been recorded.
	 * @return array{label: string, tone: string}
	 */
	private static function status_meta( string $status, bool $unrecorded = false ): array {
		if ( $unrecorded ) {
			return array(
				'label' => __( 'Not verified', 'site-internals' ),
				'tone'  => 'muted',
			);
		}
		$map = array(
			'healthy'      => array(
				'label' => __( 'Healthy', 'site-internals' ),
				'tone'  => 'success',
			),
			'information'  => array(
				'label' => __( 'Information', 'site-internals' ),
				'tone'  => 'info',
			),
			'optimization' => array(
				'label' => __( 'Opportunity', 'site-internals' ),
				'tone'  => 'warning',
			),
			'warning'      => array(
				'label' => __( 'Needs attention', 'site-internals' ),
				'tone'  => 'warning',
			),
			'critical'     => array(
				'label' => __( 'Critical', 'site-internals' ),
				'tone'  => 'danger',
			),
			'restricted'   => array(
				'label' => __( 'Restricted', 'site-internals' ),
				'tone'  => 'muted',
			),
			'not_verified' => array(
				'label' => __( 'Not verified', 'site-internals' ),
				'tone'  => 'muted',
			),
		);
		return $map[ $status ] ?? $map['not_verified'];
	}

	/**
	 * Render a dot tone for a measurement row value.
	 *
	 * @param string $val Displayed value.
	 * @return string
	 */
	private static function value_tone( string $val ): string {
		$lower = strtolower( trim( $val ) );
		if ( in_array( $lower, array( 'yes', 'enabled', 'observed', 'completed', 'available', 'checked', 'normal', 'healthy', 'forced' ), true ) ) {
			return 'success';
		}
		if ( in_array( $lower, array( 'no', 'disabled', '0' ), true ) ) {
			return 'success';
		}
		if ( false !== strpos( $lower, 'not disabled' ) || false !== strpos( $lower, 'review' ) || false !== strpos( $lower, 'attention' ) ) {
			return 'warning';
		}
		if ( in_array( $lower, array( 'not verified', 'unavailable', 'not available', '—' ), true ) ) {
			return 'muted';
		}
		return 'info';
	}

	/**
	 * Check whether a session phase is currently active.
	 *
	 * @param string $phase Phase key.
	 * @return bool
	 */
	private static function active_phase( string $phase ): bool {
		return in_array( $phase, array( 'quick_a', 'quick_b', 'security_audit', 'updates', 'manifest', 'hash', 'inventory', 'finalize', 'file_survey', 'file_finalize', 'vulnerabilities', 'vulnerability_nvd' ), true );
	}

	/**
	 * Output a compact nonce-protected diagnostic form start tag.
	 *
	 * @param string $scan_id Optional session scan ID.
	 */
	private static function start_form( string $scan_id = '' ): void {
		echo '<form class="wpi-action wpi-core-action" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="wpi_run_diagnostics">';
		wp_nonce_field( 'wpi_run_diagnostics', 'wpi_nonce', false );
		if ( '' !== $scan_id ) {
			echo '<input type="hidden" name="wpi_scan_id" value="' . esc_attr( $scan_id ) . '">';
			$choice = RequestInput::get( 'wpi_category', '' );
			if ( is_string( $choice ) && in_array( $choice, CoreAudit::CATEGORIES, true ) ) {
				echo '<input type="hidden" name="wpi_choice" value="' . esc_attr( $choice ) . '">';
			}
		}
	}

	/**
	 * Short mode label for display.
	 *
	 * @param string $mode Mode key.
	 * @return string
	 */
	private static function mode_label( string $mode ): string {
		$labels = array(
			'deep'            => __( 'Deep scan', 'site-internals' ),
			'quick'           => __( 'Quick check', 'site-internals' ),
			'updates'         => __( 'Update check', 'site-internals' ),
			'integrity'       => __( 'Core integrity', 'site-internals' ),
			'permissions'     => __( 'Filesystem survey', 'site-internals' ),
			'vulnerabilities' => __( 'Vulnerability check', 'site-internals' ),
		);
		return $labels[ $mode ] ?? __( 'Diagnostic scan', 'site-internals' );
	}

	/**
	 * Compute compact metric preview string for an accordion header.
	 *
	 * @param array $finding Record array.
	 * @param array $available Available measurement rows.
	 * @return array{value: string, unit: string}
	 */
	private static function header_metric( array $finding, array $available ): array {
		$ev = json_decode( (string) ( $finding['evidence'] ?? '{}' ), true );
		if ( ! is_array( $ev ) ) {
			$ev = array();
		}
		switch ( $finding['check_id'] ) {
			case 'core.audit_version':
				$ver = isset( $ev['version'] ) && '' !== (string) $ev['version'] ? (string) $ev['version'] : get_bloginfo( 'version' );
				return array(
					'value' => 'WP ' . $ver,
					'unit'  => __( 'recorded', 'site-internals' ),
				);
			case 'core.audit_permissions':
				if ( isset( $ev['survey_paths'] ) && is_numeric( $ev['survey_paths'] ) ) {
					return array(
						'value' => number_format_i18n( (int) $ev['survey_paths'] ),
						'unit'  => __( 'paths', 'site-internals' ),
					);
				}
				break;
			case 'core.audit_vulnerabilities':
				$count = isset( $ev['vulnerability_count'] ) ? (int) $ev['vulnerability_count'] : count( $available );
				return array(
					'value' => (string) $count,
					'unit'  => 1 === $count ? __( 'advisory', 'site-internals' ) : __( 'advisories', 'site-internals' ),
				);
			case 'core.audit_integrity':
				if ( empty( $ev['verified_files'] ) ) {
					return array(
						'value' => '—',
						'unit'  => __( 'unverified', 'site-internals' ),
					);
				}
				return array(
					'value' => number_format_i18n( (int) $ev['verified_files'] ),
					'unit'  => __( 'verified', 'site-internals' ),
				);
			case 'core.audit_multisite':
				return array(
					'value' => ! empty( $ev['multisite'] ) ? __( 'Network', 'site-internals' ) : __( 'Single-site', 'site-internals' ),
					'unit'  => '',
				);
		}
		return array(
			'value' => (string) count( $available ),
			'unit'  => 1 === count( $available ) ? __( 'metric', 'site-internals' ) : __( 'metrics', 'site-internals' ),
		);
	}

	/**
	 * Build the URL to a saved Core detail report.
	 *
	 * @param string $detail Detail slot key.
	 * @param string $category Optional category key.
	 * @return string
	 */
	private static function detail_url( string $detail, string $category = '' ): string {
		$args = array(
			'page'       => 'wp-internals',
			'wpi_view'   => 'core',
			'wpi_detail' => $detail,
		);
		if ( '' !== $category ) {
			$args['wpi_category'] = $category;
		}
		return admin_url( 'admin.php?' . http_build_query( $args, '', '&', PHP_QUERY_RFC3986 ) );
	}

	/**
	 * Render the redesigned WordPress Core view.
	 *
	 * @param array $prepared    Prepared array from CoreAuditView::prepare().
	 * @param array $audit_state Audit state from CoreWorkflow::read().
	 */
	public static function render( array $prepared, array $audit_state ): void {
		$ordered  = $prepared['ordered'] ?? array();
		$actual   = $prepared['actual'] ?? array();
		$legacy   = $prepared['legacy'] ?? array();
		$session  = is_array( $audit_state['session'] ?? null ) ? $audit_state['session'] : array();
		$quick    = is_array( $audit_state['quick'] ?? null ) ? $audit_state['quick'] : null;
		$phase    = (string) ( $session['phase'] ?? '' );
		$active   = self::active_phase( $phase );
		$network  = CoreAudit::network_access();
		$wp_ver   = get_bloginfo( 'version' );
		$total    = count( $ordered );
		$recorded = count( $actual );
		$pct      = $total > 0 ? (int) round( ( $recorded / $total ) * 100 ) : 0;

		$info_count       = 0;
		$attention_count  = 0;
		$unverified_count = 0;
		$attention_first  = '';
		$unverified_first = '';
		$domain_stats     = array();
		foreach ( self::domains() as $d_key => $d_label ) {
			$domain_stats[ $d_key ] = array(
				'label'      => $d_label,
				'total'      => 0,
				'info'       => 0,
				'attention'  => 0,
				'unverified' => 0,
			);
		}

		foreach ( $ordered as $rec ) {
			$d_key  = self::domain_key( $rec['check_id'] );
			$bucket = self::filter_bucket( (string) ( $rec['status'] ?? 'not_verified' ) );
			++$domain_stats[ $d_key ]['total'];
			++$domain_stats[ $d_key ][ $bucket ];
			if ( 'attention' === $bucket ) {
				++$attention_count;
				if ( '' === $attention_first ) {
					$attention_first = CoreText::title( $rec['check_id'] );
				}
			} elseif ( 'unverified' === $bucket ) {
				++$unverified_count;
				if ( '' === $unverified_first ) {
					$unverified_first = CoreText::title( $rec['check_id'] );
				}
			} else {
				++$info_count;
			}
		}

		// Session metrics for KPI & Pipeline card.
		$mode               = (string) ( $session['mode'] ?? '' );
		$total_stages       = array(
			'deep'            => ! empty( $session['security_plan'] ) ? 8 : 7,
			'integrity'       => 2,
			'permissions'     => 1,
			'vulnerabilities' => 2,
			'updates'         => 1,
		)[ $mode ] ?? 0;
		$completed_stages   = max( 0, (int) ( $session['completed_stages'] ?? 0 ) );
		$unavailable_stages = max( 0, (int) ( $session['unavailable_stages'] ?? 0 ) );
		$saved_steps        = max( 0, (int) ( $session['saved_steps'] ?? 0 ) );
		$inventory_entries  = max( 0, (int) ( $session['inventory_entries'] ?? 0 ) );
		$expected           = max( 0, (int) ( $session['expected'] ?? 0 ) );
		$processed          = max( 0, min( $expected, (int) ( $session['processed'] ?? 0 ) ) );
		$file_entries       = max( 0, (int) ( $session['file_entries'] ?? 0 ) );
		$file_bytes         = max( 0, (int) ( $session['file_bytes'] ?? 0 ) );
		$file_dirs_done     = max( 0, (int) ( $session['file_dirs_done'] ?? 0 ) );
		$file_bytes_human   = function_exists( 'size_format' ) ? size_format( $file_bytes, 1 ) : number_format_i18n( $file_bytes ) . ' B';
		$nvd_pages          = max( 0, (int) ( $session['nvd_pages'] ?? 0 ) );
		$nvd_received       = max( 0, (int) ( $session['nvd_received'] ?? 0 ) );
		$nvd_total_raw      = $session['nvd_total'] ?? null;
		$nvd_total_label    = isset( $nvd_total_raw ) && is_scalar( $nvd_total_raw ) ? (string) $nvd_total_raw : '—';

		$stages = array();
		if ( 'deep' === $mode ) {
			$stages[] = array( __( 'Quick A', 'site-internals' ), array( 'quick_a' ), '' );
			$stages[] = array( __( 'Quick B', 'site-internals' ), array( 'quick_b' ), '' );
			if ( ! empty( $session['security_plan'] ) ) {
				$stages[] = array( __( 'Security', 'site-internals' ), array( 'security_audit' ), '' );
			}
			$stages[] = array( __( 'Updates', 'site-internals' ), array( 'updates' ), '' );
			$stages[] = array( __( 'Integrity', 'site-internals' ), array( 'manifest', 'hash', 'inventory', 'finalize' ), 'integrity' );
			$stages[] = array( __( 'Filesystem', 'site-internals' ), array( 'file_survey', 'file_finalize' ), '' );
			$stages[] = array( __( 'WPVuln', 'site-internals' ), array( 'vulnerabilities' ), '' );
			$stages[] = array( __( 'NVD', 'site-internals' ), array( 'vulnerability_nvd' ), 'nvd' );
		} elseif ( 'integrity' === $mode ) {
			$stages[] = array( __( 'Manifest', 'site-internals' ), array( 'manifest' ), '' );
			$stages[] = array( __( 'Integrity', 'site-internals' ), array( 'hash', 'inventory', 'finalize' ), 'integrity' );
		} elseif ( 'vulnerabilities' === $mode ) {
			$stages[] = array( __( 'WPVuln', 'site-internals' ), array( 'vulnerabilities' ), '' );
			$stages[] = array( __( 'NVD', 'site-internals' ), array( 'vulnerability_nvd' ), 'nvd' );
		}
		$current_stage_idx = -1;
		if ( $active && $stages ) {
			foreach ( $stages as $idx => $st_def ) {
				if ( in_array( $phase, $st_def[1], true ) ) {
					$current_stage_idx = $idx;
					break;
				}
			}
		}

		// Baseline stats.
		$baseline_labels       = array(
			'healthy'      => array( __( 'Healthy', 'site-internals' ), 'success' ),
			'information'  => array( __( 'Information', 'site-internals' ), 'info' ),
			'optimization' => array( __( 'Opportunity', 'site-internals' ), 'warning' ),
			'warning'      => array( __( 'Needs attention', 'site-internals' ), 'warning' ),
			'critical'     => array( __( 'Critical', 'site-internals' ), 'danger' ),
			'restricted'   => array( __( 'Restricted', 'site-internals' ), 'muted' ),
			'not_verified' => array( __( 'Not verified', 'site-internals' ), 'muted' ),
		);
		$baseline_latest       = '';
		$baseline_measurements = 0;
		$baseline_entries      = array();
		$baseline_counts       = array(
			'healthy'      => 0,
			'info'         => 0,
			'not_verified' => 0,
		);
		foreach ( $legacy as $rec ) {
			$rows     = DiagnosticPresentation::rows( $rec );
			$raw_st   = isset( $baseline_labels[ $rec['status'] ] ) ? $rec['status'] : 'not_verified';
			$b_bucket = 'healthy' === $raw_st ? 'healthy' : ( in_array( $raw_st, array( 'not_verified', 'restricted' ), true ) ? 'not_verified' : 'info' );
			++$baseline_counts[ $b_bucket ];
			$baseline_measurements += count( $rows );
			if ( strcmp( (string) ( $rec['measured_at'] ?? '' ), $baseline_latest ) > 0 ) {
				$baseline_latest = (string) $rec['measured_at'];
			}
			$baseline_entries[] = array(
				'record' => $rec,
				'rows'   => $rows,
				'status' => $raw_st,
				'bucket' => $b_bucket,
			);
		}
		?>
		<div id="wpi-core-redesign">
			<!-- Floating Page Header directly on #f0f0f1 canvas -->
			<header class="wpi-c-header">
				<div>
					<div class="wpi-c-title-row">
						<h2><?php esc_html_e( 'WordPress Core', 'site-internals' ); ?></h2>
						<span class="wpi-c-meta">
							<?php
							echo esc_html(
								sprintf(
									/* translators: %s: WordPress version. */
									__( 'WP %s · Read-only local diagnostics', 'site-internals' ),
									$wp_ver
								)
							);
							if ( is_array( $quick ) ) {
								echo ' · ' . esc_html(
									sprintf(
										/* translators: %s: formatted timestamp. */
										__( 'Last Quick check %s', 'site-internals' ),
										DateDisplay::format( $quick['updated_at'] ?? null )
									)
								);
							}
							?>
						</span>
					</div>
					<p class="wpi-c-subtitle"><?php esc_html_e( 'Plain-language health snapshot of your installation, security configuration, integrity, updates, and scheduled tasks.', 'site-internals' ); ?></p>
				</div>
				<div class="wpi-c-header-actions">
					<?php if ( $active ) : ?>
						<?php self::start_form(); ?>
							<button type="submit" class="wpi-c-btn" id="wpi-core-quick-paused" name="wpi_group" value="core_audit_quick"><?php esc_html_e( 'Quick check', 'site-internals' ); ?></button>
						</form>
					<?php else : ?>
						<?php self::start_form(); ?>
							<label class="screen-reader-text" for="wpi-core-mode"><?php esc_html_e( 'Scan mode', 'site-internals' ); ?></label>
							<select id="wpi-core-mode" class="wpi-c-select" name="wpi_group">
								<option value="core_audit_quick"><?php esc_html_e( 'Quick check (11 local checks, keeps other results)', 'site-internals' ); ?></option>
								<option value="core_audit_deep"<?php echo ! $network ? ' disabled' : ''; ?>><?php esc_html_e( 'Deep scan (8 stages)', 'site-internals' ); ?></option>
								<option value="core_audit_custom"><?php esc_html_e( 'Custom check', 'site-internals' ); ?></option>
								<option value="core_audit_refresh"<?php echo ! $network ? ' disabled' : ''; ?>><?php esc_html_e( 'Check for updates', 'site-internals' ); ?></option>
							</select>
							<label class="screen-reader-text" for="wpi-core-choice" data-core-custom><?php esc_html_e( 'Category', 'site-internals' ); ?></label>
							<select id="wpi-core-choice" class="wpi-c-select" name="wpi_choice" data-core-custom hidden>
								<?php foreach ( CoreAudit::CATEGORIES as $cat_id ) : ?>
									<option value="<?php echo esc_attr( $cat_id ); ?>"<?php echo ( ! $network && in_array( $cat_id, CoreAccess::NETWORK_CHECKS, true ) ) ? ' disabled' : ''; ?>><?php echo esc_html( CoreText::title( $cat_id ) ); ?></option>
								<?php endforeach; ?>
							</select>
							<label class="wpi-c-auto-choice" id="wpi-core-auto-choice" hidden>
								<input type="checkbox" id="wpi-core-autocontinue" checked> <?php esc_html_e( 'Auto-run', 'site-internals' ); ?>
							</label>
							<button type="submit" id="wpi-core-start" class="wpi-c-btn wpi-c-btn-accent"><?php esc_html_e( 'Run check', 'site-internals' ); ?></button>
						</form>
					<?php endif; ?>
					<p class="wpi-c-external-note" id="wpi-core-external-note" hidden><?php esc_html_e( 'External scans use WordPress.org, WPVulnerability, and NVD; see privacy below.', 'site-internals' ); ?></p>
				</div>
			</header>

			<!-- 6 Separated Elevated KPI Cards -->
			<section class="wpi-c-kpi-grid" aria-label="<?php esc_attr_e( 'WordPress Core summary metrics', 'site-internals' ); ?>">
				<button type="button" class="wpi-c-kpi-card" data-wpi-c-kpi="all" data-active="true">
					<span class="wpi-c-kpi-label"><?php esc_html_e( 'Latest recorded checks', 'site-internals' ); ?></span>
					<span class="wpi-c-kpi-value"><?php echo esc_html( (string) $recorded ); ?> <small>/ <?php echo esc_html( (string) $total ); ?></small></span>
					<span class="wpi-c-kpi-sub"><?php echo esc_html( $pct . '% ' . __( 'coverage across runs', 'site-internals' ) ); ?></span>
				</button>
				<button type="button" class="wpi-c-kpi-card" data-wpi-c-kpi="info">
					<span class="wpi-c-kpi-label"><?php esc_html_e( 'Healthy & Info', 'site-internals' ); ?></span>
					<span class="wpi-c-kpi-value" data-tone="success"><?php echo esc_html( (string) $info_count ); ?></span>
					<span class="wpi-c-kpi-sub"><?php esc_html_e( 'Observed normally', 'site-internals' ); ?></span>
				</button>
				<button type="button" class="wpi-c-kpi-card" data-wpi-c-kpi="attention">
					<span class="wpi-c-kpi-label"><?php esc_html_e( 'Needs attention', 'site-internals' ); ?></span>
					<span class="wpi-c-kpi-value" data-tone="<?php echo $attention_count > 0 ? 'warning' : 'muted'; ?>"><?php echo esc_html( (string) $attention_count ); ?></span>
					<span class="wpi-c-kpi-sub"><?php echo esc_html( '' !== $attention_first ? $attention_first : __( 'No flagged checks', 'site-internals' ) ); ?></span>
				</button>
				<button type="button" class="wpi-c-kpi-card" data-wpi-c-kpi="unverified">
					<span class="wpi-c-kpi-label"><?php esc_html_e( 'Not verified', 'site-internals' ); ?></span>
					<span class="wpi-c-kpi-value" data-tone="muted"><?php echo esc_html( (string) $unverified_count ); ?></span>
					<span class="wpi-c-kpi-sub"><?php echo esc_html( '' !== $unverified_first ? $unverified_first : __( 'All verified', 'site-internals' ) ); ?></span>
				</button>
				<button type="button" class="wpi-c-kpi-card" data-wpi-c-open-telemetry>
					<span class="wpi-c-kpi-label"><?php esc_html_e( 'Core files surveyed', 'site-internals' ); ?></span>
					<span class="wpi-c-kpi-value"><?php echo esc_html( $file_entries > 0 ? number_format_i18n( $file_entries ) : '—' ); ?></span>
					<span class="wpi-c-kpi-sub"><?php echo esc_html( $file_bytes > 0 ? $file_bytes_human . ' ' . __( 'read', 'site-internals' ) : __( 'Run Deep scan', 'site-internals' ) ); ?></span>
				</button>
				<button type="button" class="wpi-c-kpi-card" data-wpi-c-open-telemetry>
					<span class="wpi-c-kpi-label"><?php esc_html_e( 'Last deep scan', 'site-internals' ); ?></span>
					<span class="wpi-c-kpi-value"><?php echo esc_html( $total_stages > 0 ? $completed_stages : '—' ); ?>
					<?php
					if ( $total_stages > 0 ) :
						?>
						<small>/ <?php echo esc_html( (string) $total_stages ); ?></small><?php endif; ?></span>
					<span class="wpi-c-kpi-sub"><?php echo esc_html( $saved_steps > 0 ? sprintf( /* translators: %d: step count. */ __( '%d saved steps across stages', 'site-internals' ), $saved_steps ) : __( 'Not run yet', 'site-internals' ) ); ?></span>
				</button>
			</section>

			<!-- Analytical Snapshot Row: Diagnostic Breakdown + Deep Scan Pipeline -->
			<section class="wpi-c-analytics-grid" aria-label="<?php esc_attr_e( 'Analytical overview', 'site-internals' ); ?>">
				<!-- Left: Status Distribution + Domain Meters -->
				<div class="wpi-c-card wpi-c-panel-pad">
					<div class="wpi-c-panel-eyebrow">
						<h3 class="wpi-c-panel-title"><?php esc_html_e( 'Diagnostic Breakdown', 'site-internals' ); ?></h3>
						<span class="wpi-c-panel-note"><?php esc_html_e( 'Click any bar or domain to filter checks below', 'site-internals' ); ?></span>
					</div>
					<?php
					$info_pct = $total > 0 ? round( ( $info_count / $total ) * 100, 1 ) : 0;
					$att_pct  = $total > 0 ? round( ( $attention_count / $total ) * 100, 1 ) : 0;
					$unv_pct  = $total > 0 ? round( ( $unverified_count / $total ) * 100, 1 ) : 0;
					?>
					<div class="wpi-c-dist-bar">
						<?php if ( $info_count > 0 ) : ?>
							<button type="button" class="wpi-c-dist-seg" data-tone="info" data-wpi-c-dist="info" style="width:<?php echo esc_attr( (string) $info_pct ); ?>%;" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: count. */ __( 'Filter %d healthy or info checks', 'site-internals' ), $info_count ) ); ?>"></button>
						<?php endif; ?>
						<?php if ( $attention_count > 0 ) : ?>
							<button type="button" class="wpi-c-dist-seg" data-tone="warning" data-wpi-c-dist="attention" style="width:<?php echo esc_attr( (string) $att_pct ); ?>%;" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: count. */ __( 'Filter %d checks needing attention', 'site-internals' ), $attention_count ) ); ?>"></button>
						<?php endif; ?>
						<?php if ( $unverified_count > 0 ) : ?>
							<button type="button" class="wpi-c-dist-seg" data-tone="muted" data-wpi-c-dist="unverified" style="width:<?php echo esc_attr( (string) $unv_pct ); ?>%;" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: count. */ __( 'Filter %d unverified checks', 'site-internals' ), $unverified_count ) ); ?>"></button>
						<?php endif; ?>
					</div>
					<div class="wpi-c-dist-legend">
						<span><i class="wpi-c-dot" data-tone="info"></i> <?php echo esc_html( sprintf( /* translators: 1: count, 2: percentage. */ __( '%1$d Healthy / Info (%2$d%%)', 'site-internals' ), $info_count, (int) round( $info_pct ) ) ); ?></span>
						<span><i class="wpi-c-dot" data-tone="warning"></i> <?php echo esc_html( sprintf( /* translators: 1: count, 2: percentage. */ __( '%1$d Needs attention (%2$d%%)', 'site-internals' ), $attention_count, (int) round( $att_pct ) ) ); ?></span>
						<span><i class="wpi-c-dot" data-tone="muted"></i> <?php echo esc_html( sprintf( /* translators: 1: count, 2: percentage. */ __( '%1$d Not verified (%2$d%%)', 'site-internals' ), $unverified_count, (int) round( $unv_pct ) ) ); ?></span>
					</div>
					<div class="wpi-c-domain-list">
						<?php foreach ( $domain_stats as $d_key => $ds ) : ?>
							<?php
							$d_tot     = max( 1, $ds['total'] );
							$d_info_w  = round( ( $ds['info'] / $d_tot ) * 100, 1 );
							$d_att_w   = round( ( $ds['attention'] / $d_tot ) * 100, 1 );
							$d_unv_w   = round( ( $ds['unverified'] / $d_tot ) * 100, 1 );
							$meta_note = $ds['attention'] > 0
								? sprintf( /* translators: 1: total, 2: attention count. */ __( '%1$d · %2$d review', 'site-internals' ), $ds['total'], $ds['attention'] )
								: ( $ds['unverified'] > 0
									? sprintf( /* translators: 1: total, 2: unverified count. */ __( '%1$d · %2$d open', 'site-internals' ), $ds['total'], $ds['unverified'] )
									: sprintf( /* translators: %d: total. */ __( '%d · all info', 'site-internals' ), $ds['total'] ) );
							?>
							<button type="button" class="wpi-c-domain-row" data-wpi-c-domain="<?php echo esc_attr( $d_key ); ?>">
								<span class="wpi-c-domain-name"><?php echo esc_html( $ds['label'] ); ?></span>
								<span class="wpi-c-domain-track">
									<?php
									if ( $ds['info'] > 0 ) :
										?>
										<i data-tone="info" style="width:<?php echo esc_attr( (string) $d_info_w ); ?>%;"></i><?php endif; ?>
									<?php
									if ( $ds['attention'] > 0 ) :
										?>
										<i data-tone="warning" style="width:<?php echo esc_attr( (string) $d_att_w ); ?>%;"></i><?php endif; ?>
									<?php
									if ( $ds['unverified'] > 0 ) :
										?>
										<i data-tone="muted" style="width:<?php echo esc_attr( (string) $d_unv_w ); ?>%;"></i><?php endif; ?>
								</span>
								<span class="wpi-c-domain-meta"><?php echo esc_html( $meta_note ); ?></span>
							</button>
						<?php endforeach; ?>
					</div>
				</div>

				<!-- Right: Latest Deep Scan Pipeline & Live Session Controls -->
				<div id="wpi-core-session" class="wpi-c-card wpi-c-panel-pad" data-active="<?php echo $active ? '1' : '0'; ?>" data-phase="<?php echo esc_attr( $phase ); ?>" data-saved="<?php echo esc_attr( (string) ( $session['updated_at'] ?? '' ) ); ?>" data-wait-seconds="<?php echo esc_attr( (string) ( 'vulnerability_nvd' === $phase ? max( 0, min( 6, (int) ( $session['nvd_next_at'] ?? 0 ) - time() ) ) : 0 ) ); ?>" data-scan-id="<?php echo esc_attr( (string) ( $session['scan_id'] ?? '' ) ); ?>">
					<?php
					$state_label = '' === $phase ? __( 'No scan yet', 'site-internals' ) : ( $active ? __( 'Awaiting continuation', 'site-internals' ) : ( 'complete' === $phase ? __( 'Finished', 'site-internals' ) : ( 'cancelled' === $phase ? __( 'Cancelled', 'site-internals' ) : __( 'Invalidated', 'site-internals' ) ) ) );
					$state_tone  = $active ? 'warning' : ( 'complete' === $phase ? 'success' : 'muted' );
					?>
					<div class="wpi-c-panel-eyebrow">
						<div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
							<h3 class="wpi-c-panel-title"><?php echo esc_html( '' !== $mode ? sprintf( /* translators: %s: scan mode. */ __( 'Latest %s', 'site-internals' ), self::mode_label( $mode ) ) : __( 'Latest Deep Scan', 'site-internals' ) ); ?></h3>
							<span id="wpi-core-state" class="wpi-c-badge" data-tone="<?php echo esc_attr( $state_tone ); ?>" data-running="<?php esc_attr_e( 'Running', 'site-internals' ); ?>" data-paused="<?php esc_attr_e( 'Awaiting continuation', 'site-internals' ); ?>"><i class="wpi-c-dot" data-tone="<?php echo esc_attr( $state_tone ); ?>"></i> <?php echo esc_html( $state_label ); ?></span>
							<?php if ( $unavailable_stages > 0 ) : ?>
								<span class="wpi-c-badge" data-tone="warning"><span data-core-field="unavailable_stages"><?php echo esc_html( (string) $unavailable_stages ); ?></span> <?php esc_html_e( 'unavailable', 'site-internals' ); ?></span>
							<?php endif; ?>
						</div>
						<?php if ( '' !== $phase ) : ?>
							<button type="button" id="wpi-c-telemetry-toggle" class="wpi-c-btn" aria-expanded="false" data-open-label="<?php esc_attr_e( 'Telemetry ▾', 'site-internals' ); ?>" data-close-label="<?php esc_attr_e( 'Telemetry ▴', 'site-internals' ); ?>"><?php esc_html_e( 'Telemetry ▾', 'site-internals' ); ?></button>
						<?php endif; ?>
					</div>

					<?php if ( $active && $network && is_string( $session['scan_id'] ?? null ) ) : ?>
						<div class="wpi-c-session-live">
							<p class="wpi-core-phase"><strong><?php echo esc_html( CoreAuditView::phase( $phase ) ); ?></strong></p>
							<div class="wpi-core-progress" data-progress-phase="hash"<?php echo ( 'hash' !== $phase || 0 === $expected ) ? ' hidden' : ''; ?>>
								<span class="wpi-c-meta" id="wpi-core-progress-label"><?php echo esc_html( $processed . ' / ' . $expected ); ?></span>
								<progress id="wpi-core-progress-bar" max="<?php echo esc_attr( (string) max( 1, $expected ) ); ?>" value="<?php echo esc_attr( (string) $processed ); ?>"></progress>
							</div>
							<div class="wpi-c-session-actions">
								<button type="button" class="wpi-c-btn wpi-c-btn-accent" id="wpi-core-auto" hidden><?php esc_html_e( 'Resume scan', 'site-internals' ); ?></button>
								<button type="button" class="wpi-c-btn" id="wpi-core-pause" hidden><?php esc_html_e( 'Pause scan', 'site-internals' ); ?></button>
								<?php self::start_form( $session['scan_id'] ); ?>
									<button type="submit" name="wpi_group" value="core_audit_continue" class="wpi-c-btn"><?php esc_html_e( 'Next step', 'site-internals' ); ?></button>
								</form>
								<?php self::start_form( $session['scan_id'] ); ?>
									<button type="submit" name="wpi_group" value="core_audit_cancel" class="wpi-c-btn"><?php esc_html_e( 'Cancel scan', 'site-internals' ); ?></button>
								</form>
							</div>
							<p id="wpi-core-auto-status" class="wpi-c-meta" role="status" aria-live="polite"
								data-running="<?php esc_attr_e( 'Running next bounded step…', 'site-internals' ); ?>"
								data-waiting="<?php esc_attr_e( 'Waiting for the next permitted NVD request…', 'site-internals' ); ?>"
								data-paused="<?php esc_attr_e( 'Paused. Completed steps are saved.', 'site-internals' ); ?>"
								data-error="<?php esc_attr_e( 'Response not confirmed. Refresh to see the saved position before retrying.', 'site-internals' ); ?>"
								data-busy="<?php esc_attr_e( 'Another request is running. Progress is retained; try again after it finishes.', 'site-internals' ); ?>"
								data-session-changed="<?php esc_attr_e( 'The saved scan has changed. Refresh before continuing.', 'site-internals' ); ?>"
								data-no-progress="<?php esc_attr_e( 'The scanner made no progress in this step. Progress is retained; retry once or review the host limits.', 'site-internals' ); ?>"
								data-working-state-missing="<?php esc_attr_e( 'Required working data is missing. Previous reports are preserved; cancel and start a fresh scan if necessary.', 'site-internals' ); ?>"
								data-storage-unavailable="<?php esc_attr_e( 'The server could not save this step. Check diagnostic storage or server resource limits.', 'site-internals' ); ?>"
								data-capability="<?php esc_attr_e( 'The required permission is unavailable.', 'site-internals' ); ?>"
								data-auth="<?php esc_attr_e( 'Request rejected. Refresh to renew the WordPress session and nonce.', 'site-internals' ); ?>"
								data-http="<?php esc_attr_e( 'Unexpected HTTP response:', 'site-internals' ); ?>"
								data-step="<?php esc_attr_e( 'One step saved. Use Next step or Resume scan.', 'site-internals' ); ?>"></p>
						</div>
					<?php endif; ?>

					<?php if ( $stages ) : ?>
						<div class="wpi-c-pipeline" aria-label="<?php esc_attr_e( 'Deep scan stages', 'site-internals' ); ?>">
							<?php
							$stage_icons = array(
								'done'        => '✓',
								'unavailable' => '▲',
								'running'     => '●',
								'pending'     => '○',
							);
							foreach ( $stages as $idx => $st_def ) :
								$st_state = 'pending';
								$st_key   = $st_def[2];
								if ( $active ) {
									if ( $current_stage_idx >= 0 && $idx < $current_stage_idx ) {
										$st_state = 'done';
									} elseif ( $idx === $current_stage_idx ) {
										$st_state = 'running';
									}
								} elseif ( 'complete' === $phase ) {
									$st_state = 'done';
									if ( 'integrity' === $st_key && 0 === $expected && 0 === $inventory_entries ) {
										$st_state = 'unavailable';
									} elseif ( 'nvd' === $st_key && ! array_key_exists( 'nvd_received', $session ) ) {
										$st_state = 'unavailable';
									}
								} elseif ( $idx < $completed_stages ) {
									$st_state = 'done';
								}
								?>
								<div class="wpi-c-stage" data-state="<?php echo esc_attr( $st_state ); ?>">
									<span><span class="wpi-c-st-num"><?php echo esc_html( (string) ( $idx + 1 ) ); ?></span><?php echo esc_html( $st_def[0] ); ?></span>
									<span class="wpi-c-stage-icon" data-state="<?php echo esc_attr( $st_state ); ?>"><?php echo esc_html( $stage_icons[ $st_state ] ); ?></span>
								</div>
							<?php endforeach; ?>
						</div>
					<?php else : ?>
						<p class="wpi-c-panel-note" style="margin-bottom:12px;"><?php esc_html_e( 'Run a Deep scan from the top bar to capture full integrity, filesystem survey, and advisory pipeline telemetry.', 'site-internals' ); ?></p>
					<?php endif; ?>

					<dl class="wpi-c-stage-stats">
						<div><dt><?php esc_html_e( 'Saved steps', 'site-internals' ); ?></dt><dd data-core-field="saved_steps"><?php echo esc_html( (string) $saved_steps ); ?></dd></div>
						<div><dt><?php esc_html_e( 'Stages', 'site-internals' ); ?></dt><dd><span data-core-field="completed_stages"><?php echo esc_html( (string) $completed_stages ); ?></span><?php echo $total_stages > 0 ? ' / ' . esc_html( (string) $total_stages ) : ''; ?></dd></div>
						<div><dt><?php esc_html_e( 'Recorded', 'site-internals' ); ?></dt><dd><time data-core-field="updated_at"><?php echo esc_html( '' !== $phase ? DateDisplay::format( $session['updated_at'] ?? null ) : '—' ); ?></time></dd></div>
					</dl>

					<?php if ( '' !== $phase ) : ?>
						<div id="wpi-c-telemetry-body" class="wpi-c-telemetry-grid" hidden>
							<div><strong><?php esc_html_e( 'Filesystem survey:', 'site-internals' ); ?></strong> <span data-core-field="file_entries"><?php echo esc_html( number_format_i18n( $file_entries ) ); ?></span> <?php esc_html_e( 'paths', 'site-internals' ); ?></div>
							<div><strong><?php esc_html_e( 'Data read:', 'site-internals' ); ?></strong> <span data-core-bytes="file_bytes"><?php echo esc_html( $file_bytes_human ); ?></span> (<span data-core-field="file_bytes"><?php echo esc_html( number_format_i18n( $file_bytes ) ); ?></span> B)</div>
							<div><strong><?php esc_html_e( 'NVD lookup:', 'site-internals' ); ?></strong> <span data-core-field="nvd_received"><?php echo esc_html( (string) $nvd_received ); ?></span> / <span data-core-field="nvd_total"><?php echo esc_html( $nvd_total_label ); ?></span> (<span data-core-field="nvd_pages"><?php echo esc_html( (string) $nvd_pages ); ?></span> <?php esc_html_e( 'pages', 'site-internals' ); ?>)</div>
							<div><strong><?php esc_html_e( 'Core inventory:', 'site-internals' ); ?></strong> <span data-core-field="inventory_entries"><?php echo esc_html( number_format_i18n( $inventory_entries ) ); ?></span> <?php esc_html_e( 'unexpected', 'site-internals' ); ?></div>
							<div><strong><?php esc_html_e( 'Directories visited:', 'site-internals' ); ?></strong> <span data-core-field="file_dirs_done"><?php echo esc_html( number_format_i18n( $file_dirs_done ) ); ?></span></div>
							<div><strong><?php esc_html_e( 'Target version:', 'site-internals' ); ?></strong> <?php echo esc_html( 'WP ' . $wp_ver ); ?></div>
						</div>
					<?php endif; ?>
				</div>
			</section>

			<!-- 3-Tab Strip + Filter Toolbar -->
			<section class="wpi-c-card" style="overflow:hidden;">
				<div class="wpi-c-tab-bar">
					<div class="wpi-c-tabs" role="tablist" aria-label="<?php esc_attr_e( 'WordPress diagnostics views', 'site-internals' ); ?>">
						<button type="button" class="wpi-c-tab-btn" role="tab" aria-selected="true" data-wpi-c-tab="checks">
							<?php esc_html_e( 'Checks', 'site-internals' ); ?> <span class="wpi-c-tab-count"><?php echo esc_html( (string) $total ); ?></span>
						</button>
						<button type="button" class="wpi-c-tab-btn" role="tab" aria-selected="false" data-wpi-c-tab="baseline">
							<?php esc_html_e( 'Baseline Diagnostics', 'site-internals' ); ?> <span class="wpi-c-tab-count"><?php echo esc_html( (string) count( $baseline_entries ) ); ?></span>
						</button>
						<button type="button" class="wpi-c-tab-btn" role="tab" aria-selected="false" data-wpi-c-tab="reports">
							<?php esc_html_e( 'Saved Reports & History', 'site-internals' ); ?>
						</button>
					</div>
					<?php if ( current_user_can( 'view_site_health_checks' ) ) : ?>
						<a class="wpi-c-btn-ghost" href="<?php echo esc_url( admin_url( 'admin.php?page=wp-internals&wpi_view=health' ) ); ?>"><?php esc_html_e( 'Native connectivity checks →', 'site-internals' ); ?></a>
					<?php endif; ?>
				</div>

				<div class="wpi-c-toolbar" id="wpi-c-checks-toolbar">
					<div class="wpi-c-toolbar-left">
						<input type="search" id="wpi-c-search" class="wpi-c-input wpi-c-search" placeholder="<?php esc_attr_e( 'Find a check or measurement…', 'site-internals' ); ?>">
						<div class="wpi-c-seg" role="group" aria-label="<?php esc_attr_e( 'Filter checks', 'site-internals' ); ?>">
							<button type="button" aria-pressed="true" data-wpi-c-seg="all"><?php echo esc_html( sprintf( /* translators: %d: count. */ __( 'All (%d)', 'site-internals' ), $total ) ); ?></button>
							<button type="button" aria-pressed="false" data-wpi-c-seg="attention"><?php echo esc_html( sprintf( /* translators: %d: count. */ __( 'Attention (%d)', 'site-internals' ), $attention_count ) ); ?></button>
							<button type="button" aria-pressed="false" data-wpi-c-seg="unverified"><?php echo esc_html( sprintf( /* translators: %d: count. */ __( 'Unverified (%d)', 'site-internals' ), $unverified_count ) ); ?></button>
							<button type="button" aria-pressed="false" data-wpi-c-seg="info"><?php echo esc_html( sprintf( /* translators: %d: count. */ __( 'Info (%d)', 'site-internals' ), $info_count ) ); ?></button>
						</div>
						<button type="button" id="wpi-c-clear-domain" class="wpi-c-btn-ghost" hidden><?php esc_html_e( 'Clear domain filter ×', 'site-internals' ); ?></button>
					</div>
					<div class="wpi-c-toolbar-right">
						<button type="button" class="wpi-c-btn" data-wpi-c-expand-all><?php esc_html_e( 'Expand all', 'site-internals' ); ?></button>
						<button type="button" class="wpi-c-btn" data-wpi-c-collapse-all><?php esc_html_e( 'Collapse all', 'site-internals' ); ?></button>
					</div>
				</div>
			</section>

			<!-- Tab 1: Checks (Grouped Accordions) -->
			<section id="wpi-c-panel-checks" aria-label="<?php esc_attr_e( 'WordPress Core diagnostic checks', 'site-internals' ); ?>">
				<?php
				$grouped = array();
				foreach ( self::domains() as $d_key => $d_label ) {
					$grouped[ $d_key ] = array();
				}
				foreach ( $ordered as $rec ) {
					$grouped[ self::domain_key( $rec['check_id'] ) ][] = $rec;
				}
				foreach ( self::domains() as $d_key => $d_label ) :
					if ( empty( $grouped[ $d_key ] ) ) {
						continue;
					}
					?>
					<div data-wpi-c-group="<?php echo esc_attr( $d_key ); ?>">
						<div class="wpi-c-group-head">
							<span><?php echo esc_html( $d_label ); ?></span>
							<span data-wpi-c-group-count><?php echo esc_html( count( $grouped[ $d_key ] ) . ( 1 === count( $grouped[ $d_key ] ) ? ' check' : ' checks' ) ); ?></span>
						</div>
						<div class="wpi-c-acc-list">
							<?php foreach ( $grouped[ $d_key ] as $rec ) : ?>
								<?php
								$title       = CoreText::title( $rec['check_id'] );
								$desc        = CoreText::description( (string) ( $rec['code'] ?? '' ) );
								$raw_status  = (string) ( $rec['status'] ?? 'not_verified' );
								$bucket      = self::filter_bucket( $raw_status );
								$measured_at = (string) ( $rec['measured_at'] ?? '' );
								$st_meta     = self::status_meta( $raw_status, '' === $measured_at );
								$rows        = DiagnosticPresentation::rows( $rec );
								$available   = array_values(
									array_filter(
										$rows,
										static function ( $r ) {
											return ! empty( $r[3] );
										}
									)
								);
								$unavailable = array_values(
									array_filter(
										$rows,
										static function ( $r ) {
											return empty( $r[3] );
										}
									)
								);
								$metric      = self::header_metric( $rec, $available );
								$search_blob = $title . ' ' . $desc . ' ' . $d_label . ' ' . $rec['check_id'];
								foreach ( $available as $ar ) {
									$search_blob .= ' ' . $ar[0] . ' ' . $ar[1];
								}
								?>
								<details class="wpi-c-acc-item" data-wpi-c-check data-domain="<?php echo esc_attr( $d_key ); ?>" data-filter-status="<?php echo esc_attr( $bucket ); ?>" data-status="<?php echo esc_attr( 'attention' === $bucket ? 'warning' : $bucket ); ?>" data-search="<?php echo esc_attr( $search_blob ); ?>">
									<summary class="wpi-c-acc-trigger">
										<i class="wpi-c-dot" data-tone="<?php echo esc_attr( $st_meta['tone'] ); ?>"></i>
										<span class="wpi-c-acc-title"><?php echo esc_html( $title ); ?></span>
										<span class="wpi-c-acc-takeaway"><?php echo esc_html( wp_strip_all_tags( $desc ) ); ?></span>
										<span class="wpi-c-acc-right">
											<span class="wpi-c-acc-metric"><?php echo esc_html( $metric['value'] ); ?> <span><?php echo esc_html( $metric['unit'] ); ?></span></span>
											<span class="wpi-c-badge" data-tone="<?php echo esc_attr( $st_meta['tone'] ); ?>"><?php echo esc_html( $st_meta['label'] ); ?></span>
										</span>
										<svg class="wpi-c-acc-chev" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M9 18l6-6-6-6"/></svg>
									</summary>
									<div class="wpi-c-acc-body">
										<div class="wpi-c-acc-summary" data-tone="<?php echo esc_attr( $st_meta['tone'] ); ?>">
											<strong><?php echo esc_html( $st_meta['label'] . ' — ' . $title ); ?></strong>
											<?php echo esc_html( $desc ); ?>
										</div>

										<?php if ( $available ) : ?>
											<div>
												<div class="wpi-c-kv-title">
													<span><?php esc_html_e( 'Measurements', 'site-internals' ); ?></span>
													<span><?php echo esc_html( sprintf( /* translators: %d: count. */ __( '%d available', 'site-internals' ), count( $available ) ) ); ?></span>
												</div>
												<table class="wpi-c-kv-table">
													<tbody>
														<?php foreach ( $available as $row ) : ?>
															<tr>
																<td class="wpi-c-kv-name"><?php echo esc_html( (string) $row[0] ); ?></td>
																<td class="wpi-c-kv-val">
																	<span style="display:inline-flex;align-items:center;gap:6px;">
																		<i class="wpi-c-dot" data-tone="<?php echo esc_attr( self::value_tone( (string) $row[1] ) ); ?>"></i>
																		<?php echo esc_html( (string) $row[1] ); ?>
																	</span>
																</td>
																<td class="wpi-c-kv-note"><?php echo esc_html( (string) $row[2] ); ?></td>
															</tr>
														<?php endforeach; ?>
													</tbody>
												</table>
											</div>
										<?php endif; ?>

										<?php if ( $unavailable ) : ?>
											<details class="wpi-c-dev-panel">
												<summary class="wpi-c-dev-toggle">
													<span class="wpi-c-dev-toggle-left">
														<svg class="wpi-c-dev-chev" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M9 18l6-6-6-6"/></svg>
														<?php echo esc_html( sprintf( /* translators: %d: count. */ __( 'Not available / not verified (%d)', 'site-internals' ), count( $unavailable ) ) ); ?>
													</span>
												</summary>
												<div class="wpi-c-dev-body">
													<table class="wpi-c-kv-table">
														<tbody>
															<?php foreach ( $unavailable as $row ) : ?>
																<tr>
																	<td class="wpi-c-kv-name"><?php echo esc_html( (string) $row[0] ); ?></td>
																	<td class="wpi-c-kv-val"><i class="wpi-c-dot" data-tone="muted"></i> <?php echo esc_html( (string) $row[1] ); ?></td>
																	<td class="wpi-c-kv-note"><?php echo esc_html( (string) $row[2] ); ?></td>
																</tr>
															<?php endforeach; ?>
														</tbody>
													</table>
												</div>
											</details>
										<?php endif; ?>

										<div class="wpi-c-acc-foot">
											<span class="wpi-c-meta"><?php echo esc_html( '' !== (string) ( $rec['measured_at'] ?? '' ) ? sprintf( /* translators: %s: timestamp. */ __( 'Recorded %s · WordPress site', 'site-internals' ), DateDisplay::format( $rec['measured_at'] ) ) : __( 'Not run yet', 'site-internals' ) ); ?></span>
											<div class="wpi-c-acc-links">
												<?php CoreAuditView::links( $rec ); ?>
											</div>
										</div>

										<!-- Developer details hairline drawer -->
										<details class="wpi-c-dev-panel">
											<summary class="wpi-c-dev-toggle">
												<span class="wpi-c-dev-toggle-left">
													<svg class="wpi-c-dev-chev" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M9 18l6-6-6-6"/></svg>
													<?php esc_html_e( 'Developer details', 'site-internals' ); ?>
												</span>
												<span class="wpi-c-meta"><?php echo esc_html( $rec['check_id'] . ' · ' . ( $rec['code'] ?? '' ) ); ?></span>
											</summary>
											<div class="wpi-c-dev-body">
												<dl class="wpi-c-dev-meta-grid">
													<div><dt><?php esc_html_e( 'Check', 'site-internals' ); ?></dt><dd><?php echo esc_html( (string) ( $rec['check_id'] ?? '' ) ); ?></dd></div>
													<div><dt><?php esc_html_e( 'Result code', 'site-internals' ); ?></dt><dd><?php echo esc_html( (string) ( $rec['code'] ?? '' ) ); ?></dd></div>
													<div><dt><?php esc_html_e( 'Source', 'site-internals' ); ?></dt><dd><?php echo esc_html( (string) ( $rec['source'] ?? '' ) ); ?></dd></div>
													<div><dt><?php esc_html_e( 'Scope', 'site-internals' ); ?></dt><dd><?php echo esc_html( (string) ( $rec['scope'] ?? '' ) ); ?></dd></div>
													<div><dt><?php esc_html_e( 'Confidence', 'site-internals' ); ?></dt><dd><?php echo esc_html( (string) ( $rec['confidence'] ?? '' ) ); ?></dd></div>
												</dl>
												<div class="wpi-c-json-wrap" data-wpi-c-json>
													<div class="wpi-c-json-bar">
														<span><?php esc_html_e( 'Raw evidence (JSON)', 'site-internals' ); ?></span>
														<span class="wpi-c-json-actions">
															<button type="button" aria-pressed="true" data-wpi-c-json-mode="pretty"><?php esc_html_e( 'Pretty', 'site-internals' ); ?></button>
															<button type="button" aria-pressed="false" data-wpi-c-json-mode="compact"><?php esc_html_e( 'Compact', 'site-internals' ); ?></button>
															<button type="button" data-wpi-c-json-copy data-copied="<?php esc_attr_e( 'Copied', 'site-internals' ); ?>"><?php esc_html_e( 'Copy JSON', 'site-internals' ); ?></button>
														</span>
													</div>
													<pre class="wpi-c-dev-pre"><?php echo esc_html( (string) ( $rec['evidence'] ?? '{}' ) ); ?></pre>
												</div>
											</div>
										</details>
									</div>
								</details>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endforeach; ?>
				<div id="wpi-c-checks-empty" class="wpi-c-card wpi-c-panel-pad" style="text-align:center;" hidden>
					<span class="wpi-c-panel-note"><?php esc_html_e( 'No checks match this filter.', 'site-internals' ); ?></span>
					<button type="button" class="wpi-c-btn" style="margin-inline-start:8px;" data-wpi-c-reset><?php esc_html_e( 'Reset filters', 'site-internals' ); ?></button>
				</div>
			</section>

			<!-- Tab 2: Baseline Diagnostics -->
			<section id="wpi-c-panel-baseline" hidden aria-label="<?php esc_attr_e( 'Baseline Diagnostics', 'site-internals' ); ?>">
				<div id="wpi-core-baseline" class="wpi-c-card" style="overflow:hidden;margin-block-end:10px;">
					<div class="wpi-c-panel-pad" style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-end;gap:14px;">
						<div>
							<h3 class="wpi-c-panel-title" style="font-size:15px;"><?php esc_html_e( 'Baseline Diagnostics', 'site-internals' ); ?></h3>
							<p class="wpi-c-panel-note" style="margin-top:3px;"><?php esc_html_e( 'Earlier eight baseline checks plus a six-file sample for limited core integrity comparison. Existing records are retained.', 'site-internals' ); ?></p>
						</div>
						<div style="display:flex;gap:8px;flex-wrap:wrap;">
							<?php self::start_form(); ?>
								<button type="submit" name="wpi_group" value="core" class="wpi-c-btn wpi-c-btn-accent"><?php esc_html_e( 'Run baseline diagnostics', 'site-internals' ); ?></button>
							</form>
							<?php self::start_form(); ?>
								<button type="submit" name="wpi_group" value="integrity" class="wpi-c-btn"><?php esc_html_e( 'Verify sample files', 'site-internals' ); ?></button>
							</form>
						</div>
					</div>
					<dl class="wpi-c-baseline-strip">
						<div><dt><?php esc_html_e( 'Latest recorded', 'site-internals' ); ?></dt><dd><?php echo esc_html( '' !== $baseline_latest ? DateDisplay::format( $baseline_latest ) : __( 'Not recorded', 'site-internals' ) ); ?></dd></div>
						<div><dt><?php esc_html_e( 'Recorded checks', 'site-internals' ); ?></dt><dd><?php echo esc_html( number_format_i18n( count( $baseline_entries ) ) ); ?> <span><?php esc_html_e( '(8 baseline + sample)', 'site-internals' ); ?></span></dd></div>
						<div><dt><?php esc_html_e( 'Measurements', 'site-internals' ); ?></dt><dd><?php echo esc_html( number_format_i18n( $baseline_measurements ) ); ?> <span><?php echo esc_html( sprintf( /* translators: %d: count. */ __( 'across %d checks', 'site-internals' ), count( $baseline_entries ) ) ); ?></span></dd></div>
					</dl>
					<div class="wpi-c-toolbar">
						<div class="wpi-c-toolbar-left">
							<input type="search" id="wpi-c-baseline-search" class="wpi-c-input wpi-c-search" placeholder="<?php esc_attr_e( 'Find a baseline check…', 'site-internals' ); ?>">
							<div class="wpi-c-seg" role="group" aria-label="<?php esc_attr_e( 'Filter baseline checks', 'site-internals' ); ?>">
								<button type="button" aria-pressed="true" data-wpi-c-bseg="all"><?php echo esc_html( sprintf( /* translators: %d: count. */ __( 'All (%d)', 'site-internals' ), count( $baseline_entries ) ) ); ?></button>
								<button type="button" aria-pressed="false" data-wpi-c-bseg="healthy"><?php echo esc_html( sprintf( /* translators: %d: count. */ __( 'Healthy (%d)', 'site-internals' ), $baseline_counts['healthy'] ) ); ?></button>
								<button type="button" aria-pressed="false" data-wpi-c-bseg="info"><?php echo esc_html( sprintf( /* translators: %d: count. */ __( 'Info (%d)', 'site-internals' ), $baseline_counts['info'] ) ); ?></button>
								<button type="button" aria-pressed="false" data-wpi-c-bseg="not_verified"><?php echo esc_html( sprintf( /* translators: %d: count. */ __( 'Not verified (%d)', 'site-internals' ), $baseline_counts['not_verified'] ) ); ?></button>
							</div>
						</div>
						<div class="wpi-c-toolbar-right">
							<button type="button" class="wpi-c-btn" data-wpi-c-baseline-expand><?php esc_html_e( 'Expand all', 'site-internals' ); ?></button>
							<button type="button" class="wpi-c-btn" data-wpi-c-baseline-collapse><?php esc_html_e( 'Collapse all', 'site-internals' ); ?></button>
						</div>
					</div>
				</div>

				<?php if ( $baseline_entries ) : ?>
					<div class="wpi-c-acc-list">
						<?php foreach ( $baseline_entries as $entry ) : ?>
							<?php
							$brec   = $entry['record'];
							$brows  = $entry['rows'];
							$btitle = CoreText::title( $brec['check_id'] );
							$bdesc  = CoreText::description( (string) ( $brec['code'] ?? '' ) );
							$bmeta  = $baseline_labels[ $entry['status'] ];
							?>
							<details class="wpi-c-acc-item" data-wpi-c-baseline-item data-baseline-status="<?php echo esc_attr( $entry['bucket'] ); ?>" data-search="<?php echo esc_attr( $btitle . ' ' . $bdesc . ' ' . $brec['check_id'] ); ?>">
								<summary class="wpi-c-acc-trigger">
									<i class="wpi-c-dot" data-tone="<?php echo esc_attr( $bmeta[1] ); ?>"></i>
									<span class="wpi-c-acc-title"><?php echo esc_html( $btitle ); ?></span>
									<span class="wpi-c-acc-takeaway"><?php echo esc_html( sprintf( /* translators: %s: timestamp. */ __( 'Recorded %s', 'site-internals' ), DateDisplay::format( $brec['measured_at'] ?? null ) ) ); ?></span>
									<span class="wpi-c-acc-right">
										<span class="wpi-c-acc-metric"><?php echo esc_html( (string) count( $brows ) ); ?> <span><?php esc_html_e( 'metrics', 'site-internals' ); ?></span></span>
										<span class="wpi-c-badge" data-tone="<?php echo esc_attr( $bmeta[1] ); ?>"><?php echo esc_html( $bmeta[0] ); ?></span>
									</span>
									<svg class="wpi-c-acc-chev" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M9 18l6-6-6-6"/></svg>
								</summary>
								<div class="wpi-c-acc-body">
									<div class="wpi-c-acc-summary" data-tone="<?php echo esc_attr( $bmeta[1] ); ?>">
										<strong><?php echo esc_html( $bmeta[0] . ' — ' . $btitle ); ?></strong>
										<?php echo esc_html( $bdesc ); ?>
									</div>
									<?php if ( $brows ) : ?>
										<div>
											<div class="wpi-c-kv-title">
												<span><?php esc_html_e( 'Measurements', 'site-internals' ); ?></span>
												<span><?php echo esc_html( sprintf( /* translators: %d: count. */ __( '%d recorded', 'site-internals' ), count( $brows ) ) ); ?></span>
											</div>
											<table class="wpi-c-kv-table">
												<tbody>
													<?php foreach ( $brows as $brow ) : ?>
														<tr>
															<td class="wpi-c-kv-name"><?php echo esc_html( (string) $brow[0] ); ?></td>
															<td class="wpi-c-kv-val"><i class="wpi-c-dot" data-tone="<?php echo esc_attr( self::value_tone( (string) $brow[1] ) ); ?>"></i> <?php echo esc_html( (string) $brow[1] ); ?></td>
															<td class="wpi-c-kv-note"><?php echo esc_html( (string) $brow[2] ); ?></td>
														</tr>
													<?php endforeach; ?>
												</tbody>
											</table>
										</div>
									<?php endif; ?>
									<details class="wpi-c-dev-panel">
										<summary class="wpi-c-dev-toggle">
											<span class="wpi-c-dev-toggle-left">
												<svg class="wpi-c-dev-chev" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M9 18l6-6-6-6"/></svg>
												<?php esc_html_e( 'Technical details', 'site-internals' ); ?>
											</span>
											<span class="wpi-c-meta"><?php echo esc_html( $brec['check_id'] . ' · ' . ( $brec['code'] ?? '' ) ); ?></span>
										</summary>
										<div class="wpi-c-dev-body">
											<dl class="wpi-c-dev-meta-grid" data-cols="3">
												<div><dt><?php esc_html_e( 'Check ID', 'site-internals' ); ?></dt><dd><?php echo esc_html( (string) $brec['check_id'] ); ?></dd></div>
												<div><dt><?php esc_html_e( 'Result code', 'site-internals' ); ?></dt><dd><?php echo esc_html( (string) ( $brec['code'] ?? '' ) ); ?></dd></div>
												<div><dt><?php esc_html_e( 'Recorded status', 'site-internals' ); ?></dt><dd><?php echo esc_html( (string) ( $brec['status'] ?? '' ) ); ?></dd></div>
											</dl>
										</div>
									</details>
								</div>
							</details>
						<?php endforeach; ?>
					</div>
					<div id="wpi-c-baseline-empty" class="wpi-c-card wpi-c-panel-pad" style="text-align:center;" hidden>
						<span class="wpi-c-panel-note"><?php esc_html_e( 'No baseline checks match this filter.', 'site-internals' ); ?></span>
						<button type="button" class="wpi-c-btn" style="margin-inline-start:8px;" data-wpi-c-baseline-reset><?php esc_html_e( 'Reset', 'site-internals' ); ?></button>
					</div>
				<?php else : ?>
					<div class="wpi-c-card wpi-c-panel-pad"><p class="wpi-c-panel-note"><?php esc_html_e( 'No baseline or sampled verification records yet.', 'site-internals' ); ?></p></div>
				<?php endif; ?>
			</section>

			<!-- Tab 3: Saved Reports & History -->
			<section id="wpi-c-panel-reports" hidden aria-label="<?php esc_attr_e( 'Saved Reports & History', 'site-internals' ); ?>">
				<div class="wpi-c-card wpi-c-panel-pad" style="margin-block-end:12px;">
					<div class="wpi-c-panel-eyebrow">
						<div>
							<h3 class="wpi-c-panel-title"><?php esc_html_e( 'Saved Reports & Recorded History', 'site-internals' ); ?></h3>
							<p class="wpi-c-panel-note" style="margin-top:2px;"><?php esc_html_e( 'Up to 20 saved runs per check category are retained locally. Older records are snapshots, not live assessments.', 'site-internals' ); ?></p>
						</div>
						<a class="wpi-c-btn" href="<?php echo esc_url( admin_url( 'admin.php?page=wp-internals&wpi_view=findings&wpi_tab=history&wpi_area=core' ) ); ?>"><?php esc_html_e( 'Open full history →', 'site-internals' ); ?></a>
					</div>
					<table class="wpi-c-kv-table">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Report slot', 'site-internals' ); ?></th>
								<th><?php esc_html_e( 'Description', 'site-internals' ); ?></th>
								<th style="text-align:right;"><?php esc_html_e( 'Action', 'site-internals' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php
							$report_slots = array(
								array( __( 'Advanced security & account privileges', 'site-internals' ), __( 'Stored privileges, authentication constants, and policy checks.', 'site-internals' ), 'security_latest', 'core.audit_security' ),
								array( __( 'Core advisories (WPVulnerability + NVD)', 'site-internals' ), __( 'Known WordPress core vulnerabilities and provider records.', 'site-internals' ), 'vulnerabilities', 'core.audit_vulnerabilities' ),
								array( __( 'Filesystem permissions & changes', 'site-internals' ), __( 'Recursive core survey, permissions, and file-change summary.', 'site-internals' ), 'file_latest', 'core.audit_permissions' ),
								array( __( 'Core integrity checksums', 'site-internals' ), __( 'Expected vs verified core checksum comparison results.', 'site-internals' ), 'integrity', 'core.audit_integrity' ),
								array( __( 'Scheduled tasks & Cron test', 'site-internals' ), __( 'Core cron snapshot and isolated callback execution test.', 'site-internals' ), 'cron', 'core.audit_cron' ),
								array( __( 'Update offers', 'site-internals' ), __( 'Latest WordPress.org release offers recorded.', 'site-internals' ), 'updates', 'core.audit_version' ),
								array( __( 'Internal function tests', 'site-internals' ), __( 'Synthetic JSON, blocks, cache, and media resize fixtures.', 'site-internals' ), 'functions', 'core.audit_functionality' ),
							);
							foreach ( $report_slots as $slot ) :
								?>
								<tr>
									<td class="wpi-c-kv-name"><?php echo esc_html( $slot[0] ); ?></td>
									<td class="wpi-c-kv-note"><?php echo esc_html( $slot[1] ); ?></td>
									<td style="text-align:right;white-space:nowrap;">
										<a class="wpi-c-btn" href="<?php echo esc_url( self::detail_url( $slot[2], $slot[3] ) ); ?>"><?php esc_html_e( 'View report', 'site-internals' ); ?></a>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>

				<?php
				if ( ! ( RequestInput::get( 'wpi_core_preview', '' ) === '1' && RequestInput::get( 'wpi_detail', '' ) === 'vulnerabilities' ) ) {
					CoreAuditView::details( $audit_state );
				}
				?>
			</section>

			<!-- Quiet Collapsible Scan Modes & Privacy Card -->
			<div class="wpi-c-card" style="overflow:hidden;">
				<button type="button" id="wpi-c-privacy-toggle" class="wpi-c-privacy-toggle" aria-expanded="false">
					<span>▸ <?php esc_html_e( 'Scan modes, data limits & privacy', 'site-internals' ); ?></span>
					<span class="wpi-c-meta"><?php esc_html_e( 'Zero site content or credentials sent', 'site-internals' ); ?></span>
				</button>
				<div id="wpi-c-privacy-body" class="wpi-c-privacy-grid" hidden>
					<div><strong><?php esc_html_e( 'Quick check', 'site-internals' ); ?></strong><?php esc_html_e( 'Eleven local categories in two bounded groups. No external requests or recursive file scan.', 'site-internals' ); ?></div>
					<div><strong><?php esc_html_e( 'Deep scan', 'site-internals' ); ?></strong><?php esc_html_e( 'Runs local checks, security policies, updates, checksums, recursive filesystem survey, and core advisories in bounded steps.', 'site-internals' ); ?></div>
					<div><strong><?php esc_html_e( 'Custom check', 'site-internals' ); ?></strong><?php esc_html_e( 'Pick one category to re-verify on demand. Integrity and advisory checks contact external services.', 'site-internals' ); ?></div>
					<div><strong><?php esc_html_e( 'Privacy', 'site-internals' ); ?></strong><?php esc_html_e( 'WordPress.org receives core version & locale. WPVulnerability and NVD receive only the version/product identifier. Opening this page runs no checks.', 'site-internals' ); ?></div>
				</div>
			</div>
		</div>
		<?php
	}
}
