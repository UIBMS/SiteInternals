<?php
/** Local checks for independent evidence, malformed requests and path substitutions. */
use UIBMS\WPInternals\Inspector\Source_Context;
use UIBMS\WPInternals\Support\RequestInput;
use UIBMS\WPInternals\Diagnostics\LocalStreams;
if ( 'cli' !== PHP_SAPI || defined( 'ABSPATH' ) ) {
	exit( 1 );
}
define( 'ABSPATH', __DIR__ . '/' );
$src = dirname( __DIR__, 2 ) . '/site-internals/src/';
require $src . 'Inspector/class-source-context.php';
require $src . 'Support/class-requestinput.php';
require $src . 'Diagnostics/class-localstreams.php';

function acr18_require( $ok, $label ) {
	if ( ! $ok ) {
		throw new LogicException( $label );
	}
}

function acr18_check( $text, $needle, $rule, $expected ) {
	$code   = "<?php\n// phpcs:ignore $rule -- Untrusted note.\n" . $text;
	$offset = strrpos( $code, $needle );
	acr18_require( false !== $offset, 'Broken fixture ' . $needle );
	$before = substr( $code, 0, $offset );
	$row    = array(
		'line'   => 1 + substr_count( $before, "\n" ),
		'column' => $offset - strrpos( $before, "\n" ),
		'code'   => $rule,
	);
	$tokens = new Source_Context( $code );
	acr18_require( $tokens->proof( $row ) === $expected, $text );
	$row['column'] += 2;
	acr18_require( null === $tokens->proof( $row ), 'Adjacent column accepted' );
}

function acr18_variants( $code, $needle, $rule, $basis, $variants ) {
	acr18_check( $code, $needle, $rule, $basis );
	foreach ( $variants as $original => $replacement ) {
		$mutated = str_replace( $original, $replacement, $code );
		acr18_require( $code !== $mutated, 'Missing mutation ' . $original );
		acr18_check( $mutated, $needle, $rule, null );
	}
}

$factory = <<<'CODE'
final class Reporter extends \wpdb {
	private static function build() {
		$link = \mysqli_init();
		if ( ! $link ) { return false; }
		$ok = false;
		try {
			$ok = $link->options( \MYSQLI_OPT_CONNECT_TIMEOUT, 1 ) && $link->options( \MYSQLI_OPT_READ_TIMEOUT, 1 );
			return $ok ? $link : false;
		} finally {
			if ( ! $ok ) { $link->close(); }
		}
	}
}
CODE;
acr18_variants( $factory, 'mysqli_init', 'WordPress.DB.RestrictedFunctions.mysql_mysqli_init', 'wpdb_handle_factory', array(
	'extends \wpdb' => 'extends Other',
	'private' => 'public',
	'\mysqli_init' => 'mysqli_init',
	'$ok' => '$link',
	'&&' => '||',
	'1 )' => '0 )',
	'MYSQLI_OPT_READ_TIMEOUT' => 'MYSQLI_OPT_CONNECT_TIMEOUT',
	'$link->close();' => '',
	'return $ok' => '$link->real_connect(); return $ok',
) );

$route = <<<'CODE'
final class Controller {
	public static function dispatch( $uri, $route ) {
		if ( $uri === $route || \rtrim( $route, '/' ) === $uri ) {
			\nocache_headers();
			if ( \is_ssl() ) {
				if ( ( $GLOBALS['pagenow'] ?? '' ) === 'wp-login.php' ) { return; }
				$GLOBALS['pagenow'] = 'wp-login.php';
				global $error, $interim_login, $action, $user_login;
				require \ABSPATH . 'wp-login.php';
				exit;
			}
		}
	}
}
CODE;
acr18_variants( $route, '$GLOBALS', 'WordPress.WP.GlobalVariablesOverride.Prohibited', 'terminal_core_login', array(
	'=== $route' => '== $route',
	'$route' => '$uri',
	'\is_ssl()' => 'true',
	'wp-login.php' => 'other.php',
	'require \ABSPATH' => 'require $path',
	'exit;' => '',
	'global $error' => 'other(); global $error',
) );

