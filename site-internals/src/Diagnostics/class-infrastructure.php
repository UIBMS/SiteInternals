<?php
/**
 * Infrastructure definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Diagnostics;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }
require_once dirname( __DIR__ ) . '/Support/class-requestinput.php';
use UIBMS\WPInternals\Support\RequestInput;


/** INF-001: explicitly requested, read-only infrastructure observations.
 * No shell, external network, provider credentials, scans by default or persistence.
 * The visible OS and cgroup are NOT asserted to be the hosting account.
 */
final class Infrastructure {

	const MAX_READ       = 32768;
	const MAX_ENTRIES    = 2500;
	const SURVEY_SECONDS = 0.30;

	/**
	 * Permitted.
	 *
	 * @return bool
	 */
	public static function permitted(): bool {
		return current_user_can( 'manage_options' ) && current_user_can( 'view_site_health_checks' )
			&& ( ! is_multisite() || ( function_exists( 'is_super_admin' ) && is_super_admin() ) );
	}

	/**
	 * Read.
	 *
	 * @param string $path Path.
	 * @return string|null
	 */
	private static function read( string $path ): ?string {
		if ( ! function_exists( 'file_get_contents' ) ) {
			return null;
		}
		try {
			// Callers supply fixed OS paths or a validated current-cgroup path only.
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents, WordPress.PHP.NoSilencedErrors.Discouraged -- Bounded local OS pseudo-file read; WP_Filesystem cannot enforce the byte cap and these are not WordPress content paths. Bounded OS-file read with explicit length and false-result handling; host permission failures must not disclose paths.
			$s = @file_get_contents( $path, false, null, 0, self::MAX_READ + 1 );
			return is_string( $s ) && strlen( $s ) <= self::MAX_READ ? $s : null;
		} catch ( \Throwable $e ) {
			return null; }
	}

	/**
	 * Number.
	 *
	 * @param mixed $value Value.
	 * @return float|null
	 */
	public static function number( $value ): ?float {
		if ( ! is_int( $value ) && ! is_float( $value ) && ( ! is_string( $value ) || ! preg_match( '/\A[0-9]+(?:\.[0-9]+)?\z/D', trim( $value ) ) ) ) {
			return null; }
		$n = (float) $value;
		return is_finite( $n ) && $n >= 0 ? $n : null;
	}

	/**
	 * Pairs.
	 *
	 * @param string|null $text Text.
	 * @return array
	 */
	public static function pairs( ?string $text ): array {
		$out = array();
		if ( null === $text ) {
			return $out; }
		foreach ( explode( "\n", $text ) as $line ) {
			if ( preg_match( '/\A([A-Za-z_]+):?[ \t]+([0-9]+)(?:[ \t]+(kB))?[ \t]*\z/D', $line, $m ) ) {
				$n = self::number( $m[2] );
				if ( null !== $n ) {
					$out[ $m[1] ] = $n * ( isset( $m[3] ) ? 1024 : 1 ); }
			}
		}
		return $out;
	}

	/**
	 * Cpu counters.
	 *
	 * @param string|null $text Text.
	 * @return array|null
	 */
	public static function cpu_counters( ?string $text ): ?array {
		if ( null === $text || ! preg_match( '/\Acpu[ \t]+([0-9 \t]+)\r?\n/', $text, $m ) ) {
			return null; }
		$fields = preg_split( '/[ \t]+/', trim( $m[1] ) );
		if ( count( $fields ) < 4 ) {
			return null; }
		$values = array_map( array( self::class, 'number' ), array_slice( $fields, 0, 8 ) );
		if ( in_array( null, $values, true ) ) {
			return null; }
		// Guest counters are already included in user/nice; avoid double counting.
		return array( array_sum( $values ), $values[3] + ( $values[4] ?? 0 ) );
	}

	/**
	 * Cpu percent.
	 *
	 * @param array|null $first First.
	 * @param array|null $last Last.
	 * @return float|null
	 */
	public static function cpu_percent( ?array $first, ?array $last ): ?float {
		if ( ! $first || ! $last || $last[0] <= $first[0] || $last[1] < $first[1] ) {
			return null; }
		$total = $last[0] - $first[0];
		$idle  = $last[1] - $first[1];
		return $idle <= $total ? 100 * ( $total - $idle ) / $total : null;
	}

