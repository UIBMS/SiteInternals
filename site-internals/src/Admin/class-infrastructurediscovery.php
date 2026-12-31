<?php
/**
 * Site-local availability observations for dashboard presentation only.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

use UIBMS\WPInternals\Diagnostics\Infrastructure as Collector;
use UIBMS\WPInternals\Support\ServerDetection;
use UIBMS\WPInternals\Modules\State;

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/class-moduleaccess.php';
require_once dirname( __DIR__ ) . '/Support/class-serverdetection.php';
require_once dirname( __DIR__ ) . '/Diagnostics/class-infrastructure.php';

/** Never use these observations to authorize actions or infer security policy. */
final class InfrastructureDiscovery {
	const SNAPSHOT = 'uibms_infra_capabilities';
	const PENDING  = 'uibms_infra_scan_pending';
	const SCHEMA   = 1;

	/** Invalidate across host, PHP, module or site changes without saving addresses. */
	private static function context(): string {
		$environment = array(
			self::SCHEMA,
			get_current_blog_id(),
			PHP_OS_FAMILY,
			PHP_VERSION,
			PHP_SAPI,
			ServerDetection::current(),
			get_option( 'home' ),
			ABSPATH,
			defined( 'UIBMS_WPI_VERSION' ) ? UIBMS_WPI_VERSION : '',
			$GLOBALS['wp_version'] ?? '',
			implode( ',', State::availability() ),
			State::record()['revision'] ?? 0,
			function_exists( 'ini_get' ) ? ini_get( 'open_basedir' ) : '',
		);
		return hash( 'sha256', implode( '|', $environment ) );
	}

	/** Expired observations never suppress a measurement. */
	public static function profile(): array {
		if ( ! function_exists( 'get_option' ) || ! ModuleAccess::allows( 'view', 'infrastructure' ) || ! Collector::permitted() ) {
			return array();
		}
		$row = get_option( self::SNAPSHOT, array() );
		if ( ! is_array( $row ) || self::SCHEMA !== ( $row['schema'] ?? null ) || ! is_array( $row['states'] ?? null ) || ! is_int( $row['time'] ?? null ) || $row['time'] > time() || $row['time'] < time() - DAY_IN_SECONDS || ( $row['context'] ?? '' ) !== self::context() ) {
			return array();
		}
		return $row['states'];
	}

	/** A false or zero measurement is still a measurement. */
	private static function observe(): array {
		require_once __DIR__ . '/class-webserver.php';
		$s = Collector::discovery();
		$observed = array(
			'cpu'                 => isset( $s['cpu']['percent'] ) || isset( $s['cg_cpu']['percent'] ),
			'memory'              => isset( $s['memory'] ) || isset( $s['cg_memory']['percent'] ),
			'swap'                => isset( $s['swap'] ),
			'load-average'        => isset( $s['load'] ),
			'filesystem-capacity' => isset( $s['disk'] ),
			'account-inodes'      => false,
			'cores'               => isset( $s['cores'] ) || isset( $s['cg_cpu']['limit'] ),
			'uptime'              => isset( $s['uptime'] ),
			'network'             => ! empty( $s['network'] ),
			'io'                  => ! empty( $s['io'] ),
			'cgroup'              => ! empty( $s['cg_visible'] ),
			'processes'           => isset( $s['cg_processes'] ),
			'apcu'                => isset( $s['cache']['apcu_entries'] ) || isset( $s['cache']['apcu_memory'] ),
			'opcache'             => ! empty( $s['cache']['op_status_reported'] ),
			'object-cache'        => isset( $s['cache']['external'] ),
			'php-memory'          => isset( $s['php_limit'] ),
			'php-handler'         => ! empty( $s['sapi'] ),
		);
		if ( ModuleAccess::allows( 'view', 'runtime' ) ) {
			$observed['fpm'] = 'fpm-fcgi' === PHP_SAPI && function_exists( 'fpm_get_status' );
		}
		if ( ModuleAccess::allows( 'view', 'database' ) ) {
			global $wpdb;
			$observed['database'] = is_object( $wpdb ) && is_callable( array( $wpdb, 'db_version' ) );
		}
		return $observed + WebServer::availability();
	}

