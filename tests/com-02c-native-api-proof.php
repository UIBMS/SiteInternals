<?php
/** Isolated native API, filesystem and error-boundary regressions. */
namespace UIBMS\WPInternals\Inspector {
	function ftell( $handle ) {
		return $GLOBALS['com02c_bad_position'] ? false : \ftell( $handle );
	}
}
namespace UIBMS\WPInternals\Security {
	function fstat( $handle ) {
		return $GLOBALS['com02c_bad_stat'] ? false : \fstat( $handle );
	}
}
namespace {
	define( 'ABSPATH', __DIR__ . '/' );
	define( 'DB_NAME', 'disposable-fixture' );
	define( 'WP_CONTENT_DIR', __DIR__ . '/nonexistent' );
	require dirname( __DIR__ ) . '/site-internals/src/Security/class-serverrules.php';
	require dirname( __DIR__ ) . '/site-internals/src/Inspector/class-inspectionfindingfiles.php';
	require dirname( __DIR__ ) . '/site-internals/src/Diagnostics/class-corefunctioncheck.php';

	use UIBMS\WPInternals\Security\Policy;
	use UIBMS\WPInternals\Security\ServerRules;
	use UIBMS\WPInternals\Inspector\InspectionFindingFiles;
	use UIBMS\WPInternals\Inspector\InspectionReportFailure;
	use UIBMS\WPInternals\Inspector\InspectionScratch;
	use UIBMS\WPInternals\Diagnostics\CoreFunctionCheck;

	function check_native( $condition, $why ) {
		if ( ! $condition ) {
			throw new \RuntimeException( $why );
		}
	}
	function is_multisite() { return false; }
	function wp_json_encode( $value, $flags = 0 ) { return json_encode( $value, $flags ); }
	function wp_getimagesize( $file ) {
		++$GLOBALS['com02c_media_calls'];
		return getimagesize( $file );
	}
	function wp_get_image_editor( $file ) { throw new \RuntimeException( 'Unavailable editor must not be loaded' ); }
	function wp_image_editor_supports( $args ) { return false; }
	function is_wp_error( $value ) { return false; }
	function get_option( $key, $default = false ) {
		++$GLOBALS['com02c_option_reads'];
		return $default;
	}
	function maybe_unserialize( $raw ) { return unserialize( $raw ); }

	final class Com02cWakeup {
		public function __wakeup() { ++$GLOBALS['com02c_wakeups']; }
	}
	final class Com02cDb {
		public $options = 'fixture_options';
		public $prefix = 'fixture_';
		public $last_error = '';
		public $raw = null;
		public $suppressed = false;
		public $fail_release = false;
		public function prepare( $sql, ...$args ) { return $sql; }
		public function get_var( $sql ) {
			if ( false !== strpos( $sql, 'GET_LOCK' ) ) { return '1'; }
			if ( false !== strpos( $sql, 'RELEASE_LOCK' ) ) {
				if ( $this->fail_release ) { throw new \RuntimeException( 'fixture release failure' ); }
				return '1';
			}
			return $this->raw;
		}
		public function suppress_errors( $new ) {
			$old = $this->suppressed;
			$this->suppressed = $new;
			return $old;
		}
	}
	$GLOBALS['com02c_wakeups'] = 0;
	$GLOBALS['com02c_option_reads'] = 0;
	$GLOBALS['com02c_media_calls'] = 0;
	$GLOBALS['com02c_bad_position'] = false;
	$GLOBALS['com02c_bad_stat'] = false;
	$wpdb = new Com02cDb();
	$state = Policy::blank();
	$state['rules']['rate'] = '1';
	$wpdb->raw = serialize( $state );
	check_native( Policy::fresh( Policy::OPTION ) === $state, 'Existing option roundtrip' );
	check_native( Policy::fresh( 'unrelated_option' ) === null, 'Allowlist' );
	$recursive = array();
	$recursive['cycle'] = &$recursive;
	foreach ( array( serialize( new Com02cWakeup() ), serialize( array( 'nested' => new Com02cWakeup() ) ), 'a:1:{', serialize( $state ) . 'trailing', serialize( $recursive ) ) as $raw ) {
		$wpdb->raw = $raw;
		check_native( null === Policy::fresh( Policy::OPTION ), 'Reject invalid/nonprimitive option' );
		check_native( Policy::blank() === Policy::confirmed(), 'Malformed raw option must not be hydrated through fallback' );
	}
	check_native( 0 === $GLOBALS['com02c_wakeups'] && 0 === $GLOBALS['com02c_option_reads'], 'No object hydration or invalid-data fallback' );
	$wpdb->raw = null;
	check_native( array() === Policy::fresh( Policy::OPTION ), 'Absent option remains empty' );
	$wpdb->last_error = 'fixture error';
	check_native( null === Policy::fresh( Policy::OPTION ), 'Database failure is not absence' );
	Policy::confirmed();
	check_native( 1 === $GLOBALS['com02c_option_reads'] && ! $wpdb->suppressed, 'Read-only DB-error fallback and error state restored' );
	$wpdb->last_error = '';
	$wpdb->fail_release = true;
	try {
		Policy::locked( 'fixture', static function () { return 'saved'; } );
		throw new \LogicException( 'Release failure unexpectedly swallowed' );
	} catch ( \RuntimeException $error ) {
		check_native( 'fixture release failure' === $error->getMessage() && ! $wpdb->suppressed, 'Error state restored after release failure' );
	}

