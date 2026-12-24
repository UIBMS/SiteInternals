<?php
/**
 * Date display definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

if (!defined( 'ABSPATH' )) {
exit;
}

/** Presentation only: canonical UTC records and Unix instants are never rewritten. */
final class DateDisplay
{
    /**
     * Instant.
     *
     * @param mixed $value Value.
     * @return int|null
     */
    private static function instant($value): ?int
    {
        if (is_int( $value )) {
return $value>0?$value:null;
        }
        if (is_float( $value )) {
return is_finite( $value )&&$value>=1&&$value<PHP_INT_MAX?(int) floor( $value ):null;
        }
        if (!is_string( $value )||!preg_match( '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}(?: UTC)?$/D',$value )) {
return null;
        }
        $raw=substr( $value,0,19 );
        $date=\DateTimeImmutable::createFromFormat( '!Y-m-d H:i:s',$raw,new \DateTimeZone( 'UTC' ) );
        return $date&&$date->format( 'Y-m-d H:i:s' )===$raw?$date->getTimestamp():null;
    }
    /**
     * Format.
     *
     * @param mixed $value Value.
     * @return string
     */
    public static function format($value): string
    {
        $at=self::instant( $value );
        return null === $at?__( 'Not recorded','site-internals' ):wp_date( get_option( 'date_format' ).' '.get_option( 'time_format' ),$at );
    }
    /**
     * Clock.
     *
     * @param mixed $value Value.
     * @return string
     */
    public static function clock($value): string
    {
        $at=self::instant( $value );
        return null === $at?__( 'Not recorded','site-internals' ):wp_date( get_option( 'time_format' ),$at );
    }
    /**
     * Calendar.
     *
     * @param mixed $value Value.
     * @return string
     */
    public static function calendar($value): string
    {
        if (!is_int( $value )||$value<10000101) {
return __( 'Unknown','site-internals' );
        }
        $raw=sprintf( '%04d-%02d-%02d',intdiv( $value,10000 ),intdiv( $value%10000,100 ),$value%100 );
        $utc=new \DateTimeZone( 'UTC' );
        $date=\DateTimeImmutable::createFromFormat( '!Y-m-d',$raw,$utc );
        return $date&&$date->format( 'Y-m-d' )===$raw?wp_date( get_option( 'date_format' ),$date->getTimestamp(),$utc ):__( 'Unknown','site-internals' );
    }
}
