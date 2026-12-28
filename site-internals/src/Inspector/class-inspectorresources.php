<?php
/**
 * Site-owned Inspector resource preferences; loaded only for inspection/settings.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Inspector;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Validate and persist site-wide resource preferences for the Plugin Inspector. */
final class InspectorResources {
	const OPTION                       = 'wpi_inspector_resources';
	const MIB                          = 1048576;
	const MIN_MEMORY_MIB               = 32;
	const AUTOMATIC_UNLIMITED_HOST_MIB = 128;
	const CACHE_MAX_MINUTES            = 60; // Existing maximum cache reuse and pruning horizon.
	const CACHE_DEFAULT_MINUTES        = self::CACHE_MAX_MINUTES;
	const CACHE_CHOICES                = array( 0, 15, 30, self::CACHE_MAX_MINUTES );
	const DEFAULTS                     = array(
		'memory_mib'    => 0,
		'report_mib'    => 0,
		'cache_minutes' => self::CACHE_DEFAULT_MINUTES,
	);
	const REPORT_FAULTS                = array( 'storage_report', 'storage_report_path', 'storage_report_lost', 'storage_report_io', 'storage_report_data', 'storage_report_budget', 'limited' );

	/** Largest whole MiB representable on the installed PHP runtime. */
	public static function maximum_mib(): int {
		return intdiv( PHP_INT_MAX, self::MIB );
	}

	/**
	 * Strict integer parsing; zero means automatic memory / unlimited report.
	 *
	 * @param array $input                  Submitted or stored resource preferences.
	 * @param int   $previous_cache_minutes Prior cache duration for legacy forms.
	 * @return array|null Validated preferences, or null for malformed input.
	 */
	public static function parse( array $input, int $previous_cache_minutes = self::CACHE_DEFAULT_MINUTES ): ?array {
		$result = array();
		foreach ( array( 'memory_mib', 'report_mib' ) as $key ) {
			$value = $input[ $key ] ?? null;
			if ( ! is_int( $value ) && ( ! is_string( $value ) || ! preg_match( '/\A(?:0|[1-9][0-9]*)\z/D', $value ) ) ) {
				return null;
			}
			$digits  = (string) $value;
			$maximum = (string) self::maximum_mib();
			if ( strlen( $digits ) > strlen( $maximum ) || ( strlen( $digits ) === strlen( $maximum ) && strcmp( $digits, $maximum ) > 0 ) ) {
				return null;
			}
			$number = (int) $value;
			if ( $number < 0 || ( 'memory_mib' === $key && 0 !== $number && $number < self::MIN_MEMORY_MIB ) ) {
				return null;
			}
			$result[ $key ] = $number;
		}
		// Old forms and stored preferences did not have this field.
		$cache = array_key_exists( 'cache_minutes', $input ) ? $input['cache_minutes'] : $previous_cache_minutes;
		if ( ! is_int( $cache ) && ! is_string( $cache ) ) {
			return null;
		}
		$choice = array_search( (string) $cache, array_map( 'strval', self::CACHE_CHOICES ), true );
		if ( false === $choice ) {
			return null;
		}
		$result['cache_minutes'] = self::CACHE_CHOICES[ $choice ];
		return $result;
	}

	/** Invalid or missing persisted data falls back to safe, historical defaults. */
	public static function read(): array {
		$saved = get_option( self::OPTION, self::DEFAULTS );
		if ( ! is_array( $saved ) ) {
			return self::DEFAULTS;
		}
		$parsed = self::parse( $saved );
		if ( null !== $parsed ) {
			return $parsed;
		}
		// A malformed new cache field must not discard valid existing budgets.
		unset( $saved['cache_minutes'] );
		return self::parse( $saved ) ?? self::DEFAULTS;
	}

	/**
	 * Persist only validated values using the native, non-autoloaded site option.
	 *
	 * @param array $value Validated resource preferences.
	 * @return bool Whether the saved value matches.
	 */
	public static function save( array $value ): bool {
		if ( self::parse( $value ) !== $value ) {
			return false;
		}
		if ( get_option( self::OPTION, self::DEFAULTS ) !== $value ) {
			update_option( self::OPTION, $value, false );
		}
		return get_option( self::OPTION, self::DEFAULTS ) === $value;
	}

	/**
	 * Validate new snapshots without invalidating existing jobs or reports.
	 *
	 * @param mixed $value Resource snapshot.
	 * @return bool Whether the snapshot matches the supported schema.
	 */
	public static function valid_snapshot( $value ): bool {
		if ( ! is_array( $value ) ) {
			return false;
		}
		$parsed = self::parse( $value );
		if ( null === $parsed ) {
			return false;
		}
		// Jobs started before COM-03 keep their original one-hour reuse policy.
		if ( ! array_key_exists( 'cache_minutes', $value ) ) {
			unset( $parsed['cache_minutes'] );
		}
		return $parsed === $value;
	}

	/**
	 * No PHP ini mutation; the actual finite host ceiling always wins.
	 *
	 * @param int $limit      Host memory limit in bytes.
	 * @param int $usage      Current memory usage in bytes.
	 * @param int $memory_mib Configured memory headroom in MiB.
	 * @return int Available memory in bytes.
	 */
	public static function available_memory( int $limit, int $usage, int $memory_mib ): int {
		$configured = $memory_mib * self::MIB;
		if ( PHP_INT_MAX === $limit ) {
			return 0 === $configured ? self::AUTOMATIC_UNLIMITED_HOST_MIB * self::MIB : $configured;
		}
		$remaining = max( 0, $limit - $usage );
		return 0 === $configured ? $remaining : min( $remaining, $configured );
	}
}
