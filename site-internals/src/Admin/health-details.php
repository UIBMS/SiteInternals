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
if ( $ordered ) :
	?>
	<details id="sh-developer" class="panel wpi-developer wpi-health-dev">
		<summary><?php esc_html_e( 'Developer details', 'site-internals' ); ?></summary>
		<label hidden><?php esc_html_e( 'Finding', 'site-internals' ); ?>
			<select>
				<?php foreach ( $ordered as $uibms_wpi_finding ) : ?>
					<option value="<?php echo esc_attr( $uibms_wpi_finding['check_id'] ); ?>"><?php echo esc_html( self::title( $uibms_wpi_finding ) ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
		<?php foreach ( $ordered as $uibms_wpi_finding ) : ?>
			<div data-source-check="<?php echo esc_attr( $uibms_wpi_finding['check_id'] ); ?>">
				<dl>
					<?php
					foreach ( array(
						'check_id'   => __( 'Check ID', 'site-internals' ),
						'code'       => __( 'Result code', 'site-internals' ),
						'source'     => __( 'Source', 'site-internals' ),
						'scope'      => __( 'Scope', 'site-internals' ),
						'confidence' => __( 'Confidence', 'site-internals' ),
					) as $uibms_wpi_key => $uibms_wpi_label ) :
						?>
						<div><dt><?php echo esc_html( $uibms_wpi_label ); ?></dt><dd><?php echo esc_html( $uibms_wpi_finding[ $uibms_wpi_key ] ); ?></dd></div>
					<?php endforeach; ?>
				</dl>
				<div class="wpi-health-json">
					<div><?php esc_html_e( 'Developer Evidence JSON', 'site-internals' ); ?>
						<span hidden>
							<button type="button" data-format="pretty" aria-pressed="true"><?php esc_html_e( 'Pretty', 'site-internals' ); ?></button>
							<button type="button" data-format="compact" aria-pressed="false"><?php esc_html_e( 'Compact', 'site-internals' ); ?></button>
							<button type="button" data-format="copy" aria-live="polite" data-done="<?php esc_attr_e( 'Copied', 'site-internals' ); ?>" data-selected="<?php esc_attr_e( 'Text selected', 'site-internals' ); ?>"><?php esc_html_e( 'Copy', 'site-internals' ); ?></button>
						</span>
					</div>
					<pre><?php echo esc_html( $uibms_wpi_finding['evidence'] ); ?></pre>
				</div>
			</div>
		<?php endforeach; ?>
	</details>
<?php endif; ?>
<dialog class="sh-dialog" aria-labelledby="sh-modal-title">
	<header><div><small><?php esc_html_e( 'Site Health', 'site-internals' ); ?></small><h2 id="sh-modal-title"></h2></div>
		<button type="button" data-dismiss aria-label="<?php esc_attr_e( 'Close', 'site-internals' ); ?>">×</button>
	</header>
	<div class="sh-message" aria-live="polite">
		<p><?php esc_html_e( 'Checking…', 'site-internals' ); ?></p>
		<div class="sh-progress"></div>
	</div>
	<p class="sh-error" hidden><?php esc_html_e( 'The result could not be confirmed. Review the saved findings before trying again.', 'site-internals' ); ?></p>
	<footer><button type="button" class="primary" data-dismiss><?php esc_html_e( 'Done', 'site-internals' ); ?></button></footer>
	<template><button type="button" class="sh-jump"><?php esc_html_e( 'View full finding', 'site-internals' ); ?></button></template>
</dialog>
