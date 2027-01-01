<?php
/** Local ACR-07 regression checks for direct global operations. */
use UIBMS\WPInternals\Inspector\Source_Context;
if ( 'cli' !== PHP_SAPI || defined( 'ABSPATH' ) ) {
	exit( 1 );
}
define( 'ABSPATH', __DIR__ . '/' );
require dirname( __DIR__, 2 ) . '/site-internals/src/Inspector/class-source-context.php';

function acr_check_operation( $text, $name, $rule, $expected ) {
	$source = "<?php function example( \$item ) {\n// phpcs:ignore $rule -- fixture\n$text\n}";
	$context = new Source_Context( $source );
	$row = array( 'line' => 3, 'column' => strpos( $text, $name ) + 1, 'code' => $rule );
	if ( $expected !== $context->proof( $row ) ) {
		throw new RuntimeException( $text );
	}
}
$mask = 'WordPress.PHP.DevelopmentFunctions.prevent_path_disclosure_error_reporting';
acr_check_operation( '$old = \error_reporting();', 'error_reporting', $mask, 'error_mask_snapshot' );
foreach ( array( '$old = \error_reporting(0);', 'echo \error_reporting();', '$old = $a->error_reporting();', '$old = error_reporting();' ) as $text ) {
	acr_check_operation( $text, 'error_reporting', $mask, null );
}
$display = 'WordPress.PHP.IniSet.display_errors_Disallowed';
$off = "\\ini_set('display_errors','0');";
acr_check_operation( $off, 'ini_set', $display, 'disable_error_display' );
acr_check_operation( str_replace( '0', '1', $off ), 'ini_set', $display, null );
acr_check_operation( str_replace( 'display_errors', 'log_errors', $off ), 'ini_set', $display, null );
$encoding = 'WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode';
$text = <<<'PHP'
if (\is_string($item['message'] ?? null) && 1 !== \preg_match('//u',$item['message'])) { $item['original_message_base64'] = \base64_encode($item['message']); }
PHP;
acr_check_operation( $text, 'base64_encode', $encoding, 'invalid_utf8_evidence' );
foreach ( array( '&&' => '||', '!==' => '===', 'original_message_base64' => 'payload', 'base64_encode($item' => 'base64_encode($other' ) as $from => $to ) {
	acr_check_operation( str_replace( $from, $to, $text ), 'base64_encode', $encoding, null );
}
echo "ACR-07 positive and negative checks passed\n";
