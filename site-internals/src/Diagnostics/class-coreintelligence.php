<?php
/**
 * Core intelligence definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Diagnostics;

use UIBMS\WPInternals\Support\ReferencePolicy;

require_once dirname( __DIR__ ) . '/Support/class-referencepolicy.php';

if ( ! defined( 'ABSPATH' ) ) {
	exit; }
require_once __DIR__ . '/engine.php';
require_once __DIR__ . '/class-coreintegrityscan.php';

/** One explicit request per operation. Version-specific advisory data; never exploit a site. */
final class CoreIntelligence {

	const MAX_RESPONSE      = 1048576;
	const MAX_ADVISORIES    = 1200;
	const FRESH_SECONDS     = ReferencePolicy::ADVISORY_SECONDS;
	const PROVIDERS         = array( 'wpvulnerability', 'nvd' );
	const NVD_PAGE          = 50;
	const NVD_MAX_PAGES     = 10;
	const NVD_PAGE_INTERVAL = 6;
	/**
	 * Options.
	 *
	 * @return array
	 */
	private static function options(): array {
		return array(
			'timeout'             => CoreConfig::http_timeout(),
			'redirection'         => 0,
			'sslverify'           => true,
			'limit_response_size' => self::MAX_RESPONSE,
			'user-agent'          => CoreConfig::user_agent(),
			'cookies'             => array(),
		);
	}
	/**
	 * Body.
	 *
	 * @param mixed $response Response.
	 * @return array|null
	 */
	private static function body( $response ): ?array {
		if ( is_wp_error( $response ) || (int) wp_remote_retrieve_response_code( $response ) !== 200 ) {
			return null;
		}
		$body = wp_remote_retrieve_body( $response );
		if ( ! is_string( $body ) || strlen( $body ) >= self::MAX_RESPONSE ) {
			return null;
		}
		$data = json_decode( $body, true, 16 );
		return is_array( $data ) && json_last_error() === JSON_ERROR_NONE ? $data : null;
	}
	/**
	 * Text.
	 *
	 * @param mixed $v V.
	 * @param int   $limit Limit.
	 * @return string|null
	 */
	private static function text( $v, int $limit ): ?string {
		if ( ! is_string( $v ) || strlen( $v ) > 8192 ) {
			return null;
		}
		$v = trim( wp_strip_all_tags( $v, true ) );
		$v = preg_replace( '/[\x00-\x1f\x7f]/u', ' ', $v );
		if ( ! is_string( $v ) || '' === $v ) {
			return null;
		}
		if ( strlen( $v ) > $limit ) {
			$v = substr( $v, 0, $limit );
		}
		$v = wp_check_invalid_utf8( $v, true );
		return '' !== $v ? $v : null;
	}
	/**
	 * Link.
	 *
	 * @param mixed $v V.
	 * @return string|null
	 */
	private static function link( $v ): ?string {
		if ( ! is_string( $v ) || strlen( $v ) > 512 || preg_match( '/[\x00-\x20\x7f]/', $v ) ) {
			return null;
		}
		$p = wp_parse_url( $v );
		if ( ! is_array( $p ) || ( $p['scheme'] ?? '' ) !== 'https' || empty( $p['host'] ) || isset( $p['user'] ) || isset( $p['pass'] ) || isset( $p['port'] ) ) {
			return null;
		}
		return $v;
	}
	/**
	 * Stable.
	 *
	 * @param mixed $version Version.
	 * @return bool
	 */
	private static function stable( $version ): bool {
		return is_string( $version ) && preg_match( '/\A\d{1,3}\.\d{1,3}(?:\.\d{1,3})?\z/D', $version ) === 1; }
	/**
	 * Optional provider ranges are compared locally; otherwise the version-specific endpoint scopes results.
	 *
	 * @param array  $entry Entry.
	 * @param string $version Version.
	 * @param bool   $component Component.
	 * @return array
	 */
	private static function applicability( array $entry, string $version, bool $component = false ): array {
		if ( ! array_key_exists( 'operator', $entry ) || null === $entry['operator'] ) {
			return array( $component ? null : true, null, null, null, null );
		}
		$op = $entry['operator'];
		if ( ! is_array( $op ) ) {
			return array( null, null, null, null, null );
		}
		$ok     = true;
		$bounds = 0;
		$values = array();
		foreach ( array( 'min', 'max' ) as $side ) {
			$operator = $op[ $side . '_operator' ] ?? null;
			$value    = $op[ $side . '_version' ] ?? null;
			if ( ( null === $operator || '' === $operator ) && ( null === $value || '' === $value ) ) {
				$values[] = null;
				$values[] = null;
				continue; }
			if ( ! is_string( $operator ) || ! in_array( $operator, array( 'lt', 'le', 'eq', 'ne', 'gt', 'ge' ), true ) || ! ( $component ? ComponentInventory::stable( $value ) : self::stable( $value ) ) ) {
				return array( null, null, null, null, null );
			}
			++$bounds;
			$ok       = $ok && version_compare( $version, $value, $operator );
			$values[] = $operator;
			$values[] = $value;
		}
		if ( 0 === $bounds ) {
			return array( $component ? null : true, null, null, null, null );
		}
		return array_merge( array( $ok ), $values );
	}
	/**
	 * Cvss.
	 *
	 * @param array $entry Entry.
	 * @return float|null
	 */
	private static function cvss( array $entry ): ?float {
		// Accept an explicit CVSS score only. No estimation from a vulnerability title.
		$impact = $entry['impact'] ?? array();
		if ( ! is_array( $impact ) ) {
			return null;
		}
		$cvss       = $impact['cvss'] ?? array();
		$candidates = array( $impact['cvss_score'] ?? null );
		if ( is_array( $cvss ) ) {
			foreach ( array( 'score', 'base_score', 'baseScore' ) as $key ) {
				$candidates[] = $cvss[ $key ] ?? null;
			}
			foreach ( array( 'v3', 'v3.0', 'v3.1', 'cvss3', 'cvss31', 'cvss_v3' ) as $key ) {
				if ( isset( $cvss[ $key ] ) && is_array( $cvss[ $key ] ) ) {
					foreach ( array( 'score', 'base_score', 'baseScore' ) as $field ) {
						$candidates[] = $cvss[ $key ][ $field ] ?? null;
					}
				}
			}
		}
		// Current WPVulnerability API supplies top-level version-specific CVSS blocks.
		foreach ( array( 'cvss3', 'cvss4' ) as $key ) {
			if ( isset( $impact[ $key ] ) && is_array( $impact[ $key ] ) ) {
				foreach ( array( 'score', 'base_score', 'baseScore' ) as $field ) {
					$candidates[] = $impact[ $key ][ $field ] ?? null;
				}
			}
		}
		$scores = array();
		foreach ( $candidates as $v ) {
			if ( ( is_int( $v ) || is_float( $v ) || ( is_string( $v ) && preg_match( '/\A\d{1,2}(?:\.\d{1,2})?\z/D', $v ) ) ) && is_finite( (float) $v ) && (float) $v >= 0 && (float) $v <= 10 ) {
				$scores[] = (float) $v;
			}
		}
		return $scores ? max( $scores ) : null;
	}
	/**
	 * Closed vocabulary only: never retain a provider error message or raw payload.
	 *
	 * @param array  $response Response.
	 * @param string $version Version.
	 * @return string|null
	 */
	public static function wpv_issue( array $response, string $version ): ?string {
		if ( ! self::stable( $version ) ) {
			return 'unsupported_version';
		}
		if ( ! array_key_exists( 'error', $response ) || ! in_array( $response['error'], array( 0, '0', 1, '1' ), true ) ) {
			return 'invalid_envelope';
		}
		if ( ! in_array( $response['error'], array( 0, '0' ), true ) ) {
			return 'provider_error';
		}
		if ( ! array_key_exists( 'data', $response ) || ! is_array( $response['data'] ) ) {
			return 'missing_product_data';
		}
		$data      = $response['data'];
		$confirmed = false;
		foreach ( array( 'version', 'core' ) as $field ) {
			if ( array_key_exists( $field, $data ) ) {
				if ( ! is_string( $data[ $field ] ) || ! self::stable( $data[ $field ] ) || version_compare( $data[ $field ], $version, '!=' ) ) {
					return 'version_mismatch';
				}
				$confirmed = true;
			}
		}
		if ( ! array_key_exists( 'vulnerability', $data ) ) {
			return 'missing_advisory_list';
		}
		$updated = $response['updated'] ?? null;
		if ( ! is_int( $updated ) && ! ( is_string( $updated ) && preg_match( '/\A\d{1,10}\z/D', $updated ) ) ) {
			return 'invalid_timestamp';
		}
		if ( (int) $updated <= 0 || (int) $updated > time() + 300 ) {
			return 'invalid_timestamp';
		}
		// A successful HTTP/API envelope with a matching product but no list is
		// a distinct observation. It is not a verified empty array or clean scan.
		if ( null === $data['vulnerability'] ) {
			return $confirmed ? 'null_advisory_list' : 'unconfirmed_product';
		}
		if ( ! is_array( $data['vulnerability'] ) ) {
			return 'invalid_advisory_list';
		}
		if ( count( $data['vulnerability'] ) > self::MAX_ADVISORIES ) {
			return 'record_limit';
		}
		return null;
	}
	/**
	 * Provider issue state.
	 *
	 * @param string|null $reason Reason.
	 * @return string
	 */
	public static function provider_issue_state( ?string $reason ): string {
		return 'null_advisory_list' === $reason ? 'no_advisory_list' : 'invalid_response'; }
	/**
	 * Decode provider body.
	 *
	 * @param mixed $body Body.
	 * @return array
	 */
	public static function decode_provider_body( $body ): array {
		if ( ! is_string( $body ) || '' === $body ) {
			return array( 'empty_body', null );
		}
		if ( strlen( $body ) >= self::MAX_RESPONSE ) {
			return array( 'response_limit', null );
		}
		$data = json_decode( $body, true, 16 );
		if ( ! is_array( $data ) || json_last_error() !== JSON_ERROR_NONE ) {
			return array( 'invalid_json', null );
		}
		return array( null, $data );
	}
	/**
	 * Parse vulnerabilities.
	 *
	 * @param array  $response Response.
	 * @param string $version Version.
	 * @param string $scan_id Scan id.
	 * @return array|null
	 */
	public static function parse_vulnerabilities( array $response, string $version, string $scan_id ): ?array {
		if ( self::wpv_issue( $response, $version ) !== null ) {
			return null;
		}
		return self::parse_wpv_rows( $response, $version, $scan_id, false );
	}
	/**
	 * Parse wpv rows.
	 *
	 * @param array  $response Response.
	 * @param string $version Version.
	 * @param string $scan_id Scan id.
	 * @param bool   $component Component.
	 * @return array
	 */
	private static function parse_wpv_rows( array $response, string $version, string $scan_id, bool $component ): array {
		$data           = $response['data'];
		$updated        = (int) $response['updated'];
		$records        = array();
		$malformed      = 0;
		$not_applicable = 0;
		foreach ( $data['vulnerability'] as $entry ) {
			if ( ! is_array( $entry ) ) {
				++$malformed;
				continue; }
			$name = self::text( $entry['name'] ?? null, 200 );
			if ( null === $name ) {
				++$malformed;
				continue; }
			list($applies, $min_op, $min, $max_op, $max) = self::applicability( $entry, $version, $component );
			if ( null === $applies ) {
				++$malformed;
				continue; }
			if ( ! $applies ) {
				++$not_applicable;
				continue; }
			$link    = self::link( $entry['link'] ?? null );
			$sources = array();
			$cves    = array();
			$origins = array();
			$source  = $entry['source'] ?? array();
			if ( is_array( $source ) ) {
				foreach ( array_slice( $source, 0, 20, true ) as $key => $value ) {
					if ( is_string( $key ) ) {
						$origin = self::origin( $key );
						if ( null !== $origin ) {
							$origins[ $origin ] = true;
						}
					}
					if ( is_string( $key ) && preg_match( '/\ACVE-\d{4}-\d{4,10}\z/iD', $key ) ) {
						$cves[ strtoupper( $key ) ] = true;
					}
					if ( is_string( $value ) ) {
						$url = self::link( $value );
						if ( null !== $url ) {
							$sources[ $url ] = true;
						}
					} elseif ( is_array( $value ) ) {
						foreach ( array( 'source', 'name', 'type' ) as $field ) {
							if ( is_string( $value[ $field ] ?? null ) ) {
								$origin = self::origin( $value[ $field ] );
								if ( null !== $origin ) {
									$origins[ $origin ] = true;
								}
							}
						}
						foreach ( array( 'link', 'url' ) as $field ) {
							$url = self::link( $value[ $field ] ?? null );
							if ( null !== $url ) {
								$sources[ $url ] = true;
							}
						}
						foreach ( array( 'cve', 'id', 'name' ) as $field ) {
							if ( isset( $value[ $field ] ) && is_string( $value[ $field ] ) && preg_match_all( '/\bCVE-\d{4}-\d{4,10}\b/i', $value[ $field ], $matches ) ) {
								foreach ( $matches[0] as $cve ) {
									$cves[ strtoupper( $cve ) ] = true;
								}
							}
						}
					}
				}
			}
			foreach ( array_merge( array( $link ?? '' ), array_keys( $sources ) ) as $reference ) {
				$origin = self::origin( $reference );
				if ( null !== $origin ) {
					$origins[ $origin ] = true;
				}
				if ( preg_match_all( '/\bCVE-\d{4}-\d{4,10}\b/i', $reference, $matches ) ) {
					foreach ( $matches[0] as $cve ) {
						$cves[ strtoupper( $cve ) ] = true;
					}
				}
			}
			$impact = is_array( $entry['impact'] ?? null ) ? $entry['impact'] : array();
			$kev_id = $impact['kev']['cveID'] ?? null;
			$kev    = is_string( $kev_id ) && preg_match( '/\ACVE-\d{4}-\d{4,10}\z/iD', $kev_id ) === 1;
			if ( $kev ) {
				$cves[ strtoupper( $kev_id ) ] = true;
			}
			$epss = self::probability( $impact['epss'] ?? null );
			foreach ( array( $name, $link ?? '' ) as $candidate ) {
				if ( preg_match_all( '/\bCVE-\d{4}-\d{4,10}\b/i', $candidate, $matches ) ) {
					foreach ( $matches[0] as $cve ) {
						$cves[ strtoupper( $cve ) ] = true;
					}
				}
			}
			$ids = array_slice( array_keys( $cves ), 0, 20 );
			sort( $ids, SORT_STRING );
			$id      = hash( 'sha256', $ids ? implode( ',', $ids ) : $name . '|' . ( $link ?? '' ) );
			$score   = self::cvss( $entry );
			$unfixed = null;
			if ( isset( $entry['operator'] ) && is_array( $entry['operator'] ) && array_key_exists( 'unfixed', $entry['operator'] ) ) {
				$v = $entry['operator']['unfixed'];
				if ( in_array( $v, array( 0, 1, '0', '1', false, true ), true ) ) {
					$unfixed = (bool) $v;
				}
			}
			$record = array(
				'name'         => $name,
				'cves'         => $ids,
				'link'         => $link,
				'references'   => array_slice( array_keys( $sources ), 0, 5 ),
				'score'        => $score,
				'min_operator' => $min_op,
				'min_version'  => $min,
				'max_operator' => $max_op,
				'max_version'  => $max,
				'unfixed'      => $unfixed,
				'providers'    => array( 'WPVulnerability' ),
				'origins'      => array_keys( $origins ),
				'kev'          => $kev,
				'epss'         => $epss,
			);
			if ( ! isset( $records[ $id ] ) ) {
				$records[ $id ] = $record;
			} else {
				$records[ $id ] = self::merge_record( $records[ $id ], $record );
			}
		}
		$records = array_values( $records );
		usort(
			$records,
			static function ( $a, $b ) {
				return ( $b['score'] ?? -1 ) <=> ( $a['score'] ?? -1 );
			}
		);
		$counts = array(
			'critical' => 0,
			'high'     => 0,
			'medium'   => 0,
			'low'      => 0,
			'unscored' => 0,
		);
		foreach ( $records as $record ) {
			$s = $record['score'];
			++$counts[ null === $s ? 'unscored' : ( $s >= 9 ? 'critical' : ( $s >= 7 ? 'high' : ( $s >= 4 ? 'medium' : 'low' ) ) ) ];
		}
		$bounded = array();
		$bytes   = 0;
		foreach ( $records as $record ) {
			$size = strlen( (string) wp_json_encode( $record ) );
			if ( $bytes + $size + 1 > 1400000 ) {
				break;
			}$bounded[] = $record;
			$bytes     += $size + 1;}
		$partial = count( $bounded ) !== count( $records );
		$records = $bounded;
		$counts  = self::count_records( $records );
		return array(
			'partial'        => $partial,
			'scan_id'        => $scan_id,
			'version'        => $version,
			'provider'       => 'WPVulnerability',
			'source_updated' => $updated,
			'checked_at'     => gmdate( 'Y-m-d H:i:s' ),
			'fresh'          => time() - $updated <= self::FRESH_SECONDS,
			'counts'         => $counts,
			'malformed'      => $malformed,
			'not_applicable' => $not_applicable,
			'advisories'     => $records,
		);
	}

