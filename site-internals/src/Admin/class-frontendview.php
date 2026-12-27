<?php
/**
 * Frontend view definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
require_once dirname( __DIR__ ) . '/Support/class-requestinput.php';
use UIBMS\WPInternals\Support\RequestInput;

require_once dirname( __DIR__ ) . '/Diagnostics/class-frontend.php';
use UIBMS\WPInternals\Diagnostics\Frontend;

/**
 * Frontend view class.
 */
final class FrontendView {

	/**
	 * T.
	 *
	 * @param string $value Value.
	 * @return string
	 */
	private static function t( string $value ): string {
		return TextCatalog::get( $value );}
	/**
	 * E.
	 *
	 * @param mixed $value Value.
	 */
	private static function e( $value ): void {
		echo esc_html( (string) $value );}
	/**
	 * Size.
	 *
	 * @param mixed $bytes Bytes.
	 * @return string
	 */
	private static function size( $bytes ): string {
		return is_int( $bytes ) ? number_format_i18n( $bytes ) . ' B' : __( 'Not verified', 'site-internals' );}
	/**
	 * Summary size.
	 *
	 * @param int $bytes Bytes.
	 * @return string
	 */
	private static function summary_size( int $bytes ): string {
		return self::size( $bytes ) . ( $bytes >= 1024 ? ' (' . number_format_i18n( $bytes / 1024, 1 ) . ' KiB)' : '' );}

