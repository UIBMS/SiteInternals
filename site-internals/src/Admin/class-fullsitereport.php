<?php
/**
 * Full site report definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
require_once dirname( __DIR__ ) . '/Modules/class-state.php';

require_once __DIR__ . '/class-datedisplay.php';
require_once __DIR__ . '/class-monitoringpreferences.php';
require_once dirname( __DIR__ ) . '/Support/class-requestinput.php';
use UIBMS\WPInternals\Support\RequestInput;
use UIBMS\WPInternals\Diagnostics\Service;
use UIBMS\WPInternals\Diagnostics\DatabaseMaintenance;
use UIBMS\WPInternals\Diagnostics\AutoloadManager;
use UIBMS\WPInternals\Optimization\PolicySettings;
use UIBMS\WPInternals\Optimization\Settings;

/** One authenticated, recorded-evidence report builder. No scanner, persistence or remote request. */
final class FullSiteReport {

	/**
	 * Groups.
	 *
	 * @return array
	 */
	private static function groups(): array {
		$groups    = array(
			__( 'WordPress', 'site-internals' )      => array(
				'core'         => __( 'Core diagnostics', 'site-internals' ),
				'frontend'     => __( 'Frontend diagnostics', 'site-internals' ),
				'optimization' => __( 'Core optimisation', 'site-internals' ),
				'security'     => __( 'WordPress Security', 'site-internals' ),
			),
			__( 'Infrastructure', 'site-internals' ) => array(
				'server'   => __( 'Server environment', 'site-internals' ),
				'php'      => __( 'PHP diagnostics', 'site-internals' ),
				'database' => __( 'Database diagnostics', 'site-internals' ),
				'cache'    => __( 'Cache diagnostics', 'site-internals' ),
			),
			__( 'Site Health', 'site-internals' )    => array(
				'health'      => __( 'Native Site Health', 'site-internals' ),
				'findings'    => __( 'Findings', 'site-internals' ),
				'maintenance' => __( 'Maintenance history', 'site-internals' ),
				'comparison'  => __( 'Historical comparison', 'site-internals' ),
			),
		);
		$available = \UIBMS\WPInternals\Modules\State::availability();
		$owners    = array(
			'server'     => 'infrastructure',
			'cache'      => 'infrastructure',
			'comparison' => 'history',
			'findings'   => 'report',
		);
		foreach ( $groups as $title => $items ) {
			foreach ( array_keys( $items ) as $id ) {
				if ( 'available' !== ( $available[ $owners[ $id ] ?? $id ] ?? null ) ) {
					unset( $groups[ $title ][ $id ] );
				}
			}
		}
		return array_filter( $groups );
	}

	/**
	 * Permitted.
	 *
	 * @return bool
	 */
	private static function permitted(): bool {
		return current_user_can( 'manage_options' ) && current_user_can( 'view_site_health_checks' ) && \UIBMS\WPInternals\Modules\State::allows( 'view', 'report' );
	}

	/**
	 * Sections.
	 *
	 * @return array
	 */
	private static function sections(): array {
		$all = array();
		foreach ( self::groups() as $items ) {
			$all += $items;
		}
		return $all;
	}

	/**
	 * Records.
	 *
	 * @return array
	 */
	private static function records(): array {
		require_once dirname( __DIR__ ) . '/Diagnostics/class-service.php';
		$view    = Service::read();
		$records = array();
		$seen    = array();
		foreach ( $view['findings'] as $row ) {
			if ( isset( $seen[ $row['check_id'] ] ) ) {
				continue;
			}
			$seen[ $row['check_id'] ] = true;
			$records[]                = $row;
		}
		return array( $view['storage'], $records );
	}

	/**
	 * Group.
	 *
	 * @param string $id Id.
	 * @return string
	 */
	private static function group( string $id ): string {
		if ( strpos( $id, 'runtime.' ) === 0 ) {
			return 'php';
		}
		if ( strpos( $id, 'database.' ) === 0 ) {
			return 'database';
		}
		if ( strpos( $id, 'health.' ) === 0 ) {
			return 'health';
		}
		return 'core';
	}

