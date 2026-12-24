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
	/** @var Source_Context Source token index. */
	private $context;
	/** @var array Significant source tokens. */
	private $parts;
	/** @var array Native receiver binding by lexical function. */
	private $bindings = array();
	/** @var array Lexical function body and captured receiver indexes. */
	private $functions = array();
	/** @var array Source-positioned native SQL calls. */
	private $queries = array();
	/** @var array Captured receiver tokens. */
	private $captures = array();

	/**
	 * Index only inert source; never execute the inspected plugin.
	 *
	 * @param Source_Context $context Source token index.
	 */
	public function __construct( Source_Context $context ) {
		$this->context = $context;
		$this->parts   = $context->parts();
		foreach ( $this->parts as $i => $part ) {
			if ( T_FUNCTION !== $context->id( $i ) ) {
				continue;
			}
			$open = $i + 1;
			if ( '&' === ( $this->parts[ $open ] ?? '' ) ) {
				++$open;
			}
			if ( T_STRING === $context->id( $open ) ) {
				++$open;
			}
			$end = $context->matching( $open );
			if ( '(' !== ( $this->parts[ $open ] ?? '' ) || $end <= $open ) {
				continue;
			}
			$body = $end + 1;
			$captured = false;
			if ( T_USE === $context->id( $body ) && '(' === ( $this->parts[ $body + 1 ] ?? '' ) ) {
				$close = $context->matching( $body + 1 );
				if ( $close <= $body ) {
					continue;
				}
				for ( $j = $body + 2; $j < $close; ++$j ) {
					if ( '$wpdb' === $this->parts[ $j ] && '&' !== $this->parts[ $j - 1 ] ) {
						$captured = true;
						$this->captures[ $j ] = true;
					}
				}
				$body = $close + 1;
			}
			// A signature may include a return type, but must have a literal body.
			for ( $j = 0; $j < 16 && isset( $this->parts[ $body ] ) && ! in_array( $this->parts[ $body ], array( '{', ';', '}' ), true ); ++$j ) {
				++$body;
			}
			if ( '{' === ( $this->parts[ $body ] ?? '' ) ) {
				$this->functions[ $body ] = array( 'global' => false, 'capture' => $captured, 'unsafe' => false );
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
				$from = $i + 1;
			}
		}
		if ( $from < $close ) {
			$args[] = array( $from, $close );
		}
		return array( 'method' => strtolower( $parts[ $index + 2 ] ), 'args' => $args, 'end' => $close + 1 );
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
		$first = $call['args'][0];
		$sql   = $this->literal( $first );
		$args  = array();
		if ( null === $sql ) {
			$prepare = $this->method( $first[0] );
			if ( ! $prepare || 'prepare' !== $prepare['method'] || $prepare['end'] !== $first[1] || ! $prepare['args'] ) {
				return null;
			}
			$sql  = $this->literal( $prepare['args'][0] );
			$args = array_slice( $prepare['args'], 1 );
		}
		if ( null === $sql || preg_match( '/[;\x00-\x08\x0b\x0c\x0e-\x1f]|--|\/\*|#|%(?![idsf])|[\x22\x27]%[idsf]/', $sql ) ) {
			return null;
		}
		if ( count( $args ) !== preg_match_all( '/%[idsf]/', $sql ) ) {
			return null;
		}
		$call['sql'] = preg_replace( '/\s+/', ' ', trim( $sql ) );
		$call['bound'] = array_map(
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
			if ( $type === $this->type_scope( $at ) && $key === $this->option_cas( $query ) ) {
				return true;
			}
		}
		return false;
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
		$query = $this->queries[ $index ] ?? null;
		if ( ! $query || ! in_array( $code, array( 'WordPress.DB.DirectDatabaseQuery.DirectQuery', 'WordPress.DB.DirectDatabaseQuery.NoCaching' ), true ) ) {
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
		return null;
	}
}
