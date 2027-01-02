<?php
/**
 * Conservative static proofs for WordPress source observations.
 *
 * @package Site_Internals
 */

namespace UIBMS\WPInternals\Inspector;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-database-proof.php';

/**
 * Indexes token locations, lexical scopes and simple, pure return functions.
 * Unrecognized constructs never establish a safety proof.
 */
final class Source_Context {
	private const RUNTIME_CALLS = array(
		'WordPress.WP.AlternativeFunctions.file_system_operations_fread' => 'fread',
		'WordPress.WP.AlternativeFunctions.file_system_operations_fwrite' => 'fwrite',
		'WordPress.WP.AlternativeFunctions.file_system_operations_fclose' => 'fclose',
		'WordPress.PHP.DevelopmentFunctions.error_log_set_error_handler' => 'set_error_handler',
		'WordPress.PHP.DevelopmentFunctions.prevent_path_disclosure_error_reporting' => 'error_reporting',
		'WordPress.PHP.DiscouragedPHPFunctions.runtime_configuration_error_reporting' => 'error_reporting',
		'WordPress.PHP.IniSet.display_errors_Disallowed' => 'ini_set',
		'Squiz.PHP.DiscouragedFunctions.Discouraged'     => 'ini_set',
		'WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode' => 'base64_encode',
	);

	/**
	 * Significant source token text.
	 *
	 * @var array
	 */
	private $parts = array();

	/**
	 * Standalone return type markers parsed as whole-line comments by PHP 7.
	 *
	 * @var array
	 */
	private $return_type_markers = array();
	/**
	 * Token IDs.
	 *
	 * @var array
	 */
	private $ids = array();
	/**
	 * Source locations by token.
	 *
	 * @var array
	 */
	private $locations = array();
	/**
	 * Tokens by source line and column.
	 *
	 * @var array
	 */
	private $positions = array();
	/**
	 * Scanner coordinate offsets for lines with indentation tabs only.
	 *
	 * @var array
	 */
	private $scanner_offsets = array();
	/**
	 * Lines whose scanner coordinates cannot be matched reliably.
	 *
	 * @var array
	 */
	private $ambiguous_lines = array();
	/**
	 * Matching delimiters in both directions.
	 *
	 * @var array
	 */
	private $pairs = array();
	/**
	 * Enclosing delimiter for each token.
	 *
	 * @var array
	 */
	private $parents = array();
	/**
	 * Names of declared functions and simple return summaries.
	 *
	 * @var array
	 */
	private $functions = array();
	/**
	 * Direct class declarations keyed by body token.
	 *
	 * @var array
	 */
	private $classes = array();
	/**
	 * Names of recognized WordPress callbacks.
	 *
	 * @var array
	 */
	private $callbacks = array();
	/**
	 * Resolved callback contexts by lexical block.
	 *
	 * @var array
	 */
	private $callback_blocks = array();
	/**
	 * Unqualified calls are ambiguous.
	 *
	 * @var bool
	 */
	private $qualified_only = false;
	/**
	 * Constructs that prevent control-flow proofs.
	 *
	 * @var bool
	 */
	private $uncertain = false;
	/**
	 * Blocks with switch branches or other locally ambiguous flow.
	 *
	 * @var array
	 */
	private $uncertain_blocks = array();
	/**
	 * Direct class, interface, trait and enum bodies.
	 *
	 * @var array
	 */
	private $type_bodies = array();
	/**
	 * Explicit simple global function imports in a single namespace.
	 *
	 * @var array
	 */
	private $function_imports = array();
	/**
	 * Verified dependency summary loader.
	 *
	 * @var callable|null
	 */
	private $dependency;
	/**
	 * Cached dependency indexes, local to this source.
	 *
	 * @var array
	 */
	private $dependencies = array();
	/**
	 * Lazily indexed database evidence.
	 *
	 * @var Database_Proof|null
	 */
	private $database_proof;

	/**
	 * Build an inert index. The loader, if supplied, reads only verified local source.
	 *
	 * @param string        $source     PHP source bytes.
	 * @param callable|null $dependency Dependency summary loader.
	 */
	public function __construct( string $source, ?callable $dependency = null ) {
		$this->dependency = $dependency;
		$line             = 1;
		$column           = 1;
		$stack            = array();
		foreach ( token_get_all( $source ) as $token ) {
			$id   = is_array( $token ) ? $token[0] : 0;
			$part = is_array( $token ) ? $token[1] : $token;
			if ( ! in_array( $id, array( T_WHITESPACE, T_COMMENT, T_DOC_COMMENT ), true ) ) {
				$i                                   = count( $this->parts );
				$this->parts[]                       = $part;
				$this->ids[]                         = $id;
				$this->locations[]                   = array( $line, $column );
				$this->positions[ $line ][ $column ] = $i;
				$this->parents[ $i ]                 = $stack ? end( $stack ) : -1;
				if ( ( 0 === $id && in_array( $part, array( '(', '[', '{' ), true ) ) || in_array( $id, array( T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES ), true ) || ( defined( 'T_ATTRIBUTE' ) && constant( 'T_ATTRIBUTE' ) === $id ) ) {
					$stack[] = $i;
				} elseif ( 0 === $id && in_array( $part, array( ')', ']', '}' ), true ) && $stack ) {
					$open                 = array_pop( $stack );
					$this->pairs[ $open ] = $i;
					$this->pairs[ $i ]    = $open;
				}
				if ( in_array( $id, array( T_NAMESPACE, T_USE ), true ) ) {
					$this->qualified_only = true;
				}
				if ( in_array( $id, array( T_GOTO, T_HALT_COMPILER, T_EVAL, T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES ), true ) ) {
					$this->uncertain = true;
				}
			}
			$newlines = substr_count( $part, "\n" );
			$line    += $newlines;
			$column   = $newlines ? strlen( $part ) - strrpos( $part, "\n" ) : $column + strlen( $part );
		}
		// PHPCS expands indentation tabs to four-column tab stops in WPCS.
		// Do not guess its character positions on mixed or non-ASCII lines.
		foreach ( explode( "\n", $source ) as $offset => $text ) {
			if ( false !== strpos( $text, 'ReturnTypeWillChange' ) &&
				in_array( trim( $text, " \t\r" ), array( '#[ReturnTypeWillChange]', '#[\ReturnTypeWillChange]' ), true ) ) {
				$this->return_type_markers[ $offset + 1 ] = true;
			}
			$indent = substr( $text, 0, strspn( $text, " \t" ) );
			if ( preg_match( '/[^\x00-\x7f]/', $text ) || false !== strpos( substr( $text, strlen( $indent ) ), "\t" ) ) {
				$this->ambiguous_lines[ $offset + 1 ] = true;
			} elseif ( false !== strpos( $indent, "\t" ) ) {
				$expanded = 0;
				$length   = strlen( $indent );
				for ( $i = 0; $i < $length; ++$i ) {
					$expanded += "\t" === $indent[ $i ] ? 4 - $expanded % 4 : 1;
				}
				$this->scanner_offsets[ $offset + 1 ] = $expanded - strlen( $indent );
			}
		}
		$this->index_scopes();
		$this->index_functions();
		$this->index_callbacks();
	}

	/**
	 * Check the complete source line so inline declarations cannot disappear on PHP 7.
	 *
	 * @param int $index Attribute token position.
	 */
	public function standalone_return_type_marker( int $index ): bool {
		return isset( $this->return_type_markers[ $this->locations[ $index ][0] ] );
	}

	/**
	 * Token texts.
	 *
	 * @return array Token texts.
	 */
	public function parts(): array {
		return $this->parts;
	}

	/**
	 * Token index.
	 *
	 * @param int $index Token index.
	 * @return int Token ID.
	 */
	public function id( int $index ): int {
		return $this->ids[ $index ] ?? 0;
	}

	/**
	 * Token index.
	 *
	 * @param int $index Token index.
	 * @return array Location.
	 */
	public function location( int $index ): array {
		return $this->locations[ $index ] ?? array( 1, 0 );
	}

	/**
	 * Match a delimiter without accessing or evaluating the inspected source.
	 *
	 * @param int $index Token index.
	 * @return int Matching token, or -1.
	 */
	public function matching( int $index ): int {
		return $this->pairs[ $index ] ?? -1;
	}

	/**
	 * Enclosing delimiter.
	 *
	 * @param int $index Token index.
	 * @return int Enclosing token, or -1.
	 */
	public function parent( int $index ): int {
		return $this->parents[ $index ] ?? -1;
	}

	/**
	 * Whether a token is a direct member of a declared type.
	 *
	 * @param int $index Token index.
	 * @return bool Direct member.
	 */
	public function type_member( int $index ): bool {
		return isset( $this->type_bodies[ $this->parents[ $index ] ?? -1 ] );
	}

	/**
	 * Candidate native function name, resolving explicit simple imports only.
	 *
	 * @param string $name Lexical name.
	 * @return string Candidate function name.
	 */
	public function candidate_name( string $name ): string {
		$name = strtolower( $name );
		return $this->function_imports[ $name ] ?? ltrim( $name, '\\' );
	}