	/**
	 * Percent.
	 *
	 * @param mixed $used Used.
	 * @param mixed $limit Limit.
	 * @return float|null
	 */
	public static function percent( $used, $limit ): ?float {
		$a = self::number( $used );
		$b = self::number( $limit );
		if ( null === $a || null === $b || $b <= 0 ) {
			return null; }
		$p = 100 * $a / $b;
		return is_finite( $p ) ? $p : null;
	}

	/**
	 * Metric.
	 *
	 * @param string     $scope Scope.
	 * @param string     $source Source.
	 * @param mixed      $used Used.
	 * @param mixed      $limit Limit.
	 * @param float|null $percent Percent.
	 * @param string     $state State.
	 * @return array
	 */
	public static function metric( string $scope, string $source, $used = null, $limit = null, ?float $percent = null, string $state = 'reported' ): array {
		return array(
			'scope'   => $scope,
			'source'  => $source,
			'used'    => $used,
			'limit'   => $limit,
			'percent' => $percent,
			'state'   => $state,
		);
	}

	/**
	 * Resolve the current v2 directory within the visible hierarchy.
	 * The root and membership come only from the OS in production.
	 *
	 * @param string      $root_path Mount root.
	 * @param string|null $text Membership.
	 * @return array|null
	 */
	private static function cgroup( string $root_path, ?string $text ): ?array {
		if ( ! function_exists( 'realpath' ) || null === $text ||
			! preg_match( '~(?:\A|\n)0::(/[A-Za-z0-9_./:@+-]*)\r?(?:\n|\z)~D', $text, $m ) ||
			strlen( $m[1] ) > 2048 ) {
			return null;
		}
		foreach ( explode( '/', $m[1] ) as $part ) {
			if ( '..' === $part || '.' === $part ) {
				return null;
			}
		}
		// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Canonical path and symlink verification relies on native resolution; false/restricted resolution is handled without exposing host paths.
		$root = @realpath( $root_path );
		if ( false === $root ) {
			return null;
		}
		// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Canonical path and symlink verification relies on native resolution; false/restricted resolution is handled without exposing host paths.
		$dir = @realpath( $root . $m[1] );
		// Reject symlink aliases as well as paths outside the mount. The
		// validated membership length also bounds the ancestor traversal.
		if ( false === $dir || ( $dir !== $root && strpos( $dir, $root . '/' ) !== 0 ) ||
			rtrim( $root . $m[1], '/' ) !== $dir ) {
			return null;
		}
		return null !== self::cgroup_read( $dir, 'cgroup.controllers' ) ? array( $root, $dir ) : null;
	}

	/**
	 * Read a fixed controller file without following a symlink.
	 *
	 * @param string $dir Validated directory.
	 * @param string $file Fixed controller filename.
	 * @return string|null
	 */
	private static function cgroup_read( string $dir, string $file ): ?string {
		$path = $dir . '/' . $file;
		try {
			// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Canonical path and symlink verification relies on native resolution; false/restricted resolution is handled without exposing host paths. Native filesystem type probe can fail on restricted paths; the boolean result is used without exposing the filesystem layout.
			return @realpath( $path ) === $path && @is_file( $path ) ? self::read( $path ) : null;
		} catch ( \Throwable $e ) {
			return null;
		}
	}

	/**
	 * Add the relative source level without retaining private host paths.
	 *
	 * @param string $source Controller files.
	 * @param int    $depth Parent distance.
	 * @return string
	 */
	private static function cgroup_source( string $source, int $depth ): string {
		return 0 === $depth ? $source : $source . ' (ancestor level ' . $depth . ')';
	}

	/**
	 * Select each limiting controller independently. Memory and PID
	 * headroom compare absolute remaining quantities, not percentages.
	 *
	 * @param array $group Validated root and leaf.
	 * @param bool  $fast Compute-only sample.
	 * @return array
	 */
	private static function cgroup_limits( array $group, bool $fast ): array {
		list($root, $leaf) = $group;
		$result            = array(
			'cpu_dir'      => $leaf,
			'cpu_depth'    => 0,
			'quota'        => null,
			'cg_memory'    => null,
			'cg_processes' => null,
		);
		$controllers       = array( 'cg_memory' => 'memory' );
		if ( ! $fast ) {
			$controllers['cg_processes'] = 'pids';
		}
		$headroom = array();
		for ( $dir = $leaf, $depth = 0; ; $dir = dirname( $dir ), ++$depth ) {
			$quota = self::quota( self::cgroup_read( $dir, 'cpu.max' ) );
			if ( null !== $quota && ( null === $result['quota'] || $quota < $result['quota'] ) ) {
				$result['quota']     = $quota;
				$result['cpu_dir']   = $dir;
				$result['cpu_depth'] = $depth;
			}
			foreach ( $controllers as $key => $controller ) {
				$used  = self::number( self::cgroup_read( $dir, $controller . '.current' ) );
				$limit = self::number( self::cgroup_read( $dir, $controller . '.max' ) );
				if ( null === $used ) {
					continue;
				}
				$source = self::cgroup_source( 'cgroup v2 ' . $controller . '.current / ' . $controller . '.max', $depth );
				if ( 0 === $depth || ( null !== $limit && ( ! isset( $headroom[ $key ] ) || $limit - $used < $headroom[ $key ] ) ) ) {
					$result[ $key ] = self::metric( 'Current cgroup', $source, $used, $limit, self::percent( $used, $limit ) );
					if ( null !== $limit ) {
						$headroom[ $key ] = $limit - $used;
					}
				}
			}
			if ( $dir === $root ) {
				break;
			}
		}
		return $result;
	}

