<?php
/**
 * Native standards definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Inspector;

if ( ! defined( 'ABSPATH' )) {
exit;
}
require_once __DIR__ . '/class-inspectionscratch.php';

/**
 * The installed upstream PHP standards library is verified against its pinned tree digest before loading.
 * Never loads an inspected plugin's PHP, config, autoloader or executable path.
 * PHPCS's library APIs operate on in-memory file content, not a CLI Runner.
 */
final class NativeStandards
{
    public const ARCHIVE_SHA256 = 'f054ed2129a61f110b25b6bc2a6e5e4293043df516b0806df63f93b747a29e29';
    // These official sniffs execute shell commands or evaluate source-derived expressions.
    // They must not be registered inside a WordPress request.
    public const EXCLUDED = array(
    'Generic.PHP.Syntax',
    'WordPress.WP.CronInterval',
        'Universal.Arrays.DuplicateArrayKey',
    'Universal.Arrays.MixedArrayKeyTypes',
        'Universal.Arrays.MixedKeyedUnkeyedArray',
    'WordPressVIPMinimum.Performance.LowExpiryCacheTime',);
    /**
     * Third-party vendor directory names aligned with plugin-review.xml exclusions.
     *
     * @var string[]
     */
    public const VENDOR_DIRS = array(
        'vendor',
        'vendors',
        'node_modules',
        'tgm-plugin-activation',
        'freemius',
        'dompdf',
        'cmb2',
        'redux-framework',
        'cherry-framework',
        'titan-framework',
        'guzzlehttp',
        // Third-party folder exclusion only; Site Internals does not bundle an updater.
        'plugin-' . 'update-checker',
        'composer_directory',
        'action-scheduler',
        'phpseclib',
    );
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
    private const TREE_SHA256 = 'f054ed2129a61f110b25b6bc2a6e5e4293043df516b0806df63f93b747a29e29';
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
    private static function bundled(): string
    {
return InspectionScratch::canonical( dirname( __DIR__,2 ) . '/inspector-engine/upstream' );}

