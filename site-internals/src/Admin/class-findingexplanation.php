<?php
/**
 * Plain-language explanations for static inspection findings.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Provides human-friendly, translatable explanations for common WPCS, PEAR,
 * Squiz, Generic, PHPCompatibility, Plugin Check, and UIBMS rule codes.
 */
final class FindingExplanation {

	/**
	 * Exact rule explanations keyed by full scanner rule code.
	 *
	 * @return array<string, string>
	 */
	public static function exact(): array {
		return array(
			// Security — nonces, input handling, escaping, database & PHP functions.
			'WordPress.Security.NonceVerification.Recommended'             => __( 'Form or URL input ($_GET, $_POST, $_REQUEST) is read without verifying a WordPress security token (nonce). For read-only filters or navigation this can be expected; if this code saves or changes data, verify a nonce first with wp_verify_nonce() or check_admin_referer().', 'site-internals' ),
			'WordPress.Security.NonceVerification.Missing'                 => __( 'Form data is processed without checking a WordPress nonce. Add a nonce verification (check_admin_referer() or wp_verify_nonce()) and confirm user permissions before modifying data.', 'site-internals' ),
			'WordPress.Security.ValidatedSanitizedInput.MissingUnslash'    => __( 'WordPress automatically adds slashes to request values like $_GET, $_POST, and $_REQUEST. Call wp_unslash() before sanitizing so quotes and backslashes are not double-escaped.', 'site-internals' ),
			'WordPress.Security.ValidatedSanitizedInput.InputNotSanitized' => __( 'User-supplied input is used before being cleaned. Wrap it in an appropriate sanitizer such as sanitize_text_field(), absint(), sanitize_key(), or esc_url_raw().', 'site-internals' ),
			'WordPress.Security.ValidatedSanitizedInput.InputNotValidated' => __( 'Check that the request key exists (for example with isset()) before reading it so missing parameters do not trigger PHP notices or unexpected empty values.', 'site-internals' ),
			'WordPress.Security.EscapeOutput.OutputNotEscaped'             => __( 'Data is echoed directly into HTML without escaping. Escape values right when outputting them with esc_html(), esc_attr(), esc_url(), or wp_kses_post() to prevent XSS.', 'site-internals' ),
			'WordPress.Security.EscapeOutput.UnsafePrintingFunction'       => __( 'A translation or printing helper outputs text directly without escaping. Use esc_html_e(), esc_attr_e(), or wrap the returned string in an escaping function.', 'site-internals' ),
			'WordPress.Security.SafeRedirect.wp_redirect_wp_redirect'      => __( 'wp_redirect() allows redirecting to any external domain. Prefer wp_safe_redirect() unless an external redirect is intentional and validated.', 'site-internals' ),
			'WordPress.DB.PreparedSQL.NotPrepared'                         => __( 'A database query includes dynamic values without $wpdb->prepare(). Use typed placeholders (string, integer, or float) so SQL injection is prevented.', 'site-internals' ),
			'WordPress.DB.PreparedSQL.InterpolatedNotPrepared'             => __( 'A PHP variable is placed directly inside a SQL string. Move it into $wpdb->prepare() as a placeholder argument instead.', 'site-internals' ),
			'WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare'       => __( 'The placeholders in $wpdb->prepare() do not match the supplied values. Check every string, integer, and float placeholder argument.', 'site-internals' ),
			'WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber' => __( 'The number of placeholders in $wpdb->prepare() does not match the number of arguments passed. Double-check the query string and arguments.', 'site-internals' ),
			'WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize'  => __( 'Calling unserialize() on untrusted data can allow object injection. Pass [\'allowed_classes\' => false] or use JSON (json_decode()) instead.', 'site-internals' ),
			'Generic.PHP.ForbiddenFunctions.Found'                         => __( 'This PHP function (such as eval() or a shell call) can execute arbitrary code or reduce portability. Replace it with a safer alternative whenever possible.', 'site-internals' ),
			'Squiz.PHP.Eval.Discouraged'                                   => __( 'eval() runs dynamic strings as PHP code and is a high-risk security concern. Refactor this logic to avoid evaluating arbitrary code.', 'site-internals' ),
			'WordPress.PHP.NoSilencedErrors.Discouraged'                   => __( 'The @ error-suppression operator hides PHP warnings and makes failures harder to diagnose. Handle potential errors explicitly instead.', 'site-internals' ),
			'WordPress.PHP.StrictComparisons.LooseComparison'              => __( 'Loose comparisons (== or !=) can convert types unexpectedly (for example 0 == "text"). Prefer strict comparisons (=== or !==) for predictable behavior.', 'site-internals' ),

			// Formatting & coding conventions (cosmetic / readability).
			'PEAR.Functions.FunctionCallSignature.SpaceAfterOpenBracket'   => __( 'WordPress coding style places a single space after "(" in function calls, e.g. my_func( $value ) instead of my_func($value). Purely cosmetic — no runtime impact.', 'site-internals' ),
			'PEAR.Functions.FunctionCallSignature.SpaceBeforeCloseBracket' => __( 'WordPress coding style places a single space before ")" in function calls, e.g. my_func( $value ) instead of my_func($value). Purely cosmetic — no runtime impact.', 'site-internals' ),
			'PEAR.Functions.FunctionCallSignature.ContentAfterOpenBracket' => __( 'Arguments in a multi-line function call should start on the next line after "(". Purely cosmetic formatting — no runtime impact.', 'site-internals' ),
			'PEAR.Functions.FunctionCallSignature.CloseBracketLine'        => __( 'In a multi-line function call, the closing ")" belongs on its own line aligned with the call. Purely cosmetic formatting.', 'site-internals' ),
			'PEAR.Functions.FunctionCallSignature.Indent'                  => __( 'Multi-line function call arguments are indented differently from WordPress style (one tab per level). Purely cosmetic formatting.', 'site-internals' ),
			'WordPress.Arrays.CommaAfterArrayItem.NoComma'                 => __( 'WordPress style adds a trailing comma after the last item in a multi-line array, making future edits and git diffs cleaner. Safe style suggestion.', 'site-internals' ),
			'WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound' => __( 'Associative arrays with multiple items are easier to read with one key => value pair per line. Purely cosmetic style suggestion.', 'site-internals' ),
			'WordPress.Arrays.MultipleStatementAlignment.DoubleArrowNotAligned' => __( 'The "=>" arrows in consecutive array lines are not vertically aligned. Purely cosmetic readability style.', 'site-internals' ),
			'WordPress.WhiteSpace.PrecisionAlignment.Found'                => __( 'Indentation uses spaces that do not align cleanly to tab stops. WordPress uses tabs for indentation and spaces only for alignment.', 'site-internals' ),
			'Generic.WhiteSpace.DisallowSpaceIndent.TabsUsed'              => __( 'Tabs were used where spaces were expected. Purely cosmetic indentation difference.', 'site-internals' ),
			'Generic.WhiteSpace.DisallowTabIndent.SpacesUsed'              => __( 'Spaces were used where WordPress expects tabs for indentation. Purely cosmetic style difference.', 'site-internals' ),
			'Squiz.Commenting.FileComment.SpacingAfterOpen'                => __( 'There is an extra blank line between "<?php" and the opening file header comment. Removing it matches standard WordPress file headers.', 'site-internals' ),
			'Squiz.Commenting.FileComment.Missing'                         => __( 'This file has no top-level docblock describing its purpose and @package tag. Adding one improves documentation consistency.', 'site-internals' ),
			'Squiz.Commenting.FileComment.MissingPackageTag'               => __( 'The file header docblock is missing a @package tag. Adding it helps documentation tools group plugin files cleanly.', 'site-internals' ),
			'Squiz.Commenting.FunctionComment.Missing'                     => __( 'This function or method does not have a PHPDoc comment describing what it does, its parameters, or its return value. Helpful for maintainability.', 'site-internals' ),
			'Squiz.Commenting.InlineComment.InvalidEndChar'                => __( 'Inline comments in WordPress style end with punctuation (such as a period, question mark, or exclamation mark). Purely cosmetic style.', 'site-internals' ),
			'WordPress.PHP.YodaConditions.NotYoda'                         => __( 'WordPress places literals on the left of equality checks (e.g. \'save\' === $action) to prevent accidental "=" assignment typos. Optional style convention.', 'site-internals' ),
			'Universal.Arrays.DisallowShortArraySyntax.Found'              => __( 'Uses short [ ... ] array syntax instead of WordPress\'s traditional array( ... ). Both work identically on all supported PHP versions — purely a style preference.', 'site-internals' ),
			'Generic.ControlStructures.InlineControlStructure.NotAllowed'  => __( 'An if, else, or loop statement omits curly braces { ... }. Adding braces makes the control flow safer to read and modify later.', 'site-internals' ),
			'WordPress.WP.CapitalPDangit.MisspelledInText'                 => __( 'The word "WordPress" is written with lowercase letters. Only change visible user-facing text — leave slugs, IDs, and internal keys untouched.', 'site-internals' ),

			// WordPress compliance, i18n & assets.
			'WordPress.WP.I18n.MissingTranslatorsComment'                  => __( 'This translated string includes format placeholders without a /* translators: ... */ comment explaining what each placeholder represents.', 'site-internals' ),
			'WordPress.WP.I18n.TextDomainMismatch'                         => __( 'The translation text domain does not match this plugin\'s slug, which can prevent translations from loading.', 'site-internals' ),
			'WordPress.WP.I18n.NonSingularStringLiteralText'               => __( 'Passing a variable instead of a literal string into __() or _e() prevents WordPress translation tools from extracting the text.', 'site-internals' ),
			'WordPress.WP.EnqueuedResourceParameters.MissingVersion'       => __( 'Registering or enqueuing a script or style without a version string can cause browsers to cache outdated files after plugin updates.', 'site-internals' ),
			'WordPress.WP.EnqueuedResourceParameters.NotInFooter'          => __( 'Loading scripts in the page <head> can slow down initial rendering. Consider loading them in the footer when they are not needed before page content.', 'site-internals' ),
			'WordPress.WP.GlobalVariablesOverride.Prohibited'              => __( 'Assigning to a WordPress global variable (such as $post or $wpdb) can break other plugins or themes sharing the same request.', 'site-internals' ),
			'WordPress.NamingConventions.PrefixAllGlobals'                 => __( 'Global functions, classes, hooks, or constants should use a unique plugin prefix to avoid naming conflicts with WordPress or other plugins.', 'site-internals' ),

			// Performance.
			'WordPress.DB.DirectDatabaseQuery.DirectQuery'                 => __( 'Runs a direct SQL query instead of a WordPress query API. Fine when needed for specialized lookups, especially with prepared statements and caching.', 'site-internals' ),
			'WordPress.DB.DirectDatabaseQuery.NoCaching'                   => __( 'A direct database query runs without obvious object caching (wp_cache_get() / wp_cache_set()). Caching repeated reads helps keep pages fast.', 'site-internals' ),
			'WordPress.DB.SlowDBQuery.slow_db_query_meta_query'            => __( 'Querying by post or user meta can become slow on large databases without indexes. Check how often this query runs and keep results paginated.', 'site-internals' ),
			'WordPress.DB.SlowDBQuery.slow_db_query_tax_query'             => __( 'Complex taxonomy queries can be slow on large sites. Review query frequency, caching, and result limits.', 'site-internals' ),
			'WordPress.WP.PostsPerPage.posts_per_page_posts_per_page'      => __( 'Requesting a very large or unlimited (-1) number of posts at once can exhaust memory on large sites. Prefer pagination or a sensible limit.', 'site-internals' ),

			// PHP syntax.
			'UIBMS.PHP.Syntax'                                             => __( 'A PHP syntax error was found. This file may fail to parse or trigger a fatal error when loaded.', 'site-internals' ),
		);
	}