	/**
	 * Render.
	 */
	public static function render(): void {
		$result = null;
		$choice = 'home';
		if ( ! Frontend::permitted() ) {
			echo '<section class="panel"><p>' . esc_html( __( 'Frontend diagnostics are restricted.', 'site-internals' ) ) . '</p></section>';
			return;}
		$search = RequestInput::search( 'wpi_frontend_search' );
		if ( strlen( $search ) > 100 ) {
			$search = '';
		}
		$type    = RequestInput::get( 'wpi_frontend_type', 'all' );
		$allowed = Frontend::post_types();
		if ( 'all' !== $type && ! in_array( $type, $allowed, true ) ) {
			$type = 'all';
		}
		$number     = RequestInput::get( 'wpi_frontend_content_page', '1' );
		$number     = is_string( $number ) && preg_match( '/\A[1-9][0-9]{0,3}\z/D', $number ) ? min( 1000, (int) $number ) : 1;
		$url        = admin_url( 'admin.php?page=wp-internals&wpi_view=frontend' );
		$picker_url = add_query_arg(
			array(
				'wpi_frontend_search'       => rawurlencode( $search ),
				'wpi_frontend_type'         => $type,
				'wpi_frontend_content_page' => $number,
			),
			$url
		);
		if ( ( RequestInput::server( 'REQUEST_METHOD', '' ) ) === 'POST' && ( RequestInput::post( 'wpi_frontend_action', '' ) ) === 'inspect' ) {
			$candidate = RequestInput::post( 'wpi_frontend_page' );
			$nonce     = RequestInput::post( 'wpi_frontend_nonce' );
			$valid     = is_string( $candidate ) && is_string( $nonce ) && wp_verify_nonce( $nonce, 'wpi_frontend_inspect' );
			foreach ( RequestInput::post_fields() as $key => $value ) {
				if ( ! in_array( $key, array( 'wpi_frontend_action', 'wpi_frontend_page', 'wpi_frontend_nonce' ), true ) || ! is_string( $value ) ) {
					$valid = false;
				}
			}
			if ( $valid ) {
				$choice = $candidate;
				try {
					$result = Frontend::inspect( $choice );
				} catch ( \Throwable $error ) {
					$result = array( 'error' => 'http' );}
			} else {
				$result = array( 'error' => 'restricted' );
			}
		}
		$options       = Frontend::pages( $search, $type, $number );
		$more          = count( $options ) > Frontend::PAGE_LIMIT;
		$options       = array_slice( $options, 0, Frontend::PAGE_LIMIT );
		$selected_post = Frontend::content( $choice );
		if ( $selected_post && ! in_array( $selected_post->ID, array_column( $options, 'ID' ), true ) ) {
			array_unshift( $options, $selected_post );
		}
		?>
		<section class="panel stack" id="wpi-frontend">
			<h2><?php self::e( __( 'Frontend Diagnostics', 'site-internals' ) ); ?></h2>
			<p class="wpi-muted"><?php self::e( __( 'Inspect one published page or blog post as an anonymous visitor. No scripts execute in this analysis and no settings change.', 'site-internals' ) ); ?></p>
			<div class="wpi-frontend-toolbar" data-frontend-combo>
				<span id="wpi-frontend-content-label" class="wpi-frontend-content-label"><?php esc_html_e( 'Public content', 'site-internals' ); ?></span>
				<details class="wpi-frontend-combo" 
				<?php
				if ( null === $result && ( '' !== $search || 'all' !== $type || $number > 1 ) ) :
					?>
open<?php endif; ?>>
					<summary aria-labelledby="wpi-frontend-content-label wpi-frontend-current-label"><span id="wpi-frontend-current-label" data-frontend-current>
					<?php
					self::e(
						$selected_post ? ( $selected_post->post_title ? $selected_post->post_title : sprintf(
						/* translators: WordPress post ID of a published item without a title. */
							__( 'Untitled (%d)', 'site-internals' ),
							$selected_post->ID
						) ) : __(
							'Homepage',
							'site-internals'
						)
					);
					?>
					</span></summary>
					<div class="wpi-frontend-combo-panel">
				<form method="get" class="wpi-frontend-content-search" data-frontend-combo-search action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
					<input type="hidden" name="page" value="wp-internals"><input type="hidden" name="wpi_view" value="frontend">
					<label for="wpi-frontend-content-type" class="screen-reader-text"><?php esc_html_e( 'Content type', 'site-internals' ); ?></label>
					<select id="wpi-frontend-content-type" name="wpi_frontend_type">
						<option value="all" <?php selected( $type, 'all' ); ?>><?php esc_html_e( 'All content', 'site-internals' ); ?></option>
						<option value="page" <?php selected( $type, 'page' ); ?>><?php esc_html_e( 'Pages', 'site-internals' ); ?></option>
						<option value="post" <?php selected( $type, 'post' ); ?>><?php esc_html_e( 'Blog posts', 'site-internals' ); ?></option>
						<?php
						foreach ( Frontend::post_types() as $pt ) :
							if ( in_array( $pt, array( 'page', 'post' ), true ) ) {
								continue;
							}
							$pt_obj = function_exists( 'get_post_type_object' ) ? get_post_type_object( $pt ) : null;
							$pt_lbl = $pt_obj && ! empty( $pt_obj->labels->name ) ? $pt_obj->labels->name : ucfirst( $pt );
							?>
							<option value="<?php echo esc_attr( $pt ); ?>" <?php selected( $type, $pt ); ?>><?php self::e( $pt_lbl ); ?></option>
						<?php endforeach; ?>
					</select>
					<label for="wpi-frontend-content-search" class="screen-reader-text"><?php esc_html_e( 'Search pages and posts', 'site-internals' ); ?></label>
					<input type="search" id="wpi-frontend-content-search" name="wpi_frontend_search" maxlength="100" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search pages and posts', 'site-internals' ); ?>">
					<button type="submit" class="button wpi-frontend-search-button" aria-label="<?php esc_attr_e( 'Search content', 'site-internals' ); ?>" title="<?php esc_attr_e( 'Search content', 'site-internals' ); ?>"><span class="dashicons dashicons-search" aria-hidden="true"></span></button>
					<?php
					if ( '' !== $search || 'all' !== $type ) :
						?>
<a href="<?php echo esc_url( $url ); ?>"><?php esc_html_e( 'Clear', 'site-internals' ); ?></a><?php endif; ?>
				</form>
					<select id="wpi-frontend-page" name="wpi_frontend_page" form="wpi-frontend-analyze" size="7" aria-labelledby="wpi-frontend-content-label">
						<option value="home" <?php selected( $choice, 'home' ); ?>><?php esc_html_e( 'Homepage', 'site-internals' ); ?></option>
						<?php
						$group_labels = array();
						foreach ( Frontend::post_types() as $pt ) {
							if ( 'page' === $pt ) {
								$group_labels[ $pt ] = __( 'Pages', 'site-internals' );
							} elseif ( 'post' === $pt ) {
								$group_labels[ $pt ] = __( 'Blog posts', 'site-internals' );
							} else {
								$pt_obj              = function_exists( 'get_post_type_object' ) ? get_post_type_object( $pt ) : null;
								$group_labels[ $pt ] = $pt_obj && ! empty( $pt_obj->labels->name ) ? $pt_obj->labels->name : ucfirst( $pt );
							}
						}
						foreach ( $group_labels as $kind => $label ) :
							$group = array_filter(
								$options,
								static function ( $post ) use ( $kind ) {
									return $post->post_type === $kind;
								}
							);
							if ( ! $group ) {
								continue;
							}
							?>
							<optgroup label="<?php echo esc_attr( $label ); ?>">
							<?php foreach ( $group as $post ) : ?>
								<option value="<?php echo esc_attr( (string) $post->ID ); ?>" <?php selected( $choice, (string) $post->ID ); ?>>
								<?php
								self::e(
									$post->post_title ? $post->post_title : sprintf(
									/* translators: WordPress post ID of a published item without a title. */
										__( 'Untitled (%d)', 'site-internals' ),
										$post->ID
									)
								);
								?>
					</option>
							<?php endforeach; ?>
							</optgroup>
						<?php endforeach; ?>
					</select>
						<div class="wpi-frontend-combo-options" data-frontend-combo-options hidden></div>
					<div class="wpi-frontend-content-paging" data-frontend-combo-pages>
					<?php
					if ( $number > 1 ) :
						?>
<a href="<?php echo esc_url( add_query_arg( 'wpi_frontend_content_page', $number - 1, $picker_url ) ); ?>"><?php esc_html_e( 'Previous', 'site-internals' ); ?></a><?php endif; ?>
					<?php
					if ( $more && $number < 1000 ) :
						?>
<a href="<?php echo esc_url( add_query_arg( 'wpi_frontend_content_page', $number + 1, $picker_url ) ); ?>"><?php esc_html_e( 'Next', 'site-internals' ); ?></a><?php endif; ?>
					<?php
					if ( $number > 1 || $more ) :
						?>
<span class="wpi-muted">
						<?php
						echo esc_html(
							sprintf(
							/* translators: Current page number in content search results. */
								__( 'Results page %d', 'site-internals' ),
								$number
							)
						);
						?>
					</span><?php endif; ?>
					<?php
					if ( ! $options ) :
						?>
<span class="wpi-muted"><?php esc_html_e( 'No matching published content. Homepage remains available.', 'site-internals' ); ?></span><?php endif; ?>
					</div>
						<p class="wpi-muted wpi-frontend-combo-status" data-frontend-combo-status role="status" hidden></p>
						<span data-frontend-combo-messages hidden data-loading="<?php esc_attr_e( 'Searching…', 'site-internals' ); ?>" data-failed="<?php esc_attr_e( 'Search could not be completed. Try again.', 'site-internals' ); ?>"></span>
					</div>
				</details>
				<form method="post" id="wpi-frontend-analyze" class="wpi-frontend-content-analyze" action="<?php echo esc_url( $url ); ?>">
					<input type="hidden" name="wpi_frontend_action" value="inspect">
					<input type="hidden" name="wpi_frontend_nonce" value="<?php echo esc_attr( wp_create_nonce( 'wpi_frontend_inspect' ) ); ?>">
					<button type="submit" class="button button-primary"><?php esc_html_e( 'Analyze page', 'site-internals' ); ?></button>
				</form>
			</div>
			<?php
			if ( null !== $result ) {
				self::report( $result );}
			?>
			<details class="wpi-frontend-method">
				<summary><?php esc_html_e( 'Analysis methodology and limitations', 'site-internals' ); ?></summary>
				<p><?php esc_html_e( 'Homepage, published pages and blog posts. Browse or search up to 50 records at a time; password-protected and unpublished content is excluded. One request, 5-second requested timeout, 512 KiB HTML limit, no asset downloads. Results are not stored.', 'site-internals' ); ?></p>
				<p><?php esc_html_e( 'File sizes are on disk, not compressed transfer sizes. Inline sizes are parsed text. Request time is not browser load time. WordPress dependency graphs, dynamic imports, runtime execution and unused code cannot be verified from HTML.', 'site-internals' ); ?></p>
			</details>
		</section>
		<?php
	}