	/** Keep lost readings visible until recovery. */
	public static function classify( array $first, array $second, array $prior ): array {
		if ( array_keys( $first ) !== array_keys( $second ) ) {
			throw new \RuntimeException( 'Incomplete observations' );
		}
		$states = array();
		foreach ( $first as $key => $available ) {
			if ( $available && $second[ $key ] ) {
				$states[ $key ] = 'available';
			} elseif ( $available || $second[ $key ] || in_array( $prior[ $key ] ?? '', array( 'available', 'retry' ), true ) ) {
				$states[ $key ] = 'retry';
			} elseif ( 'account-inodes' === $key ) {
				$states[ $key ] = 'provider';
			} elseif ( ( in_array( $key, array( 'cgroup', 'processes' ), true ) && 'Linux' !== PHP_OS_FAMILY ) || ( 'fpm' === $key && 'fpm-fcgi' !== PHP_SAPI ) ) {
				$states[ $key ] = 'inapplicable';
			} else {
				$states[ $key ] = 'unavailable';
			}
		}
		return $states;
	}

	/** Two short authenticated requests. An abandoned lease expires after one minute. */
	public static function scan( string $phase, string $token ): array {
		if ( ! Collector::permitted() || ! ModuleAccess::allows( 'view', 'infrastructure' ) || ! ModuleAccess::allows( 'view', 'web_server' ) ) {
			throw new \RuntimeException( 'Restricted' );
		}
		$lease = get_option( self::PENDING, array() );
		if ( $lease && ( $lease['until'] ?? 0 ) < time() ) {
			delete_option( self::PENDING );
			$lease = array();
		}
		$user = get_current_user_id();
		if ( 'scan' === $phase ) {
			$lease = array(
				'token'   => wp_generate_uuid4(),
				'user'    => $user,
				'until'   => time() + MINUTE_IN_SECONDS,
				'context' => self::context(),
			);
			if ( ! add_option( self::PENDING, $lease, '', false ) ) {
				return array( 'busy' => true );
			}
			$token = $lease['token'];
		} elseif ( ! $token || ( $lease['user'] ?? 0 ) !== $user || ( $lease['token'] ?? '' ) !== $token || ( $lease['context'] ?? '' ) !== self::context() || ! isset( $lease['first'] ) ) {
			throw new \RuntimeException( 'Expired scan' );
		}
		$release = true;
		try {
			$sample = self::observe();
			if ( get_option( self::PENDING ) !== $lease || $lease['until'] < time() || self::context() !== $lease['context'] ) {
				throw new \RuntimeException( 'Stale scan' );
			}
			if ( 'scan' === $phase ) {
				$lease['first'] = $sample;
				if ( ! update_option( self::PENDING, $lease, false ) ) {
					throw new \RuntimeException( 'Cannot stage scan' );
				}
				$release = false;
				return array( 'token' => $token );
			}
			$row = array(
				'schema'  => self::SCHEMA,
				'context' => $lease['context'],
				'time'    => time(),
				'states'  => self::classify( $lease['first'], $sample, self::profile() ),
			);
			if ( ! update_option( self::SNAPSHOT, $row, false ) && get_option( self::SNAPSHOT ) !== $row ) {
				throw new \RuntimeException( 'Cannot save scan' );
			}
			return array( 'complete' => true );
		} finally {
			if ( $release && ( get_option( self::PENDING )['token'] ?? '' ) === $token ) {
				delete_option( self::PENDING );
			}
		}
	}

