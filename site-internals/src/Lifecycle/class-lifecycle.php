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
