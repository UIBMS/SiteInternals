<?php
/**
 * Lifecycle definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Diagnostics;

use UIBMS\WPInternals\Support\ReferencePolicy;

require_once dirname( __DIR__ ) . '/Support/class-referencepolicy.php';

if ( ! defined( 'ABSPATH' ) ) {
	exit; }

/** Bundled dated upstream reference; never fetch or execute remote rules. */
final class Lifecycle {

	const REVIEWED              = '2026-12-03';
	const REVIEWED_NUMBER       = 20261203;
	const VALID_DAYS            = ReferencePolicy::LIFECYCLE_DAYS;
	const WP_RECOMMENDED_PHP_ID = ReferencePolicy::PHP_BASELINE_V1;
	// Inclusive UTC support-end dates: active, security. Legacy branch dates are
	// authoritative PHP EOL dates, not a claim about a distribution's backports.
	const PHP_DATES   = array(
		'7.4' => array( 20221128, 20221128 ),
		'8.0' => array( 20231126, 20231126 ),
		'8.1' => array( 20251231, 20251231 ),
		'8.2' => array( 20241231, 20261231 ),
		'8.3' => array( 20251231, 20271231 ),
		'8.4' => array( 20261231, 20281231 ),
		'8.5' => array( 20271231, 20291231 ),
		'8.6' => array( 20281231, 20301231 ),
	);
	const MARIADB_END = array(
		'10.5'  => 20250624,
		'10.6'  => 20260706,
		'10.11' => 20280216,
		'11.4'  => 20290529,
		'11.8'  => 20280604,
		'12.3'  => 20290612,
	);

	/**
	 * Fresh.
	 *
	 * @param \DateTimeImmutable $day Day.
	 * @return bool
	 */
	public static function fresh( \DateTimeImmutable $day ): bool {
		$utc    = $day->setTimezone( new \DateTimeZone( 'UTC' ) )->format( 'Y-m-d' );
		$review = new \DateTimeImmutable( self::REVIEWED, new \DateTimeZone( 'UTC' ) );
		return $utc >= self::REVIEWED && $utc <= $review->modify( '+' . self::VALID_DAYS . ' days' )->format( 'Y-m-d' );
	}

	/**
	 * Php.
	 *
	 * @param int                $version Version.
	 * @param \DateTimeImmutable $day Day.
	 * @return array
	 */
	public static function php( int $version, \DateTimeImmutable $day ): array {
		$branch = intdiv( $version, 10000 ) . '.' . intdiv( $version % 10000, 100 );
		$data   = array(
			'php_version_id' => $version,
			'reference_date' => self::REVIEWED_NUMBER,
		);
		if ( ! self::fresh( $day ) ) {
			return array( 'not_verified', 'runtime_reference_stale', $data ); }
		if ( ! isset( self::PHP_DATES[ $branch ] ) ) {
			return array( 'not_verified', 'runtime_lifecycle_unknown', $data ); }
		list($active, $end)   = self::PHP_DATES[ $branch ];
		$today                = (int) $day->setTimezone( new \DateTimeZone( 'UTC' ) )->format( 'Ymd' );
		$data['security_end'] = $end;
		if ( $today > $end ) {
			return array( 'warning', 'runtime_php_eol', $data ); }
		$near = (int) $day->setTimezone( new \DateTimeZone( 'UTC' ) )->modify( '+90 days' )->format( 'Ymd' );
		if ( $near >= $end ) {
			return array( 'warning', 'runtime_php_near_eol', $data ); }
		return array( 'information', $today > $active ? 'runtime_php_security_only' : 'runtime_php_active', $data );
	}

	/**
	 * Database.
	 *
	 * @param array              $data Data.
	 * @param \DateTimeImmutable $day Day.
	 * @return array
	 */
	public static function database( array $data, \DateTimeImmutable $day ): array {
		$data['reference_date'] = self::REVIEWED_NUMBER;
		if ( ! self::fresh( $day ) ) {
			return array( 'not_verified', 'runtime_reference_stale', $data ); }
		$major  = $data['major'];
		$minor  = $data['minor'];
		$branch = $major . '.' . $minor;
		if ( $data['mariadb_reported'] ) {
			if ( isset( self::MARIADB_END[ $branch ] ) ) {
				$data['community_end'] = self::MARIADB_END[ $branch ];
				$today                 = (int) $day->setTimezone( new \DateTimeZone( 'UTC' ) )->format( 'Ymd' );
				return $today > $data['community_end'] ? array( 'warning', 'runtime_mariadb_eol', $data ) : array( 'information', 'runtime_mariadb_maintained', $data );
			}
			// Other release series and distribution/vendor contracts are unknown.
			return array( 'not_verified', 'runtime_database_lifecycle_unknown', $data );
		}
		// DatabaseCheck identifies only a MySQL-compatible server, not Oracle MySQL.
		// A numeric baseline comparison is not an authoritative vendor EOL verdict.
		return array( 'information', ( $major < 8 || ( 8 === $major && $minor < 4 ) ) ? 'runtime_database_below_baseline' : 'runtime_database_vendor_unknown', $data );
	}
}
