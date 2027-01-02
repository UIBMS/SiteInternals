<?php
/**
 * Plugin inspection view definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
require_once __DIR__ . '/class-plugininspection.php';
require_once __DIR__ . '/class-findingexplanation.php';

use UIBMS\WPInternals\Inspector\InspectionController;
use UIBMS\WPInternals\Support\InspectionPagination;
use UIBMS\WPInternals\Inspector\ProgressivePortableWorker;
use UIBMS\WPInternals\Inspector\FindingAssessment;

/** Existing plugin disclosure; lazy user-initiated read-only analysis only. */
final class PluginInspectionView {

	/**
	 * Supported.
	 *
	 * @return bool
	 */
	public static function supported(): bool {
		return ! is_multisite() && ( new ProgressivePortableWorker() )->available();
	}

	/**
	 * Render.
	 *
	 * @param string   $key Key.
	 * @param string   $file File.
	 * @param string   $version Version.
	 * @param bool     $supported Supported.
	 * @param callable $icon Icon.
	 * @param int      $page_size Page size.
	 * @param string   $part Optional render slice: all|attrs|quality|findings.
	 */
	public static function render( string $key, string $file, string $version, bool $supported, callable $icon, int $page_size = InspectionPagination::DEFAULT_SIZE, string $part = 'all' ): void {
		$profile = 'native';
		$saved   = PluginQuality::read( $file );
		$summary = $saved;
		unset( $summary['report_ref'] );
		$plugins  = function_exists( 'get_plugins' ) ? get_plugins() : array();
		$name     = $plugins[ $file ]['Name'] ?? $file;
		$eligible = $supported && InspectionController::valid_request( 'start', $file, $version, $profile, '' );
		if ( 'attrs' === $part ) {
			echo 'data-wpi-inspection'
				. ' data-endpoint="' . esc_url( admin_url( 'admin-post.php' ) ) . '"'
				. ' data-file="' . esc_attr( $file ) . '"'
				. ' data-version="' . esc_attr( $version ) . '"'
				. ' data-profile="' . esc_attr( $profile ) . '"'
				. ' data-plugin-name="' . esc_attr( $name ) . '"'
				. ' data-nonce="' . esc_attr( $eligible ? wp_create_nonce( PluginInspection::nonce( 'start', $file, $version, $profile ) ) : '' ) . '"'
				. ' data-saved-nonce="' . esc_attr( InspectionController::valid_request( 'saved', $file, $version, $profile, '' ) ? wp_create_nonce( PluginInspection::nonce( 'saved', $file, $version, $profile ) ) : '' ) . '"';
			return;
		}
		if ( 'all' === $part ) :
			?>
		<section class="wpi-plugin-inspection" data-wpi-inspection
			data-endpoint="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"
			data-file="<?php echo esc_attr( $file ); ?>" data-version="<?php echo esc_attr( $version ); ?>"
			data-profile="<?php echo esc_attr( $profile ); ?>" data-plugin-name="<?php echo esc_attr( $name ); ?>"
			data-nonce="<?php echo esc_attr( $eligible ? wp_create_nonce( PluginInspection::nonce( 'start', $file, $version, $profile ) ) : '' ); ?>"
			data-saved-nonce="<?php echo esc_attr( InspectionController::valid_request( 'saved', $file, $version, $profile, '' ) ? wp_create_nonce( PluginInspection::nonce( 'saved', $file, $version, $profile ) ) : '' ); ?>">
		<?php endif; ?>
		<?php if ( 'all' === $part || 'quality' === $part ) : ?>
			<dialog class="wpi-inspect-dialog" data-wpi-inspect-dialog aria-labelledby="wpi-inspect-dialog-title-<?php echo esc_attr( $key ); ?>">
				<header class="wpi-inspect-dialog-header">
					<h2 id="wpi-inspect-dialog-title-<?php echo esc_attr( $key ); ?>" tabindex="-1" autofocus><?php esc_html_e( 'Plugin Inspector', 'site-internals' ); ?></h2>
					<button type="button" class="wpi-plugin-small-action" data-wpi-inspect-minimize><?php esc_html_e( 'Minimize', 'site-internals' ); ?></button>
					<div class="wpi-inspect-dialog-identity"><strong><?php echo esc_html( $name ); ?></strong> <span class="wpi-muted"><?php echo esc_html( $version ); ?></span></div>
				</header>
				<div class="wpi-inspect-dialog-body"><p data-wpi-inspect-dialog-status role="status" aria-live="polite"></p><progress data-wpi-inspect-meter max="100" aria-label="<?php esc_attr_e( 'PHP files processed', 'site-internals' ); ?>"></progress><p class="wpi-muted" data-wpi-inspect-dialog-counts></p><div tabindex="0" role="log" aria-live="off" aria-label="<?php esc_attr_e( 'Inspection messages', 'site-internals' ); ?>" class="wpi-inspect-log" data-wpi-inspect-log></div><p class="wpi-muted" data-wpi-inspect-dialog-hint><?php esc_html_e( 'Minimizing this window does not stop the inspection.', 'site-internals' ); ?></p></div>
			</dialog>
			<p class="wpi-plugin-inspection-unavailable wpi-muted" <?php echo ( $eligible ) ? 'hidden' : ''; ?>><?php esc_html_e( 'Inspection requires PHP tokenizer, SimpleXML and XMLWriter support, and a regular plugin with an exact version. No inspection was performed.', 'site-internals' ); ?></p>
			<noscript><p class="wpi-plugin-inspection-unavailable wpi-muted"><?php esc_html_e( 'Inspection requires JavaScript.', 'site-internals' ); ?></p></noscript>
			<?php
			$render_actions = static function () use ( $key, $saved, $version, $summary, $eligible, $supported ) {
				?>
				<button type="button" class="wpi-p-ghost" data-wpi-summary-export data-summary="<?php echo esc_attr( wp_json_encode( $summary ) ); ?>" <?php echo ( ! $saved ) ? 'hidden' : ''; ?>><?php esc_html_e( 'Export JSON', 'site-internals' ); ?></button>
				<button type="button" class="wpi-plugin-small-action" data-wpi-inspect-saved <?php echo ( ! isset( $saved['report_ref'] ) || $saved['version'] !== $version ) ? 'hidden' : ''; ?>><?php esc_html_e( 'View saved report', 'site-internals' ); ?></button>
				<button id="wpi-plugin-inspect-<?php echo esc_attr( $key ); ?>" type="button" class="wpi-plugin-command" data-wpi-inspect-start <?php disabled( ! $eligible ); ?>><span data-wpi-inspect-label><?php echo esc_html( $saved ? __( 'Inspect again', 'site-internals' ) : __( 'Inspect plugin', 'site-internals' ) ); ?></span></button>
				<button type="button" class="wpi-plugin-small-action" data-wpi-inspect-progress hidden><?php esc_html_e( 'View progress', 'site-internals' ); ?></button>
				<small class="wpi-muted" data-wpi-inspect-status role="status" aria-live="polite" hidden><?php echo esc_html( $eligible ? ( $saved ? PluginQuality::rating( $saved, $version )['rating_status'] : __( 'Not inspected', 'site-internals' ) ) : ( $supported ? __( 'Plugin identity unsupported', 'site-internals' ) : __( 'Inspection unavailable', 'site-internals' ) ) ); ?></small>
				<?php
			};
	if ( $saved ) {
		PluginQuality::render( $saved, $version, $render_actions );
	} else {
		?>
				<div class="wpi-p-uninspected">
					<strong data-wpi-inspection-empty-copy><?php esc_html_e( 'Not inspected yet', 'site-internals' ); ?></strong>
					<p class="wpi-muted" data-wpi-inspection-empty-copy><?php esc_html_e( 'Run a static scan to generate category marks, coverage, and third-party library visibility.', 'site-internals' ); ?></p>
					<div class="wpi-p-qactions"><?php $render_actions(); ?></div>
				</div>
				<?php
				PluginQuality::render( null, $version );
	}
	?>
		<?php endif; ?>
		<?php if ( 'all' === $part || 'findings' === $part ) : ?>
			<div class="wpi-p-findings-empty" data-wpi-findings-empty>
				<p>
					<?php
					if ( isset( $saved['report_ref'] ) && ( $saved['version'] ?? '' ) === $version ) {
						esc_html_e( 'Loading your saved detailed report… Click "View saved report" under Quality & Inspector if it does not appear.', 'site-internals' );
					} elseif ( $saved ) {
						esc_html_e( 'Detailed findings are only retained for the most recent current-version inspection. Run "Inspect again" to generate a full findings table.', 'site-internals' );
					} else {
						esc_html_e( 'No findings recorded yet. Run an inspection from Quality & Inspector to view detailed observations.', 'site-internals' );
					}
					?>
				</p>
			</div>
			<div id="wpi-plugin-inspection-results-<?php echo esc_attr( $key ); ?>" class="wpi-plugin-inspection-results" data-wpi-inspect-results hidden>
				<div class="wpi-inspect-result-head">
					<div class="wpi-inspect-result-source"><strong data-wpi-inspect-source><?php esc_html_e( 'WordPress Coding Standards · Plugin Check (static)', 'site-internals' ); ?></strong></div>
					<span class="wpi-muted" data-wpi-inspect-identity></span>
				</div>
				<p class="wpi-muted wpi-inspect-note"><?php esc_html_e( 'Static observations are not automatically vulnerabilities. Documented exceptions remain reviewable; only verified local evidence is accepted. No source files are modified.', 'site-internals' ); ?></p>
				<p class="wpi-inspect-coverage" data-wpi-inspect-coverage hidden></p>
				<p class="wpi-muted" data-wpi-inspect-counts></p>
				<div class="wpi-inspect-result-source"><span class="wpi-inspect-status-pill" data-wpi-inspect-summary></span></div>
				<p class="wpi-inspect-coverage" data-wpi-inspect-partial hidden></p>
				<p class="wpi-inspect-coverage" data-wpi-inspect-report-unavailable hidden><?php esc_html_e( 'The quality assessment was calculated from the inspection findings. Detailed findings are unavailable because private report storage could not be used. The saved assessment can still be exported.', 'site-internals' ); ?></p>
				<div class="wpi-inspect-findings-heading" data-wpi-inspect-detail>
					<h3><?php esc_html_e( 'Findings', 'site-internals' ); ?></h3>
					<div class="wpi-inspect-filters" role="group" aria-label="<?php esc_attr_e( 'Filter findings', 'site-internals' ); ?>">
						<button type="button" data-wpi-inspect-filter="all" aria-pressed="true"><?php esc_html_e( 'All', 'site-internals' ); ?></button>
						<?php foreach ( self::status_labels() as $id => $label ) : ?>
						<button type="button" data-wpi-inspect-filter="<?php echo esc_attr( 'status_' . $id ); ?>" aria-pressed="false"><?php echo esc_html( $label ); ?></button>
						<?php endforeach; ?>
						<select data-wpi-inspect-class-filter aria-label="<?php esc_attr_e( 'Filter by category or severity', 'site-internals' ); ?>">
							<option value="all"><?php esc_html_e( 'Category or severity', 'site-internals' ); ?></option>
							<optgroup label="<?php esc_attr_e( 'Category', 'site-internals' ); ?>">
								<?php
								foreach ( self::category_labels() as $id => $label ) :
									?>
<option value="<?php echo esc_attr( 'category_' . $id ); ?>"><?php echo esc_html( $label ); ?></option><?php endforeach; ?>
							</optgroup>
							<optgroup label="<?php esc_attr_e( 'Severity', 'site-internals' ); ?>">
								<?php
								foreach ( self::severity_labels() as $id => $label ) :
									?>
<option value="<?php echo esc_attr( 'severity_' . $id ); ?>"><?php echo esc_html( $label ); ?></option><?php endforeach; ?>
							</optgroup>
						</select>
					</div>
				</div>
				<div class="wpi-inspect-table-wrap" data-wpi-inspect-detail><table class="wpi-inspect-table" role="table" aria-label="<?php esc_attr_e( 'Findings', 'site-internals' ); ?>">
					<thead role="rowgroup"><tr role="row"><th scope="col" role="columnheader"><?php esc_html_e( 'Category / severity / status', 'site-internals' ); ?></th><th scope="col" role="columnheader"><?php esc_html_e( 'Finding', 'site-internals' ); ?></th><th scope="col" role="columnheader"><?php esc_html_e( 'File / line', 'site-internals' ); ?></th></tr></thead>
					<tbody role="rowgroup" data-wpi-inspect-rows></tbody>
				</table></div>
				<div class="wpi-inspect-pagination" data-wpi-inspect-detail>
					<span class="wpi-muted" data-wpi-inspect-range role="status" aria-live="polite"></span>
					<div class="wpi-inspect-paging-controls">
						<label for="wpi-inspect-size-<?php echo esc_attr( $key ); ?>"><?php esc_html_e( 'Items per page', 'site-internals' ); ?></label>
						<select id="wpi-inspect-size-<?php echo esc_attr( $key ); ?>" data-wpi-inspect-size>
							<?php
							foreach ( InspectionPagination::SIZES as $size ) :
								?>
<option value="<?php echo esc_attr( (string) $size ); ?>"
								<?php
								if ( InspectionPagination::normalize( $page_size ) === $size ) {
									echo ' selected';}
								?>
><?php echo esc_html( (string) $size ); ?></option><?php endforeach; ?>
						</select>
						<button class="wpi-plugin-small-action" type="button" data-wpi-inspect-page="-1"><?php esc_html_e( 'Previous', 'site-internals' ); ?></button>
						<button class="wpi-plugin-small-action" type="button" data-wpi-inspect-page="1"><?php esc_html_e( 'Next', 'site-internals' ); ?></button>
					</div>
					<div class="wpi-inspect-export-controls">
						<select data-wpi-inspect-export-format aria-label="<?php esc_attr_e( 'Export format', 'site-internals' ); ?>">
							<option value=""><?php esc_html_e( 'Export as', 'site-internals' ); ?></option>
							<option value="jsonl" hidden>JSONL</option>
							<option value="csv">CSV</option>
							<option value="json">JSON</option>
							<option value="markdown">Markdown</option>
							<option value="html">HTML</option>
						</select>
						<button class="wpi-plugin-small-action" type="button" data-wpi-inspect-export disabled><?php esc_html_e( 'Export', 'site-internals' ); ?></button>
						<small class="wpi-muted" data-wpi-inspect-export-status role="status" aria-live="polite"></small>
					</div>
				</div>
				<div class="wpi-inspect-footer"><span class="wpi-muted"><?php esc_html_e( 'Saved marks persist. New detailed reports are retained in a private JSONL file until replaced by a completed inspection.', 'site-internals' ); ?></span><span class="wpi-muted"><?php esc_html_e( 'Full Site Report integration planned', 'site-internals' ); ?></span></div>
			</div>
		<?php endif; ?>
		<?php if ( 'all' === $part ) : ?>
		</section>
		<?php endif; ?>
		<?php
	}