	/**
	 * Scanner observation.
	 *
	 * @param array $row Scanner observation.
	 * @return int|null Exact token.
	 */
	public function position( array $row ): ?int {
		$line   = $row['line'];
		$column = $row['column'];
		if ( isset( $row['tab_width'] ) ) {
			if ( isset( $this->ambiguous_lines[ $line ] ) || ! in_array( $row['tab_width'], array( 0, 4 ), true ) ) {
				return null;
			}
			if ( 4 === $row['tab_width'] ) {
				$column -= $this->scanner_offsets[ $line ] ?? 0;
			}
		}
		$index = $this->positions[ $line ][ $column ] ?? null;
		// PHP 7 reports the global namespace separator as a separate token.
		// Normalize only the exact known operation, never an adjacent arbitrary call.
		$known_calls = self::RUNTIME_CALLS + array(
			'WordPress.DB.RestrictedFunctions.mysql_mysqli_init' => 'mysqli_init',
			'WordPress.WP.AlternativeFunctions.file_system_operations_fopen' => 'fopen',
			'WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode' => 'base64_decode',
			'WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize' => 'unserialize',
		);
		$known_call  = $known_calls[ $row['code'] ?? '' ] ?? null;
		if ( null !== $known_call ) {
			if ( null !== $index && '\\' === ( $this->parts[ $index ] ?? '' ) && strtolower( $this->parts[ $index + 1 ] ?? '' ) === $known_call && $this->location( $index + 1 ) === array( $line, $column + 1 ) ) {
				return $index + 1;
			}
			if ( null === $index && $column > 1 ) {
				$previous = $this->positions[ $line ][ $column - 1 ] ?? null;
				if ( null !== $previous && strtolower( $this->parts[ $previous ] ?? '' ) === '\\' . $known_call ) {
					return $previous;
				}
			}
		}
		return $index;
	}

	/**
	 * Decode only simple, non-interpolated PHP string literals.
	 *
	 * @param string $part Token.
	 * @return string|null Literal.
	 */
	public static function literal( string $part ): ?string {
		if ( strlen( $part ) < 2 || ! in_array( $part[0], array( "'", '"' ), true ) || substr( $part, -1 ) !== $part[0] || false !== strpos( $part, '\\' ) || false !== strpos( $part, '$' ) ) {
			return null;
		}
		return substr( $part, 1, -1 );
	}

	/**
	 * Match a complete direct call, with all arguments split at the correct depth.
	 *
	 * @param int  $start           Start token.
	 * @param int  $end             Exclusive end token.
	 * @param bool $allow_reference Allow first-class callable references for compatibility analysis.
	 * @return array|null Call description.
	 */
	public function call( int $start, int $end, bool $allow_reference = false ): ?array {
		$name = $this->parts[ $start ] ?? '';
		$open = $start + 1;
		if ( '\\' === $name ) {
			// PHP 7 tokenizes a qualified name as multiple tokens. Do not
			// mistake the final namespace separator for a global function.
			if ( T_STRING === $this->id( $start - 1 ) || T_NAMESPACE === $this->id( $start - 1 ) || '\\' === ( $this->parts[ $start - 1 ] ?? '' ) ) {
				return null;
			}
			$name .= $this->parts[ $open++ ] ?? '';
		}
		if ( '::' === ( $this->parts[ $open ] ?? '' ) ) {
			$name .= '::' . ( $this->parts[ $open + 1 ] ?? '' );
			$open += 2;
		}
		if ( ! preg_match( '/\A\\\\?[a-zA-Z_][a-zA-Z0-9_]*(?:::[a-zA-Z_][a-zA-Z0-9_]*)?\z/D', $name ) || '(' !== ( $this->parts[ $open ] ?? '' ) || ( $this->pairs[ $open ] ?? -1 ) !== $end - 1 ) {
			return null;
		}
		$args = array();
		$from = $open + 1;
		for ( $i = $from; $i < $end - 1; ++$i ) {
			if ( ( $this->pairs[ $i ] ?? -1 ) > $i ) {
				$i = $this->pairs[ $i ];
			} elseif ( ',' === $this->parts[ $i ] ) {
				$args[] = array( $from, $i );
				$from   = $i + 1;
			}
		}
		if ( $from < $end - 1 ) {
			$args[] = array( $from, $end - 1 );
		}
		if ( ! $allow_reference && 1 === count( $args ) && $args[0][1] === $args[0][0] + 1 && '...' === $this->parts[ $args[0][0] ] ) {
			return null;
		}
		return array(
			'name'  => strtolower( $name ),
			'args'  => $args,
			'start' => $start,
		);
	}

	/**
	 * Call descriptor.
	 *
	 * @param array $call Call descriptor.
	 * @return string|null Unambiguous global function.
	 */
	public function global_name( array $call ): ?string {
		$name = $call['name'];
		if ( '\\' === $name[0] ) {
			return substr( $name, 1 );
		}
		return $this->function_imports[ $name ] ?? ( $this->qualified_only || isset( $this->functions[ $name ] ) ? null : $name );
	}

	/**
	 * Direct call.
	 *
	 * @param array  $call Direct call.
	 * @param string $name Candidate global name.
	 * @return bool Possible native call.
	 */
	public function possible_global( array $call, string $name ): bool {
		return $this->global_name( $call ) === $name || ( $call['name'] === $name && ! isset( $this->function_imports[ $name ] ) && ( $this->qualified_only || ! is_string( $this->functions[ $name ] ?? null ) ) );
	}

	/**
	 * Token.
	 *
	 * @param int $index Token.
	 * @return bool Match expression rather than a legacy function name.
	 */
	public function match_expression( int $index ): bool {
		if ( 'match' !== strtolower( $this->parts[ $index ] ?? '' ) || '(' !== ( $this->parts[ $index + 1 ] ?? '' ) || in_array( $this->parts[ $index - 1 ] ?? '', array( '->', '::', '?->', 'function', '\\', 'new' ), true ) ) {
			return false;
		}
		$close = $this->pairs[ $index + 1 ] ?? -1;
		return $close > $index && '{' === ( $this->parts[ $close + 1 ] ?? '' );
	}

	/**
	 * Expression range.
	 *
	 * @param array $range Expression range.
	 * @return string|null Literal value.
	 */
	private function range_literal( array $range ): ?string {
		return $range[1] === $range[0] + 1 && T_CONSTANT_ENCAPSED_STRING === $this->id( $range[0] ) ? self::literal( $this->parts[ $range[0] ] ) : null;
	}

	/**
	 * Locate the start of the current same-block statement.
	 *
	 * @param int $index Token.
	 * @return int Result.
	 */
	private function statement_start( int $index ): int {
		$block = $this->block( $index );
		for ( $i = $index - 1; $i > $block; --$i ) {
			if ( isset( $this->pairs[ $i ] ) && $this->pairs[ $i ] < $i ) {
				if ( '}' === $this->parts[ $i ] ) {
					return $i + 1;
				}
				$i = $this->pairs[ $i ];
				continue;
			}
			if ( ';' === $this->parts[ $i ] || in_array( $this->id( $i ), array( T_OPEN_TAG, T_CLOSE_TAG, T_INLINE_HTML ), true ) ) {
				return $i + 1;
			}
		}
		return $block + 1;
	}

	/**
	 * Token.
	 *
	 * @param int $index Token.
	 * @return int Closest lexical brace or -1.
	 */
	private function block( int $index ): int {
		$parent = $this->parents[ $index ] ?? -1;
		while ( $parent >= 0 && '{' !== $this->parts[ $parent ] ) {
			$parent = $this->parents[ $parent ];
		}
		return $parent;
	}

	/**
	 * Statement start.
	 *
	 * @param int $start Statement start.
	 * @param int $end Exclusive end.
	 * @return array|null Previous statement.
	 */
	private function previous( int $start, int $end ): ?array {
		if ( $start <= 0 || ';' !== ( $this->parts[ $start - 1 ] ?? '' ) || $start - 1 <= $this->block( $end ) ) {
			return null;
		}
		$from = $this->statement_start( $start - 1 );
		return $start - $from <= 256 ? array( $from, $start - 1 ) : null;
	}

	/**
	 * Identify type bodies without confusing ::class with a declaration.
	 * Alternate control syntax is deliberately not treated as straight-line flow.
	 */
	private function index_scopes(): void {
		$namespaces = 0;
		$imports    = array();
		$complex    = false;
		foreach ( $this->ids as $i => $id ) {
			if ( T_NAMESPACE === $id ) {
				++$namespaces;
			}
			if ( in_array( $id, array( T_CASE, T_DEFAULT ), true ) ) {
				$this->uncertain_blocks[ $this->block( $i ) ] = true;
			}
			if ( in_array( $id, array( T_ENDIF, T_ENDFOR, T_ENDFOREACH, T_ENDWHILE, T_ENDSWITCH, T_ENDDECLARE ), true ) ) {
				$this->uncertain = true;
			}
			if ( ( in_array( $id, array( T_CLASS, T_INTERFACE, T_TRAIT ), true ) || ( defined( 'T_ENUM' ) && constant( 'T_ENUM' ) === $id ) ) && '::' !== ( $this->parts[ $i - 1 ] ?? '' ) ) {
				for ( $j = $i + 1; isset( $this->parts[ $j ] ); ++$j ) {
					if ( '{' === $this->parts[ $j ] ) {
						$this->type_bodies[ $j ] = true;
						break;
					}
					if ( ';' === $this->parts[ $j ] ) {
						break;
					}
					$j = max( $j, $this->pairs[ $j ] ?? $j );
				}
			}
			if ( T_USE === $id && -1 === $this->parents[ $i ] ) {
				// Grouped/qualified function imports need a complete namespace resolver.
				if ( T_FUNCTION !== $this->id( $i + 1 ) ) {
					continue;
				}
				$start = $i + 2;
				if ( '\\' === ( $this->parts[ $start ] ?? '' ) ) {
					++$start;
				}
				$name  = strtolower( ltrim( $this->parts[ $start ] ?? '', '\\' ) );
				$alias = $name;
				$end   = $start + 1;
				if ( T_AS === $this->id( $end ) ) {
					$alias = strtolower( $this->parts[ $end + 1 ] ?? '' );
					$end  += 2;
				}
				if ( ! preg_match( '/\A[a-z_][a-z0-9_]*\z/D', $name ) || ! preg_match( '/\A[a-z_][a-z0-9_]*\z/D', $alias ) || ';' !== ( $this->parts[ $end ] ?? '' ) || isset( $imports[ $alias ] ) ) {
					$complex = true;
				} else {
					$imports[ $alias ] = $name;
				}
			}
		}
		if ( 1 === $namespaces && ! $complex ) {
			$this->function_imports = $imports;
		}
	}