	/**
	 * Status.
	 *
	 * @param string $state State.
	 * @return string
	 */
	private static function status( string $state ): string {
		$map = array(
			'healthy'      => __( 'Healthy', 'site-internals' ),
			'information'  => __( 'Information', 'site-internals' ),
			'optimization' => __( 'Opportunity', 'site-internals' ),
			'warning'      => __( 'Needs attention', 'site-internals' ),
			'critical'     => __( 'Critical', 'site-internals' ),
			'restricted'   => __( 'Restricted', 'site-internals' ),
			'not_verified' => __( 'Not verified', 'site-internals' ),
		);
		return $map[ $state ] ?? __( 'Not verified', 'site-internals' );
	}

	/**
	 * Item.
	 *
	 * @param string $title Title.
	 * @param string $status Status.
	 * @param string $date Date.
	 * @param string $description Description.
	 * @param array  $facts Facts.
	 * @return array
	 */
	private static function item( string $title, string $status, string $date, string $description, array $facts = array() ): array {
		return array(
			'title'       => $title,
			'status'      => $status,
			'recorded'    => $date,
			'description' => $description,
			'facts'       => $facts,
		);
	}

	/**
	 * Fact.
	 *
	 * @param string $label Label.
	 * @param string $value Value.
	 * @param string $note Note.
	 * @return array
	 */
	private static function fact( string $label, string $value, string $note = '' ): array {
		return array(
			'label' => $label,
			'value' => $value,
			'note'  => $note,
		);
	}

	/**
	 * Diagnostic.
	 *
	 * @param array  $row Row.
	 * @param string $level Level.
	 * @param bool   $technical Technical.
	 * @return array
	 */
	private static function diagnostic( array $row, string $level, bool $technical ): array {
		require_once __DIR__ . '/class-coretext.php';
		require_once __DIR__ . '/class-runtimetext.php';
		require_once __DIR__ . '/class-databasetext.php';
		require_once __DIR__ . '/class-healthtext.php';
		require_once __DIR__ . '/class-evidencetext.php';
		require_once __DIR__ . '/class-diagnosticpresentation.php';
		$id          = $row['check_id'];
		$group       = self::group( $id );
		$class       = array(
			'core'     => CoreText::class,
			'php'      => RuntimeText::class,
			'database' => DatabaseText::class,
			'health'   => HealthText::class,
		)[ $group ];
		$description = $class::description( 'core' === $group ? $row['code'] : $row );
		$facts       = array();
		// Presentation formatter only accepts registered numeric/boolean measurements.
		// Never export raw JSON, arbitrary strings, paths, URLs, IDs or secret values.
		if ( ( 'executive' !== $level || $technical ) && ! in_array( $row['status'], array( 'restricted', 'not_verified' ), true ) ) {
			foreach ( DiagnosticPresentation::rows( $row ) as $f ) {
				$facts[] = self::fact( $f[0], $f[1], $technical ? $f[2] : '' );
			}
		}
		if ( $technical ) {
			foreach ( array(
				'check_id'   => __( 'Check identifier', 'site-internals' ),
				'source'     => __( 'Source', 'site-internals' ),
				'scope'      => __( 'Scope', 'site-internals' ),
				'confidence' => __( 'Confidence', 'site-internals' ),
				'code'       => __( 'Result code', 'site-internals' ),
			) as $key => $label ) {
				$value = $row[ $key ] ?? '';
				if ( is_string( $value ) && preg_match( '/\A[a-zA-Z0-9_.-]{1,96}\z/D', $value ) ) {
					$facts[] = self::fact( $label, $value );
				}
			}
		}
		return self::item( $class::title( $id ), self::status( $row['status'] ), DateDisplay::format( $row['measured_at'] ), '' !== $description ? $description : __( 'No verified conclusion is available for this check.', 'site-internals' ), $facts );
	}

