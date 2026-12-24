<?php
/**
 * Service definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Diagnostics;

if (!defined( 'ABSPATH' )) {
    exit;
}

require_once __DIR__ . '/engine.php';
require_once __DIR__ . '/class-storage.php';
require_once __DIR__ . '/class-coreaccess.php';

/**
 * Service class.
 */
final class Service
{
    /**
     * Read.
     *
     * @return array
     */
    public static function read(): array
    {
        if (!current_user_can( 'manage_options' )) {
            return array('storage' => 'restricted', 'findings' => array());
        }
        try {
            global $wpdb;
            $result=(new Storage( $wpdb ))->recent();
            $result['findings']=array_values( array_filter( $result['findings'],array(CoreAccess::class,'visible') ) );
            return $result;
        } catch (\Throwable $error) {
            return array('storage' => 'restricted', 'findings' => array());
        }
    }

    /**
     * Run.
     *
     * @param string $group Group.
     * @param string $choice Choice.
     * @param string $scan_id Scan id.
     * @return string
     */
    public static function run(string $group = 'runtime',string $choice='',string $scan_id=''): string
    {
        if (strpos( $group,'core_audit_' )===0) {
            require_once __DIR__.'/class-coreworkflow.php';
            return CoreWorkflow::run( $group,$choice,$scan_id );
        }
        if (!current_user_can( 'manage_options' ) || !in_array( $group, array('runtime', 'core', 'integrity', 'database', 'php', 'health_local', 'health_rest', 'health_loopback', 'health_dotorg'), true )) {
            return 'restricted';
        }
        if ('integrity' === $group && !CoreAccess::network()) {
return 'restricted';
        }
        if (strpos( $group, 'health_' ) === 0 && !current_user_can( 'view_site_health_checks' )) {
return 'restricted'; }
        try {
            global $wpdb;
            $storage = new Storage( $wpdb );
            return $storage->record(
                static function () use ($wpdb, $group) {
                $registry = new Registry();
                if ('runtime' === $group) {
                    $registry->add( new RuntimeCheck() );
                    $ids = array(RuntimeCheck::ID);
                } elseif ('php' === $group) {
                    $registry->add( new RuntimeCheck() );
                    require_once __DIR__ . '/class-runtimediagnostics.php';
                    $ids = array_merge( array(RuntimeCheck::ID), RuntimeDiagnostics::IDS );
                    foreach (RuntimeDiagnostics::IDS as $id) {
                        $registry->add( new RuntimeDiagnostics( $id, $wpdb ) );
                    }
                } elseif (strpos( $group, 'health_' ) === 0) {
                    require_once __DIR__ . '/class-sitehealthcheck.php';
                    $ids = SiteHealthCheck::GROUPS[$group];
                    foreach ($ids as $id) {
                $registry->add( new SiteHealthCheck( $id ) ); }
                } elseif ('database' === $group) {
                    require_once __DIR__ . '/class-databasecheck.php';
                    $ids = DatabaseCheck::IDS;
                    foreach ($ids as $id) {
                        $registry->add( new DatabaseCheck( $wpdb, $id ) );
                    }
                } else {
                    require_once __DIR__ . '/class-corecheck.php';
                    if ('core' === $group) {
                        $ids = CoreCheck::IDS;
                        foreach ($ids as $id) {
                            $registry->add( new CoreCheck( $id ) );
                        }
                    } else {
                        $registry->add( new CoreIntegrityCheck() );
                        $ids = array(CoreIntegrityCheck::ID);
                    }
                }
                return Runner::execute(
                    $registry,
                    $ids,
                    static function () use ($wpdb) {
                    return $wpdb->num_queries;
                    },
                    'integrity' === $group,
                    in_array( $group, array('health_rest','health_loopback','health_dotorg'), true )
                );
                },
                $group
            );
        } catch (\Throwable $error) {
            return 'restricted';
        }
    }
}