	/**
	 * Slug endpoints are not version-specific. Validate identity and require
	 * an explicit range for every applicable or excluded advisory.
	 *
	 * @param array  $response Response.
	 * @param string $kind Kind.
	 * @param string $slug Slug.
	 * @param string $version Version.
	 * @return string|null
	 */
	public static function component_wpv_issue( array $response, string $kind, string $slug, string $version ): ?string {
		require_once __DIR__ . '/class-componentinventory.php';
		if ( ! in_array( $kind, array( 'plugin', 'theme' ), true ) || ! preg_match( '/\A[a-z0-9][a-z0-9-]{0,63}\z/D', $slug ) || ! ComponentInventory::stable( $version ) ) {
			return 'unsupported_identity';
		}
		if ( ! in_array( $response['error'] ?? null, array( 0, '0' ), true ) ) {
			return 'provider_error';
		}
		$data = $response['data'] ?? null;
		if ( ! is_array( $data ) ) {
			return 'missing_product_data';
		}
		$confirmed = false;
		foreach ( array( 'slug', $kind ) as $key ) {
			if ( array_key_exists( $key, $data ) ) {
				if ( ! is_string( $data[ $key ] ) || $data[ $key ] !== $slug ) {
					return 'product_mismatch';
				}
				$confirmed = true;
			}
		}
		// Some provider responses identify the directory product only by link.
		$link = $data['link'] ?? null;
		if ( is_string( $link ) && in_array( rtrim( $link, '/' ), array( 'https://wordpress.org/' . $kind . 's/' . $slug, 'https://wordpress.org/' . $kind . 's/' . $slug . '/' ), true ) ) {
			$confirmed = true;
		}
		if ( ! $confirmed ) {
			return 'unconfirmed_product';
		}
		$updated = $response['updated'] ?? null;
		if ( ( ! is_int( $updated ) && ! ( is_string( $updated ) && preg_match( '/\A\d{1,10}\z/D', $updated ) ) ) || (int) $updated <= 0 || (int) $updated > time() + 300 ) {
			return 'invalid_timestamp';
		}
		if ( ! array_key_exists( 'vulnerability', $data ) ) {
			return 'missing_advisory_list';
		}
		if ( null === $data['vulnerability'] ) {
			return 'null_advisory_list';
		}
		if ( ! is_array( $data['vulnerability'] ) ) {
			return 'invalid_advisory_list';
		}
		if ( count( $data['vulnerability'] ) > self::MAX_ADVISORIES ) {
			return 'record_limit';
		}
		return null;
	}
	/**
	 * Parse component vulnerabilities.
	 *
	 * @param array  $response Response.
	 * @param string $kind Kind.
	 * @param string $slug Slug.
	 * @param string $version Version.
	 * @param string $scan_id Scan id.
	 * @return array|null
	 */
	public static function parse_component_vulnerabilities( array $response, string $kind, string $slug, string $version, string $scan_id ): ?array {
		if ( self::component_wpv_issue( $response, $kind, $slug, $version ) !== null ) {
			return null;
		}
		return self::parse_wpv_rows( $response, $version, $scan_id, true );
	}
	/**
	 * Query component.
	 *
	 * @param string $kind Kind.
	 * @param string $slug Slug.
	 * @param string $version Version.
	 * @param bool   $retain_evidence Retain evidence.
	 * @return array
	 */
	public static function query_component( string $kind, string $slug, string $version, bool $retain_evidence = false ): array {
		require_once __DIR__ . '/class-componentinventory.php';
		if ( ! in_array( $kind, array( 'plugin', 'theme' ), true ) || ! preg_match( '/\A[a-z0-9][a-z0-9-]{0,63}\z/D', $slug ) || ! ComponentInventory::stable( $version ) ) {
			return array( 'unverified', null );
		}
		$url      = CoreConfig::endpoint( 'wpvulnerability_base' ) . $kind . '/' . rawurlencode( $slug ) . '/';
		$response = wp_safe_remote_get( $url, self::options() );
		if ( is_wp_error( $response ) ) {
			return array( 'unreachable', null );
		}
		$status = (int) wp_remote_retrieve_response_code( $response );
		if ( 200 !== $status ) {
			return array( 429 === $status ? 'rate_limited' : 'unreachable', null );
		}
		list($reason, $data) = self::decode_provider_body( wp_remote_retrieve_body( $response ) );
		if ( null !== $reason ) {
			return array( 'unverified', null );
		}
		$reason = self::component_wpv_issue( $data, $kind, $slug, $version );
		if ( null !== $reason ) {
			// Preserve a confirmed response timestamp without inventing an empty advisory list.
			if ( $retain_evidence && 'null_advisory_list' === $reason ) {
				return array(
					'no_advisory_list',
					array(
						'source_updated' => (int) $data['updated'],
						'advisories'     => array(),
					),
				);
			}
			return array( 'null_advisory_list' === $reason ? 'no_advisory_list' : 'unverified', null );
		}
		$report = self::parse_component_vulnerabilities( $data, $kind, $slug, $version, bin2hex( random_bytes( 16 ) ) );
		if ( ! $report ) {
			return array( 'unverified', null );
		}
		return array( ! $report['fresh'] ? 'stale' : ( $report['malformed'] || $report['partial'] ? 'partial' : 'recorded' ), $report );
	}

