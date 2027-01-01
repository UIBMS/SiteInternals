<?php
/**
 * Site-local availability observations for dashboard presentation only.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

use UIBMS\WPInternals\Support\AccountQuotas;
use UIBMS\WPInternals\Support\DatabaseDiscovery;

require_once dirname( __DIR__ ) . '/Support/class-accountquotas.php';

use UIBMS\WPInternals\Support\PlatformEvidence;

require_once dirname( __DIR__ ) . '/Support/class-databasediscovery.php';

use UIBMS\WPInternals\Diagnostics\Infrastructure as Collector;
use UIBMS\WPInternals\Support\ServerDetection;
use UIBMS\WPInternals\Modules\State;

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/class-moduleaccess.php';
require_once __DIR__ . '/class-platformview.php';
require_once dirname( __DIR__ ) . '/Support/class-serverdetection.php';
require_once dirname( __DIR__ ) . '/Diagnostics/class-infrastructure.php';

/** Never use these observations to authorize actions or infer security policy. */
final class InfrastructureDiscovery {
	const SNAPSHOT = 'uibms_infra_capabilities';
	const PENDING  = 'uibms_infra_scan_pending';
	const SCHEMA   = 3;

	/** Invalidate across host, PHP, module or site changes without saving addresses. */
	private static function context(): string {
		$environment = array(
			self::SCHEMA,
			get_current_blog_id(),
			PHP_OS_FAMILY,
			PHP_VERSION,
			PHP_SAPI,
			ServerDetection::current(),
			PlatformEvidence::current(),
			PHP_INT_SIZE,
			DatabaseDiscovery::fingerprint( $GLOBALS['wpdb'] ?? null ),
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

	/** Explicitly distinguish stale evidence from a scan with no database module. */
	public static function database_evidence(): array {
		if ( ! ModuleAccess::allows( 'view', 'database' ) || ! Collector::permitted() || ! ModuleAccess::allows( 'view', 'infrastructure' ) ) {
			return array();
		}
		$row = get_option( self::SNAPSHOT, array() );
		if ( empty( $row['database'] ) || ! is_array( $row['database'] ) ) {
			return array();
		}
		return self::profile() ? $row['database'] : array( 'state' => 'stale' );
	}

	/**
	 * Return account evidence only while the profile and source are current.
	 */
	public static function quotas(): array {
		if ( ! self::profile() ) {
			return array();
		}
		$row = get_option( self::SNAPSHOT, array() )['quotas'] ?? array();
		if ( ! is_array( $row ) ) {
			return array();
		}
		if ( isset( $row['time'] ) && ( $row['time'] > time() || $row['time'] < time() - DAY_IN_SECONDS ) ) {
			return array( 'reason' => 'stale' );
		}
		return $row;
	}

	/**
	 * A false or zero measurement is still a measurement.
	 *
	 * @param array $database Database observations.
	 * @param array $quotas   Local account observations.
	 */
	private static function observe( array &$database, array &$quotas ): array {
		require_once __DIR__ . '/class-webserver.php';
		$s        = Collector::discovery();
		$quotas   = AccountQuotas::sample();
		$observed = array(
			'cpu'                 => isset( $s['cpu']['percent'] ) || isset( $s['cg_cpu']['percent'] ),
			'memory'              => isset( $s['memory'] ) || isset( $s['cg_memory']['percent'] ),
			'swap'                => isset( $s['swap'] ),
			'load-average'        => isset( $s['load'] ),
			'filesystem-capacity' => isset( $s['disk'] ),
			'account-disk'        => isset( $quotas['disk'] ),
			'account-inodes'      => isset( $quotas['inodes'] ),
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
			$database               = DatabaseDiscovery::sample( $wpdb );
			$observed['database']   = DatabaseDiscovery::available( $database['read'] );
			$observed['db-monitor'] = DatabaseDiscovery::available( $database['monitor'] );
			if ( ModuleAccess::allows( 'section', 'database.maintenance' ) ) {
				$observed['db-maintenance'] = 'unsupported' !== $database['maintenance']['state'];
			}
		}
		return $observed + PlatformEvidence::probes() + WebServer::availability();
	}

	/**
	 * Keep lost readings visible until recovery.
	 *
	 * @param array $first  Initial measurements.
	 * @param array $second Confirmation measurements.
	 * @param array $prior  Previous states.
	 * @throws \RuntimeException For incomplete observations.
	 */
	public static function classify( array $first, array $second, array $prior ): array {
		if ( array_keys( $first ) !== array_keys( $second ) ) {
			throw new \RuntimeException( 'Incomplete observations' );
		}
		$states = array();
		foreach ( $first as $key => $available ) {
			if ( null === $available && null === $second[ $key ] ) {
				$states[ $key ] = 'untested';
			} elseif ( true === $available && true === $second[ $key ] ) {
				$states[ $key ] = 'available';
			} elseif ( $available || $second[ $key ] || in_array( $prior[ $key ] ?? '', array( 'available', 'retry' ), true ) ) {
				$states[ $key ] = 'retry';
			} elseif ( null === $available || null === $second[ $key ] ) {
				$states[ $key ] = 'untested';
			} elseif ( in_array( $key, array( 'db-monitor', 'db-maintenance' ), true ) ) {
				$states[ $key ] = 'routing';
			} elseif ( in_array( $key, array( 'account-inodes', 'account-disk' ), true ) ) {
				$states[ $key ] = 'provider';
			} elseif ( ( in_array( $key, array( 'cgroup', 'processes' ), true ) && 'Linux' !== PHP_OS_FAMILY ) || ( 'fpm' === $key && 'fpm-fcgi' !== PHP_SAPI ) ) {
				$states[ $key ] = 'inapplicable';
			} else {
				$states[ $key ] = 'unavailable';
			}
		}
		return $states;
	}

	/**
	 * Compare the complete prior row in the same statement as the change.
	 * A stale option cache can cause a retry, never a successful stale write.
	 * The old PENDING option remains registered solely for uninstall cleanup.
	 *
	 * @throws \RuntimeException When the conditional write fails.
	 * @param array|null $prior Expected stored state or null for a new option.
	 * @param array      $next  Replacement, including the last completed scan.
	 */
	private static function transition( ?array $prior, array $next ): bool {
		global $wpdb;
		if ( null === $prior ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The Options API has no conditional update. Invalidate this site's option cache below.
			$changed = $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO %i (option_name, option_value, autoload) VALUES (%s, %s, 'no')", $wpdb->options, self::SNAPSHOT, maybe_serialize( $next ) ) );
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The Options API has no conditional update. Invalidate this site's option cache below.
			$changed = $wpdb->query( $wpdb->prepare( 'UPDATE %i SET option_value = %s WHERE option_name = %s AND BINARY option_value = %s', $wpdb->options, maybe_serialize( $next ), self::SNAPSHOT, maybe_serialize( $prior ) ) );
		}
		wp_cache_delete( self::SNAPSHOT, 'options' );
		if ( null === $prior ) {
			wp_cache_delete( 'notoptions', 'options' );
		}
		if ( false === $changed ) {
			throw new \RuntimeException( 'Cannot save scan' );
		}
		return 1 === $changed;
	}

	/**
	 * Claim each phase and commit results atomically.
	 *
	 * @param string $phase Scan phase.
	 * @param string $token Confirmation token.
	 * @throws \RuntimeException For denied, expired or superseded scans.
	 * @throws \Throwable Re-throws collection failures after releasing the lease.
	 */
	public static function scan( string $phase, string $token ): array {
		if ( ! Collector::permitted() || ! ModuleAccess::allows( 'view', 'infrastructure' ) || ! ModuleAccess::allows( 'view', 'web_server' ) ) {
			throw new \RuntimeException( 'Restricted' );
		}
		$prior = get_option( self::SNAPSHOT, null );
		$base  = $prior ?? array();
		if ( ! is_array( $base ) ) {
			throw new \RuntimeException( 'Invalid snapshot' );
		}
		$lease = $base['pending'] ?? array();
		unset( $base['pending'] );
		$user    = get_current_user_id();
		$context = self::context();
		$now     = time();
		if ( 'scan' === $phase ) {
			if ( ( $lease['until'] ?? 0 ) > $now ) {
				return array( 'busy' => true );
			}
			$lease = array(
				'token'   => wp_generate_uuid4(),
				'user'    => $user,
				'until'   => $now + MINUTE_IN_SECONDS,
				'context' => $context,
			);
		} elseif ( 'confirm' !== $phase || ! $token || ( $lease['user'] ?? 0 ) !== $user || ( $lease['token'] ?? '' ) !== $token || ( $lease['context'] ?? '' ) !== $context || ( $lease['until'] ?? 0 ) <= $now || ! isset( $lease['first'] ) ) {
			throw new \RuntimeException( 'Expired scan' );
		} elseif ( isset( $lease['worker'] ) ) {
			return array( 'busy' => true );
		}
		$lease['worker'] = wp_generate_uuid4();
		$owned           = $base + array( 'pending' => $lease );
		if ( ! self::transition( $prior, $owned ) ) {
			return array( 'busy' => true );
		}
		try {
			$database = array();
			$quotas   = array();
			$sample   = self::observe( $database, $quotas );
			if ( $lease['until'] <= time() || self::context() !== $context ) {
				throw new \RuntimeException( 'Stale scan' );
			}
			if ( 'scan' === $phase ) {
				unset( $lease['worker'] );
				$lease['first']    = $sample;
				$lease['database'] = $database;
				$lease['quotas']   = $quotas;
				$next              = $base + array( 'pending' => $lease );
				$result            = array( 'token' => $lease['token'] );
			} else {
				$quotas = AccountQuotas::agree( $lease['quotas'] ?? array(), $quotas );
				if ( ! isset( $quotas['disk'] ) ) {
					$sample['account-disk']   = false;
					$sample['account-inodes'] = false;
				}
				$next   = array(
					'quotas'   => $quotas,
					'schema'   => self::SCHEMA,
					'context'  => $context,
					'time'     => time(),
					'database' => DatabaseDiscovery::combine( $lease['database'] ?? array(), $database ),
					'states'   => self::classify( $lease['first'], $sample, self::profile() ),
				);
				$result = array( 'complete' => true );
			}
			if ( ! self::transition( $owned, $next ) ) {
				throw new \RuntimeException( 'Scan superseded' );
			}
			return $result;
		} catch ( \Throwable $error ) {
			self::transition( $owned, $base );
			throw $error;
		}
	}

	/**
	 * Use identical applicable denominators on all screens.
	 *
	 * @param array $states Classified local sources.
	 */
	public static function coverage( array $states ): string {
		$counts = array_count_values( $states );
		$tested = array_diff( $states, array( 'provider', 'inapplicable', 'untested' ) );
		$keys   = array_merge( array_keys( PlatformView::labels() ), array( 'fpm', 'database', 'db-monitor', 'db-maintenance', 'php-handler', 'object-cache', 'cgroup' ) );
		$api    = array_intersect_key( $tested, array_flip( $keys ) );
		$data   = array_diff_key( $tested, $api );
		$parts  = array();
		if ( $data ) {
			/* translators: 1: available measurement sources, 2: applicable measurement sources. */
			$parts[] = sprintf( __( '%1$d of %2$d measurement sources available', 'site-internals' ), count( array_keys( $data, 'available', true ) ), count( $data ) );
		}
		if ( $api ) {
			/* translators: 1: observed interfaces, 2: applicable interfaces. */
			$parts[] = sprintf( __( '%1$d of %2$d interfaces observed', 'site-internals' ), count( array_keys( $api, 'available', true ) ), count( $api ) );
		}
		/* translators: 1: provider only, 2: skipped, 3: inapplicable, 4: inconsistent. */
		$parts[] = sprintf( __( '%1$d provider only · %2$d skipped · %3$d inapplicable · %4$d to recheck', 'site-internals' ), $counts['provider'] ?? 0, $counts['untested'] ?? 0, $counts['inapplicable'] ?? 0, $counts['retry'] ?? 0 );
		return implode( ' · ', $parts );
	}

	/**
	 * Summarize current availability separately from recorded diagnostic evidence.
	 *
	 * @param string $view Destination screen.
	 */
	public static function summary( string $view ): array {
		$states = self::profile();
		if ( ! $states ) {
			return array();
		}
		$keys = array(
			'runtime'  => array( 'opcache', 'apcu', 'php-memory', 'php-handler', 'fpm' ),
			'database' => array( 'database', 'db-monitor', 'db-maintenance' ),
			'security' => array( 'web-1', 'web-2', 'php-handler' ),
		);
		if ( isset( $keys[ $view ] ) ) {
			$states = array_intersect_key( $states, array_flip( $keys[ $view ] ) );
		}
		if ( ! $states ) {
			return array();
		}
		return array(
			'time' => get_option( self::SNAPSHOT )['time'] ?? 0,
			'text' => self::coverage( $states ),
		);
	}

	/** Settings panel and manual scan response. */
	public static function panel(): void {
		if ( ! Collector::permitted() || ! ModuleAccess::allows( 'view', 'infrastructure' ) || ! ModuleAccess::allows( 'view', 'web_server' ) ) {
			return;
		}
		$states  = self::profile();
		$at      = get_option( self::SNAPSHOT, array() )['time'] ?? 0;
		$labels  = array(
			'cpu'                 => __( 'CPU utilization', 'site-internals' ),
			'memory'              => __( 'Physical memory', 'site-internals' ),
			'swap'                => __( 'Swap', 'site-internals' ),
			'load-average'        => __( 'Load average', 'site-internals' ),
			'filesystem-capacity' => __( 'Filesystem capacity', 'site-internals' ),
			'account-disk'        => __( 'Account disk quota', 'site-internals' ),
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
			'db-monitor'          => __( 'Database monitoring metrics', 'site-internals' ),
			'db-maintenance'      => __( 'Maintenance platform prerequisites', 'site-internals' ),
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
			'untested'     => __( 'The scan could not verify this source. Check the relevant module for live readings.', 'site-internals' ),
			'routing'      => __( 'Check database routing with your host. Maintenance also requires 64-bit PHP and a single site.', 'site-internals' ),
			'provider'     => __( 'Requires an account quota source from your host.', 'site-internals' ),
			'inapplicable' => __( 'This operating system or PHP handler does not use this interface.', 'site-internals' ),
			'retry'        => __( 'Previously available or inconsistent. Check access and retry. The reading stays visible.', 'site-internals' ),
		);
		$labels += PlatformView::labels();
		$groups  = array(
			__( 'Hosting environment and interfaces', 'site-internals' ) => array_keys( PlatformView::labels() ),
			__( 'Visible operating system and container', 'site-internals' ) => array( 'cpu', 'memory', 'swap', 'load-average', 'cores', 'uptime', 'network', 'io', 'cgroup', 'processes' ),
			__( 'WordPress filesystem and hosting account', 'site-internals' ) => array( 'filesystem-capacity', 'account-disk', 'account-inodes' ),
			__( 'PHP process, cache and database interfaces', 'site-internals' ) => array( 'opcache', 'apcu', 'object-cache', 'php-memory', 'php-handler', 'fpm', 'database', 'db-monitor', 'db-maintenance' ),
			__( 'Web Server · local request and site logs', 'site-internals' ) => array( 'web-1', 'web-2', 'web-3', 'web-4', 'web-5', 'web-6' ),
		);
		$gaps    = array_diff( $states, array( 'available' ) );
		?>
		<section class="panel wpi-discovery" data-infra-discovery>
			<h3><?php esc_html_e( 'Infrastructure discovery', 'site-internals' ); ?></h3>
			<div class="cluster">
				<button type="button" class="primary" data-discover="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-token="<?php echo esc_attr( wp_create_nonce( 'wpi_infra_snapshot' ) ); ?>"><?php echo esc_html( $at ? __( 'Rescan infrastructure', 'site-internals' ) : __( 'Initial infrastructure scan', 'site-internals' ) ); ?></button>
				<span role="status" tabindex="-1">
				<?php
				if ( $at && is_int( $at ) ) {
					/* translators: %s: site-local observation time. */
					echo esc_html( sprintf( __( 'Last scan · %s', 'site-internals' ), wp_date( 'M j, Y H:i T', $at ) ) );
					echo ' · ';
				}
				if ( $states ) {
					echo esc_html( self::coverage( $states ) );
				} else {
					echo esc_html( $at ? __( 'Scan expired or environment changed. Rescan to adapt the display.', 'site-internals' ) : __( 'Scan pending. All measurements remain visible.', 'site-internals' ) );
				}
				?>
			</span>
			</div>
			<p><?php esc_html_e( 'Checks local resources, runtime interfaces and web server visibility. This site saves availability, scan metadata and supported account storage readings for display for up to 24 hours. No external tests or settings changes.', 'site-internals' ); ?></p>
			<?php PlatformView::details( $states, DatabaseDiscovery::label( self::database_evidence()['identity'] ?? array() ) ); ?>
			<?php if ( $gaps ) : ?>
				<details><summary><?php esc_html_e( 'Other scan results', 'site-internals' ); ?> (<?php echo count( $gaps ); ?>)</summary>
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
