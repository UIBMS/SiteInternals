<?php
/**
 * Structural evidence for native database operations without a high-level API.
 *
 * @package Site_Internals
 */

namespace UIBMS\WPInternals\Inspector;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** SQL evidence is limited to the exact operation, not a security or cost certification. */
final class Database_Proof {
	/**
	 * Source token index.
	 *
	 * @var Source_Context
	 */
	private $context;
	/**
	 * Significant source tokens.
	 *
	 * @var array
	 */
	private $parts;
	/**
	 * Verified dependency loader.
	 *
	 * @var callable|null
	 */
	private $dependency;
	/**
	 * Lazily resolved schema summaries.
	 *
	 * @var array|null
	 */
	private $schema_summaries;
	/**
	 * Local owned-schema summary.
	 *
	 * @var array|null
	 */
	private $local_schema;
	/**
	 * Resolved class names by declaring scope.
	 *
	 * @var array
	 */
	private $class_names = array();
	/**
	 * Lexical function body and captured receiver indexes.
	 *
	 * @var array
	 */
	private $functions = array();
	/**
	 * Source-positioned native SQL calls.
	 *
	 * @var array
	 */
	private $queries = array();
	/**
	 * Captured receiver tokens.
	 *
	 * @var array
	 */
	private $captures = array();
	/**
	 * Direct non-reference capture token positions.
	 *
	 * @var array
	 */
	private $capture_variables = array();

	/**
	 * Index only inert source; never execute the inspected plugin.
	 *
	 * @param Source_Context $context    Source token index.
	 * @param callable|null  $dependency Verified dependency loader.
	 */
	public function __construct( Source_Context $context, ?callable $dependency = null ) {
		$this->dependency = $dependency;
		$this->context    = $context;
		$this->parts      = $context->parts();
		foreach ( $this->parts as $i => $part ) {
			if ( T_FUNCTION !== $context->id( $i ) ) {
				continue;
			}
			$open = $i + 1;
			if ( '&' === ( $this->parts[ $open ] ?? '' ) ) {
				++$open;
			}
			$name = '';
			if ( T_STRING === $context->id( $open ) ) {
				$name = strtolower( $this->parts[ $open ] );
				++$open;
			}
			$end = $context->matching( $open );
			if ( '(' !== ( $this->parts[ $open ] ?? '' ) || $end <= $open ) {
				continue;
			}
			$body      = $end + 1;
			$captured  = false;
			$variables = array();
			if ( T_USE === $context->id( $body ) && '(' === ( $this->parts[ $body + 1 ] ?? '' ) ) {
				$close = $context->matching( $body + 1 );
				if ( $close <= $body ) {
					continue;
				}
				for ( $j = $body + 2; $j < $close; ++$j ) {
					if ( T_VARIABLE === $context->id( $j ) && '&' !== $this->parts[ $j - 1 ] ) {
						$variables[ $this->parts[ $j ] ] = true;
						$this->capture_variables[ $j ]   = true;
					}
					if ( '$wpdb' === $this->parts[ $j ] && '&' !== $this->parts[ $j - 1 ] ) {
						$captured             = true;
						$this->captures[ $j ] = true;
					}
				}
				$body = $close + 1;
			}
			// A signature may include a return type, but must have a literal body.
			for ( $j = 0; $j < 16 && isset( $this->parts[ $body ] ); ++$j ) {
				if ( in_array( $this->parts[ $body ], array( '{', ';', '}' ), true ) ) {
					break;
				}
				++$body;
			}
			if ( '{' === ( $this->parts[ $body ] ?? '' ) ) {
				$this->functions[ $body ] = array(
					'global'    => false,
					'capture'   => $captured,
					'unsafe'    => false,
					'name'      => $name,
					'variables' => $variables,
				);
			}
		}
		foreach ( $this->parts as $i => $part ) {
			if ( '$wpdb' !== $part ) {
				continue;
			}
			$scope = $this->scope( $i );
			if ( $scope < 0 || isset( $this->captures[ $i ] ) ) {
				continue;
			}
			if ( T_GLOBAL === $context->id( $i - 1 ) && ';' === ( $this->parts[ $i + 1 ] ?? '' ) && $context->parent( $i ) === $scope ) {
				$this->functions[ $scope ]['global'] = $i;
			} elseif ( '->' !== ( $this->parts[ $i + 1 ] ?? '' ) || '&' === ( $this->parts[ $i - 1 ] ?? '' ) ) {
				// Reject replacement, reference alias, by-reference argument and unrecognized use.
				$this->functions[ $scope ]['unsafe'] = true;
			}
		}
		foreach ( $this->parts as $i => $part ) {
			if ( '$wpdb' !== $part || ! $this->native_receiver( $i ) ) {
				continue;
			}
			$sql = $this->sql_call( $i );
			if ( $sql ) {
				$this->queries[ $i ] = $sql;
			}
		}
	}

