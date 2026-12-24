<?php
/**
 * Client address definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Security;

if (!defined( 'ABSPATH' )) {
exit;
}
require_once dirname( __DIR__ ).'/Support/class-requestinput.php';
use UIBMS\WPInternals\Support\RequestInput;

/** Select the direct server peer explicitly, or a verified Cloudflare edge.
 * Never trust forwarded headers from an unverified source. No frontend HTTP. */
final class ClientAddress
{
    const TTL=2592000;
    /**
     * Valid.
     *
     * @param mixed $config Config.
     * @return bool
     */
    public static function valid($config): bool
    {
        if (!is_array( $config )||!in_array( $config['mode']??null,array('none','direct','cloudflare'),true )) {
return false;
        }
        if ('cloudflare' !== $config['mode']) {
return array('mode'=>$config['mode']) === $config;
        }
        if (!is_int( $config['expires']??null )||!is_array( $config['ranges']??null )||!$config['ranges']||count( $config['ranges'] )>100) {
return false;
        }
        foreach ($config['ranges'] as $range) {
if (!self::cidr( $range )) {
return false;
        }
        }
        return true;
    }
    /**
     * Cidr.
     *
     * @param mixed $range Range.
     * @return array|null
     */
    private static function cidr($range): ?array
    {
        if (!is_string( $range )||strlen( $range )>50||!preg_match( '~\A([0-9a-fA-F:.]+)/([0-9]{1,3})\z~D',$range,$m )) {
return null;
        }
        $ip=filter_var( $m[1],FILTER_VALIDATE_IP,FILTER_FLAG_NO_PRIV_RANGE|FILTER_FLAG_NO_RES_RANGE );
        if (false === $ip) {
return null;
        }
        $packed=inet_pton( $ip );
$bits=(int) $m[2];
        // No broad wildcard or network that could vouch for arbitrary peers.
        return false !== $packed&&$bits>=(strlen( $packed )===4?8:16)&&$bits<=strlen( $packed )*8?array($packed,$bits):null;
    }
    /**
     * Within.
     *
     * @param string $ip Ip.
     * @param string $range Range.
     * @return bool
     */
    private static function within(string $ip,string $range): bool
    {
        $network=self::cidr( $range );
$packed=inet_pton( $ip );
        if (!$network||false === $packed||strlen( $packed )!==strlen( $network[0] )) {
return false;
        }
        list($base,$bits)=$network;
$whole=intdiv( $bits,8 );
$rest=$bits%8;
        if (substr( $packed,0,$whole )!==substr( $base,0,$whole )) {
return false;
        }
        return !$rest||((ord( $packed[$whole] )^ord( $base[$whole] ))&(255<<(8-$rest)))===0;
    }
    /**
     * Configure.
     *
     * @param string $mode Mode.
     * @return array|null
     */
    public static function configure(string $mode): ?array
    {
        if (in_array( $mode,array('none','direct'),true )) {
return array('mode'=>$mode);
        }
        if ('cloudflare' !== $mode) {
return null;
        }
        // Only the explicit admin action fetches the fixed public Cloudflare list.
        $response=wp_safe_remote_get( 'https://api.cloudflare.com/client/v4/ips',array('timeout'=>4,'redirection'=>0,'sslverify'=>true,'limit_response_size'=>32768) );
        if (is_wp_error( $response )||wp_remote_retrieve_response_code( $response )!==200) {
return null;
        }
        $data=json_decode( wp_remote_retrieve_body( $response ),true,5 );
        $v4=$data['result']['ipv4_cidrs']??null;
$v6=$data['result']['ipv6_cidrs']??null;
        if (($data['success']??false)!==true||!is_array( $v4 )||!is_array( $v6 )||!$v4||!$v6||count( $v4 )+count( $v6 )>100) {
return null;
        }
        foreach ($v4 as $r) {
if (!self::cidr( $r )||strlen( self::cidr( $r )[0] )!==4) {
return null;
        }
        }
        foreach ($v6 as $r) {
if (!self::cidr( $r )||strlen( self::cidr( $r )[0] )!==16) {
return null;
        }
        }
        return array('mode'=>'cloudflare','expires'=>time()+self::TTL,'ranges'=>array_values( array_merge( $v4,$v6 ) ));
    }
    /**
     * Ready.
     *
     * @param array $config Config.
     * @return bool
     */
    public static function ready(array $config): bool
    {
        return self::valid( $config )&&('direct' === $config['mode']||('cloudflare' === $config['mode']&&$config['expires']>time()&&$config['expires']<=time()+self::TTL));
    }
    /**
     * Address.
     *
     * @param array $config Config.
     * @return string|null
     */
    public static function address(array $config): ?string
    {
        if (!self::ready( $config )) {
return null;
        }
        $peer=RequestInput::server( 'REMOTE_ADDR','' );
        if (!is_string( $peer )||!filter_var( $peer,FILTER_VALIDATE_IP )) {
return null;
        }
        if ('direct' === $config['mode']) {
return $peer;
        }
        foreach ($config['ranges'] as $range) {
if (self::within( $peer,$range )) {
            $client=RequestInput::server( 'HTTP_CF_CONNECTING_IP','' );
            return is_string( $client )&&filter_var( $client,FILTER_VALIDATE_IP,FILTER_FLAG_NO_PRIV_RANGE|FILTER_FLAG_NO_RES_RANGE )?$client:null;
        }
        }
        // Untrusted peer, missing header, or expired range list: do not group
        // everybody behind a shared proxy or accept an attacker-supplied header.
        return null;
    }
}