	/**
	 * Whether the token is in a scope with ambiguous control flow.
	 *
	 * @param int $index Source token.
	 * @return bool Whether a proof must remain unresolved.
	 */
	private function uncertain_at( int $index ): bool {
		if ( $this->uncertain || isset( $this->uncertain_blocks[-1] ) ) {
			return true;
		}
		$block = $this->block( $index );
		while ( $block >= 0 ) {
			if ( isset( $this->uncertain_blocks[ $block ] ) ) {
				return true;
			}
			$block = $this->block( $block );
		}
		return false;
	}

	/**
	 * Index only unconditional global functions; return proof requires one exact parameter and one return.
	 */
	private function index_functions(): void {
		$counts       = array();
		$class_counts = array();
		foreach ( $this->ids as $i => $id ) {
			if ( T_CLASS === $id && T_STRING === $this->id( $i + 1 ) && -1 === $this->parents[ $i ] ) {
				$class                  = strtolower( $this->parts[ $i + 1 ] );
				$class_counts[ $class ] = ( $class_counts[ $class ] ?? 0 ) + 1;
				if ( '{' === ( $this->parts[ $i + 2 ] ?? '' ) ) {
					$this->classes[ $i + 2 ] = array(
						'name'  => $class,
						'final' => T_FINAL === $this->id( $i - 1 ),
					);
				}
			}
			if ( T_FUNCTION !== $id || T_STRING !== $this->id( $i + 1 ) ) {
				continue;
			}
			if ( isset( $this->type_bodies[ $this->parents[ $i ] ] ) || T_USE === $this->id( $i - 1 ) ) {
				continue;
			}
			$name                     = strtolower( $this->parts[ $i + 1 ] );
			$this->functions[ $name ] = false;
			$counts[ $name ]          = ( $counts[ $name ] ?? 0 ) + 1;
		}
		if ( $this->uncertain ) {
			return;
		}
		if ( $this->qualified_only && empty( $this->function_imports ) ) {
			// Single-namespace files can still prove pure helpers whose return calls are explicitly global (e.g. \esc_html).
			$namespace_count = 0;
			foreach ( $this->ids as $token_id ) {
				if ( T_NAMESPACE === $token_id ) {
					++$namespace_count;
				}
			}
			if ( 1 !== $namespace_count ) {
				return;
			}
		}
		$seen = array();
		foreach ( $this->ids as $i => $id ) {
			if ( T_FUNCTION !== $id || T_STRING !== $this->id( $i + 1 ) ) {
				continue;
			}
			$name   = strtolower( $this->parts[ $i + 1 ] );
			$parent = $this->parents[ $i ];
			if ( -1 !== $parent ) {
				$class = $this->classes[ $parent ] ?? null;
				if ( ! $class || ! $class['final'] || 1 !== $class_counts[ $class['name'] ] || ! ( ( T_STATIC === $this->id( $i - 1 ) && T_PUBLIC === $this->id( $i - 2 ) ) || ( T_PUBLIC === $this->id( $i - 1 ) && T_STATIC === $this->id( $i - 2 ) ) ) ) {
					continue;
				}
				$name                     = $class['name'] . '::' . $name;
				$this->functions[ $name ] = false;
			} elseif ( 1 !== ( $counts[ $name ] ?? 0 ) || $this->statement_start( $i ) !== $i || $this->uncertain_at( $i ) ) {
				continue;
			}
			if ( isset( $seen[ $name ] ) ) {
				$this->functions[ $name ] = false;
				continue;
			}
			$seen[ $name ] = true;
			if ( '(' !== ( $this->parts[ $i + 2 ] ?? '' ) || T_VARIABLE !== $this->id( $i + 3 ) || ')' !== ( $this->parts[ $i + 4 ] ?? '' ) ) {
				continue;
			}
			$body = $i + 5;
			if ( ':' === ( $this->parts[ $body ] ?? '' ) && 'string' === ( $this->parts[ $body + 1 ] ?? '' ) ) {
				$body += 2;
			}
			$close = $this->pairs[ $body ] ?? -1;
			if ( '{' !== ( $this->parts[ $body ] ?? '' ) || T_RETURN !== $this->id( $body + 1 ) || ';' !== ( $this->parts[ $close - 1 ] ?? '' ) ) {
				continue;
			}
			$call = $this->call( $body + 2, $close - 1 );
			if ( ! $call || 1 !== count( $call['args'] ) ) {
				continue;
			}
			$arg  = $call['args'][0];
			$kind = $this->escape_kind( $this->global_name( $call ) );
			if ( $kind && $arg[1] === $arg[0] + 1 && $this->parts[ $arg[0] ] === $this->parts[ $i + 3 ] ) {
				$this->functions[ $name ] = $kind;
			}
		}
	}

	/**
	 * Pure return function summaries, no inspected source text.
	 *
	 * @return array Pure return function summaries, no inspected source text.
	 */
	public function summaries(): array {
		// Avoid indexing database operations in unrelated included helpers.
		foreach ( $this->parts as $part ) {
			if ( 'dbdelta' === strtolower( ltrim( $part, '\\' ) ) ) {
				return $this->functions + array( '@database_schema' => ( new Database_Proof( $this ) )->schema_summary() );
			}
		}
		return $this->functions;
	}

	/**
	 * Global function name.
	 *
	 * @param string|null $name Global function name.
	 * @return string|null Output context.
	 */
	private function escape_kind( ?string $name ): ?string {
		if ( null === $name ) {
			return null;
		}
		return array(
			'esc_html'     => 'html',
			'esc_textarea' => 'html',
			'wp_kses_post' => 'html',
			'absint'       => 'html',
			'intval'       => 'html',
			'esc_attr'     => 'attr',
			'esc_url'      => 'url',
		)[ $name ] ?? null;
	}

	/**
	 * Follow only a direct require/require_once in the same straight-line block.
	 * The reader verifies the target location and records its source digest.
	 *
	 * @param int    $before Statement start.
	 * @param string $name   Global helper name.
	 * @return string|null Output context.
	 */
	private function included_summary( int $before, string $name ): ?string {
		if ( ! $this->dependency || $this->qualified_only ) {
			return null;
		}
		$match = null;
		for ( $step = 0; $step < 16; ++$step ) {
			$range = $this->previous( $before, $before );
			if ( ! $range ) {
				break;
			}
			list( $a, $b ) = $range;
			if ( in_array( $this->id( $a ), array( T_REQUIRE, T_REQUIRE_ONCE ), true ) && $b === $a + 4 && T_DIR === $this->id( $a + 1 ) && '.' === $this->parts[ $a + 2 ] ) {
				$path = self::literal( $this->parts[ $a + 3 ] );
				if ( ! is_string( $path ) || '/' !== substr( $path, 0, 1 ) ) {
					return null;
				}
				if ( ! array_key_exists( $path, $this->dependencies ) ) {
					$this->dependencies[ $path ] = call_user_func( $this->dependency, substr( $path, 1 ) );
				}
				$summary = $this->dependencies[ $path ];
				if ( ! is_array( $summary ) ) {
					return null;
				}
				if ( array_key_exists( $name, $summary ) ) {
					if ( $match || ! is_string( $summary[ $name ] ) ) {
						return null;
					}
					$match = $summary[ $name ];
				}
			} elseif ( T_VARIABLE !== $this->id( $a ) || '=' !== ( $this->parts[ $a + 1 ] ?? '' ) || ! $this->expression_kind( $a + 2, $b, $a, 1, false ) ) {
				break;
			}
			$before = $a;
		}
		return $match;
	}