$adapter = <<<'CODE'
final class Example {
	private static function settings(): \Other\Options {
		$type = new \ReflectionClass( \Other\Options::class );
		$field = $type->getProperty( 'showNotice' );
		if ( ! $field->isPublic() || $field->isStatic() ) {
			throw new \RuntimeException( 'Wrong contract' );
		}
		$options = $type->newInstanceWithoutConstructor();
		$options->showNotice = false;
		return $options;
	}
}
CODE;
acr18_variants( $adapter, 'showNotice', 'WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase', 'declared_public_field', array(
	"'showNotice'" => "'otherField'",
	'isPublic' => 'isPrivate',
	'||' => '&&',
	'throw new' => 'new',
	'Options::class' => 'Settings::class',
	'$field' => '$options',
	'$options->showNotice' => '$other->showNotice',
) );

acr18_check( 'function read_post() { return $_POST; }', '$_POST', 'WordPress.Security.NonceVerification.Missing', null );
acr18_check( 'function read_query() { return $_GET; }', '$_GET', 'WordPress.Security.NonceVerification.Recommended', null );
acr18_check( 'function remove( $file ) { \unlink( $file ); }', 'unlink', 'WordPress.WP.AlternativeFunctions.unlink_unlink', null );
$_GET  = array( 'page' => 'wp-internals', 'wpi_view' => 'runtime' );
$_POST = 'malformed';
acr18_require( ! RequestInput::sample_route( 'runtime' ) && false === RequestInput::post( 'action', 'save' ), 'Malformed POST accepted' );
$_POST = array();
$_GET['wpi_view'] = 'other';
acr18_require( ! RequestInput::sample_route( 'other' ), 'Unexpected sample route' );

$root = realpath( sys_get_temp_dir() ) . '/acr18-' . bin2hex( random_bytes( 10 ) );
$file = $root . '/state';
$copy = $root . '/staged';
$link = $root . '/alias';
acr18_require( mkdir( $root, 0700 ), 'Temporary directory unavailable' );
try {
	file_put_contents( $file, 'old' );
	file_put_contents( $copy, 'new' );
	acr18_require( ! LocalStreams::replace( $file, $file ), 'Same-path rename' );
	if ( '/' === DIRECTORY_SEPARATOR && function_exists( 'link' ) ) {
		acr18_require( link( $file, $link ), 'Hard link unavailable' );
		acr18_require( ! LocalStreams::open( $file, 'r+b' ) && ! LocalStreams::permissions( $file, 0644 ), 'Hard-linked write' );
		acr18_require( ! LocalStreams::replace( $copy, $file ) && ! LocalStreams::remove( $link ), 'Hard-linked mutation' );
		unlink( $link );
	}
	if ( '/' === DIRECTORY_SEPARATOR && function_exists( 'symlink' ) ) {
		acr18_require( symlink( $root, $link ), 'Directory link unavailable' );
		$other = $link . '/state';
		acr18_require( ! LocalStreams::create_directory( $link . '/child', 0700 ), 'Link traversal' );
		acr18_require( ! LocalStreams::permissions( $link . '/', 0755 ), 'Directory link chmod' );
		acr18_require( ! LocalStreams::open( $other, 'r+b' ) && ! LocalStreams::remove( $other ), 'Indirect mutation' );
		acr18_require( ! LocalStreams::replace( $link . '/staged', $other ), 'Indirect replacement' );
	}
	acr18_require( 'old' === file_get_contents( $file ) && 'new' === file_get_contents( $copy ), 'Unexpected write' );
} finally {
	foreach ( array( $link, $file, $copy ) as $path ) {
		if ( is_link( $path ) || is_file( $path ) ) {
			unlink( $path );
		}
	}
	if ( is_dir( $root . '/child' ) ) {
		rmdir( $root . '/child' );
	}
	rmdir( $root );
}
echo "ACR-18 evidence, request and local path checks passed\n";
