<?php
/**
 * Frontend Diagnostics UIBMS redesign view.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once dirname( __DIR__ ) . '/Support/class-requestinput.php';
require_once dirname( __DIR__ ) . '/Diagnostics/class-frontend.php';

use UIBMS\WPInternals\Diagnostics\Frontend;
use UIBMS\WPInternals\Support\RequestInput;

/**
 * Renders the redesigned Frontend Analyzer matching UIBMS tokens,
 * floating header with searchable popover picker, 6 separated KPI cards,
 * analytical Resource Breakdown & Page Signals, 4-tab workspace, and
 * clean expandable Asset Inventory.
 */
final class FrontendView {

	/**
	 * Format bytes cleanly.
	 *
	 * @param mixed $bytes Byte count or null.
	 * @return string
	 */
	private static function format_bytes( $bytes ): string {
		if ( ! is_int( $bytes ) ) {
			return __( 'Not verified', 'site-internals' );
		}
		if ( $bytes >= 1024 ) {
			return number_format_i18n( $bytes / 1024, 1 ) . ' KiB';
		}
		return number_format_i18n( $bytes ) . ' B';
	}

	/**
	 * Build post-type labels map.
	 *
	 * @return array<string, string>
	 */
	private static function type_labels(): array {
		$labels = array();
		foreach ( Frontend::post_types() as $pt ) {
			if ( 'page' === $pt ) {
				$labels[ $pt ] = __( 'Pages', 'site-internals' );
			} elseif ( 'post' === $pt ) {
				$labels[ $pt ] = __( 'Blog posts', 'site-internals' );
			} else {
				$obj           = function_exists( 'get_post_type_object' ) ? get_post_type_object( $pt ) : null;
				$labels[ $pt ] = $obj && ! empty( $obj->labels->name ) ? (string) $obj->labels->name : ucfirst( $pt );
			}
		}
		return $labels;
	}

	/**
	 * Build friendly slug or #ID display tag for the dropdown picker.
	 *
	 * @param \WP_Post $post Post object.
	 * @return string
	 */
	private static function item_tag( \WP_Post $post ): string {
		if ( '' !== (string) $post->post_name && strlen( (string) $post->post_name ) <= 22 ) {
			return '/' . $post->post_name . '/';
		}
		return '#' . (string) $post->ID;
	}