	/**
	 * Trace an escaped value through exact calls and straight-line assignments.
	 * Unknown calls, aliases, references, branches and writes invalidate the trace.
	 *
	 * @param int  $a           Start token.
	 * @param int  $b           Exclusive end.
	 * @param int  $before      Current statement start.
	 * @param int  $depth       Proof recursion depth.
	 * @param bool $allow_cross Allow verified include summaries.
	 * @return array|null Context and evidence basis.
	 */
	private function expression_kind( int $a, int $b, int $before, int $depth = 0, bool $allow_cross = true ): ?array {
		if ( $depth > 8 || $b - $a > 128 || $a >= $b ) {
			return null;
		}
		$call = $this->call( $a, $b );
		if ( $call && 1 === count( $call['args'] ) ) {
			$name = $this->global_name( $call );
			$kind = $this->escape_kind( $name );
			if ( $kind ) {
				return array( $kind, 'wp_output_context' );
			}
			$name = ltrim( $call['name'], '\\' );
			if ( is_string( $this->functions[ $name ] ?? null ) ) {
				return array( $this->functions[ $name ], 'local_function_return' );
			}
			if ( $allow_cross && ! isset( $this->functions[ $name ] ) ) {
				$kind = $this->included_summary( $before, $name );
				if ( $kind ) {
					return array( $kind, 'included_function_return' );
				}
			}
		}
		if ( $b !== $a + 1 || T_VARIABLE !== $this->id( $a ) ) {
			return null;
		}
		$variable = $this->parts[ $a ];
		for ( $step = 0; $step < 32; ++$step ) {
			$range = $this->previous( $before, $before );
			if ( ! $range ) {
				return null;
			}
			list( $start, $end ) = $range;
			if ( T_VARIABLE !== $this->id( $start ) || '=' !== ( $this->parts[ $start + 1 ] ?? '' ) ) {
				return null;
			}
			if ( $variable === $this->parts[ $start ] ) {
				$proof = $this->expression_kind( $start + 2, $end, $start, $depth + 1, $allow_cross );
				return $proof ? array( $proof[0], 'wp_output_context' === $proof[1] ? 'local_dataflow' : $proof[1] ) : null;
			}
			// Even a literal assignment can mutate a previously aliased variable.
			return null;
		}
		return null;
	}

	/**
	 * Recognize an explicit HTML text or attribute shell, not arbitrary template context.
	 *
	 * @param int $index Finding token.
	 * @return string|null Evidence basis.
	 */
	private function output_proof( int $index ): ?string {
		$start = $this->statement_start( $index );
		if ( T_ECHO !== $this->id( $start ) || T_CONSTANT_ENCAPSED_STRING !== $this->id( $start + 1 ) || '.' !== ( $this->parts[ $start + 2 ] ?? '' ) ) {
			return null;
		}
		$prefix = self::literal( $this->parts[ $start + 1 ] );
		if ( null === $prefix ) {
			return null;
		}
		// Find only the next top-level concatenation; nested call arguments are skipped.
		$a = $start + 3;
		$b = $a;
		while ( isset( $this->parts[ $b ] ) && $b - $a <= 128 && ! in_array( $this->parts[ $b ], array( '.', ';', '}' ), true ) ) {
			$b = max( $b, $this->pairs[ $b ] ?? $b ) + 1;
		}
		if ( $index < $a || $index >= $b || '.' !== ( $this->parts[ $b ] ?? '' ) || T_CONSTANT_ENCAPSED_STRING !== $this->id( $b + 1 ) || ';' !== ( $this->parts[ $b + 2 ] ?? '' ) ) {
			return null;
		}
		$suffix = self::literal( $this->parts[ $b + 1 ] );
		$kind   = null;
		if ( preg_match( '/\A<(p|span|div|strong|em|li|label|td|th|h[1-6]|small|code|dd|dt)(?: [a-z][a-z0-9-]*(?:="[a-zA-Z0-9 _:-]*")?)*>\z/D', $prefix, $matches ) && '</' . $matches[1] . '>' === $suffix ) {
			$kind = 'html';
		} elseif ( preg_match( '/\A<(a|span|div|input|button) (title|aria-label|value|class|placeholder)="\z/D', $prefix, $matches ) && '"></' . $matches[1] . '>' === $suffix ) {
			$kind = 'attr';
		} elseif ( '<a href="' === $prefix && '"></a>' === $suffix ) {
			$kind = 'url';
		}
		$proof = $this->expression_kind( $a, $b, $start );
		return $kind && $proof && $kind === $proof[0] ? $proof[1] : null;
	}

	/**
	 * Input token.
	 *
	 * @param int    $index Input token.
	 * @param string $code Rule ID.
	 * @return string|null Evidence basis.
	 */
	private function input_proof( int $index, string $code ): ?string {
		if ( ! in_array( $this->parts[ $index ] ?? '', array( '$_GET', '$_POST', '$_REQUEST', '$_COOKIE' ), true ) || '[' !== ( $this->parts[ $index + 1 ] ?? '' ) || T_CONSTANT_ENCAPSED_STRING !== $this->id( $index + 2 ) || ']' !== ( $this->parts[ $index + 3 ] ?? '' ) ) {
			return null;
		}
		$parent = $this->parents[ $index ];
		if ( $parent < 1 || '(' !== $this->parts[ $parent ] || ( $this->pairs[ $parent ] ?? -1 ) !== $index + 4 ) {
			return null;
		}
		$start = $parent - 1;
		if ( '\\' === ( $this->parts[ $start - 1 ] ?? '' ) ) {
			--$start;
		}
		$call = $this->call( $start, $index + 5 );
		if ( ! $call || in_array( $this->parts[ $start - 1 ] ?? '', array( '->', '::', '?->' ), true ) ) {
			return null;
		}
		if ( 'wp_unslash' !== $this->global_name( $call ) ) {
			return null;
		}
		if ( 'WordPress.Security.ValidatedSanitizedInput.MissingUnslash' === $code ) {
			return 'wp_unslash_context';
		}
		$outer = $this->parents[ $start ];
		if ( $outer < 1 || ( $this->pairs[ $outer ] ?? -1 ) !== $index + 5 || '(' !== $this->parts[ $outer ] ) {
			return null;
		}
		$from = $outer - 1;
		if ( '\\' === ( $this->parts[ $from - 1 ] ?? '' ) ) {
			--$from;
		}
		$outer_call = $this->call( $from, $index + 6 );
		$sanitizers = array(
			'sanitize_text_field',
			'sanitize_textarea_field',
			'sanitize_key',
			'sanitize_email',
			'sanitize_title',
			'sanitize_url',
			'esc_url_raw',
			'sanitize_file_name',
			'rest_sanitize_boolean',
			'wp_kses_post',
			'absint',
			'intval',
			'floatval',
		);
		return $outer_call && ! in_array( $this->parts[ $from - 1 ] ?? '', array( '->', '::', '?->' ), true ) && in_array( $this->global_name( $outer_call ), $sanitizers, true ) ? 'wp_sanitization_context' : null;
	}

	/**
	 * Input token.
	 *
	 * @param int $index Input token.
	 * @return string|null Evidence basis for nonce only.
	 */
	private function nonce_proof( int $index ): ?string {
		if ( ! in_array( $this->parts[ $index ] ?? '', array( '$_GET', '$_POST', '$_REQUEST' ), true ) ) {
			return null;
		}
		$before = $this->statement_start( $index );
		// An explicit terminating negative guard is also evidence. The
		// return must occur in the failure branch, not in an inner condition.
		$guard = $this->negative_guard( $before, 'wp_verify_nonce' );
		if ( $guard && 2 === count( $guard['args'] ) && null !== $this->range_literal( $guard['args'][1] ) ) {
			return 'wp_nonce_context';
		}
		$range = $this->previous( $before, $before );
		if ( ! $range ) {
			return null;
		}
		$call = $this->call( $range[0], $range[1] );
		if ( ! $call || ! $call['args'] || count( $call['args'] ) > 2 ) {
			return null;
		}
		$action = $this->range_literal( $call['args'][0] );
		if ( null === $action || '' === $action || '-1' === $action ) {
			return null;
		}
		if ( ! in_array( $this->global_name( $call ), array( 'check_admin_referer', 'check_ajax_referer' ), true ) ) {
			return null;
		}
		$capability = $this->negative_guard( $range[0], 'current_user_can' );
		return $capability && $capability['args'] && null !== $this->range_literal( $capability['args'][0] ) ? 'wp_nonce_capability_context' : 'wp_nonce_context';
	}

	/**
	 * Verify an immediately preceding, braced `if ( ! function(...) ) { return; }`.
	 * Scope and termination are required; a nonce is not a capability check.
	 *
	 * @param int    $before Current statement index.
	 * @param string $name   Exact trusted function name.
	 * @return array|null Guard call.
	 */
	private function negative_guard( int $before, string $name ): ?array {
		$close = $before - 1;
		$body  = $this->pairs[ $close ] ?? -1;
		if ( '}' !== ( $this->parts[ $close ] ?? '' ) || $body < 1 || $close < $body + 2 || $close > $body + 32 || ';' !== ( $this->parts[ $close - 1 ] ?? '' ) ) {
			return null;
		}
		$terminates = false;
		$first_id   = $this->id( $body + 1 );
		if ( T_RETURN === $first_id ) {
			$terminates = ( $close === $body + 3 ) || ( $close === $body + 4 && in_array( strtolower( $this->parts[ $body + 2 ] ?? '' ), array( 'false', 'null', '0' ), true ) );
		} elseif ( T_EXIT === $first_id ) {
			$terminates = true;
		} else {
			$exit_call = $this->call( $body + 1, $close - 1 );
			if ( $exit_call && in_array( $this->global_name( $exit_call ), array( 'wp_die', 'wp_send_json_error' ), true ) ) {
				$terminates = true;
			}
		}
		if ( ! $terminates ) {
			return null;
		}
		$condition = $this->pairs[ $body - 1 ] ?? -1;
		if ( $condition < 1 || T_IF !== $this->id( $condition - 1 ) || $this->statement_start( $condition - 1 ) !== $condition - 1 || '!' !== ( $this->parts[ $condition + 1 ] ?? '' ) ) {
			return null;
		}
		$call = $this->call( $condition + 2, $body - 1 );
		return $call && $name === $this->global_name( $call ) ? $call : null;
	}

