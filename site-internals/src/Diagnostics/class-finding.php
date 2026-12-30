<?php
/**
 * Finding definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Diagnostics;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Finding class.
 */
final class Finding {

	const STATUSES           = array( 'healthy', 'information', 'optimization', 'warning', 'critical', 'restricted', 'not_verified' );
	const SCOPES             = array( 'site', 'runtime', 'database', 'component', 'page' );
	const CONFIDENCE         = array( 'high', 'limited', 'unknown' );
	const MAX_EVIDENCE_BYTES = 1024;

	// Permanent storage IDs, independent of check order and the history registry.
	// Freeze this mapping. New fields can always use their literal identifiers.
	private const FIELDS_V1 = array(
		0  => 'round_trip_ms',
		1  => 'successful',
		2  => 'sampled_rows',
		3  => 'sample_limit',
		4  => 'limit_reached',
		5  => 'payload_bytes',
		6  => 'largest_option_bytes',
		7  => 'autoload_rows',
		8  => 'autoload_selection_mask',
		9  => 'autoload_bytes',
		10 => 'largest_autoload_bytes',
		11 => 'timeout_markers',
		12 => 'expired_markers',
		13 => 'external_object_cache',
		14 => 'revisions',
		15 => 'expected_tables',
		16 => 'visible_tables',
		17 => 'tables_with_size',
		18 => 'not_visible_tables',
		19 => 'estimated_data_index_bytes',
		20 => 'non_innodb_tables',
		21 => 'unknown_engines',
		22 => 'collation_variants',
		23 => 'non_utf8mb4_tables',
		24 => 'unknown_collations',
		25 => 'major',
		26 => 'minor',
		27 => 'patch',
		28 => 'mariadb_reported',
		29 => 'wp_major',
		30 => 'wp_minor',
		31 => 'wp_patch',
		32 => 'stable_release',
		33 => 'fresh_update_metadata',
		34 => 'metadata_age_seconds',
		35 => 'environment_code',
		36 => 'wp_debug',
		37 => 'debug_display',
		38 => 'debug_log',
		39 => 'script_debug',
		40 => 'development_mode',
		41 => 'wp_cache_enabled',
		42 => 'http_block_external',
		43 => 'revisions_enabled',
		44 => 'autosave_seconds',
		45 => 'trash_days',
		46 => 'wp_limit_bytes',
		47 => 'wp_admin_limit_bytes',
		48 => 'php_version_id',
		49 => 'php_memory_bytes',
		50 => 'wp_memory_bytes',
		51 => 'wp_max_memory_bytes',
		52 => 'upload_bytes',
		53 => 'post_bytes',
		54 => 'execution_seconds',
		55 => 'input_variables',
		56 => 'reference_date',
		57 => 'security_end',
		58 => 'community_end',
		59 => 'curl',
		60 => 'dom',
		61 => 'exif',
		62 => 'fileinfo',
		63 => 'gd',
		64 => 'imagick',
		65 => 'intl',
		66 => 'json',
		67 => 'mbstring',
		68 => 'mysqli',
		69 => 'openssl',
		70 => 'sodium',
		71 => 'xml',
		72 => 'zip',
	);

	/**
	 * Data.
	 *
	 * @var mixed
	 */
	private $data;

	/**
	 * Initialize the instance.
	 *
	 * @param string      $id Id.
	 * @param string      $status Status.
	 * @param string      $code Code.
	 * @param string      $source Source.
	 * @param string      $scope Scope.
	 * @param string      $confidence Confidence.
	 * @param array       $evidence Evidence.
	 * @param string|null $at At.
	 * @throws \InvalidArgumentException On failure.
	 */
	public function __construct( string $id, string $status, string $code, string $source, string $scope, string $confidence, array $evidence, ?string $at = null ) {
		foreach ( array( $id, $code, $source ) as $identifier ) {
			if ( ! self::valid_identifier( $identifier ) ) {
				throw new \InvalidArgumentException( 'Invalid diagnostic identifier' );
			}
		}
		if ( ! in_array( $status, self::STATUSES, true ) || ! in_array( $scope, self::SCOPES, true )
			|| ! in_array( $confidence, self::CONFIDENCE, true ) || count( $evidence ) > 16 ) {
			throw new \InvalidArgumentException( 'Invalid finding metadata' );
		}
		// Reviewed checks explicitly select numeric and boolean measurements.
		// Never accept raw strings, URLs, query text, content or nested payloads.
		foreach ( $evidence as $key => $value ) {
			if ( ! is_string( $key ) || ! self::valid_identifier( $key )
				|| ! ( is_int( $value ) || is_bool( $value ) || ( is_float( $value ) && is_finite( $value ) ) ) ) {
				throw new \InvalidArgumentException( 'Invalid evidence field' );
			}
		}
		$encoded = wp_json_encode( (object) $evidence, JSON_PRESERVE_ZERO_FRACTION );
		if ( ! is_string( $encoded ) || strlen( $encoded ) > self::MAX_EVIDENCE_BYTES ) {
			throw new \InvalidArgumentException( 'Evidence limit exceeded' );
		}
		$at   = $at ?? gmdate( 'Y-m-d H:i:s' );
		$date = \DateTimeImmutable::createFromFormat( '!Y-m-d H:i:s', $at, new \DateTimeZone( 'UTC' ) );
		if ( ! $date || $date->format( 'Y-m-d H:i:s' ) !== $at ) {
			throw new \InvalidArgumentException( 'Invalid UTC measurement time' );
		}
		$this->data = array(
			'check_id'    => $id,
			'status'      => $status,
			'code'        => $code,
			'source'      => $source,
			'scope'       => $scope,
			'confidence'  => $confidence,
			'evidence'    => $encoded,
			'measured_at' => $at,
		);
	}

