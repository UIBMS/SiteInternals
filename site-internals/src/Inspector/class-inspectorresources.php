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

final class InspectorResources {
    const OPTION = 'wpi_inspector_resources';
    const MIB = 1048576;
    const MIN_MEMORY_MIB = 32;
    const AUTOMATIC_UNLIMITED_HOST_MIB = 128;
    const DEFAULTS = array( 'memory_mib' => 0, 'report_mib' => 0 );
    const REPORT_FAULTS = array( 'storage_report', 'storage_report_path', 'storage_report_lost', 'storage_report_io', 'storage_report_data', 'storage_report_budget', 'limited' );

    /** Largest whole MiB representable on the installed PHP runtime. */
    public static function maximum_mib(): int {
        return intdiv( PHP_INT_MAX, self::MIB );
    }

    /** Strict integer parsing; zero means automatic memory / unlimited report. */
    public static function parse( array $input ): ?array {
        $result = array();
        foreach ( self::DEFAULTS as $key => $default ) {
            $value = $input[ $key ] ?? null;
            if ( ! is_int( $value ) && ( ! is_string( $value ) || ! preg_match( '/\A(?:0|[1-9][0-9]*)\z/D', $value ) ) ) {
                return null;
            }
            $digits = (string) $value;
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
        return $result;
    }

    /** Invalid or missing persisted data falls back to safe, historical defaults. */
    public static function read(): array {
        $saved = get_option( self::OPTION, self::DEFAULTS );
        return is_array( $saved ) ? ( self::parse( $saved ) ?? self::DEFAULTS ) : self::DEFAULTS;
    }

    /** Persist only validated values using the native, non-autoloaded site option. */
    public static function save( array $value ): bool {
        if ( ! self::valid_snapshot( $value ) ) {
            return false;
        }
        if ( get_option( self::OPTION, self::DEFAULTS ) !== $value ) {
            update_option( self::OPTION, $value, false );
        }
        return get_option( self::OPTION, self::DEFAULTS ) === $value;
    }

    /** Validate new snapshots without invalidating existing jobs or reports. */
    public static function valid_snapshot( $value ): bool {
        return is_array( $value ) && self::parse( $value ) === $value;
    }

    /** No PHP ini mutation; the actual finite host ceiling always wins. */
    public static function available_memory( int $limit, int $usage, int $memory_mib ): int {
        $configured = $memory_mib * self::MIB;
        if ( PHP_INT_MAX === $limit ) {
            return 0 === $configured ? self::AUTOMATIC_UNLIMITED_HOST_MIB * self::MIB : $configured;
        }
        $remaining = max( 0, $limit - $usage );
        return 0 === $configured ? $remaining : min( $remaining, $configured );
    }
}