	/**
	 * Optimizations.
	 *
	 * @return array|null
	 */
	private static function optimizations(): ?array {
		if ( is_multisite() ) {
			return null;
		}
		require_once dirname( __DIR__ ) . '/Optimization/class-policysettings.php';
		$config = PolicySettings::read()['core'];
		$facts  = array();
		$labels = array(
			'emoji'           => __( 'Legacy emoji assets', 'site-internals' ),
			'embeds'          => __( 'Unused embeds', 'site-internals' ),
			'dashicons'       => __( 'Dashicons', 'site-internals' ),
			'migrate'         => __( 'jQuery Migrate', 'site-internals' ),
			'blocks'          => __( 'Conditional block assets', 'site-internals' ),
			'global_styles'   => __( 'Global block styles', 'site-internals' ),
			'revisions'       => __( 'Post revisions', 'site-internals' ),
			'autosave'        => __( 'Autosave interval', 'site-internals' ),
			'heartbeat_admin' => __( 'Administration Heartbeat', 'site-internals' ),
			'heartbeat_front' => __( 'Frontend Heartbeat', 'site-internals' ),
		);
		foreach ( $labels as $key => $label ) {
			$value   = $config['rules'][ $key ] ?? null;
			$facts[] = self::fact(
				$label,
				null === $value ? __( 'Disabled', 'site-internals' ) : ( '1' === $value ? __( 'Configured', 'site-internals' ) : sprintf(
					/* translators: Saved optimizer rule value, such as a revision count or interval. */
					__( 'Configured: %s', 'site-internals' ),
					$value
				) )
			);
		}
		$facts[] = self::fact( __( 'Paused', 'site-internals' ), $config['paused'] ? __( 'Yes', 'site-internals' ) : __( 'No', 'site-internals' ) );
		$facts[] = self::fact( __( 'Emergency bypass', 'site-internals' ), Settings::bypass() ? __( 'Enabled', 'site-internals' ) : __( 'Disabled', 'site-internals' ) );
		return self::item( __( 'Saved Core optimisation configuration', 'site-internals' ), __( 'Current settings', 'site-internals' ), DateDisplay::format( time() ), __( 'Configured rules are not proof of execution or performance gain. Runtime eligibility and scope may restrict their application.', 'site-internals' ), $facts );
	}

	/**
	 * Security.
	 *
	 * @return array|null
	 */
	private static function security(): ?array {
		if ( is_multisite() ) {
			return null;
		}
		require_once __DIR__ . '/class-securityview.php';
		$state  = \UIBMS\WPInternals\Security\Policy::read();
		$intact = \UIBMS\WPInternals\Security\ServerRules::matches( $state );
		$facts  = array();
		foreach ( SecurityView::catalogue() as $items ) {
			foreach ( $items as $id => $item ) {
						$server    = in_array( $id, \UIBMS\WPInternals\Security\ServerRules::ids(), true );
						$effective = \UIBMS\WPInternals\Security\Policy::effective( $state, $id ) && ( ! $server || $intact );
						$value     = ! isset( $state['rules'][ $id ] ) ? __( 'Disabled', 'site-internals' ) : ( $effective ? ( $server ? __( 'Managed rule present; not continuously verified', 'site-internals' ) : __( 'Configured; not verified', 'site-internals' ) ) : __( 'Configured; enforcement not confirmed', 'site-internals' ) );
						$facts[]   = self::fact( $item[0], $value );
			}
		}
		return self::item( __( 'Saved security configuration', 'site-internals' ), __( 'Current settings', 'site-internals' ), DateDisplay::format( time() ), __( 'Settings and managed rule presence are not a complete security verification. Private login and asset routes, client identifiers and configuration secrets are omitted.', 'site-internals' ), $facts );
	}

	/**
	 * Maintenance.
	 *
	 * @return array
	 */
	private static function maintenance(): array {
		require_once dirname( __DIR__ ) . '/Diagnostics/class-databasemaintenance.php';
		require_once dirname( __DIR__ ) . '/Diagnostics/class-autoloadmanager.php';
		$items = array();
		foreach ( DatabaseMaintenance::history() as $r ) {
			$items[] = self::item( __( 'Database maintenance', 'site-internals' ) . ' — ' . str_replace( '_', ' ', $r['operation'] ), str_replace( '_', ' ', $r['state'] ), DateDisplay::format( $r['at'] ), __( 'Recorded operation outcome; not a new verification.', 'site-internals' ), array( self::fact( __( 'Requested', 'site-internals' ), (string) $r['requested'] ), self::fact( __( 'Completed', 'site-internals' ), (string) $r['done'] ) ) );
		}
		// The native reader limits autoload history to the current administrator.
		try {
			foreach ( AutoloadManager::view()['history'] as $r ) {
				$items[] = self::item( __( 'Autoload change', 'site-internals' ), $r['status'], DateDisplay::format( $r['at'] ), __( 'Recorded flag change; option names, payloads and recovery credentials are omitted.', 'site-internals' ), array( self::fact( __( 'Stored payload size', 'site-internals' ), size_format( $r['bytes'], 1 ) ) ) );
			}
		} catch ( \Throwable $error ) {
			/* Non-fatal fallback; keep caller resilient. */ unset( $error ); }
		return $items;
	}

