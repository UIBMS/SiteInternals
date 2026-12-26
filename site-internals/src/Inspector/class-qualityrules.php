<?php
/**
 * Quality rules definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Inspector;

if ( ! defined( 'ABSPATH' )) {
exit;
}

/** Parse source as data. Never load a target class, constant, expression or configuration. */
final class QualityRules
{
    private const TIMES = array(
        'MINUTE_IN_SECONDS' => 60,
    'HOUR_IN_SECONDS' => 3600,
    'DAY_IN_SECONDS' => 86400,
        'WEEK_IN_SECONDS' => 604800,
    'MONTH_IN_SECONDS' => 2592000,
    'YEAR_IN_SECONDS' => 31536000,
    );

    /**
     * Bounded arithmetic on numeric literals and known WordPress durations only.
     *
     * @param array $tokens Tokens.
     * @param int   $index Index.
     * @param int   $priority Priority.
     * @param int   $depth Depth.
     * @return float|null
     */
    private static function number( array $tokens, int &$index, int $priority = 0, int $depth = 0 ): ?float
    {
        if ($depth > 16 || ! isset( $tokens[ $index ] )) {
return null;
        }
        $part = $tokens[ $index++ ];
        if ( '(' === $part ) {
            $value = self::number( $tokens,$index,0,$depth + 1 );
            if (($tokens[ $index++ ] ?? null) !== ')') {
return null;
            }
        } elseif ( isset( self::TIMES[ $part ] ) ) {
            $value = self::TIMES[ $part ];
        } elseif ( preg_match( '/^(?:0|[1-9][0-9]{0,9})(?:\.[0-9]+)?$/D',$part ) ) {
            $value = (float) $part;
        } else {
return null;
        }
        if (null === $value) {
return null;
        }
        $rank = array(
        '+' => 1,
        '-' => 1,
        '*' => 2,
        '/' => 2,
        );
        while ( isset( $tokens[ $index ] ) && ($rank[ $tokens[ $index ] ] ?? 0) > $priority ) {
            $op = $tokens[ $index++ ];
            $right = self::number( $tokens,$index,$rank[ $op ],$depth + 1 );
            if (null === $right || ('/' === $op && 0.0 === (float) $right)) {
return null;
            }
            switch ( $op ) {
                case '+': 
                    $value += $right;
                    break;
                case '-': 
                    $value -= $right;
                    break;
                case '*': 
                    $value *= $right;
                    break;
                case '/': 
                    $value /= $right;
                    break;
            }
            if ( ! is_finite( $value ) || abs( $value ) > 1e12) {
return null;
            }
        }
        return $value;
    }

    /**
     * Duration.
     *
     * @param array $parts Parts.
     * @return float|null
     */
    private static function duration( array $parts ): ?float
    {
        if (count( $parts ) > 48) {
return null;
        }
        $i = 0;
        $n = self::number( $parts,$i );
        return count( $parts ) === $i ? $n : null;
    }

    /**
     * Literal.
     *
     * @param array $parts Parts.
     * @return mixed
     */
    private static function literal( array $parts )
    {
        $negative = count( $parts ) === 2 && '-' === $parts[0];
        if ( count( $parts ) !== 1 && ! $negative ) {
            return null;
        }
        $s = $parts[ $negative ? 1 : 0 ];
        if ( ! $negative ) {
            $lower = strtolower( $s );
            if ( 'true' === $lower || 'false' === $lower ) {
                return 'true' === $lower ? 1 : 0;
            }
            if ( 'null' === $lower ) {
                return '';
            }
        }
        $digits = str_replace( '_', '', $s );
        // Bound to exact integers representable on every supported 64-bit host.
        if ( preg_match( '/\A(?:0|[1-9][0-9]{0,17})\z/D', $digits ) ) {
            return ( $negative ? -1 : 1 ) * (int) $digits;
        }
        if ( preg_match( '/\A0[xX][0-9a-fA-F]{1,14}\z/D', $digits ) ) {
            return ( $negative ? -1 : 1 ) * (int) hexdec( substr( $digits, 2 ) );
        }
        if ( preg_match( '/\A0[bB][01]{1,56}\z/D', $digits ) ) {
            return ( $negative ? -1 : 1 ) * (int) bindec( substr( $digits, 2 ) );
        }
        if ( preg_match( '/\A0(?:[oO])?[0-7]{1,18}\z/D', $digits ) ) {
            return ( $negative ? -1 : 1 ) * (int) octdec( preg_replace( '/\A0[oO]/', '0', $digits ) );
        }
        if ( $negative ) {
            return null;
        }
        if (strlen( $s ) < 2 || ("'" !== $s[0] && '"' !== $s[0]) || substr( $s,-1 ) !== $s[0] ||
            strpos( $s,'\\' ) !== false || strpos( $s,'$' ) !== false) {
return null;
        }
        // Let PHP normalize decimal string keys using the host's actual array semantics.
        return array_key_first( array(substr( $s,1,-1 ) => true) );
    }

