<?php
/**
 * Exact native regular-plugin header identity; not a source scanner.
 *
 * @package UIBMS\WPInternals
 */

namespace UIBMS\WPInternals\Inspector;

use UIBMS\WPInternals\Diagnostics\LocalFilesystem as FS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
require_once dirname( __DIR__ ) . '/Diagnostics/class-localfilesystem.php';

/**
 * Inspection target class.
 */
final class InspectionTarget {

	/**
	 * Validate a native plugin identifier and version before resolving it.
	 *
	 * @param string $file    Native relative main-file identifier.
	 * @param string $version Expected plugin version.
	 * @return bool
	 */
	public static function valid( string $file, string $version ): bool {
		return FS::relative( $file ) && '.php' === substr( $file, -4 ) && substr_count( $file, '/' ) <= 1
			&& strlen( $version ) <= 200 && '' !== $version && 1 === preg_match( '/\A[^\x00-\x1f\x7f]+\z/uD', $version );
	}

	/**
	 * Cheap freshness hint for the selected main file and plugin root. This is
	 * not a complete source hash; nested edits still require a new inspection.
	 *
	 * @param array $root Root stat metadata.
	 * @param array $main Main file stat metadata.
	 * @return string
	 */
	public static function stamp( array $root, array $main ): string {
		$values = array();
		foreach ( array( $root, $main ) as $meta ) {
			foreach ( array( 'dev', 'ino', 'mode', 'size', 'mtime', 'ctime', 'uid', 'gid', 'nlink' ) as $key ) {
				$values[] = (string) $meta[ $key ];
			}
		}
		return hash( 'sha256', implode( ':', $values ) );
	}

	/**
	 * Observe only two local metadata entries, without a source or directory scan.
	 *
	 * @param string $file Native plugin identifier.
	 * @param string $version Expected version.
	 * @return string|null
	 */
	public static function current_stamp( string $file, string $version ): ?string {
		if ( ! defined( 'WP_PLUGIN_DIR' ) || ! self::valid( $file, $version ) ) {
			return null;
		}
		$root = FS::root( WP_PLUGIN_DIR );
		$path = null === $root ? null : FS::location( $root, $file );
		$main = null === $path ? null : FS::stat( $path );
		if ( ! $main || 'file' !== FS::kind( $main ) || 1 !== $main['nlink'] || realpath( $path ) !== $path ) {
			return null;
		}
		$scope = false === strpos( $file, '/' ) ? $main : FS::stat( dirname( $path ) );
		return null === $scope ? null : self::stamp( $scope, $main );
	}

	/**
	 * Read optional fallback PHP and WordPress minimum headers from readme.txt.
	 *
	 * @param string $scope Canonical plugin directory path.
	 * @return array{requires_php:string,requires_wp:string}
	 */
	public static function readme_requirements( string $scope ): array {
		$defaults = array(
			'requires_php' => '',
			'requires_wp'  => '',
		);
		if ( ! function_exists( 'get_file_data' ) ) {
			return $defaults;
		}
		foreach ( array( 'readme.txt', 'README.txt' ) as $candidate ) {
			$readme = $scope . '/' . $candidate;
			$stat   = FS::stat( $readme );
			if ( null === $stat || 'file' !== FS::kind( $stat ) || 1 !== $stat['nlink'] || str_replace( '\\', '/', (string) realpath( $readme ) ) !== $readme || ! is_readable( $readme ) ) {
				continue;
			}
			$data = get_file_data(
				$readme,
				array(
					'requires_php' => 'Requires PHP',
					'requires_wp'  => 'Requires at least',
				),
				''
			);
			return array(
				'requires_php' => is_string( $data['requires_php'] ?? null ) ? trim( $data['requires_php'] ) : '',
				'requires_wp'  => is_string( $data['requires_wp'] ?? null ) ? trim( $data['requires_wp'] ) : '',
			);
		}
		return $defaults;
	}

	/**
	 * Resolve only the exact native main-file candidate, without an inventory walk.
	 *
	 * @param string $file    Native relative main-file identifier.
	 * @param string $version Expected plugin version.
	 * @return array|null
	 */
	public static function resolve( string $file, string $version ): ?array {
		if ( ! self::valid( $file, $version ) || 0 !== validate_file( $file ) ) {
			return null;
		}
		$root = FS::root( WP_PLUGIN_DIR );
		if ( null === $root ) {
			return null;
		}
		$path   = FS::location( $root, $file );
		$before = null === $path ? null : FS::stat( $path );
		if ( null === $before || 'file' !== FS::kind( $before ) || realpath( $path ) !== $path || ! is_readable( $path ) ) {
			return null;
		}
		// Native header is bounded to 8 KiB; no extra-header filters.
		$header = get_file_data(
			$path,
			array(
				'name'         => 'Plugin Name',
				'version'      => 'Version',
				'requires_php' => 'Requires PHP',
				'requires_wp'  => 'Requires at least',
			),
			''
		);
		if ( ! FS::same( $before, FS::stat( $path ) ) || FS::location( $root, $file ) !== $path || realpath( $path ) !== $path ||
			! is_string( $header['name'] ?? null ) || '' === trim( $header['name'] ) || ( $header['version'] ?? null ) !== $version ) {
			return null;
		}
		// A root single-file plugin is never interpreted as the entire plugin directory.
		$single = false === strpos( $file, '/' );
		$scope  = $single ? $path : dirname( $path );
		if ( ! $single && FS::root( $scope ) !== $scope ) {
			return null;
		}
		// Metadata checks are not a race-proof snapshot; the worker independently binds
		// the exact header/identity and rejects ambiguous scopes.
		$requires_php = is_string( $header['requires_php'] ?? null ) ? trim( $header['requires_php'] ) : '';
		$requires_wp  = is_string( $header['requires_wp'] ?? null ) ? trim( $header['requires_wp'] ) : '';
		if ( ! $single && ( '' === $requires_php || '' === $requires_wp ) ) {
			$readme = self::readme_requirements( $scope );
			if ( '' === $requires_php ) {
				$requires_php = $readme['requires_php'];
			}
			if ( '' === $requires_wp ) {
				$requires_wp = $readme['requires_wp'];
			}
		}
		return array(
			'file'         => $file,
			'version'      => $version,
			'root'         => $root,
			'main'         => $path,
			'scope'        => $scope,
			'single'       => $single,
			'requires_php' => $requires_php,
			'requires_wp'  => $requires_wp,
		);
	}
}