	/**
	 * Quota.
	 *
	 * @param string|null $text Text.
	 * @return float|null
	 */
	public static function quota( ?string $text ): ?float {
		if ( null === $text || ! preg_match( '/\A([0-9]+)[ \t]+([0-9]+)\s*\z/D', $text, $m ) ) {
			return null; }
		$q = self::number( $m[1] );
		$p = self::number( $m[2] );
		return null !== $q && null !== $p && $q > 0 && $p > 0 ? $q / $p : null;
	}

	/**
	 * Text.
	 *
	 * @param mixed $v V.
	 * @return string|null
	 */
	private static function text( $v ): ?string {
		return is_string( $v ) && strlen( $v ) <= 120 && preg_match( '/\A[A-Za-z0-9 ._+()\/:-]+\z/D', $v ) ? $v : null;
	}

	/**
	 * Enabled.
	 *
	 * @param mixed $v V.
	 * @return bool|null
	 */
	private static function enabled( $v ): ?bool {
		if ( false === $v || null === $v ) {
			return null; }
		return ! in_array( strtolower( trim( (string) $v ) ), array( '', '0', 'off', 'no', 'false' ), true );
	}

	/**
	 * Read only known scalar aggregate fields from opcache_get_status(false).
	 * Do not infer the runtime state or counts from INI settings or absent data.
	 *
	 * @param array $status Status.
	 * @return array
	 */
	public static function opcache_measurements( array $status ): array {
		$out = array( 'op_status_reported' => true );
		$d   = array();
		foreach ( array(
			'used_memory'   => 'used',
			'free_memory'   => 'free',
			'wasted_memory' => 'wasted',
		) as $key => $name ) {
			$n = self::number( $status['memory_usage'][ $key ] ?? null );
			if ( null !== $n ) {
				$d[ $name ] = $n;
			}
		}
		if ( isset( $d['used'], $d['free'], $d['wasted'] ) ) {
			$total            = $d['used'] + $d['free'] + $d['wasted'];
			$d['total']       = $total;
			$out['op_memory'] = self::metric( 'PHP OPcache instance', 'OPcache status', $d['used'] + $d['wasted'], $total, self::percent( $d['used'] + $d['wasted'], $total ) );
		}
		foreach ( array(
			'num_cached_scripts' => 'scripts',
			'num_cached_keys'    => 'keys',
			'max_cached_keys'    => 'key_limit',
			'hits'               => 'hits',
			'misses'             => 'misses',
			'oom_restarts'       => 'oom_restarts',
			'hash_restarts'      => 'hash_restarts',
			'manual_restarts'    => 'manual_restarts',
		) as $key => $name ) {
			$n = self::number( $status['opcache_statistics'][ $key ] ?? null );
			if ( null !== $n ) {
				$d[ $name ] = $n;
			}
		}
		if ( isset( $d['scripts'] ) ) {
			$out['op_scripts'] = $d['scripts'];
		}
		if ( isset( $d['hits'], $d['misses'] ) ) {
			$out['op_hits'] = self::percent( $d['hits'], $d['hits'] + $d['misses'] );
		}
		foreach ( array( 'cache_full', 'restart_pending', 'restart_in_progress' ) as $key ) {
			if ( is_bool( $status[ $key ] ?? null ) ) {
				$d[ $key ] = $status[ $key ];
			}
		}
		foreach ( array( 'enabled', 'on' ) as $key ) {
			if ( is_bool( $status['jit'][ $key ] ?? null ) ) {
				$d[ 'jit_' . $key ] = $status['jit'][ $key ];
			}
		}
		$out['op_details'] = $d;
		return $out;
	}

