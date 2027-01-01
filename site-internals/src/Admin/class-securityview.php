<?php
/**
 * Security view definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
require_once dirname( __DIR__ ) . '/Security/class-policy.php';
require_once dirname( __DIR__ ) . '/Security/class-serverrules.php';
require_once dirname( __DIR__ ) . '/Security/class-clientaddress.php';
require_once dirname( __DIR__ ) . '/Support/class-requestinput.php';
use UIBMS\WPInternals\Security\ClientAddress;
use UIBMS\WPInternals\Security\Policy;
use UIBMS\WPInternals\Security\ServerCapabilities;
use UIBMS\WPInternals\Security\ServerIntegration;
use UIBMS\WPInternals\Security\ServerRules;
use UIBMS\WPInternals\Security\ServerTransaction;
use UIBMS\WPInternals\Support\RequestInput;
use UIBMS\WPInternals\Support\ServerDetection;

/** Single-page, native opt-in security controls. Shared optimizer presentation. */
final class SecurityView {

	/**
	 * Catalogue.
	 *
	 * @return array
	 */
	public static function catalogue(): array {
		return array(
			__( 'Core hardening', 'site-internals' )       => array(
				'file_editor'  => array( __( 'Disable file editor', 'site-internals' ), __( 'Prevent editing plugin and theme files through WordPress administration. Updates remain available.', 'site-internals' ), 'settings' ),
				'xmlrpc'       => array( __( 'Restrict XML-RPC', 'site-internals' ), __( 'Disable native XML-RPC methods, including pingbacks. Remote publishing and integrations may need these methods.', 'site-internals' ), 'lock' ),
				'registration' => array( __( 'Disable public registration', 'site-internals' ), __( 'Disable native WordPress self-registration; third-party registration forms may have separate settings.', 'site-internals' ), 'users' ),
				'debug'        => array( __( 'Prevent public debug output', 'site-internals' ), __( 'Hide PHP error display after Site Internals loads. Earlier startup and server errors require hosting configuration.', 'site-internals' ), 'warning' ),
				'admin_https'  => array( __( 'Enforce admin HTTPS', 'site-internals' ), __( 'Require secure administration and login when this request and both configured site addresses already use HTTPS.', 'site-internals' ), 'lock' ),
			),
			__( 'Login protection', 'site-internals' )     => array(
				'login_url'    => array( __( 'Custom login URL', 'site-internals' ), __( 'Use a verified alternate login route. Anonymous direct login/admin requests return 404; essential AJAX and form endpoints remain available. Review integrations and retain independent recovery access.', 'site-internals' ), 'link' ),
				'rate'         => array( __( 'Login rate limiting', 'site-internals' ), __( 'Limit native interactive login to five failures per client address in a fixed 60-second window. Requires trustworthy server client addresses.', 'site-internals' ), 'clock' ),
				'lockout'      => array( __( 'Temporary login lockout', 'site-internals' ), __( 'Limit native interactive login after ten failures in a fixed 15-minute window. Shared addresses can affect several users. No account lockout.', 'site-internals' ), 'lock' ),
				'login_errors' => array( __( 'Generic login errors', 'site-internals' ), __( 'Return a generic message for native login errors without identifying which credentials failed.', 'site-internals' ), 'shield' ),
			),
			__( 'URL customization', 'site-internals' )    => array(
				'content'  => array( __( 'WordPress content', 'site-internals' ), __( 'Change public URLs for static content files outside the plugin, theme and media directories.', 'site-internals' ), 'folder' ),
				'plugins'  => array( __( 'Plugin files', 'site-internals' ), __( 'Change public URLs for plugin stylesheets, scripts, images and other eligible static files. Executable files and folders are unchanged.', 'site-internals' ), 'folder' ),
				'themes'   => array( __( 'Theme files', 'site-internals' ), __( 'Change public URLs for theme stylesheets, scripts, images and other eligible static files. Executable files and folders are unchanged.', 'site-internals' ), 'folder' ),
				'uploads'  => array( __( 'Media uploads', 'site-internals' ), __( 'Change public URLs for eligible uploaded images, documents and media. Stored content and original files are unchanged.', 'site-internals' ), 'folder' ),
				'includes' => array( __( 'WordPress core files', 'site-internals' ), __( 'Change public URLs for eligible static WordPress library files. Core files and executable routes are unchanged.', 'site-internals' ), 'folder' ),
			),
			__( 'Information exposure', 'site-internals' ) => array(
				'generator'  => array( __( 'Remove generator metadata', 'site-internals' ), __( 'Remove the native WordPress generator tag and feed generator output.', 'site-internals' ), 'info' ),
				'rest_users' => array( __( 'Restrict public REST user enumeration', 'site-internals' ), __( 'Restrict anonymous requests to native REST user listing and detail routes. Authenticated requests and other REST routes are unchanged.', 'site-internals' ), 'users' ),
				'author'     => array( __( 'Restrict author enumeration', 'site-internals' ), __( 'Reject anonymous numeric author query requests. Normal author archive URLs are unchanged.', 'site-internals' ), 'users' ),
				'discovery'  => array( __( 'Remove unnecessary discovery links', 'site-internals' ), __( 'Remove native RSD and Windows Live Writer discovery tags where present.', 'site-internals' ), 'link' ),
			),
			__( 'Files & directories', 'site-internals' )  => array(
				'directory_listing' => array( __( 'Prevent directory listing', 'site-internals' ), __( 'Disable server directory indexes. This must be enforced by the web server.', 'site-internals' ), 'folder' ),
				'upload_execution'  => array( __( 'Prevent PHP execution in uploads', 'site-internals' ), __( 'Have the web server deny executable requests within the upload directory.', 'site-internals' ), 'lock' ),
				'sensitive_files'   => array( __( 'Protect sensitive files', 'site-internals' ), __( 'Have the web server deny public access to configuration, hidden VCS, debug and backup files.', 'site-internals' ), 'shield' ),
			),
			__( 'HTTP security', 'site-internals' )        => array(
				'hsts'     => array( __( 'Strict Transport Security', 'site-internals' ), __( 'Add a five-minute HSTS policy on HTTPS WordPress responses if no policy exists. Browsers retain it until expiry. No preload or subdomain policy.', 'site-internals' ), 'lock' ),
				'frame'    => array( __( 'Frame protection', 'site-internals' ), __( 'Set SAMEORIGIN if no frame header exists. External embedding may stop working.', 'site-internals' ), 'shield' ),
				'nosniff'  => array( __( 'Content-type protection', 'site-internals' ), __( 'Set X-Content-Type-Options: nosniff on supported WordPress responses.', 'site-internals' ), 'shield' ),
				'referrer' => array( __( 'Referrer policy', 'site-internals' ), __( 'Set strict-origin-when-cross-origin if no referrer policy exists.', 'site-internals' ), 'link' ),
			),
		);
	}