	/**
	 * Attribution from actual source codes or reference hostnames, not from the
	 * fact that an aggregator supports a source in general.
	 *
	 * @param string $value Value.
	 * @return string|null
	 */
	private static function origin( string $value ): ?string {
		$codes = array(
			'WFN'        => 'Wordfence',
			'WORDFENCE'  => 'Wordfence',
			'PAT'        => 'Patchstack',
			'PATCHSTACK' => 'Patchstack',
			'WPS'        => 'WPScan',
			'WPSCAN'     => 'WPScan',
			'CVE'        => 'CVE/NVD',
			'NVD'        => 'CVE/NVD',
			'EUVD'       => 'EUVD',
			'JVN'        => 'JVN',
		);
		$code  = strtoupper( trim( $value ) );
		if ( isset( $codes[ $code ] ) ) {
			return $codes[ $code ];
		}
		if ( preg_match( '/\ACVE-\d{4}-\d{4,10}\z/D', $code ) ) {
			return 'CVE/NVD';
		}
		$host = strtolower( (string) wp_parse_url( $value, PHP_URL_HOST ) );
		foreach ( array(
			'wordfence.com'   => 'Wordfence',
			'patchstack.com'  => 'Patchstack',
			'wpscan.com'      => 'WPScan',
			'cve.org'         => 'CVE/NVD',
			'mitre.org'       => 'CVE/NVD',
			'nist.gov'        => 'CVE/NVD',
			'enisa.europa.eu' => 'EUVD',
			'jvn.jp'          => 'JVN',
			'cisa.gov'        => 'CISA',
		) as $domain => $name ) {
			if ( $host === $domain || substr( $host, -strlen( '.' . $domain ) ) === '.' . $domain ) {
				return $name;
			}
		}
		return null;
	}
	/**
	 * Probability.
	 *
	 * @param mixed $value Value.
	 * @return float|null
	 */
	private static function probability( $value ): ?float {
		if ( ! ( is_int( $value ) || is_float( $value ) || ( is_string( $value ) && preg_match( '/\A(?:0|1)(?:\.\d{1,8})?\z/D', $value ) ) ) ) {
			return null;
		}
		$n = (float) $value;
		return is_finite( $n ) && $n >= 0 && $n <= 1 ? $n : null;
	}
	/**
	 * Merge record.
	 *
	 * @param array $a A.
	 * @param array $b B.
	 * @return array
	 */
	private static function merge_record( array $a, array $b ): array {
		foreach ( array( 'cves', 'references', 'providers', 'origins' ) as $key ) {
			$values = array_merge( $a[ $key ] ?? array(), $b[ $key ] ?? array() );
			if ( 'references' === $key && isset( $b['link'] ) && is_string( $b['link'] ) ) {
				$values[] = $b['link'];
			}
			$a[ $key ] = array_slice( array_values( array_unique( $values ) ), 0, 'cves' === $key ? 20 : ( 'references' === $key ? 8 : 12 ) );
		}
		if ( ( $b['score'] ?? null ) !== null && ( ( $a['score'] ?? null ) === null || $b['score'] > $a['score'] ) ) {
			$a['score'] = $b['score'];
		}
		if ( empty( $a['link'] ) && ! empty( $b['link'] ) ) {
			$a['link'] = $b['link'];
		}
		$a['kev'] = ! empty( $a['kev'] ) || ! empty( $b['kev'] );
		if ( ( $b['epss'] ?? null ) !== null && ( ( $a['epss'] ?? null ) === null || $b['epss'] > $a['epss'] ) ) {
			$a['epss'] = $b['epss'];
		}
		// A disagreement about remediation cannot be resolved by a numeric score.
		if ( ! empty( $a['remediation_conflict'] ) || ! empty( $b['remediation_conflict'] ) ) {
			$a['unfixed']              = null;
			$a['remediation_conflict'] = true;
		} elseif ( ( $a['unfixed'] ?? null ) === null ) {
			$a['unfixed'] = $b['unfixed'] ?? null;
		} elseif ( ( $b['unfixed'] ?? null ) !== null && $a['unfixed'] !== $b['unfixed'] ) {
			$a['unfixed']              = null;
			$a['remediation_conflict'] = true;}
		return $a;
	}
	/**
	 * Count records.
	 *
	 * @param array $rows Rows.
	 * @return array
	 */
	private static function count_records( array $rows ): array {
		$counts = array(
			'critical' => 0,
			'high'     => 0,
			'medium'   => 0,
			'low'      => 0,
			'unscored' => 0,
		);
		foreach ( $rows as $record ) {
			$s = $record['score'] ?? null;
			++$counts[ null === $s ? 'unscored' : ( $s >= 9 ? 'critical' : ( $s >= 7 ? 'high' : ( $s >= 4 ? 'medium' : 'low' ) ) ) ];}
		return $counts;
	}
	/**
	 * The NVD product query supplies a version-level candidate, not an evaluation
	 * of deployment prerequisites. Check a positive core CPE and explicit bounds.
	 *
	 * @param array  $node Node.
	 * @param string $version Version.
	 * @param int    $depth Depth.
	 * @param int    $budget Budget.
	 * @return bool
	 */
	private static function nvd_match( array $node, string $version, int $depth, int &$budget ): bool {
		if ( $depth > 6 || --$budget < 0 || ! empty( $node['negate'] ) ) {
			return false;
		}
		foreach ( is_array( $node['cpeMatch'] ?? null ) ? $node['cpeMatch'] : array() as $match ) {
			if ( --$budget < 0 ) {
				return false;
			}
			if ( ! is_array( $match ) || ( $match['vulnerable'] ?? null ) !== true || ! is_string( $match['criteria'] ?? null ) ) {
				continue;
			}
			$parts = explode( ':', $match['criteria'] );
			if ( count( $parts ) !== 13 || array_slice( $parts, 0, 5 ) !== array( 'cpe', '2.3', 'a', 'wordpress', 'wordpress' ) ) {
				continue;
			}
			if ( '*' !== $parts[5] && ( ! self::stable( $parts[5] ) || version_compare( $version, $parts[5], '!=' ) ) ) {
				continue;
			}
			$valid = true;
			foreach ( array(
				'versionStartIncluding' => 'ge',
				'versionStartExcluding' => 'gt',
				'versionEndIncluding'   => 'le',
				'versionEndExcluding'   => 'lt',
			) as $field => $op ) {
				if ( array_key_exists( $field, $match ) && ( ! self::stable( $match[ $field ] ) || ! version_compare( $version, $match[ $field ], $op ) ) ) {
					$valid = false;
					break;}
			}
			if ( $valid ) {
				return true;
			}
		}
		foreach ( array( 'nodes', 'children' ) as $field ) {
			foreach ( is_array( $node[ $field ] ?? null ) ? $node[ $field ] : array() as $child ) {
				if ( is_array( $child ) && self::nvd_match( $child, $version, $depth + 1, $budget ) ) {
					return true;
				}
				if ( $budget < 0 ) {
					return false;
				}
			}
		}
		return false;
	}
	/**
	 * Nvd url.
	 *
	 * @param string $version Version.
	 * @param int    $start_index Start index.
	 * @return string
	 */
	public static function nvd_url( string $version, int $start_index = 0 ): string {
		// phpcs:ignore WordPress.WP.CapitalPDangit.MisspelledInText -- Stable machine-readable CPE or diagnostic category; changing case would break matching or saved result identity.
		return CoreConfig::endpoint( 'nvd_cves' ) . '?cpeName=' . rawurlencode( 'cpe:2.3:a:wordpress:wordpress:' . $version . ':*:*:*:*:*:*:*' ) . '&isVulnerable&noRejected&resultsPerPage=' . self::NVD_PAGE . '&startIndex=' . $start_index;
	}
	/**
	 * Parse nvd.
	 *
	 * @param array  $response Response.
	 * @param string $version Version.
	 * @param string $scan_id Scan id.
	 * @param int    $start_index Start index.
	 * @return array|null
	 */
	public static function parse_nvd( array $response, string $version, string $scan_id, int $start_index = 0 ): ?array {
		if ( ! self::stable( $version ) || ( $response['format'] ?? null ) !== 'NVD_CVE' || ( $response['version'] ?? null ) !== '2.0' || ( $response['startIndex'] ?? null ) !== $start_index || ! is_int( $response['totalResults'] ?? null ) || $response['totalResults'] < 0 || ! is_array( $response['vulnerabilities'] ?? null ) || count( $response['vulnerabilities'] ) > self::NVD_PAGE || $start_index < 0 || ( $start_index >= $response['totalResults'] && 0 !== $start_index ) || $start_index + count( $response['vulnerabilities'] ) > $response['totalResults'] ) {
			return null;
		}
		if ( isset( $response['resultsPerPage'] ) && ( ! is_int( $response['resultsPerPage'] ) || $response['resultsPerPage'] < 0 || count( $response['vulnerabilities'] ) > $response['resultsPerPage'] ) ) {
			return null;
		}
		$timestamp = $response['timestamp'] ?? null;
		if ( ! is_string( $timestamp ) || ! preg_match( '/\A\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d{1,6})?(?:Z)?\z/D', $timestamp ) ) {
			return null;
		}
		$updated = strtotime( rtrim( $timestamp, 'Z' ) . ' UTC' );
		if ( false === $updated || $updated <= 0 || $updated > time() + 300 ) {
			return null;
		}
		$rows           = array();
		$seen           = array();
		$malformed      = 0;
		$not_applicable = 0;
		foreach ( $response['vulnerabilities'] as $entry ) {
			$cve = is_array( $entry ) ? ( $entry['cve'] ?? null ) : null;
			$id  = is_array( $cve ) ? ( $cve['id'] ?? null ) : null;
			if ( ! is_string( $id ) || ! preg_match( '/\ACVE-\d{4}-\d{4,10}\z/D', $id ) ) {
				++$malformed;
				continue;}
			if ( isset( $seen[ $id ] ) ) {
				++$malformed;
				continue;
			}$seen[ $id ] = true;
			if ( ( $cve['vulnStatus'] ?? null ) === 'Rejected' ) {
				++$not_applicable;
				continue;}
			$matched = false;
			$budget  = 1000;
			foreach ( is_array( $cve['configurations'] ?? null ) ? $cve['configurations'] : array() as $config ) {
				if ( is_array( $config ) && self::nvd_match( $config, $version, 0, $budget ) ) {
					$matched = true;
					break;}
				if ( $budget < 0 ) {
					break;
				}
			}
			// An unconfirmed product criterion is incomplete coverage, not an exclusion.
			if ( ! $matched ) {
				++$malformed;
				continue;}
			$score = null;
			foreach ( array( 'cvssMetricV40', 'cvssMetricV31', 'cvssMetricV30' ) as $metric ) {
				foreach ( is_array( $cve['metrics'][ $metric ] ?? null ) ? array_slice( $cve['metrics'][ $metric ], 0, 16 ) : array() as $m ) {
					$value = $m['cvssData']['baseScore'] ?? null;
					if ( ( is_int( $value ) || is_float( $value ) ) && is_finite( (float) $value ) && $value >= 0 && $value <= 10 ) {
						$score = null === $score ? (float) $value : max( $score, (float) $value );
					}
				}
			}
			$date        = $cve['cisaExploitAdd'] ?? null;
			$kev         = is_string( $date ) && preg_match( '/\A\d{4}-\d{2}-\d{2}\z/D', $date ) === 1;
			$record      = array(
				'name'         => $id,
				'cves'         => array( $id ),
				'link'         => 'https://nvd.nist.gov/vuln/detail/' . $id,
				'references'   => array(),
				'score'        => $score,
				'min_operator' => null,
				'min_version'  => null,
				'max_operator' => null,
				'max_version'  => null,
				'unfixed'      => null,
				'providers'    => array( 'NVD' ),
				'origins'      => array( 'CVE/NVD' ),
				'kev'          => $kev,
				'epss'         => null,
			);
			$rows[ $id ] = isset( $rows[ $id ] ) ? self::merge_record( $rows[ $id ], $record ) : $record;
		}
		$rows     = array_values( $rows );
		$received = count( $response['vulnerabilities'] );
		$next     = $start_index + $received;
		$partial  = $next !== $response['totalResults'] || 0 !== $start_index;
		return array(
			'start_index'      => $start_index,
			'page_received'    => $received,
			'received'         => $received,
			'next_index'       => $next,
			'pages'            => 1,
			'seen_ids'         => array_keys( $seen ),
			'pagination_state' => $next === $response['totalResults'] ? 'last_page' : ( 0 === $received ? 'inconsistent' : 'more_pages' ),
			'scan_id'          => $scan_id,
			'version'          => $version,
			'provider'         => 'NVD',
			'source_updated'   => $updated,
			'timestamp_kind'   => 'response_generated',
			'checked_at'       => gmdate( 'Y-m-d H:i:s' ),
			'fresh'            => time() - $updated <= self::FRESH_SECONDS,
			'counts'           => self::count_records( $rows ),
			'malformed'        => $malformed,
			'not_applicable'   => $not_applicable,
			'advisories'       => $rows,
			'partial'          => $partial,
			'provider_total'   => $response['totalResults'],
		);
	}
	/**
	 * Incremental normalized pages. Never claim completeness after a changed
	 * total, duplicate CVE, unexpected offset, stalled cursor or bounded stop.
	 * API timestamps describe response generation, not database refresh.
	 *
	 * @param array|null $prior Prior.
	 * @param array      $page Page.
	 * @return array
	 */
	public static function append_nvd( ?array $prior, array $page ): array {
		if ( null === $prior ) {
			$out = $page;
			if ( 0 !== $page['start_index'] ) {
				$out['partial']          = true;
				$out['pagination_state'] = 'inconsistent';
				return $out;}
		} else {
			$out = $prior;
			if ( ( $prior['pagination_state'] ?? '' ) !== 'more_pages' || $prior['next_index'] !== $page['start_index'] || $prior['provider_total'] !== $page['provider_total'] || $prior['scan_id'] !== $page['scan_id'] || $prior['version'] !== $page['version'] || array_intersect( $prior['seen_ids'], $page['seen_ids'] ) ) {
				$out['partial']          = true;
				$out['pagination_state'] = 'inconsistent';
				return $out;
			}
			$out['pages']          = (int) $prior['pages'] + 1;
			$out['received']       = (int) $prior['received'] + $page['page_received'];
			$out['next_index']     = $page['next_index'];
			$out['seen_ids']       = array_merge( $prior['seen_ids'], $page['seen_ids'] );
			$out['advisories']     = array_merge( $prior['advisories'], $page['advisories'] );
			$out['malformed']      = (int) $prior['malformed'] + $page['malformed'];
			$out['not_applicable'] = (int) $prior['not_applicable'] + $page['not_applicable'];
			$out['counts']         = self::count_records( $out['advisories'] );
			$out['fresh']          = ! empty( $prior['fresh'] ) && ! empty( $page['fresh'] );
			$out['source_updated'] = min( $prior['source_updated'], $page['source_updated'] );
			$out['checked_at']     = $page['checked_at'];
		}
		if ( 'inconsistent' === $page['pagination_state'] || $out['received'] > $out['provider_total'] ) {
			$out['partial']          = true;
			$out['pagination_state'] = 'inconsistent';
		} elseif ( $out['received'] === $out['provider_total'] ) {
			$out['partial']          = false;
			$out['pagination_state'] = 'complete';
		} elseif ( $out['pages'] >= self::NVD_MAX_PAGES ) {
			$out['partial']          = true;
			$out['pagination_state'] = 'page_limit';
		} else {
			$out['partial']          = true;
			$out['pagination_state'] = 'more_pages';
		}
		return $out;
	}