	/**
	 * Report.
	 *
	 * @param array $r R.
	 */
	private static function report( array $r ): void {
		if ( isset( $r['error'] ) ) {
			$messages = array(
				'restricted' => 'Permission or request verification failed.',
				'parser'     => 'HTML parsing is unavailable or failed.',
				'target'     => 'This page is unavailable or could not be validated as a safe public site URL.',
				'http'       => 'A complete successful HTML response was unavailable. Redirects are not followed.',
				'limit'      => 'The document exceeded the 512 KiB analysis limit. No partial result is presented.',
			);
			echo '<p role="status">' . esc_html( TextCatalog::get( $messages[ $r['error'] ] ?? 'Analysis unavailable.' ) ) . '</p>';
			return;
		}
		$count    = count( $r['rows'] );
		$script   = (int) ( $r['script_count'] ?? 0 );
		$styles   = (int) ( $r['style_count'] ?? 0 );
		$data_cnt = (int) ( $r['data_count'] ?? 0 );
		$inline   = 0;
		foreach ( $r['rows'] as $row ) {
			if ( 'inline' === $row['source'] ) {
				++$inline;
			}
		}
		if ( 0 === $script && 0 === $styles && 0 === $data_cnt && $count > 0 ) {
			foreach ( $r['rows'] as $row ) {
				if ( 'script' === $row['kind'] ) {
					++$script;
				} elseif ( 'data' === $row['kind'] ) {
					++$data_cnt;
				} else {
					++$styles;
				}
			}
		}
		$html_gz_note   = isset( $r['html_gzip_bytes'] ) && is_int( $r['html_gzip_bytes'] ) ? ' · ~' . self::summary_size( $r['html_gzip_bytes'] ) . ' gzip' : '';
		$inline_gz_note = isset( $r['inline_gzip_bytes'] ) && is_int( $r['inline_gzip_bytes'] ) && $r['inline_gzip_bytes'] > 0 ? ' · ~' . self::summary_size( $r['inline_gzip_bytes'] ) . ' gzip' : '';
		$local_gz_note  = isset( $r['known_gzip_bytes'] ) && is_int( $r['known_gzip_bytes'] ) && $r['known_gzip_bytes'] > 0 ? ' · ~' . self::summary_size( $r['known_gzip_bytes'] ) . ' gzip' : '';
		$time_label     = isset( $r['ttfb_ms'], $r['parse_ms'] )
			? sprintf(
				/* translators: 1: total ms, 2: request ms, 3: parse ms. */
				__( '%1$s ms (%2$s fetch · %3$s parse)', 'site-internals' ),
				number_format_i18n( $r['request_ms'] ),
				number_format_i18n( $r['ttfb_ms'] ),
				number_format_i18n( $r['parse_ms'] )
			)
			: number_format_i18n( $r['request_ms'] ) . ' ms';
		?>
		<div class="wpi-frontend-result">
			<section aria-labelledby="wpi-frontend-summary">
				<div class="wpi-frontend-heading"><h3 id="wpi-frontend-summary"><?php esc_html_e( 'Document and assets', 'site-internals' ); ?></h3><span class="wpi-muted"><?php esc_html_e( 'Current analysis · results are not stored', 'site-internals' ); ?></span></div>
				<div class="wpi-frontend-metrics">
					<?php
					self::metric(
						__( 'Document', 'site-internals' ),
						array(
							__( 'HTML response size', 'site-internals' )        => self::summary_size( $r['html_bytes'] ) . $html_gz_note,
							__( 'Request and analysis time', 'site-internals' ) => $time_label,
						)
					);
					self::metric(
						__( 'Declarations', 'site-internals' ),
						array(
							__( 'Asset declarations', 'site-internals' ) => number_format_i18n( $r['total'] ) . ' (' . sprintf( /* translators: 1: script count, 2: CSS count, 3: data count. */ __( '%1$d JS · %2$d CSS · %3$d data', 'site-internals' ), $script, $styles, $data_cnt ) . ')',
							__( 'Render-blocking / delayed', 'site-internals' ) => sprintf( /* translators: 1: blocking count, 2: delayed count. */ __( '%1$d blocking · %2$d delayed', 'site-internals' ), (int) ( $r['render_blocking_count'] ?? 0 ), (int) ( $r['delayed_count'] ?? 0 ) ),
						)
					);
					self::metric(
						__( 'Content', 'site-internals' ),
						array(
							__( 'Parsed inline content', 'site-internals' )         => self::summary_size( $r['inline_bytes'] ) . $inline_gz_note,
							__( 'Unique known local file sizes', 'site-internals' ) => self::summary_size( $r['known_bytes'] ) . $local_gz_note,
						)
					);
					self::metric(
						__( 'Validation', 'site-internals' ),
						array(
							__( 'Unverified file sizes', 'site-internals' ) => number_format_i18n( $r['unknown'] ),
							__( 'Repeated declarations', 'site-internals' ) => number_format_i18n( $r['duplicates'] ),
						),
						( $r['unknown'] || $r['duplicates'] ) ? 'attention' : 'neutral'
					);
					?>
				</div>
			</section>
			<?php
			if ( $r['total'] > $count ) :
				?>
<p class="wpi-frontend-notice" role="status"><?php esc_html_e( 'Partial inventory: only the first 160 declarations were inspected. Distributions and inventory describe only inspected declarations.', 'site-internals' ); ?></p><?php endif; ?>
			<?php
			if ( $r['base'] ) :
				?>
<p class="wpi-frontend-notice" role="status"><?php esc_html_e( 'A base element is present; relative asset resolution was withheld.', 'site-internals' ); ?></p><?php endif; ?>
			<div class="wpi-frontend-analysis">
				<section class="wpi-frontend-card">
					<h3><?php esc_html_e( 'Document composition', 'site-internals' ); ?></h3>
					<div class="wpi-frontend-card-body">
						<?php $maximum = max( 1, $r['html_bytes'], $r['inline_bytes'] ); ?>
						<?php
						self::bar( __( 'HTML response', 'site-internals' ), self::summary_size( $r['html_bytes'] ), $r['html_bytes'], $maximum, 'first' );
						self::bar( __( 'Parsed inline content', 'site-internals' ), self::summary_size( $r['inline_bytes'] ), $r['inline_bytes'], $maximum, 'second' );
						?>
						<p class="wpi-muted"><?php esc_html_e( 'Independent byte measurements on a common scale. Parsed text can differ from raw HTML bytes.', 'site-internals' ); ?></p>
					</div>
				</section>
				<?php
				$exec_total = max( 1, $script + $styles + $data_cnt );
				?>
				<section class="wpi-frontend-card">
					<h3><?php esc_html_e( 'Assets by type', 'site-internals' ); ?></h3>
					<div class="wpi-frontend-card-body">
						<div class="wpi-frontend-distribution-total"><strong><?php self::e( number_format_i18n( $script + $styles + $data_cnt ) ); ?></strong> <span class="wpi-muted"><?php esc_html_e( 'inspected declarations', 'site-internals' ); ?></span></div>
						<?php
						self::bar( __( 'Executable JS', 'site-internals' ), number_format_i18n( $script ) . ' (' . number_format_i18n( 100 * $script / $exec_total, 1 ) . '%)', $script, $exec_total, 'first' );
						self::bar( __( 'CSS stylesheets', 'site-internals' ), number_format_i18n( $styles ) . ' (' . number_format_i18n( 100 * $styles / $exec_total, 1 ) . '%)', $styles, $exec_total, 'second' );
						self::bar( __( 'Data / metadata', 'site-internals' ), number_format_i18n( $data_cnt ) . ' (' . number_format_i18n( 100 * $data_cnt / $exec_total, 1 ) . '%)', $data_cnt, $exec_total, 'neutral' );
						?>
					</div>
				</section>
				<?php
				self::distribution( __( 'Assets by source', 'site-internals' ), __( 'Inline', 'site-internals' ), $inline, __( 'Referenced', 'site-internals' ), $count - $inline );
				?>
			</div>
			<?php self::signals( $r ); ?>
			<section class="wpi-frontend-card wpi-frontend-advisor">
				<h3><?php esc_html_e( 'Optimization advisor', 'site-internals' ); ?></h3>
				<?php
				if ( $r['unknown'] ) :
					self::advice(
						__( 'Unverified asset sizes', 'site-internals' ),
						__( 'Review', 'site-internals' ),
						sprintf(
							/* translators: Localized number of resource declarations without a verified size. */
							_n( '%s declaration has no verified file size.', '%s declarations have no verified file size.', (int) $r['unknown'], 'site-internals' ),
							number_format_i18n( $r['unknown'] )
						),
						__( 'Inspect unverified or external resources in browser developer tools before drawing size or performance conclusions.', 'site-internals' ),
						'attention'
					);
				endif;
				?>
				<?php
				if ( $r['duplicates'] ) :
					self::advice(
						__( 'Repeated declarations', 'site-internals' ),
						__( 'Review', 'site-internals' ),
						sprintf(
						/* translators: Localized number of repeated resource declarations. */
							__( '%s repeated resource declarations observed.', 'site-internals' ),
							number_format_i18n( $r['duplicates'] )
						),
						__( 'Review repeated identical resource URLs and verify whether the owning component enqueues them more than once.', 'site-internals' ),
						'attention'
					);
				else :
					self::advice( __( 'Repeated declarations', 'site-internals' ), __( 'Observation', 'site-internals' ), __( 'No repeated resource URLs observed in the inspected declarations.', 'site-internals' ), __( 'A declaration inventory does not establish whether requests are deduplicated by the browser.', 'site-internals' ), 'neutral' );
endif;
				?>
				<?php
				if ( $r['html_bytes'] > 262144 ) :
					self::advice( __( 'HTML response size', 'site-internals' ), __( 'Review', 'site-internals' ), self::summary_size( $r['html_bytes'] ), __( 'Review the large HTML response and unnecessary inline content. This is a review threshold, not a speed score.', 'site-internals' ), 'attention' );
endif;
				?>
				<?php
				self::advice( __( 'Inline asset composition', 'site-internals' ), __( 'Information', 'site-internals' ), self::summary_size( $r['inline_bytes'] ), __( 'Inspect the largest inline declarations where relevant. Inline content alone is not evidence of a performance issue.', 'site-internals' ), 'information' );
				self::advice( __( 'Script loading strategy', 'site-internals' ), __( 'Information', 'site-internals' ), __( 'Review declared loading attributes.', 'site-internals' ), __( 'Review script ordering, module and async/defer attributes; do not change loading strategy without verifying dependencies. No asset can be proven unused by this scan.', 'site-internals' ), 'information' );
				?>
			</section>
			<?php self::inventory( $r['rows'] ); ?>
		</div>
		<?php
	}