	/**
	 * Fields.
	 *
	 * @param array  $state State.
	 * @param string $operation Operation.
	 * @param string $id Id.
	 */
	private static function fields( array $state, string $operation, string $id = '' ): void {
		?><input type="hidden" name="action" value="wpi_security"><input type="hidden" name="wpi_security_action" value="<?php echo esc_attr( $operation ); ?>"><input type="hidden" name="wpi_security_id" value="<?php echo esc_attr( $id ); ?>"><input type="hidden" name="wpi_security_revision" value="<?php echo esc_attr( Policy::revision( $state ) ); ?>">
		<?php
		wp_nonce_field( 'wpi_security', 'wpi_security_nonce', false );
	}
	/**
	 * Handle.
	 */
	public static function handle(): void {
		if ( ! Policy::allowed() ) {
			wp_die( esc_html__( 'Security settings are restricted.', 'site-internals' ), '', array( 'response' => 403 ) );
			return;}
		if ( ! RequestInput::check_post_nonce( 'wpi_security', 'wpi_security_nonce' ) ) {
			return;
		}
		$op       = RequestInput::post( 'wpi_security_action', '' );
		$id       = RequestInput::post( 'wpi_security_id', '' );
		$revision = RequestInput::post( 'wpi_security_revision', '' );
		if ( 'capabilities' === $op && '' === $id && is_string( $revision ) ) {
			if ( ! RequestInput::check_post_nonce( 'wpi_check_capabilities', 'wpi_capabilities_nonce' ) ) {
				return;
			}
			require_once dirname( __DIR__ ) . '/Security/class-servercapabilities.php';
			require_once __DIR__ . '/class-navigation.php';
			$reference = ServerCapabilities::check( $revision );
			Navigation::complete( add_query_arg( 'wpi_srv_check', $reference, self::compatibility_url() ) );
			return;
		}
		$slug    = RequestInput::post( 'wpi_security_slug', '' );
		$enabled = RequestInput::post( 'wpi_security_enabled', '0' );
		$result  = 'invalid';
		if ( is_string( $op ) && is_string( $id ) && is_string( $revision ) && is_string( $slug ) && is_string( $enabled ) ) {
			$result = Policy::mutate( $revision, $op, $id, $enabled, $slug );
		}
		require_once __DIR__ . '/class-navigation.php';
		$item = is_string( $id ) && in_array( $id, Policy::IDS, true ) ? '&wpi_security_item=' . $id : '';
		if ( $item && in_array( $op, array( 'toggle', 'alias_path' ), true ) ) {
			$item .= '&wpi_security_kind=' . $op;
		}
		Navigation::complete( admin_url( 'admin.php?page=wp-internals&wpi_view=security&wpi_security_result=' . $result . $item ) );
	}
	/**
	 * Server message.
	 *
	 * @param string $status Status.
	 * @return string
	 */
	private static function server_message( string $status ): string {
		if ( 'alias_preflight_network' === $status ) {
			return __( 'The proposed URL could not be checked. The path remains inactive.', 'site-internals' );
		}
		if ( 'alias_preflight_claimed' === $status ) {
			return __( 'The proposed URL is already handled or blocked. The path remains inactive.', 'site-internals' );
		}
		$messages = array(
			'host_layout'        => 'iis' === ServerDetection::current() ? __( 'IIS automatic setup is unavailable for this control or layout. Review Server Compatibility for independent observations.', 'site-internals' ) : __( 'This host or WordPress layout does not support automatic root server rules.', 'site-internals' ),
			'host_file'          => __( 'The existing root .htaccess or its directory is not safely writable.', 'site-internals' ),
			'asset_layout'       => __( 'The source uses a non-standard or unsupported directory layout.', 'site-internals' ),
			'path_conflict'      => __( 'Choose a unique, unreserved path that is not already in use.', 'site-internals' ),
			'drift'              => __( 'Site Internals could not identify a single complete rule section. Check its BEGIN and END markers.', 'site-internals' ),
			'probe_preflight'    => __( 'The original static resource or preliminary public request could not be verified. No rule was installed.', 'site-internals' ),
			'rule_write'         => __( 'The host did not permit a safe server-rule replacement. The previous configuration was retained or restored.', 'site-internals' ),
			'control_unverified' => __( 'The public control resource could not be verified after the server change. The previous configuration was restored.', 'site-internals' ),
			'alias_network'      => __( 'The server could not reach the new asset URL. The previous configuration was restored.', 'site-internals' ),
			'alias_not_found'    => __( 'The web server returned 404 for the new path. The previous configuration was restored.', 'site-internals' ),
			'alias_denied'       => __( 'The web server denied the new path. The previous configuration was restored.', 'site-internals' ),
			'alias_unverified'   => __( 'The new URL did not return the same static resource as the original. The previous configuration was restored.', 'site-internals' ),
			'restricted'         => __( 'Automatic server configuration is unavailable.', 'site-internals' ),
		);
		return $messages[ $status ] ?? '';
	}
	/**
	 * Explanation.
	 *
	 * @param string $id Id.
	 * @param array  $state State.
	 * @param bool   $intact Intact.
	 * @return string
	 */
	private static function explanation( string $id, array $state, bool $intact ): string {
		if ( isset( Policy::ALIASES[ $id ] ) || in_array( $id, Policy::HOST, true ) ) {
			$status = ServerRules::status( $id, $state );
			if ( 'available' !== $status ) {
				return self::server_message( $status );
			}
			if ( '' !== ServerCapabilities::route_host() ) {
				return isset( Policy::ALIASES[ $id ] )
					? __( 'Nginx serves the original static file through an internal redirect. Activation checks both URLs.', 'site-internals' )
					: __( 'Guards requests reaching WordPress. Requests handled earlier depend on the server or proxy. A blocked sample may reflect an existing host rule.', 'site-internals' );
			}
			if ( isset( Policy::ALIASES[ $id ] ) ) {
				if ( in_array( $id, $state['managed'], true ) ) {
					return __( 'Original URLs stay available.', 'site-internals' );
				}
				return in_array( $id, $state['alias_path_staged'], true )
					? ( $intact ? __( 'Rule prepared but inactive. Original URLs stay available.', 'site-internals' ) : __( 'Path saved. The next path or server-control change will refresh the rule.', 'site-internals' ) )
					: __( 'No rule prepared yet. Save a path or turn on the switch to prepare it.', 'site-internals' );
			}
			return __( 'Site Internals installs and checks its own reversible server rule on activation. Verification covers a limited synthetic request.', 'site-internals' );
		}
		if ( 'rate' === $id || 'lockout' === $id ) {
			return __( 'Uses a trusted IPv4 address or IPv6 network. XML-RPC, REST application passwords and third-party login forms are outside this control. If the address or database is unavailable, WordPress handles login normally.', 'site-internals' );
		}
		if ( 'login_url' === $id ) {
			return __( 'Configure the slug, verify the route, then enable. Verification confirms reachability only, not a successful login. Retain hosting-panel access for recovery.', 'site-internals' );
		}
		if ( 'admin_https' === $id || 'hsts' === $id ) {
			return __( 'Requires an HTTPS administration request and HTTPS site configuration; confirm certificate and proxy behavior first.', 'site-internals' );
		}
		return '';
	}
	/**
	 * Short subtitle per control group for the redesigned accordion header.
	 *
	 * @param int $index 1-based group index.
	 * @return string
	 */
	private static function group_subtitle( int $index ): string {
		$map = array(
			1 => __( 'Lock down built-in editors, XML-RPC, registration, debug leaks, and admin HTTPS.', 'site-internals' ),
			2 => __( 'Alternate login route, brute-force limits, and credential-safe error messages.', 'site-internals' ),
			3 => __( 'Serve eligible public static assets from custom alias paths. Original URLs remain intact.', 'site-internals' ),
			4 => __( 'Reduce passive version and user-account discovery on public endpoints.', 'site-internals' ),
			5 => __( 'Server rules protecting directories, uploads, and sensitive files.', 'site-internals' ),
			6 => __( 'Standard browser hardening headers applied to WordPress responses.', 'site-internals' ),
		);
		return $map[ $index ] ?? '';
	}