	/**
	 * Shared aggregate-only status; never request cached-script paths.
	 *
	 * @return array
	 */
	public static function opcache_status(): array {
		$out            = array(
			'opcache'            => null,
			'op_memory'          => null,
			'op_scripts'         => null,
			'op_hits'            => null,
			'op_status_reported' => false,
			'op_details'         => array(),
		);
		$out['opcache'] = self::enabled( function_exists( 'ini_get' ) ? ini_get( 'opcache.enable' ) : false );
		if ( function_exists( 'opcache_get_status' ) ) {
			try {
				// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Optional native OPcache status can be restricted or disabled; false is handled without exposing server internals.
				$status = @opcache_get_status( false ); // Never request cached-script paths.
				if ( is_array( $status ) && isset( $status['opcache_enabled'] ) ) {
					$out['opcache'] = (bool) $status['opcache_enabled'];
					$out            = array_replace( $out, self::opcache_measurements( $status ) );
				}
			} catch ( \Throwable $e ) {
				/* Non-fatal fallback; keep caller resilient. */ unset( $e ); }
		}
		return $out;
	}

	/**
	 * Cache.
	 *
	 * @param bool $local_only Skip connection and remote service checks.
	 * @return array
	 */
	private static function cache( bool $local_only = false ): array {
		$out = array(
			'external'           => function_exists( 'wp_using_ext_object_cache' ) ? wp_using_ext_object_cache() : null,
			// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Native filesystem type probe can fail on restricted paths; the boolean result is used without exposing the filesystem layout.
			'dropin'             => defined( 'WP_CONTENT_DIR' ) && function_exists( 'is_file' ) && @is_file( WP_CONTENT_DIR . '/object-cache.php' ),
			'redis'              => extension_loaded( 'redis' ),
			'memcached'          => extension_loaded( 'memcached' ),
			'memcache'           => extension_loaded( 'memcache' ),
			'apcu'               => extension_loaded( 'apcu' ),
			'predis'             => class_exists( 'Predis\Client', false ),
			'integration'        => array(),
			'opcache'            => null,
			'op_memory'          => null,
			'op_scripts'         => null,
			'op_hits'            => null,
			'op_status_reported' => false,
			'op_details'         => array(),
			'apcu_memory'        => null,
			'apcu_entries'       => null,
		);
		$out = array_replace( $out, self::opcache_status() );
		// Limited metadata only: no cache keys or values.
		if ( function_exists( 'apcu_sma_info' ) && function_exists( 'apcu_cache_info' ) ) {
			try {
				// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Optional APCu memory metrics may be unavailable on this SAPI; non-array results are handled without emitting host diagnostics.
				$m = @apcu_sma_info( true );
				// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Optional APCu cache metrics may be unavailable on this SAPI; non-array results are handled without emitting host diagnostics.
				$c = @apcu_cache_info( true );
				if ( is_array( $m ) ) {
					$n    = self::number( $m['num_seg'] ?? null );
					$size = self::number( $m['seg_size'] ?? null );
					$free = self::number( $m['avail_mem'] ?? null );
					if ( null !== $n && null !== $size && null !== $free && $n * $size >= $free ) {
						$total              = $n * $size;
						$out['apcu_memory'] = self::metric( 'APCu instance', 'APCu shared memory', $total - $free, $total, self::percent( $total - $free, $total ) );
					}
				}
				if ( is_array( $c ) ) {
					$out['apcu_entries'] = self::number( $c['num_entries'] ?? null ); }
			} catch ( \Throwable $e ) {
				/* Non-fatal fallback; keep caller resilient. */ unset( $e ); }
		}
		if ( function_exists( 'is_plugin_active' ) ) {
			foreach ( array(
				'redis-cache/redis-cache.php'           => 'Redis Object Cache',
				'object-cache-pro/object-cache-pro.php' => 'Object Cache Pro',
				'litespeed-cache/litespeed-cache.php'   => 'LiteSpeed Cache',
				'wp-redis/wp-redis.php'                 => 'WP Redis',
			) as $file => $name ) {
				if ( is_plugin_active( $file ) ) {
					$out['integration'][] = $name; }
			}
		}
		// Full samples only; no network activity until an administrator enables a supported service.
		require_once __DIR__ . '/class-cacheservices.php';
		$out['services'] = $local_only ? array() : CacheServices::collect();
		return $out;
	}