	/**
	 * Render extended engine signals (HTTP headers, DOM, Images, Hints, Owners, Origins, Largest).
	 *
	 * @param array $r Analysis result array.
	 */
	private static function signals( array $r ): void {
		$hdrs   = is_array( $r['headers'] ?? null ) ? $r['headers'] : array();
		$dom    = is_array( $r['dom'] ?? null ) ? $r['dom'] : array();
		$imgs   = is_array( $r['images'] ?? null ) ? $r['images'] : array();
		$hints  = is_array( $r['hints'] ?? null ) ? $r['hints'] : array();
		$owners = is_array( $r['owners'] ?? null ) ? $r['owners'] : array();
		$origs  = is_array( $r['origins'] ?? null ) ? $r['origins'] : array();
		$large  = is_array( $r['largest'] ?? null ) ? $r['largest'] : array();
		if ( ! $hdrs && ! $dom && ! $imgs && ! $hints ) {
			return;
		}
		?>
		<div class="wpi-frontend-metrics">
			<?php
			if ( $hdrs ) {
				self::metric(
					__( 'HTTP & Cache headers', 'site-internals' ),
					array(
						__( 'Cache status', 'site-internals' )     => '' !== ( $hdrs['cache_status'] ?? '' ) ? $hdrs['cache_status'] : __( 'Not reported', 'site-internals' ),
						__( 'Security headers', 'site-internals' ) => sprintf( /* translators: 1: present count, 2: total count. */ __( '%1$d / %2$d present', 'site-internals' ), count( $hdrs['security_present'] ?? array() ), count( $hdrs['security_present'] ?? array() ) + count( $hdrs['security_missing'] ?? array() ) ),
					),
					count( $hdrs['security_missing'] ?? array() ) >= 4 ? 'attention' : 'neutral'
				);
			}
			if ( $dom ) {
				self::metric(
					__( 'DOM health', 'site-internals' ),
					array(
						__( 'Total elements', 'site-internals' ) => number_format_i18n( (int) ( $dom['nodes'] ?? 0 ) ) . ' (' . sprintf( /* translators: %d: depth. */ __( 'depth %d', 'site-internals' ), (int) ( $dom['max_depth'] ?? 0 ) ) . ')',
						__( 'HTML comments', 'site-internals' )  => sprintf( /* translators: 1: count, 2: formatted bytes. */ __( '%1$s (%2$s)', 'site-internals' ), number_format_i18n( (int) ( $dom['comments'] ?? 0 ) ), self::size( (int) ( $dom['comment_bytes'] ?? 0 ) ) ),
					),
					(int) ( $dom['nodes'] ?? 0 ) > 1500 ? 'attention' : 'neutral'
				);
			}
			if ( $imgs ) {
				self::metric(
					__( 'Images', 'site-internals' ),
					array(
						__( 'Images / missing W×H', 'site-internals' ) => sprintf( /* translators: 1: total, 2: missing dimensions. */ __( '%1$d total · %2$d missing dims', 'site-internals' ), (int) ( $imgs['total'] ?? 0 ), (int) ( $imgs['missing_dimensions'] ?? 0 ) ),
						__( 'Lazy / WebP-AVIF', 'site-internals' )     => sprintf( /* translators: 1: lazy count, 2: modern format count. */ __( '%1$d lazy · %2$d modern', 'site-internals' ), (int) ( $imgs['lazy_loaded'] ?? 0 ), (int) ( $imgs['modern_format'] ?? 0 ) ),
					),
					(int) ( $imgs['missing_dimensions'] ?? 0 ) > 0 ? 'attention' : 'neutral'
				);
			}
			if ( $hints ) {
				self::metric(
					__( 'Resource hints & fonts', 'site-internals' ),
					array(
						__( 'Preload / Preconnect', 'site-internals' ) => sprintf( /* translators: 1: preload count, 2: preconnect count. */ __( '%1$d preload · %2$d preconnect', 'site-internals' ), (int) ( $hints['preload'] ?? 0 ), (int) ( $hints['preconnect'] ?? 0 ) ),
						__( 'Font origins', 'site-internals' )         => ! empty( $hints['font_hosts'] ) ? implode( ', ', $hints['font_hosts'] ) : __( 'None declared', 'site-internals' ),
					)
				);
			}
			?>
		</div>
		<?php if ( $owners || $origs || $large ) : ?>
			<div class="wpi-frontend-analysis">
				<?php if ( $owners ) : ?>
					<section class="wpi-frontend-card">
						<h3><?php esc_html_e( 'Asset owners (top)', 'site-internals' ); ?></h3>
						<div class="wpi-frontend-card-body">
							<?php
							foreach ( array_slice( $owners, 0, 5, true ) as $owner_key => $stats ) :
								self::bar( (string) $owner_key, sprintf( /* translators: 1: count, 2: bytes. */ __( '%1$d · %2$s', 'site-internals' ), (int) $stats['count'], self::size( (int) $stats['bytes'] ) ), (int) $stats['bytes'], max( 1, (int) ( reset( $owners )['bytes'] ?? 1 ) ), 'first' );
							endforeach;
							?>
						</div>
					</section>
				<?php endif; ?>
				<?php if ( $large ) : ?>
					<section class="wpi-frontend-card">
						<h3><?php esc_html_e( 'Largest assets (top 5)', 'site-internals' ); ?></h3>
						<div class="wpi-frontend-card-body">
							<?php
							$max_l = max( 1, (int) ( $large[0]['bytes'] ?? 1 ) );
							foreach ( $large as $lr ) :
								$ll = '' !== ( $lr['handle'] ?? '' ) ? $lr['handle'] : ( '' !== ( $lr['label'] ?? '' ) ? $lr['label'] : ( $lr['identity']['title'] ?? __( 'Inline block', 'site-internals' ) ) );
								self::bar( (string) $ll, self::summary_size( (int) $lr['bytes'] ), (int) $lr['bytes'], $max_l, 'second' );
							endforeach;
							?>
						</div>
					</section>
				<?php endif; ?>
				<?php if ( $origs ) : ?>
					<section class="wpi-frontend-card">
						<h3><?php esc_html_e( 'Third-party origins', 'site-internals' ); ?></h3>
						<div class="wpi-frontend-card-body">
							<?php
							$max_o = max( 1, (int) reset( $origs ) );
							foreach ( array_slice( $origs, 0, 5, true ) as $host => $cnt ) :
								self::bar( (string) $host, number_format_i18n( (int) $cnt ), (int) $cnt, $max_o, 'neutral' );
							endforeach;
							?>
						</div>
					</section>
				<?php endif; ?>
			</div>
		<?php endif; ?>
		<?php
	}