	/**
	 * Notice.
	 *
	 * @param string $id Id.
	 * @return string
	 */
	private static function notice( string $id ): string {
		$messages = array(
			'frontend'   => __( 'Frontend analyses are temporary and not retained. No page was requested for this report.', 'site-internals' ),
			'server'     => __( 'Live infrastructure samples are not retained. The report includes current environment metadata and the last scan summary when fresh.', 'site-internals' ),
			'cache'      => __( 'Cache connection tests and live statistics are not retained. The object-cache flag alone does not establish cache health.', 'site-internals' ),
			'comparison' => __( 'At most one recent check per diagnostic area (five total) is compared against retained manual web evidence within a short read budget. Incomparable or absent evidence is not a verified change.', 'site-internals' ),
		);
		return $messages[ $id ] ?? __( 'No retained evidence available for this section.', 'site-internals' );
	}

	/**
	 * Availability.
	 *
	 * @param array      $records Records.
	 * @param string     $storage Storage.
	 * @param array|null $optimizer Optimizer.
	 * @param array      $maintenance Maintenance.
	 * @return array
	 */
	private static function availability( array $records, string $storage, ?array $optimizer, array $maintenance ): array {
		$available = array();
		foreach ( $records as $row ) {
			$id = self::group( $row['check_id'] );
			if ( ! isset( $available[ $id ] ) ) {
				$available[ $id ] = $row['measured_at'];
			}
			if ( in_array( $row['status'], array( 'warning', 'critical', 'optimization', 'restricted', 'not_verified' ), true ) && ! isset( $available['findings'] ) ) {
				$available['findings'] = $row['measured_at'];
			}
		}
		$map = array();
		foreach ( self::sections() as $id => $label ) {
			$map[ $id ] = isset( $available[ $id ] ) ? array( __( 'Recorded', 'site-internals' ), DateDisplay::format( $available[ $id ] ), true ) : array( 'restricted' === $storage ? __( 'Not verified', 'site-internals' ) : __( 'Not recorded', 'site-internals' ), '', false );
		}
		if ( null !== $optimizer ) {
			$map['optimization'] = array( __( 'Current settings', 'site-internals' ), '', true );
		}
		if ( ! is_multisite() ) {
			$map['security'] = array( __( 'Current settings', 'site-internals' ), '', true );
		}
		if ( $maintenance ) {
			$map['maintenance'] = array( __( 'Recorded history', 'site-internals' ), '', true );
		}
		if ( ! is_multisite() || is_super_admin() ) {
			$map['server'] = array( __( 'Current metadata only', 'site-internals' ), '', true );
			$map['cache']  = array( __( 'Configuration only', 'site-internals' ), '', true );
		}
		$map['frontend']   = array( __( 'Not retained', 'site-internals' ), '', false );
		$map['comparison'] = array( __( 'Check on preview', 'site-internals' ), '', false );
		return array_intersect_key( $map, self::sections() );
	}

