<?php
namespace UIBMS\WPInternals\Security;
if (!defined('ABSPATH')) exit;
require_once dirname(__DIR__).'/Support/RequestInput.php';
use UIBMS\WPInternals\Support\RequestInput;

/** Select the direct server peer explicitly, or a verified Cloudflare edge.
 * Never trust forwarded headers from an unverified source. No frontend HTTP. */
final class ClientAddress
{
    const TTL=2592000;
    public static function valid($config): bool
    {
        if(!is_array($config)||!in_array($config['mode']??null,array('none','direct','cloudflare'),true))return false;
        if($config['mode']!=='cloudflare')return $config===array('mode'=>$config['mode']);
        if(!is_int($config['expires']??null)||!is_array($config['ranges']??null)||!$config['ranges']||count($config['ranges'])>100)return false;
        foreach($config['ranges'] as $range)if(!self::cidr($range))return false;
        return true;
    }
    private static function cidr($range): ?array
    {
        if(!is_string($range)||strlen($range)>50||!preg_match('~\A([0-9a-fA-F:.]+)/([0-9]{1,3})\z~D',$range,$m))return null;
        $ip=filter_var($m[1],FILTER_VALIDATE_IP,FILTER_FLAG_NO_PRIV_RANGE|FILTER_FLAG_NO_RES_RANGE);
        if($ip===false)return null;
        $packed=inet_pton($ip);$bits=(int)$m[2];
        // No broad wildcard or network that could vouch for arbitrary peers.
        return $packed!==false&&$bits>=(strlen($packed)===4?8:16)&&$bits<=strlen($packed)*8?array($packed,$bits):null;
    }
    private static function within(string $ip,string $range): bool
    {
        $network=self::cidr($range);$packed=inet_pton($ip);
        if(!$network||$packed===false||strlen($packed)!==strlen($network[0]))return false;
        list($base,$bits)=$network;$whole=intdiv($bits,8);$rest=$bits%8;
        if(substr($packed,0,$whole)!==substr($base,0,$whole))return false;
        return !$rest||((ord($packed[$whole])^ord($base[$whole]))&(255<<(8-$rest)))===0;
    }
    public static function configure(string $mode): ?array
    {
        if(in_array($mode,array('none','direct'),true))return array('mode'=>$mode);
        if($mode!=='cloudflare')return null;
        // Only the explicit admin action fetches the fixed public Cloudflare list.
        $response=wp_safe_remote_get('https://api.cloudflare.com/client/v4/ips',array('timeout'=>4,'redirection'=>0,'sslverify'=>true,'limit_response_size'=>32768));
        if(is_wp_error($response)||wp_remote_retrieve_response_code($response)!==200)return null;
        $data=json_decode(wp_remote_retrieve_body($response),true,5);
        $v4=$data['result']['ipv4_cidrs']??null;$v6=$data['result']['ipv6_cidrs']??null;
        if(($data['success']??false)!==true||!is_array($v4)||!is_array($v6)||!$v4||!$v6||count($v4)+count($v6)>100)return null;
        foreach($v4 as $r)if(!self::cidr($r)||strlen(self::cidr($r)[0])!==4)return null;
        foreach($v6 as $r)if(!self::cidr($r)||strlen(self::cidr($r)[0])!==16)return null;
        return array('mode'=>'cloudflare','expires'=>time()+self::TTL,'ranges'=>array_values(array_merge($v4,$v6)));
    }
    public static function ready(array $config): bool
    {
        return self::valid($config)&&($config['mode']==='direct'||($config['mode']==='cloudflare'&&$config['expires']>time()&&$config['expires']<=time()+self::TTL));
    }
    public static function address(array $config): ?string
    {
        if(!self::ready($config))return null;
        $peer=RequestInput::server('REMOTE_ADDR','');
        if(!is_string($peer)||!filter_var($peer,FILTER_VALIDATE_IP))return null;
        if($config['mode']==='direct')return $peer;
        foreach($config['ranges'] as $range)if(self::within($peer,$range)){
            $client=RequestInput::server('HTTP_CF_CONNECTING_IP','');
            return is_string($client)&&filter_var($client,FILTER_VALIDATE_IP,FILTER_FLAG_NO_PRIV_RANGE|FILTER_FLAG_NO_RES_RANGE)?$client:null;
        }
        // Untrusted peer, missing header, or expired range list: do not group
        // everybody behind a shared proxy or accept an attacker-supplied header.
        return null;
    }
}
