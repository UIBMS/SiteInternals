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
	 * @param string                $label Disclosure label.
	 */
	private static function document( \WP_Filesystem_Direct $filesystem, string $path, string $label ): void {
		// All callers use fixed packaged paths, not request or option values.
		$contents = $filesystem->get_contents( dirname( UIBMS_WPI_FILE ) . '/' . $path );
		?>
		<details class="wpi-about-document">
			<summary><?php echo esc_html( $label ); ?></summary>
			<?php if ( is_string( $contents ) && '' !== $contents ) : ?>
				<pre class="wpi-about-document-text" tabindex="0"><code><?php echo esc_html( str_replace( '&', '&amp;', $contents ) ); ?></code></pre>
			<?php else : ?>
				<p class="wpi-muted"><?php esc_html_e( 'The bundled document could not be read. Check the plugin installation or reinstall the complete package.', 'site-internals' ); ?></p>
			<?php endif; ?>
		</details>
		<?php
	}

	/**
	 * Link to the exact upstream source revision.
	 *
	 * @param string $url Source URL.
	 * @param string $label Link text.
	 */
	private static function source( string $url, string $label ): void {
		printf( '<a href="%s" target="_blank" rel="noopener noreferrer">%s</a>', esc_url( $url ), esc_html( $label ) );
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
		<section class="panel wpi-results" aria-labelledby="wpi-about-heading">
			<header class="wpi-section-head">
				<div><h2 id="wpi-about-heading"><?php esc_html_e( 'About Site Internals', 'site-internals' ); ?></h2>
				<p class="wpi-muted"><?php esc_html_e( 'Website intelligence by UIBMS', 'site-internals' ); ?> &middot; v<?php echo esc_html( UIBMS_WPI_VERSION ); ?></p></div>
			</header>
			<p><?php esc_html_e( 'Site Internals helps WordPress administrators understand, maintain and protect their installations using local diagnostic evidence, native WordPress functionality and optional, controlled maintenance tools.', 'site-internals' ); ?></p>
			<p><?php esc_html_e( 'Feature availability depends on permissions, configuration and hosting support. Findings do not guarantee security or performance. Site Internals is an independent project, not endorsed by the WordPress Foundation.', 'site-internals' ); ?></p>
			<p><?php self::source( 'https://github.com/UIBMS/SiteInternals', __( 'Project source and documentation', 'site-internals' ) ); ?></p>
		</section>
		<section class="panel wpi-results" aria-labelledby="wpi-about-features">
			<h2 id="wpi-about-features"><?php esc_html_e( 'Features', 'site-internals' ); ?></h2>
			<?php foreach ( $features as $name => $description ) : ?>
				<div><h3><?php echo esc_html( $name ); ?></h3><p class="wpi-muted"><?php echo esc_html( $description ); ?></p></div>
			<?php endforeach; ?>
		</section>
		<section class="panel wpi-results" aria-labelledby="wpi-about-license">
			<h2 id="wpi-about-license"><?php esc_html_e( 'Licensing and third-party acknowledgements', 'site-internals' ); ?></h2>
			<p><?php esc_html_e( 'Site Internals first-party code is licensed under the GNU General Public License, version 2 or later (GPL-2.0-or-later). Bundled components retain their own copyright notices and license terms, including LGPL version 3 or later components. The original license texts remain included in the plugin package.', 'site-internals' ); ?></p>
			<?php self::document( $filesystem, 'LICENSE.txt', __( 'Site Internals license', 'site-internals' ) ); ?>
			<?php self::document( $filesystem, 'inspector-engine/THIRD-PARTY-NOTICES.txt', __( 'Complete third-party notices', 'site-internals' ) ); ?>
			<?php foreach ( $dependencies as $dependency ) : ?>
				<div>
					<h3><?php echo esc_html( $dependency[0] ); ?> <span class="wpi-muted"><?php echo esc_html( $dependency[1] ); ?></span></h3>
					<p><?php echo esc_html( $dependency[2] ); ?></p>
					<p><?php self::source( $dependency[3], __( 'Upstream source', 'site-internals' ) ); ?></p>
					<?php self::document( $filesystem, $dependency[4], __( 'Original license', 'site-internals' ) ); ?>
				</div>
			<?php endforeach; ?>
			<?php self::document( $filesystem, 'inspector-engine/licenses/GPL-3.0.txt', __( 'GNU GPL version 3', 'site-internals' ) ); ?>
			<?php self::document( $filesystem, 'inspector-engine/README.txt', __( 'Inspector build and modification record', 'site-internals' ) ); ?>
			<?php self::document( $filesystem, 'assets/css/uibms-source.json', __( 'CSS source provenance', 'site-internals' ) ); ?>
			<p class="wpi-muted"><?php esc_html_e( 'VIP Coding Standards has conflicting upstream license metadata. Both declarations and the original included-file notices are preserved; public distribution requires clarification. This page does not alter any license terms.', 'site-internals' ); ?></p>
		</section>
		<section class="panel wpi-results" aria-labelledby="wpi-about-privacy">
			<h2 id="wpi-about-privacy"><?php esc_html_e( 'Privacy and external services', 'site-internals' ); ?></h2>
			<p><?php esc_html_e( 'No telemetry is sent to UIBMS. Inspection source stays local. Relevant authorized checks may contact WordPress.org, WPVulnerability, NIST NVD, Cloudflare or configured services. Optional artwork, monitoring, schedules and notifications are controlled by settings. Reports may contain sensitive technical information; review them before sharing.', 'site-internals' ); ?></p>
			<?php self::document( $filesystem, 'readme.txt', __( 'Full service, privacy and data retention disclosures', 'site-internals' ) ); ?>
			<p><a href="<?php echo esc_url( admin_url( 'admin.php?page=wp-internals&wpi_view=settings&wpi_settings_category=privacy' ) ); ?>"><?php esc_html_e( 'Data & privacy settings', 'site-internals' ); ?></a></p>
		</section>
		<?php
	}
}
