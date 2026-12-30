<?php
/**
 * Local documentation route and unique stable topic identifiers.
 *
 * @package SiteInternals
 */
if ( 'cli' !== PHP_SAPI || defined( 'ABSPATH' ) ) {
	exit( 1 );
}
define( 'ABSPATH', __DIR__ . '/' );
function __( $text, $domain ) {
	return $text;
}
$src = dirname( __DIR__, 2 ) . '/site-internals/src/';
require_once $src . 'Admin/class-screenroutes.php';
require_once $src . 'Admin/class-documentationview.php';
require_once $src . 'Modules/class-registry.php';

use UIBMS\WPInternals\Admin\DocumentationView;
use UIBMS\WPInternals\Admin\ScreenRoutes;
use UIBMS\WPInternals\Modules\Registry;

$ids = array();
foreach ( DocumentationView::sections() as $section ) {
	foreach ( $section[1] as $id => $topic ) {
		if ( isset( $ids[ $id ] ) || ! preg_match( '/\A[a-z0-9-]+\z/D', $id ) || empty( $topic[0] ) || empty( $topic[1] ) ) {
			throw new RuntimeException( 'Invalid topic: ' . $id );
		}
		$ids[ $id ] = true;
	}
}
if ( count( $ids ) < 96 || ! in_array( 'documentation', ScreenRoutes::FRAGMENT_VIEWS, true ) || ScreenRoutes::needs_diagnostics( 'documentation', '' ) || array( 'shell' ) !== Registry::owners( 'view', 'documentation' ) ) {
	throw new RuntimeException( 'Documentation coverage or route is incomplete.' );
}
echo "Documentation route and topic IDs verified.\n";