	/**
	 * Build the dynamic Recommendations accordion list from real analysis metrics.
	 *
	 * @param array $r Analysis result.
	 * @return array<int, array{tone: string, badge: string, title: string, sub: string, body: string}>
	 */
	private static function build_recommendations( array $r ): array {
		$items      = array();
		$risks      = is_array( $r['console_risks'] ?? null ) ? $r['console_risks'] : array();
		$hdrs       = is_array( $r['headers'] ?? null ) ? $r['headers'] : array();
		$imgs       = is_array( $r['images'] ?? null ) ? $r['images'] : array();
		$dom        = is_array( $r['dom'] ?? null ) ? $r['dom'] : array();
		$blocking   = (int) ( $r['render_blocking_count'] ?? 0 );
		$unknown    = (int) ( $r['unknown'] ?? 0 );
		$duplicates = (int) ( $r['duplicates'] ?? 0 );
		$inline_b   = (int) ( $r['inline_bytes'] ?? 0 );
		$html_b     = (int) ( $r['html_bytes'] ?? 0 );
		$sec_miss   = count( $hdrs['security_missing'] ?? array() );

		// Static console-error risks.
		if ( ! empty( $risks['mixed_content'] ) ) {
			$items[] = array(
				'tone'  => 'warning',
				'badge' => __( 'Console risk', 'site-internals' ),
				'title' => sprintf( /* translators: %d: count. */ _n( '%d mixed-content (http://) asset detected', '%d mixed-content (http://) assets detected', (int) $risks['mixed_content'], 'site-internals' ), (int) $risks['mixed_content'] ),
				'sub'   => __( 'Loading insecure HTTP resources on an HTTPS page triggers browser console errors.', 'site-internals' ),
				'body'  => __( 'Update these asset URLs to HTTPS so browsers do not block them or print Mixed Content warnings in DevTools.', 'site-internals' ),
			);
		}
		if ( ! empty( $risks['missing_local'] ) ) {
			$items[] = array(
				'tone'  => 'warning',
				'badge' => __( 'Console risk', 'site-internals' ),
				'title' => sprintf( /* translators: %d: count. */ _n( '%d local asset file missing on disk', '%d local asset files missing on disk', (int) $risks['missing_local'], 'site-internals' ), (int) $risks['missing_local'] ),
				'sub'   => __( 'Missing CSS or JS files trigger 404 "Failed to load resource" errors.', 'site-internals' ),
				'body'  => __( 'Clear stale page caches or verify that the referenced plugin/theme files still exist on the server.', 'site-internals' ),
			);
		}
		if ( ! empty( $risks['jquery_order_risk'] ) ) {
			$items[] = array(
				'tone'  => 'warning',
				'badge' => __( 'Console risk', 'site-internals' ),
				'title' => __( 'Inline jQuery call detected before or while jQuery is delayed', 'site-internals' ),
				'sub'   => __( 'Can cause "jQuery is not defined" errors if executed prematurely.', 'site-internals' ),
				'body'  => __( 'Verify whether your cache plugin delays or excludes inline scripts that call jQuery() directly.', 'site-internals' ),
			);
		}

		// Render-blocking.
		if ( $blocking > 0 ) {
			$items[] = array(
				'tone'  => 'warning',
				'badge' => __( 'Review', 'site-internals' ),
				'title' => sprintf( /* translators: %d: count. */ _n( '%d render-blocking resource in <head>', '%d render-blocking resources in <head>', $blocking, 'site-internals' ), $blocking ),
				'sub'   => __( 'Synchronous CSS or JS in <head> pauses first paint until downloaded and parsed.', 'site-internals' ),
				'body'  => __( 'Consider Critical CSS for large stylesheets and defer/async for non-essential scripts after verifying dependencies.', 'site-internals' ),
			);
		} elseif ( 0 === (int) ( $r['script_count'] ?? 0 ) || 0 === $blocking ) {
			$items[] = array(
				'tone'  => 'success',
				'badge' => __( 'Healthy', 'site-internals' ),
				'title' => __( 'Zero render-blocking resources in <head>', 'site-internals' ),
				'sub'   => sprintf( /* translators: %d: delayed count. */ __( '%d delayed · no synchronous <head> blockers detected.', 'site-internals' ), (int) ( $r['delayed_count'] ?? 0 ) ),
				'body'  => __( 'No synchronous stylesheet or external script in <head> blocks initial rendering.', 'site-internals' ),
			);
		}

		// Unverified sizes.
		if ( $unknown > 0 ) {
			$items[] = array(
				'tone'  => 'warning',
				'badge' => __( 'Review', 'site-internals' ),
				'title' => sprintf( /* translators: %d: count. */ _n( '%d asset size could not be verified locally', '%d asset sizes could not be verified locally', $unknown, 'site-internals' ), $unknown ),
				'sub'   => __( 'External CDN assets or unmapped local paths cannot be measured from disk.', 'site-internals' ),
				'body'  => __( 'Inspect unverified or external URLs in browser DevTools for exact transfer sizes and cache headers.', 'site-internals' ),
			);
		}

		// Security headers.
		if ( $sec_miss > 0 ) {
			$items[] = array(
				'tone'  => $sec_miss >= 4 ? 'warning' : 'info',
				'badge' => $sec_miss >= 4 ? __( 'Review', 'site-internals' ) : __( 'Opportunity', 'site-internals' ),
				'title' => sprintf( /* translators: 1: present, 2: total. */ __( '%1$d of %2$d HTTP security headers present', 'site-internals' ), count( $hdrs['security_present'] ?? array() ), count( $hdrs['security_present'] ?? array() ) + $sec_miss ),
				'sub'   => sprintf( /* translators: %s: missing headers list. */ __( 'Missing: %s', 'site-internals' ), implode( ', ', $hdrs['security_missing'] ?? array() ) ),
				'body'  => __( 'Configure baseline HTTP security headers at your web server, CDN, or Site Internals Security controls to strengthen browser protection.', 'site-internals' ),
			);
		}

		// Images.
		$img_total = (int) ( $imgs['total'] ?? 0 );
		if ( $img_total > 0 ) {
			$miss_d = (int) ( $imgs['missing_dimensions'] ?? 0 );
			$modern = (int) ( $imgs['modern_format'] ?? 0 );
			if ( $miss_d > 0 ) {
				$items[] = array(
					'tone'  => 'warning',
					'badge' => __( 'Review', 'site-internals' ),
					'title' => sprintf( /* translators: 1: missing count, 2: total count. */ __( '%1$d of %2$d images missing width/height attributes', 'site-internals' ), $miss_d, $img_total ),
					'sub'   => __( 'Missing explicit dimensions can cause layout shift (CLS).', 'site-internals' ),
					'body'  => __( 'Ensure themes and builders output width and height attributes on content and hero images.', 'site-internals' ),
				);
			}
			if ( 0 === $modern ) {
				$items[] = array(
					'tone'  => 'info',
					'badge' => __( 'Opportunity', 'site-internals' ),
					'title' => sprintf( /* translators: %d: image count. */ __( '0 of %d images use WebP or AVIF', 'site-internals' ), $img_total ),
					'sub'   => sprintf( /* translators: %d: lazy count. */ __( '%d lazy-loaded · modern formats typically cut image weight 30–60%%.', 'site-internals' ), (int) ( $imgs['lazy_loaded'] ?? 0 ) ),
					'body'  => __( 'Serving WebP or AVIF versions reduces bandwidth while maintaining visual quality.', 'site-internals' ),
				);
			}
		}

		// Cache header note.
		$cache_status = (string) ( $hdrs['cache_status'] ?? '' );
		if ( '' !== $cache_status && false !== stripos( $cache_status, 'miss' ) ) {
			$items[] = array(
				'tone'  => 'info',
				'badge' => __( 'Information', 'site-internals' ),
				'title' => __( 'Page cache miss on anonymous request', 'site-internals' ),
				'sub'   => $cache_status,
				'body'  => __( 'The first anonymous fetch missed the page cache. Re-analyzing shortly after should confirm a cache hit and lower fetch latency.', 'site-internals' ),
			);
		}

		// Repeated URLs.
		if ( $duplicates > 0 ) {
			$items[] = array(
				'tone'  => 'warning',
				'badge' => __( 'Review', 'site-internals' ),
				'title' => sprintf( /* translators: %d: count. */ _n( '%d repeated resource URL observed', '%d repeated resource URLs observed', $duplicates, 'site-internals' ), $duplicates ),
				'sub'   => __( 'Identical URLs appear more than once in the HTML.', 'site-internals' ),
				'body'  => __( 'Check whether a plugin or theme enqueues the same asset twice.', 'site-internals' ),
			);
		}

		// Inline ratio note.
		if ( $html_b > 0 && $inline_b > 0 ) {
			$pct     = (int) round( ( $inline_b / $html_b ) * 100 );
			$gz      = isset( $r['inline_gzip_bytes'] ) && is_int( $r['inline_gzip_bytes'] ) ? ' (~' . self::format_bytes( $r['inline_gzip_bytes'] ) . ' gzip)' : '';
			$items[] = array(
				'tone'  => 'info',
				'badge' => __( 'Information', 'site-internals' ),
				'title' => sprintf( /* translators: 1: percentage, 2: formatted bytes. */ __( 'Inline CSS/JS accounts for %1$d%% of raw HTML (%2$s)', 'site-internals' ), $pct, self::format_bytes( $inline_b ) ),
				'sub'   => __( 'Compressible inline payload', 'site-internals' ) . $gz,
				'body'  => __( 'Small inline blocks avoid extra HTTP requests, while very large global inline CSS increases HTML size on every page view.', 'site-internals' ),
			);
		}

		// DOM bloat warning if huge.
		if ( (int) ( $dom['nodes'] ?? 0 ) > 1500 ) {
			$items[] = array(
				'tone'  => 'warning',
				'badge' => __( 'Review', 'site-internals' ),
				'title' => sprintf( /* translators: %s: count. */ __( 'Large DOM size (%s elements)', 'site-internals' ), number_format_i18n( (int) $dom['nodes'] ) ),
				'sub'   => __( 'Google recommends keeping DOM elements under 1,500.', 'site-internals' ),
				'body'  => __( 'Review deep nested sections, hidden mobile markup, or oversized menus/sliders.', 'site-internals' ),
			);
		}

		return $items;
	}

