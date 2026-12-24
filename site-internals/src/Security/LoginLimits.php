<?php
namespace UIBMS\WPInternals\Security;

if (!defined( 'ABSPATH' )) {
exit;
}
require_once __DIR__.'/Policy.php';
require_once dirname( __DIR__ ).'/Support/RequestInput.php';
use UIBMS\WPInternals\Support\RequestInput;

/** Native interactive login only. No account lockout or trusted header guessing. */
final class LoginLimits
{
    private static $rules=array();
    private static $blocked=null;
    private static $client=array();
    public static function register(array $rules,array $state): void
    {
        if (!Policy::directPeer( $state )) {
return;
        }
        self::$client=$state['client'];
        self::$rules=$rules;
        add_filter( 'authenticate',array(self::class,'authenticate'),PHP_INT_MAX,1 );
        add_filter( 'wp_authenticate_user',array(self::class,'beforePassword'),1,1 );
        add_action( 'wp_login_failed',array(self::class,'failed'),10,2 );
    }
    private static function peer(): ?string
    {
        if (($GLOBALS['pagenow']??'')!=='wp-login.php'||RequestInput::server( 'REQUEST_METHOD','' )!=='POST'||(defined( 'XMLRPC_REQUEST' )&&XMLRPC_REQUEST)||(defined( 'REST_REQUEST' )&&REST_REQUEST)||wp_doing_ajax()) {
return null;
        }
        $ip=ClientAddress::address( self::$client );
        if (!is_string( $ip )||!filter_var( $ip,FILTER_VALIDATE_IP )) {
return null;
        }
        $packed=inet_pton( $ip );
        return false === $packed?null:hash_hmac( 'sha256',$packed,wp_salt( 'auth' ) );
    }
    private static function error(): \WP_Error {
return new \WP_Error( 'wpi_login_limited',__( 'Too many login attempts. Please try again later.','site-internals' ) );}
    private static function limited(): bool
    {
        if (null !== self::$blocked) {
return self::$blocked;
        }
        $peer=self::peer();
if (null === $peer) {
return false;
        }
        $result=Policy::locked(
            'attempts',
            static function () use ($peer) {
            $raw=Policy::fresh( Policy::ATTEMPTS );
            $row=is_array( $raw )?($raw[$peer]??null):null;
            $now=time();
            if (!is_array( $row )) {
            return false;
            }
            return (isset( self::$rules['rate'] )&&($row['minute']??0)>$now&&($row['short']??0)>=5)
                ||(isset( self::$rules['lockout'] )&&($row['until']??0)>$now&&($row['long']??0)>=10);
            }
        );
        self::$blocked = ( true === $result );
        return self::$blocked;
    }
    public static function beforePassword($user) {
return self::limited()?self::error():$user;}
    public static function authenticate($user) {
return self::limited()?self::error():$user;}
    public static function failed($username,$error): void
    {
        $peer=self::peer();
if (null === $peer||self::limited()||!is_wp_error( $error )||in_array( 'wpi_login_limited',$error->get_error_codes(),true )) {
return;
        }
        Policy::locked(
            'attempts',
            static function () use ($peer) {
            $raw=Policy::fresh( Policy::ATTEMPTS );
            if (!is_array( $raw )) {
            return false;
                        }
            $now=time();
            $rows=array();
            foreach (array_slice( $raw,0,128,true ) as $key=>$row) {
                if (is_string( $key )&&preg_match( '/\A[a-f0-9]{64}\z/D',$key )&&is_array( $row )&&is_int( $row['until']??null )&&$row['until']>$now&&$row['until']<=$now+900) {
            $rows[$key]=$row;
                }
            }
            if (!isset( $rows[$peer] )&&count( $rows )>=128) {
            return false;
            }
            $row=$rows[$peer]??array('until'=>$now+900,'long'=>0,'minute'=>$now+60,'short'=>0);
            if (($row['minute']??0)<=$now) {
            $row['minute']=$now+60;
            $row['short']=0;}
            $row['short']=min( 5,max( 0,(int) ($row['short']??0) )+1 );
            $row['long']=min( 10,max( 0,(int) ($row['long']??0) )+1 );
            $rows[$peer]=$row;
            return Policy::write( Policy::ATTEMPTS,$rows,false );
            }
        );
    }
}
