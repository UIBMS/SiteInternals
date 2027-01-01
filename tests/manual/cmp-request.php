<?php
/**
 * Local request boundary fixtures for CMP-01.
 *
 * @package SiteInternals
 */

use UIBMS\WPInternals\Inspector\InspectionScratch;
use UIBMS\WPInternals\Support\RequestInput;

if ( 'cli' !== PHP_SAPI || defined( 'ABSPATH' ) ) {
	exit( 1 );
}
define( 'ABSPATH', __DIR__ . '/' );
require dirname( __DIR__, 2 ) . '/site-internals/src/Support/class-requestinput.php';
require dirname( __DIR__, 2 ) . '/site-internals/src/Inspector/class-inspectionscratch.php';

function wp_unslash( $input ) {
	return stripslashes( $input );
}
function sanitize_text_field( $input ) {
	return trim( strip_tags( $input ) );
}
function esc_html__( $text, $domain ) {
	return $text;
}
function wp_die( $message ) {
	throw new RuntimeException( 'denied' );
}
function check_admin_referer( $action, $field ) {
	return 'save' === $action && 'nonce' === $field && 'ok' === $_REQUEST[ $field ];
}
function cmp_expect( $condition ) {
	if ( ! $condition ) {
		throw new LogicException( 'Request contract failed' );
	}
}

$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST                     = array( 'nonce' => 'ok' );
$_REQUEST                  = $_POST;
cmp_expect( RequestInput::check_post_nonce( 'save', 'nonce' ) );
cmp_expect( ! RequestInput::check_post_nonce( 'delete', 'nonce' ) );
// A valid token from another request source cannot authorize a different
// POST body. Reject malformed merged fields before WordPress processes them.
foreach ( array( 'other', null, array( 'ok' ), str_repeat( 'x', 4097 ) ) as $merged ) {
	$_REQUEST['nonce'] = $merged;
	try {
		RequestInput::check_post_nonce( 'save', 'nonce' );
		throw new LogicException( 'Accepted mismatched request token' );
	} catch ( RuntimeException $error ) {
		cmp_expect( 'denied' === $error->getMessage() );
	}
}
$_REQUEST                  = $_POST;
$_SERVER['REQUEST_METHOD'] = 'GET';
try {
	RequestInput::check_post_nonce( 'save', 'nonce' );
	throw new LogicException( 'Accepted GET with a copied POST token' );
} catch ( RuntimeException $error ) {
	cmp_expect( 'denied' === $error->getMessage() );
}
$_SERVER['REQUEST_METHOD'] = 'POST';
foreach ( array( null, array( 'ok' ), 'other', '<b>ok</b>', str_repeat( 'x', 4097 ) ) as $bad ) {
	$_POST['nonce'] = $bad;
	$_GET['probe']  = $bad;
	try {
		RequestInput::check_post_nonce( 'save', 'nonce' );
		throw new LogicException( 'Accepted invalid or conflicting nonce' );
	} catch ( RuntimeException $error ) {
		cmp_expect( 'denied' === $error->getMessage() );
	}
}
cmp_expect( ! RequestInput::has_query_flag( 'probe' ) );
$_GET['probe'] = 'ok';
cmp_expect( RequestInput::has_query_flag( 'probe' ) );
$_GET['probe'] = array( 'ok' );
cmp_expect( ! RequestInput::has_query_flag( 'probe' ) );
foreach ( array( '/var/www/a b', 'C:\\www\\site' ) as $path ) {
	cmp_expect( $path === InspectionScratch::document_root( array( 'DOCUMENT_ROOT' => addslashes( $path ) ) ) );
}
foreach ( array( array(), "path\0name", 'php://memory' ) as $bad ) {
	try {
		InspectionScratch::document_root( array( 'DOCUMENT_ROOT' => $bad ) );
		throw new LogicException( 'Invalid storage exclusion' );
	} catch ( RuntimeException $error ) {
		cmp_expect( 'Invalid document root' === $error->getMessage() );
	}
}
// Distinguish missing fields from malformed values and preserve valid WordPress slashing.
cmp_expect( 'fallback' === RequestInput::scalar( array(), 'k', 'fallback' ) );
foreach ( array( null, array(), 0, "a\0b", 'a\\0b', str_repeat( 'q', 4097 ) ) as $bad ) {
	cmp_expect( false === RequestInput::scalar( array( 'k' => $bad ), 'k', 'fallback' ) );
}
$_POST = array( 'ids' => null );
cmp_expect( false === RequestInput::post_list( 'ids', 10 ) );
$_POST = array( 'ids' => array( 'p' => addslashes( "O'Reilly" ) ) );
cmp_expect( array( 'p' => "O'Reilly" ) === RequestInput::post_list( 'ids', 1 ) );
foreach ( array( array( 'o\\k', 'ok' ), array( 'ok', 'o\\k' ), array( 'o\\k', 'o\\k' ) ) as $tokens ) {
	$_POST['nonce']    = $tokens[0];
	$_REQUEST['nonce'] = $tokens[1];
	try {
		RequestInput::check_post_nonce( 'save', 'nonce' );
		throw new LogicException( 'Ambiguous token reached the verifier' );
	} catch ( RuntimeException $error ) {
		cmp_expect( 'denied' === $error->getMessage() );
	}
}
foreach ( array( 'database', 'runtime' ) as $view ) {
	$_GET  = array( 'page' => 'wp-internals', 'wpi_view' => $view );
	$_POST = array();
	cmp_expect( RequestInput::sample_route( $view ) );
	$_GET['extra'] = '';
	cmp_expect( ! RequestInput::sample_route( $view ) );
	unset( $_GET['extra'] );
	$_POST['extra'] = '0';
	cmp_expect( ! RequestInput::sample_route( $view ) );
	$_POST = array();
	$_GET['wpi_view'] = array( $view );
	cmp_expect( ! RequestInput::sample_route( $view ) );
}
$_POST = array( 'nonce' => 'ok' );
$_REQUEST = 'malformed';
try {
	RequestInput::check_post_nonce( 'save', 'nonce' );
	throw new LogicException( 'Malformed request accepted' );
} catch ( RuntimeException $error ) {
	cmp_expect( 'denied' === $error->getMessage() );
}
echo "CMP request fixtures passed\n";