	/**
	 * Metric.
	 *
	 * @param string $title Title.
	 * @param array  $values Values.
	 * @param string $tone Tone.
	 */
	private static function metric( string $title, array $values, string $tone = 'neutral' ): void {
		?>
		<section class="wpi-frontend-metric" data-tone="<?php echo esc_attr( $tone ); ?>">
			<h4><?php self::e( $title ); ?></h4>
			<dl>
			<?php
			foreach ( $values as $label => $value ) :
				?>
<div><dt><?php self::e( $label ); ?></dt><dd><?php self::e( $value ); ?></dd></div><?php endforeach; ?></dl>
		</section>
		<?php
	}

	/**
	 * Bar.
	 *
	 * @param string $label Label.
	 * @param string $value Value.
	 * @param int    $amount Amount.
	 * @param int    $maximum Maximum.
	 * @param string $tone Tone.
	 */
	private static function bar( string $label, string $value, int $amount, int $maximum, string $tone ): void {
		$percent = $maximum > 0 ? min( 100, max( 0, 100 * $amount / $maximum ) ) : 0;
		?>
		<div class="wpi-frontend-bar-item"><div><span><?php self::e( $label ); ?></span><strong><?php self::e( $value ); ?></strong></div>
			<div class="wpi-frontend-bar" aria-hidden="true"><span data-tone="<?php echo esc_attr( $tone ); ?>" style="inline-size:<?php echo esc_attr( (string) round( $percent, 2 ) ); ?>%"></span></div>
		</div>
		<?php
	}