	/**
	 * Render.
	 */
	public static function render(): void {
		if ( ! self::permitted() ) {
			echo '<p class="panel">' . esc_html__( 'Report access is restricted.', 'site-internals' ) . '</p>';
			return;}
		list($storage, $records) = self::records();
		$prefs                   = MonitoringPreferences::read();
		$format                  = $prefs['report_format'];
		$detail                  = $prefs['report_detail'];
		$sections                = self::sections();
		$map                     = self::availability( $records, $storage, isset( $sections['optimization'] ) ? self::optimizations() : null, isset( $sections['maintenance'] ) ? self::maintenance() : array() );
		$count                   = count(
			array_filter(
				$map,
				static function ( $v ) {
					return $v[2];
				}
			)
		);
		?>
		<section id="wpi-full-report" class="wpi-full-report">
			<header><h2><?php esc_html_e( 'Full Site Report', 'site-internals' ); ?></h2><p class="wpi-muted"><?php esc_html_e( 'Build a report from available diagnostic evidence. No new checks are run.', 'site-internals' ); ?></p></header>
			<form method="post" target="_blank" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wpi-report-form">
				<input type="hidden" name="action" value="wpi_full_report"><?php wp_nonce_field( 'wpi_full_report', 'wpi_report_nonce', false ); ?>
				<section class="panel wpi-report-sections"><h3><?php esc_html_e( 'Report sections', 'site-internals' ); ?></h3>
					<?php foreach ( self::groups() as $group => $items ) : ?>
						<fieldset><legend><?php echo esc_html( $group ); ?></legend><div class="wpi-report-grid">
						<?php
						foreach ( $items as $key => $label ) :
							$entry = $map[ $key ];
							?>
							<label class="wpi-report-choice"><input type="checkbox" name="wpi_sections[]" value="<?php echo esc_attr( $key ); ?>" <?php checked( $entry[2] ); ?>><span><strong><?php echo esc_html( $label ); ?></strong><small><?php echo esc_html( $entry[0] ); ?>
							<?php
							if ( '' !== $entry[1] ) {
								echo ' · ' . esc_html( $entry[1] );}
							?>
</small></span></label>
						<?php endforeach; ?></div></fieldset>
					<?php endforeach; ?>
					<p class="wpi-muted"><?php esc_html_e( 'Temporary live readings are not saved. Sections without retained evidence can be included as limitations.', 'site-internals' ); ?></p>
				</section>
				<section class="panel wpi-report-options"><h3><?php esc_html_e( 'Report options', 'site-internals' ); ?></h3>
					<label><?php esc_html_e( 'Detail level', 'site-internals' ); ?><select name="wpi_detail">
						<?php foreach ( MonitoringPreferences::DISPLAY_OPTIONS['report_detail']['choices'] as $choice ) : ?>
							<option value="<?php echo esc_attr( $choice ); ?>"<?php selected( $detail, $choice ); ?>><?php echo esc_html( TextCatalog::get( MonitoringPreferences::REPORT_DETAIL_LABELS[ $choice ] ) ); ?></option>
						<?php endforeach; ?>
					</select></label>
					<div><strong><?php esc_html_e( 'Data source', 'site-internals' ); ?></strong><p><?php esc_html_e( 'Latest recorded evidence and current configuration', 'site-internals' ); ?></p></div>
					<label class="wpi-report-toggle"><input type="checkbox" name="wpi_technical" value="1"><?php esc_html_e( 'Include technical evidence', 'site-internals' ); ?></label>
					<label class="wpi-report-toggle"><input type="checkbox" name="wpi_private" value="1" checked><?php esc_html_e( 'Exclude site address and component names', 'site-internals' ); ?></label>
					<p class="wpi-muted"><?php esc_html_e( 'Credentials, raw payloads and filesystem paths are always excluded.', 'site-internals' ); ?></p>
					<div class="wpi-report-export"><p><strong><span data-wpi-report-count><?php echo esc_html( (string) $count ); ?></span> <?php esc_html_e( 'sections selected', 'site-internals' ); ?></strong></p>
					<label><?php esc_html_e( 'Format', 'site-internals' ); ?><select name="wpi_format">
						<?php foreach ( MonitoringPreferences::DISPLAY_OPTIONS['report_format']['choices'] as $choice ) : ?>
							<option value="<?php echo esc_attr( $choice ); ?>"<?php selected( $format, $choice ); ?>><?php echo esc_html( TextCatalog::get( MonitoringPreferences::REPORT_FORMAT_LABELS[ $choice ] ) ); ?></option>
						<?php endforeach; ?>
					</select></label>
					<div class="wpi-report-actions"><button type="submit" name="wpi_report_action" value="preview"><?php esc_html_e( 'Preview report', 'site-internals' ); ?></button><button type="submit" name="wpi_report_action" value="export" class="primary"><?php esc_html_e( 'Export report', 'site-internals' ); ?></button></div></div>
				</section>
			</form>
		</section>
		<?php
	}

