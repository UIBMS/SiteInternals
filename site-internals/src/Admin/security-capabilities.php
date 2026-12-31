<?php
/**
 * Per-control readiness and optional anonymous observations for Security.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

use UIBMS\WPInternals\Security\Policy;
use UIBMS\WPInternals\Security\ServerCapabilities;
use UIBMS\WPInternals\Security\ServerIntegration;
use UIBMS\WPInternals\Support\PlatformEvidence;
use UIBMS\WPInternals\Support\RequestInput;
use UIBMS\WPInternals\Support\ServerDetection;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once dirname( __DIR__ ) . '/Security/class-servercapabilities.php';

$uibms_wpi_ownership_labels = array(
	ServerIntegration::ABSENT      => Policy::has_server_block( $state ) ? __( 'Managed rules missing', 'site-internals' ) : __( 'No managed rules', 'site-internals' ),
	ServerIntegration::MATCHED     => __( 'Managed rules match saved settings', 'site-internals' ),
	ServerIntegration::CHANGED     => __( 'Managed rules differ from saved settings', 'site-internals' ),
	ServerIntegration::AMBIGUOUS   => __( 'Conflicting rule markers. Changes are blocked.', 'site-internals' ),
	ServerIntegration::UNAVAILABLE => __( 'Checks only. Rule management is unavailable on this installation.', 'site-internals' ),
);

$uibms_wpi_check_id   = RequestInput::get( 'wpi_srv_check', '' );
$uibms_wpi_check_id   = is_string( $uibms_wpi_check_id ) ? $uibms_wpi_check_id : '';
$uibms_wpi_checks     = '' === $uibms_wpi_check_id ? self::recent_checks( $state ) : ServerCapabilities::report( $uibms_wpi_check_id, $state );
$uibms_wpi_route_host = ServerCapabilities::route_host();
$uibms_wpi_failures   = array(
	'busy'       => __( 'The check could not finish. Try again when other security changes are complete.', 'site-internals' ),
	'stale'      => __( 'Security settings changed. Run the check again.', 'site-internals' ),
	'restricted' => __( 'Checking is unavailable while security controls are bypassed or disabled.', 'site-internals' ),
	'layout'     => __( 'This check requires HTTPS and a single WordPress site at the document root.', 'site-internals' ),
);
$uibms_wpi_observed   = array(
	'served'  => __( 'Test file served', 'site-internals' ),
	'listed'  => __( 'Listing visible', 'site-internals' ),
	'blocked' => __( 'Sample blocked', 'site-internals' ),
	'reached' => __( 'Reached WordPress', 'site-internals' ),
	'cleanup' => __( 'Cleanup incomplete', 'site-internals' ),
	'unknown' => __( 'Inconclusive', 'site-internals' ),
);
$uibms_wpi_local      = array(
	'available'     => __( 'Can attempt setup', 'site-internals' ),
	'host_layout'   => __( 'No compatible rule writer', 'site-internals' ),
	'host_file'     => __( 'Rule file unavailable', 'site-internals' ),
	'asset_layout'  => __( 'Unsupported layout', 'site-internals' ),
	'path_conflict' => __( 'Path conflict', 'site-internals' ),
	'drift'         => __( 'Rule conflict', 'site-internals' ),
);
$uibms_wpi_routing    = array(
	'permalink' => __( 'Page path', 'site-internals' ),
	'asset'     => __( 'Missing CSS path', 'site-internals' ),
	'root'      => __( 'Root CSS file', 'site-internals' ),
	'uploads'   => __( 'Uploads CSS file', 'site-internals' ),
);

$uibms_wpi_control_names = array();
foreach ( self::catalogue() as $uibms_wpi_items ) {
	foreach ( $uibms_wpi_items as $uibms_wpi_key => $uibms_wpi_entry ) {
		$uibms_wpi_control_names[ $uibms_wpi_key ] = $uibms_wpi_entry[0];
	}
}
$uibms_wpi_sample_label = static function ( $uibms_wpi_key ) use ( $uibms_wpi_checks, $uibms_wpi_observed ) {
	if ( ! $uibms_wpi_checks ) {
		return __( 'Unchecked', 'site-internals' );
	}
	$value = $uibms_wpi_checks[ $uibms_wpi_key ] ?? 'unknown';
	$label = is_string( $value ) && isset( $uibms_wpi_observed[ $value ] ) ? $uibms_wpi_observed[ $value ] : $uibms_wpi_observed['unknown'];
	return 'reached' === ( $uibms_wpi_checks[ $uibms_wpi_key . '_route' ] ?? '' ) ? $label . ' · ' . $uibms_wpi_observed['reached'] : $label;
};
$uibms_wpi_readiness    = static function ( $uibms_wpi_key ) use ( $state, $intact, $valid, $uibms_wpi_local, $server_statuses, $uibms_wpi_checks, $ownership ) {
	if ( in_array( $uibms_wpi_key, $state['managed'], true ) ) {
		if ( in_array( $uibms_wpi_checks[ $uibms_wpi_key ] ?? '', array( 'served', 'listed' ), true ) ) {
			return __( 'Review settings. The sample was accessible despite the saved rule.', 'site-internals' );
		}
		if ( $intact && $valid && isset( $state['provider'] ) && in_array( $uibms_wpi_key, Policy::HOST, true ) ) {
			return __( 'WordPress guard enabled. Host rules are independent.', 'site-internals' );
		}
		return $intact && $valid && isset( $state['rules'][ $uibms_wpi_key ] ) ? __( 'Plugin managed', 'site-internals' ) : __( 'Review settings', 'site-internals' );
	}
	if ( '' !== ServerCapabilities::route_host() ) {
		if ( 'available' === ( $server_statuses[ $uibms_wpi_key ] ?? '' ) && 'blocked' !== ( $uibms_wpi_checks[ $uibms_wpi_key ] ?? '' ) ) {
			return __( 'Verify on activation', 'site-internals' );
		}
		if ( isset( Policy::ALIASES[ $uibms_wpi_key ] ) ) {
			if ( 'iis' === ServerCapabilities::route_host() ) {
				return __( 'Automatic IIS aliases unsupported. Original URLs remain in use.', 'site-internals' );
			}
			return __( 'Requires verified static routing', 'site-internals' );
		}
		if ( 'blocked' === ( $uibms_wpi_checks[ $uibms_wpi_key ] ?? '' ) ) {
			return __( 'Sample blocked. Host, inherited rule or proxy ownership unverified.', 'site-internals' );
		}
		return __( 'Server enforcement unverified', 'site-internals' );
	}
	if ( 'blocked' === ( $uibms_wpi_checks[ $uibms_wpi_key ] ?? '' ) && in_array( $ownership, array( ServerIntegration::ABSENT, ServerIntegration::MATCHED ), true ) ) {
		return __( 'No Site Internals rule for this sample. The host or proxy may be blocking it.', 'site-internals' );
	}
	return $uibms_wpi_local[ $server_statuses[ $uibms_wpi_key ] ] ?? __( 'Unavailable', 'site-internals' );
};
?>
<details id="wpi-server-capabilities" class="wpi-s-card wpi-s-guide" open>
	<summary>
		<span><span class="wpi-s-caret" aria-hidden="true">▸</span> <?php esc_html_e( 'Server capabilities', 'site-internals' ); ?></span>
		<span><?php echo esc_html( ServerDetection::label() ); ?></span>
	</summary>
	<?php if ( '' !== $uibms_wpi_check_id && ! $uibms_wpi_checks ) : ?>
		<p class="wpi-s-notice" role="status"><?php echo esc_html( $uibms_wpi_failures[ $uibms_wpi_check_id ] ?? __( 'The result expired or settings changed. Run the check again.', 'site-internals' ) ); ?></p>
	<?php endif; ?>
	<?php if ( 'iis' === $uibms_wpi_route_host ) : ?>
		<?php
		// Native indicators only. Never read configuration contents or expose pool names.
		require_once __DIR__ . '/../Support/class-platformevidence.php';
		$uibms_wpi_iis     = PlatformEvidence::iis();
		$uibms_wpi_visible = $uibms_wpi_iis['visible'];
		$uibms_wpi_rewrite = $uibms_wpi_iis['rewrite'];
		$uibms_wpi_pool    = RequestInput::server( 'APP_POOL_ID', '' );
		?>
		<section class="wpi-s-card">
			<h3><?php esc_html_e( 'IIS · read-only observations', 'site-internals' ); ?></h3>
			<p><strong><?php esc_html_e( 'WordPress web.config', 'site-internals' ); ?></strong> · <?php echo esc_html( $uibms_wpi_visible ? ( $uibms_wpi_iis['readable'] ? __( 'File readable. Ownership unverified.', 'site-internals' ) : __( 'File observed. Read access unverified.', 'site-internals' ) ) : __( 'No regular file confirmed at the WordPress root.', 'site-internals' ) ); ?></p>
			<p><strong><?php esc_html_e( 'URL Rewrite', 'site-internals' ); ?></strong> · <?php echo esc_html( $uibms_wpi_rewrite ? __( 'IIS module signal present. Effective rules unverified.', 'site-internals' ) : __( 'Module signal unavailable. Routing remains unverified.', 'site-internals' ) ); ?></p>
			<p><strong><?php esc_html_e( 'Current PHP handler', 'site-internals' ); ?></strong> · <?php echo esc_html( PHP_SAPI ); ?> · <?php echo esc_html( PHP_INT_SIZE * 8 ); ?>-bit</p>
			<p><?php echo esc_html( is_string( $uibms_wpi_pool ) && '' !== $uibms_wpi_pool ? __( 'Application pool signal present.', 'site-internals' ) : __( 'Application pool identity unverified.', 'site-internals' ) ); ?>
			<?php esc_html_e( 'Pool limits, recycling, isolation and upload handler mappings require host evidence. This PHP request cannot verify them.', 'site-internals' ); ?></p>
			<p><?php esc_html_e( 'Site Internals does not manage web.config. Host-managed and inherited rules can apply even without a local file. A WordPress guard covers only requests routed to WordPress. Test each protection and static route separately.', 'site-internals' ); ?></p>
			<?php if ( rtrim( (string) get_option( 'home' ), '/' ) !== rtrim( home_url(), '/' ) ) : ?>
				<p role="status"><?php esc_html_e( 'The configured and runtime home addresses differ. Capability probes require matching HTTPS addresses. Review Site Information before starting a check.', 'site-internals' ); ?></p>
			<?php endif; ?>
		</section>
	<?php endif; ?>
	<div class="wpi-s-guide-grid">
		<div>
			<strong><?php esc_html_e( 'Files & directories', 'site-internals' ); ?></strong>
			<?php foreach ( Policy::HOST as $uibms_wpi_key ) : ?>
				<p><?php echo esc_html( $uibms_wpi_control_names[ $uibms_wpi_key ] ); ?><br><b><?php echo esc_html( $uibms_wpi_sample_label( $uibms_wpi_key ) ); ?></b> · <?php echo esc_html( $uibms_wpi_readiness( $uibms_wpi_key ) ); ?></p>
			<?php endforeach; ?>
		</div>
		<div>
			<strong><?php esc_html_e( 'Request routing', 'site-internals' ); ?></strong>
			<?php foreach ( $uibms_wpi_routing as $uibms_wpi_key => $uibms_wpi_caption ) : ?>
				<p><?php echo esc_html( $uibms_wpi_caption ); ?> · <b><?php echo esc_html( $uibms_wpi_sample_label( $uibms_wpi_key ) ); ?></b></p>
			<?php endforeach; ?>
			<?php if ( $uibms_wpi_route_host ) : ?>
				<p><?php esc_html_e( 'A signed response confirms a request reached WordPress. A missing response marker is inconclusive. Page routing alone cannot verify static URLs.', 'site-internals' ); ?></p>
				<?php if ( 'nginx' === $uibms_wpi_route_host ) : ?>
					<p><?php esc_html_e( 'Automatic Nginx setup checks each switch separately. Static paths require internal redirect support. Controls can only guard requests that reach WordPress.', 'site-internals' ); ?></p>
				<?php elseif ( 'openlitespeed' === $uibms_wpi_route_host ) : ?>
					<p><?php esc_html_e( 'OpenLiteSpeed may delay rewrite changes until restart. Site Internals uses verified WordPress guards without changing rewrite files.', 'site-internals' ); ?></p>
				<?php elseif ( 'iis' === $uibms_wpi_route_host || 'lighttpd' === $uibms_wpi_route_host ) : ?>
					<p><?php esc_html_e( 'WordPress guards are verified separately. Existing server configuration remains untouched. Static aliases are unavailable.', 'site-internals' ); ?></p>
				<?php elseif ( 'angie' === $uibms_wpi_route_host ) : ?>
					<p><?php esc_html_e( 'Angie is evaluated separately from Nginx on this installation.', 'site-internals' ); ?></p>
				<?php endif; ?>
			<?php else : ?>
				<p><?php esc_html_e( 'The page and CSS samples test whether a missing path reaches WordPress. An inconclusive result can also mean the REST API is restricted.', 'site-internals' ); ?></p>
			<?php endif; ?>
		</div>
		<div>
			<strong><?php esc_html_e( 'URL customization', 'site-internals' ); ?></strong>
			<?php foreach ( array_keys( Policy::ALIASES ) as $uibms_wpi_key ) : ?>
				<p><?php echo esc_html( $uibms_wpi_control_names[ $uibms_wpi_key ] ); ?> · <b><?php echo esc_html( $uibms_wpi_readiness( $uibms_wpi_key ) ); ?></b></p>
			<?php endforeach; ?>
			<p>
				<?php
				/* translators: %d: number of configured individual plugin paths. */
				echo esc_html( sprintf( __( 'Individual plugin paths configured: %d', 'site-internals' ), count( $state['plugin_paths'] ) ) );
				?>
			</p>
		</div>
	</div>
	<form class="wpi-s-check" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php
		self::fields( $state, 'capabilities' );
		wp_nonce_field( 'wpi_check_capabilities', 'wpi_capabilities_nonce', false );
		?>
		<button class="wpi-s-btn" type="submit" <?php disabled( Policy::bypass() ); ?>><?php esc_html_e( 'Check capabilities', 'site-internals' ); ?></button>
		<div>
			<p><b><?php esc_html_e( 'Rule management', 'site-internals' ); ?></b> · <?php echo esc_html( $uibms_wpi_ownership_labels[ $ownership ] ?? $uibms_wpi_ownership_labels[ ServerIntegration::UNAVAILABLE ] ); ?></p>
			<?php if ( $uibms_wpi_checks ) : ?>
				<p role="status"><?php esc_html_e( 'These samples reflect this check only. A host or proxy may block a sample independently of Site Internals. Results expire after five minutes.', 'site-internals' ); ?></p>
			<?php endif; ?>
			<p><?php esc_html_e( 'Tests anonymous HTTPS requests using temporary CSS text, including a file with a .php extension and a dummy backup. No rules or settings change.', 'site-internals' ); ?></p>
		</div>
	</form>
</details>