	/**
	 * Distribution.
	 *
	 * @param string $title Title.
	 * @param string $first First.
	 * @param int    $a A.
	 * @param string $second Second.
	 * @param int    $b B.
	 */
	private static function distribution( string $title, string $first, int $a, string $second, int $b ): void {
		$total = $a + $b;
		?>
		<section class="wpi-frontend-card">
			<h3><?php self::e( $title ); ?></h3>
			<div class="wpi-frontend-card-body">
				<div class="wpi-frontend-distribution-total"><strong><?php self::e( number_format_i18n( $total ) ); ?></strong> <span class="wpi-muted"><?php esc_html_e( 'inspected declarations', 'site-internals' ); ?></span></div>
				<?php
				self::bar( $first, number_format_i18n( $a ) . ( $total ? ' (' . number_format_i18n( 100 * $a / $total, 1 ) . '%)' : '' ), $a, $total, 'first' );
				self::bar( $second, number_format_i18n( $b ) . ( $total ? ' (' . number_format_i18n( 100 * $b / $total, 1 ) . '%)' : '' ), $b, $total, 'second' );
				?>
			</div>
		</section>
		<?php
	}

	/**
	 * Advice.
	 *
	 * @param string $title Title.
	 * @param string $label Label.
	 * @param string $observed Observed.
	 * @param string $explanation Explanation.
	 * @param string $tone Tone.
	 */
	private static function advice( string $title, string $label, string $observed, string $explanation, string $tone ): void {
		?>
		<details class="wpi-frontend-advice">
			<summary><span class="wpi-frontend-advice-summary"><strong><?php self::e( $title ); ?></strong><span class="wpi-frontend-chip" data-tone="<?php echo esc_attr( $tone ); ?>"><?php self::e( $label ); ?></span><span><?php self::e( $observed ); ?></span></span></summary>
			<p><?php self::e( $explanation ); ?></p>
		</details>
		<?php
	}

