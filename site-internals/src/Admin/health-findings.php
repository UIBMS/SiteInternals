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
$takeaways = array(
	'health.scheduled_events'     => __( 'No late or missed events', 'site-internals' ),
	'health.ssl_support'          => __( 'WordPress supports HTTPS', 'site-internals' ),
	'health.rest_availability'    => __( 'The authenticated request succeeded', 'site-internals' ),
	'health.loopback_requests'    => __( 'Your site can reach itself', 'site-internals' ),
	'health.dotorg_communication' => __( 'The request completed without a connection error', 'site-internals' ),
);
$issues    = array(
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
	foreach ( $ordered as $finding ) :
		$check_id  = $finding['check_id'];
		$rows      = DiagnosticPresentation::rows( $finding );
		$available = array_filter(
			$rows,
			static function ( $row ) {
				return $row[3];
			}
		);
		$missing   = count( $rows ) - count( $available );
		$summary   = self::explanation( $finding );
		$short     = 'health_native_good' === $finding['code'] && isset( $takeaways[ $check_id ] ) ? $takeaways[ $check_id ] : $summary;
		if ( in_array( $finding['code'], array( 'health_native_recommended', 'health_native_critical' ), true ) ) {
			$short = $issues[ $check_id ] ?? $summary;
		} elseif ( 'health_same_origin_required' === $finding['code'] ) {
			$short = __( 'Requires HTTPS on the same origin', 'site-internals' );
		} elseif ( 'health_native_unknown' === $finding['code'] ) {
			$short = __( 'The result could not be verified', 'site-internals' );
		}
		if ( 'health.dotorg_communication' === $check_id && 'health_native_good' === $finding['code'] ) {
			$summary = __( 'WordPress.org responded without a connection error. WordPress rates this request as Good. Site Internals shows Information because this check cannot confirm that every update service works.', 'site-internals' );
		}
		?>
		<details class="panel sh-check" id="sh-<?php echo esc_attr( str_replace( '.', '-', $check_id ) ); ?>" data-check="<?php echo esc_attr( $check_id ); ?>" data-status="<?php echo esc_attr( $finding['status'] ); ?>">
			<summary>
				<span class="sh-dot" aria-hidden="true"></span>
				<strong><?php echo esc_html( self::title( $finding ) ); ?></strong>
				<span class="sh-short"><?php echo esc_html( $short ); ?></span>
				<span class="sh-count"><?php echo esc_html( sprintf( /* translators: %d is the number of available metrics. */ __( '%d metrics', 'site-internals' ), count( $available ) ) ); ?></span>
				<?php self::status( $finding['status'], false, '' === $finding['measured_at'] ); ?>
				<span class="sh-chevron" aria-hidden="true">›</span>
			</summary>
			<div class="sh-body">
				<p class="sh-description"><?php echo esc_html( $summary ); ?></p>
				<small><?php echo esc_html( self::diagnostic_scope( $finding ) ); ?> · <?php echo esc_html( '' !== $finding['measured_at'] ? sprintf( TextCatalog::get( 'Recorded %s' ), DateDisplay::format( $finding['measured_at'] ) ) : __( 'Not run yet', 'site-internals' ) ); ?> · <?php esc_html_e( 'WordPress Site Health', 'site-internals' ); ?></small>
				<h3><?php esc_html_e( 'Measurements', 'site-internals' ); ?> <small> · <?php echo esc_html( sprintf( TextCatalog::get( '%d available' ), count( $available ) ) ); ?>
				<?php if ( $missing ) : ?>
					· <?php echo esc_html( sprintf( TextCatalog::get( '%d unavailable' ), $missing ) ); ?>
				<?php endif; ?>
				</small></h3>
				<?php if ( ! $rows ) : ?>
					<p><?php esc_html_e( 'No measurements available for this result.', 'site-internals' ); ?></p>
				<?php endif; ?>
				<div class="sh-measures">
					<?php foreach ( DiagnosticPresentation::groups( $check_id, $rows ) as $group_data ) : ?>
						<section>
							<h4><?php echo esc_html( $group_data['title'] ); ?></h4>
							<dl>
								<?php foreach ( $group_data['rows'] as $row ) : ?>
									<div data-evidence-key="<?php echo esc_attr( $row[4] ); ?>">
										<dt><?php echo esc_html( $row[0] ); ?>
											<?php if ( '' !== $row[2] ) : ?>
												<small><?php echo esc_html( $row[2] ); ?></small>
											<?php endif; ?>
										</dt>
										<dd data-tone="<?php echo esc_attr( $row[5] ); ?>"><?php echo esc_html( $row[3] ? $row[1] : __( 'Not available', 'site-internals' ) ); ?></dd>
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