	/**
	 * Compare.
	 *
	 * @param array $records Records.
	 * @return array
	 */
	private static function compare( array $records ): array {
		require_once dirname( __DIR__ ) . '/History/class-service.php';
		$items = array();
		$seen  = array();
		$start = microtime( true );
		foreach ( $records as $row ) {
			$group = self::group( $row['check_id'] );
			if ( isset( $seen[ $group ] ) || count( $seen ) >= 5 || microtime( true ) - $start > 0.75 ) {
				continue;
			}
			$seen[ $group ] = true;
			$v              = \UIBMS\WPInternals\History\Service::read( $row['check_id'], 'manual_web', 'retained' );
			if ( ( $v['state'] ?? '' ) === 'restricted' || empty( $v['before'] ) || empty( $v['after'] ) ) {
				continue;
			}
			$state  = $v['comparison']['state'] ?? 'none';
			$labels = array(
				'changed'   => __( 'Recorded change', 'site-internals' ),
				'unchanged' => __( 'No change among compared fields', 'site-internals' ),
				'issue'     => __( 'New observed issue', 'site-internals' ),
				'escalated' => __( 'Observed escalation', 'site-internals' ),
				'recovery'  => __( 'Observed recovery', 'site-internals' ),
			);
			if ( ! isset( $labels[ $state ] ) ) {
				continue;
			}
			$after   = $v['after']['finding'];
			$before  = $v['before']['finding'];
			$item    = self::diagnostic( $after, 'executive', false );
			$items[] = self::item( $item['title'], $labels[ $state ], $item['recorded'], __( 'Comparison of recorded manual observations; not proof of causation.', 'site-internals' ), array( self::fact( __( 'Earlier observation', 'site-internals' ), DateDisplay::format( $before['measured_at'] ) ), self::fact( __( 'Earlier status', 'site-internals' ), self::status( $before['status'] ) ), self::fact( __( 'Later status', 'site-internals' ), self::status( $after['status'] ) ) ) );
		}
		return $items;
	}

	/**
	 * Report.
	 *
	 * @param array  $selected Selected.
	 * @param string $level Level.
	 * @param bool   $technical Technical.
	 * @param bool   $redact_site Redact site.
	 * @return array
	 */
	private static function report( array $selected, string $level, bool $technical, bool $redact_site ): array {
		list($storage, $records) = self::records();
		$sections                = array();
		foreach ( self::sections() as $id => $title ) {
			if ( ! in_array( $id, $selected, true ) ) {
				continue;
			}
			$items = array();
			$note  = '';
			foreach ( $records as $row ) {
				if ( self::group( $row['check_id'] ) !== $id && ! ( 'findings' === $id && in_array( $row['status'], array( 'warning', 'critical', 'optimization', 'restricted', 'not_verified' ), true ) ) ) {
					continue;
				}
				$items[] = self::diagnostic( $row, $level, $technical );
			}
			if ( 'optimization' === $id ) {
				$item = self::optimizations();
				if ( $item ) {
					$items[] = $item;
				}
			}
			if ( 'security' === $id ) {
				$item = self::security();
				if ( $item ) {
					$items[] = $item;
				}
			}
			if ( 'maintenance' === $id ) {
				$items = self::maintenance();
			}
			if ( 'comparison' === $id ) {
				$items = self::compare( $records );
				$note  = self::notice( $id );}
			if ( 'frontend' === $id ) {
				$note = self::notice( $id );
			}
			if ( ( 'server' === $id || 'cache' === $id ) && ( ! is_multisite() || is_super_admin() ) ) {
				$facts   = 'server' === $id ? array( self::fact( __( 'WordPress version', 'site-internals' ), preg_replace( '/[^0-9.a-zA-Z-]/', '', get_bloginfo( 'version' ) ) ), self::fact( __( 'PHP version', 'site-internals' ), PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION . '.' . PHP_RELEASE_VERSION ), self::fact( __( 'PHP interface', 'site-internals' ), PHP_SAPI ) ) : array( self::fact( __( 'External object cache', 'site-internals' ), wp_using_ext_object_cache() ? __( 'Reported in use', 'site-internals' ) : __( 'Not reported in use', 'site-internals' ) ) );
				$items[] = self::item( $title, __( 'Current metadata', 'site-internals' ), DateDisplay::format( time() ), self::notice( $id ), $facts );
				if ( 'server' === $id ) {
					require_once __DIR__ . '/class-infrastructurediscovery.php';
					$summary = InfrastructureDiscovery::summary( 'report' );
					if ( $summary ) {
						$items[] = self::item( __( 'Infrastructure availability', 'site-internals' ), __( 'Last scan', 'site-internals' ), DateDisplay::format( $summary['time'] ), $summary['text'] );
					}
				}
			}
			$sections[] = array(
				'section' => $title,
				'note'    => '' !== $note ? $note : ( ! $items ? self::notice( $id ) : '' ),
				'items'   => $items,
			);
		}
		$host = '';
		if ( ! $redact_site ) {
			$h = wp_parse_url( home_url( '/' ), PHP_URL_HOST );
			if ( is_string( $h ) && strlen( $h ) <= 253 && preg_match( '/\A[a-zA-Z0-9.-]+\z/D', $h ) ) {
				$host = $h;
			}
		}
		return array(
			'title'     => __( 'Full Site Report', 'site-internals' ),
			'site'      => $host,
			'generated' => DateDisplay::format( time() ),
			'detail'    => $level,
			'scope'     => __( 'Recorded observations may have different dates and limited coverage. This report is not a complete site assessment. No new scan or repair was performed.', 'site-internals' ),
			'storage'   => $storage,
			'sections'  => $sections,
		);
	}

