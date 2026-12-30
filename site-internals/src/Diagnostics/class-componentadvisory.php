<?php
/**
 * Component advisory definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Diagnostics;

use UIBMS\WPInternals\Support\ReferencePolicy;

require_once dirname( __DIR__ ) . '/Support/class-referencepolicy.php';

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
require_once __DIR__ . '/class-componentwork.php';
require_once __DIR__ . '/class-coreintelligence.php';
require_once __DIR__ . '/class-advisoryevidence.php';

/** Bounded retained manual component intelligence; no scheduling or GET collection. */
final class ComponentAdvisory {

	const MAX_ROWS   = 150;
	const MAX_DETAIL = 12;
	const MAX_AGE    = ReferencePolicy::ADVISORY_SECONDS;
	const STATES     = array( 'recorded', 'partial', 'stale', 'no_advisory_list', 'unverified', 'unreachable', 'rate_limited', 'identity_unverified' );
	/**
	 * Allowed.
	 *
	 * @return bool
	 */
	public static function allowed(): bool {
		return ComponentAccess::allowed( 'components.plugins' ) && ( ! is_multisite() || (int) get_current_blog_id() === (int) get_main_site_id() );}
	/**
	 * A directory name alone is not proof of a commercial/custom product identity.
	 *
	 * @param array      $row Row.
	 * @param array|null $cache Cache.
	 * @return string|null
	 */
	public static function slug( array $row, ?array $cache ): ?string {
		if ( ! ComponentWork::valid_row( $row ) ) {
			return null;
		}
		return self::public_slug( $row['kind'], $row['id'], $row['version'], $cache );
	}
	/**
	 * Cache-only identity for an installed plugin; never infer a private slug.
	 *
	 * @param string     $id Id.
	 * @param string     $version Version.
	 * @param array|null $cache Cache.
	 * @return string|null
	 */
	public static function installed_slug( string $id, string $version, ?array $cache ): ?string {
		if ( ! LocalFilesystem::relative( $id ) || substr( $id, -4 ) !== '.php' || ! ComponentInventory::stable( $version ) ) {
			return null;
		}
		return self::public_slug( 'plugin', $id, $version, $cache );
	}
	/**
	 * Public slug.
	 *
	 * @param string     $kind Kind.
	 * @param string     $id Id.
	 * @param string     $version Version.
	 * @param array|null $cache Cache.
	 * @return string|null
	 */
	private static function public_slug( string $kind, string $id, string $version, ?array $cache ): ?string {
		if ( ! $cache || ( $cache['checked'][ $id ] ?? null ) !== $version ) {
			return null;
		}
		$slug = 'theme' === $kind ? $id : ( strpos( $id, '/' ) === false ? substr( $id, 0, -4 ) : explode( '/', $id )[0] );
		if ( ! preg_match( '/\A[a-z0-9][a-z0-9-]{0,63}\z/D', $slug ) ) {
			return null;
		}
		$item = $cache['response'][ $id ] ?? ( $cache['no_update'][ $id ] ?? null );
		$item = is_object( $item ) ? get_object_vars( $item ) : $item;
		if ( ! is_array( $item ) || ( $item[ $kind ] ?? null ) !== $id || ( isset( $item['slug'] ) && $item['slug'] !== $slug ) ) {
			return null;
		}
		$official = 'https://wordpress.org/' . $kind . 's/' . $slug;
		$uri      = $item['id'] ?? null;
		$url      = $item['url'] ?? null;
		if ( null !== $uri ) {
			return is_string( $uri ) && in_array( rtrim( $uri, '/' ), array( 'w.org/' . $kind . 's/' . $slug, $official ), true ) ? $slug : null;
		}
		if ( is_string( $url ) && rtrim( $url, '/' ) === $official ) {
			return $slug;
		}
		return null;
	}
	/**
	 * Key.
	 *
	 * @param array $row Row.
	 * @return string
	 */
	public static function key( array $row ): string {
		return hash( 'sha256', $row['kind'] . ':' . $row['id'] . ':' . $row['version'] );}
	/**
	 * Accept only closed schema; render nothing from raw provider data.
	 *
	 * @param array|null $data Data.
	 * @throws \RuntimeException On failure.
	 * @return array
	 */
	private static function map( ?array $data ): array {
		if ( null === $data ) {
			return array();
		}
		if ( ( $data['schema'] ?? null ) !== 1 || ! is_array( $data['rows'] ?? null ) || count( $data['rows'] ) > self::MAX_ROWS ) {
			throw new \RuntimeException( 'Invalid advisory slots' );
		}
		$out = array();
		foreach ( $data['rows'] as $key => $r ) {
			if ( ! ComponentWork::valid_token( $key ) || ! is_array( $r ) || ! in_array( array_keys( $r ), array( array( 'at', 'state', 'slug', 'version', 'source_at', 'total', 'omitted', 'advisories' ), array( 'at', 'state', 'slug', 'version', 'source_at', 'total', 'omitted', 'advisories', 'integrity' ) ), true ) ||
				! is_int( $r['at'] ) || $r['at'] <= 0 || $r['at'] > time() + 300 || ! in_array( $r['state'], self::STATES, true ) ||
				! is_string( $r['slug'] ) || ( '' !== $r['slug'] && ! preg_match( '/\A[a-z0-9][a-z0-9-]{0,63}\z/D', $r['slug'] ) ) ||
				! ComponentInventory::stable( $r['version'] ) || ! is_int( $r['source_at'] ) || $r['source_at'] < 0 || $r['source_at'] > time() + 300 ||
				! is_int( $r['total'] ) || $r['total'] < 0 || $r['total'] > CoreIntelligence::MAX_ADVISORIES || ! is_int( $r['omitted'] ) || $r['omitted'] < 0 ||
				! is_array( $r['advisories'] ) || count( $r['advisories'] ) > self::MAX_DETAIL || count( $r['advisories'] ) + $r['omitted'] !== $r['total'] ) {
				throw new \RuntimeException( 'Invalid advisory report' );
			}
			$sealed = array_key_exists( 'integrity', $r );
			if ( $sealed && ( ! is_array( $r['integrity'] ) || ! AdvisoryEvidence::valid( $r['integrity'] ) ) ) {
				throw new \RuntimeException( 'Invalid advisory integrity metadata' );
			}
			foreach ( $r['advisories'] as $a ) {
				if ( ! is_array( $a ) || array_keys( $a ) !== ( $sealed ? array( 'name', 'cves', 'score', 'min', 'max', 'unfixed', 'link', 'references', 'origins', 'patched' ) : array( 'name', 'cves', 'score', 'min', 'max', 'unfixed', 'link' ) ) ||
					! is_string( $a['name'] ) || strlen( $a['name'] ) > 200 || ! is_array( $a['cves'] ) || count( $a['cves'] ) > 5 ||
					( null !== $a['score'] && ( ! ( is_float( $a['score'] ) || is_int( $a['score'] ) ) || $a['score'] < 0 || $a['score'] > 10 ) ) ||
					! is_string( $a['min'] ) || strlen( $a['min'] ) > 48 || ! is_string( $a['max'] ) || strlen( $a['max'] ) > 48 ||
					( null !== $a['unfixed'] && ! is_bool( $a['unfixed'] ) ) ||
					( null !== $a['link'] && ( ! is_string( $a['link'] ) || strlen( $a['link'] ) > 512 || strpos( $a['link'], 'https://' ) !== 0 ) ) ) {
					throw new \RuntimeException( 'Invalid retained advisory' );
				}
				foreach ( $a['cves'] as $cve ) {
					if ( ! is_string( $cve ) || ! preg_match( '/\ACVE-\d{4}-\d{4,10}\z/D', $cve ) ) {
						throw new \RuntimeException( 'Invalid advisory CVE' );
					}
				}
				if ( $sealed ) {
					if ( ! is_array( $a['references'] ) || count( $a['references'] ) > 5 || ! is_array( $a['origins'] ) || count( $a['origins'] ) > count( AdvisoryEvidence::ORIGINS ) ||
						( null !== $a['patched'] && ! ComponentInventory::stable( $a['patched'] ) ) ) {
						throw new \RuntimeException( 'Invalid advisory references' );
					}
					foreach ( $a['references'] as $ref ) {
						if ( ! AdvisoryEvidence::url( $ref ) ) {
							throw new \RuntimeException( 'Invalid advisory link' );
						}
					}
					foreach ( $a['origins'] as $origin ) {
						if ( ! in_array( $origin, AdvisoryEvidence::ORIGINS, true ) ) {
							throw new \RuntimeException( 'Invalid advisory source' );
						}
					}
				}
			}
			if ( $r['at'] >= time() - 2592000 ) {
				$out[ $key ] = $r;
			}
		}
		return $out;
	}
	/**
	 * Read.
	 *
	 * @param bool $include_mismatch Include mismatch.
	 * @return array
	 */
	public static function read( bool $include_mismatch = false ): array {
		if ( ! self::allowed() ) {
			return array(
				'latest' => array(),
				'usable' => array(),
			);
		}
		try {
			$s   = ComponentWork::store();
			$out = self::maps( $s );
			if ( ! $include_mismatch ) {
				foreach ( $out as &$rows ) {
					foreach ( $rows as $key => $row ) {
						if ( AdvisoryEvidence::status( $key, $row ) === 'mismatch' ) {
									unset( $rows[ $key ] );
						}
					}
				}
			}
			return $out;
		} catch ( \Throwable $e ) {
			return array(
				'latest' => array(),
				'usable' => array(),
			);}
	}
	/**
	 * Compact.
	 *
	 * @param string     $state State.
	 * @param string     $slug Slug.
	 * @param string     $version Version.
	 * @param array|null $report Report.
	 * @param bool       $extended Extended.
	 * @return array
	 */
	private static function compact( string $state, string $slug, string $version, ?array $report, bool $extended = false ): array {
		$rows = array();
		foreach ( array_slice( $report['advisories'] ?? array(), 0, self::MAX_DETAIL ) as $r ) {
			$item = array(
				'name'    => $r['name'],
				'cves'    => array_slice( $r['cves'], 0, 5 ),
				'score'   => $r['score'],
				'min'     => trim( ( $r['min_operator'] ?? '' ) . ' ' . ( $r['min_version'] ?? '' ) ),
				'max'     => trim( ( $r['max_operator'] ?? '' ) . ' ' . ( $r['max_version'] ?? '' ) ),
				'unfixed' => $r['unfixed'],
				'link'    => $r['link'] ?? ( $r['references'][0] ?? null ),
			);
			if ( $extended ) {
				$item['references'] = array_slice( array_values( array_unique( array_filter( $r['references'] ?? array(), array( AdvisoryEvidence::class, 'url' ) ) ) ), 0, 5 );
				$item['origins']    = array_values( array_intersect( AdvisoryEvidence::ORIGINS, $r['origins'] ?? array() ) );
				// Only an explicit exclusive upper boundary plus a reported fix.
				$item['patched'] = ( false === $r['unfixed'] && empty( $r['remediation_conflict'] ) && ( $r['max_operator'] ?? null ) === 'lt' && ComponentInventory::stable( $r['max_version'] ?? null ) ) ? $r['max_version'] : null;
			}
			$rows[] = $item;
		}
		$total = count( $report['advisories'] ?? array() );
		return array(
			'at'         => time(),
			'state'      => $state,
			'slug'       => $slug,
			'version'    => $version,
			'source_at'  => (int) ( $report['source_updated'] ?? 0 ),
			'total'      => $total,
			'omitted'    => $total - count( $rows ),
			'advisories' => $rows,
		);
	}
	/**
	 * Expand the ordered usable map before applying the existing validation and expiry rules.
	 *
	 * @param CoreReportStore $store Component store.
	 * @throws \RuntimeException On a broken reference.
	 */
	private static function maps( CoreReportStore $store ): array {
		$data = $store->get( 'advisory_latest' );
		if ( 2 === ( $data['schema'] ?? null ) ) {
			if ( ! is_array( $data['usable'] ?? null ) || count( $data['usable'] ) > self::MAX_ROWS ) {
				throw new \RuntimeException( 'Invalid advisory fallback' );
			}
			$rows = $data['usable'];
			foreach ( $rows as $key => $value ) {
				if ( null === $value ) {
					if ( 'recorded' !== ( $data['rows'][ $key ]['state'] ?? null ) ) {
						throw new \RuntimeException( 'Missing advisory reference' );
					}
					$rows[ $key ] = $data['rows'][ $key ];
				}
			}
			$data['schema'] = 1;
			$usable         = array(
				'schema' => 1,
				'rows'   => $rows,
			);
		} else {
			$usable = $store->get( 'advisory_usable' );
		}
		return array(
			'latest' => self::map( $data ),
			'usable' => self::map( $usable ),
		);
	}

