<?php
/**
 * Site Health dashboard partial.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$uibms_wpi_takeaways = array(
	'health.scheduled_events'     => __( 'No late or missed events', 'site-internals' ),
	'health.ssl_support'          => __( 'WordPress supports HTTPS', 'site-internals' ),
	'health.rest_availability'    => __( 'The authenticated request succeeded', 'site-internals' ),
	'health.loopback_requests'    => __( 'Your site can reach itself', 'site-internals' ),
	'health.dotorg_communication' => __( 'The request completed without a connection error', 'site-internals' ),
);
$uibms_wpi_issues    = array(
	'health.scheduled_events'     => __( 'A scheduled event is late or was missed', 'site-internals' ),
	'health.ssl_support'          => __( 'HTTPS support could not be confirmed', 'site-internals' ),
	'health.rest_availability'    => __( 'WordPress reported a REST API problem', 'site-internals' ),
	'health.loopback_requests'    => __( 'WordPress could not reach its own site', 'site-internals' ),
	'health.dotorg_communication' => __( 'WordPress could not reach the update service', 'site-internals' ),
);
?>
<section class="sh-list" aria-labelledby="wpi-results-heading">
	<header class="wpi-section-head">
		<h2 id="wpi-results-heading"><?php esc_html_e( 'Native Site Health findings', 'site-internals' ); ?></h2>
		<?php if ( $ordered ) : ?>
			<span class="sh-controls" hidden>
				<button type="button" data-expand="all"><?php esc_html_e( 'Expand all', 'site-internals' ); ?></button>
				<button type="button" data-expand="none"><?php esc_html_e( 'Collapse all', 'site-internals' ); ?></button>
			</span>
		<?php endif; ?>
	</header>
	<?php if ( ! $ordered ) : ?>
		<p class="panel"><?php esc_html_e( 'Choose a native test below to record your first result.', 'site-internals' ); ?></p>
	<?php endif; ?>
	<?php
	foreach ( $ordered as $uibms_wpi_finding ) :
		$uibms_wpi_check_id  = $uibms_wpi_finding['check_id'];
		$uibms_wpi_rows      = DiagnosticPresentation::rows( $uibms_wpi_finding );
		$uibms_wpi_available = array_filter(
			$uibms_wpi_rows,
			static function ( $uibms_wpi_row ) {
				return $uibms_wpi_row[3];
			}
		);
		$uibms_wpi_missing   = count( $uibms_wpi_rows ) - count( $uibms_wpi_available );
		$uibms_wpi_summary   = self::explanation( $uibms_wpi_finding );
		$uibms_wpi_short     = 'health_native_good' === $uibms_wpi_finding['code'] && isset( $uibms_wpi_takeaways[ $uibms_wpi_check_id ] ) ? $uibms_wpi_takeaways[ $uibms_wpi_check_id ] : $uibms_wpi_summary;
		if ( in_array( $uibms_wpi_finding['code'], array( 'health_native_recommended', 'health_native_critical' ), true ) ) {
			$uibms_wpi_short = $uibms_wpi_issues[ $uibms_wpi_check_id ] ?? $uibms_wpi_summary;
		} elseif ( 'health_same_origin_required' === $uibms_wpi_finding['code'] ) {
			$uibms_wpi_short = __( 'Requires HTTPS on the same origin', 'site-internals' );
		} elseif ( 'health_native_unknown' === $uibms_wpi_finding['code'] ) {
			$uibms_wpi_short = __( 'The result could not be verified', 'site-internals' );
		}
		if ( 'health.dotorg_communication' === $uibms_wpi_check_id && 'health_native_good' === $uibms_wpi_finding['code'] ) {
			$uibms_wpi_summary = __( 'WordPress.org responded without a connection error. WordPress rates this request as Good. Site Internals shows Information because this check cannot confirm that every update service works.', 'site-internals' );
		}
		?>
		<details class="panel sh-check" id="sh-<?php echo esc_attr( str_replace( '.', '-', $uibms_wpi_check_id ) ); ?>" data-check="<?php echo esc_attr( $uibms_wpi_check_id ); ?>" data-status="<?php echo esc_attr( $uibms_wpi_finding['status'] ); ?>">
			<summary>
				<span class="sh-dot" aria-hidden="true"></span>
				<strong><?php echo esc_html( self::title( $uibms_wpi_finding ) ); ?></strong>
				<span class="sh-short"><?php echo esc_html( $uibms_wpi_short ); ?></span>
				<span class="sh-count"><?php echo esc_html( sprintf( /* translators: %d is the number of available metrics. */ __( '%d metrics', 'site-internals' ), count( $uibms_wpi_available ) ) ); ?></span>
				<?php self::status( $uibms_wpi_finding['status'], false, '' === $uibms_wpi_finding['measured_at'] ); ?>
				<span class="sh-chevron" aria-hidden="true">›</span>
			</summary>
			<div class="sh-body">
				<p class="sh-description"><?php echo esc_html( $uibms_wpi_summary ); ?></p>
				<small><?php echo esc_html( self::diagnostic_scope( $uibms_wpi_finding ) ); ?> · <?php echo esc_html( '' !== $uibms_wpi_finding['measured_at'] ? sprintf( TextCatalog::get( 'Recorded %s' ), DateDisplay::format( $uibms_wpi_finding['measured_at'] ) ) : __( 'Not run yet', 'site-internals' ) ); ?> · <?php esc_html_e( 'WordPress Site Health', 'site-internals' ); ?></small>
				<h3><?php esc_html_e( 'Measurements', 'site-internals' ); ?> <small> · <?php echo esc_html( sprintf( TextCatalog::get( '%d available' ), count( $uibms_wpi_available ) ) ); ?>
				<?php if ( $uibms_wpi_missing ) : ?>
					· <?php echo esc_html( sprintf( TextCatalog::get( '%d unavailable' ), $uibms_wpi_missing ) ); ?>
				<?php endif; ?>
				</small></h3>
				<?php if ( ! $uibms_wpi_rows ) : ?>
					<p><?php esc_html_e( 'No measurements available for this result.', 'site-internals' ); ?></p>
				<?php endif; ?>
				<div class="sh-measures">
					<?php foreach ( DiagnosticPresentation::groups( $uibms_wpi_check_id, $uibms_wpi_rows ) as $uibms_wpi_group_data ) : ?>
						<section>
							<h4><?php echo esc_html( $uibms_wpi_group_data['title'] ); ?></h4>
							<dl>
								<?php foreach ( $uibms_wpi_group_data['rows'] as $uibms_wpi_row ) : ?>
									<div data-evidence-key="<?php echo esc_attr( $uibms_wpi_row[4] ); ?>">
										<dt><?php echo esc_html( $uibms_wpi_row[0] ); ?>
											<?php if ( '' !== $uibms_wpi_row[2] ) : ?>
												<small><?php echo esc_html( $uibms_wpi_row[2] ); ?></small>
											<?php endif; ?>
										</dt>
										<dd data-tone="<?php echo esc_attr( $uibms_wpi_row[5] ); ?>"><?php echo esc_html( $uibms_wpi_row[3] ? $uibms_wpi_row[1] : __( 'Not available', 'site-internals' ) ); ?></dd>
									</div>
								<?php endforeach; ?>
							</dl>
						</section>
					<?php endforeach; ?>
				</div>
			</div>
		</details>
	<?php endforeach; ?>
</section>
