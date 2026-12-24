<?php
/**
 * Database text definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

if (!defined( 'ABSPATH' )) {
    exit;
}

/**
 * Database text class.
 */
final class DatabaseText
{
    /**
     * Title.
     *
     * @param string $id Id.
     * @return string
     */
    public static function title(string $id): string
    {
        $titles = array(
            'database.version' => __( 'Database server version', 'site-internals' ),
            'database.connection' => __( 'Database connection', 'site-internals' ),
            'database.tables' => __( 'Core table structure and size', 'site-internals' ),
            'database.options' => __( 'Options and autoload payload', 'site-internals' ),
            'database.transients' => __( 'Expired transient markers', 'site-internals' ),
            'database.revisions' => __( 'Post revisions', 'site-internals' ),
        );
        return $titles[$id] ?? __( 'Recorded database check', 'site-internals' );
    }

    /**
     * Description.
     *
     * @param array $finding Finding.
     * @return string
     */
    public static function description(array $finding): string
    {
        $e = json_decode( $finding['evidence'], true );
        $e = is_array( $e ) ? $e : array();
        switch ($finding['code']) {
            case 'database_version_observed':
                return sprintf(
                    TextCatalog::get( 'Reported server: %1$s %2$d.%3$d.%4$d. This is a version observation, not an upgrade or security assessment.' ),
                    !empty( $e['mariadb_reported'] ) ? __( 'MariaDB', 'site-internals' ) : __( 'MySQL-compatible', 'site-internals' ),
                    $e['major'] ?? 0,
                    $e['minor'] ?? 0,
                    $e['patch'] ?? 0
                );
            case 'database_connection_observed':
                return sprintf(
                    TextCatalog::get( 'A simple query completed in %s ms. This includes local query overhead, not connection establishment or a workload benchmark.' ),
                    number_format_i18n( $e['round_trip_ms'] ?? 0, 3 )
                );
            case 'database_tables_observed':
            case 'database_tables_partial':
                return sprintf(
                    TextCatalog::get( 'Visible site core tables: %1$d of %2$d. Reported data and index size: %3$s, for tables with available estimates only. Missing or hidden metadata is not proof of missing tables. Review engine and collation differences before considering changes.' ),
                    $e['visible_tables'] ?? 0,
                    $e['expected_tables'] ?? 0,
                    size_format( $e['estimated_data_index_bytes'] ?? 0, 1 )
                );
            case 'database_options_observed':
                return sprintf(
                    TextCatalog::get( 'Inspected %1$d recent option rows. Autoload payload in these rows: %2$s; largest observed option: %3$s. These are stored byte measurements, not PHP memory usage. If the sample limit was reached, totals may be incomplete. Review large settings without deleting them blindly.' ),
                    $e['sampled_rows'] ?? 0,
                    size_format( $e['autoload_bytes'] ?? 0, 1 ),
                    size_format( $e['largest_option_bytes'] ?? 0, 1 )
                );
            case 'database_transients_observed':
                return sprintf(
                    TextCatalog::get( 'Found %1$d expired database timeout markers among %2$d recent option rows. A marker does not prove a corresponding value exists or that deletion is safe. External-cache and network transients are not inspected. No cleanup was performed.' ),
                    $e['expired_markers'] ?? 0,
                    $e['sampled_rows'] ?? 0
                );
            case 'database_revisions_observed':
                return sprintf(
                    TextCatalog::get( 'Found %1$d revision rows among %2$d recent post rows, including autosaves. If the sample limit was reached, this is not a site-wide count. Revisions support recovery; no deletion is recommended solely from this count.' ),
                    $e['revisions'] ?? 0,
                    $e['sampled_rows'] ?? 0
                );
            case 'database_read_restricted':
                return __( 'The required database read was denied or unavailable. Review database permissions with your host; no raw SQL errors are recorded.', 'site-internals' );
            case 'database_measurement_unknown':
                return __( 'The database measurement could not be interpreted reliably. No healthy conclusion is inferred from missing data.', 'site-internals' );
        }
        return '';
    }
}