	/**
	 * Enforcement label + tone for the aligned column.
	 *
	 * @param string $id Control ID.
	 * @param array  $state Policy state.
	 * @param bool   $on Configured on.
	 * @param bool   $active Confirmed active.
	 * @param bool   $server Uses server rules.
	 * @return array{0:string,1:string} Label and tone ('live'|'warning'|'muted').
	 */
	private static function enforcement_badge( string $id, array $state, bool $on, bool $active, bool $server ): array {
		if ( $server ) {
			if ( $on && $active ) {
				if ( 'upload_execution' === $id && isset( $state['upload_ini'] ) ) {
					return array( __( 'Verified', 'site-internals' ), 'live' );
				}
				if ( isset( $state['provider'] ) && in_array( $id, Policy::HOST, true ) ) {
					return array( __( 'WordPress guard', 'site-internals' ), 'live' );
				}
				return array( __( 'Verified', 'site-internals' ), 'live' );
			}
			if ( isset( Policy::ALIASES[ $id ] ) ) {
				return array( in_array( $id, $state['alias_path_staged'], true ) ? __( 'Prepared', 'site-internals' ) : __( 'Not prepared', 'site-internals' ), 'muted' );
			}
			if ( 'upload_execution' === $id && ! $on ) {
				return array( __( 'Recommended', 'site-internals' ), 'warning' );
			}
			return array( $on ? __( 'Review', 'site-internals' ) : __( 'Inactive', 'site-internals' ), $on ? 'warning' : 'muted' );
		}
		if ( 'login_url' === $id ) {
			return array( $on ? __( 'Active', 'site-internals' ) : __( 'Pending proof', 'site-internals' ), $on ? 'live' : 'muted' );
		}
		if ( 'rate' === $id || 'lockout' === $id ) {
			$mode = $state['client']['mode'] ?? 'none';
			if ( $on && ! $active ) {
				return array( __( 'Enforcement unavailable', 'site-internals' ), 'warning' );
			}
			if ( 'cloudflare' === $mode ) {
				return array( __( 'Cloudflare', 'site-internals' ), $on ? 'live' : 'muted' );
			}
			if ( 'direct' === $mode ) {
				return array( __( 'Direct IP', 'site-internals' ), $on ? 'live' : 'muted' );
			}
			return array( __( 'Needs IP mode', 'site-internals' ), 'warning' );
		}
		if ( in_array( $id, array( 'hsts', 'frame', 'nosniff', 'referrer' ), true ) ) {
			return array( __( 'Header', 'site-internals' ), 'muted' );
		}
		return array( __( 'Runtime hook', 'site-internals' ), 'muted' );
	}

	/** Keep the diagnostic available when Infrastructure is disabled. */
	private static function compatibility_url(): string {
		$view = ModuleAccess::allows( 'view', 'web_server' ) ? 'web_server' : 'security';
		return admin_url( 'admin.php?page=wp-internals&wpi_view=' . $view . '&wpi_tab=compatibility' );
	}

	/** Read only the current administrator's short-lived, validated observations.
	 *
	 * @param array $state Confirmed security configuration.
	 */
	private static function recent_checks( array $state ): array {
		if ( ! Policy::allowed() || Policy::bypass() ) {
			return array();
		}
		$data = get_transient( 'uibms_wpi_srv_' . get_current_user_id() );
		return is_array( $data ) && is_string( $data['id'] ?? null ) ? ServerCapabilities::report( $data['id'], $state ) : array();
	}