    /**
     * Inspect.
     *
     * @param string $code Code.
     * @param string $file File.
     * @param array  $facts Facts.
     * @return array
     */
    public static function inspect( string $code, string $file, array &$facts, ?Source_Context $context = null ): array
    {
        $facts = array(
        'lines' => 0,
        'security' => false,
        'performance' => false,
        'unknown' => 0,
        'syntax' => false,
        );
        $found = array();
        $emit = static function ( $id, $message, $line, $error = false ) use ( &$found, $file ) {
            $found[] = array(
            'file' => $file,
            'line' => $line,
            'column' => 0,
            'type' => $error ? 'error' : 'warning',
                'code' => 'UIBMS.' . $id,
            'severity' => $error ? 8 : 3,
            'message' => $message,
            'profiles' => array('uibms'),);
        };
        try {
            $raw = token_get_all( $code,TOKEN_PARSE );
        } catch ( \ParseError $e ) {
            $facts['syntax'] = true;
            $emit( 'PHP.Syntax','The installed PHP parser rejected this file. Check syntax and PHP version requirements.',max( 1,$e->getLine() ),true );
            return $found;
        }
        $parts    = array();
        $lines    = array();
        $ids      = array();
        $matching = array();
        $stack    = array();
        $line = 1;
        $column = 1;
        $columns = array();
        foreach ( $raw as $token ) {
            $id = is_array( $token ) ? $token[0] : 0;
            $s = is_array( $token ) ? $token[1] : $token;
            $start = $line;
            $start_column = $column;
            $newlines = substr_count( $s, "\n" );
            $column = $newlines ? strlen( $s ) - strrpos( $s, "\n" ) : $column + strlen( $s );
            $line += $newlines;
            if (in_array( $id,array(T_WHITESPACE,T_COMMENT,T_DOC_COMMENT,T_OPEN_TAG,T_CLOSE_TAG,T_INLINE_HTML),true )) {
continue;
            }
            $i = count( $parts );
            $parts[] = $s;
$lines[] = $start;
$columns[] = $start_column;
$ids[] = $id;
            if (T_CURLY_OPEN === $id || T_DOLLAR_OPEN_CURLY_BRACES === $id || (defined( 'T_ATTRIBUTE' ) && constant( 'T_ATTRIBUTE' ) === $id) ||
                ( ! $id && in_array( $s,array('(','[','{'),true ))) {
$stack[] = $i;
            } elseif ( ! $id && in_array( $s,array(')',']','}'),true ) && $stack) {
$matching[ array_pop( $stack ) ] = $i;
            }
            if (in_array( $id,array(T_ECHO,T_PRINT,T_OPEN_TAG_WITH_ECHO,T_EVAL),true ) ||
                (T_VARIABLE === $id && in_array( $s,array('$_REQUEST','$_GET','$_POST','$_COOKIE','$_FILES','$wpdb'),true ))) {
$facts['security'] = true;
            }
        }
        unset( $raw );
        $facts['lines'] = count( array_unique( $lines ) );
        $cron_ranges = array();
        $native = array();
        if ( preg_match( '/wp_cache_(?:set|add|replace)|add_filter/i', $code ) ) {
            require_once __DIR__ . '/class-source-context.php';
            $context = $context ?? new Source_Context( $code );
            $positions = $context->parts();
            $native = array();
            foreach ( $positions as $position => $part ) {
                $candidate = $context->candidate_name( ( '\\' === ( $positions[ $position - 1 ] ?? '' ) ? '\\' : '' ) . $part );
                if ( in_array( $candidate, array( 'wp_cache_set', 'wp_cache_add', 'wp_cache_replace', 'add_filter' ), true ) ) {
                    $call = $context->call_at( $position );
                    if ( $call && $context->global_name( $call ) === $candidate ) {
                        $loc = $context->location( $position );
                        $native[ $loc[0] . ':' . $loc[1] . ':' . $candidate ] = true;
                    } elseif ( $call && $context->possible_global( $call, $candidate ) ) {
                        ++$facts['unknown']; // Unresolved namespace fallback is not a confirmed native call.
                    }
                }
            }
        }
        $total = count( $parts );
        for ( $i = 0;$i < $total;++$i ) {
            // PHP 7 splits a global call into separator and identifier; PHP 8
            // emits a single fully-qualified token. Never treat Foo\bar as global.
            $fn = strtolower( $parts[ $i ] );
            $global = defined( 'T_NAME_FULLY_QUALIFIED' ) && constant( 'T_NAME_FULLY_QUALIFIED' ) === $ids[ $i ] && preg_match( '/^\\\\[a-z_][a-z0-9_]*$/D', $fn );
            if ( ( T_STRING !== $ids[ $i ] && ! $global ) || ($parts[ $i + 1 ] ?? '') !== '(' || ! isset( $matching[ $i + 1 ] ) ) {
                continue;
            }
            if ( $global ) {
                $fn = substr( $fn, 1 );
            } elseif ( '\\' === ( $parts[ $i - 1 ] ?? '' ) && ( in_array( $ids[ $i - 2 ] ?? 0, array( T_STRING, T_NAMESPACE ), true ) || '\\' === ( $parts[ $i - 2 ] ?? '' ) ) ) {
                continue;
            }
            if (in_array( $parts[ $i - 1 ] ?? '',array('->','::','?->','function'),true )) {
continue;
            }
            if (preg_match( '/^(?:esc_|sanitize_|wp_verify_nonce|check_admin_referer|current_user_can|wp_kses)/',$fn )) {
$facts['security'] = true;
            }
            if (in_array( $fn,array('get_posts','get_option','get_transient','set_transient','wp_remote_get','wp_remote_post','wp_cache_get','wp_schedule_event'),true )) {
$facts['performance'] = true;
            }
            $cache = in_array( $fn,array('wp_cache_set','wp_cache_add','wp_cache_replace'),true );
            if ( ( ! $cache && 'add_filter' !== $fn ) || ! isset( $native[ $lines[$i] . ':' . $columns[$i] . ':' . $fn ] )) {
continue;
            }
            $args = self::segments( $parts,$matching,$i + 1 );
            if ( $cache ) {
                if ( ! isset( $args[3] )) {
continue;
                }
                [$a,$b] = $args[3];
                $time = $b - $a > 48 ? null : self::duration( array_slice( $parts,$a,$b - $a ) );
                if ( null === $time ) {
                    ++$facts['unknown'];
continue; }
                $facts['performance'] = true;
                if ($time > 0 && $time < 300) {
$emit( 'Performance.CacheExpiry','Object cache expiry is below five minutes. Review the intended lifetime.',$lines[ $a ] );
                }
            } elseif ( isset( $args[1] ) && in_array( $parts[ $i + 2 ] ?? '',array('"cron_schedules"',"'cron_schedules'"),true ) ) {
                [$a,$b] = $args[1];
                if ( in_array( $ids[ $a ] ?? 0,array(T_FUNCTION,T_FN),true ) || (($ids[ $a ] ?? 0) === T_STATIC && in_array( $ids[ $a + 1 ] ?? 0,array(T_FUNCTION,T_FN),true )) ) {
                    $cron_ranges[ $a ] = $b;
                } elseif ( $b === $a + 1 ) {
                    $name = self::literal( array($parts[ $a ]) );
                    if ( is_string( $name ) && preg_match( '/^\w+$/D',$name ) ) {
                        $callbacks[ strtolower( $name ) ] = true;
                    } else {
                        ++$facts['unknown'];
                    }
                } else {
++$facts['unknown'];
                }
            }
        }
        if ( ! empty( $callbacks ) ) {
            foreach ( $ids as $i => $id ) {
                if (T_FUNCTION !== $id || ! isset( $callbacks[ strtolower( $parts[ $i + 1 ] ?? '' ) ] ) || ! isset( $matching[ $i + 2 ] )) {
continue;
                }
                $open = $matching[ $i + 2 ] + 1;
                if ( isset( $matching[ $open ] ) && '{' === $parts[ $open ] ) {
                    $cron_ranges[ $open ] = $matching[ $open ];
                    unset( $callbacks[ strtolower( $parts[ $i + 1 ] ) ] );
                }
            }
            $facts['unknown'] += count( $callbacks );
        }
        foreach ( $cron_ranges as $start => $end ) {
            for ( $i = $start;$i < $end;++$i ) {
                if ( ! in_array( $parts[ $i ],array("'interval'",'"interval"'),true ) || ($parts[ $i + 1 ] ?? '') !== '=>') {
continue;
                }
                $a = $i + 2;
$b = $a;
                while ( $b < $end && $b - $a <= 48 && ! in_array( $parts[ $b ],array(',',']',')',';'),true ) ) {
$b = ($matching[ $b ] ?? $b) + 1;
                }
                $time = $b - $a > 48 ? null : self::duration( array_slice( $parts,$a,$b - $a ) );
                if ( null === $time ) {
                    ++$facts['unknown'];
continue; }
                $facts['performance'] = true;
                if ($time < 900) {
$emit( 'Performance.CronInterval','Custom schedule is shorter than 15 minutes. Review its frequency.',$lines[ $i ] );
                }
            }
        }
        foreach ( $matching as $open => $close ) {
            $prev = strtolower( $parts[ $open - 1 ] ?? '' );
            if ( '[' === $parts[ $open ] ) {
                if ( ! in_array( $prev,array('','=', '(', '[', ',', '=>',';',':','?','??','return','yield','+'),true ) || ($parts[ $close + 1 ] ?? '') === '=') {
continue;
                }
            } elseif ('(' !== $parts[ $open ] || ($ids[ $open - 1 ] ?? 0) !== T_ARRAY) {
continue;
            }
            self::inspect_array( $parts, $ids, $lines, $matching, $open, $facts, $emit );
        }
        return $found;
    }

