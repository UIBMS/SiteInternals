<?php
/**
 * Advisory evidence definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Diagnostics;

if (!defined( 'ABSPATH' )) {
exit;
}

/** Fingerprint the bounded retained evidence, not the unretained HTTP response.
 * A local consistency check is not a signature or proof of authenticity. */
final class AdvisoryEvidence
{
    const ENGINE_VERSION='0.0.93';
    const ORIGINS=array('Wordfence','Patchstack','WPScan','CVE/NVD','EUVD','JVN','CISA');
    const PROVIDER='WPVulnerability';

    /**
     * Url.
     *
     * @param mixed $value Value.
     * @return bool
     */
    public static function url($value): bool
    {
        if (!is_string( $value )||strlen( $value )>512||preg_match( '/[\x00-\x20\x7f]/',$value )) {
return false;
        }
        $url=wp_parse_url( $value );
        return is_array( $url )&&($url['scheme']??'')==='https'&&!empty( $url['host'] )&&!isset( $url['user'] )&&!isset( $url['pass'] )&&!isset( $url['port'] );
    }
    /**
     * Valid.
     *
     * @param array $meta Meta.
     * @return bool
     */
    public static function valid(array $meta): bool
    {
        return array_keys( $meta )===array('id','engine','provider','hash')&&
            is_string( $meta['id'] )&&preg_match( '/\ACIID-[a-f0-9]{8}-[a-f0-9]{4}-4[a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12}\z/D',$meta['id'] )===1&&
            is_string( $meta['engine'] )&&preg_match( '/\A[0-9]{1,6}\.[0-9]{1,6}\.[0-9]{1,6}\z/D',$meta['engine'] )===1&&
            self::PROVIDER === $meta['provider']&&is_string( $meta['hash'] )&&preg_match( '/\A[a-f0-9]{64}\z/D',$meta['hash'] )===1;
    }
    /**
     * Fingerprint.
     *
     * @param string $key Key.
     * @param array  $record Record.
     * @throws \RuntimeException On failure.
     * @return string
     */
    private static function fingerprint(string $key,array $record): string
    {
        unset( $record['integrity']['hash'] );
        // The store uses the same JSON flags; normalized schema fixes field order.
        $payload=wp_json_encode( array('schema'=>1,'identity'=>$key,'evidence'=>$record),JSON_UNESCAPED_SLASHES|JSON_PRESERVE_ZERO_FRACTION );
        if (!is_string( $payload )) {
throw new \RuntimeException( 'Advisory evidence encoding failed' );
        }
        return hash( 'sha256',$payload );
    }
    /**
     * Seal.
     *
     * @param string $key Key.
     * @param array  $record Record.
     * @return array
     */
    public static function seal(string $key,array $record): array
    {
        $record['integrity']=array('id'=>'CIID-'.wp_generate_uuid4(),'engine'=>self::ENGINE_VERSION,'provider'=>self::PROVIDER,'hash'=>'');
        $record['integrity']['hash']=self::fingerprint( $key,$record );
        return $record;
    }
    /**
     * Status.
     *
     * @param string $key Key.
     * @param array  $record Record.
     * @return string
     */
    public static function status(string $key,array $record): string
    {
        if (!isset( $record['integrity'] )) {
return 'legacy';
        }
        if (!is_array( $record['integrity'] )||!self::valid( $record['integrity'] )) {
return 'mismatch';
        }
        try {
return hash_equals( $record['integrity']['hash'],self::fingerprint( $key,$record ) )?'verified':'mismatch';} catch (\Throwable $e) {
return 'mismatch';}
    }
}