	/**
	 * Find the innermost known function scope.
	 *
	 * @param int $index Source token.
	 * @return int Scope or -1.
	 */
	private function scope( int $index ): int {
		for ( $i = $this->context->parent( $index ); $i >= 0; $i = $this->context->parent( $i ) ) {
			if ( isset( $this->functions[ $i ] ) ) {
				return $i;
			}
		}
		return -1;
	}

	/**
	 * Resolve a direct native global or a by-value lexical capture, not a lookalike.
	 *
	 * @param int $index Receiver token.
	 * @return bool Binding is established.
	 */
	private function native_receiver( int $index ): bool {
		$scope = $this->scope( $index );
		if ( $scope < 0 || $this->functions[ $scope ]['unsafe'] ) {
			return false;
		}
		$binding = $this->functions[ $scope ];
		if ( false !== $binding['global'] ) {
			return $binding['global'] < $index;
		}
		return $binding['capture'] && $this->native_receiver( $scope );
	}

	/**
	 * Split one exact object-method call into positional argument spans.
	 *
	 * @param int $index Receiver token.
	 * @return array|null Method call.
	 */
	private function method( int $index ): ?array {
		$parts = $this->parts;
		$open  = $index + 3;
		$close = $this->context->matching( $open );
		if ( array( '$wpdb', '->' ) !== array_slice( $parts, $index, 2 ) || T_STRING !== $this->context->id( $index + 2 ) || '(' !== ( $parts[ $open ] ?? '' ) || $close <= $open ) {
			return null;
		}
		$args = array();
		$from = $open + 1;
		for ( $i = $from; $i < $close; ++$i ) {
			$end = $this->context->matching( $i );
			if ( $end > $i ) {
				$i = $end;
			} elseif ( ',' === $parts[ $i ] ) {
				$args[] = array( $from, $i );
				$from   = $i + 1;
			}
		}
		if ( $from < $close ) {
			$args[] = array( $from, $close );
		}
		return array(
			'method' => strtolower( $parts[ $index + 2 ] ),
			'args'   => $args,
			'end'    => $close + 1,
		);
	}

	/**
	 * Literal argument, not dynamic SQL or string interpolation.
	 *
	 * @param array $range Argument range.
	 * @return string|null Literal.
	 */
	private function literal( array $range ): ?string {
		return $range[1] === $range[0] + 1 && T_CONSTANT_ENCAPSED_STRING === $this->context->id( $range[0] ) ? Source_Context::literal( $this->parts[ $range[0] ] ) : null;
	}

	/**
	 * Match a native read/write of one literal, positionally prepared template.
	 *
	 * @param int $index Receiver token.
	 * @return array|null SQL operation.
	 */
	private function sql_call( int $index ): ?array {
		$call = $this->method( $index );
		if ( ! $call || ! in_array( $call['method'], array( 'query', 'get_var', 'get_col', 'get_row', 'get_results' ), true ) || ! $call['args'] || count( $call['args'] ) > 2 ) {
			return null;
		}
		$first  = $call['args'][0];
		$sql    = $this->literal( $first );
		$sql_at = $first[0];
		$args   = array();
		if ( null === $sql ) {
			$prepare = $this->method( $first[0] );
			if ( ! $prepare || 'prepare' !== $prepare['method'] || $prepare['end'] !== $first[1] || ! $prepare['args'] ) {
				return null;
			}
			$sql    = $this->literal( $prepare['args'][0] );
			$sql_at = $prepare['args'][0][0];
			$args   = array_slice( $prepare['args'], 1 );
		}
		if ( null === $sql || preg_match( '/[;\x00-\x08\x0b\x0c\x0e-\x1f]|--|\/\*|#|%(?![idsf])|[\x22\x27]%[idsf]/', $sql ) ) {
			return null;
		}
		if ( count( $args ) !== preg_match_all( '/%[idsf]/', $sql ) ) {
			return null;
		}
		$call['sql_at'] = $sql_at;
		$call['sql']    = preg_replace( '/\s+/', ' ', trim( $sql ) );
		$call['bound']  = array_map(
			function ( $range ) {
				return array_slice( $this->parts, $range[0], $range[1] - $range[0] );
			},
			$args
		);
		return $call;
	}

	/**
	 * Recognize an exact atomic compare-and-swap on raw option values.
	 *
	 * @param array $query SQL operation.
	 * @return array|null Constant key token identity.
	 */
	private function option_cas( array $query ): ?array {
		if ( 'query' !== $query['method'] || array( '$wpdb', '->', 'options' ) !== ( $query['bound'][0] ?? null ) ) {
			return null;
		}
		$sql = $query['sql'];
		$key = null;
		if ( preg_match( "/\\AUPDATE %i SET option_value = %s(?:, autoload = 'off')? WHERE option_name = %s AND BINARY option_value = %s\\z/iD", $sql ) ) {
			$key = $query['bound'][2];
		} elseif ( preg_match( '/\ADELETE FROM %i WHERE option_name = %s AND BINARY option_value = %s\z/iD', $sql ) ) {
			$key = $query['bound'][1];
		}
		return $key;
	}

