<?php
/**
 * Read-only product information and bundled licensing disclosures.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** About page. No diagnostics, external requests or storage are needed. */
final class AboutView {

	/**
	 * Show a bundled document as literal text, without a public file URL.
	 *
	 * @param \WP_Filesystem_Direct $filesystem Native local filesystem reader.
	 * @param string                $path Packaged file path (fixed by the caller).
	 */
	private static function document( \WP_Filesystem_Direct $filesystem, string $path ): void {
		// All callers use fixed packaged paths, not request or option values.
		$contents = $filesystem->get_contents( dirname( UIBMS_WPI_FILE ) . '/' . $path );
		if ( is_string( $contents ) && '' !== $contents ) {
			echo '<pre tabindex="0">' . esc_html( str_replace( '&', '&amp;', $contents ) ) . '</pre>';
		} else {
			echo '<p>' . esc_html__( 'The bundled document could not be read. Check the plugin installation or reinstall the complete package.', 'site-internals' ) . '</p>';
		}
	}

	/**
	 * Render the feature guide and licensing notices.
	 */
	public static function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to view Site Internals.', 'site-internals' ), '', array( 'response' => 403 ) );
			return;
		}

		// Use WordPress's local read API without credential prompts or a remote filesystem.
		if ( ! class_exists( '\WP_Filesystem_Direct' ) ) {
			require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-base.php';
			require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php';
		}
		$filesystem = new \WP_Filesystem_Direct( null );

		$features = array(
			__( 'Site Information & Site Health', 'site-internals' ) => __( 'Review WordPress configuration, environment, selected native health checks and diagnostic findings.', 'site-internals' ),
			__( 'WordPress Core', 'site-internals' )       => __( 'Inspect core configuration, integrity, updates, cron, filesystem and supported native functionality.', 'site-internals' ),
			__( 'Infrastructure & PHP', 'site-internals' ) => __( 'Review available server resources, PHP settings, extensions, runtime performance, upgrade guidance and existing cache services.', 'site-internals' ),
			__( 'Database', 'site-internals' )             => __( 'Inspect MySQL or MariaDB, tables, performance and autoload data; review eligible maintenance actions with safeguards.', 'site-internals' ),
			__( 'Core Optimization', 'site-internals' )    => __( 'Configure optional native WordPress optimization policies with scope, compatibility and restoration controls.', 'site-internals' ),
			__( 'WordPress Security', 'site-internals' )   => __( 'Configure optional hardening, native login protection and eligible host-managed static asset aliases. This is not a firewall or malware scanner.', 'site-internals' ),
			__( 'Plugins & Plugin Inspector', 'site-internals' ) => __( 'Review installed plugins, updates and available vulnerability advisories. Inspect static source against selected coding standards and review ratings, findings and exports without executing inspected code.', 'site-internals' ),
			__( 'Frontend Analyzer', 'site-internals' )    => __( 'Inspect selected public pages, declared CSS and JavaScript resources and related performance observations.', 'site-internals' ),
			__( 'History, Automation & Reports', 'site-internals' ) => __( 'Review retained diagnostic observations and changes, configure optional scheduled diagnostics and notifications, and export selected site report information.', 'site-internals' ),
			__( 'Settings & Privacy', 'site-internals' )   => __( 'Manage supported display, monitoring, integration, Inspector and data lifecycle preferences.', 'site-internals' ),
		);

		// Exact package identities from inspector-engine/THIRD-PARTY-NOTICES.txt
		// and assets/css/uibms-source.json; versions and licenses are provenance, not settings.
		$dependencies = array(
			array( 'UIBMS CSS', '05aafa60b114', 'MIT', 'https://github.com/UIBMS/UIBMSCSS/tree/05aafa60b114cfd74db8cfa701a838b96cdbf956', 'assets/css/UIBMS-LICENSE.txt' ),
			array( 'WordPress Plugin Check', '2.2.0', 'GPL-2.0-or-later', 'https://github.com/WordPress/plugin-check/tree/6991fc474cefbc9867470ae272596be4ae9d1cbd', 'inspector-engine/licenses/LICENSE.txt' ),
			array( 'PHP_CodeSniffer', '3.13.6', 'BSD-3-Clause', 'https://github.com/PHPCSStandards/PHP_CodeSniffer/tree/4c378e1a528ea066890fc2397cbdd2f94eb2fc91', 'inspector-engine/licenses/vendor-squizlabs-php_codesniffer-licence.txt' ),
			array( 'WordPress Coding Standards', '3.4.1', 'MIT', 'https://github.com/WordPress/WordPress-Coding-Standards/tree/ec2ff942335f33683a5957a85d138753876a05cf', 'inspector-engine/licenses/vendor-wp-coding-standards-wpcs-LICENSE.txt' ),
			array( 'PHPCSUtils', '1.2.3', 'LGPL-3.0-or-later', 'https://github.com/PHPCSStandards/PHPCSUtils/tree/5f35d9408c54d7b529501f3c688b6eae562aea1f', 'inspector-engine/licenses/vendor-phpcsstandards-phpcsutils-LICENSE.txt' ),
			array( 'PHPCSExtra', '1.5.1', 'LGPL-3.0-or-later', 'https://github.com/PHPCSStandards/PHPCSExtra/tree/39467533fdb742446d68c1d10ac33d625ee0311c', 'inspector-engine/licenses/vendor-phpcsstandards-phpcsextra-LICENSE.txt' ),
			array( 'WordPress VIP Coding Standards', '3.1.0', __( 'MIT in Composer metadata; GPL-2.0-or-later and included-file terms in original license', 'site-internals' ), 'https://github.com/Automattic/VIP-Coding-Standards/tree/9c47cd036754e0e5f354a9914568f052043c3f30', 'inspector-engine/licenses/vendor-automattic-vipwpcs-LICENSE.md.txt' ),
			array( 'VariableAnalysis', '2.13.0', 'BSD-2-Clause', 'https://github.com/sirbrillig/phpcs-variable-analysis/tree/a15e970b8a0bf64cfa5e86d941f5e6b08855f369', 'inspector-engine/licenses/vendor-sirbrillig-phpcs-variable-analysis-LICENSE.txt' ),
			array( 'Plugin Check PHPCS sniffs', '86ba78de0727', 'GPL-2.0-or-later', 'https://github.com/WordPress/plugin-check/tree/6991fc474cefbc9867470ae272596be4ae9d1cbd', 'inspector-engine/licenses/LICENSE.txt' ),
		);
		?>
		<div class="wpi-about">
			<div class="heading">
				<div><h1><?php esc_html_e( 'About Site Internals', 'site-internals' ); ?></h1> <small class="byline">v<?php echo esc_html( UIBMS_WPI_VERSION ); ?> · <?php esc_html_e( 'By UIBMS', 'site-internals' ); ?></small>
					<div><?php esc_html_e( 'Explore features, review licenses and see how Site Internals handles your data.', 'site-internals' ); ?>
					</div>
				</div>
				<div class="line">
					<button type="button" id="wpi-about-expand"><?php esc_html_e( 'Expand all', 'site-internals' ); ?></button>
					<button type="button" id="wpi-about-collapse"><?php esc_html_e( 'Collapse all', 'site-internals' ); ?></button>
				</div>
			</div>
			<article>
				<div><span class="metric"><?php esc_html_e( 'Version', 'site-internals' ); ?></span><b><?php echo esc_html( UIBMS_WPI_VERSION ); ?></b>
				</div>
				<div><span class="metric"><?php esc_html_e( 'Developer', 'site-internals' ); ?></span><b>UIBMS</b>
				</div>
				<div><span class="metric"><?php esc_html_e( 'Feature areas', 'site-internals' ); ?></span><b><?php echo (int) count( $features ); ?></b>
				</div>
				<div><span class="metric"><?php esc_html_e( 'Components', 'site-internals' ); ?></span><b><?php echo (int) count( $dependencies ); ?></b>
				</div>
				<div><span class="metric"><?php esc_html_e( 'License', 'site-internals' ); ?></span><b>GPL-2.0+</b>
				</div>
				<div><span class="metric"><?php esc_html_e( 'UIBMS telemetry', 'site-internals' ); ?></span><b><?php esc_html_e( 'None', 'site-internals' ); ?></b>
				</div>
			</article>
			<aside><span><?php esc_html_e( 'Site Internals helps WordPress administrators diagnose problems, maintain their sites and manage security using local checks and optional maintenance tools.', 'site-internals' ); ?></span>
				<a class="btn" target="_blank" rel="noopener noreferrer" href="<?php echo esc_url( 'https://github.com/UIBMS/SiteInternals' ); ?>"><?php esc_html_e( 'Project source and documentation', 'site-internals' ); ?> <svg class="wpi-about-arrow" aria-hidden="true" viewBox="0 0 12 12"><path d="M2 10 10 2M3 2h7v7"/></svg></a>
			</aside>
			<div class="bar"><input type="search" aria-label="<?php esc_attr_e( 'Filter About sections', 'site-internals' ); ?>" placeholder="<?php esc_attr_e( 'Filter features and documents…', 'site-internals' ); ?>">
				<div class="tabs">
					<button type="button" aria-pressed="true" data-cat="All"><?php esc_html_e( 'All', 'site-internals' ); ?></button>
					<button type="button" data-cat="Features"><?php esc_html_e( 'Features', 'site-internals' ); ?></button>
					<button type="button" data-cat="Licensing"><?php esc_html_e( 'Licensing', 'site-internals' ); ?></button>
					<button type="button" data-cat="Privacy"><?php esc_html_e( 'Privacy', 'site-internals' ); ?></button>
				</div><output aria-live="polite" data-pattern="
				<?php
				/* translators: 1: Matching section count, 2: Total section count. */
				esc_attr_e( '%1$d of %2$d sections', 'site-internals' );
				?>
				">
				<?php
				/* translators: 1: Matching section count, 2: Total section count. */
				printf( esc_html__( '%1$d of %2$d sections', 'site-internals' ), 4, 4 );
				?>
				</output>
			</div>
			<div class="legend"><span><?php esc_html_e( 'Section / Details', 'site-internals' ); ?></span><?php esc_html_e( 'Contents', 'site-internals' ); ?>
			</div>
			<details class="group" data-cat="Features" open><summary><span><b><?php esc_html_e( 'Features', 'site-internals' ); ?></b><small><?php esc_html_e( 'Explore the tools available in Site Internals.', 'site-internals' ); ?></small></span><em><?php esc_html_e( '10 areas', 'site-internals' ); ?></em></summary>
				<div>
					<?php foreach ( $features as $name => $description ) : ?>
						<div class="item feature"><strong><?php echo esc_html( $name ); ?></strong><span><?php echo esc_html( $description ); ?></span>
						</div>
					<?php endforeach; ?>
				</div>
			</details>
			<details class="group" data-cat="Licensing"><summary><span><b><?php esc_html_e( 'Licensing and documentation', 'site-internals' ); ?></b><small><?php esc_html_e( 'Read the plugin license, third-party notices and build records.', 'site-internals' ); ?></small></span><em><?php esc_html_e( '5 documents', 'site-internals' ); ?></em></summary>
				<div><p><?php esc_html_e( 'Site Internals code is licensed under the GNU General Public License, version 2 or later. Bundled components retain their own copyright notices and license terms.', 'site-internals' ); ?></p>
					<details class="item"><summary><strong><?php esc_html_e( 'Site Internals license', 'site-internals' ); ?></strong></summary><?php self::document( $filesystem, 'LICENSE.txt' ); ?>
					</details>
					<details class="item"><summary><strong><?php esc_html_e( 'Complete third-party notices', 'site-internals' ); ?></strong></summary><?php self::document( $filesystem, 'inspector-engine/THIRD-PARTY-NOTICES.txt' ); ?>
					</details>
					<details class="item"><summary><strong><?php esc_html_e( 'GNU GPL version 3', 'site-internals' ); ?></strong></summary><?php self::document( $filesystem, 'inspector-engine/licenses/GPL-3.0.txt' ); ?>
					</details>
					<details class="item"><summary><strong><?php esc_html_e( 'Inspector build and modification record', 'site-internals' ); ?></strong></summary><?php self::document( $filesystem, 'inspector-engine/README.txt' ); ?>
					</details>
					<details class="item"><summary><strong><?php esc_html_e( 'CSS source provenance', 'site-internals' ); ?></strong></summary><?php self::document( $filesystem, 'assets/css/uibms-source.json' ); ?>
					</details>
				</div>
			</details>
			<details class="group" data-cat="Licensing"><summary><span><b><?php esc_html_e( 'Third-party acknowledgements', 'site-internals' ); ?></b><small><?php esc_html_e( 'Check component versions, upstream sources and original licenses.', 'site-internals' ); ?></small></span><em><?php esc_html_e( '9 components', 'site-internals' ); ?></em></summary>
				<div>
					<?php foreach ( $dependencies as $dependency ) : ?>
						<details class="item">
							<summary><strong><?php echo esc_html( $dependency[0] ); ?></strong><code><?php echo esc_html( $dependency[1] ); ?></code><span><?php echo esc_html( $dependency[2] ); ?></span></summary>
							<p>
							<a href="<?php echo esc_url( $dependency[3] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Upstream source', 'site-internals' ); ?> <svg class="wpi-about-arrow" aria-hidden="true" viewBox="0 0 12 12"><path d="M2 10 10 2M3 2h7v7"/></svg></a></p>
							<?php self::document( $filesystem, $dependency[4] ); ?>
						</details>
					<?php endforeach; ?>
					<p><?php esc_html_e( 'VIP Coding Standards has conflicting upstream license metadata. Both declarations and the original included-file notices are preserved; public distribution requires clarification. This page does not alter any license terms.', 'site-internals' ); ?></p>
				</div>
			</details>
			<details class="group" data-cat="Privacy"><summary><span><b><?php esc_html_e( 'Privacy and external services', 'site-internals' ); ?></b><small><?php esc_html_e( 'Review external connections, reporting and data retention.', 'site-internals' ); ?></small></span><em><?php esc_html_e( 'Local inspection', 'site-internals' ); ?></em></summary>
				<div><p><?php esc_html_e( 'No telemetry is sent to UIBMS. Inspection source stays local. Relevant authorized checks may contact WordPress.org, WPVulnerability, NIST NVD, Cloudflare or configured services. Optional artwork, monitoring, schedules and notifications are controlled by settings. Reports may contain sensitive technical information; review them before sharing.', 'site-internals' ); ?></p>
					<details class="item"><summary><strong><?php esc_html_e( 'Full service, privacy and data retention disclosures', 'site-internals' ); ?></strong></summary><?php self::document( $filesystem, 'readme.txt' ); ?>
					</details><p>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=wp-internals&wpi_view=settings&wpi_settings_category=privacy' ) ); ?>"><?php esc_html_e( 'Manage these preferences in Settings → Data & privacy.', 'site-internals' ); ?></a></p>
				</div>
			</details>
			<p id="wpi-about-empty" hidden><?php esc_html_e( 'No matching sections.', 'site-internals' ); ?>
			<button type="button"><?php esc_html_e( 'Clear filters', 'site-internals' ); ?></button></p>
			<section class="support" aria-labelledby="wpi-about-support-title">
				<div class="intro"><h2 id="wpi-about-support-title"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M12 21 3 12C-3 4 7 0 12 6 17 0 27 4 21 12Z"/></svg><?php esc_html_e( 'Support Site Internals', 'site-internals' ); ?></h2><p><?php esc_html_e( 'If Site Internals helped you solve a problem, your contribution helps us keep improving the plugin for everyone.', 'site-internals' ); ?></p><small><?php esc_html_e( 'Optional contributions via Stripe · Opens in a new tab', 'site-internals' ); ?></small>
				</div>
				<div class="choices">
					<div class="once"><strong><?php esc_html_e( 'One-time contribution', 'site-internals' ); ?></strong>
						<a class="btn" href="<?php echo esc_url( 'https://buy.stripe.com/dRm8wQ4jz8R24Jbgbz1kA00' ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Choose your amount', 'site-internals' ); ?> <svg class="wpi-about-arrow" aria-hidden="true" viewBox="0 0 12 12"><path d="M2 10 10 2M3 2h7v7"/></svg></a>
					</div>
					<div class="monthly"><strong><?php esc_html_e( 'Monthly support', 'site-internals' ); ?></strong>
						<div class="amounts">
							<a class="btn" aria-label="<?php esc_attr_e( '€3 per month via Stripe', 'site-internals' ); ?>" href="<?php echo esc_url( 'https://donate.stripe.com/00w3cw17nc3e4Jb2kJ1kA02' ); ?>" target="_blank" rel="noopener noreferrer">€3</a>
							<a class="btn" aria-label="<?php esc_attr_e( '€5 per month via Stripe', 'site-internals' ); ?>" href="<?php echo esc_url( 'https://buy.stripe.com/3cIaEYg2h9V6dfH5wV1kA06' ); ?>" target="_blank" rel="noopener noreferrer">€5</a>
							<a class="btn" aria-label="<?php esc_attr_e( '€10 per month via Stripe', 'site-internals' ); ?>" href="<?php echo esc_url( 'https://buy.stripe.com/7sY14o4jzd7ia3v2kJ1kA03' ); ?>" target="_blank" rel="noopener noreferrer">€10</a>
							<a class="btn" aria-label="<?php esc_attr_e( '€25 per month via Stripe', 'site-internals' ); ?>" href="<?php echo esc_url( 'https://buy.stripe.com/aFa14o8zP6IUdfH5wV1kA05' ); ?>" target="_blank" rel="noopener noreferrer">€25</a>
						</div><small><?php esc_html_e( 'Renews monthly until you cancel.', 'site-internals' ); ?></small>
					</div>
				</div>
			</section>
			<footer><?php esc_html_e( 'Features depend on permissions, configuration and hosting support. Findings do not guarantee security or performance. Site Internals is an independent project, not endorsed by the WordPress Foundation.', 'site-internals' ); ?><br><br><?php esc_html_e( '© Site Internals by UIBMS', 'site-internals' ); ?>
			</footer>
		</div>
		<?php
	}
}
