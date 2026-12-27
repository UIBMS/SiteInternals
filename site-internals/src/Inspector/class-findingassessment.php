<?php
/**
 * Finding assessment definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Inspector;

if ( ! defined( 'ABSPATH' )) {
exit;
}
require_once __DIR__ . '/class-source-context.php';

/** Source is data. Inspected PHPCS annotations never configure or disable the upstream engine. */
final class FindingAssessment
{
    const CATEGORIES = array('security','wordpress','performance','maintainability','conventions','compatibility','php_validation');
    const STATUSES = array('confirmed','review','exception');
    const LEVELS = array('critical','high','moderate','low','informational');

    /**
     * Filters.
     *
     * @return array
     */
    public static function filters(): array
    {
        return array_merge(
            array('all','error','warning'),
            array_map(
                static function ( $v ) {
                return 'category_' . $v;},
                self::CATEGORIES 
            ),
            array_map(
                static function ( $v ) {
                return 'status_' . $v;},
                self::STATUSES 
            ),
            array_map(
                static function ( $v ) {
                return 'severity_' . $v;},
                self::LEVELS 
            )
        );
    }

    /**
     * Counts.
     *
     * @return array
     */
    public static function counts(): array
    {
        return array_fill_keys( array_slice( self::filters(),3 ),0 );
    }

    /**
     * Row filters.
     *
     * @param array $row Row.
     * @return array
     */
    public static function row_filters( array $row ): array
    {
        return array('all',$row['type'],'category_' . $row['category'],'status_' . $row['status'],'severity_' . $row['level']);
    }

    /**
     * Category.
     *
     * @param string $code Code.
     * @return string
     */
    public static function category( string $code ): string
    {
        if ('UIBMS.PHP.Syntax' === $code) {
return 'php_validation';
        }
        if (preg_match( '/^WordPress\.WP\.Deprecated/i',$code )) {
return 'wordpress';
        }
        if (preg_match( '/PHPCompatibility|RemovedFunction|RemovedExtension|NewPHP|^Generic\.PHP\.[^.]*Deprecated|^Squiz\.PHP\.DiscouragedFunctions/i',$code )) {
return 'compatibility';
        }
        if (preg_match( '/Security|Nonce|Sanitiz|EscapeOutput|PreparedSQL|Unescaped|ValidatedInput|Unsafe|Unserializ|RestrictedFunction|ForbiddenFunctions|DisallowRequest|BacktickOperator|Squiz\.PHP\.Eval/i',$code )) {
return 'security';
        }
        if (preg_match( '/Performance|CronInterval|Cache|DirectDatabaseQuery|SlowDB|PostsPerPage|NoPaging|RemoteRequest/i',$code )) {
return 'performance';
        }
        // Formatting/style observations belong to conventions, not WordPress API compliance.
        if (preg_match( '/NamingConventions|FileName|LineLength|Formatting|Whitespace|WhiteSpace|Commenting|Documentation|Spacing|Indentation|MixedIndexes|MixedKeyTypes|ByteOrderMark|DisallowShortOpenTag|DisallowAlternativePHPTags|CodeAnalysis\.Heredoc|CodeAnalysis\.ShortURL|EmbeddedPhp/i',$code )) {
return 'conventions';
        }
        if (preg_match( '/^(?:PEAR\.Functions\.FunctionCallSignature\.|Squiz\.ControlStructures\.ControlSignature\.|Squiz\.Functions\.MultiLineFunctionDeclaration\.|Universal\.Arrays\.DisallowShortArraySyntax\.Found$|WordPress\.PHP\.YodaConditions\.NotYoda$|Generic\.ControlStructures\.InlineControlStructure\.NotAllowed$)/',$code )) {
return 'conventions';
        }
        if (preg_match( '/^UIBMS\.PHP\.|Maintainability|Complexity|Nesting|FunctionLength|Undefined|VariableAnalysis|DuplicateArrayKey|Unreachable|Invalid.*(Type|Return)|SyntaxError|DeadCode|DiscourageGoto/i',$code )) {
return 'maintainability';
        }
        return 'wordpress';
    }

