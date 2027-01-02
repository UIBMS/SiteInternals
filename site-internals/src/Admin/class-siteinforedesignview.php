<?php
/**
 * Redesigned Site Information view matching site-information-redesign.html.
 *
 * Reuses SiteInformation::collect() and SiteInformation::groups() directly so
 * all existing allowlists and secret exclusions remain completely unchanged.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-siteinformation.php';
require_once __DIR__ . '/class-informationreference.php';
require_once dirname( __DIR__ ) . '/Support/class-requestinput.php';

use UIBMS\WPInternals\Support\RequestInput;

/**
 * Renders the cohesive UIBMS Site Information view with zero secrets,
 * global search, compact PHP Extensions grid, and seamless full-row striping.
 */
final class SiteInfoRedesignView {

	/**
	 * Extract a quick stack KPI value from collected groups safely.
	 *
	 * @param array  $groups  Grouped SiteInformation output.
	 * @param string $sec_key Section key.
	 * @param string $field   Stable field identifier.
	 * @param string $fallback Fallback display text.
	 * @return string
	 */
	private static function find_fact( array $groups, string $sec_key, string $field, string $fallback = '—' ): string {
		foreach ( $groups as $g ) {
			foreach ( $g['sections'] ?? array() as $s ) {
				if ( ( $s['key'] ?? '' ) !== $sec_key ) {
					continue;
				}
				foreach ( $s['rows'] ?? array() as $row ) {
					if ( isset( $row[1] ) && ( $row[2] ?? null ) === $field ) {
						return (string) $row[1];
					}
				}
			}
		}
		return $fallback;
	}

	/**
	 * Count rows in a specific category/section key.
	 *
	 * @param array  $groups  Grouped SiteInformation output.
	 * @param string $cat_id  Category ID.
	 * @param string $sec_key Section key.
	 * @return int
	 */
	private static function count_rows( array $groups, string $cat_id, string $sec_key ): int {
		foreach ( $groups as $g ) {
			if ( ( $g['id'] ?? '' ) !== $cat_id ) {
				continue;
			}
			foreach ( $g['sections'] ?? array() as $s ) {
				if ( ( $s['key'] ?? '' ) === $sec_key ) {
					return count( $s['rows'] ?? array() );
				}
			}
		}
		return 0;
	}

