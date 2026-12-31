<?php
/**
 * Native activation and deactivation coordination.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Lifecycle;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Revokes existing grants through their respective module owners. */
final class Lifecycle {

	/**
	 * Use only native option owners on SQLite. Retain protection and ownership
	 * records for recovery without attempting server changes or MySQL locks.
	 *
	 * @param bool $network_wide Rotate network consent when network activated.
	 */
	public static function limited( bool $network_wide ): void {
		require_once dirname( __DIR__ ) . '/Automation/class-grant.php';
		\UIBMS\WPInternals\Automation\Grant::rotate( $network_wide );
		require_once dirname( __DIR__ ) . '/Monitoring/class-phpstats.php';
		\UIBMS\WPInternals\Monitoring\PhpStats::lifecycle();
		if ( ! is_multisite() ) {
			require_once dirname( __DIR__ ) . '/Optimization/class-policysettings.php';
			\UIBMS\WPInternals\Optimization\PolicySettings::lifecycle();
		}
	}

	/**
	 * Reset native lifecycle state on activation or deactivation.
	 *
	 * @param bool $network_wide Native network activation/deactivation flag.
	 */
	public static function reset( $network_wide = false ): void {
		require_once dirname( __DIR__ ) . '/Automation/class-scheduler.php';
		\UIBMS\WPInternals\Automation\Scheduler::lifecycle( (bool) $network_wide );
		require_once dirname( __DIR__ ) . '/Monitoring/class-phpstats.php';
		\UIBMS\WPInternals\Monitoring\PhpStats::lifecycle();
		require_once dirname( __DIR__ ) . '/Optimization/class-policysettings.php';
		\UIBMS\WPInternals\Optimization\PolicySettings::lifecycle();
		require_once dirname( __DIR__ ) . '/Security/class-policy.php';
		\UIBMS\WPInternals\Security\Policy::lifecycle();
	}
}