    /**
     * Sanitize a bounded phpcs rationale comment for plain-text display.
     *
     * @param string $reason Raw rationale text.
     * @return string
     */
    private static function clean_reason( string $reason ): string
    {
        $clean = preg_replace( '/[\x00-\x1F\x7F]+/', ' ', $reason );
        $clean = preg_replace( '/\s+/', ' ', trim( (string) $clean ) );
        $clean = rtrim( (string) $clean, "*/ \t" );
        if ( strlen( $clean ) > 240 ) {
            $clean = function_exists( 'mb_substr' ) ? mb_substr( $clean, 0, 239, 'UTF-8' ) . '…' : substr( $clean, 0, 239 ) . '…';
        }
        return $clean;
    }

    /** Parse only genuine PHP comments. Accept exact named rules with a rationale; never blanket suppression or phpcs:set. */
    /**
     * Context.
     *
     * @param string $source Source.
     * @return array
     */
    private static function context( string $source ): array
    {
        $annotations = array();
$lines = array();
$line = 1;
$occupied = array();
        foreach ( token_get_all( $source ) as $token ) {
            $id = is_array( $token ) ? $token[0] : 0;
$part = is_array( $token ) ? $token[1] : $token;
            $end = $line + substr_count( $part,"\n" );
            if ( in_array( $id,array(T_COMMENT,T_DOC_COMMENT),true ) ) {
                if ( strlen( $part ) <= 8192 ) {
                    foreach ( explode( "\n",$part ) as $offset => $comment ) {
                        if ( preg_match( '/^\s*(?:(?:\/\/|#|\/\*+|\*)\s*)?phpcs:enable\s*(?:\*\/)?\s*$/D',trim( $comment ) ) ) {
                            $annotations[ $line + $offset ][] = array('reset','','');
continue;}
                        if ( ! preg_match( '/^\s*(?:(?:\/\/|#|\/\*+|\*)\s*)?phpcs:(ignore|disable|enable)\s+([A-Za-z0-9_. ,]+?)(?:\s*--\s*(.+?))?\s*(?:\*\/)?\s*$/D',trim( $comment ),$m )) {
continue;
                        }
                        $kind = $m[1];
$reason = self::clean_reason( $m[3] ?? '' );
                        if ('enable' !== $kind && strlen( $reason ) < 12) {
continue;
                        }
                        // PHPCS ignores on a standalone comment apply to the following line;
                        // a trailing comment applies to its own line, never the next statement.
                        $at = $line + $offset;
                        if ('ignore' === $kind && ! isset( $occupied[ $at ] )) {
++$at;
                        }
                        foreach (preg_split( '/\s*,\s*/',trim( $m[2] ) ) as $rule) {
                            if (preg_match( 'enable' === $kind ? '/^[A-Za-z0-9_]+(?:\.[A-Za-z0-9_]+){0,5}$/D' : '/^[A-Za-z0-9_]+(?:\.[A-Za-z0-9_]+){2,5}$/D',$rule )) {
                                $annotations[ $at ][] = array($kind,$rule,'enable' === $kind ? '' : $reason);
                            }
                        }
                    }
                }
            } elseif ( ! in_array( $id,array(T_WHITESPACE,T_OPEN_TAG,T_CLOSE_TAG,T_INLINE_HTML),true ) && $line === $end ) {
                // Only token sequences on one physical line participate in the narrow contextual proofs.
                $lines[ $line ][] = array($id,$part);
                $occupied[ $line ] = true;
            }
            $line = $end;
        }
        return array($annotations,$lines);
    }

    /**
     * Matches.
     *
     * @param string $code Code.
     * @param string $rule Rule.
     * @return bool
     */
    private static function matches( string $code, string $rule ): bool
    {
        return $code === $rule || strpos( $code,$rule . '.' ) === 0;
    }

