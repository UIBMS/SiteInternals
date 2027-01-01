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
	 * Decode raw array options without instantiating stored objects.
	 * Callers validate the shape and verify canonical bytes before use.
	 *
	 * @param string $raw   Serialized array bytes.
	 * @param int    $depth Maximum nesting for this option type.
	 */
	public static function decode_array( string $raw, int $depth ): ?array {
		if ( 0 !== strpos( $raw, 'a:' ) || $depth < 1 || $depth > 16 ) {
			return null;
		}
		$value = self::attempt(
			// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize -- WordPress does not expose allowed_classes or max_depth through maybe_unserialize().
			static fn() => unserialize(
				$raw,
				array(
					'allowed_classes' => false,
					'max_depth'       => $depth,
				)
			)
		);
		return is_array( $value ) ? $value : null;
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
		// Native streams and older PHP decoders can report failures as notices.
		// Do not retain the operation, exception, host paths or connection details.
		static $handler = null;
		if ( null === $handler ) {
			$handler = static function () {
				return true;
			};
		}
		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_set_error_handler -- Prevent credential and path disclosure for one synchronous native operation. No logging or debug output. Restore the caller's handler in finally.
		set_error_handler( $handler, E_WARNING | E_NOTICE );
		try {
			return $operation();
		} catch ( \Throwable $exception ) {
			return false;
		} finally {
			restore_error_handler();
		}
	}
}
