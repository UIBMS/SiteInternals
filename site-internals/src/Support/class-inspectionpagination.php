<?php
/**
 * Inspection pagination definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Support;

if (!defined( 'ABSPATH' )) {
exit;
}

/** Presentation defaults and the server-side page-size contract. */
final class InspectionPagination
{
    const DEFAULT_SIZE=5;
    const SIZES=array(5,10,20,50);

    /**
     * Valid.
     *
     * @param mixed $size Size.
     * @return bool
     */
    public static function valid($size): bool
    {
return is_int( $size )&&in_array( $size,self::SIZES,true );}

    /**
     * Normalize.
     *
     * @param mixed $size Size.
     * @return int
     */
    public static function normalize($size): int
    {
return self::valid( $size )?$size:self::DEFAULT_SIZE;}
}