	/**
	 * Validate the common local prepared-query pattern without evaluating SQL.
	 * A literal SELECT template, exact placeholders, direct assignment and one
	 * immediate read call are required. Dynamic identifiers remain reviewable.
	 *
	 * @param int $index Finding token.
	 * @return string|null Evidence basis.
	 */
	private function prepared_query_proof( int $index ): ?string {
		if ( T_VARIABLE !== $this->id( $index ) ) {
			return null;
		}
		$start = $this->statement_start( $index );
		// Accept only a direct read-method statement (possibly assigned).
		$call = $start;
		if ( T_VARIABLE === $this->id( $start ) && '=' === ( $this->parts[ $start + 1 ] ?? '' ) ) {
			$call += 2;
		}
		if ( '$wpdb' !== ( $this->parts[ $call ] ?? '' ) || '->' !== ( $this->parts[ $call + 1 ] ?? '' ) || ! in_array( $this->parts[ $call + 2 ] ?? '', array( 'get_var', 'get_row', 'get_col', 'get_results' ), true ) || '(' !== ( $this->parts[ $call + 3 ] ?? '' ) || $index !== $call + 4 || ')' !== ( $this->parts[ $index + 1 ] ?? '' ) || ';' !== ( $this->parts[ $index + 2 ] ?? '' ) ) {
			return null;
		}
		$previous = $this->previous( $start, $start );
		if ( ! $previous ) {
			return null;
		}
		list( $a, $b ) = $previous;
		if ( $this->parts[ $index ] !== $this->parts[ $a ] || array( '=', '$wpdb', '->', 'prepare', '(' ) !== array_slice( $this->parts, $a + 1, 5 ) || ( $this->pairs[ $a + 5 ] ?? -1 ) !== $b - 1 || T_CONSTANT_ENCAPSED_STRING !== $this->id( $a + 6 ) || ',' !== ( $this->parts[ $a + 7 ] ?? '' ) ) {
			return null;
		}
		$sql = self::literal( $this->parts[ $a + 6 ] );
		if ( null === $sql || ! preg_match( '/\ASELECT\b/i', $sql ) || preg_match( '/[;\x00-\x1f]|--|\/\*/', $sql ) ) {
			return null;
		}
		// Restrict values to scalar positional placeholders; no percent escapes,
		// quoted placeholders, interpolated identifiers or array argument form.
		if ( preg_match( '/[\x22\x27]%[sdf]/', $sql ) || preg_match( '/%(?![sdf])/', $sql ) ) {
			return null;
		}
		$count = preg_match_all( '/%[sdf]/', $sql );
		$args  = 0;
		for ( $i = $a + 8; $i < $b - 1; $i += 2 ) {
			if ( ! in_array( $this->id( $i ), array( T_VARIABLE, T_LNUMBER, T_DNUMBER, T_CONSTANT_ENCAPSED_STRING ), true ) || ( $i + 1 < $b - 1 && ',' !== $this->parts[ $i + 1 ] ) ) {
				return null;
			}
			++$args;
		}
		// Bind the receiver to WordPress's global, rather than a lookalike object.
		$global = $this->previous( $a, $a );
		if ( ! $global || array( 'global', '$wpdb' ) !== array_slice( $this->parts, $global[0], $global[1] - $global[0] ) ) {
			return null;
		}
		return $count && $count === $args ? 'wp_prepared_query' : null;
	}

	/**
	 * Recognize named WordPress callback registrations. Registration never proves authorization.
	 */
	private function index_callbacks(): void {
		foreach ( $this->parts as $i => $part ) {
			if ( ! in_array( strtolower( $part ), array( 'add_action', 'add_filter', 'register_rest_route' ), true ) || '(' !== ( $this->parts[ $i + 1 ] ?? '' ) || ! isset( $this->pairs[ $i + 1 ] ) ) {
				continue;
			}
			$start = '\\' === ( $this->parts[ $i - 1 ] ?? '' ) ? $i - 1 : $i;
			if ( in_array( $this->parts[ $start - 1 ] ?? '', array( '->', '::', '?->', 'function' ), true ) ) {
				continue;
			}
			$call = $this->call( $start, $this->pairs[ $i + 1 ] + 1 );
			if ( ! $call || ! $this->global_name( $call ) ) {
				continue;
			}
			$args = $call['args'];
			if ( 'register_rest_route' === strtolower( $part ) && isset( $args[2] ) ) {
				for ( $j = $args[2][0]; $j < $args[2][1]; ++$j ) {
					$key = self::literal( $this->parts[ $j ] );
					if ( in_array( $key, array( 'callback', 'permission_callback' ), true ) && '=>' === ( $this->parts[ $j + 1 ] ?? '' ) ) {
						$end  = $this->callback_end( $j + 2 );
						$name = $this->callback_name( array( $j + 2, $end ) );
						if ( $name ) {
							$this->callbacks[ strtolower( $name ) ] = true;
						}
					}
				}
			} elseif ( isset( $args[1] ) && null !== $this->range_literal( $args[0] ) ) {
				$name = $this->callback_name( $args[1] );
				if ( $name ) {
					$this->callbacks[ strtolower( $name ) ] = true;
				}
			}
		}
	}

	/**
	 * Callback start.
	 *
	 * @param int $start Callback start.
	 * @return int Exclusive end of a literal callback.
	 */
	private function callback_end( int $start ): int {
		if ( T_ARRAY === $this->id( $start ) ) {
			return ( $this->pairs[ $start + 1 ] ?? $start ) + 1;
		}
		return ( $this->pairs[ $start ] ?? $start ) + 1;
	}

	/**
	 * Callback tokens.
	 *
	 * @param array $range Callback tokens.
	 * @return string|null Named function or class method.
	 */
	private function callback_name( array $range ): ?string {
		$name = $this->range_literal( $range );
		if ( null !== $name && preg_match( '/\A[a-zA-Z_][a-zA-Z0-9_]*(?:::[a-zA-Z_][a-zA-Z0-9_]*)?\z/D', $name ) ) {
			return strtolower( $name );
		}
		list( $a, $b ) = $range;
		if ( T_ARRAY === $this->id( $a ) ) {
			++$a;
		}
		if ( ! in_array( $this->parts[ $a ] ?? '', array( '[', '(' ), true ) || ( $this->pairs[ $a ] ?? -1 ) !== $b - 1 ) {
			return null;
		}
		$class = self::literal( $this->parts[ $a + 1 ] ?? '' );
		$comma = $a + 2;
		if ( T_STRING === $this->id( $a + 1 ) && '::' === ( $this->parts[ $a + 2 ] ?? '' ) && 'class' === strtolower( $this->parts[ $a + 3 ] ?? '' ) ) {
			$class  = $this->parts[ $a + 1 ];
			$comma += 2;
		} elseif ( '$this' === ( $this->parts[ $a + 1 ] ?? '' ) ) {
			$class = $this->class_name( $a );
		}
		$method = self::literal( $this->parts[ $comma + 1 ] ?? '' );
		if ( ! is_string( $class ) || ! is_string( $method ) || ',' !== ( $this->parts[ $comma ] ?? '' ) || $b !== $comma + 3 || ! preg_match( '/\A[a-zA-Z_][a-zA-Z0-9_]*::[a-zA-Z_][a-zA-Z0-9_]*\z/D', $class . '::' . $method ) ) {
			return null;
		}
		return strtolower( $class . '::' . $method );
	}

	/**
	 * Token.
	 *
	 * @param int $index Token.
	 * @return string|null Lexically declared class.
	 */
	private function class_name( int $index ): ?string {
		$block = $this->block( $index );
		while ( $block >= 0 ) {
			if ( isset( $this->classes[ $block ] ) ) {
				return $this->classes[ $block ]['name'];
			}
			$block = $this->block( $block );
		}
		return null;
	}

	/**
	 * Finding token.
	 *
	 * @param int $index Finding token.
	 * @return bool Whether a named hook callback is recognized.
	 */
	public function callback_context( int $index ): bool {
		$block    = $this->block( $index );
		$original = $block;
		if ( isset( $this->callback_blocks[ $original ] ) ) {
			return $this->callback_blocks[ $original ];
		}
		while ( $block >= 0 ) {
			for ( $i = $block - 1; $i >= 0 && $block - $i < 128; --$i ) {
				if ( T_FUNCTION === $this->id( $i ) ) {
					$class                              = $this->class_name( $i );
					$name                               = ( $class ? $class . '::' : '' ) . strtolower( $this->parts[ $i + 1 ] ?? '' );
					$this->callback_blocks[ $original ] = isset( $this->callbacks[ $name ] );
					return $this->callback_blocks[ $original ];
				}
				if ( in_array( $this->parts[ $i ], array( '{', '}', ';' ), true ) ) {
					break;
				}
			}
			$block = $this->block( $block );
		}
		$this->callback_blocks[ $original ] = false;
		return false;
	}