	/**
	 * Prefix explanations used when an exact rule code is not listed above.
	 * Ordered most-specific first.
	 *
	 * @return array<string, string>
	 */
	public static function prefixes(): array {
		return array(
			'WordPress.Security.NonceVerification.'        => __( 'Request input is read without a matching WordPress nonce check. Read-only lookups can be fine; actions that change state should verify both a nonce and user permissions.', 'site-internals' ),
			'WordPress.Security.ValidatedSanitizedInput.'  => __( 'Check that request input exists, unslash it with wp_unslash(), and sanitize it before using it in logic, options, or queries.', 'site-internals' ),
			'WordPress.Security.EscapeOutput.'             => __( 'Output should be escaped right before printing (esc_html, esc_attr, esc_url, or wp_kses_post) to match its HTML context.', 'site-internals' ),
			'WordPress.DB.PreparedSQL'                     => __( 'Dynamic values in SQL queries should be passed through $wpdb->prepare() using typed placeholders (string, integer, or float).', 'site-internals' ),
			'WordPress.DB.DirectDatabaseQuery.'            => __( 'Direct SQL bypasses WordPress query APIs. When required, use $wpdb->prepare() and cache repeated reads where practical.', 'site-internals' ),
			'WordPress.DB.SlowDBQuery.'                    => __( 'This database query pattern can become slow on large sites. Review caching, indexing, and pagination.', 'site-internals' ),
			'WordPress.WP.AlternativeFunctions.'           => __( 'WordPress provides a built-in API (such as WP_Filesystem or wp_remote_get()) that handles hosting quirks and security more consistently than raw PHP calls.', 'site-internals' ),
			'WordPress.WP.Deprecated'                      => __( 'This code references a deprecated WordPress function, class, or parameter. Updating to the recommended replacement helps future compatibility.', 'site-internals' ),
			'WordPress.WP.Enqueued'                        => __( 'Review script/style enqueuing parameters (dependencies, version, and placement) for reliable caching and faster page loads.', 'site-internals' ),
			'WordPress.WP.I18n.'                           => __( 'Follow WordPress internationalization conventions so strings can be extracted and translated cleanly.', 'site-internals' ),
			'WordPress.NamingConventions.PrefixAllGlobals' => __( 'Global symbols (functions, constants, hooks, variables) should start with a unique plugin prefix to prevent collisions.', 'site-internals' ),
			'WordPress.NamingConventions.'                 => __( 'Identifier naming differs from WordPress conventions (typically lowercase snake_case). Purely a readability and consistency guideline.', 'site-internals' ),
			'WordPress.Files.'                             => __( 'File naming differs from WordPress conventions (lowercase hyphenated names such as class-example.php). Purely a consistency suggestion.', 'site-internals' ),
			'WordPress.Arrays.'                            => __( 'Array formatting differs from WordPress style (multi-line layout, trailing commas, or arrow alignment). Purely cosmetic — no runtime impact.', 'site-internals' ),
			'WordPress.WhiteSpace.'                        => __( 'Spacing or indentation differs from WordPress coding style. Purely cosmetic — no runtime impact.', 'site-internals' ),
			'PEAR.Functions.FunctionCallSignature.'        => __( 'Function call spacing, indentation, or line breaks differ from WordPress coding style. Purely cosmetic — no runtime impact.', 'site-internals' ),
			'Squiz.Commenting.'                            => __( 'Docblock or inline comment formatting differs from WordPress documentation style. Helpful for readability — no runtime impact.', 'site-internals' ),
			'Squiz.ControlStructures.'                     => __( 'Spacing or brace placement around control structures (if/else/for/while) differs from WordPress style. Purely cosmetic.', 'site-internals' ),
			'Squiz.Functions.'                             => __( 'Function declaration spacing or multi-line layout differs from WordPress coding style. Purely cosmetic — no runtime impact.', 'site-internals' ),
			'Squiz.PHP.EmbeddedPhp.'                       => __( 'Inline PHP tag formatting inside HTML templates differs from WordPress style. Purely cosmetic — no runtime impact.', 'site-internals' ),
			'Generic.Commenting.'                          => __( 'Comment formatting differs from WordPress coding conventions. Purely cosmetic — no runtime impact.', 'site-internals' ),
			'Generic.WhiteSpace.'                          => __( 'Whitespace or indentation differs from WordPress coding conventions. Purely cosmetic — no runtime impact.', 'site-internals' ),
			'Generic.Files.LineLength'                     => __( 'This line is longer than the recommended column limit. Wrapping it can improve readability — no runtime impact.', 'site-internals' ),
			'PHPCompatibility.'                            => __( 'Checks compatibility across the plugin\'s declared PHP version range. Confirm with version guards (function_exists) or update the minimum PHP requirement.', 'site-internals' ),
			'WordPress.PHP.DiscouragedPHPFunctions.'       => __( 'This PHP function has security, portability, or performance trade-offs in WordPress. Review whether a safer built-in helper fits better.', 'site-internals' ),
			'PluginCheck.'                                 => __( 'WordPress Plugin Check recommendation for directory quality, performance, security, or metadata accuracy.', 'site-internals' ),
		);
	}