	/**
	 * Find declaring type block for same-class key evidence.
	 *
	 * @param int $index Receiver token.
	 * @return int Type body or -1.
	 */
	private function type_scope( int $index ): int {
		for ( $i = $this->context->parent( $index ); $i >= 0; $i = $this->context->parent( $i ) ) {
			if ( $this->context->type_member( $i + 1 ) && '{' === $this->parts[ $i ] ) {
				return $i;
			}
		}
		return -1;
	}

	/**
	 * Verify the same literal or self-constant option is actually used in a CAS.
	 *
	 * @param int   $index Receiver token.
	 * @param array $key Exact key tokens.
	 * @return bool Matching operation.
	 */
	private function has_cas( int $index, array $key ): bool {
		if ( ! ( 1 === count( $key ) && null !== Source_Context::literal( $key[0] ) ) && ! ( 3 === count( $key ) && array( 'self', '::' ) === array_slice( $key, 0, 2 ) && preg_match( '/\A[A-Z_][A-Z0-9_]*\z/D', $key[2] ) ) ) {
			return false;
		}
		$type = $this->type_scope( $index );
		foreach ( $this->queries as $at => $query ) {
			if ( $this->type_scope( $at ) === $type && $key === $this->option_cas( $query ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Check exact key-renaming operations and associated live preflight/keyset reads.
	 * WordPress has no high-level API that renames the existing rows in place.
	 *
	 * @param int   $index Receiver token.
	 * @param array $query SQL operation.
	 * @param bool  $direct Direct-query observation (as opposed to uncached read).
	 * @return string|null Evidence basis.
	 */
	private function key_migration( int $index, array $query, bool $direct ): ?string {
		$sql           = $query['sql'];
		$method        = $query['method'];
		$options       = array( '$wpdb', '->', 'options' );
		$meta          = array( '$wpdb', '->', 'postmeta' );
		$table         = $query['bound'][0] ?? null;
		$rename_option = 'UPDATE %i SET option_name = %s WHERE option_name = %s';
		$rename_meta   = 'UPDATE %i SET meta_key = %s WHERE meta_key = %s AND post_id BETWEEN %d AND %d';
		if ( $direct && 'query' === $method ) {
			if ( ( $options === $table && $rename_option === $sql ) || ( $meta === $table && $rename_meta === $sql ) ) {
				return 'native_key_rename';
			}
			if ( preg_match( '/\ARENAME TABLE %i TO %i(?:, %i TO %i)*\z/iD', $sql ) ) {
				return 'native_atomic_table_rename';
			}
		}
		$expected = null;
		$keys     = array();
		if ( $options === $table && 'get_var' === $method && 'SELECT COUNT(*) FROM %i WHERE option_name IN (%s, %s)' === $sql ) {
			$expected = $rename_option;
			$keys     = array(
				1 => $query['bound'][2],
				2 => $query['bound'][1],
			);
		} elseif ( $meta === $table && ( $query['bound'][1] ?? null ) === $meta && 'get_var' === $method && 'SELECT a.meta_id FROM %i a INNER JOIN %i b ON a.post_id = b.post_id AND b.meta_key = %s WHERE a.meta_key = %s LIMIT 1' === $sql ) {
			$expected = $rename_meta;
			$keys     = array(
				1 => $query['bound'][2],
				2 => $query['bound'][3],
			);
		} elseif ( $meta === $table && 'get_results' === $method && preg_match( '/\ASELECT DISTINCT post_id FROM %i WHERE meta_key = %s ORDER BY post_id ASC LIMIT (?:[1-9][0-9]{0,2}|%d)\z/D', $sql ) ) {
			$expected = $rename_meta;
			$keys     = array( 2 => $query['bound'][1] );
		}
		if ( null === $expected ) {
			return null;
		}
		// The same class must actually perform a corresponding in-place rename.
		$type = $this->type_scope( $index );
		foreach ( $this->queries as $at => $candidate ) {
			if ( $type >= 0 && $this->type_scope( $at ) === $type && 'query' === $candidate['method'] && $expected === $candidate['sql'] && ( $candidate['bound'][0] ?? null ) === $table && array_intersect_key( $candidate['bound'], $keys ) === $keys ) {
				return 'native_key_migration_live_check';
			}
		}
		return null;
	}

	/**
	 * Verify the bounded native keyset scan uses both core post tables and primes
	 * the corresponding native object and metadata caches in the same function.
	 * A keyset membership snapshot must be live; the actual objects are cached.
	 *
	 * @param int   $index Receiver token.
	 * @param array $query SQL operation.
	 * @return string|null Evidence basis.
	 */
	private function primed_keyset( int $index, array $query ): ?string {
		if ( 'get_results' !== $query['method'] || ! preg_match( "/\\ASELECT p\\.\\* FROM %i AS p WHERE p\\.post_type = '[a-z_]+' AND p\\.post_status IN \\('[a-z_]+'(?:,'[a-z_]+')*\\) AND p\\.post_mime_type IN \\(%s(?:,%s)*\\) AND \\(%d = 0 OR p\\.ID ([<>]) %d\\) AND EXISTS \\(SELECT 1 FROM %i AS m WHERE m\\.post_id = p\\.ID AND m\\.meta_key = %s\\) ORDER BY p\\.ID (ASC|DESC) LIMIT %d\\z/D", $query['sql'], $matches ) || ( '>' === $matches[1] ? 'ASC' : 'DESC' ) !== $matches[2] ) {
			return null;
		}
		if ( array( '$wpdb', '->', 'posts' ) !== ( $query['bound'][0] ?? null ) || array( '$wpdb', '->', 'postmeta' ) !== ( $query['bound'][ count( $query['bound'] ) - 3 ] ?? null ) ) {
			return null;
		}
		$variable = $this->parts[ $index - 2 ] ?? '';
		if ( T_VARIABLE !== $this->context->id( $index - 2 ) || '=' !== ( $this->parts[ $index - 1 ] ?? '' ) ) {
			return null;
		}
		$scope  = $this->scope( $index );
		$end    = $this->context->matching( $scope );
		$primed = false;
		$ids    = null;
		for ( $i = $query['end']; $i < $end; ++$i ) {
			// Only the same directly-assigned row variable may be cached; no unknown reassignment.
			if ( $variable === $this->parts[ $i ] && '=' === ( $this->parts[ $i + 1 ] ?? '' ) ) {
				$other = $this->queries[ $i + 2 ] ?? null;
				if ( ! $other || 'get_results' !== $other['method'] ) {
					return null;
				}
				continue;
			}
			$call = $this->context->call_at( $i );
			if ( ! $call ) {
				continue;
			}
			$name = $this->context->global_name( $call );
			if ( 'update_post_cache' === $name && 1 === count( $call['args'] ) && array( $variable ) === array_slice( $this->parts, $call['args'][0][0], $call['args'][0][1] - $call['args'][0][0] ) ) {
				$primed = true;
			}
			if ( 'array_map' === $name && $primed && T_VARIABLE === $this->context->id( $i - 2 ) && '=' === ( $this->parts[ $i - 1 ] ?? '' ) && 2 === count( $call['args'] ) && 'intval' === $this->literal( $call['args'][0] ) ) {
				$pluck = $call['args'][1];
				$inner = $this->context->call( $pluck[0], $pluck[1] );
				if ( $inner && 'wp_list_pluck' === $this->context->global_name( $inner ) && 2 === count( $inner['args'] ) && array( $variable ) === array_slice( $this->parts, $inner['args'][0][0], $inner['args'][0][1] - $inner['args'][0][0] ) && 'ID' === $this->literal( $inner['args'][1] ) ) {
					$ids = $this->parts[ $i - 2 ];
				}
			}
			if ( $ids && 'update_meta_cache' === $name && 2 === count( $call['args'] ) && 'post' === $this->literal( $call['args'][0] ) && array( $ids ) === array_slice( $this->parts, $call['args'][1][0], $call['args'][1][1] - $call['args'][1][0] ) ) {
				return 'native_live_keyset_with_cache_priming';
			}
		}
		return null;
	}

	/**
	 * Resolve a single literal namespace and simple declaring class.
	 *
	 * @param int $index Source token.
	 * @return string|null Canonical class name.
	 */
	private function class_name( int $index ): ?string {
		$type = $this->type_scope( $index );
		if ( $type < 2 || T_CLASS !== $this->context->id( $type - 2 ) || T_STRING !== $this->context->id( $type - 1 ) ) {
			return null;
		}
		if ( array_key_exists( $type, $this->class_names ) ) {
			return $this->class_names[ $type ];
		}
		$namespace = '';
		foreach ( $this->parts as $i => $part ) {
			if ( T_NAMESPACE !== $this->context->id( $i ) ) {
				continue;
			}
			if ( '' !== $namespace || ';' !== ( $this->parts[ $i + 2 ] ?? '' ) || ! preg_match( '/\A[a-zA-Z_][a-zA-Z0-9_]*(?:\\\\[a-zA-Z_][a-zA-Z0-9_]*)*\z/D', $this->parts[ $i + 1 ] ?? '' ) ) {
				return null;
			}
			$namespace = $this->parts[ $i + 1 ];
		}
		$this->class_names[ $type ] = strtolower( ltrim( $namespace . '\\' . $this->parts[ $type - 1 ], '\\' ) );
		return $this->class_names[ $type ];
	}

	/**
	 * Analyze a declared prefixed-table map and actual local dbDelta registration.
	 * A map alone is not proof: each key must be used in a real CREATE TABLE template.
	 *
	 * @return array Independently verified schema map keys indexed by class and method.
	 */
	public function schema_summary(): array {
		if ( null !== $this->local_schema ) {
			return $this->local_schema;
		}
		$this->local_schema = array();
		$core               = array( 'posts', 'postmeta', 'options', 'users', 'usermeta', 'comments', 'commentmeta', 'terms', 'termmeta', 'term_taxonomy', 'term_relationships', 'links', 'blogs', 'blogmeta', 'blog_versions', 'registration_log', 'site', 'sitemeta', 'signups' );
		foreach ( $this->functions as $body => $function ) {
			$class = $this->class_name( $body + 1 );
			if ( ! $class || T_FINAL !== $this->context->id( $this->type_scope( $body + 1 ) - 3 ) || '' === $function['name'] || array( 'global', '$wpdb', ';', 'return', 'array', '(' ) !== array_slice( $this->parts, $body + 1, 6 ) ) {
				continue;
			}
			$close = $this->context->matching( $body + 6 );
			if ( $close <= $body + 6 || array( ';', '}' ) !== array_slice( $this->parts, $close + 1, 2 ) ) {
				continue;
			}
			$keys = array();
			for ( $i = $body + 7; $i < $close; $i += 8 ) {
				$key    = Source_Context::literal( $this->parts[ $i ] ?? '' );
				$suffix = Source_Context::literal( $this->parts[ $i + 6 ] ?? '' );
				if ( ! $key || ! $suffix || in_array( strtolower( $suffix ), $core, true ) || ! preg_match( '/\A[a-z][a-z0-9_]{2,62}\z/D', $suffix ) || array( '=>', '$wpdb', '->', 'prefix', '.' ) !== array_slice( $this->parts, $i + 1, 5 ) || ( $i + 7 < $close && ',' !== $this->parts[ $i + 7 ] ) || isset( $keys[ $key ] ) ) {
					$keys = array();
					break;
				}
				$keys[ $key ] = $suffix;
			}
			if ( ! $keys ) {
				continue;
			}
			// Identify creation of these exact mapped tables from literal dbDelta
			// CREATE TABLE statements in the same declaring class.
			$registered = array();
			foreach ( $this->functions as $creator => $entry ) {
				if ( $this->class_name( $creator + 1 ) !== $class ) {
					continue;
				}
				$maps = array();
				$vars = array();
				$end  = $this->context->matching( $creator );
				for ( $j = $creator + 1; $j < $end; ++$j ) {
					$token = $this->parts[ $j ];
					if ( isset( $maps[ $token ] ) && '=' !== ( $this->parts[ $j + 1 ] ?? '' ) && ( '[' !== ( $this->parts[ $j + 1 ] ?? '' ) || ']' !== ( $this->parts[ $j + 3 ] ?? '' ) || ';' !== ( $this->parts[ $j + 4 ] ?? '' ) || '=' !== ( $this->parts[ $j - 1 ] ?? '' ) ) ) {
						$maps = array();
						$vars = array();
					}
					if ( isset( $vars[ $token ] ) && '=' !== ( $this->parts[ $j + 1 ] ?? '' ) && T_ENCAPSED_AND_WHITESPACE !== $this->context->id( $j - 1 ) ) {
						unset( $vars[ $token ] );
					}
					if ( T_VARIABLE === $this->context->id( $j ) && '=' === ( $this->parts[ $j + 1 ] ?? '' ) ) {
						$variable = $this->parts[ $j ];
						unset( $maps[ $variable ], $vars[ $variable ] );
						if ( array( 'self', '::', $function['name'], '(', ')', ';' ) === array_slice( $this->parts, $j + 2, 6 ) ) {
							$maps[ $variable ] = true;
						} elseif ( isset( $maps[ $this->parts[ $j + 2 ] ?? '' ] ) && '[' === ( $this->parts[ $j + 3 ] ?? '' ) && array( ']', ';' ) === array_slice( $this->parts, $j + 5, 2 ) ) {
							$key = Source_Context::literal( $this->parts[ $j + 4 ] ?? '' );
							if ( isset( $keys[ $key ] ) ) {
								$vars[ $variable ] = $key;
							}
						}
					}
					$call = $this->context->call_at( $j );
					if ( ! $call || 'dbdelta' !== $this->context->global_name( $call ) || 1 !== count( $call['args'] ) ) {
						continue;
					}
					$range = $call['args'][0];
					if ( 'array' !== ( $this->parts[ $range[0] ] ?? '' ) || '(' !== ( $this->parts[ $range[0] + 1 ] ?? '' ) || $range[1] - 1 !== $this->context->matching( $range[0] + 1 ) ) {
						continue;
					}
					for ( $k = $range[0]; $k + 3 < $range[1]; ++$k ) {
						if ( $range[0] + 1 === $this->context->parent( $k ) && '"' === $this->parts[ $k ] && T_ENCAPSED_AND_WHITESPACE === $this->context->id( $k + 1 ) && 'CREATE TABLE ' === $this->parts[ $k + 1 ] && isset( $vars[ $this->parts[ $k + 2 ] ] ) && T_ENCAPSED_AND_WHITESPACE === $this->context->id( $k + 3 ) && preg_match( '/\A\s*\(/', $this->parts[ $k + 3 ] ) ) {
							$registered[ $vars[ $this->parts[ $k + 2 ] ] ] = true;
						}
					}
				}
			}
			if ( $registered ) {
				$this->local_schema[ $class . '::' . $function['name'] ] = array_keys( $registered );
			}
		}
		return $this->local_schema;
	}

	/**
	 * Load only explicitly required local PHP source using the verified dependency reader.
	 *
	 * @return array Schema method keys.
	 */
	private function schemas(): array {
		if ( null !== $this->schema_summaries ) {
			return $this->schema_summaries;
		}
		$this->schema_summaries = $this->schema_summary();
		if ( ! $this->dependency ) {
			return $this->schema_summaries;
		}
		$count = 0;
		foreach ( $this->parts as $i => $part ) {
			if ( ! in_array( $this->context->id( $i ), array( T_REQUIRE, T_REQUIRE_ONCE ), true ) || -1 !== $this->context->parent( $i ) || T_DIR !== $this->context->id( $i + 1 ) || '.' !== ( $this->parts[ $i + 2 ] ?? '' ) || ';' !== ( $this->parts[ $i + 4 ] ?? '' ) ) {
				continue;
			}
			$path = Source_Context::literal( $this->parts[ $i + 3 ] ?? '' );
			if ( ! $path || ! preg_match( '/\A\/[a-zA-Z0-9_-]+\.php\z/D', $path ) || ++$count > 16 ) {
				continue;
			}
			$summary = call_user_func( $this->dependency, substr( $path, 1 ) );
			foreach ( ( $summary['@database_schema'] ?? array() ) as $method => $keys ) {
				// Ambiguous declarations cannot prove ownership.
				if ( isset( $this->schema_summaries[ $method ] ) ) {
					$this->schema_summaries[ $method ] = array();
				} else {
					$this->schema_summaries[ $method ] = $keys;
				}
			}
		}
		return $this->schema_summaries;
	}

	/**
	 * Resolve a local assignment from a verified schema method, or an exact
	 * by-value capture of such an assignment in an enclosing function.
	 *
	 * @param int    $index Use token.
	 * @param string $variable Map variable.
	 * @param string $key Literal table key.
	 * @param int    $depth Capture depth.
	 * @return bool Whether that key is proven owned.
	 */
	private function owned_map( int $index, string $variable, string $key, int $depth = 0 ): bool {
		$scope = $this->scope( $index );
		if ( $scope < 0 || $depth > 4 ) {
			return false;
		}
		for ( $i = $index - 1; $i > $scope; --$i ) {
			if ( $variable !== $this->parts[ $i ] || $scope !== $this->scope( $i ) || isset( $this->capture_variables[ $i ] ) ) {
				continue;
			}
			if ( '&' === ( $this->parts[ $i - 1 ] ?? '' ) ) {
				return false;
			}
			if ( '=' !== ( $this->parts[ $i + 1 ] ?? '' ) ) {
				// Reject unknown uses and writes through a map entry.
				if ( '[' !== ( $this->parts[ $i + 1 ] ?? '' ) || ! in_array( $this->parts[ $i + 4 ] ?? '', array( ',', ')', ']', ';' ), true ) ) {
					return false;
				}
				continue;
			}
			$method = $this->parts[ $i + 4 ] ?? '';
			$class  = $this->parts[ $i + 2 ] ?? '';
			if ( array( '::', $method, '(', ')', ';' ) !== array_slice( $this->parts, $i + 3, 5 ) || ! preg_match( '/\A[a-zA-Z_][a-zA-Z0-9_]*\z/D', $class ) ) {
				return false;
			}
			foreach ( $this->parts as $use_index => $use_token ) {
				if ( T_USE === $this->context->id( $use_index ) && -1 === $this->context->parent( $use_index ) ) {
					for ( $u = $use_index + 1; isset( $this->parts[ $u ] ) && ';' !== $this->parts[ $u ]; ++$u ) {
						$name = explode( '\\', $this->parts[ $u ] );
						if ( strtolower( $class ) === strtolower( end( $name ) ) || '{' === $this->parts[ $u ] ) {
							return false;
						}
					}
				}
			}
			$declaring = $this->class_name( $i );
			if ( ! $declaring ) {
				return false;
			}
			$separator = strrpos( $declaring, '\\' );
			$resolved  = 'self' === strtolower( $class ) ? $declaring : ( false === $separator ? '' : substr( $declaring, 0, $separator + 1 ) ) . strtolower( $class );
			$schemas   = $this->schemas();
			return in_array( $key, $schemas[ $resolved . '::' . strtolower( $method ) ] ?? array(), true );
		}
		return isset( $this->functions[ $scope ]['variables'][ $variable ] ) && $this->owned_map( $scope, $variable, $key, $depth + 1 );
	}

	/**
	 * Match a mapped owned table expression, not a dynamic or core-table name.
	 *
	 * @param int   $index Receiver token.
	 * @param array $argument Tokens of the table argument.
	 * @return bool Ownership proof.
	 */
	private function owned_table( int $index, array $argument ): bool {
		if ( 4 !== count( $argument ) || '[' !== $argument[1] || ']' !== $argument[3] || ! preg_match( '/\A\$[a-zA-Z_][a-zA-Z0-9_]*\z/D', $argument[0] ) ) {
			return false;
		}
		$key = Source_Context::literal( $argument[2] );
		return null !== $key && $this->owned_map( $index, $argument[0], $key );
	}

	/**
	 * Prove a prepared variable-length ID list from the same argument array.
	 *
	 * @param int   $index Receiver token.
	 * @param array $call  Native method call.
	 * @return bool Whether the exact placeholder and argument construction match.
	 */
	private function prepared_id_delete( int $index, array $call ): bool {
		if ( 'query' !== $call['method'] || 1 !== count( $call['args'] ) ) {
			return false;
		}
		$range   = $call['args'][0];
		$prepare = $this->method( $range[0] );
		if ( ! $prepare || 'prepare' !== $prepare['method'] || $prepare['end'] !== $range[1] || 2 !== count( $prepare['args'] ) ) {
			return false;
		}
		$template = $this->context->call( $prepare['args'][0][0], $prepare['args'][0][1] );
		$merge    = $this->context->call( $prepare['args'][1][0], $prepare['args'][1][1] );
		if ( ! $template || ! $merge || 'sprintf' !== $this->context->global_name( $template ) || 'array_merge' !== $this->context->global_name( $merge ) || 2 !== count( $template['args'] ) || 2 !== count( $merge['args'] ) ) {
			return false;
		}
		$sql = $this->literal( $template['args'][0] );
		if ( ! $sql || ! preg_match( '/\ADELETE FROM %%i WHERE [a-zA-Z0-9_]+ = %%d AND [a-zA-Z0-9_]+ IN \(%s\)\z/D', $sql ) ) {
			return false;
		}
		$ids    = array_slice( $this->parts, $merge['args'][1][0], $merge['args'][1][1] - $merge['args'][1][0] );
		$values = array_slice( $this->parts, $merge['args'][0][0], $merge['args'][0][1] - $merge['args'][0][0] );
		if ( 1 !== count( $ids ) || ! preg_match( '/\A\$[a-zA-Z_][a-zA-Z0-9_]*\z/D', $ids[0] ) || 9 !== count( $values ) || array( 'array', '(' ) !== array_slice( $values, 0, 2 ) || ',' !== $values[6] || ')' !== $values[8] || ! $this->owned_table( $index, array_slice( $values, 2, 4 ) ) ) {
			return false;
		}
		$span = $template['args'][1];
		$expr = array_slice( $this->parts, $span[0], $span[1] - $span[0] );
		return array( '\implode', '(', "','", ',', '\array_fill', '(', '0', ',', '\count', '(', $ids[0], ')', ',', "'%d'", ')', ')' ) === $expr;
	}

	/**
	 * Verify a literal custom-table operation for which no core data API exists.
	 * This evidence is not a cache, authorization or input-validation proof.
	 *
	 * @param int    $index Receiver token.
	 * @param string $code Exact WPCS code.
	 * @return string|null Evidence basis.
	 */
	private function owned_operation( int $index, string $code ): ?string {
		$direct = 'WordPress.DB.DirectDatabaseQuery.DirectQuery' === $code;
		$call   = $this->method( $index );
		if ( ! $this->native_receiver( $index ) || ! $call ) {
			return null;
		}
		if ( $direct && in_array( $call['method'], array( 'insert', 'update', 'delete' ), true ) && isset( $call['args'][0] ) ) {
			$range = $call['args'][0];
			if ( $this->owned_table( $index, array_slice( $this->parts, $range[0], $range[1] - $range[0] ) ) ) {
				return 'native_custom_table_crud';
			}
		}
		if ( $direct && $this->prepared_id_delete( $index, $call ) ) {
			return 'native_prepared_id_list_delete';
		}
		$query = $this->queries[ $index ] ?? null;
		if ( ! $query || ! isset( $query['bound'][0] ) || ! $this->owned_table( $index, $query['bound'][0] ) ) {
			return null;
		}
		$sql = $query['sql'];
		if ( ! $direct && 'WordPress.DB.DirectDatabaseQuery.NoCaching' === $code && 'get_var' === $query['method'] && preg_match( '/\ASELECT [a-zA-Z0-9_]+ FROM %i WHERE [a-zA-Z0-9_]+ = %d ORDER BY [a-zA-Z0-9_, ]+ LIMIT 1 OFFSET %d\z/D', $sql ) ) {
			foreach ( $this->queries as $at => $locked ) {
				if ( $at < $index && $this->scope( $at ) === $this->scope( $index ) && preg_match( '/\ASELECT [a-zA-Z0-9_., ]+ FROM %i WHERE [a-zA-Z0-9_]+ = %d FOR UPDATE\z/D', $locked['sql'] ) && ( $query['bound'][1] ?? null ) === ( $locked['bound'][1] ?? false ) && $this->owned_table( $at, $locked['bound'][0] ?? array() ) ) {
					return 'native_locked_bounded_read';
				}
			}
		}
		if ( $direct && 'query' !== $query['method'] && preg_match( '/\ASELECT\b/', $sql ) ) {
			return 'native_custom_table_read';
		}
		if ( $direct && 'query' === $query['method'] && preg_match( '/\AINSERT INTO %i \([a-zA-Z0-9_, ]+\) SELECT %d, [a-zA-Z0-9_, ]+ FROM %i WHERE [a-zA-Z0-9_]+ = %d ORDER BY [a-zA-Z0-9_, ]+\z/D', $sql ) && $this->owned_table( $index, $query['bound'][2] ?? array() ) ) {
			return 'native_custom_table_insert_select';
		}
		if ( 'query' === $query['method'] && 'DROP TABLE IF EXISTS %i' === $sql ) {
			// Explicit core uninstall context is required for a schema-change exception.
			$scope = $this->scope( $index );
			for ( $i = $scope + 1; $i < $index; ++$i ) {
				$prefix       = array( 'if', '(', '!' );
				$guard        = array( '\\defined', '(', "'WP_UNINSTALL_PLUGIN'", ')', ')', '{', 'return', 'false', ';', '}' );
				$legacy_guard = array_merge( array( '\\', 'defined' ), array_slice( $guard, 1 ) );
				if ( $this->context->parent( $i ) === $scope && array_slice( $this->parts, $i, 3 ) === $prefix &&
					( array_slice( $this->parts, $i + 3, count( $guard ) ) === $guard || array_slice( $this->parts, $i + 3, count( $legacy_guard ) ) === $legacy_guard ) ) {
					return 'native_owned_uninstall_table';
				}
			}
			if ( $direct ) {
				return 'native_custom_table_schema_operation';
			}
		}
		return null;
	}

	/**
	 * Establish the need for native SQL and/or a live, uncached database response.
	 * No claim about authorization, query frequency, SQL injection or table ownership.
	 *
	 * @param int    $index Exact observation token.
	 * @param string $code  Exact WPCS rule.
	 * @return string|null Independent evidence basis.
	 */
	public function proof( int $index, string $code ): ?string {
		if ( ! in_array( $code, array( 'WordPress.DB.DirectDatabaseQuery.DirectQuery', 'WordPress.DB.DirectDatabaseQuery.NoCaching', 'WordPress.DB.DirectDatabaseQuery.SchemaChange' ), true ) ) {
			return null;
		}
		// WPCS SchemaChange points at the SQL literal, not the receiver.
		if ( 'WordPress.DB.DirectDatabaseQuery.SchemaChange' === $code && T_CONSTANT_ENCAPSED_STRING === $this->context->id( $index ) ) {
			foreach ( $this->queries as $receiver => $candidate ) {
				if ( $index === $candidate['sql_at'] ) {
					return $this->owned_operation( $receiver, $code );
				}
			}
			return null;
		}
		$owned = $this->owned_operation( $index, $code );
		if ( $owned || 'WordPress.DB.DirectDatabaseQuery.SchemaChange' === $code ) {
			return $owned;
		}
		$query = $this->queries[ $index ] ?? null;
		if ( ! $query ) {
			return null;
		}
		$sql    = $query['sql'];
		$method = $query['method'];
		$direct = 'WordPress.DB.DirectDatabaseQuery.DirectQuery' === $code;
		if ( 'query' === $method && in_array( $sql, array( 'START TRANSACTION', 'COMMIT', 'ROLLBACK' ), true ) && ! $query['bound'] ) {
			return 'native_transaction_control';
		}
		if ( 'query' !== $method && preg_match( '/\ASELECT [A-Za-z0-9_., ]+ FROM %i WHERE [A-Za-z0-9_]+ = %d(?: ORDER BY [A-Za-z0-9_, ]+ LIMIT %d)? FOR UPDATE\z/iD', $sql ) ) {
			return 'native_locking_read';
		}
		if ( 'query' !== $method && preg_match( '/\A(?:SHOW TABLES LIKE %s|SHOW TABLE STATUS WHERE Name IN \(%s(?:, %s)*\)|SHOW COLUMNS FROM %i|SHOW INDEX FROM %i)\z/iD', $sql ) ) {
			// Physical metadata is not a cacheable application-data read. The exception
			// does not certify that the calling path runs infrequently.
			return 'native_physical_metadata';
		}
		if ( $direct && null !== $this->option_cas( $query ) ) {
			return 'native_atomic_option_cas';
		}
		if ( array( '$wpdb', '->', 'options' ) === ( $query['bound'][0] ?? null ) && isset( $query['bound'][1] ) && $this->has_cas( $index, $query['bound'][1] ) ) {
			if ( 'get_var' === $method && 'SELECT option_value FROM %i WHERE option_name = %s' === $sql ) {
				return 'native_raw_cas_read';
			}
			if ( $direct && 'query' === $method && "INSERT IGNORE INTO %i (option_name, option_value, autoload) VALUES (%s, %s, 'off')" === $sql ) {
				return 'native_atomic_option_insert';
			}
		}
		return $this->key_migration( $index, $query, $direct ) ?? $this->primed_keyset( $index, $query );
	}
}