	/**
	 * Prove strict decoding is used solely as input to unsigned-byte unpacking.
	 * An explicit string cast converts a failed decode to empty input; the caller checks length.
	 *
	 * @param int $index Scanner token.
	 * @return string|null Evidence basis.
	 */
	private function binary_unpack_proof( int $index ): ?string {
		$decode = $this->call_at( $index );
		if ( ! $decode || 'base64_decode' !== $this->global_name( $decode ) || 2 !== count( $decode['args'] ) ) {
			return null;
		}
		$strict = $decode['args'][1];
		if ( array( 'true' ) !== array_slice( $this->parts, $strict[0], $strict[1] - $strict[0] ) ) {
			return null;
		}
		$start = $decode['start'];
		$outer = $this->parent( $start );
		$end   = $this->matching( $outer );
		if ( $outer < 1 || $end <= $outer ) {
			return null;
		}
		$from = $outer - 1;
		if ( '\\' === ( $this->parts[ $from - 1 ] ?? '' ) ) {
			--$from;
		}
		$unpack = $this->call( $from, $end + 1 );
		if ( ! $unpack || 'unpack' !== $this->global_name( $unpack ) || 2 !== count( $unpack['args'] ) || 'C*' !== $this->range_literal( $unpack['args'][0] ) ) {
			return null;
		}
		$data = $unpack['args'][1];
		if ( $data[0] + 1 !== $start || T_STRING_CAST !== $this->id( $data[0] ) ) {
			return null;
		}
		// Use the closing delimiter of the inner call's own parenthesis.
		$open       = $decode['start'] + ( '\\' === ( $this->parts[ $decode['start'] ] ?? '' ) ? 2 : 1 );
		$decode_end = $this->matching( $open );
		if ( $decode_end <= $open ) {
			return null;
		}
		return $decode_end + 1 === $data[1] ? 'strict_binary_unpack_cast' : null;
	}

	/**
	 * Detect universal PHP unserialize() calls in third-party vendor files where
	 * the WordPress Coding Standards profile is intentionally skipped.
	 *
	 * @param string $file Relative file path.
	 * @return array Static observations.
	 */
	public function vendor_security_findings( string $file ): array {
		$rows = array();
		foreach ( $this->parts as $i => $part ) {
			if ( 'unserialize' !== strtolower( ltrim( $part, '\\' ) ) ) {
				continue;
			}
			$call = $this->call_at( $i );
			if ( ! $call || ! $this->possible_global( $call, 'unserialize' ) ) {
				continue;
			}
			list( $line, $column ) = $this->location( $i );
			$rows[]                = array(
				'file'     => $file,
				'line'     => $line,
				'column'   => $column,
				'type'     => 'warning',
				'code'     => 'WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize',
				'severity' => 5,
				'message'  => __( 'unserialize() found in third-party library. Verify allowed_classes => false or trusted input.', 'site-internals' ),
				'profiles' => array( 'uibms' ),
			);
		}
		return $rows;
	}

	/**
	 * Prove unserialize() explicitly disables object instantiation via allowed_classes => false.
	 *
	 * @param int $index Scanner token.
	 * @return string|null Evidence basis.
	 */
	private function safe_unserialize_proof( int $index ): ?string {
		$call = $this->call_at( $index );
		if ( ! $call || 'unserialize' !== $this->global_name( $call ) || 2 !== count( $call['args'] ) ) {
			return null;
		}
		list( $a, $b ) = $call['args'][1];
		$open          = $a;
		if ( T_ARRAY === $this->id( $open ) ) {
			++$open;
		}
		if ( ! in_array( $this->parts[ $open ] ?? '', array( '(', '[' ), true ) || ( $this->pairs[ $open ] ?? -1 ) !== $b - 1 ) {
			return null;
		}
		$seen = array();
		for ( $i = $open + 1; $i < $b - 1; ) {
			// A later duplicate, dynamic key or array unpack can override an earlier false value.
			$key = T_CONSTANT_ENCAPSED_STRING === $this->id( $i ) ? self::literal( $this->parts[ $i ] ) : null;
			if ( ! in_array( $key, array( 'allowed_classes', 'max_depth' ), true ) || isset( $seen[ $key ] ) || '=>' !== ( $this->parts[ $i + 1 ] ?? '' ) ) {
				return null;
			}
			$value = $this->parts[ $i + 2 ] ?? '';
			if ( 'allowed_classes' === $key ? 'false' !== strtolower( $value ) : ( T_LNUMBER !== $this->id( $i + 2 ) || ! preg_match( '/\A[0-9]+\z/D', $value ) ) ) {
				return null;
			}
			$seen[ $key ] = true;
			$i           += 3;
			if ( $i === $b - 1 ) {
				break;
			}
			if ( ',' !== ( $this->parts[ $i ] ?? '' ) ) {
				return null;
			}
			++$i;
		}
		return isset( $seen['allowed_classes'] ) ? 'unserialize_no_classes' : null;
	}

	/**
	 * A path API cannot preserve an open stream's offset, socket or lifetime.
	 * Require a side-effect-free guard immediately around the reported call.
	 * This never establishes safety of opening a path or ownership of the stream.
	 *
	 * @param array  $call Direct global call.
	 * @param int    $end  Closing parenthesis.
	 * @param string $name Operation.
	 */
	private function descriptor_proof( array $call, int $end, string $name ): ?string {
		$args = $call['args'];
		if ( count( $args ) !== ( 'fclose' === $name ? 1 : 2 ) ) {
			return null;
		}
		foreach ( $args as $range ) {
			if ( $range[1] !== $range[0] + 1 || T_VARIABLE !== $this->id( $range[0] ) ) {
				return null;
			}
		}
		$handle = $this->parts[ $args[0][0] ];
		$guard  = array_merge(
			array( 'static', 'fn', '(', ')', '=>' ),
			self::native_tokens( 'is_resource' ),
			array( '(', $handle, ')', '&&', "'stream'", '===' ),
			self::native_tokens( 'get_resource_type' ),
			array( '(', $handle, ')', '?' )
		);
		$from   = $call['start'] - count( $guard );
		if ( $from < 0 || T_FN !== $this->id( $from + 1 ) || array_slice( $this->parts, $from, count( $guard ) ) !== $guard ||
			array_slice( $this->parts, $end + 1, 2 ) !== array( ':', 'false' ) ||
			! in_array( $this->parts[ $end + 3 ] ?? '', array( ')', ',', ';' ), true ) ) {
			return null;
		}
		return 'guarded_stream_descriptor';
	}

	/**
	 * PHP 7 tokenizes the global separator separately.
	 *
	 * @param string $name Global identifier.
	 */
	private static function native_tokens( string $name ): array {
		return PHP_VERSION_ID < 80000 ? array( '\\', $name ) : array( '\\' . $name );
	}

	/**
	 * Match a complete isolated method body. A fresh local snapshot must be
	 * restored unconditionally, with no possible rebinding or intervening use.
	 *
	 * @param int $start Global call start.
	 * @param int $end   Closing parenthesis.
	 */
	private function mask_restore_proof( int $start, int $end ): ?string {
		$cleanup = $this->parent( $start );
		$body    = $this->parent( $cleanup );
		if ( $body < 6 || ! $this->type_member( $body ) || T_FUNCTION !== $this->id( $body - 6 ) ||
			T_VARIABLE !== $this->id( $body - 2 ) || T_VARIABLE !== $this->id( $body + 1 ) ||
			$this->matching( $body ) !== $end + 3 || $cleanup !== $start - 1 ) {
			return null;
		}
		$argument = $this->parts[ $body - 2 ];
		$saved    = $this->parts[ $body + 1 ];
		$method   = $this->parts[ $cleanup - 7 ] ?? '';
		if ( $argument === $saved || T_STRING !== $this->id( $cleanup - 7 ) ||
			array_slice( $this->parts, $body - 4, 4 ) !== array( '(', 'callable', $argument, ')' ) ||
			in_array( $saved, array( '$this', '$GLOBALS', '$_GET', '$_POST', '$_REQUEST', '$_SERVER', '$_COOKIE', '$_FILES', '$_ENV', '$_SESSION' ), true ) ) {
			return null;
		}
		$expected = array_merge(
			array( '{', $saved, '=' ),
			self::native_tokens( 'error_reporting' ),
			array( '(', ')', ';', 'try', '{', 'return', 'self', '::', $method, '(', $argument, ')', ';', '}', 'finally', '{' ),
			self::native_tokens( 'error_reporting' ),
			array( '(', $saved, ')', ';', '}', '}' )
		);
		return count( $expected ) === $end + 4 - $body && array_slice( $this->parts, $body, count( $expected ) ) === $expected ? 'error_mask_restore' : null;
	}

	/**
	 * Verify a non-logging warning/notice handler around one synchronous call.
	 * Reject wider masks, extra statements and conditional or missing cleanup.
	 *
	 * @param int $start Global handler registration.
	 * @param int $end   Closing parenthesis.
	 */
	private function handler_proof( int $start, int $end ): ?string {
		$body     = $this->parent( $start );
		$callback = $this->parts[ $end + 5 ] ?? '';
		$caught   = $this->parts[ $this->matching( $end + 11 ) - 1 ] ?? '';
		if ( $body < 6 || ! $this->type_member( $body ) || T_FUNCTION !== $this->id( $body - 6 ) ||
			array_slice( $this->parts, $body - 4, 4 ) !== array( '(', 'callable', $callback, ')' ) ||
			T_VARIABLE !== $this->id( $end + 5 ) || T_VARIABLE !== $this->id( $this->matching( $end + 11 ) - 1 ) ||
			! in_array( $this->parts[ $start - 1 ] ?? '', array( '{', ';', '}' ), true ) ) {
			return null;
		}
		$expected = array_merge(
			self::native_tokens( 'set_error_handler' ),
			array( '(', 'static', 'fn', '(', ')', '=>', 'true', ',' ),
			self::native_tokens( 'E_WARNING' ),
			array( '|' ),
			self::native_tokens( 'E_NOTICE' ),
			array( ')', ';', 'try', '{', 'return', $callback, '(', ')', ';', '}', 'catch', '(' ),
			self::native_tokens( 'Throwable' ),
			array( $caught, ')', '{', 'return', 'false', ';', '}', 'finally', '{' ),
			self::native_tokens( 'restore_error_handler' ),
			array( '(', ')', ';', '}' )
		);
		return $this->matching( $body ) === $start + count( $expected ) && array_slice( $this->parts, $start, count( $expected ) ) === $expected ? 'scoped_warning_handler' : null;
	}