	/**
	 * Category labels.
	 *
	 * @return array
	 */
	public static function category_labels(): array {
		return PluginQuality::categories() + array( 'php_validation' => __( 'PHP syntax validation', 'site-internals' ) );}

	/**
	 * Status labels.
	 *
	 * @return array
	 */
	public static function status_labels(): array {
		return array(
			'confirmed' => __( 'Confirmed', 'site-internals' ),
			'review'    => __( 'Requires Review', 'site-internals' ),
			'exception' => __( 'Justified Exception', 'site-internals' ),
		);}

	/**
	 * Severity labels.
	 *
	 * @return array
	 */
	public static function severity_labels(): array {
		return array(
			'critical'      => __( 'Critical', 'site-internals' ),
			'high'          => __( 'High', 'site-internals' ),
			'moderate'      => __( 'Moderate', 'site-internals' ),
			'low'           => __( 'Low', 'site-internals' ),
			'informational' => __( 'Informational', 'site-internals' ),
		);}

	/**
	 * Strings.
	 *
	 * @return array
	 */
	public static function strings(): array {
		return array(
			'categories'                   => self::category_labels(),
			'statuses'                     => self::status_labels(),
			'levels'                       => self::severity_labels(),
			'explanations'                 => FindingExplanation::bundle(),
			'basis'                        => array(
				'wpdb_handle_factory'         => __( 'A private wpdb factory sets both timeouts on an unconnected handle and closes it on failure. Connection and query safety require separate checks.', 'site-internals' ),
				'terminal_core_login'         => __( 'A matching HTTPS route sets the script context for the fixed WordPress login file and exits. Route configuration requires separate checks.', 'site-internals' ),
				'declared_public_field'       => __( 'The factory checks the exact public instance property before assigning it. The field name follows the declared API.', 'site-internals' ),
				'guarded_stream_descriptor'   => __( 'A verified open stream is used directly to preserve its position or lifetime. Ownership and the original path require separate checks.', 'site-internals' ),
				'error_mask_restore'          => __( 'The finally block restores exactly the error mask saved before the operation.', 'site-internals' ),
				'scoped_warning_handler'      => __( 'A silent warning and notice handler surrounds one callback. The finally block calls the native handler restore function.', 'site-internals' ),
				'error_mask_snapshot'         => __( 'The native call reads the current error mask into a variable without changing it.', 'site-internals' ),
				'disable_error_display'       => __( 'This call only requests that PHP stop displaying errors. Host enforcement is separate.', 'site-internals' ),
				'invalid_utf8_evidence'       => __( 'The original message bytes are encoded in a separate field only when UTF-8 validation fails.', 'site-internals' ),
				'unserialize_no_classes'      => __( 'The native decoder explicitly disables class loading for this value. This does not validate the data itself.', 'site-internals' ),
				'hash_only_serialization'     => __( 'Serialized data is used directly as digest input. No deserialization at this location.', 'site-internals' ),
				'strict_binary_unpack'        => __( 'Strict base64 decoding directly into an unsigned byte array.', 'site-internals' ),
				'strict_binary_unpack_cast'   => __( 'Strict base64 decoding with an explicit string cast directly into unsigned-byte unpacking.', 'site-internals' ),
				'host_memory_budget'          => __( 'Safe request memory was insufficient; this file is excluded from coverage.', 'site-internals' ),
				'scanner_failure'             => __( 'The analyzer could not finish this file; it is excluded from coverage.', 'site-internals' ),
				'wp_output_context'           => __( 'The output expression is escaped for the verified HTML context.', 'site-internals' ),
				'local_dataflow'              => __( 'The escaped value is traced to its preceding local assignment.', 'site-internals' ),
				'local_function_return'       => __( 'A directly resolved function or static method returns the appropriate escaped value.', 'site-internals' ),
				'included_function_return'    => __( 'A verified local included file defines the escaping helper. Its source is verified before saving the assessment.', 'site-internals' ),
				'wp_unslash_context'          => __( 'The identified request value is passed directly through wp_unslash().', 'site-internals' ),
				'wp_sanitization_context'     => __( 'The identified request value is unslashed and sanitized. This does not establish authorization or business validation.', 'site-internals' ),
				'wp_nonce_context'            => __( 'A preceding nonce verification terminates on failure. Authorization remains a separate requirement.', 'site-internals' ),
				'wp_nonce_capability_context' => __( 'Separate terminating capability and nonce checks precede this operation.', 'site-internals' ),
				'wp_prepared_query'           => __( 'The query is traced to a literal template with matching prepared placeholders.', 'site-internals' ),
				'wp_callback_review'          => __( 'A WordPress callback registration is recognized; other entry points and authorization still require review.', 'site-internals' ),
				'wp_core_polyfill'            => __( 'WordPress core supplies this PHP function for the declared minimum WordPress release.', 'site-internals' ),
				'php_version_guard'           => __( 'A directly verified version or function-availability guard protects this API call.', 'site-internals' ),
				'deterministic_static'        => __( 'Directly verifiable static observation.', 'site-internals' ),
				'documented_review'           => __( 'Documented exception; contextual verification is still required.', 'site-internals' ),
				'context_required'            => __( 'Contextual verification is required.', 'site-internals' ),
			),
			/* translators: %1$s: unique observation count; %2$s: duplicate profile observations; %3$s: documented annotation count. */
			'counts'                       => __( '%1$s unique observations · %2$s duplicate profile observations consolidated · %3$s documented annotations (not all validated)', 'site-internals' ),
			'raw'                          => __( 'Original scanner evidence', 'site-internals' ),
			'source_view'                  => __( 'View source code', 'site-internals' ),
			'source_line'                  => __( 'Line', 'site-internals' ),
			'source_column'                => __( 'Column', 'site-internals' ),
			'source_current'               => __( 'Current installed file', 'site-internals' ),
			'source_load'                  => __( 'Loading source…', 'site-internals' ),
			'source_error'                 => __( 'Source unavailable. Check access and the installed version, then reopen the report.', 'site-internals' ),
			'source_wrap'                  => __( 'Wrap lines', 'site-internals' ),
			'source_copy'                  => __( 'Copy code', 'site-internals' ),
			'source_done'                  => __( 'Copied', 'site-internals' ),
			'source_fail'                  => __( 'Copy failed', 'site-internals' ),
			'raw_with_note'                => __( 'Original scanner evidence · Developer note', 'site-internals' ),
			'developer_note'               => __( 'Developer note (phpcs:ignore — unverified):', 'site-internals' ),
			'file_path'                    => __( 'Relative file path', 'site-internals' ),
			'confirmed_findings'           => __( 'Confirmed static findings', 'site-internals' ),
			'no_confirmed'                 => __( 'No confirmed findings in evaluated checks', 'site-internals' ),
			'saved_report'                 => __( 'Saved inspection report', 'site-internals' ),
			'assessment_export_note'       => __( 'Export assessment remains available.', 'site-internals' ),
			'dialog_close'                 => __( 'Close', 'site-internals' ),
			'dialog_minimize'              => __( 'Minimize', 'site-internals' ),
			/* translators: %1$s stored observations, %2$s total observations. */
			'partial_report'               => __( 'Partial detailed report: %1$s of %2$s observations retained. The quality score uses all evaluated observations.', 'site-internals' ),
			'starting'                     => __( 'Preparing inspection…', 'site-internals' ),
			'running'                      => __( 'Inspecting plugin…', 'site-internals' ),
			/* translators: %1$s number of evaluated PHP files, %2$s number of findings. */
			'progress'                     => __( 'Inspecting… %1$s PHP files · %2$s findings', 'site-internals' ),
			'verifying'                    => __( 'Verifying inspected source…', 'site-internals' ),
			'discovering'                  => __( 'Discovering and analyzing PHP source files…', 'site-internals' ),
			'analyzing'                    => __( 'Analyzing PHP source against enabled static rules…', 'site-internals' ),
			'assessment_saved'             => __( 'Quality assessment saved.', 'site-internals' ),
			'report_saved'                 => __( 'Detailed report saved; available to view and export.', 'site-internals' ),
			/* translators: %1$s number of evaluated PHP files, %2$s observed findings. */
			'dialog_counts'                => __( '%1$s PHP files evaluated · %2$s observations', 'site-internals' ),
			'preparing_storage'            => __( 'Preparing this plugin’s inspection…', 'site-internals' ),
			/* translators: %1$s processed files, %2$s total discovered PHP files (only when known), %3$s findings. */
			'progress_total'               => __( 'Inspecting… %1$s / %2$s PHP files · %3$s findings', 'site-internals' ),
			/* translators: %1$s number of seconds of active PHP scanning, %2$s processed files per second. */
			'progress_rate'                => __( '%1$s s active · %2$s files/s', 'site-internals' ),
			/* translators: %1$s: estimated remaining seconds. */
			'progress_eta'                 => __( 'Approx. %1$s s of scanning remaining', 'site-internals' ),
			/* translators: %1$s: number of reused cached file results. */
			'progress_reused'              => __( '%1$s cached file results reused', 'site-internals' ),
			'paused'                       => __( 'Inspection interrupted. Select Inspect plugin to resume the last committed batch.', 'site-internals' ),
			'reconnecting'                 => __( 'Reconnecting to the saved inspection…', 'site-internals' ),
			'network'                      => __( 'Connection interrupted. The last committed inspection progress is retained.', 'site-internals' ),
			'gateway'                      => __( 'Server temporarily unavailable. The inspection will reconnect.', 'site-internals' ),
			'invalid_response'             => __( 'The inspection endpoint returned an unexpected response. Reload and select Inspect plugin to resume.', 'site-internals' ),
			'nonce'                        => __( 'The inspection session needs fresh authentication. Reload the page and inspect again.', 'site-internals' ),
			'restricted'                   => __( 'Inspection request could not be verified. Reload and select Inspect plugin to resume.', 'site-internals' ),
			'storage_retry'                => __( 'Database connection or transaction interrupted. Reconnecting to the last committed progress.', 'site-internals' ),
			'storage_database'             => __( 'The inspection database rejected an operation. The last committed progress is retained.', 'site-internals' ),
			'storage_schema'               => __( 'The inspection database schema could not be verified. The last committed progress is retained.', 'site-internals' ),
			'storage_session'              => __( 'The saved inspection session could not be verified. Reload and select Inspect plugin to resume.', 'site-internals' ),
			'storage_report'               => __( 'Private inspection report storage could not be verified. Your previous saved rating is unchanged.', 'site-internals' ),
			'storage_report_path'          => __( 'Private inspection storage is unavailable or cannot be verified as safe. Check the hosting filesystem configuration. Your previous saved rating is unchanged.', 'site-internals' ),
			'storage_report_lost'          => __( 'Committed temporary inspection files are missing or incomplete. Select Inspect plugin to rebuild the report. Your previous saved rating is unchanged.', 'site-internals' ),
			'storage_report_io'            => __( 'Private report storage repeatedly rejected a read or write. Check available disk space and filesystem access, then inspect again.', 'site-internals' ),
			/* translators: %s: specific report storage failure. */
			'report_fault_detail'          => __( 'Report storage reason: %s.', 'site-internals' ),
			'storage_report_budget'        => __( 'The administrator-configured report size budget was reached. Increase the budget in Settings → Plugin Inspector or use 0 for no limit, then inspect again.', 'site-internals' ),
			'storage_report_data'          => __( 'The inspection report could not be validated. Previous saved ratings are retained.', 'site-internals' ),
			'report_retry'                 => __( 'Reconnecting after a private report read or write interruption.', 'site-internals' ),
			'report_unavailable_running'   => __( 'Continuing without detailed report storage', 'site-internals' ),
			'report_unavailable_complete'  => __( 'Inspection finished. Assessment saved; detailed report unavailable.', 'site-internals' ),
			'report_unavailable_partial'   => __( 'Limited coverage. Assessment saved; detailed report unavailable.', 'site-internals' ),
			'storage_rating'               => __( 'The saved quality rating could not be verified. The last committed progress is retained.', 'site-internals' ),
			'storage_permission'           => __( 'Your current session is not permitted to inspect this plugin.', 'site-internals' ),
			'storage_cursor'               => __( 'The saved inspection work cursor could not be verified. The last committed progress is retained.', 'site-internals' ),
			'inspection_internal'          => __( 'An unexpected inspection error occurred. The last committed progress is retained.', 'site-internals' ),
			'invalid'                      => __( 'The inspection request was invalid. Reload the page before resuming.', 'site-internals' ),
			'quality_na'                   => __( 'N/A', 'site-internals' ),
			'reset_pending'                => __( 'Ratings reset is incomplete. Finish it in Settings → Plugin Inspector before inspecting again.', 'site-internals' ),
			'replaced'                     => __( 'A new inspection of this plugin has replaced these temporary results.', 'site-internals' ),
			'page_failed'                  => __( 'Findings page unavailable. Select Inspect plugin to start again.', 'site-internals' ),
			/* translators: %1$s individual PHP files omitted, %2$s unsafe or unsupported directory entries. */
			'skipped'                      => __( '%1$s PHP files and %2$s unsupported filesystem entries were not evaluated.', 'site-internals' ),
			'again'                        => __( 'Inspect again', 'site-internals' ),
			'inspect'                      => __( 'Inspect plugin', 'site-internals' ),
			'wait'                         => __( 'This plugin already has an inspection in progress.', 'site-internals' ),
			'complete'                     => __( 'Complete', 'site-internals' ),
			'incomplete'                   => __( 'Partial static scan', 'site-internals' ),
			'static_complete'              => __( 'Static scan completed', 'site-internals' ),
			'static_scope'                 => __( 'Six upstream rules are excluded; local checks cover common cases. Cosmetic formatting checks are excluded. Runtime, cross-version compatibility, and advanced cross-file checks are unavailable. See export for exclusions.', 'site-internals' ),
			'static_scope_summary'         => __( 'Six upstream rules are excluded; local checks cover common cases. Cosmetic formatting checks are excluded. Runtime, cross-version compatibility, and advanced cross-file checks are unavailable.', 'site-internals' ),
			'static_scope_context'         => __( 'Six upstream rules and cosmetic formatting checks are excluded. Targeted WordPress context, local/cross-file flow and selected PHP compatibility checks are applied where evidence permits. Runtime and comprehensive dataflow and version checks remain unavailable. See export for exclusions.', 'site-internals' ),
			'static_scope_context_summary' => __( 'Targeted static context and selected compatibility checks only. Runtime and comprehensive dataflow and version checks remain unavailable.', 'site-internals' ),
			'review'                       => __( 'Review recommended', 'site-internals' ),
			'clear'                        => __( 'No findings in evaluated checks', 'site-internals' ),
			'all'                          => __( 'All', 'site-internals' ),
			'errors'                       => __( 'Errors', 'site-internals' ),
			'warnings'                     => __( 'Warnings', 'site-internals' ),
			'error'                        => __( 'Error', 'site-internals' ),
			'warning'                      => __( 'Warning', 'site-internals' ),
			'empty'                        => __( 'No findings match this filter.', 'site-internals' ),
			'unavailable'                  => __( 'The selected inspection mode is unavailable on this host. No result was produced.', 'site-internals' ),
			'limited'                      => __( 'The host could not complete this inspection step. No complete result was produced.', 'site-internals' ),
			'unsupported'                  => __( 'This plugin contains an unsupported file layout. No result was produced.', 'site-internals' ),
			'stale'                        => __( 'Plugin files or version changed. Reload the page before inspecting again.', 'site-internals' ),
			'busy'                         => __( 'This plugin is already being inspected or its session is temporarily busy.', 'site-internals' ),
			'expired'                      => __( 'Inspection expired. Start a new inspection.', 'site-internals' ),
			'failed'                       => __( 'Inspection could not be completed. No result was produced.', 'site-internals' ),
			'truncated'                    => __( 'Results were truncated at the inspection limit.', 'site-internals' ),
			'omitted'                      => __( 'Not evaluated:', 'site-internals' ),
			'version'                      => __( 'Version', 'site-internals' ),
			'native_source'                => __( 'WordPress Coding Standards · Plugin Check · UIBMS', 'site-internals' ),
			'official_source'              => __( 'WordPress Coding Standards · Plugin Check (static)', 'site-internals' ),
			'native_note'                  => __( 'Native PHP analysis using the bundled WordPress Coding Standards and Plugin Check static rules.', 'site-internals' ),
			'official_note'                => __( 'Native static rules do not execute plugin code.', 'site-internals' ),
			'not_inspected'                => __( 'Not inspected', 'site-internals' ),
			/* translators: %1$s first item, %2$s last item, %3$s total items. */
			'range'                        => __( '%1$s–%2$s of %3$s findings', 'site-internals' ),
			'zero'                         => __( '0 findings', 'site-internals' ),
			'exporting'                    => __( 'Preparing export…', 'site-internals' ),
			/* translators: %1$s: exported finding count; %2$s: total findings. */
			'export_progress'              => __( 'Exporting %1$s / %2$s findings…', 'site-internals' ),
			'export_ready'                 => __( 'Download prepared.', 'site-internals' ),
			'export_failed'                => __( 'Export unavailable. The inspection may have expired or changed. No partial file was downloaded.', 'site-internals' ),
			'export_large'                 => __( 'Export exceeds the 64 MiB browser download limit. No partial file was downloaded.', 'site-internals' ),
			'export_busy'                  => __( 'An export is in progress.', 'site-internals' ),
		);
	}
}

