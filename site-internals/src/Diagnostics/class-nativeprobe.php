<?php
/**
 * Local diagnostics warning boundary.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Diagnostics;

defined( 'ABSPATH' ) || exit;

/** Prevent native warnings from disclosing paths or endpoint credentials. */
final class NativeProbe {
	/** Check that the warning handler can be installed and restored as a pair. */
	public static function available(): bool {
		return function_exists( 'set_error_handler' ) && function_exists( 'restore_error_handler' );
	}

	/**
	 * Run one synchronous native operation. Always restore the caller's handler.
	 *
	 * @param callable $operation Native operation with no user callbacks.
	 * @return mixed Operation result or false when unavailable.
	 */
	public static function attempt( callable $operation ) {
		if ( ! self::available() ) {
			return false;
		}
		set_error_handler(
			static function () {
				return true;
			},
			E_WARNING | E_NOTICE
		);
		try {
			return $operation();
		} catch ( \Throwable $exception ) {
			return false;
		} finally {
			restore_error_handler();
		}
	}
}
