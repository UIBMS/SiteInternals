<?php
/**
 * Apache-compatible server integration.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Security;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/interface-serverintegration.php';
require_once __DIR__ . '/class-serverrules.php';

/** Keep the existing Apache and LiteSpeed layout, marker and probe contracts. */
final class HtaccessIntegration implements ServerIntegration {

	/**
	 * Inspect without writing or making requests.
	 *
	 * @param array $state Expected policy.
	 * @return string
	 */
	public function ownership( array $state ): string {
		return ServerRules::ownership( $state );
	}

	/**
	 * Apply an already authorized change.
	 *
	 * @param array  $old    Previous policy.
	 * @param array  $next   Candidate policy.
	 * @param string $id     Control identifier.
	 * @param bool   $enable Verify the public route on activation.
	 * @return string
	 */
	public function apply( array $old, array $next, string $id, bool $enable ): string {
		return ServerRules::change( $old, $next, $id, $enable );
	}

	/**
	 * An empty candidate must also prove the old section is gone.
	 *
	 * @param array $state Candidate policy.
	 * @return bool
	 */
	public function verify( array $state ): bool {
		$expected = Policy::has_server_block( $state ) ? self::MATCHED : self::ABSENT;
		return $expected === $this->ownership( $state );
	}

	/** Release the previous configuration. */
	public function commit(): void {
		ServerRules::commit();
	}

	/**
	 * Restore the previous section.
	 *
	 * @return bool
	 */
	public function rollback(): bool {
		return ServerRules::rollback();
	}
}