	/**
	 * Render the Frontend Diagnostics view.
	 */
	public static function render(): void {
		$result = null;
		$choice = 'home';
		if ( ! Frontend::permitted() ) {
			echo '<section class="panel"><p>' . esc_html__( 'Frontend diagnostics are restricted.', 'site-internals' ) . '</p></section>';
			return;
		}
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
					$result = array( 'error' => 'http' );
				}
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
		$selected_label = $selected_post
			? ( $selected_post->post_title ? $selected_post->post_title : sprintf( /* translators: %d: post ID. */ __( 'Untitled (%d)', 'site-internals' ), $selected_post->ID ) )
			: __( 'Homepage', 'site-internals' );
		$host           = wp_parse_url( home_url( '/' ), PHP_URL_HOST );
		$meta_line      = is_string( $host ) ? $host . ' · ' . $selected_label : $selected_label;
		if ( is_array( $result ) && ! isset( $result['error'] ) ) {
			$meta_line .= ' · ' . sprintf( /* translators: 1: total ms, 2: fetch ms, 3: parse ms. */ __( '%1$d ms (%2$d fetch · %3$d parse)', 'site-internals' ), (int) $result['request_ms'], (int) ( $result['ttfb_ms'] ?? $result['request_ms'] ), (int) ( $result['parse_ms'] ?? 0 ) );
		}
		$type_labels = self::type_labels();
		?>
		<div id="wpi-frontend-redesign">
			<!-- Floating Page Header directly on #f0f0f1 canvas -->
			<header class="wpi-f-header">
				<div>
					<div class="wpi-f-title-row">
						<h2><?php esc_html_e( 'Frontend Analyzer', 'site-internals' ); ?></h2>
						<span class="wpi-f-meta"><?php echo esc_html( $meta_line ); ?></span>
					</div>
					<p class="wpi-f-subtitle"><?php esc_html_e( 'Inspect any published page, post, or product as an anonymous visitor — no scripts execute and no settings change.', 'site-internals' ); ?></p>
				</div>
				<div class="wpi-f-picker-form" data-frontend-combo>
					<div class="wpi-f-picker-wrap">
						<details class="wpi-f-picker-details"<?php echo ( null === $result && ( '' !== $search || 'all' !== $type || $number > 1 ) ) ? ' open' : ''; ?>>
							<summary class="wpi-f-picker-btn" aria-haspopup="listbox">
								<span style="display:inline-flex;align-items:center;gap:6px;min-width:0;">
									<span class="wpi-f-picker-label-tag"><?php esc_html_e( 'Page', 'site-internals' ); ?></span>
									<span data-frontend-current style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?php echo esc_html( $selected_label ); ?></span>
								</span>
								<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#555" stroke-width="2.2" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
							</summary>
							<div class="wpi-f-picker-popover" role="dialog" aria-label="<?php esc_attr_e( 'Choose published content', 'site-internals' ); ?>">
								<form method="get" class="wpi-f-picker-search-bar" data-frontend-combo-search action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
									<input type="hidden" name="page" value="wp-internals">
									<input type="hidden" name="wpi_view" value="frontend">
									<label for="wpi-frontend-content-type" class="screen-reader-text"><?php esc_html_e( 'Content type', 'site-internals' ); ?></label>
									<select id="wpi-frontend-content-type" class="wpi-f-select" name="wpi_frontend_type">
										<option value="all" <?php selected( $type, 'all' ); ?>><?php esc_html_e( 'All content', 'site-internals' ); ?></option>
										<?php foreach ( $type_labels as $slug => $lbl ) : ?>
											<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $type, $slug ); ?>><?php echo esc_html( $lbl ); ?></option>
										<?php endforeach; ?>
									</select>
									<label for="wpi-frontend-content-search" class="screen-reader-text"><?php esc_html_e( 'Search published content', 'site-internals' ); ?></label>
									<input type="search" id="wpi-frontend-content-search" class="wpi-f-input" name="wpi_frontend_search" maxlength="100" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search pages, posts, products…', 'site-internals' ); ?>">
								</form>
								<select id="wpi-frontend-page" name="wpi_frontend_page" form="wpi-frontend-analyze" size="7" aria-label="<?php esc_attr_e( 'Public content', 'site-internals' ); ?>">
									<option value="home" data-slug="/" <?php selected( $choice, 'home' ); ?>><?php esc_html_e( 'Homepage', 'site-internals' ); ?></option>
									<?php foreach ( $type_labels as $kind => $label ) : ?>
										<?php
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
												<option value="<?php echo esc_attr( (string) $post->ID ); ?>" data-slug="<?php echo esc_attr( self::item_tag( $post ) ); ?>" <?php selected( $choice, (string) $post->ID ); ?>>
													<?php echo esc_html( $post->post_title ? $post->post_title : sprintf( /* translators: %d: post ID. */ __( 'Untitled (%d)', 'site-internals' ), $post->ID ) ); ?>
												</option>
											<?php endforeach; ?>
										</optgroup>
									<?php endforeach; ?>
								</select>
								<div class="wpi-f-picker-options" data-frontend-combo-options hidden></div>
								<div class="wpi-f-picker-foot" data-frontend-combo-pages>
									<span data-frontend-combo-count>
										<?php
										echo esc_html(
											sprintf(
												/* translators: %d: item count. */
												__( '%d items', 'site-internals' ),
												count( $options ) + 1
											)
										);
										?>
									</span>
									<span style="display:inline-flex;gap:10px;align-items:center;">
										<?php if ( $number > 1 ) : ?>
											<a href="<?php echo esc_url( add_query_arg( 'wpi_frontend_content_page', $number - 1, $picker_url ) ); ?>"><?php esc_html_e( '← Prev', 'site-internals' ); ?></a>
										<?php endif; ?>
										<?php if ( $more && $number < 1000 ) : ?>
											<a href="<?php echo esc_url( add_query_arg( 'wpi_frontend_content_page', $number + 1, $picker_url ) ); ?>"><?php esc_html_e( 'Next 50 →', 'site-internals' ); ?></a>
										<?php endif; ?>
										<span style="color:var(--wpi-f-quiet);"><?php esc_html_e( 'Esc to close', 'site-internals' ); ?></span>
									</span>
								</div>
								<p class="wpi-f-meta" data-frontend-combo-status role="status" style="margin:0;padding:6px 10px;border-top:1px solid var(--wpi-f-hairline);" hidden></p>
								<span data-frontend-combo-messages hidden data-loading="<?php esc_attr_e( 'Searching…', 'site-internals' ); ?>" data-failed="<?php esc_attr_e( 'Search could not be completed. Try again.', 'site-internals' ); ?>"></span>
							</div>
						</details>
					</div>
					<form method="post" id="wpi-frontend-analyze" class="wpi-frontend-content-analyze" action="<?php echo esc_url( $url ); ?>">
						<input type="hidden" name="wpi_frontend_action" value="inspect">
						<input type="hidden" name="wpi_frontend_nonce" value="<?php echo esc_attr( wp_create_nonce( 'wpi_frontend_inspect' ) ); ?>">
						<button type="submit" class="wpi-f-btn wpi-f-btn-accent"><?php esc_html_e( 'Analyze page', 'site-internals' ); ?></button>
					</form>
				</div>
			</header>

			<?php if ( null === $result ) : ?>
				<div class="wpi-f-card wpi-f-pad" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
					<div>
						<strong style="font-size:13.5px;"><?php esc_html_e( 'Ready to inspect a public page', 'site-internals' ); ?></strong>
						<p class="wpi-f-meta" style="margin:2px 0 0;"><?php esc_html_e( 'Select Homepage, a page, post, or product above and click Analyze page to inspect HTML, CSS, JS, data blocks, headers, DOM health, and images.', 'site-internals' ); ?></p>
					</div>
					<span class="wpi-f-badge" data-tone="muted"><?php esc_html_e( 'Read-only snapshot', 'site-internals' ); ?></span>
				</div>
				<?php self::scope_card(); ?>
			<?php elseif ( isset( $result['error'] ) ) : ?>
				<?php
				$messages = array(
					'restricted' => __( 'Permission or request verification failed.', 'site-internals' ),
					'parser'     => __( 'HTML parsing is unavailable or failed.', 'site-internals' ),
					'target'     => __( 'This page is unavailable or could not be validated as a safe public site URL.', 'site-internals' ),
					'http'       => __( 'A complete successful HTML response was unavailable. Redirects are not followed.', 'site-internals' ),
					'limit'      => __( 'The document exceeded the 512 KiB analysis limit. No partial result is presented.', 'site-internals' ),
				);
				?>
				<div class="wpi-f-card wpi-f-pad" role="status" style="border-left:3px solid var(--wpi-f-warning);">
					<strong><?php esc_html_e( 'Analysis could not complete', 'site-internals' ); ?></strong>
					<p class="wpi-f-meta" style="margin:4px 0 0;"><?php echo esc_html( $messages[ $result['error'] ] ?? __( 'Analysis unavailable.', 'site-internals' ) ); ?></p>
				</div>
				<?php self::scope_card(); ?>
			<?php else : ?>
				<?php self::render_report( $result ); ?>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Render the Scope & Limits 3-column card.
	 */
	private static function scope_card(): void {
		?>
		<div class="wpi-f-card wpi-f-pad wpi-f-grid-3" style="font-size:12.5px;color:var(--wpi-f-muted);">
			<div>
				<strong style="display:block;color:var(--wpi-f-ink);margin-bottom:4px;"><?php esc_html_e( 'What is measured', 'site-internals' ); ?></strong>
				<?php esc_html_e( 'One anonymous same-origin HTML request (5s timeout, 512 KiB limit). Parses scripts, stylesheets, non-executable data blocks, delayed cache-plugin assets (data-src, LiteSpeed, WP Rocket), <head> vs <body> placement, DOM size, images, hints, and allowlisted HTTP headers.', 'site-internals' ); ?>
			</div>
			<div>
				<strong style="display:block;color:var(--wpi-f-ink);margin-bottom:4px;"><?php esc_html_e( 'How sizes work', 'site-internals' ); ?></strong>
				<?php esc_html_e( 'Local file sizes come safely from disk inside verified WordPress roots (plugins, themes, wp-includes, mu-plugins, litespeed, cache, uploads, and configured Security aliases). Gzip figures are bounded local estimates (gzencode level 6) — zero external asset downloads.', 'site-internals' ); ?>
			</div>
			<div>
				<strong style="display:block;color:var(--wpi-f-ink);margin-bottom:4px;"><?php esc_html_e( 'What is not measured', 'site-internals' ); ?></strong>
				<?php esc_html_e( 'No JavaScript executes in this scan. Browser load time, runtime console errors, Core Web Vitals (LCP/INP/CLS), dynamic imports, unused CSS/JS coverage, and external CDN byte sizes cannot be proven from static HTML alone.', 'site-internals' ); ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Render the full completed Frontend analysis dashboard.
	 *
	 * @param array $r Result payload from Frontend::inspect().
	 */
	private static function render_report( array $r ): void {
		$rows     = is_array( $r['rows'] ?? null ) ? $r['rows'] : array();
		$count    = count( $rows );
		$js       = (int) ( $r['script_count'] ?? 0 );
		$css      = (int) ( $r['style_count'] ?? 0 );
		$data_cnt = (int) ( $r['data_count'] ?? 0 );
		$blocking = (int) ( $r['render_blocking_count'] ?? 0 );
		$delayed  = (int) ( $r['delayed_count'] ?? 0 );
		$dups     = (int) ( $r['duplicates'] ?? 0 );
		$html_b   = (int) ( $r['html_bytes'] ?? 0 );
		$html_gz  = isset( $r['html_gzip_bytes'] ) && is_int( $r['html_gzip_bytes'] ) ? $r['html_gzip_bytes'] : null;
		$local_b  = (int) ( $r['known_bytes'] ?? 0 );
		$local_gz = isset( $r['known_gzip_bytes'] ) && is_int( $r['known_gzip_bytes'] ) ? $r['known_gzip_bytes'] : null;
		$inline_c = 0;
		foreach ( $rows as $row ) {
			if ( 'inline' === ( $row['source'] ?? '' ) ) {
				++$inline_c;
			}
		}
		$ref_c    = $count - $inline_c;
		$hdrs     = is_array( $r['headers'] ?? null ) ? $r['headers'] : array();
		$dom      = is_array( $r['dom'] ?? null ) ? $r['dom'] : array();
		$imgs     = is_array( $r['images'] ?? null ) ? $r['images'] : array();
		$hints    = is_array( $r['hints'] ?? null ) ? $r['hints'] : array();
		$owners   = is_array( $r['owners'] ?? null ) ? $r['owners'] : array();
		$large    = is_array( $r['largest'] ?? null ) ? $r['largest'] : array();
		$sec_have = count( $hdrs['security_present'] ?? array() );
		$sec_tot  = $sec_have + count( $hdrs['security_missing'] ?? array() );
		$tot_dec  = max( 1, $js + $css + $data_cnt );
		$recs     = self::build_recommendations( $r );
		?>
		<!-- 6 Separated Elevated KPI Cards -->
		<section class="wpi-f-kpi-grid" aria-label="<?php esc_attr_e( 'Frontend summary metrics', 'site-internals' ); ?>">
			<div class="wpi-f-kpi-card">
				<span class="wpi-f-kpi-label"><?php esc_html_e( 'HTML Response', 'site-internals' ); ?></span>
				<span class="wpi-f-kpi-value"><?php echo esc_html( null !== $html_gz ? number_format_i18n( $html_gz / 1024, 1 ) : number_format_i18n( $html_b / 1024, 1 ) ); ?> <small><?php echo esc_html( null !== $html_gz ? 'KiB gz' : 'KiB' ); ?></small></span>
				<span class="wpi-f-kpi-sub"><?php echo esc_html( self::format_bytes( $html_b ) . ' ' . __( 'uncompressed', 'site-internals' ) ); ?></span>
			</div>
			<div class="wpi-f-kpi-card">
				<span class="wpi-f-kpi-label"><?php esc_html_e( 'Local Assets', 'site-internals' ); ?></span>
				<span class="wpi-f-kpi-value"><?php echo esc_html( null !== $local_gz && $local_gz > 0 ? number_format_i18n( $local_gz / 1024, 1 ) : ( $local_b > 0 ? number_format_i18n( $local_b / 1024, 1 ) : '0' ) ); ?> <small><?php echo esc_html( null !== $local_gz && $local_gz > 0 ? 'KiB gz' : ( $local_b > 0 ? 'KiB' : 'B' ) ); ?></small></span>
				<span class="wpi-f-kpi-sub"><?php echo esc_html( $local_b > 0 ? self::format_bytes( $local_b ) . ' ' . __( 'on disk', 'site-internals' ) : __( 'All inline or external', 'site-internals' ) ); ?></span>
			</div>
			<div class="wpi-f-kpi-card">
				<span class="wpi-f-kpi-label"><?php esc_html_e( 'Declarations', 'site-internals' ); ?></span>
				<span class="wpi-f-kpi-value"><?php echo esc_html( number_format_i18n( (int) $r['total'] ) ); ?></span>
				<span class="wpi-f-kpi-sub"><?php echo esc_html( sprintf( /* translators: 1: JS, 2: CSS, 3: data. */ __( '%1$d JS · %2$d CSS · %3$d data', 'site-internals' ), $js, $css, $data_cnt ) ); ?></span>
			</div>
			<div class="wpi-f-kpi-card">
				<span class="wpi-f-kpi-label"><?php esc_html_e( 'Render-Blocking', 'site-internals' ); ?></span>
				<span class="wpi-f-kpi-value" data-tone="<?php echo $blocking > 0 ? 'warning' : 'success'; ?>"><?php echo esc_html( (string) $blocking ); ?></span>
				<span class="wpi-f-kpi-sub"><?php echo esc_html( sprintf( /* translators: 1: delayed, 2: duplicate. */ __( '%1$d delayed · %2$d dup', 'site-internals' ), $delayed, $dups ) ); ?></span>
			</div>
			<div class="wpi-f-kpi-card">
				<span class="wpi-f-kpi-label"><?php esc_html_e( 'Fetch / Parse', 'site-internals' ); ?></span>
				<span class="wpi-f-kpi-value"><?php echo esc_html( number_format_i18n( (int) $r['request_ms'] ) ); ?> <small>ms</small></span>
				<span class="wpi-f-kpi-sub"><?php echo esc_html( sprintf( /* translators: 1: fetch ms, 2: parse ms. */ __( '%1$d fetch · %2$d parse', 'site-internals' ), (int) ( $r['ttfb_ms'] ?? $r['request_ms'] ), (int) ( $r['parse_ms'] ?? 0 ) ) ); ?></span>
			</div>
			<div class="wpi-f-kpi-card">
				<span class="wpi-f-kpi-label"><?php esc_html_e( 'Security Headers', 'site-internals' ); ?></span>
				<span class="wpi-f-kpi-value" data-tone="<?php echo $sec_have < 3 ? 'warning' : ( $sec_have >= 5 ? 'success' : '' ); ?>"><?php echo esc_html( (string) $sec_have ); ?> <small>/ <?php echo esc_html( (string) $sec_tot ); ?></small></span>
				<span class="wpi-f-kpi-sub"><?php echo esc_html( '' !== ( $hdrs['cache_status'] ?? '' ) ? $hdrs['cache_status'] : __( 'No cache header', 'site-internals' ) ); ?></span>
			</div>
		</section>

		<!-- Analytical 2-Column Overview -->
		<section class="wpi-f-grid-2">
			<div class="wpi-f-card wpi-f-pad">
				<div class="wpi-f-card-head">
					<h3 class="wpi-f-card-title"><?php esc_html_e( 'Resource Breakdown', 'site-internals' ); ?></h3>
					<span class="wpi-f-meta"><?php echo esc_html( sprintf( /* translators: 1: inline count, 2: referenced count. */ __( '%1$d inline · %2$d referenced', 'site-internals' ), $inline_c, $ref_c ) ); ?></span>
				</div>
				<div class="wpi-f-stack-bar">
					<?php
					if ( $js > 0 ) :
						?>
						<i style="width:<?php echo esc_attr( (string) round( ( $js / $tot_dec ) * 100, 1 ) ); ?>%;background:var(--wpi-f-info);"></i><?php endif; ?>
					<?php
					if ( $css > 0 ) :
						?>
						<i style="width:<?php echo esc_attr( (string) round( ( $css / $tot_dec ) * 100, 1 ) ); ?>%;background:var(--wpi-f-accent);"></i><?php endif; ?>
					<?php
					if ( $data_cnt > 0 ) :
						?>
						<i style="width:<?php echo esc_attr( (string) round( ( $data_cnt / $tot_dec ) * 100, 1 ) ); ?>%;background:var(--wpi-f-quiet);"></i><?php endif; ?>
				</div>
				<div class="wpi-f-legend">
					<span><i class="wpi-f-dot" data-tone="info"></i> <?php echo esc_html( $js . ' ' . __( 'Executable JS', 'site-internals' ) ); ?></span>
					<span><i class="wpi-f-dot" data-tone="accent"></i> <?php echo esc_html( $css . ' ' . __( 'CSS', 'site-internals' ) ); ?></span>
					<span><i class="wpi-f-dot" data-tone="muted"></i> <?php echo esc_html( $data_cnt . ' ' . __( 'Data / metadata', 'site-internals' ) ); ?></span>
				</div>
				<div style="font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:var(--wpi-f-muted);margin-bottom:8px;"><?php esc_html_e( 'Top Asset Weight (Raw · Est. Gzip)', 'site-internals' ); ?></div>
				<div class="wpi-f-meter-list">
					<?php
					$max_b = $large ? max( 1, (int) ( $large[0]['bytes'] ?? 1 ) ) : 1;
					foreach ( $large as $idx => $lr ) :
						$name  = '' !== ( $lr['handle'] ?? '' ) ? $lr['handle'] : ( '' !== ( $lr['label'] ?? '' ) ? $lr['label'] : ( $lr['identity']['title'] ?? __( 'Inline block', 'site-internals' ) ) );
						$gz_lb = isset( $lr['gzip_bytes'] ) && is_int( $lr['gzip_bytes'] ) ? ' · ' . self::format_bytes( $lr['gzip_bytes'] ) . ' gz' : '';
						$color = ! empty( $lr['render_blocking'] ) ? 'var(--wpi-f-warning)' : ( 0 === $idx ? 'var(--wpi-f-info)' : 'var(--wpi-f-quiet)' );
						?>
						<div class="wpi-f-meter-row">
							<span class="wpi-f-meter-name" title="<?php echo esc_attr( (string) $name ); ?>"><?php echo esc_html( (string) $name ); ?></span>
							<span class="wpi-f-meter-val"><?php echo esc_html( self::format_bytes( (int) $lr['bytes'] ) ); ?><span><?php echo esc_html( $gz_lb ); ?></span></span>
							<div class="wpi-f-meter-track"><i style="width:<?php echo esc_attr( (string) round( ( (int) $lr['bytes'] / $max_b ) * 100, 1 ) ); ?>%;background:<?php echo esc_attr( $color ); ?>;"></i></div>
						</div>
					<?php endforeach; ?>
				</div>
			</div>

			<div class="wpi-f-card wpi-f-pad">
				<?php
				$cache_str  = (string) ( $hdrs['cache_status'] ?? '' );
				$cache_tone = '' === $cache_str ? 'muted' : ( false !== stripos( $cache_str, 'hit' ) ? 'success' : 'warning' );
				?>
				<div class="wpi-f-card-head">
					<h3 class="wpi-f-card-title"><?php esc_html_e( 'Page Signals', 'site-internals' ); ?></h3>
					<span class="wpi-f-badge" data-tone="<?php echo esc_attr( $cache_tone ); ?>"><?php echo esc_html( '' !== $cache_str ? $cache_str : __( 'Cache header not reported', 'site-internals' ) ); ?></span>
				</div>
				<div class="wpi-f-signal-grid">
					<div class="wpi-f-signal-box">
						<span class="wpi-f-signal-k"><?php esc_html_e( 'DOM Elements', 'site-internals' ); ?></span>
						<span class="wpi-f-signal-v"><?php echo esc_html( number_format_i18n( (int) ( $dom['nodes'] ?? 0 ) ) ); ?></span>
						<span class="wpi-f-signal-s"><?php echo esc_html( sprintf( /* translators: 1: DOM depth, 2: DOM size assessment. */ __( 'Depth %1$d · %2$s', 'site-internals' ), (int) ( $dom['max_depth'] ?? 0 ), (int) ( $dom['nodes'] ?? 0 ) <= 1500 ? __( 'healthy (< 1,500)', 'site-internals' ) : __( 'heavy (> 1,500)', 'site-internals' ) ) ); ?></span>
					</div>
					<div class="wpi-f-signal-box">
						<span class="wpi-f-signal-k"><?php esc_html_e( 'Images', 'site-internals' ); ?></span>
						<span class="wpi-f-signal-v"><?php echo esc_html( sprintf( /* translators: %d: count. */ __( '%d total', 'site-internals' ), (int) ( $imgs['total'] ?? 0 ) ) ); ?></span>
						<span class="wpi-f-signal-s"><?php echo esc_html( sprintf( /* translators: 1: missing dims, 2: lazy, 3: modern. */ __( '%1$d missing W×H · %2$d lazy · %3$d modern', 'site-internals' ), (int) ( $imgs['missing_dimensions'] ?? 0 ), (int) ( $imgs['lazy_loaded'] ?? 0 ), (int) ( $imgs['modern_format'] ?? 0 ) ) ); ?></span>
					</div>
					<div class="wpi-f-signal-box">
						<span class="wpi-f-signal-k"><?php esc_html_e( 'Resource Hints', 'site-internals' ); ?></span>
						<span class="wpi-f-signal-v"><?php echo esc_html( sprintf( /* translators: %d: count. */ __( '%d preload', 'site-internals' ), (int) ( $hints['preload'] ?? 0 ) ) ); ?></span>
						<span class="wpi-f-signal-s"><?php echo esc_html( sprintf( /* translators: 1: preconnect count, 2: fonts. */ __( '%1$d preconnect · %2$s', 'site-internals' ), (int) ( $hints['preconnect'] ?? 0 ), ! empty( $hints['font_hosts'] ) ? implode( ', ', $hints['font_hosts'] ) : __( 'no external fonts', 'site-internals' ) ) ); ?></span>
					</div>
					<div class="wpi-f-signal-box">
						<span class="wpi-f-signal-k"><?php esc_html_e( 'HTML Comments', 'site-internals' ); ?></span>
						<span class="wpi-f-signal-v"><?php echo esc_html( number_format_i18n( (int) ( $dom['comments'] ?? 0 ) ) ); ?></span>
						<span class="wpi-f-signal-s"><?php echo esc_html( self::format_bytes( (int) ( $dom['comment_bytes'] ?? 0 ) ) . ' ' . __( 'total overhead', 'site-internals' ) ); ?></span>
					</div>
				</div>
				<?php
				$owner_parts = array();
				foreach ( array_slice( $owners, 0, 4, true ) as $ok => $os ) {
					$owner_parts[] = $ok . ' (' . ( (int) $os['bytes'] > 0 ? self::format_bytes( (int) $os['bytes'] ) : (int) $os['count'] ) . ')';
				}
				?>
				<div style="margin-top:12px;padding-top:10px;border-top:1px solid var(--wpi-f-hairline);display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;">
					<span class="wpi-f-meta"><?php echo esc_html( $owner_parts ? __( 'Top owners: ', 'site-internals' ) . implode( ' · ', $owner_parts ) : '' ); ?></span>
					<button type="button" class="wpi-f-btn" data-wpi-f-jump="headers"><?php esc_html_e( 'View headers & DOM →', 'site-internals' ); ?></button>
				</div>
			</div>
		</section>

		<!-- 4-Tab Workspace Strip -->
		<section class="wpi-f-card">
			<div class="wpi-f-tab-bar">
				<div class="wpi-f-tabs" role="tablist">
					<button type="button" class="wpi-f-tab-btn" role="tab" aria-selected="true" data-wpi-f-tab="advisor"><?php esc_html_e( 'Recommendations', 'site-internals' ); ?> <span class="wpi-f-tab-count"><?php echo esc_html( (string) count( $recs ) ); ?></span></button>
					<button type="button" class="wpi-f-tab-btn" role="tab" aria-selected="false" data-wpi-f-tab="inventory"><?php esc_html_e( 'Asset Inventory', 'site-internals' ); ?> <span class="wpi-f-tab-count"><?php echo esc_html( (string) $count ); ?></span></button>
					<button type="button" class="wpi-f-tab-btn" role="tab" aria-selected="false" data-wpi-f-tab="headers"><?php esc_html_e( 'Headers & DOM', 'site-internals' ); ?></button>
					<button type="button" class="wpi-f-tab-btn" role="tab" aria-selected="false" data-wpi-f-tab="method"><?php esc_html_e( 'Scope & Limits', 'site-internals' ); ?></button>
				</div>
				<span class="wpi-f-meta"><?php esc_html_e( 'Snapshot only · not stored', 'site-internals' ); ?></span>
			</div>
		</section>

		<!-- Tab 1: Recommendations -->
		<section id="wpi-f-panel-advisor">
			<div class="wpi-f-acc-list">
				<?php foreach ( $recs as $idx => $rec ) : ?>
					<details class="wpi-f-acc" data-tone="<?php echo esc_attr( $rec['tone'] ); ?>"<?php echo 0 === $idx ? ' open' : ''; ?>>
						<summary>
							<i class="wpi-f-dot" data-tone="<?php echo esc_attr( $rec['tone'] ); ?>"></i>
							<div>
								<div class="wpi-f-acc-title"><?php echo esc_html( $rec['title'] ); ?></div>
								<div class="wpi-f-acc-note"><?php echo esc_html( $rec['sub'] ); ?></div>
							</div>
							<span class="wpi-f-badge" data-tone="<?php echo esc_attr( $rec['tone'] ); ?>"><?php echo esc_html( $rec['badge'] ); ?></span>
							<svg class="wpi-f-chev" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M9 18l6-6-6-6"/></svg>
						</summary>
						<div class="wpi-f-acc-body"><?php echo esc_html( $rec['body'] ); ?></div>
					</details>
				<?php endforeach; ?>
			</div>
		</section>

		<!-- Tab 2: Asset Inventory -->
		<section id="wpi-f-panel-inventory" hidden data-frontend-inventory>
			<div class="wpi-f-card" style="overflow:hidden;">
				<div class="wpi-f-toolbar" data-frontend-filters>
					<div class="wpi-f-toolbar-group">
						<input type="search" class="wpi-f-input" data-frontend-search style="min-width:210px;" placeholder="<?php esc_attr_e( 'Search asset, ID, or owner…', 'site-internals' ); ?>">
						<div class="wpi-f-seg" role="group" aria-label="<?php esc_attr_e( 'Filter by type', 'site-internals' ); ?>">
							<button type="button" aria-pressed="true" data-wpi-f-kind=""><?php esc_html_e( 'All', 'site-internals' ); ?></button>
							<button type="button" aria-pressed="false" data-wpi-f-kind="script"><?php esc_html_e( 'JS', 'site-internals' ); ?></button>
							<button type="button" aria-pressed="false" data-wpi-f-kind="stylesheet"><?php esc_html_e( 'CSS', 'site-internals' ); ?></button>
							<button type="button" aria-pressed="false" data-wpi-f-kind="data"><?php esc_html_e( 'Data', 'site-internals' ); ?></button>
						</div>
						<select class="wpi-f-select" data-frontend-source aria-label="<?php esc_attr_e( 'Filter by source', 'site-internals' ); ?>">
							<option value=""><?php esc_html_e( 'All sources', 'site-internals' ); ?></option>
							<option value="cache"><?php esc_html_e( 'Cache', 'site-internals' ); ?></option>
							<option value="plugin"><?php esc_html_e( 'Plugin', 'site-internals' ); ?></option>
							<option value="theme"><?php esc_html_e( 'Theme', 'site-internals' ); ?></option>
							<option value="core"><?php esc_html_e( 'Core', 'site-internals' ); ?></option>
							<option value="inline"><?php esc_html_e( 'Inline', 'site-internals' ); ?></option>
							<option value="uploads"><?php esc_html_e( 'Uploads', 'site-internals' ); ?></option>
							<option value="external"><?php esc_html_e( 'External', 'site-internals' ); ?></option>
							<option value="local"><?php esc_html_e( 'Local (unverified)', 'site-internals' ); ?></option>
							<option value="unverified"><?php esc_html_e( 'Unverified size', 'site-internals' ); ?></option>
							<option value="duplicate"><?php esc_html_e( 'Repeated URLs', 'site-internals' ); ?></option>
						</select>
						<select class="wpi-f-select" data-frontend-sort aria-label="<?php esc_attr_e( 'Sort assets', 'site-internals' ); ?>">
							<option value="order"><?php esc_html_e( 'Order', 'site-internals' ); ?></option>
							<option value="size-desc"><?php esc_html_e( 'Largest first', 'site-internals' ); ?></option>
							<option value="size-asc"><?php esc_html_e( 'Smallest first', 'site-internals' ); ?></option>
							<option value="type"><?php esc_html_e( 'Type', 'site-internals' ); ?></option>
						</select>
					</div>
					<span class="wpi-f-meta" data-frontend-count><span data-frontend-visible><?php echo esc_html( (string) $count ); ?></span> / <?php echo esc_html( (string) $count ); ?> <?php esc_html_e( 'rows', 'site-internals' ); ?></span>
				</div>
				<div style="overflow-x:auto;">
					<table class="wpi-f-inv-table">
						<thead>
							<tr>
								<th style="width:42px;">#</th>
								<th style="width:72px;"><?php esc_html_e( 'Type', 'site-internals' ); ?></th>
								<th><?php esc_html_e( 'Asset / Markup ID', 'site-internals' ); ?></th>
								<th style="width:140px;"><?php esc_html_e( 'Owner', 'site-internals' ); ?></th>
								<th style="width:82px;"><?php esc_html_e( 'Placement', 'site-internals' ); ?></th>
								<th style="width:128px;"><?php esc_html_e( 'Loading', 'site-internals' ); ?></th>
								<th style="width:120px;text-align:right;"><?php esc_html_e( 'Size', 'site-internals' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $rows as $i => $row ) : ?>
								<?php
								$identity   = is_array( $row['identity'] ?? null ) ? $row['identity'] : array();
								$kind       = (string) ( $row['kind'] ?? 'script' );
								$source     = (string) ( $row['source'] ?? 'unknown' );
								$owner      = (string) ( $row['owner'] ?? $source );
								$place      = 'head' === ( $row['placement'] ?? '' ) ? '<head>' : '<body>';
								$mode_str   = (string) ( $row['mode'] ?? '' );
								$load_label = ! empty( $row['render_blocking'] ) ? __( 'render-blocking', 'site-internals' ) : ( ! empty( $row['delayed'] ) ? __( 'delayed', 'site-internals' ) : ( 'data' === $kind ? __( 'data block', 'site-internals' ) : ( 'inline' === $source ? __( 'inline', 'site-internals' ) : ( '' !== $mode_str ? $mode_str : __( 'standard', 'site-internals' ) ) ) ) );
								$load_tone  = ! empty( $row['render_blocking'] ) ? 'warning' : ( ! empty( $row['delayed'] ) ? 'info' : 'muted' );
								$type_tone  = 'script' === $kind ? 'info' : ( 'data' === $kind ? 'muted' : 'warning' );
								$type_label = 'script' === $kind ? 'JS' : ( 'data' === $kind ? 'Data' : 'CSS' );
								$name       = '' !== ( $row['label'] ?? '' ) ? $row['label'] : ( '' !== ( $row['handle'] ?? '' ) ? $row['handle'] : sprintf( /* translators: %d: row number. */ __( 'Block %d', 'site-internals' ), $i + 1 ) );
								$sub        = '' !== ( $row['handle'] ?? '' ) ? sprintf( /* translators: %s: handle. */ __( 'Handle: %s', 'site-internals' ), $row['handle'] ) : ( $identity['signature'] ?? '' );
								if ( 'inline' === $source ) {
									$name = ( $identity['title'] ?? __( 'Inline block', 'site-internals' ) ) . ( '' !== ( $row['handle'] ?? '' ) ? ' — ' . $row['handle'] : '' );
									$sub  = $identity['signature'] ?? ( 'data' === $kind ? __( 'Non-executable metadata', 'site-internals' ) : __( 'Inline code block', 'site-internals' ) );
								}
								$gz_sub = isset( $row['gzip_bytes'] ) && is_int( $row['gzip_bytes'] ) ? '~' . self::format_bytes( $row['gzip_bytes'] ) . ' gz' : ( is_int( $row['bytes'] ?? null ) ? '' : __( 'unverified', 'site-internals' ) );
								$basis  = 'inline' === $source ? __( 'Parsed text', 'site-internals' ) : ( is_int( $row['bytes'] ?? null ) ? __( 'Local file on disk', 'site-internals' ) : __( 'Not verified', 'site-internals' ) );
								$code   = ! empty( $identity['fingerprint'] ) ? 'sha256:' . $identity['fingerprint'] : ( '' !== ( $row['handle'] ?? '' ) ? $row['handle'] : basename( (string) ( $row['label'] ?? '' ) ) );
								?>
								<tr class="wpi-f-inv-row" data-frontend-row data-order="<?php echo esc_attr( (string) ( $i + 1 ) ); ?>" data-kind="<?php echo esc_attr( $kind ); ?>" data-source="<?php echo esc_attr( $source ); ?>" data-bytes="<?php echo esc_attr( is_int( $row['bytes'] ?? null ) ? (string) $row['bytes'] : '' ); ?>" data-duplicate="<?php echo ! empty( $row['duplicate'] ) ? '1' : '0'; ?>" data-search="<?php echo esc_attr( $name . ' ' . $sub . ' ' . $owner . ' ' . $code ); ?>" tabindex="0" aria-expanded="false" aria-controls="wpi-f-detail-<?php echo esc_attr( (string) ( $i + 1 ) ); ?>">
									<td class="wpi-f-meta"><?php echo esc_html( (string) ( $i + 1 ) ); ?></td>
									<td><span class="wpi-f-badge" data-tone="<?php echo esc_attr( $type_tone ); ?>"><?php echo esc_html( $type_label ); ?></span></td>
									<td class="wpi-f-inv-asset"><?php echo esc_html( (string) $name ); ?>
									<?php
									if ( '' !== $sub ) :
										?>
										<small><?php echo esc_html( (string) $sub ); ?></small><?php endif; ?></td>
									<td class="wpi-f-meta" style="font-family:var(--wpi-f-mono);"><?php echo esc_html( $owner ); ?></td>
									<td class="wpi-f-meta" style="font-family:var(--wpi-f-mono);"><?php echo esc_html( $place ); ?></td>
									<td><span class="wpi-f-badge" data-tone="<?php echo esc_attr( $load_tone ); ?>"><?php echo esc_html( $load_label ); ?></span></td>
									<td class="wpi-f-inv-size"><?php echo esc_html( self::format_bytes( $row['bytes'] ?? null ) ); ?>
									<?php
									if ( '' !== $gz_sub ) :
										?>
										<small><?php echo esc_html( $gz_sub ); ?></small><?php endif; ?></td>
								</tr>
								<tr class="wpi-f-inv-detail" id="wpi-f-detail-<?php echo esc_attr( (string) ( $i + 1 ) ); ?>" data-frontend-detail hidden>
									<td colspan="7">
										<dl class="wpi-f-meta-strip">
											<div><dt><?php esc_html_e( 'Markup / Hash', 'site-internals' ); ?></dt><dd><?php echo esc_html( (string) $code ); ?></dd></div>
											<div><dt><?php esc_html_e( 'Source', 'site-internals' ); ?></dt><dd><?php echo esc_html( $source ); ?></dd></div>
											<div><dt><?php esc_html_e( 'Owner', 'site-internals' ); ?></dt><dd><?php echo esc_html( $owner ); ?></dd></div>
											<div><dt><?php esc_html_e( 'Placement', 'site-internals' ); ?></dt><dd><?php echo esc_html( $place ); ?></dd></div>
											<div><dt><?php esc_html_e( 'Size basis', 'site-internals' ); ?></dt><dd><?php echo esc_html( $basis ); ?></dd></div>
										</dl>
										<?php
										$preview      = isset( $row['preview'] ) ? (string) $row['preview'] : '';
										$preview_lang = isset( $row['preview_lang'] ) ? (string) $row['preview_lang'] : 'js';
										$is_trunc     = ! empty( $row['preview_truncated'] );
										if ( 'inline' === $source && '' !== $preview ) :
											$preview_note = $is_trunc
												? sprintf( /* translators: %s: total byte size. */ __( 'Showing first 8 KiB of %s total', 'site-internals' ), self::format_bytes( (int) ( $row['bytes'] ?? 0 ) ) )
												: sprintf( /* translators: %s: total byte size. */ __( 'Full block (%s)', 'site-internals' ), self::format_bytes( (int) ( $row['bytes'] ?? 0 ) ) );
											?>
											<div class="wpi-f-code-wrap" data-wpi-f-code="<?php echo esc_attr( $preview_lang ); ?>">
												<div class="wpi-f-code-bar">
													<span style="display:inline-flex;align-items:center;gap:8px;flex-wrap:wrap;">
														<span><?php echo esc_html( sprintf( /* translators: %s: language code. */ __( 'Inline code preview (%s)', 'site-internals' ), strtoupper( $preview_lang ) ) ); ?></span>
														<span class="wpi-f-code-bar-meta"><?php echo esc_html( $preview_note ); ?></span>
													</span>
													<span class="wpi-f-code-actions">
														<button type="button" aria-pressed="false" data-wpi-f-format><?php esc_html_e( 'Format', 'site-internals' ); ?></button>
														<button type="button" data-wpi-f-copy data-copied="<?php esc_attr_e( 'Copied', 'site-internals' ); ?>"><?php esc_html_e( 'Copy code', 'site-internals' ); ?></button>
													</span>
												</div>
												<pre class="wpi-f-code-pre"><?php echo esc_html( $preview ); ?></pre>
											</div>
										<?php elseif ( 'inline' !== $source ) : ?>
											<div class="wpi-f-code-note"><?php esc_html_e( 'Referenced file — path and local disk/gzip size only (file contents are not loaded here).', 'site-internals' ); ?></div>
										<?php endif; ?>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
				<p class="wpi-f-meta" data-frontend-empty hidden style="margin:0;padding:18px;text-align:center;"><?php esc_html_e( 'No declarations match these filters.', 'site-internals' ); ?></p>
			</div>
		</section>

		<!-- Tab 3: Headers & DOM -->
		<section id="wpi-f-panel-headers" hidden>
			<div class="wpi-f-grid-2">
				<div class="wpi-f-card wpi-f-pad">
					<div class="wpi-f-card-head">
						<h3 class="wpi-f-card-title"><?php esc_html_e( 'Security & Caching Headers', 'site-internals' ); ?></h3>
						<span class="wpi-f-meta"><?php echo esc_html( sprintf( /* translators: 1: present, 2: total. */ __( '%1$d / %2$d security headers', 'site-internals' ), $sec_have, $sec_tot ) ); ?></span>
					</div>
					<table class="wpi-f-hdr-table">
						<tbody>
							<tr>
								<td class="wpi-f-hdr-name">cache-status</td>
								<td style="text-align:right;"><span class="wpi-f-badge" data-tone="<?php echo esc_attr( $cache_tone ); ?>"><?php echo esc_html( '' !== $cache_str ? $cache_str : __( 'Not reported', 'site-internals' ) ); ?></span></td>
							</tr>
							<?php foreach ( array( 'strict-transport-security', 'content-security-policy', 'x-content-type-options', 'x-frame-options', 'referrer-policy', 'permissions-policy' ) as $sh ) : ?>
								<?php $present = in_array( $sh, $hdrs['security_present'] ?? array(), true ); ?>
								<tr>
									<td class="wpi-f-hdr-name"><?php echo esc_html( $sh ); ?></td>
									<td style="text-align:right;"><span class="wpi-f-badge" data-tone="<?php echo $present ? 'success' : 'warning'; ?>"><?php echo esc_html( $present ? __( 'Present', 'site-internals' ) : __( 'Missing', 'site-internals' ) ); ?></span></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>

				<div class="wpi-f-card wpi-f-pad">
					<div class="wpi-f-card-head">
						<h3 class="wpi-f-card-title"><?php esc_html_e( 'DOM, Images & Resource Hints', 'site-internals' ); ?></h3>
						<span class="wpi-f-meta"><?php esc_html_e( 'Parsed from anonymous HTML', 'site-internals' ); ?></span>
					</div>
					<table class="wpi-f-hdr-table">
						<tbody>
							<?php
							$dom_nodes = (int) ( $dom['nodes'] ?? 0 );
							$img_tot   = (int) ( $imgs['total'] ?? 0 );
							$img_miss  = (int) ( $imgs['missing_dimensions'] ?? 0 );
							$img_mod   = (int) ( $imgs['modern_format'] ?? 0 );
							$dom_rows  = array(
								array( __( 'Total DOM elements', 'site-internals' ), number_format_i18n( $dom_nodes ) . ' ' . ( $dom_nodes <= 1500 ? __( '(healthy)', 'site-internals' ) : __( '(heavy > 1,500)', 'site-internals' ) ), $dom_nodes <= 1500 ? 'success' : 'warning' ),
								array( __( 'Maximum nesting depth', 'site-internals' ), sprintf( /* translators: %d: depth. */ __( '%d levels', 'site-internals' ), (int) ( $dom['max_depth'] ?? 0 ) ), (int) ( $dom['max_depth'] ?? 0 ) <= 32 ? 'success' : 'warning' ),
								array( __( 'HTML comments', 'site-internals' ), sprintf( /* translators: 1: count, 2: size. */ __( '%1$d (%2$s)', 'site-internals' ), (int) ( $dom['comments'] ?? 0 ), self::format_bytes( (int) ( $dom['comment_bytes'] ?? 0 ) ) ), 'success' ),
								array( __( 'Images missing width/height', 'site-internals' ), sprintf( /* translators: 1: missing, 2: total. */ __( '%1$d of %2$d', 'site-internals' ), $img_miss, $img_tot ), 0 === $img_miss ? 'success' : 'warning' ),
								array( __( 'Lazy-loaded images', 'site-internals' ), sprintf( /* translators: 1: lazy, 2: total. */ __( '%1$d of %2$d', 'site-internals' ), (int) ( $imgs['lazy_loaded'] ?? 0 ), $img_tot ), 'info' ),
								array( __( 'Modern formats (WebP/AVIF)', 'site-internals' ), sprintf( /* translators: 1: modern, 2: total. */ __( '%1$d of %2$d', 'site-internals' ), $img_mod, $img_tot ), $img_mod > 0 || 0 === $img_tot ? 'success' : 'warning' ),
								array( __( 'Resource hints', 'site-internals' ), sprintf( /* translators: 1: preload, 2: preconnect. */ __( '%1$d preload · %2$d preconnect', 'site-internals' ), (int) ( $hints['preload'] ?? 0 ), (int) ( $hints['preconnect'] ?? 0 ) ), 'info' ),
							);
							foreach ( $dom_rows as $dr ) :
								?>
								<tr>
									<td style="font-weight:500;"><?php echo esc_html( $dr[0] ); ?></td>
									<td style="text-align:right;"><span style="display:inline-flex;align-items:center;gap:6px;font-weight:600;font-variant-numeric:tabular-nums;"><i class="wpi-f-dot" data-tone="<?php echo esc_attr( $dr[2] ); ?>"></i><?php echo esc_html( $dr[1] ); ?></span></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			</div>
		</section>

		<!-- Tab 4: Scope & Limits -->
		<section id="wpi-f-panel-method" hidden>
			<?php self::scope_card(); ?>
		</section>
		<?php
	}
}