	/**
	 * Require a direct global call at the reported position and an exact statement.
	 * Comments, file names and developer notes never participate in these proofs.
	 *
	 * @param int    $index Function token.
	 * @param string $name Expected native operation.
	 */
	private function runtime_proof( int $index, string $name ): ?string {
		$call = $this->call_at( $index );
		if ( ! $call || '\\' . $name !== $call['name'] ) {
			return null;
		}
		$start = $call['start'];
		$end   = $this->matching( $index + 1 );
		if ( in_array( $name, array( 'fread', 'fwrite', 'fclose' ), true ) ) {
			return $this->descriptor_proof( $call, $end, $name );
		}
		if ( ';' !== ( $this->parts[ $end + 1 ] ?? '' ) ) {
			return null;
		}
		if ( 'set_error_handler' === $name ) {
			return $this->handler_proof( $start, $end );
		}
		if ( 'error_reporting' === $name ) {
			if ( $call['args'] ) {
				return $this->mask_restore_proof( $start, $end );
			}
			return $end === $index + 2 && '=' === ( $this->parts[ $start - 1 ] ?? '' ) && T_VARIABLE === $this->id( $start - 2 )
				&& in_array( $this->parts[ $start - 3 ] ?? '', array( ';', '{', '}' ), true ) ? 'error_mask_snapshot' : null;
		}
		if ( 'ini_set' === $name ) {
			return in_array( $this->parts[ $start - 1 ] ?? '', array( ';', '{', '}' ), true )
				&& array_slice( $this->parts, $index + 2, 4 ) === array( "'display_errors'", ',', "'0'", ')' ) ? 'disable_error_display' : null;
		}
		if ( 'base64_encode' !== $name || $start < 6 || '{' !== $this->parts[ $start - 6 ] ) {
			return null;
		}
		$variable = $this->parts[ $start - 5 ];
		if ( T_VARIABLE !== $this->id( $start - 5 ) ||
			array_slice( $this->parts, $start - 4, 4 ) !== array( '[', "'original_message_base64'", ']', '=' ) ||
			array_slice( $this->parts, $index + 2, 7 ) !== array( $variable, '[', "'message'", ']', ')', ';', '}' ) ) {
			return null;
		}
		// Match the entire condition, including both reads from the same array.
		$open = $this->matching( $start - 7 );
		if ( $open < 1 || T_IF !== $this->id( $open - 1 ) || $start - $open > 40 ) {
			return null;
		}
		$guard = array_slice( $this->parts, $open + 1, $start - $open - 8 );
		// PHP 7 splits the global namespace separator from the function name.
		$string   = PHP_VERSION_ID < 80000 ? array( '\\', 'is_string' ) : array( '\\is_string' );
		$match    = PHP_VERSION_ID < 80000 ? array( '\\', 'preg_match' ) : array( '\\preg_match' );
		$expected = array_merge(
			$string,
			array( '(', $variable, '[', "'message'", ']', '??', 'null', ')', '&&', '1', '!==' ),
			$match,
			array( '(', "'//u'", ',', $variable, '[', "'message'", ']', ')' )
		);
		return $guard === $expected ? 'invalid_utf8_evidence' : null;
	}

	/**
	 * Accept plain, distinct locals only. No aliases for request data, globals
	 * or the current object can stand in for local evidence.
	 *
	 * @param array $variables Local variable tokens.
	 */
	private static function distinct_locals( array $variables ): bool {
		foreach ( $variables as $name ) {
			if ( ! preg_match( '/\A\$[a-z][a-zA-Z0-9_]*\z/D', $name ) || '$this' === $name ) {
				return false;
			}
		}
		return count( array_unique( $variables ) ) === count( $variables );
	}

	/**
	 * Only recognize an unconnected initializer in a final wpdb subclass.
	 * Require a parameterless private factory, explicit timeouts, failure
	 * cleanup and no credential access, connection or query in that factory.
	 *
	 * @param int $index Native initialization token.
	 */
	private function handle_factory_proof( int $index ): ?string {
		$body  = $this->parent( $index );
		$class = $this->parent( $body );
		$base  = self::native_tokens( 'wpdb' );
		$start = $class - count( $base ) - 4;
		if ( $start < 0 || ! $this->type_member( $body ) || T_CLASS !== $this->id( $start + 1 ) ||
			T_STRING !== $this->id( $start + 2 ) || T_STRING !== $this->id( $body - 3 ) ||
			$index !== $body + 2 + count( self::native_tokens( 'mysqli_init' ) ) ) {
			return null;
		}
		$declaration = array_merge( array( 'final', 'class', $this->parts[ $start + 2 ], 'extends' ), $base );
		$signature   = array( 'private', 'static', 'function', $this->parts[ $body - 3 ], '(', ')' );
		if ( array_slice( $this->parts, $start, count( $declaration ) ) !== $declaration ||
			array_slice( $this->parts, $body - 6, 6 ) !== $signature ) {
			return null;
		}
		$handle = $this->parts[ $body + 1 ] ?? '';
		$ready  = $this->parts[ $index + 14 ] ?? '';
		if ( ! self::distinct_locals( array( $handle, $ready ) ) ) {
			return null;
		}
		$expected = array_merge(
			array( '{', $handle, '=' ),
			self::native_tokens( 'mysqli_init' ),
			array( '(', ')', ';', 'if', '(', '!', $handle, ')', '{', 'return', 'false', ';', '}' ),
			array( $ready, '=', 'false', ';', 'try', '{', $ready, '=', $handle, '->', 'options', '(' ),
			self::native_tokens( 'MYSQLI_OPT_CONNECT_TIMEOUT' ),
			array( ',', '1', ')', '&&', $handle, '->', 'options', '(' ),
			self::native_tokens( 'MYSQLI_OPT_READ_TIMEOUT' ),
			array( ',', '1', ')', ';', 'return', $ready, '?', $handle, ':', 'false', ';', '}', 'finally', '{' ),
			array( 'if', '(', '!', $ready, ')', '{', $handle, '->', 'close', '(', ')', ';', '}', '}', '}' )
		);
		return $this->matching( $body ) === $body + count( $expected ) - 1 &&
			array_slice( $this->parts, $body, count( $expected ) ) === $expected ? 'wpdb_handle_factory' : null;
	}

	/**
	 * A terminal change to the WordPress script context. Match the two
	 * equivalent paths, TLS condition, recursion guard, fixed literal core
	 * file and exit. This does not establish who configured the route.
	 *
	 * @param int $index Reported global.
	 */
	private function login_context_proof( int $index ): ?string {
		$tls   = $this->parent( $index );
		$route = $this->parent( $tls );
		$start = $this->matching( $route - 1 ) - 1;
		if ( $start < 0 || ! $this->type_member( $this->parent( $start ) ) || T_IF !== $this->id( $start ) ||
			T_VARIABLE !== $this->id( $start + 2 ) ||
			T_VARIABLE !== $this->id( $start + 4 ) || $index !== $tls + 18 ) {
			return null;
		}
		$path  = $this->parts[ $start + 2 ];
		$alias = $this->parts[ $start + 4 ];
		if ( ! self::distinct_locals( array( $path, $alias ) ) ) {
			return null;
		}
		$expected = array_merge(
			array( 'if', '(', $path, '===', $alias, '||' ),
			self::native_tokens( 'rtrim' ),
			array( '(', $alias, ',', "'/'", ')', '===', $path, ')', '{' ),
			self::native_tokens( 'nocache_headers' ),
			array( '(', ')', ';', 'if', '(' ),
			self::native_tokens( 'is_ssl' ),
			array( '(', ')', ')', '{', 'if', '(', '(', '$GLOBALS', '[', "'pagenow'", ']', '??', "''", ')' ),
			array( '===', "'wp-login.php'", ')', '{', 'return', ';', '}' ),
			array( '$GLOBALS', '[', "'pagenow'", ']', '=', "'wp-login.php'", ';' ),
			array( 'global', '$error', ',', '$interim_login', ',', '$action', ',', '$user_login', ';', 'require' ),
			self::native_tokens( 'ABSPATH' ),
			array( '.', "'wp-login.php'", ';', 'exit', ';', '}' )
		);
		return $this->matching( $tls ) === $start + count( $expected ) - 1 &&
			array_slice( $this->parts, $start, count( $expected ) ) === $expected ? 'terminal_core_login' : null;
	}