	/**
	 * Csv cell.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	private static function csv_cell( string $text ): string {
		// Spreadsheet formula injection protection, including leading whitespace.
		return preg_match( '/\A[\x00-\x20]*[=+@-]|\A[\t\r\n]/', $text ) ? "'" . $text : $text;
	}

	/**
	 * Handle.
	 */
	public static function handle(): void {
		if ( ! self::permitted() ) {
			wp_die( esc_html__( 'Report access is restricted.', 'site-internals' ), '', array( 'response' => 403 ) );
			return;}
		if ( ! RequestInput::check_post_nonce( 'wpi_full_report', 'wpi_report_nonce' ) ) {
			return;
		}
		$selected  = RequestInput::post_list( 'wpi_sections', count( self::sections() ) );
		$level     = RequestInput::post( 'wpi_detail', MonitoringPreferences::DISPLAY_OPTIONS['report_detail']['default'] );
		$format    = RequestInput::post( 'wpi_format', MonitoringPreferences::DISPLAY_OPTIONS['report_format']['default'] );
		$action    = RequestInput::post( 'wpi_report_action', 'preview' );
		$technical = RequestInput::post( 'wpi_technical', '0' );
		$private   = RequestInput::post( 'wpi_private', '0' );
		if ( ! is_array( $selected ) || ! $selected || array_diff( $selected, array_keys( self::sections() ) ) || ! in_array( $level, MonitoringPreferences::DISPLAY_OPTIONS['report_detail']['choices'], true ) || ! in_array( $format, MonitoringPreferences::DISPLAY_OPTIONS['report_format']['choices'], true ) || ! in_array( $action, array( 'preview', 'export' ), true ) || ! in_array( $technical, array( '0', '1' ), true ) || ! in_array( $private, array( '0', '1' ), true ) ) {
			wp_die( esc_html__( 'Select valid report sections and options.', 'site-internals' ), '', array( 'response' => 400 ) );
			return;
		}
		$report = self::report( array_values( array_unique( $selected ) ), $level, '1' === $technical || 'technical' === $level, '1' === $private );
		nocache_headers();
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Referrer-Policy: no-referrer' );
		$file = 'site-internals-report-' . gmdate( 'Y-m-d' );
		if ( 'export' === $action && 'json' === $format ) {
			header( 'Content-Type: application/json; charset=utf-8' );
			header( 'Content-Disposition: attachment; filename="' . $file . '.json"' );
			echo wp_json_encode( $report, JSON_PRETTY_PRINT | JSON_INVALID_UTF8_SUBSTITUTE );
			exit;
		}
		if ( 'export' === $action && 'csv' === $format ) {
			header( 'Content-Type: text/csv; charset=utf-8' );
			header( 'Content-Disposition: attachment; filename="' . $file . '.csv"' );
			// php://output is the HTTP response stream, not a filesystem path.
			$out = fopen( 'php://output', 'wb' );
			if ( false === $out ) {
				exit;
			}
			$write = static function ( array $row ) use ( $out ) {
				fputcsv( $out, array_map( array( self::class, 'csv_cell' ), $row ), ',', '"', '' );
			};
			$write( array( 'Section', 'Observation', 'Status', 'Recorded', 'Description', 'Measurement', 'Value', 'Notes' ) );
			$write( array( 'Report', $report['title'], $report['detail'], $report['generated'], $report['scope'], 'Site', $report['site'], $report['storage'] ) );
			foreach ( $report['sections'] as $s ) {
				if ( '' !== $s['note'] ) {
					$write( array( $s['section'], '', '', '', $s['note'], '', '', '' ) );
				}
				foreach ( $s['items'] as $i ) {
					$base = array( $s['section'], $i['title'], $i['status'], $i['recorded'], $i['description'] );
					if ( ! $i['facts'] ) {
						$write( array_merge( $base, array( '', '', '' ) ) );
					}
					foreach ( $i['facts'] as $f ) {
						$write( array_merge( $base, array( $f['label'], $f['value'], $f['note'] ) ) );
					}
				}
			}
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close the CSV HTTP output stream; WP_Filesystem cannot stream HTTP responses.
			fclose( $out );
			exit;
		}
		header( 'Content-Type: text/html; charset=utf-8' );
		header( "Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; frame-ancestors 'none'; base-uri 'none'; form-action 'none'" );
		if ( 'export' === $action && 'html' === $format ) {
			header( 'Content-Disposition: attachment; filename="' . $file . '.html"' );
		}
		self::document( $report, 'preview' === $action || 'pdf' === $format );
		exit;
	}

