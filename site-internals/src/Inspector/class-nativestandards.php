<?php
/**
 * Native standards definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Inspector;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
require_once __DIR__ . '/class-inspectionscratch.php';

/**
 * The installed upstream PHP standards library is verified against its pinned tree digest before loading.
 * Never loads an inspected plugin's PHP, config, autoloader or executable path.
 * PHPCS's library APIs operate on in-memory file content, not a CLI Runner.
 */
final class NativeStandards {

	public const ARCHIVE_SHA256 = 'd518e1c8dede6260764570a74f16251143ddbf92feb3360e24c0abb33eef05a2';
	// The prior engine used identical assessment rules. New analysis cache entries still use the current digest only.
	public const ASSESSMENT_BUNDLES = array( self::ARCHIVE_SHA256, 'f054ed2129a61f110b25b6bc2a6e5e4293043df516b0806df63f93b747a29e29' );
	private const LOADER            = array( \PHP_CodeSniffer\Autoload::class, 'load' );

	/**
	 * Whether this request loaded the pinned autoloader.
	 *
	 * @var bool
	 */
	private static $owns_loader = false;

	// These official sniffs execute shell commands or evaluate source-derived expressions.
	// They must not be registered inside a WordPress request.
	public const EXCLUDED = array(
		'Generic.PHP.Syntax',
		'WordPress.WP.CronInterval',
		'Universal.Arrays.DuplicateArrayKey',
		'Universal.Arrays.MixedArrayKeyTypes',
		'Universal.Arrays.MixedKeyedUnkeyedArray',
		'WordPressVIPMinimum.Performance.LowExpiryCacheTime',
	);
	/**
	 * Match complete third-party directory segments, aligned with plugin-review.xml.
	 * This is a path classifier only, including the directory name of a third-party
	 * update checker; it never loads or executes that library.
	 */
	private const VENDOR_PATH_PATTERN = '~(?:^|/)(?:vendor|vendors|node_modules|tgm-plugin-activation|freemius|dompdf|cmb2|redux-framework|cherry-framework|titan-framework|guzzlehttp|plugin-update-checker|composer_directory|action-scheduler|phpseclib)/~';
	// Cosmetic-only formatting sniffs, excluded from the administrator's quality assessment.
	public const COSMETIC = array(
		'NormalizedArrays.Arrays.ArrayBraceSpacing',
		'Universal.Attributes.BracketSpacing',
		'Universal.Operators.TypeSeparatorSpacing',
		'Universal.UseStatements.KeywordSpacing',
		'Universal.WhiteSpace.AnonClassKeywordSpacing',
		'Universal.WhiteSpace.CommaSpacing',
		'Universal.WhiteSpace.DisallowInlineTabs',
		'Universal.WhiteSpace.FirstClassCallableSpacing',
		'Universal.WhiteSpace.PrecisionAlignment',
		'Generic.Arrays.ArrayIndent',
		'Generic.Classes.OpeningBraceSameLine',
		'Generic.Files.LineEndings',
		'Generic.Formatting.MultipleStatementAlignment',
		'Generic.Functions.FunctionCallArgumentSpacing',
		'Generic.Functions.OpeningFunctionBraceBsdAllman',
		'Generic.Functions.OpeningFunctionBraceKernighanRitchie',
		'Generic.WhiteSpace.ArbitraryParenthesesSpacing',
		'Generic.WhiteSpace.DisallowSpaceIndent',
		'Generic.WhiteSpace.DisallowTabIndent',
		'Generic.WhiteSpace.IncrementDecrementSpacing',
		'Generic.WhiteSpace.LanguageConstructSpacing',
		'Generic.WhiteSpace.ScopeIndent',
		'Generic.WhiteSpace.SpreadOperatorSpacingAfter',
		'PEAR.WhiteSpace.ObjectOperatorIndent',
		'PEAR.WhiteSpace.ScopeClosingBrace',
		'PEAR.WhiteSpace.ScopeIndent',
		'PSR12.Classes.ClosingBrace',
		'PSR12.Classes.OpeningBraceSpace',
		'PSR12.ControlStructures.ControlStructureSpacing',
		'PSR12.Operators.OperatorSpacing',
		'PSR2.ControlStructures.ControlStructureSpacing',
		'PSR2.Methods.FunctionClosingBrace',
		'Squiz.Arrays.ArrayBracketSpacing',
		'Squiz.Functions.FunctionDeclarationArgumentSpacing',
		'Squiz.Strings.ConcatenationSpacing',
		'Squiz.WhiteSpace.CastSpacing',
		'Squiz.WhiteSpace.ControlStructureSpacing',
		'Squiz.WhiteSpace.FunctionClosingBraceSpace',
		'Squiz.WhiteSpace.FunctionOpeningBraceSpace',
		'Squiz.WhiteSpace.FunctionSpacing',
		'Squiz.WhiteSpace.LanguageConstructSpacing',
		'Squiz.WhiteSpace.LogicalOperatorSpacing',
		'Squiz.WhiteSpace.MemberVarSpacing',
		'Squiz.WhiteSpace.ObjectOperatorSpacing',
		'Squiz.WhiteSpace.OperatorSpacing',
		'Squiz.WhiteSpace.PropertyLabelSpacing',
		'Squiz.WhiteSpace.ScopeClosingBrace',
		'Squiz.WhiteSpace.ScopeKeywordSpacing',
		'Squiz.WhiteSpace.SemicolonSpacing',
		'Squiz.WhiteSpace.SuperfluousWhitespace',
		'WordPress.Arrays.ArrayDeclarationSpacing',
		'WordPress.Arrays.ArrayIndentation',
		'WordPress.Arrays.ArrayKeySpacingRestrictions',
		'WordPress.Arrays.MultipleStatementAlignment',
		'WordPress.WhiteSpace.CastStructureSpacing',
		'WordPress.WhiteSpace.ControlStructureSpacing',
		'WordPress.WhiteSpace.ObjectOperatorSpacing',
		'WordPress.WhiteSpace.OperatorSpacing',
	);
	/** Number of files in the exact pinned hardened upstream tree (not a scan limit). */
	private const TREE_FILE_COUNT = 592;
	private const TREE_SHA256     = 'd518e1c8dede6260764570a74f16251143ddbf92feb3360e24c0abb33eef05a2';
	/**
	 * Root.
	 *
	 * @var mixed
	 */
	private static $root;
	/**
	 * Profiles.
	 *
	 * @var mixed
	 */
	private static $profiles;
	/**
	 * Failure.
	 *
	 * @var mixed
	 */
	private static $failure = false;