	/**
	 * Usable.
	 *
	 * @param array|null $report Report.
	 * @return bool
	 */
	public static function usable( ?array $report ): bool {
		return null !== $report && ! empty( $report['fresh'] ) && ( $report['malformed'] ?? 1 ) === 0 && empty( $report['partial'] ); }

	/**
	 * One explicit bounded request; safe status only, no raw response/error retained.
	 *
	 * @param string      $provider Provider.
	 * @param string|null $version Version.
	 * @param string      $scan_id Scan id.
	 * @param int         $start_index Start index.
	 * @return array
	 */
	public static function query_provider( string $provider, ?string $version, string $scan_id, int $start_index = 0 ): array {
		$attempt = array(
			'provider'   => $provider,
			'version'    => $version,
			'checked_at' => gmdate( 'Y-m-d H:i:s' ),
			'attempt_id' => bin2hex( random_bytes( 16 ) ),
			'state'      => 'unsupported_version',
		);
		if ( ! in_array( $provider, self::PROVIDERS, true ) || ! self::stable( $version ) ) {
			return array( $attempt, null );
		}
		if ( $start_index < 0 || $start_index >= self::NVD_PAGE * self::NVD_MAX_PAGES || ( 'nvd' !== $provider && 0 !== $start_index ) ) {
			return array( $attempt, null );
		}
		$url      = 'nvd' === $provider ? self::nvd_url( $version, $start_index ) : CoreConfig::endpoint( 'wpvulnerability_core' ) . rawurlencode( $version ) . '/';
		$response = wp_safe_remote_get( $url, self::options() );
		if ( is_wp_error( $response ) ) {
			$attempt['state'] = 'unreachable';
			return array( $attempt, null );}
		$status                 = (int) wp_remote_retrieve_response_code( $response );
		$attempt['http_status'] = $status;
		if ( 200 !== $status ) {
			$attempt['state'] = 429 === $status ? 'rate_limited' : 'http_error';
			return array( $attempt, null );}
		list($reason, $data) = self::decode_provider_body( wp_remote_retrieve_body( $response ) );
		if ( null === $reason && 'wpvulnerability' === $provider ) {
			$reason = self::wpv_issue( $data, $version );
		}
		$report = null !== $reason ? null : ( 'nvd' === $provider ? self::parse_nvd( $data, $version, $scan_id, $start_index ) : self::parse_vulnerabilities( $data, $version, $scan_id ) );
		if ( null === $report ) {
			$attempt['state']  = self::provider_issue_state( $reason );
			$attempt['reason'] = $reason ?? 'invalid_nvd_page';
			if ( 'no_advisory_list' === $attempt['state'] ) {
				$attempt['source_updated'] = (int) $data['updated'];
			}
			return array( $attempt, null );
		}
		$attempt['state']          = ! empty( $report['fresh'] ) ? ( self::usable( $report ) ? 'parsed' : 'partial' ) : 'stale';
		$attempt['matches']        = count( $report['advisories'] );
		$attempt['source_updated'] = $report['source_updated'];
		if ( 'nvd' === $provider ) {
			$attempt['received'] = $report['received'];
			$attempt['total']    = $report['provider_total'];
			$attempt['pages']    = 1;
			if ( $report['partial'] ) {
				$attempt['reason'] = $report['pagination_state'];
			}
		}
		return array( $attempt, $report );
	}