	/** Render the separate server diagnostic without initiating any probes. */
	public static function compatibility(): void {
		if ( ! ModuleAccess::allows( 'view', 'security' ) || ! Policy::allowed() ) {
			return;
		}
		require_once dirname( __DIR__ ) . '/Security/class-servertransaction.php';
		require_once dirname( __DIR__ ) . '/Support/class-serverdetection.php';
		$state           = Policy::confirmed();
		$valid           = Policy::valid( $state );
		$ownership       = ServerTransaction::integration( $state )->ownership( $state );
		$intact          = ! Policy::has_server_block( $state ) || ServerIntegration::MATCHED === $ownership;
		$server_statuses = array();
		foreach ( ServerRules::ids() as $server_id ) {
			$server_statuses[ $server_id ] = ServerRules::status( $server_id, $state );
		}
		?>
		<section id="wpi-security" class="wpi-opt-workspace wpi-compatibility">
			<header class="wpi-s-header">
				<div class="wpi-s-title-row"><h2><?php esc_html_e( 'Server Compatibility', 'site-internals' ); ?></h2></div>
				<div class="wpi-s-header-actions">
					<?php if ( ModuleAccess::allows( 'view', 'web_server' ) ) : ?>
						<a class="wpi-s-btn" href="<?php echo esc_url( admin_url( 'admin.php?page=wp-internals&wpi_view=web_server' ) ); ?>"><?php esc_html_e( 'Web Server', 'site-internals' ); ?></a>
					<?php endif; ?>
					<a class="wpi-s-btn" href="<?php echo esc_url( admin_url( 'admin.php?page=wp-internals&wpi_view=security' ) ); ?>"><?php esc_html_e( 'WordPress Security', 'site-internals' ); ?></a>
				</div>
			</header>
			<?php require __DIR__ . '/security-capabilities.php'; ?>
		</section>
		<?php
	}