	/**
	 * Aggregate only, no interface names, addresses or device identifiers retained.
	 *
	 * @param string|null $text Text.
	 * @return array|null
	 */
	public static function network_counters( ?string $text ): ?array {
		if ( null === $text ) {
			return null; }
		$rx    = 0.0;
		$tx    = 0.0;
		$count = 0;
		foreach ( explode( "\n", $text ) as $line ) {
			if ( ! preg_match( '/\A\s*([A-Za-z0-9_.@-]+):\s*([0-9 \t]+)\s*\z/D', $line, $m ) || 'lo' === $m[1] ) {
				continue; }
			$fields = preg_split( '/[ \t]+/', trim( $m[2] ) );
			if ( count( $fields ) !== 16 ) {
				return null; }
			$a = self::number( $fields[0] );
			$b = self::number( $fields[8] );
			if ( null === $a || null === $b ) {
				return null; }
			$rx += $a;
			$tx += $b;
			++$count;
		}
		return $count ? array( $rx, $tx, $count ) : null;
	}

	/**
	 * Io counters.
	 *
	 * @param string|null $text Text.
	 * @return array|null
	 */
	public static function io_counters( ?string $text ): ?array {
		if ( null === $text ) {
			return null; }
		$bytes = 0.0;
		$ops   = 0.0;
		$count = 0;
		foreach ( explode( "\n", trim( $text ) ) as $line ) {
			if ( ! preg_match( '/\A[0-9]+:[0-9]+[ \t]+(.+)\z/D', $line, $m ) ) {
				continue; }
			$v = array();
			foreach ( preg_split( '/[ \t]+/', trim( $m[1] ) ) as $field ) {
				if ( preg_match( '/\A(rbytes|wbytes|rios|wios)=([0-9]+)\z/D', $field, $p ) ) {
					$v[ $p[1] ] = self::number( $p[2] ); }
			}
			if ( ! isset( $v['rbytes'], $v['wbytes'], $v['rios'], $v['wios'] ) ) {
				return null; }
			$bytes += $v['rbytes'] + $v['wbytes'];
			$ops   += $v['rios'] + $v['wios'];
			++$count;
		}
		return $count ? array( $bytes, $ops, $count ) : null;
	}

	/**
	 * Rates.
	 *
	 * @param array|null $first First.
	 * @param array|null $last Last.
	 * @param float      $elapsed Elapsed.
	 * @return array|null
	 */
	public static function rates( ?array $first, ?array $last, float $elapsed ): ?array {
		if ( ! $first || ! $last || $elapsed <= 0 || $first[2] !== $last[2] || $last[0] < $first[0] || $last[1] < $first[1] ) {
			return null; }
		return array( ( $last[0] - $first[0] ) / $elapsed, ( $last[1] - $first[1] ) / $elapsed );
	}

	/**
	 * Collect.
	 *
	 * @param bool $storage Storage.
	 * @param bool $fast Fast.
	 * @return array
	 */
	public static function collect( bool $storage = false, bool $fast = false ): array {
		return self::collect_snapshot( $storage, $fast, '/sys/fs/cgroup', null );
	}

	/** Local discovery excludes service probes and recursive storage surveys. */
	public static function discovery(): array {
		return self::collect_snapshot( false, false, '/sys/fs/cgroup', null, true );
	}

