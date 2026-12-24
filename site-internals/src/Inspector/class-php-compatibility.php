<?php
/**
 * Selected PHP version compatibility checks independent of the host runtime.
 *
 * @package Site_Internals
 */

namespace UIBMS\WPInternals\Inspector;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Declarative, deliberately limited rules, not a complete PHPCompatibility ruleset.
 *
 * @see https://www.php.net/manual/en/appendices.php
 */
final class PHP_Compatibility {
	/** Supported upper target. */
	const MAX_VERSION = 80500;

	/** Selected function introductions, from the PHP migration manuals. */
	private const INTRODUCED = array(
		'array_key_first'       => 70300,
		'array_key_last'        => 70300,
		'is_countable'          => 70300,
		'hrtime'                => 70300,
		'get_debug_type'        => 80000,
		'get_resource_id'       => 80000,
		'str_contains'          => 80000,
		'str_starts_with'       => 80000,
		'str_ends_with'         => 80000,
		'fdiv'                  => 80000,
		'preg_last_error_msg'   => 80000,
		'array_is_list'         => 80100,
		'fsync'                 => 80100,
		'fdatasync'             => 80100,
		'mysqli_fetch_column'   => 80100,
		'ini_parse_quantity'    => 80200,
		'mysqli_execute_query'  => 80200,
		'json_validate'         => 80300,
		'mb_str_pad'            => 80300,
		'str_increment'         => 80300,
		'str_decrement'         => 80300,
		'array_find'            => 80400,
		'array_find_key'        => 80400,
		'array_any'             => 80400,
		'array_all'             => 80400,
		'mb_trim'               => 80400,
		'array_first'           => 80500,
		'array_last'            => 80500,
		'get_error_handler'     => 80500,
		'get_exception_handler' => 80500,
	);

	/** Selected removed and deprecated global functions. */
	private const REMOVED = array(
		'each'                     => 80000,
		'create_function'          => 80000,
		'get_magic_quotes_gpc'     => 80000,
		'get_magic_quotes_runtime' => 80000,
		'money_format'             => 80000,
		'hebrevc'                  => 80000,
		'fgetss'                   => 80000,
		'restore_include_path'     => 80000,
	);
	/** Selected deprecations, which do not imply a removed API. */
	private const DEPRECATED = array(
		'strftime'    => 80100,
		'gmstrftime'  => 80100,
		'strptime'    => 80100,
		'utf8_encode' => 80200,
		'utf8_decode' => 80200,
	);

	/**
	 * Parse a declared minimum, without guessing missing or invalid headers.
	 *
	 * @param string $version Header value.
	 * @return int|null Numeric PHP version ID.
	 */
	public static function version_id( string $version ): ?int {
		if ( ! preg_match( '/\A([5-8])\.(\d{1,2})(?:\.(\d{1,2}))?\z/D', trim( $version ), $m ) ) {
			return null;
		}
		$minor_limits = array(
			5 => 6,
			7 => 4,
			8 => 5,
		);
		if ( 6 === (int) $m[1] || (int) $m[2] > $minor_limits[ (int) $m[1] ] ) {
			return null;
		}
		$id = 10000 * (int) $m[1] + 100 * (int) $m[2] + (int) ( $m[3] ?? 0 );
		return intdiv( $id, 100 ) <= intdiv( self::MAX_VERSION, 100 ) ? $id : null;
	}

	/**
	 * Numeric PHP version ID.
	 *
	 * @param int $version Numeric PHP version ID.
	 * @return string Version label.
	 */
	private static function label( int $version ): string {
		return intdiv( $version, 10000 ) . '.' . intdiv( $version % 10000, 100 );
	}

	/**
	 * Inspect selected APIs and syntax. Guarded APIs remain visible as verified
	 * exceptions; language syntax cannot be protected by a runtime guard.
	 *
	 * @param Source_Context $context Source index.
	 * @param string         $file    Relative file path.
	 * @param int|null       $minimum Declared minimum PHP version.
	 * @return array Static observations.
	 */
	public static function inspect( Source_Context $context, string $file, ?int $minimum ): array {
		if ( null === $minimum ) {
			return array();
		}
		$rows  = array();
		$parts = $context->parts();
		foreach ( $parts as $i => $part ) {
			$name       = strtolower( ltrim( $part, '\\' ) );
			$first      = self::INTRODUCED[ $name ] ?? 0;
			$removed    = self::REMOVED[ $name ] ?? 0;
			$deprecated = self::DEPRECATED[ $name ] ?? 0;
			$rule       = '';
			$message    = '';
			$basis      = '';
			if ( $first || $removed || $deprecated ) {
				$call = $context->call_at( $i );
				if ( ! $call || ! $context->possible_global( $call, $name ) ) {
					continue;
				}
				if ( $first > $minimum ) {
					$rule = 'IntroducedFunction';
					/* translators: %1$s: PHP function; %2$s: PHP version. */
					$message = sprintf( __( '%1$s() was introduced in PHP %2$s. Check the declared minimum and any polyfill.', 'site-internals' ), $name, self::label( $first ) );
					if ( $context->global_name( $call ) === $name && $context->guarded( $i, $name, $first ) ) {
						$basis = 'php_version_guard';
					}
				} elseif ( $removed && $removed <= self::MAX_VERSION ) {
					$rule = 'RemovedFunction';
					/* translators: %1$s: PHP function; %2$s: PHP version. */
					$message = sprintf( __( '%1$s() was removed in PHP %2$s. Check whether a replacement or polyfill is available.', 'site-internals' ), $name, self::label( $removed ) );
					// function_exists() is a sufficient positive guard even for a removed API.
					if ( $context->global_name( $call ) === $name && $context->guarded( $i, $name, $removed, true ) ) {
						$basis = 'php_version_guard';
					}
				} elseif ( $deprecated && $deprecated <= self::MAX_VERSION ) {
					$rule = 'DeprecatedFunction';
					/* translators: %1$s: PHP function; %2$s: PHP version. */
					$message = sprintf( __( '%1$s() is deprecated from PHP %2$s, but is not necessarily removed.', 'site-internals' ), $name, self::label( $deprecated ) );
				}
			} elseif ( $minimum < 80000 && ( '?->' === $part || ( '?' === $part && '->' === ( $parts[ $i + 1 ] ?? '' ) ) ) ) {
				$rule    = 'NewSyntax';
				$message = __( 'The nullsafe operator requires PHP 8.0. A runtime guard cannot protect syntax in a loaded file.', 'site-internals' );
			} elseif ( $minimum < 80000 && 'match' === $name && $context->match_expression( $i ) ) {
				$rule    = 'NewSyntax';
				$message = __( 'Match expressions require PHP 8.0. A runtime guard cannot protect syntax in a loaded file.', 'site-internals' );
			} elseif ( $minimum < 70400 && T_FN === $context->id( $i ) ) {
				$rule    = 'NewSyntax';
				$message = __( 'Arrow functions require PHP 7.4. A runtime guard cannot protect syntax in a loaded file.', 'site-internals' );
			}
			if ( '' === $rule ) {
				continue;
			}
			list( $line, $column ) = $context->location( $i );
			$rows[]                = array(
				'file'          => $file,
				'line'          => $line,
				'column'        => $column,
				'type'          => 'DeprecatedFunction' === $rule ? 'warning' : 'error',
				'code'          => 'UIBMS.PHPCompatibility.' . $rule,
				'severity'      => 5,
				'message'       => $message,
				'profiles'      => array( 'uibms' ),
				'context_basis' => $basis,
			);
		}
		return $rows;
	}
}