    /**
     * Track literal and automatic array keys without executing expressions.
     *
     * @param array    $parts    Significant tokens.
     * @param array    $ids      Token identifiers.
     * @param array    $lines    Source lines.
     * @param array    $matching Matching delimiters.
     * @param int      $open     Array opening token.
     * @param array    $facts    Inspection facts.
     * @param callable $emit     Finding emitter.
     */
    private static function inspect_array( array &$parts, array &$ids, array &$lines, array &$matching, int $open, array &$facts, callable $emit ): void {
        $keys  = array();
        $types = array();
        $next  = 0;
        $plain = false;
        $keyed = false;
        foreach ( self::segments( $parts, $matching, $open ) as list( $a, $b ) ) {
            if ( $a >= $b ) {
                continue;
            }
            if ( '...' === $parts[ $a ] ) {
                // A spread can change the next integer key by an unknown amount.
                $next = null;
                continue;
            }
            $arrow = $a;
            while ( $arrow < $b && '=>' !== $parts[ $arrow ] ) {
                $arrow = ( $matching[ $arrow ] ?? $arrow ) + 1;
            }
            if ( $arrow === $b || T_FN === ( $ids[ $a ] ?? 0 ) || ( T_STATIC === ( $ids[ $a ] ?? 0 ) && T_FN === ( $ids[ $a + 1 ] ?? 0 ) ) ) {
                $plain = true;
                if ( null === $next ) {
                    ++$facts['unknown'];
                    continue;
                }
                $key  = $next;
                $next = PHP_INT_MAX === $next ? null : $next + 1;
            } else {
                $keyed = true;
                $key   = $arrow - $a <= 2 ? self::literal( array_slice( $parts, $a, $arrow - $a ) ) : null;
                if ( null === $key ) {
                    ++$facts['unknown'];
                    $next = null;
                    continue;
                }
                $types[ gettype( $key ) ] = true;
                if ( is_int( $key ) && $key < 0 && 0 === $next ) {
                    $next = null; // Automatic keys after negative keys differ before PHP 8.3.
                } elseif ( is_int( $key ) && null !== $next && $key >= $next ) {
                    $next = PHP_INT_MAX === $key ? null : $key + 1;
                }
            }
            if ( isset( $keys[ $key ] ) ) {
                $emit( 'PHP.DuplicateArrayKey', __( 'Repeated literal array key overwrites an earlier value.', 'site-internals' ), $lines[ $a ], true );
            }
            $keys[ $key ] = true;
        }
        // Mixed key types and automatic indexes are valid PHP, not confirmed defects.
        if ( $plain && $keyed ) {
            $emit( 'Maintainability.MixedIndexes', __( 'Array mixes automatic and explicit keys.', 'site-internals' ), $lines[ $open ] );
        }
        if ( count( $types ) > 1 ) {
            $emit( 'Maintainability.MixedKeyTypes', __( 'Array mixes integer and string keys.', 'site-internals' ), $lines[ $open ] );
        }
    }

    /**
     * Segments.
     *
     * @param array $parts Parts.
     * @param array $matching Matching.
     * @param int   $open Open.
     * @return array
     */
    private static function segments( array &$parts, array &$matching, int $open ): array
    {
        $out = array();
$a = $open + 1;
$end = $matching[ $open ];
        for ( $i = $a;$i < $end;++$i ) {
            if ( isset( $matching[ $i ] ) ) {
                $i = $matching[ $i ];
continue; }
            if ( ',' === $parts[ $i ] ) {
                $out[] = array($a,$i);
$a = $i + 1; }
        }
        if ($a < $end) {
$out[] = array($a,$end);
        }
        return $out;
    }
}