	/**
	 * Render.
	 *
	 * @param callable $icon Icon.
	 */
	public static function render( callable $icon ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- Retain the existing public render callback signature for backwards compatibility.
		require_once dirname( __DIR__ ) . '/Security/class-servertransaction.php';
		$allowed        = Policy::allowed();
		$state          = $allowed ? Policy::confirmed() : Policy::blank();
		$valid          = $allowed && Policy::valid( $state );
		$ownership      = $allowed ? ServerTransaction::integration( $state )->ownership( $state ) : ServerIntegration::UNAVAILABLE;
		$intact         = $allowed && ( ! Policy::has_server_block( $state ) || ServerIntegration::MATCHED === $ownership );
		$configured     = count( $state['rules'] );
		$total_controls = count( Policy::IDS );
		$enabled        = 0;
		foreach ( array_keys( $state['rules'] ) as $id ) {
			if ( Policy::effective( $state, $id ) && ( ! in_array( $id, ServerRules::ids(), true ) || $intact ) ) {
				++$enabled;
			}
		}
		$server_on = 0;
		foreach ( Policy::HOST as $hid ) {
			if ( isset( $state['rules'][ $hid ] ) && Policy::effective( $state, $hid ) && $intact ) {
				++$server_on;
			}
		}
		$paths_on = 0;
		foreach ( array_keys( Policy::ALIASES ) as $aid ) {
			if ( isset( $state['rules'][ $aid ] ) && Policy::effective( $state, $aid ) && $intact ) {
				++$paths_on;
			}
		}
		$client_mode               = $state['client']['mode'] ?? 'none';
		$client_expiry             = 'cloudflare' === $client_mode ? (int) $state['client']['expires'] : 0;
		$cloudflare_expired        = $client_expiry > 0 && ! ClientAddress::ready( $state['client'] );
		$client_label              = 'direct' === $client_mode ? __( 'Direct', 'site-internals' ) : ( 'cloudflare' === $client_mode ? __( 'Cloudflare', 'site-internals' ) : __( 'Not set', 'site-internals' ) );
		$result                    = RequestInput::get( 'wpi_security_result', '' );
		$item_result               = RequestInput::get( 'wpi_security_item', '' );
		$item_kind                 = RequestInput::get( 'wpi_security_kind', '' );
		$messages                  = array(
			'saved'                 => __( 'Settings saved.', 'site-internals' ),
			'stale'                 => __( 'Settings changed in another request. Review before retrying.', 'site-internals' ),
			'review'                => __( 'Nothing was applied. Complete the required configuration or recovery review first.', 'site-internals' ),
			'busy'                  => __( 'Another operation is in progress or the database lock is unavailable. No settings were changed.', 'site-internals' ),
			'invalid'               => __( 'Nothing was applied. Review the selected settings.', 'site-internals' ),
			'unconfirmed'           => __( 'The saved configuration could not be confirmed. Reload before retrying.', 'site-internals' ),
			'restricted'            => __( 'The host does not permit the required operation or the preliminary check failed. The rule was not enabled.', 'site-internals' ),
			'drift'                 => __( 'Site Internals could not identify a single complete rule section. Check its BEGIN and END markers; other server rules were left untouched.', 'site-internals' ),
			'verification_failed'   => __( 'Verification failed. The previous configuration was retained or restored.', 'site-internals' ),
			'upload_network'        => __( 'The uploads check received no usable HTTP response. Check whether this server can reach its own HTTPS address. Protection remains off.', 'site-internals' ),
			'upload_probe'          => __( 'The temporary uploads test file could not be created or did not remain intact. Check upload permissions and host file restrictions. Protection remains off.', 'site-internals' ),
			'nginx_upload_served'   => __( 'Nginx returned the uploads sample. Site Internals could not block this request through WordPress. Uploads protection remains off.', 'site-internals' ),
			'nginx_backup_served'   => __( 'The server did not confirm that private permissions block the backup sample. Sensitive file protection remains off.', 'site-internals' ),
			'sensitive_permissions' => __( 'The filesystem did not allow a safe permission change. The previous settings were retained.', 'site-internals' ),
			'upload_served'         => __( 'The server returned the harmless uploads sample. Protection remains off.', 'site-internals' ),
			'upload_check_error'    => __( 'The uploads check stopped unexpectedly. The previous configuration was retained or restored. Protection remains off.', 'site-internals' ),
			'recovery'              => __( 'Automatic recovery could not be confirmed. Review the managed server-rule block before retrying.', 'site-internals' ),
		);
		$messages['login_storage'] = __( 'The database could not prepare login-limit storage. The setting was not enabled.', 'site-internals' );
		if ( 'upload_execution' === $item_result && is_string( $result ) && preg_match( '/\Aupload_http_([1-5][0-9]{2})\z/', $result, $status ) ) {
			$messages[ $result ] = sprintf(
				/* translators: %d: HTTP status returned by the uploads test. */
				__( 'The uploads check received HTTP %d instead of 403 or 404. Check redirects, caching and server rules with your host. Protection remains off.', 'site-internals' ),
				(int) $status[1]
			);
		}
		foreach ( array( 'host_layout', 'host_file', 'asset_layout', 'path_conflict', 'probe_preflight', 'rule_write', 'control_unverified', 'alias_network', 'alias_not_found', 'alias_denied', 'alias_unverified', 'alias_preflight_network', 'alias_preflight_claimed' ) as $code ) {
			$messages[ $code ] = self::server_message( $code );
		}
		?>
		<section id="wpi-security" class="wpi-opt-workspace" data-wpi-security data-security-result="<?php echo esc_attr( is_string( $result ) && isset( $messages[ $result ] ) ? $result : '' ); ?>" data-security-result-item="<?php echo esc_attr( in_array( $item_result, Policy::IDS, true ) ? $item_result : '' ); ?>">
			<header class="wpi-s-header">
				<div>
					<div class="wpi-s-title-row">
						<h2><?php esc_html_e( 'WordPress Security', 'site-internals' ); ?></h2>
						<span class="wpi-s-title-meta">
							<?php
							/* translators: 1: total controls, 2: enabled controls. */
							echo esc_html( sprintf( __( '%1$d controls · %2$d enabled · Auto-save on', 'site-internals' ), $total_controls, $enabled ) );
							?>
						</span>
					</div>
					<p class="wpi-s-subtitle"><?php esc_html_e( 'Opt-in native hardening controls and reversible server rules. Changes save automatically.', 'site-internals' ); ?></p>
				</div>
				<?php if ( $allowed ) : ?>
				<div class="wpi-s-header-actions">
					<button type="button" class="wpi-s-btn" data-wpi-s-toggle-all data-label-expand="<?php esc_attr_e( 'Expand all', 'site-internals' ); ?>" data-label-collapse="<?php esc_attr_e( 'Collapse all', 'site-internals' ); ?>"><?php esc_html_e( 'Expand all', 'site-internals' ); ?></button>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><?php self::fields( $state, 'restore' ); ?><button type="submit" class="wpi-s-btn"><?php esc_html_e( 'Restore defaults', 'site-internals' ); ?></button></form>
				</div>
				<?php endif; ?>
			</header>
			<?php if ( ! $allowed ) : ?>
				<p class="wpi-s-card" style="padding:1rem;"><?php esc_html_e( 'These controls require a permitted administrator on a single-site installation.', 'site-internals' ); ?></p>
				<?php
				return;
			endif;
			require_once dirname( __DIR__ ) . '/Support/class-serverdetection.php';
			?>
			<?php if ( is_string( $result ) && isset( $messages[ $result ] ) && ! in_array( $item_result, Policy::IDS, true ) ) : ?>
				<div class="wpi-s-notice" role="status" <?php echo ( 'saved' === $result ) ? 'data-wpi-success' : ''; ?>><p><?php echo esc_html( $messages[ $result ] ); ?></p></div>
			<?php endif; ?>
			<?php if ( Policy::bypass() || ( $configured && ! $valid ) ) : ?>
				<p class="wpi-s-notice"><?php esc_html_e( 'WordPress security runtime is bypassed or site identity changed. Managed server rules may remain in effect. Restore defaults or review recovery.', 'site-internals' ); ?></p>
			<?php endif; ?>
			<?php if ( Policy::has_server_block( $state ) && ! $intact ) : ?>
				<p class="wpi-s-notice"><?php esc_html_e( 'The managed rules do not match the saved settings. The next path or server-control change will refresh the Site Internals section; other sections remain unchanged.', 'site-internals' ); ?></p>
			<?php endif; ?>

			<div class="wpi-s-kpis" role="region" aria-label="<?php esc_attr_e( 'Security summary', 'site-internals' ); ?>">
				<div class="wpi-s-kpi">
					<div class="wpi-s-kpi-label"><?php esc_html_e( 'Controls', 'site-internals' ); ?></div>
					<div class="wpi-s-kpi-val"><?php echo esc_html( (string) $total_controls ); ?></div>
				</div>
				<div class="wpi-s-kpi">
					<div class="wpi-s-kpi-label"><?php esc_html_e( 'Enabled', 'site-internals' ); ?></div>
					<div class="wpi-s-kpi-val" data-tone="success"><?php echo esc_html( (string) $enabled ); ?></div>
				</div>
				<div class="wpi-s-kpi">
					<div class="wpi-s-kpi-label"><?php esc_html_e( 'Disabled', 'site-internals' ); ?></div>
					<div class="wpi-s-kpi-val" data-tone="muted"><?php echo esc_html( (string) max( 0, $total_controls - $enabled ) ); ?></div>
				</div>
				<div class="wpi-s-kpi">
					<div class="wpi-s-kpi-label"><?php esc_html_e( 'Server Rules', 'site-internals' ); ?></div>
					<div class="wpi-s-kpi-val"><?php echo esc_html( (string) $server_on ); ?><small>/<?php echo esc_html( (string) count( Policy::HOST ) ); ?></small></div>
				</div>
				<div class="wpi-s-kpi">
					<div class="wpi-s-kpi-label"><?php esc_html_e( 'Custom Paths', 'site-internals' ); ?></div>
					<div class="wpi-s-kpi-val"><?php echo esc_html( (string) $paths_on ); ?><small>/<?php echo esc_html( (string) count( Policy::ALIASES ) ); ?></small></div>
				</div>
				<div class="wpi-s-kpi">
					<div class="wpi-s-kpi-label"><?php esc_html_e( 'Client IP Mode', 'site-internals' ); ?></div>
					<div class="wpi-s-kpi-val wpi-s-kpi-val-text"><?php echo esc_html( $client_label ); ?></div>
				</div>
			</div>

			<?php
			$server_statuses = array();
			foreach ( ServerRules::ids() as $server_id ) {
				$server_statuses[ $server_id ] = ServerRules::status( $server_id, $state );
			}
			require_once dirname( __DIR__ ) . '/Security/class-servercapabilities.php';
			$uibms_wpi_checks = self::recent_checks( $state );
			$sample_labels    = array(
				'blocked' => __( 'Last check · Sample blocked', 'site-internals' ),
				'listed'  => __( 'Last check · Directory listing visible', 'site-internals' ),
				'served'  => __( 'Last check · Test file accessible', 'site-internals' ),
				'cleanup' => __( 'Last check · Cleanup incomplete', 'site-internals' ),
				'unknown' => __( 'Last check · Inconclusive', 'site-internals' ),
			);
			?>
			<div class="wpi-s-card wpi-s-toolbar">
				<div class="wpi-s-toolbar-left">
					<input type="search" class="wpi-s-input wpi-s-search" placeholder="<?php esc_attr_e( 'Filter security controls…', 'site-internals' ); ?>" aria-label="<?php esc_attr_e( 'Filter security controls', 'site-internals' ); ?>" data-wpi-s-search>
					<div class="wpi-s-seg" role="group" aria-label="<?php esc_attr_e( 'Filter controls', 'site-internals' ); ?>">
						<button type="button" data-wpi-s-filter="all" aria-pressed="true"><?php esc_html_e( 'All', 'site-internals' ); ?></button>
						<button type="button" data-wpi-s-filter="on" aria-pressed="false"><?php esc_html_e( 'Enabled', 'site-internals' ); ?></button>
						<button type="button" data-wpi-s-filter="off" aria-pressed="false"><?php esc_html_e( 'Off', 'site-internals' ); ?></button>
						<button type="button" data-wpi-s-filter="runtime" aria-pressed="false"><?php esc_html_e( 'WordPress', 'site-internals' ); ?></button>
						<button type="button" data-wpi-s-filter="server" aria-pressed="false"><?php esc_html_e( 'Server rules', 'site-internals' ); ?></button>
					</div>
				</div>
				<p data-security-save-status role="status" aria-live="polite" class="wpi-s-save-status"><?php esc_html_e( 'Automatic saving requires JavaScript.', 'site-internals' ); ?></p>
			</div>

			<div class="wpi-s-grid wpi-s-cols-head" aria-hidden="true">
				<span class="wpi-s-col-label"><?php esc_html_e( 'Control group / setting', 'site-internals' ); ?></span>
				<span class="wpi-s-col-label"><?php esc_html_e( 'Scope', 'site-internals' ); ?></span>
				<span class="wpi-s-col-label"><?php esc_html_e( 'Enforcement', 'site-internals' ); ?></span>
				<span class="wpi-s-col-label"><?php esc_html_e( 'Status', 'site-internals' ); ?></span>
			</div>

			<div class="wpi-s-groups">
			<?php
			$index = 0;
			foreach ( self::catalogue() as $heading => $items ) :
				++$index;
				$group_total = count( $items );
				$group_on    = 0;
				foreach ( $items as $gid => $gitem ) {
					if ( isset( $state['rules'][ $gid ] ) ) {
						++$group_on;
					}
				}
				$group_pct    = $group_total > 0 ? (int) round( ( $group_on / $group_total ) * 100 ) : 0;
				$group_all_on = $group_on === $group_total;
				$group_open   = in_array( $item_result, array_keys( $items ), true );
				?>
				<details id="wpi-security-group-<?php echo esc_attr( (string) $index ); ?>" class="wpi-opt-group wpi-security-group" <?php echo ( $group_open ) ? 'open' : ''; ?>>
					<summary class="wpi-s-group-head">
						<span class="wpi-s-group-main">
							<span class="wpi-s-caret" aria-hidden="true">▸</span>
							<span class="wpi-s-group-copy">
								<span class="wpi-s-group-title">
									<strong><?php echo esc_html( $heading ); ?></strong>
									<span class="wpi-s-badge" data-tone="<?php echo $group_all_on ? 'success' : 'muted'; ?>">
										<?php
										/* translators: 1: enabled controls in group, 2: total controls in group. */
										echo esc_html( sprintf( __( '%1$d / %2$d on', 'site-internals' ), $group_on, $group_total ) );
										?>
									</span>
								</span>
								<span class="wpi-s-group-desc"><?php echo esc_html( self::group_subtitle( $index ) ); ?></span>
							</span>
						</span>
						<span class="wpi-s-group-progress" aria-hidden="true">
							<span class="wpi-s-meter"><span style="width:<?php echo esc_attr( (string) $group_pct ); ?>%;"></span></span>
							<span class="wpi-s-pct"><?php echo esc_html( $group_pct . '%' ); ?></span>
						</span>
					</summary>
					<div class="wpi-s-group-body">
					<?php
					foreach ( $items as $id => $item ) :
						$on                                 = isset( $state['rules'][ $id ] );
						$server                             = in_array( $id, ServerRules::ids(), true );
						$active                             = Policy::effective( $state, $id ) && ( ! $server || $intact );
						$available                          = $on || Policy::available( $id, $state );
						$row_message                        = $item_result === $id && is_string( $result ) && isset( $messages[ $result ] ) ? $messages[ $result ] : '';
						$server_status                      = $server_statuses[ $id ] ?? '';
						list($enforce_label, $enforce_tone) = self::enforcement_badge( $id, $state, $on, $active, $server );
						$sample                             = $uibms_wpi_checks && in_array( $id, Policy::HOST, true ) ? ( $uibms_wpi_checks[ $id ] ?? 'unknown' ) : '';
						if ( 'sensitive_files' === $id && isset( $state['sensitive_modes'] ) ) {
							$enforce_label = $active ? __( 'File permissions', 'site-internals' ) : __( 'Review', 'site-internals' );
							$enforce_tone  = $active ? 'live' : 'warning';
							if ( '' === $row_message ) {
								$row_message = __( 'Checks eligible files in the WordPress root and wp-content hourly. New files can be public until the next check.', 'site-internals' );
							}
						}
						if ( 'upload_execution' === $id && isset( $state['upload_ini']['due'] ) ) {
							$enforce_label = __( 'Verification pending', 'site-internals' );
							$enforce_tone  = 'warning';
							$row_message   = __( 'PHP caches directory settings. Site Internals will automatically verify protection after the cache expires.', 'site-internals' );
						}
						if ( in_array( $sample, array( 'served', 'listed', 'cleanup' ), true ) ) {
							$enforce_label = 'cleanup' === $sample ? __( 'Cleanup incomplete', 'site-internals' ) : __( 'Sample accessible', 'site-internals' );
							$enforce_tone  = 'warning';
						} elseif ( 'blocked' === $sample && ! $on ) {
							$enforce_label = __( 'Sample blocked', 'site-internals' );
							$enforce_tone  = 'muted';
						}
						$scope_slug   = $server ? 'server' : 'runtime';
						$scope_label  = $server ? __( 'Server rule', 'site-internals' ) : __( 'WordPress', 'site-internals' );
						$explain_text = ( ! $available || $server || in_array( $id, array( 'login_url', 'rate', 'lockout' ), true ) || ( $on && ! $active ) )
							? trim( ( $on && ! $active ? __( 'Configured; enforcement not confirmed. ', 'site-internals' ) : '' ) . self::explanation( $id, $state, $intact ) . ( $on && $active && $server ? ' ' . __( 'Last activation verified the managed rule.', 'site-internals' ) : '' ) )
							: '';
						?>
						<div class="wpi-s-item" data-wpi-s-item data-s-name="<?php echo esc_attr( strtolower( $item[0] ) ); ?>" data-s-desc="<?php echo esc_attr( strtolower( $item[1] ) ); ?>" data-s-on="<?php echo $on ? '1' : '0'; ?>" data-s-scope="<?php echo esc_attr( $scope_slug ); ?>">
							<form class="wpi-s-grid wpi-s-row" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-security-toggle>
								<?php self::fields( $state, 'toggle', $id ); ?>
								<div class="wpi-s-row-copy">
									<label class="wpi-s-name" for="wpi-security-<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $item[0] ); ?></label>
									<p id="wpi-security-help-<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $item[1] ); ?></p>
									<?php if ( is_string( $sample ) && isset( $sample_labels[ $sample ] ) ) : ?>
										<p class="wpi-s-note"><strong><?php echo esc_html( $sample_labels[ $sample ] ); ?></strong></p>
									<?php endif; ?>
									<?php if ( '' !== $explain_text ) : ?>
										<p class="wpi-s-note"><?php echo esc_html( $explain_text ); ?></p>
									<?php endif; ?>
									<?php if ( '' !== $row_message && 'saved' !== $result ) : ?>
										<p class="wpi-s-note" role="status" style="color:var(--wpi-s-danger);"><?php echo esc_html( $row_message ); ?></p>
									<?php endif; ?>
								</div>
								<div class="wpi-s-scope"><?php echo esc_html( $scope_label ); ?></div>
								<div>
									<?php if ( 'warning' === $enforce_tone ) : ?>
										<span class="wpi-s-badge" data-tone="warning"><?php echo esc_html( $enforce_label ); ?></span>
									<?php else : ?>
										<?php
										echo '<span class="wpi-s-enforce" data-live="';
										echo 'live' === $enforce_tone ? '1' : '0';
										echo '">';
										if ( 'live' === $enforce_tone ) :
											echo '<span class="wpi-s-dot" aria-hidden="true"></span>';
endif;
										echo esc_html( $enforce_label );
										echo "</span>\n";
										?>
									<?php endif; ?>
								</div>
								<div class="wpi-s-switch-cell">
									<label class="wpi-opt-toggle">
						<?php
						echo "\t\t\t\t<input role=\"switch\" type=\"checkbox\" id=\"wpi-security-";
						echo esc_attr( $id );
						echo '" name="wpi_security_enabled" value="1" aria-describedby="wpi-security-help-';
						echo esc_attr( $id );
						echo '" ';
						checked( $on );
						echo ' ';
						disabled( ! $available );
						echo ' data-security-confirmed="';
						echo esc_attr( $on ? '1' : '0' );
						echo '" ';
						if ( $server ) :
							echo 'data-security-availability="';
							echo esc_attr( $server_status );
							echo '"';
endif;
						echo ">\n";
						?>
										<span class="wpi-opt-switch" aria-hidden="true"></span>
										<span class="wpi-opt-toggle-off"><?php esc_html_e( 'Off', 'site-internals' ); ?></span>
										<span class="wpi-opt-toggle-on"><?php esc_html_e( 'On', 'site-internals' ); ?></span>
									</label>
						<?php
						echo "\t\t\t<span data-security-switch-status class=\"wpi-opt-switch-status\" role=\"status\" aria-live=\"polite\" ";
						if ( '' !== $row_message ) :
							echo 'data-tone="';
							echo esc_attr( 'saved' === $result ? ( $on ? 'active' : 'configuration' ) : 'notSaved' );
							echo '"';
endif;
						echo ' ';
						echo ( '' !== $row_message && 'saved' === $result ) ? 'data-wpi-security-success' : '';
						echo '>';
						if ( '' !== $row_message ) {
										echo esc_html( 'saved' !== $result ? __( 'Not saved', 'site-internals' ) : ( 'alias_path' === $item_kind ? __( 'Path saved', 'site-internals' ) : ( $on ? __( 'Active', 'site-internals' ) : __( 'Disabled', 'site-internals' ) ) ) ); }
						echo "</span>\n\t\t\t\t\t\t\t\t\t";
						if ( $available ) :
							echo '<noscript><button type="submit" class="wpi-s-btn">';
							esc_html_e( 'Apply', 'site-internals' );
							echo '</button></noscript>';
endif;
						?>
								</div>
							</form>

							<?php if ( 'login_url' === $id ) : ?>
								<form method="post" class="wpi-s-sub" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-security-slug>
									<?php self::fields( $state, 'slug' ); ?>
									<label for="wpi-security-slug"><?php esc_html_e( 'Custom slug', 'site-internals' ); ?></label>
									<span class="wpi-s-slash-group">
										<span class="wpi-s-slash">/</span>
										<input id="wpi-security-slug" class="wpi-s-input wpi-s-mono" name="wpi_security_slug" type="text" value="<?php echo esc_attr( $state['slug'] ); ?>" maxlength="63" pattern="[a-z][a-z0-9-]{2,62}" <?php disabled( $on || Policy::bypass() ); ?>>
										<span class="wpi-s-slash">/</span>
									</span>
									<?php if ( ! $on && ! Policy::bypass() ) : ?>
										<noscript><button type="submit" class="wpi-s-btn"><?php esc_html_e( 'Save', 'site-internals' ); ?></button></noscript>
										<a class="wpi-s-btn wpi-s-btn-accent" data-wpi-native target="_blank" rel="noopener noreferrer" href="<?php echo esc_url( add_query_arg( 'wpi_login_probe', wp_create_nonce( 'wpi_login_probe_' . $state['slug'] ), home_url( '/' . $state['slug'] . '/' ) ) ); ?>"><?php esc_html_e( 'Verify login route', 'site-internals' ); ?></a>
										<span class="wpi-s-sub-hint"><?php esc_html_e( 'Verify reachability first, then refresh to enable.', 'site-internals' ); ?></span>
									<?php endif; ?>
								</form>
							<?php endif; ?>

							<?php if ( isset( Policy::ALIASES[ $id ] ) ) : ?>
								<form method="post" class="wpi-s-sub" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-security-slug>
									<?php self::fields( $state, 'alias_path', $id ); ?>
									<code id="wpi-security-original-<?php echo esc_attr( $id ); ?>" class="wpi-s-mono" data-security-original-path="<?php echo esc_attr( '/' . Policy::source( $id ) . '/' ); ?>"><?php echo esc_html( '/' . Policy::source( $id ) . '/' ); ?></code>
									<span class="wpi-s-slash" aria-hidden="true">→</span>
									<span class="wpi-s-slash-group">
										<span class="wpi-s-slash">/</span>
										<input id="wpi-security-path-<?php echo esc_attr( $id ); ?>" class="wpi-s-input wpi-s-mono" name="wpi_security_slug" type="text" value="<?php echo esc_attr( $state['paths'][ $id ] ); ?>" maxlength="63" pattern="[a-z][a-z0-9-]{2,62}" aria-label="<?php esc_attr_e( 'Custom public path', 'site-internals' ); ?>" required data-security-path <?php disabled( $on || Policy::bypass() ); ?>>
										<span class="wpi-s-slash">/</span>
									</span>
									<button type="submit" class="wpi-s-btn" <?php disabled( $on || Policy::bypass() ); ?>><?php esc_html_e( 'Save', 'site-internals' ); ?></button>
									<span class="wpi-s-sub-hint"><?php echo esc_html( $on ? __( 'Turn off the switch to edit this path.', 'site-internals' ) : __( 'Original URLs stay active.', 'site-internals' ) ); ?></span>
								</form>
							<?php endif; ?>

							<?php if ( 'lockout' === $id ) : ?>
								<form method="post" class="wpi-s-sub" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
									<?php self::fields( $state, 'client' ); ?>
									<label for="wpi-security-client"><?php esc_html_e( 'Client address source', 'site-internals' ); ?></label>
									<select id="wpi-security-client" class="wpi-s-select" name="wpi_security_slug" <?php disabled( Policy::bypass() ); ?>>
										<option value="none" <?php selected( $state['client']['mode'], 'none' ); ?>><?php esc_html_e( 'Not configured', 'site-internals' ); ?></option>
										<option value="direct" <?php selected( $state['client']['mode'], 'direct' ); ?>><?php esc_html_e( 'Direct / securely normalized (I confirm)', 'site-internals' ); ?></option>
										<option value="cloudflare" <?php selected( $state['client']['mode'], 'cloudflare' ); ?>><?php esc_html_e( 'Cloudflare (verify edge addresses)', 'site-internals' ); ?></option>
									</select>
									<button type="submit" class="wpi-s-btn" <?php disabled( Policy::bypass() ); ?>><?php esc_html_e( 'Apply / refresh', 'site-internals' ); ?></button>
									<span class="wpi-s-sub-hint"><?php esc_html_e( 'Changing source pauses both login limits until re-enabled.', 'site-internals' ); ?></span>
									<?php if ( $cloudflare_expired ) : ?>
										<span class="wpi-s-sub-hint" role="status"><?php esc_html_e( 'Cloudflare address verification expired. Refresh the address ranges to restore configured login limits.', 'site-internals' ); ?></span>
									<?php elseif ( $client_expiry > 0 ) : ?>
										<span class="wpi-s-sub-hint">
											<?php
											/* translators: %s: date and time when the verified Cloudflare ranges expire. */
											echo esc_html( sprintf( __( 'Refresh Cloudflare address ranges before %s to keep login limits active.', 'site-internals' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $client_expiry ) ) );
											?>
										</span>
									<?php endif; ?>
								</form>
							<?php endif; ?>
						</div>
						<?php endforeach; ?>
					</div>
				</details>
						<?php endforeach; ?>
			<p class="wpi-s-card wpi-s-empty" data-wpi-s-empty hidden><?php esc_html_e( 'No security controls match your filters.', 'site-internals' ); ?></p>
			</div>

			<details class="wpi-s-card wpi-s-guide">
				<summary>
					<span style="display:inline-flex;align-items:center;gap:.5rem;"><span class="wpi-s-caret" aria-hidden="true">▸</span> <?php esc_html_e( 'Compatibility and emergency recovery', 'site-internals' ); ?></span>
					<span style="font-weight:400;"><?php echo esc_html( ServerDetection::label() ); ?></span>
				</summary>
				<div class="wpi-s-guide-grid">
					<div>
						<strong><?php esc_html_e( 'Safe rollback', 'site-internals' ); ?></strong>
						<p><?php esc_html_e( 'Use Restore defaults to turn off all controls and remove the managed .htaccess marker block. Deactivating the plugin in WordPress also removes its managed rules.', 'site-internals' ); ?></p>
					</div>
					<div>
						<strong><?php esc_html_e( 'Hosting requirements', 'site-internals' ); ?></strong>
						<p><?php esc_html_e( 'On Nginx, Site Internals verifies WordPress routing and internal asset delivery without editing server files. Turning off a control leaves independent host protections in place.', 'site-internals' ); ?></p>
					</div>
					<div>
						<strong><?php esc_html_e( 'Emergency bypass', 'site-internals' ); ?></strong>
						<p><?php esc_html_e( 'Define UIBMS_WPI_SECURITY_BYPASS to pause all runtime rules immediately. Full Site Report exports configuration state only — never login slugs, aliases, or visitor IPs.', 'site-internals' ); ?></p>
					</div>
				</div>
			</details>

			<p class="wpi-s-foot-links">
				<a href="<?php echo esc_url( self::compatibility_url() ); ?>"><?php esc_html_e( 'Server Compatibility', 'site-internals' ); ?></a>
				<span aria-hidden="true">·</span>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=wp-internals&wpi_view=core&wpi_category=core.audit_security' ) ); ?>"><?php esc_html_e( 'Security configuration diagnostics', 'site-internals' ); ?></a>
				<span aria-hidden="true">·</span>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=wp-internals&wpi_view=core&wpi_category=core.audit_vulnerabilities' ) ); ?>"><?php esc_html_e( 'Known vulnerabilities', 'site-internals' ); ?></a>
				<span aria-hidden="true">·</span>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=wp-internals&wpi_view=core&wpi_category=core.audit_integrity' ) ); ?>"><?php esc_html_e( 'Core integrity', 'site-internals' ); ?></a>
				<span aria-hidden="true">·</span>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=wp-internals&wpi_view=report' ) ); ?>"><?php esc_html_e( 'Full Site Report', 'site-internals' ); ?></a>
			</p>
		</section>
						<?php
	}
}