	/**
	 * Inventory.
	 *
	 * @param array $rows Rows.
	 */
	private static function inventory( array $rows ): void {
		?>
		<section class="wpi-frontend-card wpi-frontend-inventory" data-frontend-inventory aria-labelledby="wpi-frontend-inventory-heading">
			<div class="wpi-frontend-inventory-head"><h3 id="wpi-frontend-inventory-heading"><?php esc_html_e( 'Asset inventory', 'site-internals' ); ?> <span class="wpi-frontend-count"><?php self::e( number_format_i18n( count( $rows ) ) ); ?></span></h3></div>
			<?php
			if ( ! $rows ) :
				?>
<p class="wpi-frontend-card-body"><?php esc_html_e( 'No script or stylesheet declarations were observed.', 'site-internals' ); ?></p></section>
				<?php
				return;
endif;
			?>
			<div class="wpi-frontend-filters" data-frontend-filters hidden>
				<label><?php esc_html_e( 'Search assets', 'site-internals' ); ?><input type="search" data-frontend-search placeholder="<?php esc_attr_e( 'Asset, markup ID or source…', 'site-internals' ); ?>"></label>
				<label><?php esc_html_e( 'Type', 'site-internals' ); ?><select data-frontend-type>
					<option value=""><?php esc_html_e( 'All types', 'site-internals' ); ?></option><option value="script"><?php esc_html_e( 'Script', 'site-internals' ); ?></option><option value="stylesheet"><?php esc_html_e( 'CSS', 'site-internals' ); ?></option><option value="data"><?php esc_html_e( 'Data / metadata', 'site-internals' ); ?></option>
				</select></label>
				<label><?php esc_html_e( 'Source', 'site-internals' ); ?><select data-frontend-source>
					<option value=""><?php esc_html_e( 'All sources', 'site-internals' ); ?></option><option value="inline"><?php esc_html_e( 'Inline', 'site-internals' ); ?></option><option value="referenced"><?php esc_html_e( 'Referenced', 'site-internals' ); ?></option><option value="plugin"><?php esc_html_e( 'Plugin', 'site-internals' ); ?></option><option value="theme"><?php esc_html_e( 'Theme', 'site-internals' ); ?></option><option value="core"><?php esc_html_e( 'Core', 'site-internals' ); ?></option><option value="cache"><?php esc_html_e( 'Cache', 'site-internals' ); ?></option><option value="uploads"><?php esc_html_e( 'Uploads', 'site-internals' ); ?></option><option value="external"><?php esc_html_e( 'External', 'site-internals' ); ?></option><option value="unverified"><?php esc_html_e( 'Unverified size', 'site-internals' ); ?></option><option value="duplicate"><?php esc_html_e( 'Repeated URLs', 'site-internals' ); ?></option>
				</select></label>
				<label><?php esc_html_e( 'Sort by', 'site-internals' ); ?><select data-frontend-sort>
					<option value="order"><?php esc_html_e( 'Declaration order', 'site-internals' ); ?></option><option value="size-desc"><?php esc_html_e( 'Size: largest first', 'site-internals' ); ?></option><option value="size-asc"><?php esc_html_e( 'Size: smallest first', 'site-internals' ); ?></option><option value="type"><?php esc_html_e( 'Type', 'site-internals' ); ?></option>
				</select></label>
				<div class="wpi-frontend-filter-actions"><button type="button" class="button" data-frontend-expand><?php esc_html_e( 'Expand all', 'site-internals' ); ?></button><button type="button" class="button" data-frontend-collapse><?php esc_html_e( 'Collapse all', 'site-internals' ); ?></button></div>
			</div>
			<div class="wpi-frontend-table-scroll" tabindex="0" role="region" aria-labelledby="wpi-frontend-inventory-heading">
				<table class="wpi-frontend-table">
					<thead><tr><th scope="col" class="wpi-frontend-disclosure-col"><span class="screen-reader-text"><?php esc_html_e( 'Details', 'site-internals' ); ?></span></th><th scope="col"><?php esc_html_e( 'Order', 'site-internals' ); ?></th><th scope="col"><?php esc_html_e( 'Type', 'site-internals' ); ?></th><th scope="col"><?php esc_html_e( 'Asset / markup ID', 'site-internals' ); ?></th><th scope="col"><?php esc_html_e( 'Source', 'site-internals' ); ?></th><th scope="col"><?php esc_html_e( 'Size', 'site-internals' ); ?></th><th scope="col"><?php esc_html_e( 'Loading attributes', 'site-internals' ); ?></th></tr></thead>
					<tbody>
					<?php
					foreach ( $rows as $i => $row ) :
						$identity = $row['identity'] ?? array();
						$name     = '' !== $row['label'] ? $row['label'] : ( '' !== $row['handle'] ? $row['handle'] : sprintf(
						/* translators: Sequential asset number in the current inventory. */
							__( 'Unidentified asset %d', 'site-internals' ),
							$i + 1
						) );
						if ( 'inline' === $row['source'] ) {
							$name = ( $identity['title'] ?? __( 'Inline asset', 'site-internals' ) ) . ' — ' . ( '' !== $row['handle'] ? $row['handle'] : ( ( $identity['signature'] ?? '' ) !== '' ? $identity['signature'] : sprintf(
							/* translators: Sequential inventory row number used when an inline block has no other identifier. */
								__( 'Block %d', 'site-internals' ),
								$i + 1
							) ) );
						}
						?>
						<tr data-frontend-row data-order="<?php echo esc_attr( (string) ( $i + 1 ) ); ?>" data-kind="<?php echo esc_attr( $row['kind'] ); ?>" data-source="<?php echo esc_attr( $row['source'] ); ?>" data-bytes="<?php echo esc_attr( is_int( $row['bytes'] ) ? (string) $row['bytes'] : '' ); ?>" data-duplicate="<?php echo $row['duplicate'] ? '1' : '0'; ?>">
							<td class="wpi-frontend-disclosure"><button type="button" class="wpi-frontend-disclosure-button" data-frontend-disclosure hidden aria-expanded="true" aria-controls="wpi-frontend-detail-<?php echo esc_attr( (string) ( $i + 1 ) ); ?>" aria-label="
							<?php
							echo esc_attr(
								sprintf(
								/* translators: Name of the asset whose details the disclosure button opens. */
									__( 'Asset details: %s', 'site-internals' ),
									$name
								)
							);
							?>
					"><span aria-hidden="true"></span></button></td>
							<td><?php self::e( number_format_i18n( $i + 1 ) ); ?></td>
							<td><span class="wpi-frontend-chip" data-kind="<?php echo esc_attr( $row['kind'] ); ?>"><?php self::e( 'script' === $row['kind'] ? __( 'Script', 'site-internals' ) : ( 'data' === $row['kind'] ? __( 'Data', 'site-internals' ) : __( 'CSS', 'site-internals' ) ) ); ?></span></td>
							<td class="wpi-frontend-asset"><?php self::e( $name ); ?>
							<?php
							if ( $row['duplicate'] ) :
								?>
<span class="wpi-frontend-chip" data-tone="attention"><?php esc_html_e( 'Repeated URL', 'site-internals' ); ?></span><?php endif; ?></td>
							<td><?php self::e( TextCatalog::get( $row['source'] ) ); ?></td>
							<td class="wpi-frontend-size" 
							<?php
							if ( ! is_int( $row['bytes'] ) ) :
								?>
data-tone="attention"<?php endif; ?>><?php self::e( self::size( $row['bytes'] ) ); ?></td>
							<td><?php self::e( '' !== $row['mode'] ? $row['mode'] : __( 'None observed', 'site-internals' ) ); ?></td>
						</tr>
						<tr class="wpi-frontend-detail-row" id="wpi-frontend-detail-<?php echo esc_attr( (string) ( $i + 1 ) ); ?>" data-frontend-detail>
							<td colspan="7"><div class="wpi-frontend-resource">
								<dl><div><dt><?php esc_html_e( 'Asset label', 'site-internals' ); ?></dt><dd><?php self::e( $name ); ?></dd></div>
								<?php
								if ( ! empty( $identity['signature'] ) ) :
									?>
<div><dt><?php esc_html_e( 'Recognized signature', 'site-internals' ); ?></dt><dd><?php self::e( $identity['signature'] ); ?></dd></div><?php endif; ?>
								<?php
								if ( ! empty( $identity['fingerprint'] ) ) :
									?>
<div><dt><?php esc_html_e( 'Content fingerprint', 'site-internals' ); ?></dt><dd><?php self::e( $identity['fingerprint'] ); ?></dd></div><?php endif; ?>
								<div><dt><?php esc_html_e( 'Markup ID', 'site-internals' ); ?></dt><dd><?php self::e( '' !== $row['handle'] ? $row['handle'] : __( 'Not provided', 'site-internals' ) ); ?></dd></div>
								<div><dt><?php esc_html_e( 'Placement', 'site-internals' ); ?></dt><dd><?php self::e( 'head' === ( $row['placement'] ?? '' ) ? '<head>' : '<body>' ); ?></dd></div>
								<div><dt><?php esc_html_e( 'Owner', 'site-internals' ); ?></dt><dd><?php self::e( $row['owner'] ?? $row['source'] ); ?></dd></div>
								<?php if ( isset( $row['gzip_bytes'] ) && is_int( $row['gzip_bytes'] ) ) : ?>
									<div><dt><?php esc_html_e( 'Estimated gzip', 'site-internals' ); ?></dt><dd><?php self::e( self::summary_size( $row['gzip_bytes'] ) ); ?></dd></div>
								<?php endif; ?>
								<div><dt><?php esc_html_e( 'Size basis', 'site-internals' ); ?></dt><dd><?php self::e( 'inline' === $row['source'] ? __( 'Parsed text', 'site-internals' ) : ( is_int( $row['bytes'] ) ? __( 'Local file on disk', 'site-internals' ) : __( 'Not verified', 'site-internals' ) ) ); ?></dd></div></dl>
							</div></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
			<p class="wpi-frontend-empty" data-frontend-empty hidden><?php esc_html_e( 'No declarations match these filters.', 'site-internals' ); ?></p>
			<p class="wpi-frontend-inventory-status wpi-muted" role="status" data-frontend-count hidden><span data-frontend-visible></span> / <?php self::e( number_format_i18n( count( $rows ) ) ); ?> <?php esc_html_e( 'inspected declarations shown', 'site-internals' ); ?></p>
		</section>
		<?php
	}
}
