<?php
/**
 * Local compatibility evidence and limited SQLite dashboard.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

use UIBMS\WPInternals\Diagnostics\Infrastructure as Collector;
use UIBMS\WPInternals\Support\PlatformEvidence;
use UIBMS\WPInternals\Support\RequestInput;

defined( 'ABSPATH' ) || exit;

require_once dirname( __DIR__ ) . '/Support/class-platformevidence.php';
require_once dirname( __DIR__ ) . '/Diagnostics/class-infrastructure.php';
require_once __DIR__ . '/class-moduleaccess.php';

/** No settings, plugin storage or custom database queries. */
final class PlatformView {
	/**
	 * Explain local evidence without implying a platform passed its audit.
	 *
	 * @param array  $states   Observed capabilities.
	 * @param string $database Database identity label.
	 */
	public static function details( array $states, string $database = '' ): void {
		if ( ! Collector::permitted() || ! ModuleAccess::allows( 'view', 'infrastructure' ) ) {
			return;
		}
		$labels = self::labels();
		?>
		<details class="wpi-platform">
			<summary><?php esc_html_e( 'Hosting environment and compatibility', 'site-internals' ); ?></summary>
			<dl>
				<?php foreach ( PlatformEvidence::facts( $database ) as $name => $value ) : ?>
					<dt><strong><?php echo esc_html( $name ); ?></strong></dt><dd><?php echo esc_html( $value ); ?></dd>
				<?php endforeach; ?>
			</dl>
			<?php if ( array_intersect_key( $states, $labels ) ) : ?>
				<h4><?php esc_html_e( 'Last local checks', 'site-internals' ); ?></h4>
				<ul>
				<?php foreach ( array_intersect_key( $labels, $states ) as $key => $label ) : ?>
					<li><?php echo esc_html( $label ); ?> — <?php echo esc_html( 'available' === $states[ $key ] ? __( 'Observed', 'site-internals' ) : ( 'retry' === $states[ $key ] ? __( 'Recheck', 'site-internals' ) : __( 'Unconfirmed', 'site-internals' ) ) ); ?></li>
				<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<p><?php esc_html_e( 'API presence does not verify network access or scheduled execution. Read access does not verify writes, storage persistence, account quotas or effective server rules. Check those separately on the host.', 'site-internals' ); ?></p>
		</details>
		<?php
	}

	/** Source names are shared with the availability panel. */
	public static function labels(): array {
		return array(
			'site-root'   => __( 'WordPress directory readable', 'site-internals' ),
			'temp-root'   => __( 'PHP temporary directory readable', 'site-internals' ),
			'cron-api'    => __( 'WordPress scheduling API', 'site-internals' ),
			'http-api'    => __( 'WordPress HTTP API', 'site-internals' ),
			'load-api'    => __( 'System load interface', 'site-internals' ),
			'iis-config'  => __( 'Site web.config readable', 'site-internals' ),
			'iis-rewrite' => __( 'IIS URL Rewrite request indicator', 'site-internals' ),
		);
	}

	/** Register only the existing site menu slug in limited mode. */
	public static function menu(): void {
		if ( Collector::permitted() ) {
			add_menu_page( __( 'Site Internals by UIBMS', 'site-internals' ), __( 'Site Internals', 'site-internals' ), 'manage_options', 'wp-internals', array( self::class, 'limited' ), 'dashicons-chart-area' );
		}
	}

	/** A read-only local check is available without the MySQL storage layer. */
	public static function limited(): void {
		if ( ! Collector::permitted() ) {
			return;
		}
		if ( \UIBMS\WPInternals\Support\DatabaseRouting::alternate( $GLOBALS['wpdb'] ?? null ) ) {
			echo '<div class="wrap"><h1>' . esc_html__( 'Site Internals · Database compatibility', 'site-internals' ) . '</h1>';
			echo '<p>' . esc_html__( 'This database adapter is unverified. Only local read-only checks are available.', 'site-internals' ) . '</p>';
		} else {
			echo '<div class="wrap"><h1>' . esc_html__( 'Site Internals · SQLite compatibility', 'site-internals' ) . '</h1>';
			echo '<p>' . esc_html__( 'A SQLite adapter or configuration was detected. MySQL diagnostics, maintenance, saved scans, automation and history are unavailable. This check is read-only and its results disappear when you leave.', 'site-internals' ) . '</p>';
		}
		$security = get_option( 'uibms_wpi_security', array() );
		if ( is_array( $security ) && ( ! empty( $security['rules'] ) || ! empty( $security['plugin_paths'] ) || ! empty( $security['managed'] ) || ! empty( $security['upload_ini'] ) || ! empty( $security['sensitive_modes'] ) ) ) {
			echo '<p role="status">' . esc_html__( 'Security settings are retained. Existing protections may still apply. Automatic rule changes are paused. Restore the original database connection to review or reverse them in Security. If access is blocked, ask your host to assist with recovery.', 'site-internals' ) . '</p>';
		}
		echo '<p>' . esc_html__( 'Optimization and PHP sampling are suspended. Activation and deactivation invalidate automation consent without deleting stored reports.', 'site-internals' ) . '</p>';
		if ( ! ModuleAccess::allows( 'view', 'infrastructure' ) ) {
			echo '<p>' . esc_html__( 'The Infrastructure module is unavailable.', 'site-internals' ) . '</p></div>';
			return;
		}
		$states = array();
		if ( 'POST' === RequestInput::server( 'REQUEST_METHOD' ) && RequestInput::check_post_nonce( 'wpi_local_compatibility', 'wpi_local_nonce' ) ) {
			try {
				$sample   = Collector::discovery();
				$states   = array_map(
					static function ( $observed ) {
						return null === $observed ? 'untested' : ( $observed ? 'available' : 'unavailable' );
					},
					PlatformEvidence::probes()
				);
				$readings = array(
					__( 'Visible filesystem capacity', 'site-internals' ) => isset( $sample['disk']['limit'] ) ? size_format( $sample['disk']['limit'], 2 ) : null,
					__( 'PHP memory limit', 'site-internals' ) => $sample['php_limit'] ?? null,
					__( 'System load averages', 'site-internals' ) => isset( $sample['load'] ) ? implode( ' / ', $sample['load'] ) : null,
					__( 'OPcache statistics', 'site-internals' ) => ! empty( $sample['cache']['op_status_reported'] ) ? __( 'Reported', 'site-internals' ) : null,
				);
				echo '<dl>';
				foreach ( $readings as $label => $value ) {
					echo '<dt><strong>' . esc_html( $label ) . '</strong></dt><dd>' . esc_html( $value ?? __( 'Not reported', 'site-internals' ) ) . '</dd>';
				}
				echo '</dl>';
			} catch ( \Throwable $exception ) {
				echo '<p>' . esc_html__( 'Local readings unavailable. Check access and retry.', 'site-internals' ) . '</p>';
			}
		}
		self::details( $states );
		echo '<form method="post">';
		wp_nonce_field( 'wpi_local_compatibility', 'wpi_local_nonce' );
		submit_button( __( 'Check local environment', 'site-internals' ) );
		echo '</form></div>';
	}
}