	/**
	 * Render the Site Information screen.
	 */
	public static function render(): void {
		$allowed   = current_user_can( 'manage_options' ) && current_user_can( 'view_site_health_checks' );
		$requested = ( RequestInput::server( 'REQUEST_METHOD', '' ) ) === 'POST' && ( RequestInput::post( 'wpi_info_action', '' ) ) === 'refresh';
		$sections  = array();
		if ( $requested && $allowed ) {
			if ( ! RequestInput::check_post_nonce( 'wpi_refresh_site_info', 'wpi_info_nonce' ) ) {
				return;
			}
			$sections = SiteInformation::collect();
		}
		$groups = SiteInformation::groups( $sections );
		$host   = wp_parse_url( home_url(), PHP_URL_HOST );
		if ( ! is_string( $host ) || '' === $host ) {
			$host = 'this site';
		}

		$env_type    = function_exists( 'wp_get_environment_type' ) ? wp_get_environment_type() : 'production';
		$wp_ver      = self::find_fact( $groups, 'wp-core', 'version', get_bloginfo( 'version' ) );
		$php_ver     = self::find_fact( $groups, 'wp-php-runtime', 'php_version', PHP_VERSION );
		$php_sapi    = self::find_fact( $groups, 'wp-php-runtime', 'php_sapi', PHP_SAPI );
		$php_mem     = self::find_fact( $groups, 'wp-php-limits', 'memory_limit', '' );
		$db_ver      = self::find_fact( $groups, 'wp-database', 'server_version', '—' );
		$db_short    = preg_replace( '/-MariaDB.*/i', '', $db_ver );
		$db_is_maria = stripos( $db_ver, 'MariaDB' ) !== false;
		$db_pool     = self::find_fact( $groups, 'wp-db-global', 'innodb_buffer_pool_size', '' );
		$web_srv     = self::find_fact( $groups, 'wp-server', 'httpd_software', '—' );
		$ext_cnt     = self::count_rows( $groups, 'php', 'wp-php-extensions' );
		$pl_active   = self::count_rows( $groups, 'plugins', 'wp-plugins-active' );
		$pl_inactive = self::count_rows( $groups, 'plugins', 'wp-plugins-inactive' );
		$pl_mu       = self::count_rows( $groups, 'plugins', 'wp-mu-plugins' );
		$pl_drop     = self::count_rows( $groups, 'plugins', 'wp-dropins' );
		$has_data    = ! empty( $groups );
		?>
		<div id="wpi-site-info-redesign">
			<!-- Floating Header directly on #f0f0f1 -->
			<header class="wpi-si-header">
				<div>
					<div class="wpi-si-eyebrow"><?php esc_html_e( 'Overview · Site Information', 'site-internals' ); ?></div>
					<h1 class="wpi-si-title"><?php esc_html_e( 'Site Information', 'site-internals' ); ?></h1>
					<p class="wpi-si-sub">
						<span><?php echo esc_html( sprintf( /* translators: Site hostname. */ __( 'On-demand environment snapshot for %s', 'site-internals' ), $host ) ); ?></span>
						<span class="wpi-si-badge" data-tone="muted"><?php esc_html_e( 'In-memory · Not stored', 'site-internals' ); ?></span>
						<span class="wpi-si-badge" data-tone="success"><?php echo esc_html( ucfirst( $env_type ) ); ?></span>
					</p>
				</div>
				<div class="wpi-si-actions">
					<a class="wpi-si-btn" href="<?php echo esc_url( admin_url( 'admin.php?page=wp-internals&wpi_view=plugins' ) ); ?>"><?php esc_html_e( 'Open Plugins', 'site-internals' ); ?></a>
					<?php if ( $has_data ) : ?>
						<button type="button" class="wpi-si-btn" data-si-copy-md><?php esc_html_e( 'Copy Summary', 'site-internals' ); ?></button>
						<button type="button" class="wpi-si-btn" data-si-export-json><?php esc_html_e( 'Export JSON', 'site-internals' ); ?></button>
					<?php endif; ?>
					<?php if ( $allowed ) : ?>
						<form method="post" class="wpi-action" action="<?php echo esc_url( admin_url( 'admin.php?page=wp-internals&wpi_view=site_info' ) ); ?>" style="margin:0;">
							<?php wp_nonce_field( 'wpi_refresh_site_info', 'wpi_info_nonce', false ); ?>
							<input type="hidden" name="wpi_info_action" value="refresh">
							<button class="wpi-si-btn wpi-si-btn-accent" type="submit">
								<?php
								if ( $sections ) {
									esc_html_e( 'Refresh information', 'site-internals' );
								} elseif ( $requested ) {
									esc_html_e( 'Try again', 'site-internals' );
								} else {
									esc_html_e( 'Load information', 'site-internals' );
								}
								?>
							</button>
						</form>
					<?php endif; ?>
				</div>
			</header>

			<?php if ( $has_data ) : ?>
				<!-- 6 Separated Elevated Stack KPI Cards -->
				<section class="wpi-si-kpis" aria-label="<?php esc_attr_e( 'Stack overview', 'site-internals' ); ?>">
					<button type="button" class="wpi-si-kpi is-active" data-si-kpi="wordpress">
						<div class="wpi-si-kpi-label"><?php esc_html_e( 'WordPress', 'site-internals' ); ?></div>
						<div class="wpi-si-kpi-value"><?php echo esc_html( $wp_ver ); ?></div>
						<div class="wpi-si-kpi-sub"><?php echo esc_html( is_ssl() ? __( 'HTTPS · ', 'site-internals' ) : '' ); ?><?php echo esc_html( is_multisite() ? __( 'Multisite', 'site-internals' ) : __( 'Single-site', 'site-internals' ) ); ?></div>
					</button>
					<button type="button" class="wpi-si-kpi" data-si-kpi="php">
						<div class="wpi-si-kpi-label"><?php esc_html_e( 'PHP Runtime', 'site-internals' ); ?></div>
						<div class="wpi-si-kpi-value"><?php echo esc_html( $php_ver ); ?></div>
						<div class="wpi-si-kpi-sub"><?php echo esc_html( $php_sapi . ( '' !== $php_mem ? ' · ' . $php_mem : '' ) ); ?></div>
					</button>
					<button type="button" class="wpi-si-kpi" data-si-kpi="database">
						<div class="wpi-si-kpi-label"><?php esc_html_e( 'Database', 'site-internals' ); ?></div>
						<div class="wpi-si-kpi-value"><?php echo esc_html( $db_short ); ?></div>
						<div class="wpi-si-kpi-sub"><?php echo esc_html( ( '—' === $db_ver ? __( 'Unavailable', 'site-internals' ) : ( $db_is_maria ? 'MariaDB' : 'MySQL' ) ) . ( '' !== $db_pool ? ' · ' . $db_pool : '' ) ); ?></div>
					</button>
					<button type="button" class="wpi-si-kpi" data-si-kpi="server">
						<div class="wpi-si-kpi-label"><?php esc_html_e( 'Web Server', 'site-internals' ); ?></div>
						<div class="wpi-si-kpi-value"><?php echo esc_html( $web_srv ); ?></div>
						<div class="wpi-si-kpi-sub"><?php echo esc_html( PHP_OS_FAMILY ); ?></div>
					</button>
					<button type="button" class="wpi-si-kpi" data-si-kpi="plugins">
						<div class="wpi-si-kpi-label"><?php esc_html_e( 'Plugins', 'site-internals' ); ?></div>
						<div class="wpi-si-kpi-value"><?php echo esc_html( sprintf( /* translators: Active plugin count. */ __( '%d active', 'site-internals' ), $pl_active ) ); ?></div>
						<div class="wpi-si-kpi-sub"><?php echo esc_html( sprintf( /* translators: 1: Inactive plugins, 2: Must-use plugins, 3: Drop-ins. */ __( '%1$d inactive · %2$d MU · %3$d drop-in', 'site-internals' ), $pl_inactive, $pl_mu, $pl_drop ) ); ?></div>
					</button>
					<button type="button" class="wpi-si-kpi" data-si-kpi="php">
						<div class="wpi-si-kpi-label"><?php esc_html_e( 'Extensions', 'site-internals' ); ?></div>
						<div class="wpi-si-kpi-value"><?php echo esc_html( (string) $ext_cnt ); ?></div>
						<div class="wpi-si-kpi-sub"><?php esc_html_e( 'PHP runtime loaded', 'site-internals' ); ?></div>
					</button>
				</section>

				<!-- Global Live Search Bar -->
				<div class="wpi-si-search-bar">
					<input type="search" data-si-search placeholder="<?php esc_attr_e( 'Search all fields, directives, plugins, paths, or PHP extensions…', 'site-internals' ); ?>">
					<span class="wpi-si-search-count" data-si-search-count><?php echo esc_html( sprintf( /* translators: Category count. */ __( '%d categories', 'site-internals' ), count( $groups ) ) ); ?></span>
					<button type="button" class="wpi-si-btn" data-si-expand-all><?php esc_html_e( 'Expand all', 'site-internals' ); ?></button>
					<button type="button" class="wpi-si-btn" data-si-clear hidden><?php esc_html_e( 'Clear', 'site-internals' ); ?></button>
				</div>

				<!-- Transparent 2-Column Workspace directly on #f0f0f1 -->
				<div class="wpi-si-layout">
					<nav class="wpi-si-rail" aria-label="<?php esc_attr_e( 'Information categories', 'site-internals' ); ?>">
						<?php foreach ( $groups as $gi => $group ) : ?>
							<button type="button" class="wpi-si-cat-btn<?php echo 0 === $gi ? ' is-active' : ''; ?>" data-si-cat="<?php echo esc_attr( $group['id'] ); ?>">
								<div style="min-width:0;">
									<div class="wpi-si-cat-name"><?php echo esc_html( $group['title'] ); ?></div>
									<div class="wpi-si-cat-sub"><?php echo esc_html( $group['summary'] ); ?></div>
								</div>
								<span class="wpi-si-cat-pill" data-si-pill data-si-orig="<?php echo esc_attr( (string) count( $group['sections'] ) ); ?>"><?php echo esc_html( (string) count( $group['sections'] ) ); ?></span>
							</button>
						<?php endforeach; ?>
					</nav>

					<main class="wpi-si-pane">
						<?php foreach ( $groups as $gi => $group ) : ?>
							<section class="wpi-si-pane" data-si-group="<?php echo esc_attr( $group['id'] ); ?>"<?php echo 0 === $gi ? '' : ' hidden'; ?>>
								<header class="wpi-si-pane-head">
									<div>
										<h2 class="wpi-si-pane-title"><?php echo esc_html( $group['title'] ); ?></h2>
										<p class="wpi-si-pane-desc"><?php echo esc_html( $group['description'] ); ?></p>
									</div>
									<dl class="wpi-si-pane-stat">
										<dt><?php echo esc_html( $group['heading_fact'][0] ); ?></dt>
										<dd><?php echo esc_html( $group['heading_fact'][1] ); ?></dd>
									</dl>
								</header>

								<?php if ( empty( $group['sections'] ) ) : ?>
									<div class="wpi-si-card" style="padding:18px;color:var(--wpi-si-muted);"><?php esc_html_e( 'No information was reported for this category.', 'site-internals' ); ?></div>
								<?php endif; ?>

								<?php
								foreach ( $group['sections'] as $si => $section ) :
									$sec_key  = (string) ( $section['key'] ?? '' );
									$is_open  = ( 0 === $si );
									$is_ext   = ( 'wp-php-extensions' === $sec_key );
									$row_cnt  = count( $section['rows'] ?? array() );
									$sec_sum  = sprintf( /* translators: Section entry count. */ __( '%d entries', 'site-internals' ), $row_cnt );
									$seen_lbl = array();
									?>
									<div class="wpi-si-acc" data-si-section="<?php echo esc_attr( $sec_key ); ?>" data-open="<?php echo $is_open ? 'true' : 'false'; ?>">
										<button type="button" class="wpi-si-acc-head" data-si-sec-toggle aria-expanded="<?php echo $is_open ? 'true' : 'false'; ?>">
											<span class="wpi-si-chev">▸</span>
											<span class="wpi-si-acc-title"><?php echo esc_html( $section['title'] ); ?></span>
											<span class="wpi-si-acc-summary"><?php echo esc_html( $sec_sum ); ?></span>
										</button>
										<div class="wpi-si-acc-body"<?php echo $is_open ? '' : ' hidden'; ?>>
											<?php if ( $is_ext ) : ?>
												<div class="wpi-si-ext-grid">
													<?php
													foreach ( $section['rows'] as $row ) :
														$srch = strtolower( ( $row[0] ?? '' ) . ' ' . ( $row[1] ?? '' ) );
														?>
														<div class="wpi-si-ext-chip" data-si-row data-si-key="<?php echo esc_attr( (string) ( $row[0] ?? '' ) ); ?>" data-si-val="<?php echo esc_attr( (string) ( $row[1] ?? '' ) ); ?>" data-si-search="<?php echo esc_attr( $srch ); ?>">
															<strong><?php echo esc_html( (string) ( $row[0] ?? '' ) ); ?></strong>
															<span><?php echo esc_html( (string) ( $row[1] ?? '' ) ); ?></span>
														</div>
													<?php endforeach; ?>
												</div>
											<?php else : ?>
												<table class="wpi-si-kv">
													<tbody>
														<?php
														foreach ( $section['rows'] as $row ) :
															$label = (string) ( $row[0] ?? '' );
															$val   = (string) ( $row[1] ?? '' );
															$dir   = (string) ( $row[2] ?? '' );
															$type  = (string) ( $row[3] ?? '' );
															// Deduplicate redundant WP core "Version" next to "WordPress version".
															if ( 'wp-core' === $sec_key && 'Version' === $label && isset( $seen_lbl['wordpress version'] ) && $seen_lbl['wordpress version'] === $val ) {
																continue;
															}
															$seen_lbl[ strtolower( $label ) ] = $val;
															$ref                              = InformationReference::describe( $sec_key, $row );
															$show_dir                         = '' !== $dir && in_array( $sec_key, array( 'wp-php-limits', 'wp-php-opcache', 'wp-php-errors', 'wp-php-security', 'wp-php-session', 'wp-db-global' ), true );
															$srch                             = strtolower( $label . ' ' . $val . ' ' . $dir . ' ' . ( $ref[0] ?? '' ) );
															$can_copy                         = in_array( $type, array( 'url', 'path' ), true );
															?>
															<tr data-si-row data-si-key="<?php echo esc_attr( $label ); ?>" data-si-val="<?php echo esc_attr( $val ); ?>" data-si-search="<?php echo esc_attr( $srch ); ?>">
																<th>
																	<div class="wpi-si-label">
																		<?php echo esc_html( $label ); ?>
																		<?php
																		if ( $show_dir ) :
																			?>
																			<span class="wpi-si-dir"><?php echo esc_html( $dir ); ?></span><?php endif; ?>
																	</div>
																	<?php
																	if ( ! empty( $ref[0] ) ) :
																		?>
																		<span class="wpi-si-help"><?php echo esc_html( $ref[0] ); ?></span><?php endif; ?>
																	<?php
																	if ( ! empty( $ref[1] ) ) :
																		?>
																		<a class="wpi-si-doc" href="<?php echo esc_url( $ref[1] ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $ref[2] ); ?> ↗</a><?php endif; ?>
																</th>
																<td>
																	<?php if ( 'url' === $type ) : ?>
																		<span class="wpi-si-val-wrap"><a href="<?php echo esc_url( $val ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $val ); ?></a><button type="button" class="wpi-si-btn wpi-si-btn-ghost" data-si-copy="<?php echo esc_attr( $val ); ?>"><?php esc_html_e( 'Copy', 'site-internals' ); ?></button></span>
																	<?php elseif ( $can_copy ) : ?>
																		<span class="wpi-si-val-wrap"><span><?php echo esc_html( $val ); ?></span><button type="button" class="wpi-si-btn wpi-si-btn-ghost" data-si-copy="<?php echo esc_attr( $val ); ?>"><?php esc_html_e( 'Copy', 'site-internals' ); ?></button></span>
																	<?php else : ?>
																		<?php echo esc_html( $val ); ?>
																	<?php endif; ?>
																</td>
															</tr>
														<?php endforeach; ?>
													</tbody>
												</table>
											<?php endif; ?>
											<?php if ( ! empty( $section['limited'] ) ) : ?>
												<p style="margin:0;padding:8px 14px;font-size:11.5px;color:var(--wpi-si-muted);border-top:1px solid var(--wpi-si-hairline);"><?php esc_html_e( 'This list is capped; additional entries may exist.', 'site-internals' ); ?></p>
											<?php endif; ?>
										</div>
									</div>
								<?php endforeach; ?>
							</section>
						<?php endforeach; ?>
						<div class="wpi-si-empty" data-si-no-match hidden><?php esc_html_e( 'No fields match your search query.', 'site-internals' ); ?></div>
					</main>
				</div>
			<?php else : ?>
				<section class="wpi-si-empty">
					<h3 style="margin:0 0 6px;">
						<?php
						if ( ! $allowed ) {
							esc_html_e( 'Site information access is restricted', 'site-internals' );
						} elseif ( $requested ) {
							esc_html_e( 'Information unavailable', 'site-internals' );
						} else {
							esc_html_e( 'No snapshot loaded', 'site-internals' );
						}
						?>
					</h3>
					<p style="margin:0;color:var(--wpi-si-muted);">
						<?php
						if ( ! $allowed ) {
							esc_html_e( 'The WordPress Site Health capability is required.', 'site-internals' );
						} elseif ( $requested ) {
							esc_html_e( 'WordPress did not return usable information. Try again or consult your host.', 'site-internals' );
						} else {
							esc_html_e( 'Click Load information above to generate an on-demand environment snapshot.', 'site-internals' );
						}
						?>
					</p>
				</section>
			<?php endif; ?>

			<?php if ( $allowed ) : ?>
				<footer class="wpi-si-about">
					<div class="wpi-si-about-top">
						<span><strong><?php esc_html_e( 'On-demand snapshot', 'site-internals' ); ?></strong> · <?php esc_html_e( 'WordPress and PHP runtime · Not stored', 'site-internals' ); ?></span>
						<button type="button" class="wpi-si-btn wpi-si-btn-sm" data-si-about-toggle aria-expanded="false"><?php esc_html_e( 'About this snapshot ▾', 'site-internals' ); ?></button>
					</div>
					<div class="wpi-si-about-body" data-si-about-body hidden>
						<?php esc_html_e( 'Only reviewed fields are displayed. Site URLs and permitted installation paths are visible to authorized administrators; passwords, salts, tokens, database identities and arbitrary environment or INI values are excluded. Shared host paths require super-admin access on multisite. The native collector can invoke installed-extension callbacks. Database defaults are read-only and may be restricted by your host. Component descriptions and links use local metadata and cached directory information, not live verification. Site Internals does not persist or export this snapshot or request directory-size scans.', 'site-internals' ); ?>
					</div>
				</footer>
			<?php endif; ?>

			<div class="wpi-si-toast" data-si-toast hidden role="status"></div>
		</div>
		<?php
	}
}