	/**
	 * Apply the original capacity independently to each logical map.
	 *
	 * @param array  $map    Prior rows.
	 * @param string $key    Component identity.
	 * @param array  $report New evidence.
	 * @throws \RuntimeException On report overflow.
	 */
	private static function updated_map( array $map, string $key, array $report ): array {
		unset( $map[ $key ] );
		$map[ $key ] = $report;
		while ( true ) {
			$map_count = count( $map );
			$encoded   = (string) wp_json_encode(
				array(
					'schema' => 1,
					'rows'   => $map,
				),
				JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION
			);
			if ( $map_count <= self::MAX_ROWS && strlen( $encoded ) <= CoreReportStore::COMPONENT_WORK_BYTES ) {
				break;
			}
			// Preserve the new report; oldest retained records expire first.
			if ( $map_count <= 1 ) {
				throw new \RuntimeException( 'Advisory report capacity' );
			}
			array_shift( $map );
		}
		return $map;
	}

	/**
	 * Keep identical evidence once. Never evict extra rows to fit a single slot.
	 *
	 * @param CoreReportStore $store  Locked component store.
	 * @param array           $latest Latest attempts.
	 * @param array           $usable Last successful evidence.
	 */
	private static function save_maps( CoreReportStore $store, array $latest, array $usable ): void {
		$shared = $usable;
		foreach ( $usable as $key => $row ) {
			if ( 'recorded' === $row['state'] && ( $latest[ $key ] ?? null ) === $row ) {
				$shared[ $key ] = null;
			}
		}
		$data = array(
			'schema' => 2,
			'rows'   => $latest,
			'usable' => $shared,
		);
		$json = wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION );
		if ( is_string( $json ) && strlen( $json ) <= CoreReportStore::COMPONENT_WORK_BYTES ) {
			$store->put( 'advisory_latest', $data );
			$store->retire( 'advisory_usable' );
			return;
		}
		// The packed reader ignores this separate slot until latest switches to schema 1.
		$store->put(
			'advisory_usable',
			array(
				'schema' => 1,
				'rows'   => $usable,
			)
		);
		$store->put(
			'advisory_latest',
			array(
				'schema' => 1,
				'rows'   => $latest,
			)
		);
	}
	/**
	 * Native plugin-page action: same bounded provider, lock and retained evidence.
	 *
	 * @param string $id Id.
	 * @param string $version Version.
	 * @return string
	 */
	public static function scan_installed( string $id, string $version ): string {
		if ( ! self::allowed() || is_multisite() ) {
			return 'restricted';
		}
		return ComponentWork::store()->exclusive(
			static function ( CoreReportStore $s ) use ( $id, $version ) {
				if ( ! self::allowed() || is_multisite() ) {
					return 'restricted';
				}
				require_once ABSPATH . 'wp-admin/includes/plugin.php';
				$plugins = get_plugins();
				if ( ( $plugins[ $id ]['Version'] ?? null ) !== $version ) {
					return 'restricted';
				}
				$row = ( new ComponentInventory() )->installed_plugin_header( $id, $version );
				if ( ! $row || ! ComponentWork::valid_row( $row ) ) {
					return 'restricted';
				}
				$slug = self::slug( $row, ComponentWork::cache( 'plugin' ) );
				if ( null === $slug ) {
					return 'restricted';
				}
				return self::scan_row( $s, $row, $slug, true );
			}
		);
	}
	/**
	 * Scan row.
	 *
	 * @param CoreReportStore $s S.
	 * @param array           $row Row.
	 * @param string|null     $slug Slug.
	 * @param bool            $extended Extended.
	 * @return string
	 */
	private static function scan_row( CoreReportStore $s, array $row, ?string $slug, bool $extended = false ): string {
		$key    = self::key( $row );
		$maps   = self::maps( $s );
		$latest = $maps['latest'];
		$usable = $maps['usable'];
		// Revalidate the local identity, and do not send custom/private slugs.
		if ( ! ( new ComponentInventory() )->verify_header( $row ) || null === $slug ) {
			$state  = 'identity_unverified';
			$report = null;} else {
			// Repeated clicks cannot hammer the provider for the same identity.
			if ( isset( $latest[ $key ] ) && time() - $latest[ $key ]['at'] < 60 && AdvisoryEvidence::status( $key, $latest[ $key ] ) !== 'mismatch' ) {
				return 'cached';
			}
			list($state, $report) = CoreIntelligence::query_component( $row['kind'], $slug, $row['version'], $extended );
			}
			$data = self::compact( $state, $slug ?? '', $row['version'], $report, $extended );
			if ( $extended ) {
				$data = AdvisoryEvidence::seal( $key, $data );
			}
			if ( ! self::allowed() || ( ! ( new ComponentInventory() )->verify_header( $row ) && 'identity_unverified' !== $state ) ) {
				return 'restricted';
			}
			$latest = self::updated_map( $latest, $key, $data );
			if ( 'recorded' === $state ) {
				$usable = self::updated_map( $usable, $key, $data );
			}
			self::save_maps( $s, $latest, $usable );
			return in_array( $state, array( 'unreachable', 'rate_limited' ), true ) ? $state : 'saved';
	}
}
