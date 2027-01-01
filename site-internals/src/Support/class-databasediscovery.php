<?php
/** Bounded local evidence for explicit infrastructure scans. Never authorizes an operation. */
namespace UIBMS\WPInternals\Support;

use UIBMS\WPInternals\Diagnostics\Lifecycle;

defined( 'ABSPATH' ) || exit;
require_once __DIR__ . '/class-databaserouting.php';

final class DatabaseDiscovery {
	private static function banner( $db ): string {
		try {
			if ( DatabaseRouting::standard( $db ) && method_exists( $db, 'db_server_info' ) ) {
				$value = $db->db_server_info();
				return is_string( $value ) && strlen( $value ) <= 200 ? $value : '';
			}
		} catch ( \Throwable $error ) {
			return '';
		}
		return '';
	}

	private static function adapter( $db ): string {
		$keys = DatabaseRouting::sqlite( $db ) ? array( 'SQLITE_DB_VERSION', 'SQLITE_DATABASE_INTEGRATION_VERSION' ) :
			( DatabaseRouting::alternate( $db ) === 'PostgreSQL' ? array( 'PG4WP_VERSION' ) : ( is_object( $db ) && 'hyperdb' === strtolower( get_class( $db ) ) ? array( 'HYPERDB_VERSION' ) : array() ) );
		foreach ( $keys as $key ) {
			if ( defined( $key ) && is_string( constant( $key ) ) && preg_match( '/^\d{1,4}(?:\.\d{1,4}){1,3}$/D', constant( $key ) ) ) {
				return constant( $key );
			}
		}
		return '';
	}

	/** No query, connection details or user input in the saved fingerprint. */
	public static function fingerprint( $db ): string {
		$file = defined( 'WP_CONTENT_DIR' ) ? WP_CONTENT_DIR . '/db.php' : '';
		$stamp = $file && function_exists( 'is_file' ) && is_file( $file ) && function_exists( 'filemtime' ) ? @filemtime( $file ) : 0;
		return hash( 'sha256', implode( '|', array(
			is_object( $db ) ? get_class( $db ) : '', $stamp, self::adapter( $db ), self::banner( $db ),
			DatabaseRouting::sqlite( $db ), DatabaseRouting::alternate( $db ), DatabaseRouting::standard( $db ),
			$db->options ?? '', defined( 'DB_NAME' ) ? DB_NAME : '', defined( 'DB_HOST' ) ? DB_HOST : '',
			defined( 'DB_USER' ) ? DB_USER : '', function_exists( 'is_multisite' ) && is_multisite(),
		) ) );
	}

	public static function identity( $db, string $version = '', string $comment = '' ): array {
		$native = DatabaseRouting::standard( $db );
		$sqlite = DatabaseRouting::sqlite( $db );
		$alt = DatabaseRouting::alternate( $db );
		$class = is_object( $db ) ? get_class( $db ) : '';
		$drop = defined( 'WP_CONTENT_DIR' ) && function_exists( 'is_file' ) && is_file( WP_CONTENT_DIR . '/db.php' );
		$routed = in_array( strtolower( $class ), array( 'hyperdb', 'ludicrousdb' ), true );
		$id = array(
			'class' => in_array( strtolower( $class ), array( 'wpdb', 'wp_sqlite_db', 'wp_sqlite_wpdb', 'sqlitedb', 'pg4wp', 'wpdb_pgsql', 'pg4wp\wpdb', 'hyperdb', 'ludicrousdb' ), true ) ? $class : 'unknown',
			'dropin' => $drop,
			'route' => $native ? 'standard' : ( $sqlite || $alt ? 'translated' : ( $routed ? 'routed' : ( $drop ? 'drop-in' : 'unknown' ) ) ),
			'adapter_version' => $native ? '' : self::adapter( $db ),
			'dialect' => $native ? 'mysql-compatible' : 'unknown',
			'indicator' => $sqlite && $alt ? 'conflict' : ( $sqlite ? 'SQLite' : $alt ),
			'vendor' => 'unverified', 'version' => '', 'phase' => 'unverified', 'reference' => '',
		);
		if ( ! $native || strlen( $version ) > 200 || strlen( $comment ) > 200 ) {
			return $id;
		}
		$banner = self::banner( $db );
		$maria = false !== stripos( $version, 'MariaDB' );
		$pattern = '/^(\d{1,3}\.\d{1,3}\.\d{1,3})(?:[-+.]|$)/D';
		if ( $maria ) {
			$version = preg_replace( '/^5\.5\.5-/', '', $version );
			$banner = preg_replace( '/^5\.5\.5-/', '', $banner );
		}
		if ( ! preg_match( $pattern, $version, $parts ) || ! preg_match( $pattern, $banner, $handshake ) || $parts[1] !== $handshake[1] ) {
			return $id;
		}
		if ( false !== stripos( $banner, 'MariaDB' ) && ! $maria ) {
			return $id;
		}
		$id['version'] = $parts[1];
		$signals = $banner . ' ' . $version . ' ' . $comment;
		if ( preg_match( '/tidb|aurora|vitess|oceanbase|proxy/i', $signals ) ) {
			$id['version'] = '';
			return $id;
		}
		if ( $maria && false !== stripos( $comment, 'MariaDB' ) && ! preg_match( '/mysql|percona/i', $signals ) ) {
			require_once dirname( __DIR__ ) . '/Diagnostics/class-lifecycle.php';
			$id['vendor'] = 'MariaDB';
			$id['reference'] = Lifecycle::REVIEWED;
			list( $major, $minor ) = array_map( 'intval', explode( '.', $parts[1] ) );
			$result = Lifecycle::database( array( 'major' => $major, 'minor' => $minor, 'mariadb_reported' => true ), new \DateTimeImmutable( 'now', new \DateTimeZone( 'UTC' ) ) );
			$id['phase'] = array( 'runtime_mariadb_eol' => 'ended', 'runtime_mariadb_maintained' => 'maintained' )[ $result[1] ] ?? 'unverified';
		} elseif ( false === stripos( $signals, 'mariadb' ) ) {
			if ( preg_match( '/^MySQL (Community|Enterprise) Server/i', $comment ) && false === stripos( $signals, 'percona' ) ) {
				$id['vendor'] = 'MySQL';
			} elseif ( preg_match( '/^Percona Server/i', $comment ) && false === stripos( $signals, 'mysql' ) ) {
				$id['vendor'] = 'Percona';
			}
		}
		return $id;
	}

