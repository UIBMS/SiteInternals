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
		'array_key_first'         => 70300,
		'array_key_last'          => 70300,
		'is_countable'            => 70300,
		'hrtime'                  => 70300,
		'get_mangled_object_vars' => 70400,
		'password_algos'          => 70400,
		'mb_str_split'            => 70400,
		'openssl_x509_verify'     => 70400,
		'imagecreatefromtga'      => 70400,
		'get_debug_type'          => 80000,
		'get_resource_id'         => 80000,
		'str_contains'            => 80000,
		'str_starts_with'         => 80000,
		'str_ends_with'           => 80000,
		'fdiv'                    => 80000,
		'preg_last_error_msg'     => 80000,
		'array_is_list'           => 80100,
		'fsync'                   => 80100,
		'fdatasync'               => 80100,
		'mysqli_fetch_column'     => 80100,
		'ini_parse_quantity'      => 80200,
		'mysqli_execute_query'    => 80200,
		'json_validate'           => 80300,
		'mb_str_pad'              => 80300,
		'str_increment'           => 80300,
		'str_decrement'           => 80300,
		'array_find'              => 80400,
		'array_find_key'          => 80400,
		'array_any'               => 80400,
		'array_all'               => 80400,
		'mb_trim'                 => 80400,
		'mb_ltrim'                => 80400,
		'mb_rtrim'                => 80400,
		'mb_ucfirst'              => 80400,
		'mb_lcfirst'              => 80400,
		'grapheme_str_split'      => 80400,
		'array_first'             => 80500,
		'array_last'              => 80500,
		'get_error_handler'       => 80500,
		'get_exception_handler'   => 80500,
	);

	/**
	 * WordPress-provided polyfills, version of the first stable core release.
	 * Only availability in the normal WordPress bootstrap is assessed.
	 *
	 * @see https://core.trac.wordpress.org/changeset/56245
	 * @see https://core.trac.wordpress.org/changeset/55990
	 * @see https://github.com/WordPress/WordPress/blob/master/wp-includes/compat.php
	 */
	private const WORDPRESS_POLYFILLS = array(
		'str_contains'    => 50900,
		'str_starts_with' => 50900,
		'str_ends_with'   => 50900,
		'array_is_list'   => 60500,
		'array_find'      => 60800,
		'array_find_key'  => 60800,
		'array_any'       => 60800,
		'array_all'       => 60800,
		'array_first'     => 60900,
		'array_last'      => 60900,
	);

	/**
	 * Parse the declared minimum WordPress release; never use the installed version.
	 *
	 * @param string $version Requires at least header.
	 * @return int|null Numeric release or unknown.
	 */
	public static function wp_version_id( string $version ): ?int {
		if ( ! preg_match( '/\A([1-9][0-9]?)\.([0-9]{1,2})(?:\.([0-9]{1,2}))?\z/D', trim( $version ), $m ) ) {
			return null;
		}
		return 10000 * (int) $m[1] + 100 * (int) $m[2] + (int) ( $m[3] ?? 0 );
	}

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
			8 => intdiv( self::MAX_VERSION % 10000, 100 ),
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
	 * @param int|null       $wp_minimum Declared minimum WordPress release.
	 * @return array Static observations.
	 */
	public static function inspect( Source_Context $context, string $file, ?int $minimum, ?int $wp_minimum = null ): array {
		$rows  = array();
		$parts = $context->parts();
		foreach ( $parts as $i => $part ) {
			$name       = $context->candidate_name( ( '\\' === ( $parts[ $i - 1 ] ?? '' ) ? '\\' : '' ) . $part );
			$first      = self::INTRODUCED[ $name ] ?? 0;
			$removed    = self::REMOVED[ $name ] ?? 0;
			$deprecated = self::DEPRECATED[ $name ] ?? 0;
			$rule       = '';
			$message    = '';
			$basis      = '';
			if ( $first || $removed || $deprecated ) {
				$call = $context->call_at( $i, true );
				if ( ! $call || ! $context->possible_global( $call, $name ) ) {
					continue;
				}
				if ( null !== $minimum && $first > $minimum ) {
					$rule = 'IntroducedFunction';
					/* translators: %1$s: PHP function; %2$s: PHP version. */
					$message = sprintf( __( '%1$s() was introduced in PHP %2$s. Check the declared minimum and any polyfill.', 'site-internals' ), $name, self::label( $first ) );
					if ( $context->global_name( $call ) === $name && $context->guarded( $i, $name, $first ) ) {
						$basis = 'php_version_guard';
					} elseif ( null !== $wp_minimum && isset( self::WORDPRESS_POLYFILLS[ $name ] ) && $wp_minimum >= self::WORDPRESS_POLYFILLS[ $name ] && $context->global_name( $call ) === $name ) {
						/* translators: %s: PHP function provided by WordPress core. */
						$message = sprintf( __( '%s() is supplied by WordPress core for the declared minimum WordPress version when running inside WordPress. Standalone execution is not assessed.', 'site-internals' ), $name );
						$basis   = 'wp_core_polyfill';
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
			} elseif ( null !== $minimum && $minimum < 80000 && ( '?->' === $part || ( '?' === $part && '->' === ( $parts[ $i + 1 ] ?? '' ) ) ) ) {
				$rule    = 'NewSyntax';
				$message = __( 'The nullsafe operator requires PHP 8.0. A runtime guard cannot protect syntax in a loaded file.', 'site-internals' );
			} elseif ( null !== $minimum && $minimum < 80000 && 'match' === $name && $context->match_expression( $i ) ) {
				$rule    = 'NewSyntax';
				$message = __( 'Match expressions require PHP 8.0. A runtime guard cannot protect syntax in a loaded file.', 'site-internals' );
			} elseif ( null !== $minimum && $minimum < 70400 && T_FN === $context->id( $i ) ) {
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
		if ( null !== $minimum ) {
			$rows = array_merge( $rows, self::syntax( $context, $file, $minimum ) );
            if ( $minimum < 80000 && ! defined( 'T_ATTRIBUTE' ) ) {
                foreach ( $context->legacy_attributes() as $location ) {
                    $rows[] = array( 'file' => $file, 'line' => $location[0], 'column' => $location[1], 'type' => 'error', 'code' => 'UIBMS.PHPCompatibility.NewSyntax', 'severity' => 5, 'message' => __( 'Possible PHP 8 attribute syntax; verify that older PHP preserves the declaration.', 'site-internals' ), 'profiles' => array( 'uibms' ), 'context_basis' => '' );
                }
            }
		}
		return $rows;
	}

	/**
	 * Emit selected language features with explicit minimum release evidence.
	 *
	 * @param array          $rows    Findings.
	 * @param Source_Context $context Source index.
	 * @param string         $file    Relative file path.
	 * @param int            $minimum Declared minimum.
	 * @param int            $index   Source token.
	 * @param int            $version First supported release.
	 * @param string         $feature Feature name.
	 */
	private static function syntax_row( array &$rows, Source_Context $context, string $file, int $minimum, int $index, int $version, string $feature ): void {
		if ( $minimum >= $version ) {
			return;
		}
		list( $line, $column ) = $context->location( $index );
		$rows[]                = array(
			'file'          => $file,
			'line'          => $line,
			'column'        => $column,
			'type'          => 'error',
			'code'          => 'UIBMS.PHPCompatibility.NewSyntax',
			'severity'      => 5,
			/* translators: %1$s: PHP language feature; %2$s: PHP version. */
			'message'       => sprintf( __( '%1$s requires PHP %2$s. A runtime guard cannot protect unsupported syntax in a loaded file.', 'site-internals' ), $feature, self::label( $version ) ),
			'profiles'      => array( 'uibms' ),
			'context_basis' => '',
		);
	}

	/**
	 * Identify simple or combined type declarations, never bitwise expressions.
	 *
	 * @param array $parts Significant tokens.
	 * @param int   $start Start of a declaration type.
	 * @param int   $end   Exclusive end.
	 * @return array|null Version and feature.
	 */
	private static function type_feature( array &$parts, int $start, int $end ): ?array {
		if ( $start >= $end || $end - $start > 128 ) {
			return null;
		}
		$raw_type = strtolower( implode( '', array_slice( $parts, $start, $end - $start ) ) );
		$type     = str_replace( '\\', '', $raw_type );
		if ( ! preg_match( '/\A[?a-z_()][a-z0-9_?&|()]*\z/D', $type ) ) {
			return null;
		}
		if ( preg_match( '/[?|&(]true(?:$|[|&)])|^true[|&]/D', $type ) || in_array( $type, array( '?false', '?null' ), true ) ) {
            return array( 80200, __( 'Literal true or nullable literal types', 'site-internals' ) );
        }
        $union        = false !== strpos( $type, '|' );
		$intersection = false !== strpos( $type, '&' );
		if ( $union && $intersection ) {
			return array( 80200, __( 'Combined intersection and union types', 'site-internals' ) );
		}
		if ( $intersection ) {
			return array( 80100, __( 'Intersection types', 'site-internals' ) );
		}
		if ( $union ) {
			return array( 80000, __( 'Union types', 'site-internals' ) );
		}
		// A qualified class name is not a native scalar type.
		if ( $raw_type !== $type ) {
			return null;
		}
		if ( in_array( $type, array( 'true', 'false', 'null' ), true ) ) {
			return array( 80200, __( 'Standalone literal types', 'site-internals' ) );
		}
		if ( 'never' === $type ) {
			return array( 80100, __( 'The never type', 'site-internals' ) );
		}
		if ( in_array( $type, array( 'mixed', 'static' ), true ) ) {
			return array( 80000, __( 'The mixed or static type declaration', 'site-internals' ) );
		}
		return null;
	}

	/**
	 * Inspect a declaration's parameter or return type without parsing expressions.
	 *
	 * @param array          $rows    Findings.
	 * @param Source_Context $context Source index.
	 * @param array          $parts   Significant tokens.
	 * @param string         $file    Relative path.
	 * @param int            $minimum Declared minimum.
	 * @param int            $index   Function or arrow function token.
	 */
	private static function signature( array &$rows, Source_Context $context, array &$parts, string $file, int $minimum, int $index ): void {
		$open = $index + 1;
		if ( '&' === ( $parts[ $open ] ?? '' ) ) {
			++$open;
		}
		$constructor = '__construct' === strtolower( $parts[ $open ] ?? '' );
		if ( '(' !== ( $parts[ $open ] ?? '' ) ) {
			++$open;
		}
		$close = $context->matching( $open );
		if ( '(' !== ( $parts[ $open ] ?? '' ) || $close <= $open ) {
			return;
		}
		$start = $open + 1;
		for ( $i = $start; $i < $close; ++$i ) {
			if ( ',' === $parts[ $i ] ) {
				$start = $i + 1;
				continue;
			}
			if ( T_VARIABLE === $context->id( $i ) ) {
				$from = $start;
				$to   = $i;
				if ( $constructor && in_array( $context->id( $from ), array( T_PUBLIC, T_PROTECTED, T_PRIVATE ), true ) ) {
					self::syntax_row( $rows, $context, $file, $minimum, $from, 80000, __( 'Constructor property promotion', 'site-internals' ) );
					++$from;
				}
				if ( 'readonly' === strtolower( $parts[ $from ] ?? '' ) && $from < $to - 1 ) {
					self::syntax_row( $rows, $context, $file, $minimum, $from, 80100, __( 'Readonly promoted properties', 'site-internals' ) );
					++$from;
				}
				while ( $to > $from && in_array( $parts[ $to - 1 ], array( '&', '...' ), true ) ) {
					--$to;
				}
				$type = self::type_feature( $parts, $from, $to );
				if ( $type ) {
					self::syntax_row( $rows, $context, $file, $minimum, $from, $type[0], $type[1] );
				}
				// Skip a default expression as data, including nested delimiters.
				while ( $i + 1 < $close && ',' !== $parts[ $i + 1 ] ) {
					++$i;
					$i = max( $i, $context->matching( $i ) );
				}
			} else {
				$i = max( $i, $context->matching( $i ) );
			}
		}
		$after = $close + 1;
		if ( T_USE === $context->id( $after ) && '(' === ( $parts[ $after + 1 ] ?? '' ) ) {
			$after = $context->matching( $after + 1 ) + 1;
		}
		if ( ':' === ( $parts[ $after ] ?? '' ) ) {
			$start = $after + 1;
			$end   = $start;
			while ( isset( $parts[ $end ] ) && $end - $start <= 128 && ! in_array( $parts[ $end ], array( '{', ';', '=>' ), true ) ) {
				++$end;
			}
			$type = self::type_feature( $parts, $start, $end );
			if ( $type ) {
				self::syntax_row( $rows, $context, $file, $minimum, $start, $type[0], $type[1] );
			}
		}
	}

	/**
	 * Recognize selected syntax on the host's raw tokenizer, including newer
	 * constructs that PHP 7.4 tokenizes as ordinary names or punctuation.
	 * Unknown syntax remains unverified; this is not a full grammar parser.
	 *
	 * @param Source_Context $context Source index.
	 * @param string         $file    Relative path.
	 * @param int            $minimum Declared minimum.
	 * @return array Findings.
	 */
	private static function syntax( Source_Context $context, string $file, int $minimum ): array {
		$rows  = array();
		$parts = $context->parts();
		foreach ( $parts as $i => $part ) {
			$id       = $context->id( $i );
			$lower    = strtolower( $part );
			$next     = $parts[ $i + 1 ] ?? '';
			$previous = $parts[ $i - 1 ] ?? '';
			if ( T_FUNCTION === $id || T_FN === $id ) {
				self::signature( $rows, $context, $parts, $file, $minimum, $i );
			}
			if ( 'enum' === $lower && T_STRING === $context->id( $i + 1 ) && in_array( strtolower( $parts[ $i + 2 ] ?? '' ), array( '{', ':', 'implements' ), true ) && ! in_array( $previous, array( '->', '::', '\\', 'function', 'new' ), true ) ) {
				self::syntax_row( $rows, $context, $file, $minimum, $i, 80100, __( 'Enumerations', 'site-internals' ) );
			} elseif ( 'readonly' === $lower && T_CLASS === $context->id( $i + 1 ) ) {
				self::syntax_row( $rows, $context, $file, $minimum, $i, 80200, __( 'Readonly classes', 'site-internals' ) );
			} elseif ( 'readonly' === $lower && $context->type_member( $i ) && T_VARIABLE !== $context->id( $i + 1 ) && ! in_array( $previous, array( '::', '=' ), true ) && preg_match( '/\A[?a-zA-Z_\\\\]/D', $next ) ) {
				self::syntax_row( $rows, $context, $file, $minimum, $i, 80100, __( 'Readonly properties', 'site-internals' ) );
			} elseif ( defined( 'T_ATTRIBUTE' ) && constant( 'T_ATTRIBUTE' ) === $id ) {
				self::syntax_row( $rows, $context, $file, $minimum, $i, 80000, __( 'Attributes', 'site-internals' ) );
			} elseif ( T_CONST === $id && $context->type_member( $i ) ) {
				$end = $i + 1;
				while ( isset( $parts[ $end ] ) && $end - $i <= 128 && ! in_array( $parts[ $end ], array( '=', ';', '{', '}', ',' ), true ) ) {
					++$end;
				}
				if ( '=' === ( $parts[ $end ] ?? '' ) && $end > $i + 2 && T_STRING === $context->id( $end - 1 ) ) {
					self::syntax_row( $rows, $context, $file, $minimum, $i, 80300, __( 'Typed class constants', 'site-internals' ) );
				}
			} elseif ( T_VARIABLE === $id && $context->type_member( $i ) ) {
				if ( '{' === $next ) {
					self::syntax_row( $rows, $context, $file, $minimum, $i, 80400, __( 'Property hooks', 'site-internals' ) );
				}
				$start = $i - 1;
				while ( $start > $context->parent( $i ) && preg_match( '/\A[?a-zA-Z_\\\\|&()][a-zA-Z0-9_\\\\|&()?]*\z/D', $parts[ $start ] ) && $i - $start <= 128 ) {
					--$start;
				}
				++$start;
				while ( in_array( $context->id( $start ), array( T_PUBLIC, T_PROTECTED, T_PRIVATE, T_VAR, T_STATIC ), true ) ) {
					++$start;
				}
				if ( $start < $i && 'readonly' === strtolower( $parts[ $start ] ) && $start < $i - 1 ) {
					++$start;
				}
				$type = self::type_feature( $parts, $start, $i );
				if ( $type ) {
					self::syntax_row( $rows, $context, $file, $minimum, $start, $type[0], $type[1] );
				} elseif ( $start < $i && in_array( $parts[ $start - 1 ] ?? '', array( 'public', 'protected', 'private', 'var', 'static' ), true ) ) {
					self::syntax_row( $rows, $context, $file, $minimum, $start, 70400, __( 'Typed properties', 'site-internals' ) );
				}
			} elseif ( in_array( $lower, array( 'public(set)', 'protected(set)', 'private(set)' ), true ) || ( in_array( $id, array( T_PUBLIC, T_PROTECTED, T_PRIVATE ), true ) && '(' === $next && 'set' === strtolower( $parts[ $i + 2 ] ?? '' ) && ')' === ( $parts[ $i + 3 ] ?? '' ) ) ) {
				self::syntax_row( $rows, $context, $file, $minimum, $i, 80400, __( 'Asymmetric property visibility', 'site-internals' ) );
			} elseif ( '|>' === $part || ( '|' === $part && '>' === $next ) ) {
				self::syntax_row( $rows, $context, $file, $minimum, $i, 80500, __( 'The pipe operator', 'site-internals' ) );
			} elseif ( ( '(' === $previous || ',' === $previous ) && ':' === $next && preg_match( '/\A[a-zA-Z_][a-zA-Z0-9_]*\z/D', $part ) ) {
				$parent = $context->parent( $i );
				$callee = $parts[ $parent - 1 ] ?? '';
				if ( $parent > 0 && '(' === $parts[ $parent ] && ( T_VARIABLE === $context->id( $parent - 1 ) || preg_match( '/\A[\\\\a-zA-Z_][\\\\a-zA-Z0-9_]*\z/D', $callee ) ) && ! in_array( strtolower( $callee ), array( 'if', 'while', 'for', 'foreach', 'switch', 'match', 'function', 'fn', 'declare' ), true ) ) {
					self::syntax_row( $rows, $context, $file, $minimum, $i, 80000, __( 'Named arguments', 'site-internals' ) );
				}
			} elseif ( '...' === $part && '(' === $previous && ')' === $next ) {
				$callee = $parts[ $i - 2 ] ?? '';
				if ( T_VARIABLE === $context->id( $i - 2 ) || preg_match( '/\A[\\\\a-zA-Z_][\\\\a-zA-Z0-9_]*\z/D', $callee ) ) {
					self::syntax_row( $rows, $context, $file, $minimum, $i, 80100, __( 'First-class callable syntax', 'site-internals' ) );
				}
			}
		}
		return $rows;
	}
}
