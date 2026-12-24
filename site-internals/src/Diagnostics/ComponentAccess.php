<?php
/**
 * Component access definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Diagnostics;

if (!defined( 'ABSPATH' )) {
exit;
}

/** Full component inventory is installation-wide. Fail closed for shared-host site admins. */
final class ComponentAccess
{
    const IDS=array('components.plugins');
    /**
     * Allowed.
     *
     * @param string $id Id.
     * @return bool
     */
    public static function allowed(string $id): bool
    {
        if ('components.plugins' !== $id||!current_user_can( 'manage_options' )||
            (is_multisite()&&(!is_super_admin()||!current_user_can( 'manage_network' )))) {
return false;
        }
        return current_user_can( 'activate_plugins' );
    }
    /**
     * Any.
     *
     * @return bool
     */
    public static function any(): bool
    {
return self::allowed( 'components.plugins' );}
}