	/**
	 * Friendly fallback explanation per category when no rule or prefix matches.
	 *
	 * @return array<string, string>
	 */
	public static function categories(): array {
		return array(
			'security'        => __( 'Review this code path to confirm user input is validated, sanitized, authorized, and escaped appropriately for its context.', 'site-internals' ),
			'wordpress'       => __( 'Follows a WordPress API or best-practice recommendation. Review whether the plugin already handles this through a wrapper or helper.', 'site-internals' ),
			'performance'     => __( 'Potential performance consideration. Check how often this code executes and whether caching or bounded queries apply.', 'site-internals' ),
			'maintainability' => __( 'Code quality or reliability note that may affect long-term debugging or readability.', 'site-internals' ),
			'conventions'     => __( 'WordPress coding style and formatting observation. Purely cosmetic — does not change how the plugin runs.', 'site-internals' ),
			'compatibility'   => __( 'PHP version compatibility observation. Confirm this feature works on the plugin\'s declared minimum and maximum PHP versions.', 'site-internals' ),
			'php_validation'  => __( 'PHP syntax or parse check observation. Fix any parse error before running this file.', 'site-internals' ),
		);
	}

	/**
	 * Bundle payload localized for the Findings table UI.
	 *
	 * @return array{exact: array<string, string>, prefixes: array<string, string>, categories: array<string, string>}
	 */
	public static function bundle(): array {
		return array(
			'exact'      => self::exact(),
			'prefixes'   => self::prefixes(),
			'categories' => self::categories(),
		);
	}
}