	/**
	 * Internal collection seam for deterministic local filesystem fixtures.
	 * No request parameter or setting can supply the root or membership.
	 *
	 * @param bool        $storage     Survey storage.
	 * @param bool        $fast        Compute-only sample.
	 * @param string      $cgroup_root Visible mount.
	 * @param string|null $membership  Optional synthetic membership.
	 * @param bool        $local_only  Skip connection and remote service checks.
	 * @return array
	 */
	private static function collect_snapshot( bool $storage, bool $fast, string $cgroup_root, ?string $membership, bool $local_only = false ): array {
		if ( ! self::permitted() ) {
			return array(); }
		$out = array(
			'time'         => gmdate( 'Y-m-d H:i:s' ) . ' UTC',
			'cpu'          => null,
			'memory'       => null,
			'swap'         => null,
			'disk'         => null,
			'cg_cpu'       => null,
			'cg_memory'    => null,
			'cg_processes' => null,
			'throttles'    => null,
			'uptime'       => null,
			'load'         => null,
			'cores'        => null,
			'os'           => PHP_OS_FAMILY,
			'php'          => PHP_VERSION,
			'sapi'         => PHP_SAPI,
			'web'          => self::text( RequestInput::server( 'SERVER_SOFTWARE' ) ),
			'php_limit'    => function_exists( 'ini_get' ) ? self::text( ini_get( 'memory_limit' ) ) : null,
			'php_peak'     => function_exists( 'memory_get_peak_usage' ) ? memory_get_peak_usage( true ) : null,
			'cache'        => $fast ? array() : self::cache( $local_only ),
			'survey'       => null,
			'cg_visible'   => false,
			'network'      => null,
			'io'           => null,
		);
		if ( 'Linux' === PHP_OS_FAMILY && function_exists( 'microtime' ) ) {
			$group             = self::cgroup( $cgroup_root, $membership ?? self::read( '/proc/self/cgroup' ) );
			$dir               = $group[1] ?? null;
			$out['cg_visible'] = null !== $dir;
			$mem               = self::pairs( self::read( '/proc/meminfo' ) );
			$total             = $mem['MemTotal'] ?? null;
			$available         = $mem['MemAvailable'] ?? null;
			if ( null !== $total && null !== $available && $total > 0 && $available <= $total ) {
				$out['memory'] = self::metric( 'Visible OS', '/proc/meminfo', $total - $available, $total, self::percent( $total - $available, $total ) );
			}
			$total = $mem['SwapTotal'] ?? null;
			$free  = $mem['SwapFree'] ?? null;
			if ( null !== $total && null !== $free && $free <= $total ) {
				$out['swap'] = self::metric( 'Visible OS', '/proc/meminfo', $total - $free, $total, self::percent( $total - $free, $total ), 0.0 === $total ? 'not_configured' : 'reported' );
			}
			$stat  = self::read( '/proc/stat' );
			$first = self::cpu_counters( $stat );
			if ( null !== $stat && ! in_array( null, array( $first ), true ) ) {
				$n = preg_match_all( '/^cpu[0-9]+[ \t]/m', $stat, $ignore );
				if ( $n > 0 ) {
					$out['cores'] = $n; }
			}
			$quota     = null;
			$cpu_dir   = null;
			$cpu_depth = 0;
			$cg_first  = array();
			$cg_start  = microtime( true );
			$io_first  = null;
			$io_start  = $cg_start;
			$net_first = $fast ? null : self::network_counters( self::read( '/proc/net/dev' ) );
			$net_start = microtime( true );
			if ( null !== $group ) {
				$limits              = self::cgroup_limits( $group, $fast );
				$quota               = $limits['quota'];
				$cpu_dir             = $limits['cpu_dir'];
				$cpu_depth           = $limits['cpu_depth'];
				$out['cg_memory']    = $limits['cg_memory'];
				$out['cg_processes'] = $limits['cg_processes'];
				$io_start            = microtime( true );
				$io_first            = $fast ? null : self::io_counters( self::cgroup_read( $dir, 'io.stat' ) );
				$cg_start            = microtime( true );
				$cg_first            = self::pairs( self::cgroup_read( $cpu_dir, 'cpu.stat' ) );
				$out['throttles']    = $cg_first['nr_throttled'] ?? null;
				if ( null !== $quota ) {
					$out['cg_cpu'] = self::metric( 'Current cgroup', self::cgroup_source( 'cgroup v2 cpu.stat / cpu.max', $cpu_depth ), null, $quota );
				}
			}
			// One short, explicit sampling interval, no persistent baseline or worker.
			if ( ( null !== $first || isset( $cg_first['usage_usec'] ) || null !== $net_first || null !== $io_first ) && function_exists( 'usleep' ) ) {
				usleep( 100000 );
				$last = self::cpu_counters( self::read( '/proc/stat' ) );
				$p    = self::cpu_percent( $first, $last );
				if ( null !== $p ) {
					$out['cpu'] = self::metric( 'Visible OS', '/proc/stat (two samples)', null, null, $p ); }
				if ( null !== $cpu_dir && isset( $cg_first['usage_usec'] ) ) {
					$last    = self::pairs( self::cgroup_read( $cpu_dir, 'cpu.stat' ) );
					$elapsed = ( microtime( true ) - $cg_start ) * 1000000;
					if ( isset( $last['usage_usec'] ) && $last['usage_usec'] >= $cg_first['usage_usec'] && $elapsed > 0 ) {
						$used          = ( $last['usage_usec'] - $cg_first['usage_usec'] ) / $elapsed;
						$out['cg_cpu'] = self::metric( 'Current cgroup', self::cgroup_source( 'cgroup v2 cpu.stat / cpu.max', $cpu_depth ), $used, $quota, self::percent( $used, $quota ) );
					}
					$out['throttles'] = $last['nr_throttled'] ?? $out['throttles'];
				}
				if ( ! $fast ) {
					$out['network'] = self::rates( $net_first, self::network_counters( self::read( '/proc/net/dev' ) ), microtime( true ) - $net_start );
					if ( null !== $dir ) {
						$out['io'] = self::rates( $io_first, self::io_counters( self::cgroup_read( $dir, 'io.stat' ) ), microtime( true ) - $io_start ); }
				}
			}
			if ( $fast ) {
				$out['time'] = gmdate( 'Y-m-d H:i:s' ) . ' UTC';
				return $out; }
			$up = self::read( '/proc/uptime' );
			if ( null !== $up && preg_match( '/\A([0-9]+(?:\.[0-9]+)?)[ \t]/', $up, $m ) ) {
				$out['uptime'] = self::number( $m[1] ); }
		}
		if ( $fast ) {
			$out['time'] = gmdate( 'Y-m-d H:i:s' ) . ' UTC';
			return $out; }
		if ( function_exists( 'sys_getloadavg' ) ) {
			try {
				// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Optional operating-system load probe; unavailable metrics remain unknown, not PHP warning output.
				$load = @sys_getloadavg();
				if ( is_array( $load ) && count( $load ) === 3 && ! in_array( null, array_map( array( self::class, 'number' ), $load ), true ) ) {
					$out['load'] = $load;
				}
			} catch ( \Throwable $e ) {
				/* Non-fatal fallback; keep caller resilient. */ unset( $e ); }
		}
		if ( function_exists( 'disk_total_space' ) && function_exists( 'disk_free_space' ) ) {
			try {
				// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Native filesystem capacity observation can fail under host restrictions; numeric validation retains unknown rather than exposing paths.
				$total = self::number( @disk_total_space( ABSPATH ) );
				// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Native filesystem capacity observation can fail under host restrictions; numeric validation retains unknown rather than exposing paths.
				$free = self::number( @disk_free_space( ABSPATH ) );
				if ( null !== $total && null !== $free && $total > 0 && $free <= $total ) {
					// This is capacity minus bytes reported available, NOT account usage or allocated blocks.
					$out['disk'] = self::metric( 'WordPress filesystem', 'PHP disk_total_space / disk_free_space', $total - $free, $total, self::percent( $total - $free, $total ) );
				}
			} catch ( \Throwable $e ) {
				/* Non-fatal fallback; keep caller resilient. */ unset( $e ); }
		}
		if ( $storage ) {
			try {
				$out['survey'] = self::survey();
			} catch ( \Throwable $e ) {
				$out['survey'] = array(
					'entries'    => 0,
					'files'      => 0,
					'categories' => array(),
					'partial'    => true,
					'restricted' => true,
				); }
		}
		$out['time'] = gmdate( 'Y-m-d H:i:s' ) . ' UTC';
		return $out;
	}