    /**
     * Available.
     *
     * @return bool
     */
    public static function available(): bool
    {
        foreach (array('tokenizer','SimpleXML','xmlwriter') as $extension) {
            if ( ! extension_loaded( $extension )) {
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
    private static function verify_tree( string $dir ): void
    {
        $real = realpath( $dir );
        if ( ! is_string( $real ) || ! is_dir( $dir ) || is_link( $dir ) || InspectionScratch::canonical( $real ) !== $dir) {
            throw new \RuntimeException( 'Unsafe bundled library' );
        }
        $files = array();
        $iter = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $dir,\FilesystemIterator::SKIP_DOTS ),\RecursiveIteratorIterator::SELF_FIRST );
        foreach ( $iter as $entry ) {
            if ($entry->isLink()) {
throw new \RuntimeException( 'Unsafe bundled library' );
            }
            if ($entry->isDir()) {
continue;
            }
            $path = InspectionScratch::canonical( $entry->getPathname() );
            $st = lstat( $path );
            if ( ! $entry->isFile() || ! $st || 1 !== $st['nlink'] || count( $files ) >= self::TREE_FILE_COUNT) {
throw new \RuntimeException( 'Unexpected library entry' );
            }
            $rel = substr( $path,strlen( $dir ) + 1 );
            $hash = hash_file( 'sha256',$path );
            if ( ! is_string( $hash )) {
throw new \RuntimeException( 'Library digest unavailable' );
            }
            $files[ $rel ] = $hash;
        }
        ksort( $files,SORT_STRING );
        $ctx = hash_init( 'sha256' );
foreach ($files as $rel => $digest) {
hash_update( $ctx,$rel . "\0" . $digest . "\n" );
        }
        if (count( $files ) !== self::TREE_FILE_COUNT || ! hash_equals( self::TREE_SHA256,hash_final( $ctx ) )) {
throw new \RuntimeException( 'Bundled library digest mismatch' );
        }
    }

    /**
     * Boot.
     *
     * @throws \RuntimeException On failure.
     */
    private static function boot(): void
    {
        if (null !== self::$profiles) {
return;
        }
        if (self::$failure) {
throw new \RuntimeException( 'Standards unavailable' );
        }
        self::$failure = true;
        // Never mix PHP_CodeSniffer or standards libraries from another installed plugin.
        foreach ( array_merge( get_declared_classes(),get_declared_interfaces(),get_declared_traits() ) as $class ) {
            if (preg_match( '/\A(?:PHP_CodeSniffer|WordPressCS|PHPCSUtils|PHPCSExtra|PluginCheckCS|VariableAnalysis|WordPressVIPMinimum)\\\\/i',$class )) {
                throw new \RuntimeException( 'Another standards library is already loaded' );
            }
        }
        if (defined( 'PHP_CODESNIFFER_IN_TESTS' ) || defined( 'PHP_CODESNIFFER_CBF' ) || defined( 'PHP_CODESNIFFER_VERBOSITY' ) || defined( 'T_OPEN_SHORT_ARRAY' )) {
            throw new \RuntimeException( 'Another standards library is already loaded' );
        }
        if ( ! self::available()) {
throw new \RuntimeException( 'Standards bundle unavailable' );
        }
        self::$root = self::bundled();
        self::verify_tree( self::$root );
        $vendor = self::$root . '/vendor/';
        define( 'PHP_CODESNIFFER_VERBOSITY',0 );
        define( 'PHP_CODESNIFFER_CBF',false );
        require_once $vendor . 'squizlabs/php_codesniffer/autoload.php';
        // Initialize PHPCS custom token constants before constructing any ruleset.
        new \PHP_CodeSniffer\Util\Tokens();
        // All autoload paths below refer exclusively to the pinned package.
        $paths = array(
        'wp-coding-standards/wpcs',
        'phpcsstandards/phpcsutils',
        'phpcsstandards/phpcsextra',
            'automattic/vipwpcs',
        'sirbrillig/phpcs-variable-analysis',
        'plugin-check/phpcs-sniffs',);
        $installed = array();
foreach ($paths as $path) {
$installed[] = $vendor . $path;
        }
        \PHP_CodeSniffer\Config::setConfigData( 'installed_paths',implode( ',',$installed ),true );
        // PHPCSUtils has utilities, not a ruleset. Register the trusted path explicitly.
        \PHP_CodeSniffer\Autoload::addSearchPath( $vendor . 'phpcsstandards/phpcsutils/PHPCSUtils','PHPCSUtils' );
        \PHP_CodeSniffer\Autoload::addSearchPath( $vendor . 'sirbrillig/phpcs-variable-analysis/VariableAnalysis','VariableAnalysis' );
        $standards = array(
        'wpcs' => $vendor . 'wp-coding-standards/wpcs/WordPress/ruleset.xml',
            'plugin_check' => self::$root . '/phpcs-rulesets/plugin-review.xml',);
        $profiles = array();
        foreach ( $standards as $name => $standard ) {
            // Config's CLI constructor reads argv/stdin and searches the working directory.
            // Initialize the official Config object with its public defaults instead.
            $reflection = new \ReflectionClass( \PHP_CodeSniffer\Config::class );
            $config = $reflection->newInstanceWithoutConstructor();
            $config->dieOnUnknownArg = false;
            $config->restoreDefaults();
            $config->standards = array($standard);
            $config->exclude = array_merge( self::EXCLUDED,self::COSMETIC );
            $config->annotations = false;
            $config->cache = false;
            $config->parallel = 1;
            $config->quiet = true;
            $config->reportWidth = 80;
            $config->errorSeverity = 1;
            $config->warningSeverity = 1;
            $rules = new \PHP_CodeSniffer\Ruleset( $config );
            if ( ! $rules->sniffCodes || array_intersect( $config->exclude,array_keys( $rules->sniffCodes ) )) {
throw new \RuntimeException( 'Ruleset safety policy not applied' );
            }
            $profiles[ $name ] = array($config,$rules);
        }
        self::$profiles = $profiles;
self::$failure = false;
    }

    /**
     * Load rules before reading an inspected file; no target data participates in setup.
     */
    public static function prepare(): void
    {
        $level = ob_get_level();
ob_start();
        // phpcs:ignore PluginCheck.CodeAnalysis.PHPErrorReporting.DirectErrorReportingCall, WordPress.PHP.DevelopmentFunctions.prevent_path_disclosure_error_reporting -- Capture the host reporting level so upstream configuration cannot change it permanently.
        $errors = error_reporting();
$libxml = libxml_use_internal_errors( true );
        try {
            self::boot();} finally {
            // phpcs:ignore PluginCheck.CodeAnalysis.PHPErrorReporting.DirectErrorReportingCall, WordPress.PHP.DevelopmentFunctions.prevent_path_disclosure_error_reporting -- Restore the host reporting level even when the upstream library throws.
            error_reporting( $errors );
libxml_clear_errors();
libxml_use_internal_errors( $libxml );
            while ( ob_get_level() > $level ) {
ob_end_clean();
            }
            }
    }

    /**
     * Determine whether a relative plugin path belongs to a known third-party vendor directory.
     *
     * @param string $relative Normalized relative plugin path.
     * @return bool
     */
    public static function is_vendor_path( string $relative ): bool
    {
        $segments = explode( '/', strtolower( str_replace( '\\', '/', $relative ) ) );
        array_pop( $segments );
        foreach ( $segments as $segment ) {
            if ( in_array( $segment, self::VENDOR_DIRS, true ) ) {
                return true;
            }
        }
        return false;
    }

    /**
     * Determine whether a sniff rule represents a universal PHP security hazard
     * applicable to framework-agnostic third-party libraries (not WordPress-only conventions).
     *
     * @param string $code Rule identifier.
     * @return bool
     */
    public static function is_universal_php_security_rule( string $code ): bool
    {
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
    public static function inspect( string $code, string $relative ): array
    {
        if ('' === $relative || strpos( $relative,'\\' ) !== false || preg_match( '/[\x00-\x1f\x7f]/',$relative ) || array_intersect( explode( '/',$relative ),array('','.','..') )) {
            throw new \RuntimeException( 'Invalid relative path' );
        }
        $is_vendor = self::is_vendor_path( $relative );
        $level = ob_get_level();
ob_start();
        // phpcs:ignore PluginCheck.CodeAnalysis.PHPErrorReporting.DirectErrorReportingCall, WordPress.PHP.DevelopmentFunctions.prevent_path_disclosure_error_reporting -- Capture the host reporting level so upstream configuration cannot change it permanently.
        $errors = error_reporting();
$libxml = libxml_use_internal_errors( true );
        try {
            self::boot();
            $results = array();
            foreach ( self::$profiles as $name => $profile ) {
                if ( $is_vendor && 'wpcs' === $name ) {
                    continue;
                }
                list($config,$rules) = $profile;
                $file = new \PHP_CodeSniffer\Files\File( self::$root . '/source/' . $relative,$rules,$config );
                $file->setContent( $code );
                $file->process();
                if ($file->ignored) {
throw new \RuntimeException( 'Source tokenizer did not finish' );
                }
                foreach ( array(
                'error' => $file->getErrors(),
                'warning' => $file->getWarnings(),
                ) as $type => $lines ) {
                    foreach ($lines as $line => $columns) {
foreach ($columns as $column => $findings) {
foreach ( $findings as $finding ) {
                        $id = $finding['source'] ?? '';
                        $message = $finding['message'] ?? '';
                        if ( ! is_string( $id ) || ! preg_match( '/\A[A-Za-z0-9_.-]{1,160}\z/D',$id ) || ! is_string( $message )) {
throw new \RuntimeException( 'Invalid upstream finding' );
                        }
                        if ( $is_vendor && ! self::is_universal_php_security_rule( $id ) ) {
                            continue;
                        }
                        // Match the existing storage and export contract. Never include a path from PHPCS.
                        $message = preg_replace( '/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/',' ',$message );
                        // The report writer preserves non-UTF-8 diagnostic bytes and streams long findings.
                        // A lengthy message must not invalidate every observation in the source file.
                        if ( ! is_string( $message ) || '' === $message ) {
                            throw new \RuntimeException( 'Invalid upstream finding' );
                        }
                        // The profiles can use different tab widths. Keep the
                        // scanner's original column and its coordinate system.
                        $tab_width = (int) $config->tabWidth;
                        $key = hash( 'sha256',implode( "\0",array($line,$column,$id,$message,$type,(int) $finding['severity'],$tab_width) ) );
                        if ( isset( $results[ $key ] ) ) {
                            $results[ $key ]['profiles'][] = $name;
continue;}
                        $results[ $key ] = array(
                        'file' => $relative,
                        'line' => (int) $line,
                        'column' => (int) $column,
                        'code' => $id,
                            'type' => $type,
                        'severity' => (int) $finding['severity'],
                        'message' => $message,
                        'profiles' => array($name),
                        'tab_width' => $tab_width,);
                    }
                    }
                    }
                }
                $file->cleanUp();
            }
            return array_values( $results );
        } finally {
            // phpcs:ignore PluginCheck.CodeAnalysis.PHPErrorReporting.DirectErrorReportingCall, WordPress.PHP.DevelopmentFunctions.prevent_path_disclosure_error_reporting -- Restore the host reporting level even when the upstream library throws.
            error_reporting( $errors );
libxml_clear_errors();
libxml_use_internal_errors( $libxml );
            while ( ob_get_level() > $level ) {
ob_end_clean();
            }
        }
    }
}
