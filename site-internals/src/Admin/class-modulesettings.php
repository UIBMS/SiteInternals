<?php
/**
 * Site-local module settings and recovery controls.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

use UIBMS\WPInternals\Modules\Lifecycle;
use UIBMS\WPInternals\Modules\Registry;
use UIBMS\WPInternals\Modules\State;
use UIBMS\WPInternals\Support\RequestInput;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once dirname( __DIR__ ) . '/Modules/class-lifecycle.php';

/** All transitions use the MOD-05 lifecycle and its operation-specific nonce. */
final class ModuleSettings {

	/**
	 * Result for the current authenticated fragment request.
	 *
	 * @var string
	 */
	private static $result = '';

	/**
	 * Process a module form before generating the dashboard and its assets.
	 */
	public static function handle(): void {
		$operation    = RequestInput::post( 'wpi_module_operation' );
		$id           = RequestInput::post( 'wpi_module_id' );
		$nonce        = RequestInput::post( 'wpi_module_nonce' );
		$revision     = filter_var( RequestInput::post( 'wpi_module_revision' ), FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 0 ) ) );
		$valid        = is_string( $operation ) && is_string( $id ) && is_string( $nonce ) && false !== $revision
			&& ( 'activate' === $operation || '1' === RequestInput::post( 'wpi_module_confirm' ) );
		self::$result = $valid ? Lifecycle::submit( $operation, $id, $revision, $nonce ) : 'restricted';

		if ( ! Navigation::requested() ) {
			Navigation::complete( add_query_arg( 'wpi_module_result', self::$result, Settings::url( 'modules' ) ) );
		}
	}

	/**
	 * Localized module names keyed by the stable registry ID.
	 *
	 * @return array
	 */
	private static function labels(): array {
		return array(
			'shell'          => __( 'Dashboard and Settings', 'site-internals' ),
			'site_info'      => __( 'Site Information', 'site-internals' ),
			'core'           => __( 'WordPress Core', 'site-internals' ),
			'health'         => __( 'Site Health', 'site-internals' ),
			'php'            => __( 'PHP Diagnostics', 'site-internals' ),
			'monitoring'     => __( 'PHP Monitoring', 'site-internals' ),
			'database'       => __( 'Database Diagnostics', 'site-internals' ),
			'maintenance'    => __( 'Database Maintenance', 'site-internals' ),
			'infrastructure' => __( 'Infrastructure', 'site-internals' ),
			'plugins'        => __( 'Plugin Management', 'site-internals' ),
			'inspector'      => __( 'Plugin Inspector', 'site-internals' ),
			'frontend'       => __( 'Frontend Analyzer', 'site-internals' ),
			'optimization'   => __( 'Core Optimization', 'site-internals' ),
			'security'       => __( 'WordPress Security', 'site-internals' ),
			'history'        => __( 'History & Changes', 'site-internals' ),
			'automation'     => __( 'Automation', 'site-internals' ),
			'report'         => __( 'Full Site Report', 'site-internals' ),
		);
	}

	/**
	 * Render the current transition receipt.
	 */
	private static function notice(): void {
		$messages = array(
			'saved'             => __( 'Module settings saved.', 'site-internals' ),
			'stale'             => __( 'Another request changed the module settings. Review the current state before trying again.', 'site-internals' ),
			'busy'              => __( 'Another operation is in progress. Try again when it finishes.', 'site-internals' ),
			'dependency'        => __( 'Enable the required module first.', 'site-internals' ),
			'security_review'   => __( 'Active or unverified protections or aliases require review in WordPress Security or Plugins before disabling this module.', 'site-internals' ),
			'recovery_required' => __( 'Cleanup is pending. Retry cleanup before making another module change.', 'site-internals' ),
			'restricted'        => __( 'The request could not be authorized. Review the controls and try again.', 'site-internals' ),
			'unavailable'       => __( 'The change could not be verified. Review the current module status before trying again.', 'site-internals' ),
			'unsupported'       => __( 'This module is unavailable on multisite.', 'site-internals' ),
			'invalid_state'     => __( 'The saved module settings could not be read. Changes are unavailable.', 'site-internals' ),
		);
		$result   = '' !== self::$result ? self::$result : RequestInput::get( 'wpi_module_result', '' );
		if ( isset( $messages[ $result ] ) ) {
			?>
			<p class="wpi-notice" role="status" data-wpi-module-result="<?php echo esc_attr( $result ); ?>" tabindex="-1"><?php echo esc_html( $messages[ $result ] ); ?></p>
			<?php
		}
	}

	/**
	 * Render site-local availability, including pending cleanup.
	 */
	public static function render(): void {
		$record   = State::record();
		$labels   = self::labels();
		$allowed  = State::permitted() && null !== $record;
		$revision = $record['revision'] ?? 0;
		$cleanup  = $record['cleanup'] ?? array();
		$snapshot = Registry::snapshot( $record['disabled'] ?? null, is_multisite() );
		$statuses = array(
			'available'   => __( 'Enabled', 'site-internals' ),
			'disabled'    => __( 'Disabled', 'site-internals' ),
			'dependency'  => __( 'Required module disabled', 'site-internals' ),
			'unsupported' => __( 'Unavailable on multisite', 'site-internals' ),
			'invalid'     => __( 'State unavailable', 'site-internals' ),
		);
		?>
		<section class="panel wpi-infra-settings-card wpi-module-settings" aria-labelledby="wpi-modules-heading">
			<h3 id="wpi-modules-heading"><?php esc_html_e( 'Modules', 'site-internals' ); ?></h3>
			<p class="wpi-muted"><?php esc_html_e( 'Choose which features are available on this site. Re-enabling a module leaves its paused policies and revoked schedules in that state.', 'site-internals' ); ?></p>
			<?php self::notice(); ?>
			<?php if ( ! $allowed ) : ?>
				<p class="wpi-notice"><?php esc_html_e( 'Module changes are unavailable in this context or the saved module settings could not be read.', 'site-internals' ); ?></p>
			<?php endif; ?>
			<?php if ( $cleanup ) : ?>
				<p class="wpi-notice">
				<?php
					/* translators: %s: module names. */
					echo esc_html( sprintf( __( 'Pending cleanup: %s.', 'site-internals' ), implode( ', ', array_intersect_key( $labels, array_flip( $cleanup ) ) ) ) );
				?>
				</p>
				<?php
				if ( $allowed ) {
					self::form( 'recover', '', $revision, __( 'Retry cleanup', 'site-internals' ) );
				}
				?>
			<?php endif; ?>
			<div class="wpi-module-settings-list">
				<?php foreach ( $snapshot as $id => $state ) : ?>
					<?php
					$missing = array_filter(
						Registry::DEPENDENCIES[ $id ],
						static function ( string $dependency ) use ( $snapshot ): bool {
							return 'available' !== $snapshot[ $dependency ];
						}
					);
					?>
					<div class="wpi-module-settings-row" data-wpi-module-id="<?php echo esc_attr( $id ); ?>">
						<div>
							<h4><?php echo esc_html( $labels[ $id ] ); ?></h4>
							<span data-wpi-module-state="<?php echo esc_attr( $state ); ?>"><?php echo esc_html( 'shell' === $id ? __( 'Always available', 'site-internals' ) : $statuses[ $state ] ); ?></span>
							<?php if ( $missing ) : ?>
								<p class="wpi-muted">
								<?php
									/* translators: %s: required module names. */
									echo esc_html( sprintf( __( 'Requires: %s.', 'site-internals' ), implode( ', ', array_intersect_key( $labels, array_flip( $missing ) ) ) ) );
								?>
								</p>
							<?php endif; ?>
						</div>
						<?php if ( $allowed && ! $cleanup && 'shell' !== $id && 'available' === $state ) : ?>
							<details class="wpi-module-confirm">
								<summary data-wpi-open-label="<?php esc_attr_e( 'Cancel', 'site-internals' ); ?>" data-wpi-closed-label="<?php esc_attr_e( 'Disable', 'site-internals' ); ?>"><?php esc_html_e( 'Disable', 'site-internals' ); ?></summary>
								<div class="wpi-module-confirm-body">
									<div class="wpi-module-confirm-copy">
										<?php
										$also = array_diff( Registry::deactivation_set( $id, $record['disabled'], is_multisite() ), array( $id ) );
										if ( $also ) {
											/* translators: %s: additional module names. */
											echo '<p class="wpi-module-dep-warn">' . esc_html( sprintf( __( 'This also disables: %s.', 'site-internals' ), implode( ', ', array_intersect_key( $labels, array_flip( $also ) ) ) ) ) . '</p>';
										}
										?>
										<p><?php esc_html_e( 'Affected schedules and live collection may stop. Saved diagnostics are retained.', 'site-internals' ); ?></p>
									</div>
									<?php self::form( 'deactivate', $id, $revision, __( 'Confirm disable', 'site-internals' ) ); ?>
								</div>
							</details>
						<?php elseif ( $allowed && ! $cleanup && 'disabled' === $state && ! $missing ) : ?>
							<?php self::form( 'activate', $id, $revision, __( 'Enable', 'site-internals' ) ); ?>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>
		</section>
		<?php
	}

	/**
	 * Render a single revision-bound operation.
	 *
	 * @param string $operation Operation.
	 * @param string $id        Module ID.
	 * @param int    $revision  Current revision.
	 * @param string $label     Submit label.
	 */
	private static function form( string $operation, string $id, int $revision, string $label ): void {
		?>
		<form method="post" action="<?php echo esc_url( Settings::url( 'modules' ) ); ?>">
			<input type="hidden" name="wpi_settings_action" value="module_transition">
			<input type="hidden" name="wpi_module_operation" value="<?php echo esc_attr( $operation ); ?>">
			<input type="hidden" name="wpi_module_id" value="<?php echo esc_attr( $id ); ?>">
			<input type="hidden" name="wpi_module_revision" value="<?php echo esc_attr( (string) $revision ); ?>">
			<?php wp_nonce_field( Lifecycle::nonce_action( $operation, $id, $revision ), 'wpi_module_nonce', false ); ?>
			<button class="button" type="submit" name="wpi_module_confirm" value="1"><?php echo esc_html( $label ); ?></button>
		</form>
		<?php
	}
}
