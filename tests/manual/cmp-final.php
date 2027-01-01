<?php
/**
 * Local cache ownership and file identity fixtures. No WordPress bootstrap.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Inspector {
	// Model two different private files at the same path on successive checks.
	function lstat( $path ) {
		$stat = \lstat( $path );
		if ( $path === ( $GLOBALS['cmp_replace'] ?? null ) && is_array( $stat ) ) {
			// Only the first snapshot differs. Subsequent lstat and fstat agree.
			unset( $GLOBALS['cmp_replace'] );
			$stat['ino'] ^= 1;
		}
		return $stat;
	}
}

namespace {
	use UIBMS\WPInternals\Diagnostics\CoreFunctionCheck;
	use UIBMS\WPInternals\Inspector\InspectionScratch;
	use UIBMS\WPInternals\Inspector\QualityRules;

	if ( 'cli' !== PHP_SAPI || defined( 'ABSPATH' ) ) {
		exit( 1 );
	}
	define( 'ABSPATH', __DIR__ . '/' );
	define( 'MINUTE_IN_SECONDS', 60 );
	$src = dirname( __DIR__, 2 ) . '/site-internals/src/';
	require $src . 'Diagnostics/class-corefunctioncheck.php';
	require $src . 'Inspector/class-inspectionscratch.php';
	require $src . 'Inspector/class-qualityrules.php';

	function cmp_final_check( $ok, $label ) {
		if ( ! $ok ) {
			throw new LogicException( $label );
		}
	}
	function wp_json_encode( $value, $flags = 0 ) {
		return json_encode( $value, $flags );
	}
	function wp_using_ext_object_cache() {
		return true;
	}
	function wp_cache_add( $key, $value, $group, $ttl ) {
		global $scenario, $events, $entry;
		$events[] = array( 'add', $key, $group, $ttl );
		if ( 'collision' === $scenario ) {
			return false;
		}
		$entry = $value;
		if ( 'uncertain' === $scenario ) {
			throw new RuntimeException( 'lost reply' );
		}
		return true;
	}
	function wp_cache_get( $key, $group, $force, &$found ) {
		global $scenario, $events, $entry;
		$events[] = array( 'read', $key, $group );
		$found    = isset( $entry );
		if ( 'read_failure' === $scenario && $found ) {
			throw new RuntimeException( 'read failure' );
		}
		return 'mismatch' === $scenario && $found ? 'different' : $entry;
	}
	function wp_cache_delete( $key, $group ) {
		global $scenario, $events, $entry;
		$events[] = array( 'delete', $key, $group );
		if ( 'delete_failure' === $scenario ) {
			return false;
		}
		$entry = null;
		return true;
	}

	$cases = array(
		'success'        => 'function_test_observed',
		'collision'      => 'function_test_cache_unverified',
		'uncertain'      => 'function_test_cache_unverified',
		'read_failure'   => 'function_test_cache_unverified',
		'delete_failure' => 'function_test_cleanup_unverified',
		'mismatch'       => 'function_test_mismatch',
	);
	$keys  = array();
	foreach ( $cases as $scenario => $expected ) {
		$events = array();
		$entry  = 'existing';
		$check  = new CoreFunctionCheck( CoreFunctionCheck::CACHE );
		$result = $check->run()->data();
		cmp_final_check( $result['code'] === $expected, $scenario );
		$key = $events[0][1];
		cmp_final_check( preg_match( '/^probe_[0-9a-f]{32}$/D', $key ) && ! isset( $keys[ $key ] ), 'unique key' );
		$keys[ $key ] = true;
		cmp_final_check( 300 === $events[0][3], 'five-minute safety expiry' );
		foreach ( $events as $event ) {
			cmp_final_check( $key === $event[1] && 'uibms_wpi_function_probe' === $event[2], 'key ownership' );
		}
		$owned = ! in_array( $scenario, array( 'collision', 'uncertain' ), true );
		$order = $owned ? array( 'add', 'read', 'delete', 'read' ) : array( 'add' );
		cmp_final_check( $order === array_column( $events, 0 ), 'cleanup sequence' );
		cmp_final_check( 'collision' !== $scenario || 'existing' === $entry, 'existing key preserved' );
	}

	$facts = array();
	$short = QualityRules::inspect( '<?php wp_cache_add( "k", 1, "g", 299 );', 'probe.php', $facts );
	cmp_final_check( 'UIBMS.Performance.CacheExpiry' === $short[0]['code'], 'expiry rule active' );
	$long = QualityRules::inspect( '<?php wp_cache_add( "k", 1, "g", 5 * MINUTE_IN_SECONDS );', 'probe.php', $facts );
	cmp_final_check( ! $long && 0 === $facts['unknown'], 'expiry parsed' );

	$path = tempnam( sys_get_temp_dir(), 'si-cmp-' );
	cmp_final_check( false !== $path, 'temporary file' );
	try {
		$handle = InspectionScratch::open( $path, false );
		fclose( $handle );
		$GLOBALS['cmp_replace'] = $path;
		try {
			$handle = InspectionScratch::open( $path, false );
			fclose( $handle );
			throw new LogicException( 'Changed identity accepted' );
		} catch ( RuntimeException $error ) {
			cmp_final_check( 'Private file changed' === $error->getMessage(), 'identity rejection' );
		}
	} finally {
		unlink( $path );
	}
	echo "Cache ownership, expiry threshold and file identity checks passed\n";
}