	/**
	 * Match a declared public instance field on a reflected namespaced type.
	 * Require the same fully qualified return type, literal field spelling,
	 * object, reflection and public/non-static check throughout the factory.
	 *
	 * @param int $index Property token.
	 */
	private function declared_field_proof( int $index ): ?string {
		$body = $this->parent( $index );
		if ( $body < 9 || ! $this->type_member( $body ) || $this->matching( $body ) !== $index + 7 ||
			$index - $body < 32 || $index - $body > 96 || T_STRING !== $this->id( $index ) || T_CONSTANT_ENCAPSED_STRING !== $this->id( $index - 14 ) ) {
			return null;
		}
		$first = $body - 1;
		// In PHP 7 the return type contains separate identifiers and separators.
		while ( $first > $body - 32 && $first > 0 && in_array( $this->id( $first - 1 ), array( T_STRING, T_NS_SEPARATOR ), true ) ) {
			--$first;
		}
		$type = array_slice( $this->parts, $first, $body - $first );
		if ( $first < 7 || ! preg_match( '/\A(?:\\\\[a-zA-Z_][a-zA-Z0-9_]*){2,}\z/D', implode( '', $type ) ) ||
			T_STRING !== $this->id( $first - 4 ) || array_slice( $this->parts, $first - 7, 7 ) !== array( 'private', 'static', 'function', $this->parts[ $first - 4 ], '(', ')', ':' ) ) {
			return null;
		}
		$reflection = $this->parts[ $body + 1 ];
		$property   = $this->parts[ $index - 30 - count( self::native_tokens( 'RuntimeException' ) ) ];
		$object     = $this->parts[ $index - 2 ];
		$name       = $this->parts[ $index ];
		if ( ! self::distinct_locals( array( $reflection, $property, $object ) ) ) {
			return null;
		}
		$expected = array_merge(
			array( '{', $reflection, '=', 'new' ),
			self::native_tokens( 'ReflectionClass' ),
			array( '(' ),
			$type,
			array( '::', 'class', ')', ';', $property, '=', $reflection, '->', 'getProperty', '(', "'" . $name . "'", ')', ';' ),
			array( 'if', '(', '!', $property, '->', 'isPublic', '(', ')', '||', $property, '->', 'isStatic', '(', ')', ')', '{', 'throw', 'new' ),
			self::native_tokens( 'RuntimeException' ),
			array( '(', $this->parts[ $index - 14 ], ')', ';', '}' ),
			array( $object, '=', $reflection, '->', 'newInstanceWithoutConstructor', '(', ')', ';' ),
			array( $object, '->', $name, '=', 'false', ';', 'return', $object, ';', '}' )
		);
		return array_slice( $this->parts, $body, count( $expected ) ) === $expected ? 'declared_public_field' : null;
	}

	/**
	 * Original finding.
	 *
	 * @param array $row Original finding.
	 * @return string|null Independent evidence, never inferred from an annotation.
	 */
	public function proof( array $row ): ?string {
		$index = $this->position( $row );
		if ( null === $index || $this->uncertain_at( $index ) ) {
			return null;
		}
		if ( isset( self::RUNTIME_CALLS[ $row['code'] ] ) ) {
			return $this->runtime_proof( $index, self::RUNTIME_CALLS[ $row['code'] ] );
		}
		switch ( $row['code'] ) {
			case 'WordPress.DB.RestrictedFunctions.mysql_mysqli_init':
				return $this->handle_factory_proof( $index );
			case 'WordPress.WP.GlobalVariablesOverride.Prohibited':
				return $this->login_context_proof( $index );
			case 'WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase':
				return $this->declared_field_proof( $index );
			case 'WordPress.Security.EscapeOutput.OutputNotEscaped':
				return $this->output_proof( $index );
			case 'WordPress.Security.ValidatedSanitizedInput.InputNotSanitized':
			case 'WordPress.Security.ValidatedSanitizedInput.MissingUnslash':
				return $this->input_proof( $index, $row['code'] );
			case 'WordPress.Security.NonceVerification.Missing':
			case 'WordPress.Security.NonceVerification.Recommended':
				return $this->nonce_proof( $index );
			case 'WordPress.DB.PreparedSQL.NotPrepared':
				return $this->prepared_query_proof( $index );
			case 'WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode':
				return $this->binary_unpack_proof( $index );
			case 'WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize':
				return $this->safe_unserialize_proof( $index );
			case 'WordPress.DB.DirectDatabaseQuery.DirectQuery':
			case 'WordPress.DB.DirectDatabaseQuery.NoCaching':
			case 'WordPress.DB.DirectDatabaseQuery.SchemaChange':
				$this->database_proof = $this->database_proof ?? new Database_Proof( $this, $this->dependency );
				return $this->database_proof->proof( $index, $row['code'] );
		}
		return null;
	}

	/**
	 * Function name start.
	 *
	 * @param int  $index           Function name start.
	 * @param bool $allow_reference Allow first-class callable references for compatibility analysis.
	 * @return array|null Direct call span.
	 */
	public function call_at( int $index, bool $allow_reference = false ): ?array {
		$start = '\\' === ( $this->parts[ $index - 1 ] ?? '' ) ? $index - 1 : $index;
		if ( in_array( $this->parts[ $start - 1 ] ?? '', array( '->', '::', '?->', 'function', 'new', '&' ), true ) || '(' !== ( $this->parts[ $index + 1 ] ?? '' ) || ! isset( $this->pairs[ $index + 1 ] ) ) {
			return null;
		}
		return $this->call( $start, $this->pairs[ $index + 1 ] + 1, $allow_reference );
	}

	/**
	 * Scanner finding.
	 *
	 * @param array $row Scanner finding.
	 * @return bool Legacy proof has an exact, unambiguous source operation.
	 */
	public function legacy_proof_allowed( array $row ): bool {
		if ( $this->uncertain || $this->qualified_only ) {
			return false;
		}
		$index = $this->position( $row );
		if ( null === $index ) {
			return false;
		}
		$call = $this->call_at( $index );
		$name = $call ? $this->global_name( $call ) : null;
		return ( 'serialize' === $name && ! isset( $this->functions['hash'] ) ) || ( 'base64_decode' === $name && ! isset( $this->functions['unpack'] ) );
	}

	/**
	 * Test a monotonic integer comparison without evaluating inspected code.
	 *
	 * @param string $operator Comparison operator.
	 * @param int    $boundary Literal PHP_VERSION_ID boundary.
	 * @param int    $minimum Introduction or removal version.
	 * @param bool   $before  Whether the API is removed at the boundary.
	 * @return bool Proven version range.
	 */
	private static function version_bound( string $operator, int $boundary, int $minimum, bool $before ): bool {
		if ( $before ) {
			return ( '<' === $operator && $boundary <= $minimum ) || ( '<=' === $operator && $boundary < $minimum );
		}
		return ( '>=' === $operator && $boundary >= $minimum ) || ( '>' === $operator && $boundary >= $minimum - 1 );
	}

	/**
	 * Resolve only an exact global version constant on either PHP tokenizer.
	 *
	 * @param array  $parts Exact constant tokens.
	 * @param string $name  Built-in PHP constant.
	 * @return bool Whether the constant is unambiguous.
	 */
	private function version_constant( array $parts, string $name ): bool {
		return array( '\\', $name ) === $parts || array( '\\' . $name ) === $parts || ( ! $this->qualified_only && array( $name ) === $parts );
	}

	/**
	 * Recognize only positive, braced version/function guards. A guard cannot
	 * protect syntax that older PHP must parse, or an arbitrary later callback.
	 *
	 * @param int    $index   Call token.
	 * @param string $name    PHP function name.
	 * @param int    $minimum First version providing this function, as PHP_VERSION_ID.
	 * @param bool   $before_version Check an upper version bound instead of a lower bound.
	 * @return bool Guard verified.
	 */
	public function guarded( int $index, string $name, int $minimum, bool $before_version = false ): bool {
		if ( $this->uncertain_at( $index ) ) {
			return false;
		}
		$block = $this->block( $index );
		while ( $block >= 0 ) {
			$end  = $block - 1;
			$open = $this->pairs[ $end ] ?? -1;
			if ( $open < 1 || ')' !== ( $this->parts[ $end ] ?? '' ) || T_IF !== $this->id( $open - 1 ) ) {
				return false;
			}
			$a         = $open + 1;
			$condition = array_slice( $this->parts, $a, $end - $a );
			if ( count( $condition ) >= 3 && $this->version_constant( array_slice( $condition, 0, -2 ), 'PHP_VERSION_ID' ) && T_LNUMBER === $this->id( $end - 1 ) && preg_match( '/\A[1-9][0-9]{4,5}\z/D', $this->parts[ $end - 1 ] ) && self::version_bound( $this->parts[ $end - 2 ], (int) $this->parts[ $end - 1 ], $minimum, $before_version ) ) {
				return true;
			}
			$call = $this->call( $a, $end );
			if ( $call && 'function_exists' === $this->global_name( $call ) && 1 === count( $call['args'] ) && strtolower( (string) $this->range_literal( $call['args'][0] ) ) === $name ) {
				return true;
			}
			if ( $call && 'version_compare' === $this->global_name( $call ) && 3 === count( $call['args'] ) ) {
				$args    = $call['args'];
				$version = $this->range_literal( $args[1] );
				if ( $this->version_constant( array_slice( $this->parts, $args[0][0], $args[0][1] - $args[0][0] ), 'PHP_VERSION' ) && is_string( $version ) && preg_match( '/\A(\d{1,2})\.(\d{1,2})(?:\.(\d{1,2}))?\z/D', $version, $m ) ) {
					$version_id = 10000 * (int) $m[1] + 100 * (int) $m[2] + (int) ( $m[3] ?? 0 );
					if ( ( $before_version ? ( '<' === $this->range_literal( $args[2] ) && $version_id <= $minimum ) : ( '>=' === $this->range_literal( $args[2] ) && $version_id >= $minimum ) ) ) {
						return true;
					}
				}
			}
			$block = $this->block( $block );
		}
		return false;
	}
}