	/**
	 * Keep source-specific completeness visible. A second source outage cannot
	 * turn a first-source match into a clean report or erase prior usable data.
	 *
	 * @param array|null $wpv Wpv.
	 * @param array|null $nvd Nvd.
	 * @param array      $attempts Attempts.
	 * @param string     $version Version.
	 * @param string     $scan_id Scan id.
	 * @return array|null
	 */
	public static function combine( ?array $wpv, ?array $nvd, array $attempts, string $version, string $scan_id ): ?array {
		if ( null === $wpv && null === $nvd ) {
			return null;
		}
		$records     = array();
		$cve_index   = array();
		$other_index = array();
		$partial     = false;
		$malformed   = 0;
		$excluded    = 0;
		$responded   = 0;
		$complete    = 0;
		foreach ( array( $wpv, $nvd ) as $report ) {
			if ( null === $report ) {
				$partial = true;
				continue;}
			++$responded;
			if ( self::usable( $report ) ) {
				++$complete;
			} else {
				$partial = true;
			}
			$malformed += (int) $report['malformed'];
			$excluded  += (int) $report['not_applicable'];
			foreach ( $report['advisories'] as $row ) {
				$indexes = array();
				foreach ( $row['cves'] as $cve ) {
					if ( isset( $cve_index[ $cve ] ) ) {
						$indexes[ $cve_index[ $cve ] ] = true;
					}
				}
				$other = hash( 'sha256', $row['name'] . '|' . ( $row['link'] ?? '' ) );
				if ( ! $row['cves'] && isset( $other_index[ $other ] ) ) {
					$indexes[ $other_index[ $other ] ] = true;
				}
				if ( ! $indexes ) {
					$index = count( $records );
					while ( isset( $records[ $index ] ) ) {
						++$index;
					}$records[ $index ] = $row;} else {
					$ids               = array_keys( $indexes );
					$index             = array_shift( $ids );
					$records[ $index ] = self::merge_record( $records[ $index ], $row );
					foreach ( $ids as $old ) {
						if ( ! isset( $records[ $old ] ) ) {
							continue;
						}$records[ $index ] = self::merge_record( $records[ $index ], $records[ $old ] );
						unset( $records[ $old ] );
						foreach ( $cve_index as $key => $v ) {
							if ( $v === $old ) {
								$cve_index[ $key ] = $index;
							}
						}
					}
					}
					foreach ( $records[ $index ]['cves'] as $cve ) {
						$cve_index[ $cve ] = $index;
					}
					if ( ! $row['cves'] ) {
						$other_index[ $other ] = $index;
					}
			}
		}
		$records = array_values( $records );
		usort(
			$records,
			static function ( $a, $b ) {
				$k = (int) ! empty( $b['kev'] ) <=> (int) ! empty( $a['kev'] );
				return 0 !== $k ? $k : ( ( $b['score'] ?? -1 ) <=> ( $a['score'] ?? -1 ) );
			}
		);
		// Reserve headroom for metadata and preserve the highest-priority records.
		$retained = array();
		$bytes    = 0;
		foreach ( $records as $row ) {
			$size = strlen( (string) wp_json_encode( $row ) );
			if ( $bytes + $size + 1 > 1500000 || count( $retained ) >= self::MAX_ADVISORIES ) {
				$partial = true;
				break;
			}$retained[] = $row;
			$bytes      += $size + 1;}
		return array(
			'scan_id'             => $scan_id,
			'version'             => $version,
			'provider'            => 'WPVulnerability + NVD',
			'source_updated'      => $wpv['source_updated'] ?? null,
			'checked_at'          => gmdate( 'Y-m-d H:i:s' ),
			'fresh'               => 2 === $complete,
			'counts'              => self::count_records( $retained ),
			'malformed'           => $malformed,
			'not_applicable'      => $excluded,
			'advisories'          => $retained,
			'partial'             => $partial,
			'providers_responded' => $responded,
			'providers_complete'  => $complete,
			'provider_attempts'   => $attempts,
			'omitted_records'     => count( $records ) - count( $retained ),
		);
	}
	/**
	 * Vulnerabilities.
	 *
	 * @param string $version Version.
	 * @param string $scan_id Scan id.
	 * @return array|null
	 */
	public static function vulnerabilities( string $version, string $scan_id ): ?array {
		if ( ! self::stable( $version ) ) {
			return null;
		}
		list(, $report) = self::query_provider( 'wpvulnerability', $version, $scan_id );
		return $report;
	}
	/**
	 * Vulnerability finding.
	 *
	 * @param array|null $report Report.
	 * @return Finding
	 */
	public static function vulnerability_finding( ?array $report ): Finding {
		if ( null === $report ) {
			return new Finding( 'core.audit_vulnerabilities', 'not_verified', 'core_audit_vulnerability_unavailable', 'wpvulnerability', 'site', 'unknown', array() );
		}
		$c     = $report['counts'];
		$total = array_sum( $c );
		$e     = array(
			'vulnerability_count'      => $total,
			'critical_vulnerabilities' => $c['critical'],
			'high_vulnerabilities'     => $c['high'],
			'medium_vulnerabilities'   => $c['medium'],
			'low_vulnerabilities'      => $c['low'],
			'unscored_vulnerabilities' => $c['unscored'],
			'advisory_malformed'       => $report['malformed'],
			'advisory_not_applicable'  => $report['not_applicable'],
			'advisory_data_fresh'      => $report['fresh'],
		);
		if ( is_int( $report['source_updated'] ?? null ) ) {
			$e['advisory_updated_at'] = $report['source_updated'];
		}
		if ( isset( $report['providers_responded'], $report['providers_complete'] ) ) {
			$e['providers_responded'] = $report['providers_responded'];
			$e['providers_complete']  = $report['providers_complete'];
			$e['advisory_omitted']    = $report['omitted_records'] ?? 0;
		}
		$e['known_exploited'] = count(
			array_filter(
				$report['advisories'],
				static function ( $row ) {
					return ! empty( $row['kev'] );
				}
			)
		);
		$status               = $total > 0 ? ( $c['critical'] > 0 ? 'critical' : 'warning' ) : ( self::usable( $report ) ? 'information' : 'not_verified' );
		return new Finding( 'core.audit_vulnerabilities', $status, $total > 0 ? 'core_audit_vulnerability_matches' : ( 'information' === $status ? 'core_audit_vulnerability_none_reported' : 'core_audit_vulnerability_incomplete' ), ( isset( $report['providers_responded'] ) ? 'core_advisory_sources' : 'wpvulnerability' ), 'site', 'limited', $e );
	}
	/**
	 * Explicit official version-check request with minimal version/locale/PHP metadata;
	 * does not modify native updater cache, schedule events, or download a package.
	 *
	 * @param string $version Version.
	 * @param string $locale Locale.
	 * @param string $scan_id Scan id.
	 * @return array|null
	 */
	public static function updates( string $version, string $locale, string $scan_id ): ?array {
		if ( ! self::stable( $version ) || ! preg_match( '/\A[A-Za-z0-9_]{2,20}\z/D', $locale ) ) {
			return null;
		}
		$url             = CoreConfig::endpoint( 'version_check' ) . '?' . http_build_query(
			array(
				'version' => $version,
				'locale'  => $locale,
				'php'     => PHP_VERSION,
			),
			'',
			'&',
			PHP_QUERY_RFC3986
		);
		$options         = self::options();
		$options['body'] = array( 'translations' => '[]' );
		$data            = self::body( wp_safe_remote_post( $url, $options ) );
		if ( null === $data || ! isset( $data['offers'] ) || ! is_array( $data['offers'] ) || ! $data['offers'] || count( $data['offers'] ) > 32 ) {
			return null;
		}
		$offers = array();
		$known  = false;
		foreach ( $data['offers'] as $offer ) {
			if ( ! is_array( $offer ) || ! is_string( $offer['response'] ?? null ) ) {
				continue;
			}
			$response = $offer['response'];
			$v        = $offer['version'] ?? ( $offer['current'] ?? null );
			if ( ! in_array( $response, array( 'latest', 'upgrade', 'autoupdate', 'development' ), true ) || ! self::stable( $v ) ) {
				continue;
			}
			if ( 'latest' === $response || ( 'upgrade' === $response && version_compare( $v, $version, '>' ) ) ) {
				$known = true;
			}
			$offers[] = array(
				'type'    => $response,
				'version' => $v,
			);
		}
		if ( ! $known ) {
			return null;
		}
		return array(
			'scan_id'    => $scan_id,
			'version'    => $version,
			'locale'     => $locale,
			'checked_at' => gmdate( 'Y-m-d H:i:s' ),
			'offers'     => $offers,
		);
	}
	/**
	 * Update finding.
	 *
	 * @param array|null  $report Report.
	 * @param string|null $version Version.
	 * @return Finding
	 */
	public static function update_finding( ?array $report, ?string $version ): Finding {
		$e = array( 'fresh_version_response' => null !== $report );
		if ( null !== $version ) {
			$parts      = explode( '.', $version );
			$e['major'] = (int) $parts[0];
			$e['minor'] = (int) $parts[1];
			$e['patch'] = (int) ( $parts[2] ?? 0 ); }
		if ( null === $report ) {
			// phpcs:ignore WordPress.WP.CapitalPDangit.MisspelledInText -- Stable machine-readable CPE or diagnostic category; changing case would break matching or saved result identity.
			return new Finding( 'core.audit_version', 'not_verified', 'core_audit_update_unavailable', 'wordpress', 'site', 'unknown', $e );
		}
		$updates = 0;
		foreach ( $report['offers'] as $offer ) {
			if ( 'upgrade' === $offer['type'] && version_compare( $offer['version'], $report['version'], '>' ) ) {
				++$updates;
			}
		}
		$e['available_core_updates'] = $updates;
		// phpcs:ignore WordPress.WP.CapitalPDangit.MisspelledInText -- Stable machine-readable CPE or diagnostic category; changing case would break matching or saved result identity.
		return new Finding( 'core.audit_version', $updates > 0 ? 'warning' : 'information', $updates > 0 ? 'core_audit_update_available' : 'core_audit_update_none_reported', 'wordpress', 'site', 'limited', $e );
	}
}