	public static function label( array $id ): string {
		if ( ! in_array( $id['vendor'] ?? '', array( 'MariaDB', 'MySQL', 'Percona' ), true ) ) {
			return '';
		}
		$phases = array( 'maintained' => __( 'Community support active', 'site-internals' ), 'ended' => __( 'Community support ended', 'site-internals' ) );
		return $id['vendor'] . ' ' . $id['version'] . ' · ' . ( $phases[ $id['phase'] ] ?? __( 'Lifecycle unverified', 'site-internals' ) ) . ( $id['reference'] ? ' (' . $id['reference'] . ')' : '' );
	}

	private static function record( string $state, string $source, string $scope, string $reason ): array {
		$confidence = 'measured' === $state ? 'direct' : ( 'partial' === $state ? 'limited' : 'unverified' );
		return array( 'time' => time() ) + compact( 'state', 'source', 'scope', 'reason', 'confidence' );
	}

	public static function available( array $item ): ?bool {
		return 'measured' === $item['state'] ? true : ( in_array( $item['state'], array( 'denied', 'unsupported' ), true ) ? false : null );
	}

	/** Consume a single scalar. Never retain driver errors, identifiers or raw results. */
	private static function probe( $db, string $sql, string $source, string $scope, int $column = 0, bool $expect_one = false ): array {
		try {
			$value = $db->get_var( $sql, $column );
			$error = $db->last_error ?? '';
			if ( '' !== $error ) {
				$state = preg_match( '/denied|permission|privilege|not authorized/i', $error ) ? 'denied' : 'unknown';
				return self::record( $state, $source, $scope, 'query_failed' );
			}
			if ( is_scalar( $value ) && preg_match( '/^\d{1,20}$/D', (string) $value ) && ( ! $expect_one || '1' === (string) $value ) ) {
				return self::record( 'measured', $source, $scope, 'observed' ) + array( 'value' => (string) $value );
			}
		} catch ( \Throwable $error ) {
			return self::record( 'unknown', $source, $scope, 'driver_failure' );
		}
		return self::record( 'unknown', $source, $scope, 'missing_or_invalid' );
	}

	private static function signal( $db, string $sql ): string {
		try {
			$value = $db->get_var( $sql );
			return empty( $db->last_error ) && is_string( $value ) ? $value : '';
		} catch ( \Throwable $error ) {
			return '';
		}
	}