	/**
	 * Document.
	 *
	 * @param array $report Report.
	 * @param bool  $printable Printable.
	 */
	private static function document( array $report, bool $printable ): void {
		?>
		<!doctype html><html lang="<?php echo esc_attr( get_bloginfo( 'language' ) ); ?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?php echo esc_html( $report['title'] ); ?></title>
		<style>body{font:14px/1.5 system-ui,sans-serif;color:#171717;background:#f4f4f4;margin:0}main{max-width:920px;margin:24px auto;background:#fff;padding:32px;box-sizing:border-box}header{border-top:5px solid #ecc300;border-bottom:1px solid #d3d3d3;padding:16px 0}h1{font-size:26px;margin:0}h2{font-size:19px;border-bottom:1px solid #d3d3d3;padding:8px 0}h3{font-size:15px;margin:0}p{margin:5px 0 12px}.meta{color:#535353}.observation{padding:10px 0;border-bottom:1px solid #eee;break-inside:avoid}table{width:100%;border-collapse:collapse;overflow-wrap:anywhere}th,td{text-align:left;padding:7px;border-bottom:1px solid #d3d3d3;vertical-align:top}th{background:#f4f4f4}footer{margin-top:24px;color:#535353}.print{padding:10px;background:#fff5c8}@media print{body{background:#fff}main{margin:0;padding:0;max-width:none}.print{display:none}h2{break-after:avoid}thead{display:table-header-group}}</style></head><body><main>
		<?php
		if ( $printable ) :
			?>
<p class="print"><?php esc_html_e( 'Use your browser’s Print command to print or save this report as PDF.', 'site-internals' ); ?></p><?php endif; ?>
		<header><strong>Site Internals · UIBMS</strong><h1><?php echo esc_html( $report['title'] ); ?></h1><p class="meta">
		<?php
		if ( '' !== $report['site'] ) {
			echo esc_html( $report['site'] ) . ' · ';
		}echo esc_html( $report['generated'] );
		?>
</p></header>
		<p><?php echo esc_html( $report['scope'] ); ?></p>
		<?php
		if ( 'restricted' === $report['storage'] ) :
			?>
<p><?php esc_html_e( 'Diagnostic storage is restricted; coverage may be incomplete.', 'site-internals' ); ?></p><?php endif; ?>
		<?php
		foreach ( $report['sections'] as $s ) :
			?>
<section><h2><?php echo esc_html( $s['section'] ); ?></h2>
			<?php
			if ( '' !== $s['note'] ) :
				?>
<p><?php echo esc_html( $s['note'] ); ?></p><?php endif; ?>
			<?php
			foreach ( $s['items'] as $i ) :
				?>
<article class="observation"><h3><?php echo esc_html( $i['title'] ); ?></h3><p class="meta"><?php echo esc_html( $i['status'] . ' · ' . $i['recorded'] ); ?></p><p><?php echo esc_html( $i['description'] ); ?></p>
				<?php
				if ( $i['facts'] ) :
					?>
<table><thead><tr><th><?php esc_html_e( 'Measurement', 'site-internals' ); ?></th><th><?php esc_html_e( 'Value', 'site-internals' ); ?></th></tr></thead><tbody>
					<?php
					foreach ( $i['facts'] as $f ) :
						?>
<tr><td><?php echo esc_html( $f['label'] ); ?>
						<?php
						if ( '' !== $f['note'] ) :
							?>
<br><small><?php echo esc_html( $f['note'] ); ?></small><?php endif; ?></td><td><?php echo esc_html( $f['value'] ); ?></td></tr><?php endforeach; ?></tbody></table><?php endif; ?></article><?php endforeach; ?></section><?php endforeach; ?>
		<footer><?php esc_html_e( 'Site Internals by UIBMS · Local diagnostic evidence', 'site-internals' ); ?></footer></main></body></html>
		<?php
	}
}


