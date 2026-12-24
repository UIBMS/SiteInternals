<?php
/**
 * Finding definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Diagnostics;

if (!defined( 'ABSPATH' )) {
    exit;
}

/**
 * Finding class.
 */
final class Finding
{
    const STATUSES = array('healthy', 'information', 'optimization', 'warning', 'critical', 'restricted', 'not_verified');
    const SCOPES = array('site', 'runtime', 'database', 'component', 'page');
    const CONFIDENCE = array('high', 'limited', 'unknown');
    const MAX_EVIDENCE_BYTES = 1024;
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
    public function __construct(string $id, string $status, string $code, string $source, string $scope, string $confidence, array $evidence, ?string $at = null)
    {
        foreach (array($id, $code, $source) as $identifier) {
            if (!self::valid_identifier( $identifier )) {
                throw new \InvalidArgumentException( 'Invalid diagnostic identifier' );
            }
        }
        if (!in_array( $status, self::STATUSES, true ) || !in_array( $scope, self::SCOPES, true )
            || !in_array( $confidence, self::CONFIDENCE, true ) || count( $evidence ) > 16) {
            throw new \InvalidArgumentException( 'Invalid finding metadata' );
        }
        // Reviewed checks explicitly select numeric and boolean measurements.
        // Never accept raw strings, URLs, query text, content or nested payloads.
        foreach ($evidence as $key => $value) {
            if (!is_string( $key ) || !self::valid_identifier( $key )
                || !(is_int( $value ) || is_bool( $value ) || (is_float( $value ) && is_finite( $value )))) {
                throw new \InvalidArgumentException( 'Invalid evidence field' );
            }
        }
        $encoded = wp_json_encode( (object) $evidence, JSON_PRESERVE_ZERO_FRACTION );
        if (!is_string( $encoded ) || strlen( $encoded ) > self::MAX_EVIDENCE_BYTES) {
            throw new \InvalidArgumentException( 'Evidence limit exceeded' );
        }
        $at = $at ?? gmdate( 'Y-m-d H:i:s' );
        $date = \DateTimeImmutable::createFromFormat( '!Y-m-d H:i:s', $at, new \DateTimeZone( 'UTC' ) );
        if (!$date || $date->format( 'Y-m-d H:i:s' ) !== $at) {
            throw new \InvalidArgumentException( 'Invalid UTC measurement time' );
        }
        $this->data = array(
            'check_id' => $id, 'status' => $status, 'code' => $code, 'source' => $source,
            'scope' => $scope, 'confidence' => $confidence, 'evidence' => $encoded,
            'measured_at' => $at,
        );
    }

    /**
     * Valid identifier.
     *
     * @param string $value Value.
     * @return bool
     */
    public static function valid_identifier(string $value): bool
    {
        return preg_match( '/\A[a-z][a-z0-9_.-]{0,63}\z/D', $value ) === 1;
    }

    /**
     * Data.
     *
     * @return array
     */
    public function data(): array
    {
        return $this->data;
    }

    /**
     * From row.
     *
     * @param array $row Row.
     * @throws \InvalidArgumentException On failure.
     * @return self
     */
    public static function from_row(array $row): self
    {
        foreach (array('check_id', 'status', 'code', 'source', 'scope', 'confidence', 'evidence', 'measured_at') as $key) {
            if (!isset( $row[$key] ) || !is_string( $row[$key] )) {
                throw new \InvalidArgumentException( 'Invalid stored finding' );
            }
        }
        if (strlen( $row['evidence'] ) > self::MAX_EVIDENCE_BYTES) {
            throw new \InvalidArgumentException( 'Stored evidence limit exceeded' );
        }
        $evidence = json_decode( $row['evidence'], true, 3 );
        if (!is_array( $evidence ) || json_last_error() !== JSON_ERROR_NONE) {
            throw new \InvalidArgumentException( 'Invalid stored evidence' );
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