	/** Localized explanations shared by the three entry points. */
	public static function panel(): void {
		if ( ! Collector::permitted() || ! ModuleAccess::allows( 'view', 'infrastructure' ) || ! ModuleAccess::allows( 'view', 'web_server' ) ) {
			return;
		}
		$states = self::profile();
		$at     = get_option( self::SNAPSHOT, array() )['time'] ?? 0;
		$labels = array(
			'cpu'                 => __( 'CPU utilization', 'site-internals' ),
			'memory'              => __( 'Physical memory', 'site-internals' ),
			'swap'                => __( 'Swap', 'site-internals' ),
			'load-average'        => __( 'Load average', 'site-internals' ),
			'filesystem-capacity' => __( 'Filesystem capacity', 'site-internals' ),
			'account-inodes'      => __( 'Account inodes', 'site-internals' ),
			'cores'               => __( 'CPU allocation', 'site-internals' ),
			'uptime'              => __( 'System uptime', 'site-internals' ),
			'network'             => __( 'Network counters', 'site-internals' ),
			'io'                  => __( 'Disk I/O', 'site-internals' ),
			'cgroup'              => __( 'Linux cgroups', 'site-internals' ),
			'processes'           => __( 'Cgroup process counters', 'site-internals' ),
			'apcu'                => __( 'APCu shared memory statistics', 'site-internals' ),
			'opcache'             => __( 'OPcache statistics', 'site-internals' ),
			'object-cache'        => __( 'Object cache detection', 'site-internals' ),
			'php-memory'          => __( 'PHP memory limit', 'site-internals' ),
			'php-handler'         => __( 'PHP handler', 'site-internals' ),
			'fpm'                 => __( 'PHP-FPM status interface', 'site-internals' ),
			'database'            => __( 'Database version interface', 'site-internals' ),
			'web-1'               => __( 'Server information', 'site-internals' ),
			'web-2'               => __( 'Transport and TLS', 'site-internals' ),
			'web-3'               => __( 'Server workload', 'site-internals' ),
			'web-4'               => __( 'Workers and connections', 'site-internals' ),
			'web-5'               => __( 'Site traffic', 'site-internals' ),
			'web-6'               => __( 'Cache and errors', 'site-internals' ),
		);
		$reasons = array(
			'unavailable'  => __( 'No reading from this local source in either sample. Check host access and rescan.', 'site-internals' ),
			'provider'     => __( 'Requires an account quota source from your host.', 'site-internals' ),
			'inapplicable' => __( 'This operating system or PHP handler does not use this interface.', 'site-internals' ),
			'retry'        => __( 'Previously available or inconsistent. Check access and retry. The reading stays visible.', 'site-internals' ),
		);
		$groups = array(
			__( 'Visible operating system and container', 'site-internals' ) => array( 'cpu', 'memory', 'swap', 'load-average', 'cores', 'uptime', 'network', 'io', 'cgroup', 'processes' ),
			__( 'WordPress filesystem and hosting account', 'site-internals' ) => array( 'filesystem-capacity', 'account-inodes' ),
			__( 'PHP process, cache and database interfaces', 'site-internals' ) => array( 'opcache', 'apcu', 'object-cache', 'php-memory', 'php-handler', 'fpm', 'database' ),
			__( 'Web Server · local request and site logs', 'site-internals' ) => array( 'web-1', 'web-2', 'web-3', 'web-4', 'web-5', 'web-6' ),
		);
		$gaps = array_diff( $states, array( 'available' ) );
		?>
		<section class="panel wpi-discovery" data-infra-discovery>
			<div class="cluster">
				<button type="button" class="primary" data-discover="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-token="<?php echo esc_attr( wp_create_nonce( 'wpi_infra_snapshot' ) ); ?>"><?php echo esc_html( $at ? __( 'Rescan infrastructure', 'site-internals' ) : __( 'Initial infrastructure scan', 'site-internals' ) ); ?></button>
				<span role="status" tabindex="-1"><?php
				if ( $at && is_int( $at ) ) {
					/* translators: %s: site-local observation time. */
					echo esc_html( sprintf( __( 'Last scan · %s', 'site-internals' ), wp_date( 'M j, Y H:i T', $at ) ) );
					echo ' · ';
				}
				if ( $states ) {
					/* translators: %1$d: available sources, %2$d: total sources. */
					echo esc_html( sprintf( __( '%1$d of %2$d sources available', 'site-internals' ), count( $states ) - count( $gaps ), count( $states ) ) );
				} else {
					echo esc_html( $at ? __( 'Scan expired or environment changed. Rescan to adapt the display.', 'site-internals' ) : __( 'Scan pending. All measurements remain visible.', 'site-internals' ) );
				}
				?></span>
			</div>
			<p><?php esc_html_e( 'Checks local resources, runtime interfaces and web server visibility. Only availability and scan metadata are saved for this site. No external tests or settings changes.', 'site-internals' ); ?></p>
			<?php if ( $gaps ) : ?>
				<details><summary><?php esc_html_e( 'Unavailable measurements', 'site-internals' ); ?> (<?php echo count( $gaps ); ?>)</summary>
					<p><?php esc_html_e( 'These are last-scan results. Live readings take priority. Rescan after a hosting or permission change. Display filtering expires after 24 hours.', 'site-internals' ); ?></p>
					<?php
					foreach ( $groups as $heading => $keys ) :
						$items = array_intersect_key( $gaps, array_flip( $keys ) );
						if ( ! $items ) {
							continue;
						}
						?>
					<h4><?php echo esc_html( $heading ); ?></h4>
					<ul>
					<?php foreach ( $items as $key => $state ) : ?>
						<?php if ( isset( $labels[ $key ], $reasons[ $state ] ) ) : ?>
							<li><strong><?php echo esc_html( $labels[ $key ] ); ?></strong> — <?php echo esc_html( $reasons[ $state ] ); ?></li>
						<?php endif; ?>
					<?php endforeach; ?>
					</ul>
					<?php endforeach; ?>
				</details>
			<?php endif; ?>
		</section>
		<?php
	}
}