	/**
	 * Bundled.
	 *
	 * @return string
	 */
	private static function bundled(): string {
		return InspectionScratch::canonical( dirname( __DIR__, 2 ) . '/inspector-engine/upstream' );}

	/**
	 * Available.
	 *
	 * @return bool
	 */
	public static function available(): bool {
		foreach ( array( 'tokenizer', 'SimpleXML', 'xmlwriter' ) as $extension ) {
			if ( ! extension_loaded( $extension ) ) {
				return false;
			}
		}
		return is_file( self::bundled() . '/vendor/squizlabs/php_codesniffer/autoload.php' ) && is_callable( 'hash_file' );
	}

	/**
	 * Verify every bundled runtime file before any upstream PHP is loaded.
	 *
	 * @param string $dir Dir.
	 * @throws \RuntimeException On failure.
	 */
	private static function verify_tree( string $dir ): void {
		$real = realpath( $dir );
		if ( ! is_string( $real ) || ! is_dir( $dir ) || is_link( $dir ) || InspectionScratch::canonical( $real ) !== $dir ) {
			throw new \RuntimeException( 'Unsafe bundled library' );
		}
		$files = array();
		$iter  = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $dir, \FilesystemIterator::SKIP_DOTS ), \RecursiveIteratorIterator::SELF_FIRST );
		foreach ( $iter as $entry ) {
			if ( $entry->isLink() ) {
				throw new \RuntimeException( 'Unsafe bundled library' );
			}
			if ( $entry->isDir() ) {
				continue;
			}
			$path = InspectionScratch::canonical( $entry->getPathname() );
			$st   = lstat( $path );
			if ( ! $entry->isFile() || ! $st || 1 !== $st['nlink'] || count( $files ) >= self::TREE_FILE_COUNT ) {
				throw new \RuntimeException( 'Unexpected library entry' );
			}
			$rel  = substr( $path, strlen( $dir ) + 1 );
			$hash = hash_file( 'sha256', $path );
			if ( ! is_string( $hash ) ) {
				throw new \RuntimeException( 'Library digest unavailable' );
			}
			$files[ $rel ] = $hash;
		}
		ksort( $files, SORT_STRING );
		$ctx = hash_init( 'sha256' );
		foreach ( $files as $rel => $digest ) {
			hash_update( $ctx, $rel . "\0" . $digest . "\n" );
		}
		if ( count( $files ) !== self::TREE_FILE_COUNT || ! hash_equals( self::TREE_SHA256, hash_final( $ctx ) ) ) {
			throw new \RuntimeException( 'Bundled library digest mismatch' );
		}
	}

	/**
	 * Boot.
	 *
	 * @throws \RuntimeException On failure.
	 */
	private static function boot(): void {
		if ( null !== self::$profiles ) {
			return;
		}
		if ( self::$failure ) {
			throw new \RuntimeException( 'Standards unavailable' );
		}
		self::$failure = true;
		// Never mix PHP_CodeSniffer or standards libraries from another installed plugin.
		foreach ( array_merge( get_declared_classes(), get_declared_interfaces(), get_declared_traits() ) as $class ) {
			if ( preg_match( '/\A(?:PHP_CodeSniffer|WordPressCS|PHPCSUtils|PHPCSExtra|PluginCheckCS|VariableAnalysis|WordPressVIPMinimum)\\\\/i', $class ) ) {
				throw new \RuntimeException( 'Another standards library is already loaded' );
			}
		}
		if ( defined( 'PHP_CODESNIFFER_IN_TESTS' ) || defined( 'PHP_CODESNIFFER_CBF' ) || defined( 'PHP_CODESNIFFER_VERBOSITY' ) || defined( 'T_OPEN_SHORT_ARRAY' ) ) {
			throw new \RuntimeException( 'Another standards library is already loaded' );
		}
		if ( ! self::available() ) {
			throw new \RuntimeException( 'Standards bundle unavailable' );
		}
		self::$root = self::bundled();
		self::verify_tree( self::$root );
		$vendor = self::$root . '/vendor/';
		define( 'PHP_CODESNIFFER_VERBOSITY', 0 );
		define( 'PHP_CODESNIFFER_CBF', false );
		require_once $vendor . 'squizlabs/php_codesniffer/autoload.php';
		self::$owns_loader = true;
		// Initialize PHPCS custom token constants before constructing any ruleset.
		new \PHP_CodeSniffer\Util\Tokens();
		// All autoload paths below refer exclusively to the pinned package.
		$paths     = array(
			'wp-coding-standards/wpcs',
			'phpcsstandards/phpcsutils',
			'phpcsstandards/phpcsextra',
			'automattic/vipwpcs',
			'sirbrillig/phpcs-variable-analysis',
			'plugin-check/phpcs-sniffs',
		);
		$installed = array();
		foreach ( $paths as $path ) {
			$installed[] = $vendor . $path;
		}
		\PHP_CodeSniffer\Config::setConfigData( 'installed_paths', implode( ',', $installed ), true );
		// PHPCSUtils has utilities, not a ruleset. Register the trusted path explicitly.
		\PHP_CodeSniffer\Autoload::addSearchPath( $vendor . 'phpcsstandards/phpcsutils/PHPCSUtils', 'PHPCSUtils' );
		\PHP_CodeSniffer\Autoload::addSearchPath( $vendor . 'sirbrillig/phpcs-variable-analysis/VariableAnalysis', 'VariableAnalysis' );
		$standards = array(
			'wpcs'         => $vendor . 'wp-coding-standards/wpcs/WordPress/ruleset.xml',
			'plugin_check' => self::$root . '/phpcs-rulesets/plugin-review.xml',
		);
		$profiles  = array();
		foreach ( $standards as $name => $standard ) {
			// Config's CLI constructor reads argv/stdin and searches the working directory.
			// Initialize the official Config object with its public defaults instead.
			$config = self::new_config();
			$config->restoreDefaults();
			$config->standards   = array( $standard );
			$config->exclude     = array_merge( self::EXCLUDED, self::COSMETIC );
			$config->annotations = false;
			$config->cache       = false;
			$config->parallel    = 1;
			$config->quiet       = true;
			$config->setSettings(
				array_replace(
					$config->getSettings(),
					array(
						'reportWidth'     => 80,
						'errorSeverity'   => 1,
						'warningSeverity' => 1,
					)
				)
			);
			$rules = new \PHP_CodeSniffer\Ruleset( $config );
			// Verify the classes actually registered to listen for tokens.
			$codes = array_map( array( \PHP_CodeSniffer\Util\Common::class, 'getSniffCode' ), array_keys( $rules->sniffs ) );
			if ( ! $codes || array_intersect( $config->exclude, $codes ) ) {
				throw new \RuntimeException( 'Ruleset safety policy not applied' );
			}
			$profiles[ $name ] = array( $config, $rules );
		}
		self::$profiles = $profiles;
		self::$failure  = false;
	}

	/**
	 * Check the bundled public configuration contract before assigning it.
	 * Never fall back to a dynamic property or invoke the CLI constructor.
	 *
	 * @throws \RuntimeException If the bundled configuration is incompatible.
	 */
	private static function new_config(): \PHP_CodeSniffer\Config {
		$reflection = new \ReflectionClass( \PHP_CodeSniffer\Config::class );
		$property   = $reflection->getProperty( 'dieOnUnknownArg' );
		if ( ! $property->isPublic() || $property->isStatic() ) {
			throw new \RuntimeException( 'Incompatible standards configuration' );
		}
		$config = $reflection->newInstanceWithoutConstructor();
		// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- The public upstream configuration field requires its declared spelling.
		$config->dieOnUnknownArg = false;
		return $config;
	}

	/**
	 * Load rules before reading an inspected file; no target data participates in setup.
	 */
	public static function prepare(): void {
		self::isolated(
			static function () {
				self::boot();
			}
		);
	}

	/**
	 * Restore the host environment on success and on a tokenizer failure.
	 *
	 * @param callable $operation Internal setup or inspection.
	 * @throws \RuntimeException If output cannot be isolated.
	 * @return mixed
	 */
	private static function isolated( callable $operation ) {
		// phpcs:ignore PluginCheck.CodeAnalysis.PHPErrorReporting.DirectErrorReportingCall, WordPress.PHP.DevelopmentFunctions.prevent_path_disclosure_error_reporting, WordPress.PHP.DiscouragedPHPFunctions.runtime_configuration_error_reporting -- Snapshot host reporting before the bundled tokenizer temporarily changes it.
		$errors = \error_reporting();
		try {
			return self::with_output_buffer( $operation );
		} finally {
			// phpcs:ignore PluginCheck.CodeAnalysis.PHPErrorReporting.DirectErrorReportingCall, WordPress.PHP.DevelopmentFunctions.prevent_path_disclosure_error_reporting, WordPress.PHP.DiscouragedPHPFunctions.runtime_configuration_error_reporting -- Restore the exact prior host level even if tokenization failed.
			\error_reporting( $errors );
		}
	}

	/**
	 * Keep output and XML cleanup inside the error-mask restoration boundary.
	 *
	 * @param callable $operation Internal setup or inspection.
	 * @throws \RuntimeException If output cannot be isolated.
	 * @return mixed
	 */
	private static function with_output_buffer( callable $operation ) {
		$level   = ob_get_level();
		$libxml  = libxml_use_internal_errors();
		$pending = ! function_exists( 'libxml_get_last_error' ) || false !== libxml_get_last_error();
		$closed  = false;
		$started = ob_start(
			static function ( $bytes, $phase ) use ( &$closed ) {
				if ( $phase & PHP_OUTPUT_HANDLER_FINAL ) {
					$closed = true;
				}
				return '';
			}
		);
		if ( ! $started ) {
			throw new \RuntimeException( 'Cannot isolate standards output' );
		}
		try {
			libxml_use_internal_errors( true );
			return self::with_loader( $operation );
		} finally {
			try {
				self::restore_output( $level, $closed );
			} finally {
				if ( ! $pending ) {
					libxml_clear_errors();
				}
				libxml_use_internal_errors( $libxml );
			}
		}
	}

	/**
	 * Scope the pinned autoloader to initial setup and lazy loading during a scan.
	 *
	 * @param callable $operation Internal setup or inspection.
	 * @return mixed
	 */
	private static function with_loader( callable $operation ) {
		$registered = in_array( self::LOADER, (array) spl_autoload_functions(), true );
		try {
			if ( ! $registered && null !== self::$profiles ) {
				spl_autoload_register( self::LOADER, true, true );
			}
			return $operation();
		} finally {
			if ( ! $registered && self::$owns_loader && in_array( self::LOADER, (array) spl_autoload_functions(), true ) ) {
				spl_autoload_unregister( self::LOADER );
			}
		}
	}

	/**
	 * Stop at our own buffer even if it was replaced at the same depth.
	 *
	 * @param int  $level  Original host buffer depth.
	 * @param bool $closed Updated by the final output handler.
	 * @throws \RuntimeException When output isolation is lost.
	 */
	private static function restore_output( int $level, bool &$closed ): void {
		$failed = $closed;
		while ( ! $closed && ob_get_level() > $level ) {
			$depth = ob_get_level();
			if ( function_exists( 'ob_get_status' ) && ! ( ob_get_status()['flags'] & PHP_OUTPUT_HANDLER_REMOVABLE ) ) {
				throw new \RuntimeException( 'Cannot remove standards output buffer' );
			}
			try {
				if ( ! ob_end_clean() ) {
					$failed = true;
				}
			} catch ( \Throwable $error ) {
				// PHP can remove a throwing handler. Finish draining our remaining buffers.
				$failed = true;
			}
			if ( ob_get_level() >= $depth ) {
				throw new \RuntimeException( 'Cannot release standards output buffer' );
			}
		}
		if ( $failed || ! $closed || ob_get_level() !== $level ) {
			throw new \RuntimeException( 'Cannot restore standards output buffer' );
		}
	}

	/**
	 * Determine whether a relative plugin path belongs to a known third-party vendor directory.
	 *
	 * @param string $relative Normalized relative plugin path.
	 * @return bool
	 */
	public static function is_vendor_path( string $relative ): bool {
		return 1 === preg_match( self::VENDOR_PATH_PATTERN, strtolower( str_replace( '\\', '/', $relative ) ) );
	}

	/**
	 * Determine whether a sniff rule represents a universal PHP security hazard
	 * applicable to framework-agnostic third-party libraries (not WordPress-only conventions).
	 *
	 * @param string $code Rule identifier.
	 * @return bool
	 */
	public static function is_universal_php_security_rule( string $code ): bool {
		return 0 === strpos( $code, 'Generic.PHP.BacktickOperator' )
			|| 0 === strpos( $code, 'Generic.PHP.ForbiddenFunctions' )
			|| 0 === strpos( $code, 'Squiz.PHP.Eval' )
			|| 0 === strpos( $code, 'PluginCheck.CodeAnalysis.ForbiddenFunctions' )
			|| 0 === strpos( $code, 'WordPress.PHP.RestrictedPHPFunctions' )
			|| 'WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize' === $code;
	}

	/**
	 * Inspect a PHP string with genuine upstream rule IDs and messages.
	 *
	 * @param string $code Code.
	 * @param string $relative Relative.
	 * @throws \RuntimeException On failure.
	 * @return array
	 */
	public static function inspect( string $code, string $relative ): array {
		if ( '' === $relative || strpos( $relative, '\\' ) !== false || preg_match( '/[\x00-\x1f\x7f]/', $relative ) || array_intersect( explode( '/', $relative ), array( '', '.', '..' ) ) ) {
			throw new \RuntimeException( 'Invalid relative path' );
		}
		return self::isolated( static fn() => self::inspect_source( $code, $relative ) );
	}

	/**
	 * Inspect validated source inside the shared PHP and libxml boundary.
	 *
	 * @param string $code     Source bytes.
	 * @param string $relative Validated relative path.
	 * @throws \RuntimeException When tokenization or finding validation fails.
	 */
	private static function inspect_source( string $code, string $relative ): array {
		$is_vendor = self::is_vendor_path( $relative );
		self::boot();
		$results = array();
		foreach ( self::$profiles as $name => $profile ) {
			if ( $is_vendor && 'wpcs' === $name ) {
				continue;
			}
			list($config, $rules) = $profile;
			$file                 = new \PHP_CodeSniffer\Files\File( self::$root . '/source/' . $relative, $rules, $config );
			try {
				$file->setContent( $code );
				$file->process();
				if ( $file->ignored ) {
					throw new \RuntimeException( 'Source tokenizer did not finish' );
				}
				// Preserve the coordinate system of each profile for every occurrence.
				$tab_width = (int) $config->getSettings()['tabWidth'];
				foreach ( array(
					'error'   => $file->getErrors(),
					'warning' => $file->getWarnings(),
				) as $type => $lines ) {
					foreach ( $lines as $line => $columns ) {
						foreach ( $columns as $column => $findings ) {
							foreach ( $findings as $finding ) {
								$id      = $finding['source'] ?? '';
								$message = $finding['message'] ?? '';
								if ( ! is_string( $id ) || ! preg_match( '/\A[A-Za-z0-9_.-]{1,160}\z/D', $id ) || ! is_string( $message ) ) {
									throw new \RuntimeException( 'Invalid upstream finding' );
								}
								if ( $is_vendor && ! self::is_universal_php_security_rule( $id ) ) {
									continue;
								}
								// Match the existing storage and export contract. Never include a path from PHPCS.
								$message = preg_replace( '/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/', ' ', $message );
								// The report writer preserves non-UTF-8 diagnostic bytes and streams long findings.
								// A lengthy message must not invalidate every observation in the source file.
								if ( ! is_string( $message ) || '' === $message ) {
									throw new \RuntimeException( 'Invalid upstream finding' );
								}
								// Keep every upstream occurrence; only the assessment may reconcile distinct profiles.
								$results[] = array(
									'file'      => $relative,
									'line'      => (int) $line,
									'column'    => (int) $column,
									'code'      => $id,
									'type'      => $type,
									'severity'  => (int) $finding['severity'],
									'message'   => $message,
									'profiles'  => array( $name ),
									'tab_width' => $tab_width,
								);
							}
						}
					}
				}
			} finally {
				$file->cleanUp();
			}
		}
		return array_values( $results );
	}
}