	$media = new CoreFunctionCheck( 'function.media' );
	check_native( $media->available(), 'Native WordPress media prerequisites' );
	check_native( 'function_test_editor_unavailable' === $media->run()->data()['code'] && 1 === $GLOBALS['com02c_media_calls'], 'Native image probe invoked' );

	$root = InspectionScratch::directory( realpath( sys_get_temp_dir() ) . '/com02c-' . bin2hex( random_bytes( 8 ) ) );
	$file = $root . '/config';
	$link = $root . '/link';
	$token = bin2hex( random_bytes( 32 ) );
	$report = null;
	try {
		$read = new \ReflectionMethod( ServerRules::class, 'read' );
		$read->setAccessible( true );
		file_put_contents( $file, 'fixture' );
		check_native( 'fixture' === $read->invoke( null, $file ), 'Verified regular file read' );
		$GLOBALS['com02c_bad_stat'] = true;
		check_native( null === $read->invoke( null, $file ), 'Descriptor stat failure is not valid evidence' );
		$GLOBALS['com02c_bad_stat'] = false;
		symlink( $file, $link );
		check_native( null === $read->invoke( null, $link ), 'Reject symlink' );
		file_put_contents( $file, str_repeat( 'x', ServerRules::MAX + 1 ) );
		check_native( null === $read->invoke( null, $file ), 'Reject over-bound file' );
		file_put_contents( $file, "fixture\0binary" );
		check_native( null === $read->invoke( null, $file ), 'Reject binary config' );
		file_put_contents( $file, '' );
		check_native( '' === $read->invoke( null, $file ), 'Empty config still valid' );

		$job = array( 'errors' => 0, 'warnings' => 0, 'report_bytes' => 0 );
		$row = array( 'type' => 'warning', 'message' => 'fixture' );
		$report = new InspectionFindingFiles( $root, $token, $job );
		$report->append( array( $row ) );
		$job['warnings'] = 1;
		$job['report_bytes'] = $report->checkpoint( 0, 1 );
		$report->close();
		$report = new InspectionFindingFiles( $root, $token, $job );
		check_native( array( $row ) === $report->page( 'all', 0, 1 ), 'Legacy report page' );
		$GLOBALS['com02c_bad_position'] = true;
		try {
			$report->page( 'all', 0, 1 );
			throw new \RuntimeException( 'Failed stream position accepted' );
		} catch ( InspectionReportFailure $error ) {
			check_native( 'storage_report_io' === $error->reason(), 'Typed stream position failure' );
		}
	} finally {
		$GLOBALS['com02c_bad_position'] = false;
		if ( $report ) { $report->close(); }
		InspectionFindingFiles::cleanup( $root, '' );
		if ( is_link( $link ) ) { unlink( $link ); }
		if ( is_file( $file ) ) { unlink( $file ); }
		rmdir( $root );
	}
	echo "PASS: native media, raw option shape and no object hydration, DB error-state restoration, bounded configuration descriptor, legacy report position failure.\n";
}