    /**
     * Narrow, independent, local evidence only. A comment never proves safety.
     *
     * @param array $row Row.
     * @param array $tokens Tokens.
     * @return string|null
     */
    private static function exception( array $row, array $tokens ): ?string
    {
        $code = $row['code'];
$n = count( $tokens );
        if ($n > 512) {
return null;
        }
        $parts = array_column( $tokens,1 );
        // The serialized value is used directly as the sole data argument of a SHA-256 digest.
        // This is not a deserialization operation. Check the closing parentheses structurally.
        if ( 'WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize' === $code ) {
            for ( $i = 0;$i + 6 < $n;++$i ) {
                if (T_STRING !== $tokens[ $i ][0] || strtolower( $parts[ $i ] ) !== 'hash' || ($parts[ $i + 1 ] ?? '') !== '(' ||
                    ! in_array( $parts[ $i + 2 ] ?? '',array('"sha256"',"'sha256'"),true ) || ($parts[ $i + 3 ] ?? '') !== ',' ||
                    strtolower( $parts[ $i + 4 ] ?? '' ) !== 'serialize' || T_STRING !== $tokens[ $i + 4 ][0] || ($parts[ $i + 5 ] ?? '') !== '(' ||
                    in_array( $parts[ $i - 1 ] ?? '',array('->','::','?->'),true )) {
continue;
                }
                $depth = 1;
                for ( $p = $i + 6;$p < $n;++$p ) {
                    if (0 !== $tokens[ $p ][0]) {
continue;
                    }
                    if ('(' === $parts[ $p ]) {
++$depth;
                    } elseif ( ')' === $parts[ $p ] && 0 === --$depth ) {
                        if (($parts[ $p + 1 ] ?? '') === ')' && count(
                            array_filter(
                                $parts,
                                static function ( $s ) {
                                return strtolower( $s ) === 'serialize';
                                } 
                            ) 
                        ) === 1) {
return 'hash_only_serialization';
                        }
                        break;
                    }
                }
            }
        }
        // A strict base64 decode is immediately converted into unsigned bytes, not executed.
        if ( 'WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode' === $code ) {
            for ( $i = 0;$i + 8 < $n;++$i ) {
                if (T_STRING !== $tokens[ $i ][0] || 'unpack' !== $parts[ $i ] || ($parts[ $i + 1 ] ?? '') !== '(' ||
                    ! in_array( $parts[ $i + 2 ] ?? '',array('"C*"',"'C*'"),true ) || ($parts[ $i + 3 ] ?? '') !== ',' ||
                    ($parts[ $i + 4 ] ?? '') !== 'base64_decode' || T_STRING !== $tokens[ $i + 4 ][0] || ($parts[ $i + 5 ] ?? '') !== '(' ||
                    in_array( $parts[ $i - 1 ] ?? '',array('->','::','?->'),true )) {
continue;
                }
                // Require a direct variable or single literal array key and exact strict argument.
                $j = $i + 6;
                if (T_VARIABLE !== $tokens[ $j ][0]) {
continue;
                }
                ++$j;
                if (($parts[ $j ] ?? '') === '[' && ($tokens[ $j + 1 ][0] ?? null) === T_CONSTANT_ENCAPSED_STRING && ($parts[ $j + 2 ] ?? '') === ']') {
$j += 3;
                }
                if (array_slice( $parts,$j,4 ) === array(',','true',')',')') && count(
                    array_filter(
                        $parts,
                        static function ( $s ) {
                        return strtolower( $s ) === 'base64_decode';
                        } 
                    ) 
                ) === 1) {
return 'strict_binary_unpack';
                }
            }
        }
        return null;
    }

    /**
     * Level.
     *
     * @param array  $row Row.
     * @param string $category Category.
     * @return string
     */
    private static function level( array $row, string $category ): string
    {
        if ('php_validation' === $category) {
return 'high';
        }
        if ( 'security' === $category ) {
            $code = (string) ( $row['code'] ?? '' );
            $msg  = (string) ( $row['message'] ?? '' );
            if (
                0 === strpos( $code, 'Generic.PHP.BacktickOperator' )
                || 0 === strpos( $code, 'Squiz.PHP.Eval' )
                || ( false !== stripos( $code, 'ForbiddenFunctions' ) && 1 === preg_match( '/\b(?:eval|create_function|proc_open|passthru|exec|shell_exec|system|popen)\b/i', $msg ) )
            ) {
                return 'critical';
            }
            if ( false !== stripos( $code, 'serialize_unserialize' ) ) {
                return 'high';
            }
            if (preg_match( '/NonceVerification\.Recommended|ReplacementsWrongNumber/',$code )) {
return 'moderate';
            }
            return 'error' === $row['type'] ? 'high' : 'moderate';
        }
        if ('conventions' === $category) {
return 'low';
        }
        return 'error' === $row['type'] ? 'moderate' : 'low';
    }

