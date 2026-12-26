<?php
/**
 * Stream authenticated retained report formats without accumulating a report in browser memory.
 *
 * @package SiteInternals
 */
namespace UIBMS\WPInternals\Inspector;

if ( ! defined( 'ABSPATH' ) ) { exit; }

final class InspectionExport {
    const FORMATS = array( 'jsonl' => 'application/x-ndjson', 'json' => 'application/json', 'csv' => 'text/csv', 'markdown' => 'text/markdown', 'html' => 'text/html' );
    const FIELDS = array( 'category', 'level', 'status', 'documented', 'basis', 'type', 'code', 'message', 'file', 'line', 'column', 'profiles', 'evidence' );

    private static function json( $value ): string {
        $json = wp_json_encode( $value, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE );
        if ( ! is_string( $json ) ) { throw new InspectionReportFailure( 'storage_report_data' ); }
        return $json;
    }

    private static function value( $value ): string {
        return is_array( $value ) || is_bool( $value ) ? self::json( $value ) : (string) $value;
    }

    private static function csv( array $cells ): string {
        return implode( ',', array_map( static function ( $value ) {
            $s = self::value( $value );
            if ( preg_match( '/^(?:[\s\x{FEFF}]*[=+\-@]|[\t\r\n])/u', $s ) ) { $s = "'" . $s; }
            return '"' . str_replace( '"', '""', $s ) . '"';
        }, $cells ) ) . "\r\n";
    }

    private static function html( $value ): string {
        return htmlspecialchars( self::value( $value ), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' );
    }

    private static function md( $value ): string {
        // Escape HTML and table delimiters in Markdown evidence; no executable links or images.
        return str_replace( array( "\\", '|', '<', '>', '[', ']', "\r", "\n" ), array( '\\\\', '\\|', '&lt;', '&gt;', '\\[', '\\]', '', ' ' ), self::value( $value ) );
    }

    /** Caller owns a verified private descriptor. Only the committed extent is read. */
    public static function stream( $handle, int $bytes, string $format, array $meta, callable $emit ): void {
        if ( ! in_array( $format, array( 'json', 'csv', 'markdown', 'html' ), true ) || $bytes < 0 || ! is_resource( $handle ) ) {
            throw new InspectionReportFailure( 'storage_report_data' );
        }
        $keys = array_keys( $meta );
        $values = array_values( $meta );
        if ( 'json' === $format ) {
            $emit( substr( self::json( $meta ), 0, -1 ) . ',"findings":[' );
        } elseif ( 'csv' === $format ) {
            $emit( "\xEF\xBB\xBF" . self::csv( array_merge( array( 'record_type' ), $keys, self::FIELDS ) ) );
            $emit( self::csv( array_merge( array( 'summary' ), $values, array_fill( 0, count( self::FIELDS ), '' ) ) ) );
        } elseif ( 'html' === $format ) {
            $emit( '<!doctype html><html lang="en"><meta charset="utf-8"><meta http-equiv="Content-Security-Policy" content="default-src &apos;none&apos;"><title>Plugin inspection</title><h1>Plugin inspection</h1><dl>' );
            foreach ( $meta as $key => $value ) { $emit( '<dt>' . self::html( $key ) . '</dt><dd>' . self::html( $value ) . '</dd>' ); }
            $emit( '</dl><table><thead><tr>' . implode( '', array_map( static function ( $key ) { return '<th>' . self::html( $key ) . '</th>'; }, self::FIELDS ) ) . '</tr></thead><tbody>' );
        } else {
            $emit( "# Plugin inspection\n\n" );
            foreach ( $meta as $key => $value ) { $emit( '- ' . self::md( $key ) . ': ' . self::md( $value ) . "\n" ); }
            $emit( "\n| " . implode( ' | ', self::FIELDS ) . " |\n| " . implode( ' | ', array_fill( 0, count( self::FIELDS ), '---' ) ) . " |\n" );
        }
        $count = 0;
        $errors = 0;
        while ( $bytes > 0 ) {
            $line = '';
            do {
                $part = @fgets( $handle, min( 65536, $bytes ) + 1 );
                if ( ! is_string( $part ) || '' === $part ) { throw new InspectionReportFailure( 'storage_report_lost' ); }
                $bytes -= strlen( $part );
                $line .= $part;
            } while ( $bytes > 0 && "\n" !== substr( $part, -1 ) );
            if ( "\n" !== substr( $line, -1 ) ) { throw new InspectionReportFailure( 'storage_report_data' ); }
            $row = json_decode( $line, true, 16 );
            if ( ! is_array( $row ) || ! in_array( $row['type'] ?? null, array( 'error', 'warning' ), true ) ) { throw new InspectionReportFailure( 'storage_report_data' ); }
            $cells = array();
            foreach ( self::FIELDS as $key ) { $cells[] = $row[$key] ?? ''; }
            if ( 'json' === $format ) { $emit( ( $count ? ',' : '' ) . self::json( $row ) ); }
            elseif ( 'csv' === $format ) { $emit( self::csv( array_merge( array( 'finding' ), array_fill( 0, count( $keys ), '' ), $cells ) ) ); }
            elseif ( 'html' === $format ) { $emit( '<tr>' . implode( '', array_map( static function ( $v ) { return '<td>' . self::html( $v ) . '</td>'; }, $cells ) ) . '</tr>' ); }
            else { $emit( '| ' . implode( ' | ', array_map( array( self::class, 'md' ), $cells ) ) . " |\n" ); }
            ++$count;
            $errors += (int) ( 'error' === $row['type'] );
        }
        if ( $errors !== $meta['errors'] || $count !== $meta['errors'] + $meta['warnings'] ) { throw new InspectionReportFailure( 'storage_report_data' ); }
        if ( 'json' === $format ) { $emit( '],"export_complete":true}' ); }
        elseif ( 'csv' === $format ) { $emit( self::csv( array_merge( array( 'complete' ), $values, array_fill( 0, count( self::FIELDS ), '' ) ) ) ); }
        elseif ( 'html' === $format ) { $emit( '</tbody></table><p>Export complete.</p></html>' ); }
        else { $emit( "\nExport complete.\n" ); }
    }
}
