<?php
/**
 * Screen route contract.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Owns screen identifiers, compatibility aliases and diagnostic load policy.
 *
 * Fragment admission deliberately remains narrower than full-page aliases.
 */
final class ScreenRoutes {

	const FRAGMENT_VIEWS    = array( 'overview', 'core', 'database', 'runtime', 'health', 'site_info', 'infrastructure', 'web_server', 'findings', 'settings', 'automation', 'frontend', 'optimization', 'security', 'plugins', 'report', 'documentation', 'about' );
	const ALIASES           = array(
		'automation' => 'settings',
		'components' => 'plugins',
	);
	const INDEPENDENT_VIEWS = array( 'infrastructure', 'web_server', 'settings', 'frontend', 'optimization', 'security', 'plugins', 'report', 'documentation', 'about' );

	/**
	 * Inspect proposed module state on demand, separate from route admission.
	 *
	 * Keep the original bookmark key to distinguish Automation from Settings.
	 * Unknown identifiers have no owner and never inherit the overview.
	 *
	 * @param string $view Exact full-page view key.
	 * @return array Owner IDs and their proposed status.
	 */
	public static function observe_modules( string $view ): array {
		require_once dirname( __DIR__ ) . '/Modules/class-state.php';
		return \UIBMS\WPInternals\Modules\State::observe( 'view', $view );
	}

	/**
	 * Resolve the active full-page screen, including retained bookmarks.
	 *
	 * @param mixed $requested Requested view.
	 * @return string
	 */
	public static function active( $requested ): string {
		if ( ! is_string( $requested ) ) {
			return 'overview';
		}
		return self::ALIASES[ $requested ] ?? ( in_array( $requested, self::FRAGMENT_VIEWS, true ) ? $requested : 'overview' );
	}

	/**
	 * Decide whether the shared diagnostic store is needed for this screen.
	 *
	 * @param mixed $requested Requested view.
	 * @param mixed $tab Requested tab.
	 * @return bool
	 */
	public static function needs_diagnostics( $requested, $tab ): bool {
		$active = self::active( $requested );
		return ! in_array( $active, self::INDEPENDENT_VIEWS, true ) && ! ( 'findings' === $active && 'history' === $tab );
	}
}