    /**
     * Check whether this static observation is itself determinate, not whether an exploit is possible.
     *
     * @param array  $row Row.
     * @param string $category Category.
     * @return bool
     */
    private static function confirmed( array $row, string $category ): bool
    {
        if (in_array( $row['code'],array('UIBMS.PHP.Syntax','UIBMS.PHP.DuplicateArrayKey'),true )) {
return true;
        }
        if ('wordpress' === $category && in_array( $row['code'],array('WordPress.WP.I18n.MissingArg','WordPress.WP.I18n.TextDomainMismatch','WordPress.WP.I18n.NonSingularStringLiteralText'),true )) {
return true;
        }
        return 'conventions' === $category && preg_match( '/^(?:WordPress|Generic|Squiz|PSR[0-9]+|PEAR|Universal|NormalizedArrays)\.(?:WhiteSpace|Formatting)\./',$row['code'] );
    }

    /**
     * Consolidate only equivalent observations across different profiles. Preserve original evidence.
     *
     * @param string              $source Source.
     * @param array               $rows Rows.
     * @param Source_Context|null $context Context.
     * @return array
     */
    public static function classify( string $source, array $rows, ?Source_Context $context = null ): array
    {
        if ( ! $rows) {
return array();
        }
        $context = $context ?? new Source_Context( $source );
        [$annotations,$lines] = false !== stripos( $source,'phpcs:' ) ? self::context( $source ) : array(array(),array());
        $ordered = array_keys( $rows );
        usort(
            $ordered,
            static function ( $a, $b ) use ( $rows ) {
            $cmp = $rows[ $a ]['line'] <=> $rows[ $b ]['line'];
            return 0 !== $cmp ? $cmp : ($a <=> $b);
            } 
        );
        $events = array_keys( $annotations );
sort( $events,SORT_NUMERIC );
$active = array();
$ignored = array();
$cursor = 0;
$out = array();
$groups = array();
        foreach ( $ordered as $index ) {
            $row = $rows[ $index ];
$at = $row['line'];
$code = $row['code'];
            while ( isset( $events[ $cursor ] ) && $events[ $cursor ] <= $at ) {
                $event = $events[ $cursor++ ];
                foreach ( $annotations[ $event ] as $entry ) {
                    $kind   = $entry[0];
                    $rule   = $entry[1];
                    $reason = $entry[2] ?? '';
                    if ('reset' === $kind) {
                        $active = array();
                    } elseif ('disable' === $kind) {
                        $active[ $rule ] = $reason;
                    } elseif ( 'enable' === $kind ) {
                        foreach (array_keys( $active ) as $enabled) {
                            if (self::matches( $enabled,$rule )) {
                                unset( $active[ $enabled ] );
                            }
                        }
                    } elseif ($event === $at) {
                        $ignored[ $event ][ $rule ] = $reason;
                    }
                }
            }
            foreach ($ignored as $event => $unused) {
                if ($event < $at - 1) {
                    unset( $ignored[ $event ] );
                }
            }
            $doc = false;
            $doc_reason = '';
            foreach ( ($ignored[ $at ] ?? array()) + $active as $rule => $reason ) {
                if ( self::matches( $code,$rule ) ) {
                    $doc = true;
                    $doc_reason = is_string( $reason ) ? $reason : '';
                    break;
                }
            }
            $row['category'] = self::category( $code );
            $row['level'] = self::level( $row,$row['category'] );
            $row['documented'] = $doc;
            if ( '' !== $doc_reason ) {
                $row['justification'] = $doc_reason;
            }
            $proof = $context->proof( $row );
            if ( ! $proof && $doc && $context->legacy_proof_allowed( $row )) {
$proof = self::exception( $row,$lines[ $at ] ?? array() );
            }
            if ( ! $proof && strpos( $code,'UIBMS.PHPCompatibility.' ) === 0 && ($row['context_basis'] ?? '') === 'php_version_guard') {
$proof = 'php_version_guard';
            }
            if ( ! $proof && 'UIBMS.PHPCompatibility.IntroducedFunction' === $code && 'wp_core_polyfill' === ( $row['context_basis'] ?? '' ) ) {
                $proof = 'wp_core_polyfill';
            }
            unset( $row['context_basis'] );
            $row['status'] = $proof ? 'exception' : (self::confirmed( $row,$row['category'] ) ? 'confirmed' : 'review');
            if ($proof) {
$row['level'] = 'informational';
            }
            $position = $context->position( $row );
            $row['basis'] = $proof ?? ('confirmed' === $row['status'] ? 'deterministic_static' : ($doc ? 'documented_review' : (null !== $position && 'security' === $row['category'] && $context->callback_context( $position ) ? 'wp_callback_review' : 'context_required')));
            $row['evidence'] = array(
            array(
            'type' => $row['type'],
            'severity' => $row['severity'],
            'column' => $row['column'],
            'tab_width' => $row['tab_width'] ?? null,
            'profiles' => $row['profiles'],
            'code' => $code,
            'message' => $row['message'],
            ),);
            // Same rule and exact source operation; normalize presentation only for
            // known one-observation-per-token rules. Preserve all original evidence.
            $semantic = in_array( $code,array('WordPress.Security.EscapeOutput.OutputNotEscaped','WordPress.Security.ValidatedSanitizedInput.InputNotSanitized','WordPress.Security.ValidatedSanitizedInput.MissingUnslash','WordPress.Security.NonceVerification.Missing','WordPress.Security.NonceVerification.Recommended'),true ) && null !== $position;
            $coordinate = null !== $position ? 'token:' . $position : 'column:' . $row['column'] . ':' . (string) ($row['tab_width'] ?? 'raw');
            $key = hash( 'sha256',$at . "\0" . $coordinate . "\0" . $code . "\0" . ($semantic ? 'operation' : $row['message']) );
            $matched = false;
$candidates = array();
            foreach ( $groups[ $key ] ?? array() as $prior ) {
                // No merging of multiple calls on the same line reported by the same profile.
                if (array_intersect( $row['profiles'],$out[ $prior ]['profiles'] )) {
continue;
                }
                // A nearby token can be a different expression on the same line.
                $candidates[] = $prior;
            }
            if ( count( $candidates ) === 1 ) {
                $prior = $candidates[0];
                $out[ $prior ]['profiles'] = array_values( array_unique( array_merge( $out[ $prior ]['profiles'],$row['profiles'] ) ) );
                $out[ $prior ]['evidence'][] = $row['evidence'][0];
                $out[ $prior ]['documented'] = $out[ $prior ]['documented'] || $row['documented'];
                if ( empty( $out[ $prior ]['justification'] ) && ! empty( $row['justification'] ) ) {
                    $out[ $prior ]['justification'] = $row['justification'];
                }
                // Never let an exception hide a conflicting review or confirmed observation.
                $rank = array(
                'exception' => 0,
                'review' => 1,
                'confirmed' => 2,
                );
                if ( $rank[ $row['status'] ] > $rank[ $out[ $prior ]['status'] ] ) {
                    $out[ $prior ]['status'] = $row['status'];
$out[ $prior ]['basis'] = $row['basis'];
$out[ $prior ]['level'] = $row['level'];
                }
                if ( $out[ $prior ]['status'] === $row['status'] && array_search( $row['level'], self::LEVELS, true ) < array_search( $out[ $prior ]['level'], self::LEVELS, true ) ) {
                    $out[ $prior ]['level'] = $row['level'];
                    $out[ $prior ]['basis'] = $row['basis'];
                }
                if ( 'error' === $row['type'] && 'error' !== $out[ $prior ]['type'] ) {
                    $out[ $prior ]['type'] = 'error';
$out[ $prior ]['column'] = $row['column'];
                }
                $out[ $prior ]['severity'] = max( $out[ $prior ]['severity'],$row['severity'] );
                $matched = true;
            }
            if ( ! $matched ) {
                $groups[ $key ][] = count( $out );
$out[] = $row;}
        }
        return $out;
    }
}