	public static function sample( $db ): array {
		$out = array( 'identity' => self::identity( $db ) );
		$native = DatabaseRouting::standard( $db );
		foreach ( array( 'read', 'tables', 'indexes', 'grant_metadata', 'connections', 'uptime', 'monitor', 'maintenance', 'transactions', 'locks', 'create', 'alter', 'drop', 'insert', 'update', 'delete', 'check', 'analyze', 'optimize', 'repair', 'cleanup' ) as $key ) {
			$out[ $key ] = self::record( $native ? 'skipped' : 'unsupported', 'route', 'connection', $native ? 'read_only_scan' : 'native_probe_unavailable' );
		}
		if ( DatabaseRouting::limited( $db ) || ! is_object( $db ) || ! method_exists( $db, 'get_var' ) || ! method_exists( $db, 'suppress_errors' ) ) {
			return $out;
		}
		try {
			$previous = $db->suppress_errors( true );
		} catch ( \Throwable $error ) {
			return $out;
		}
		try {
			$out['read'] = self::probe( $db, 'SELECT 1', 'select', 'connection', 0, true );
			if ( ! $native ) {
				return $out;
			}
			$version = self::signal( $db, 'SELECT VERSION()' );
			$comment = self::signal( $db, 'SELECT @@version_comment' );
			$out['identity'] = self::identity( $db, (string) $version, (string) $comment );
			$out['tables'] = self::probe( $db, $db->prepare( 'SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = %s LIMIT 1', $db->options ), 'tables', 'site_options', 0, true );
			$out['indexes'] = self::probe( $db, $db->prepare( 'SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = %s LIMIT 1', $db->options ), 'statistics', 'site_options', 0, true );
			$out['connections'] = self::probe( $db, "SHOW GLOBAL STATUS LIKE 'Threads_connected'", 'global_status', 'server', 1 );
			$out['uptime'] = self::probe( $db, "SHOW GLOBAL STATUS LIKE 'Uptime'", 'global_status', 'server', 1 );
			$count = (int) self::available( $out['connections'] ) + (int) self::available( $out['uptime'] );
			$out['monitor'] = self::record( array( 'unknown', 'partial', 'measured' )[ $count ], 'global_status', 'server', 'metric_coverage' );
			$out['transactions'] = self::probe( $db, "SELECT 1 FROM information_schema.ENGINES WHERE ENGINE = 'InnoDB' AND TRANSACTIONS = 'YES' AND SUPPORT IN ('YES','DEFAULT') LIMIT 1", 'engines', 'innodb', 0, true );
			if ( DatabaseRouting::maintenance( $db ) ) {
				$out['maintenance'] = self::record( 'skipped', 'policy', 'site', 'requires_live_validation' );
			} else {
				$out['maintenance'] = self::record( 'unsupported', 'policy', 'site', 'platform_restriction' );
			}
			self::privileges( $db, $out );
		} catch ( \Throwable $error ) {
			// Preserve independently completed observations.
		} finally {
			$db->suppress_errors( $previous );
		}
		return $out;
	}

	/** Positive schema grants are hints only. Global grants, roles and table policy can differ. */
	private static function privileges( $db, array &$out ): void {
		$rows = $db->get_col( "SELECT PRIVILEGE_TYPE FROM information_schema.SCHEMA_PRIVILEGES WHERE TABLE_SCHEMA = DATABASE() AND REPLACE(GRANTEE, CHAR(39), '') = CURRENT_USER() AND PRIVILEGE_TYPE IN ('CREATE','ALTER','DROP','INSERT','UPDATE','DELETE','LOCK TABLES','SELECT') LIMIT 8" );
		$valid = is_array( $rows ) && empty( $db->last_error );
		$denied = ! $valid && preg_match( '/denied|permission|privilege|not authorized/i', $db->last_error ?? '' );
		$out['grant_metadata'] = self::record( $valid ? 'measured' : ( $denied ? 'denied' : 'unknown' ), 'schema_privileges', 'database', $valid ? 'query_completed' : 'query_failed' );
		foreach ( array(
			'create' => array( 'CREATE' ), 'alter' => array( 'ALTER' ), 'drop' => array( 'DROP' ),
			'insert' => array( 'INSERT' ), 'update' => array( 'UPDATE' ), 'delete' => array( 'DELETE' ),
			'locks' => array( 'LOCK TABLES' ), 'check' => array( 'SELECT' ), 'cleanup' => array( 'DELETE', 'SELECT' ),
			'analyze' => array( 'SELECT', 'INSERT' ), 'optimize' => array( 'SELECT', 'INSERT' ), 'repair' => array( 'SELECT', 'INSERT' ),
		) as $key => $needed ) {
			$hint = $valid && ! array_diff( $needed, $rows );
			$out[ $key ] = self::record( $hint ? 'partial' : 'unknown', 'schema_privileges', 'database', $hint ? 'grant_only' : 'effective_permission_unknown' );
		}
	}

	public static function combine( array $first, array $last ): array {
		if ( ! $last ) {
			return array();
		}
		if ( ( $first['identity'] ?? null ) !== $last['identity'] ) {
			$last['identity'] = array( 'vendor' => 'unverified', 'phase' => 'unverified', 'indicator' => 'conflict' );
		}
		foreach ( $last as $key => $item ) {
			if ( 'identity' !== $key && ( $first[ $key ]['state'] ?? '' ) !== $item['state'] ) {
				$last[ $key ] = self::record( 'partial', $item['source'], $item['scope'], 'inconsistent_samples' );
			}
		}
		return $last;
	}
}