	/**
	 * Valid identifier.
	 *
	 * @param string $value Value.
	 * @return bool
	 */
	public static function valid_identifier( string $value ): bool {
		return preg_match( '/\A[a-z][a-z0-9_.-]{0,63}\z/D', $value ) === 1;
	}

	/**
	 * Data.
	 *
	 * @return array
	 */
	public function data(): array {
		return $this->data;
	}

	/**
	 * Encode ordered key/value pairs only when smaller than the public JSON.
	 * Each observation stands alone, even after pruning earlier runs.
	 *
	 * @return array
	 */
	public function storage_data(): array {
		static $ids = null;
		$ids        = $ids ?? array_flip( self::FIELDS_V1 );
		$row        = $this->data;
		$fields     = json_decode( $row['evidence'], true, 3 );
		$packed     = array( 'si1' );
		foreach ( $fields as $name => $value ) {
			$packed[] = $ids[ $name ] ?? $name;
			$packed[] = $value;
		}
		$json = wp_json_encode( $packed, JSON_PRESERVE_ZERO_FRACTION );
		if ( is_string( $json ) && strlen( $json ) < strlen( $row['evidence'] )
			&& wp_json_encode( (object) $fields, JSON_PRESERVE_ZERO_FRACTION ) === $row['evidence'] ) {
			$row['evidence'] = $json;
		}
		return $row;
	}

	/**
	 * Restore stored pairs before applying all normal finding validation.
	 *
	 * @param array $pairs Decoded JSON array.
	 * @throws \InvalidArgumentException For an unknown format or ambiguous field.
	 * @return array
	 */
	private static function expand( array $pairs ): array {
		$count = count( $pairs );
		if ( $count < 3 || $count > 33 || 1 !== $count % 2 || 'si1' !== $pairs[0] ) {
			throw new \InvalidArgumentException( 'Invalid evidence format' );
		}
		$fields = array();
		for ( $i = 1; $i < $count; $i += 2 ) {
			$key  = $pairs[ $i ];
			$name = is_int( $key ) ? ( self::FIELDS_V1[ $key ] ?? null ) : $key;
			if ( ! is_string( $name ) || array_key_exists( $name, $fields ) ) {
				throw new \InvalidArgumentException( 'Invalid evidence key' );
			}
			$fields[ $name ] = $pairs[ $i + 1 ];
		}
		return $fields;
	}

	/**
	 * From row.
	 *
	 * @param array $row Row.
	 * @param bool  $stored Allow compact evidence only for database reads.
	 * @throws \InvalidArgumentException On failure.
	 * @return self
	 */
	public static function from_row( array $row, bool $stored = false ): self {
		foreach ( array( 'check_id', 'status', 'code', 'source', 'scope', 'confidence', 'evidence', 'measured_at' ) as $key ) {
			if ( ! isset( $row[ $key ] ) || ! is_string( $row[ $key ] ) ) {
				throw new \InvalidArgumentException( 'Invalid stored finding' );
			}
		}
		if ( strlen( $row['evidence'] ) > self::MAX_EVIDENCE_BYTES ) {
			throw new \InvalidArgumentException( 'Stored evidence limit exceeded' );
		}
		$evidence = json_decode( $row['evidence'], true, 3 );
		if ( ! is_array( $evidence ) || json_last_error() !== JSON_ERROR_NONE ) {
			throw new \InvalidArgumentException( 'Invalid stored evidence' );
		}
		if ( $stored && '[' === $row['evidence'][0] && $evidence ) {
			$evidence = self::expand( $evidence );
		}
		return new self(
			$row['check_id'],
			$row['status'],
			$row['code'],
			$row['source'],
			$row['scope'],
			$row['confidence'],
			$evidence,
			$row['measured_at']
		);
	}
}
