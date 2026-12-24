<?php
/**
 * Grant definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Automation;

if (!defined( 'ABSPATH' )) {
exit; }
require_once __DIR__.'/class-state.php';

/** Native account authorization; never switch the current user or site. */
final class Grant
{
    const LIFE='uibms_wpi_automation_lifecycle';
    const NETWORK='uibms_wpi_automation_network_lifecycle';
    /**
     * Plugin.
     *
     * @return string
     */
    private static function plugin(): string {
 return plugin_basename( dirname( __DIR__,2 ).'/site-internals.php' ); }
    /**
     * Network active.
     *
     * @return bool
     */
    private static function network_active(): bool
    {
        if (!is_multisite()) {
return false;
        }
        $p=get_site_option( 'active_sitewide_plugins',array() );
        return is_array( $p )&&isset( $p[self::plugin()] );
    }
    /**
     * Active.
     *
     * @return bool
     */
    private static function active(): bool
    {
        $p=get_option( 'active_plugins',array() );
        return self::network_active()||(is_array( $p )&&in_array( self::plugin(),$p,true ));
    }
    /**
     * Account.
     *
     * @param int $id Id.
     * @return bool
     */
    public static function account(int $id): bool
    {
        if ($id<=0||!self::active()) {
return false;
        }
        $u=get_userdata( $id );
        return $u instanceof \WP_User&&$u->exists()
            &&(!is_multisite()||is_user_member_of_blog( $id,get_current_blog_id() ))
            &&user_can( $u,'manage_options' );
    }
    /**
     * Network activation/deactivation rotates a native network marker, never enumerates sites.
     *
     * @return string|null
     */
    private static function network(): ?string
    {
        if (!is_multisite()) {
return '';
        }
        $v=get_site_option( self::NETWORK,'' );
        if ('' !== $v&&!State::valid_token( $v )) {
return null;
        }
        // The native activation timestamp also invalidates a grant on topology change.
        $p=get_site_option( 'active_sitewide_plugins',array() );
        if (!is_array( $p )) {
return null;
        }
        $stamp=$p[self::plugin()]??0;
        if (!is_int( $stamp )&&!(is_string( $stamp )&&preg_match( '/\A[0-9]{1,12}\z/D',$stamp ))) {
return null;
        }
        return substr( hash( 'sha256',(string) get_current_network_id().':'.$v.':'.$stamp ),0,32 );
    }
    /**
     * Issue.
     *
     * @param int $actor Actor.
     * @return array|null
     */
    public static function issue(int $actor): ?array
    {
        if (!current_user_can( 'manage_options' )||get_current_user_id() !== $actor||!self::account( $actor )) {
return null;
        }
        $life=get_option( self::LIFE,false );
        if (false === $life) {
            add_option( self::LIFE,State::token(),'','no' );
            $life=get_option( self::LIFE,false );
        }
        $net=self::network();
        if (!State::valid_token( $life )||null === $net) {
return null;
        }
        return array('actor'=>$actor,'life'=>$life,'network'=>$net,'generation'=>State::token());
    }
    /**
     * Valid.
     *
     * @param array $grant Grant.
     * @return bool
     */
    public static function valid(array $grant): bool
    {
        $network=self::network();
        return ($grant['enabled']??false)===true&&is_int( $grant['actor']??null )&&self::account( $grant['actor'] )
            &&State::valid_token( $grant['life']??null )&&State::valid_token( $grant['generation']??null )
            &&get_option( self::LIFE,false )===$grant['life']&&null !== $network&&$network===$grant['network'];
    }
    /**
     * Fingerprint.
     *
     * @param string $email Email.
     * @return string|null
     */
    public static function fingerprint(string $email): ?string
    {
        if (strlen( $email )>254||preg_match( '/[\r\n\x00]/',$email )||!is_email( $email )) {
return null;
        }
        return hash_hmac( 'sha256',$email,wp_salt( 'nonce' ) );
    }
    /**
     * Address.
     *
     * @param array $grant Grant.
     * @return string|null
     */
    public static function address(array $grant): ?string
    {
        if (!self::valid( $grant )) {
return null;
        }
        $u=get_userdata( $grant['actor'] );
        $email=$u instanceof \WP_User?(string) $u->user_email:'';
        $fp=self::fingerprint( $email );
        return null !== $fp&&is_string( $grant['fingerprint']??null )&&hash_equals( $grant['fingerprint'],$fp )?$email:null;
    }
    /**
     * Called only by native lifecycle hooks. Inert on an installation never configured.
     *
     * @param bool $network_wide Network wide.
     * @return bool
     */
    public static function rotate(bool $network_wide): bool
    {
        if ($network_wide&&is_multisite()) {
            $v=State::token();
            update_site_option( self::NETWORK,$v );
            return get_site_option( self::NETWORK,'' )===$v;
        }
        if (get_option( self::LIFE,false )===false) {
return true;
        }
        $v=State::token();
        update_option( self::LIFE,$v,false );
        return get_option( self::LIFE,false )===$v;
    }
}