	/**
	 * Explicit, cooperative survey of allowlisted installation directories.
	 * Logical bytes only; no file contents, symlink traversal, directory paths in results or account inode claims.
	 *
	 * @param array  $roots Roots.
	 * @param string $base Base.
	 * @param int    $max_entries Max entries.
	 * @param float  $seconds Seconds.
	 * @return array
	 */
	public static function survey_roots( array $roots, string $base, int $max_entries = self::MAX_ENTRIES, float $seconds = self::SURVEY_SECONDS ): array {
		$result = array(
			'entries'    => 0,
			'files'      => 0,
			'categories' => array(),
			'partial'    => false,
		);
		// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Canonical path and symlink verification relies on native resolution; false/restricted resolution is handled without exposing host paths.
		$base     = @realpath( $base );
		$deadline = microtime( true ) + $seconds;
		// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Native device identity verification; unavailable metadata is handled without exposing the underlying path.
		$device = false !== $base ? @stat( $base ) : false;
		$seen   = array();
		foreach ( $roots as $key => $path ) {
			$row = array(
				'bytes' => 0,
				'files' => 0,
				'state' => 'not_measured',
			);
			// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Native symlink probe is required for path safety; rejected or unavailable paths must not emit host warnings.
			if ( false === $base || ! is_string( $path ) || '' === $path || @is_link( $path ) ) {
				$result['categories'][ $key ] = $row;
				continue; }
			// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Canonical path and symlink verification relies on native resolution; false/restricted resolution is handled without exposing host paths.
			$root = @realpath( $path );
			if ( false === $root || rtrim( $path, DIRECTORY_SEPARATOR ) !== $root || strpos( $root, $base . DIRECTORY_SEPARATOR ) !== 0 || ! $device ) {
				$result['categories'][ $key ] = $row;
				continue; }
			$overlap = false;
			foreach ( $seen as $prior ) {
				if ( $root === $prior || strpos( $root, $prior . DIRECTORY_SEPARATOR ) === 0 || strpos( $prior, $root . DIRECTORY_SEPARATOR ) === 0 ) {
					$overlap = true;
					break; }
			}
			if ( $overlap ) {
				$result['categories'][ $key ] = $row;
				continue; }
			$seen[] = $root;
			if ( $result['entries'] >= $max_entries || microtime( true ) >= $deadline ) {
				$result['partial']            = true;
				$result['categories'][ $key ] = $row;
				continue; }
			$row['state'] = 'reported';
			// Share the global entry budget across selected categories.
			$root_end = min( $max_entries, $result['entries'] + max( 1, (int) ceil( $max_entries / max( 1, count( $roots ) ) ) ) );
			$stack    = array( $root );
			while ( $stack ) {
				if ( $result['entries'] >= $root_end || microtime( true ) >= $deadline ) {
					$row['state'] = 'partial';
					break; }
				$current = array_pop( $stack );
				++$result['entries'];
				// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Native no-follow metadata inspection; missing/denied entries are expected and checked without disclosing local paths.
				$st = @lstat( $current );
				if ( ! $st ) {
					$row['state'] = 'partial';
					continue; }
				if ( $st['dev'] !== $device['dev'] || ( $st['mode'] & 0170000 ) === 0120000 ) {
					$row['state'] = 'partial';
					continue; }
				if ( ( $st['mode'] & 0170000 ) === 0100000 ) {
					$row['bytes'] += max( 0, $st['size'] );
					++$row['files'];
					++$result['files'];
					continue;
				}
				if ( ( $st['mode'] & 0170000 ) !== 0040000 ) {
					$row['state'] = 'partial';
					continue; }
				// Lazy, bounded directory enumeration: don't materialize arbitrary directory listings.
				// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Canonical path and symlink verification relies on native resolution; false/restricted resolution is handled without exposing host paths.
				if ( @realpath( $current ) !== $current ) {
					$row['state'] = 'partial';
					continue; }
				// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Bounded native directory iteration uses the returned handle only on success; restricted directory warnings must not expose paths.
				$h = @opendir( $current );
				if ( ! $h ) {
					$row['state'] = 'partial';
					continue; }
				try {
					while ( true ) {
						$name = readdir( $h );
						if ( false === $name ) {
							break; }
						if ( '.' === $name || '..' === $name ) {
							continue; }
						if ( microtime( true ) >= $deadline || count( $stack ) + $result['entries'] >= $root_end ) {
							$row['state'] = 'partial';
							break; }
						$stack[] = $current . DIRECTORY_SEPARATOR . $name;
					}
				} finally {
					closedir( $h ); }
			}
			if ( 'partial' === $row['state'] ) {
				$result['partial'] = true; }
			$result['categories'][ $key ] = $row;
		}
		return $result;
	}

	/**
	 * Survey.
	 *
	 * @return array
	 */
	private static function survey(): array {
		// Multisite shared roots cannot be attributed to an individual website.
		if ( is_multisite() ) {
			return array(
				'entries'    => 0,
				'files'      => 0,
				'categories' => array(),
				'partial'    => true,
				'restricted' => true,
			); }
		$uploads = function_exists( 'wp_get_upload_dir' ) ? wp_get_upload_dir() : array();
		$content = defined( 'WP_CONTENT_DIR' ) ? WP_CONTENT_DIR : ABSPATH . 'wp-content';
		$roots   = array(
			'uploads'       => empty( $uploads['error'] ) ? ( $uploads['basedir'] ?? null ) : null,
			'plugins'       => defined( 'WP_PLUGIN_DIR' ) ? WP_PLUGIN_DIR : null,
			'themes'        => function_exists( 'get_theme_root' ) ? get_theme_root() : null,
			'cache'         => $content . '/cache',
			'backups'       => $content . '/updraft',
			'logs'          => $content . '/debug.log',
			'core_admin'    => ABSPATH . 'wp-admin',
			'core_includes' => ABSPATH . 'wp-includes',
		);
		return self::survey_roots( $roots, ABSPATH );
	}
}
