<?php
/**
 * Server rules definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Security;

use UIBMS\WPInternals\Support\ContentLayout;

require_once dirname( __DIR__ ) . '/Support/class-contentlayout.php';

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
require_once __DIR__ . '/class-policy.php';
require_once dirname( __DIR__ ) . '/Support/class-requestinput.php';
use UIBMS\WPInternals\Support\RequestInput;
use UIBMS\WPInternals\Support\ServerDetection;

/** Bounded, opt-in Apache-compatible root rules. Never edit wp-config.php,
 * server-wide configuration or an existing WordPress/core file. */
final class ServerRules {

	const BEGIN = '# BEGIN Site Internals Security';
	const END   = '# END Site Internals Security';
	const MAX   = 131072;
	const SLUGS = Policy::DEFAULT_PATHS;
	/**
	 * Pending.
	 *
	 * @var mixed
	 */
	private static $pending = null;
	/**
	 * Temps.
	 *
	 * @var mixed
	 */
	private static $temps = array();

	/**
	 * Candidate for signed, activation-only route checks.
	 *
	 * @var string
	 */
	private static $preview = '';

	/**
	 * Ids.
	 *
	 * @return array
	 */
	public static function ids(): array {
		return array_merge( array_keys( self::SLUGS ), Policy::HOST );}
	/**
	 * Root.
	 *
	 * @return string|null
	 */
	private static function root(): ?string {
		if ( ! Policy::root_layout() || ! Policy::https() || ! get_option( 'permalink_structure' ) ) {
			return null;
		}
		$software = RequestInput::server( 'SERVER_SOFTWARE', '' );
		require_once dirname( __DIR__ ) . '/Support/class-serverdetection.php';
		if ( ! is_string( $software ) || ! ServerDetection::htaccess_candidate( $software ) ) {
			return null;
		}
		$root          = realpath( ABSPATH );
		$document_root = RequestInput::server( 'DOCUMENT_ROOT', '' );
		$doc           = is_string( $document_root ) && '' !== $document_root ? realpath( $document_root ) : false;
		return false !== $root && $doc === $root && ! is_link( rtrim( ABSPATH, '/' ) ) ? $root : null;
	}
	/**
	 * Path.
	 *
	 * @return string|null
	 */
	private static function path(): ?string {
		$root = self::root();
		if ( null === $root ) {
			return null;
		}
		$p = $root . '/.htaccess';
		// Existing regular writable file only; never chmod a host file or create
		// .htaccess on an unknown layout. A supported host can restrict directives.
		return ! is_link( $p ) && is_file( $p ) && realpath( $p ) === $p && is_readable( $p ) && wp_is_writable( $p ) && wp_is_writable( $root ) ? $p : null;
	}
	/**
	 * Read.
	 *
	 * @param string $path Path.
	 * @return string|null
	 */
	private static function read( string $path ): ?string {
		clearstatcache( true, $path );
		// A missing, restricted, replaced or nonregular path is not a valid
		// configuration snapshot. Keep absolute paths out of PHP warnings.
		// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Native no-follow metadata inspection; missing/denied entries are expected and checked without disclosing local paths.
		$before = @lstat( $path );
		if ( ! is_array( $before ) || 0100000 !== ( $before['mode'] & 0170000 ) ||
			// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Canonical path and symlink verification relies on native resolution; false/restricted resolution is handled without exposing host paths.
			$before['size'] < 0 || $before['size'] > self::MAX || @realpath( $path ) !== $path ) {
			return null;
		}
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen, WordPress.PHP.NoSilencedErrors.Discouraged -- Native bounded descriptor read verifies file identity; WP_Filesystem cannot provide this contract. Open the verified native path/descriptor; failure is handled by the existing restricted/unavailable path, not emitted as a host-path warning.
		$handle = @fopen( $path, 'rb' );
		if ( false === $handle ) {
			return null;
		}
		try {
			// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Validate the already-open native file descriptor/extent; failure remains an explicit validation failure, without exposing local paths.
			if ( ! self::same_snapshot( $before, @fstat( $handle ) ) ) {
				return null;
			}
			// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Bounded native descriptor read with length/shape verification; read errors do not expose host paths.
			$raw = @stream_get_contents( $handle, self::MAX + 1 );
			clearstatcache( true, $path );
			if ( ! is_string( $raw ) || strlen( $raw ) !== $before['size'] || strpos( $raw, "\0" ) !== false ||
				// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Validate the already-open native file descriptor/extent; failure remains an explicit validation failure, without exposing local paths.
				! self::same_snapshot( $before, @fstat( $handle ) ) ||
				// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Native no-follow metadata inspection; missing/denied entries are expected and checked without disclosing local paths. Canonical path and symlink verification relies on native resolution; false/restricted resolution is handled without exposing host paths.
				! self::same_snapshot( $before, @lstat( $path ) ) || @realpath( $path ) !== $path ) {
				return null;
			}
			return $raw;
		} finally {
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose, WordPress.PHP.NoSilencedErrors.Discouraged -- Close only the verified configuration descriptor. Release an owned native descriptor in cleanup; persisted data is independently verified or the operation is best-effort, and close warnings must not disclose paths.
			@fclose( $handle );
		}
	}
	/**
	 * Compare identity and metadata without following a changed pathname.
	 *
	 * @param array       $before Original lstat result.
	 * @param array|false $after Later stat result.
	 * @return bool
	 */
	private static function same_snapshot( array $before, $after ): bool {
		if ( ! is_array( $after ) ) {
			return false;
		}
		foreach ( array( 'dev', 'ino', 'mode', 'size', 'mtime', 'ctime', 'uid', 'gid' ) as $key ) {
			if ( $before[ $key ] !== $after[ $key ] ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Block.
	 *
	 * @param array $state State.
	 * @param bool  $original_uri Include the LiteSpeed original request check.
	 * @return string
	 */
	private static function block( array $state, bool $original_uri = false ): string {
		$ids = array_intersect( self::ids(), $state['managed'] );
		if ( ! Policy::has_server_block( $state ) ) {
			return '';
		}
		$named = ( $state['plugin_path_format'] ?? '0' ) === '1';
		$lines = array( self::BEGIN );
		if ( in_array( 'directory_listing', $ids, true ) ) {
			$lines[] = 'Options -Indexes';
		}
		if ( $ids || $state['plugin_paths'] ) {
			$lines[] = 'RewriteEngine On';
		}
		if ( in_array( 'upload_execution', $ids, true ) ) {
			// LiteSpeed can rewrite the per-directory path before this rule runs.
			// Match the original request as well, without changing Apache syntax.
			if ( $original_uri ) {
				$lines[] = 'RewriteCond %{ORG_REQ_URI} ^/' . Policy::source( 'uploads' ) . '/[^?]*\.(php[0-9]*|phtml|phar|cgi|pl|aspx?)([./?]|$) [NC]';
				$lines[] = 'RewriteRule .* - [F,L]';
			}
			// Deny common executable extensions, including path-info and
			// multi-extension names. The verification file contains only CSS.
			$lines[] = 'RewriteRule ^' . Policy::source( 'uploads' ) . '/.*\.(?:php[0-9]*|phtml|phar|cgi|pl|asp[x]?)(?:[./]|$) - [F,L,NC]';
		}
		if ( in_array( 'sensitive_files', $ids, true ) ) {
			$lines[] = 'RewriteRule (?:^|/)(?:\.git|\.svn|\.hg)(?:/|$) - [F,L,NC]';
			$lines[] = 'RewriteRule (?:^|/)(?:\.env(?:\.[A-Za-z0-9_-]+)*|\.htpasswd|wp-config\.php(?:\.[A-Za-z0-9_-]+)*|wp-config(?:\.[A-Za-z0-9_-]+)*\.(?:bak|old|save|sql|zip|tar|gz)|debug\.log(?:\.[A-Za-z0-9_-]+)*)(?:/|$) - [F,L,NC]';
		}
		// Static mappings only, with strict path segments and existing physical
		// targets. Native URLs remain available: no redirect loops, PHP proxy
		// or assumption that URL obfuscation constitutes access control.
		$staged = $state['alias_path_staged'] ?? array();
		if ( $staged ) {
			$lines[] = '# BEGIN Site Internals - WordPress Asset Paths';
		}
		foreach ( $state['paths'] as $id => $slug ) {
			if ( in_array( $id, $ids, true ) || in_array( $id, $staged, true ) ) {
						$active  = in_array( $id, $ids, true );
						$source  = Policy::source( $id );
						$exclude = 'content' === $id ? '(?!(?:plugins|themes|uploads)/)' : '';
						$segment = '[A-Za-z0-9_-]+(?:\.[A-Za-z0-9_-]+)*';
						$safe    = $exclude . '(?!(?:.*\.)?(?:php[0-9]*|phtml|phar|cgi|pl|asp[x]?)(?:[./]|$))(?:(?:' . $segment . ')/)*' . $segment . '\.(?:css|js|mjs|png|jpe?g|gif|webp|avif|ico|woff2?|ttf|otf|svg|pdf|mp4|webm|mp3|ogg|wav)';
				if ( $staged ) {
					$lines[] = '# BEGIN Site Internals - Global ' . $id;
					$lines[] = '# /' . $source . '/ -> /' . $slug . '/ - ' . ( $active ? 'Active' : 'Inactive' );
				}
				$comment = $active ? '' : '# ';
				$lines[] = $comment . 'RewriteCond %{REQUEST_FILENAME} !-f';
				$lines[] = $comment . 'RewriteCond %{REQUEST_FILENAME} !-d';
				$lines[] = $comment . 'RewriteCond %{DOCUMENT_ROOT}/' . $source . '/$1 -f';
				$lines[] = $comment . 'RewriteCond %{DOCUMENT_ROOT}/' . $source . '/$1 !-l';
				$prefix  = ( ! $active || in_array( $id, $state['absolute'], true ) ) ? '/' : '';
				$lines[] = $comment . 'RewriteRule ^' . $slug . '/(' . $safe . ')$ ' . $prefix . $source . '/$1 [L,NC]';
				if ( $staged ) {
					$lines[] = '# END Site Internals - Global ' . $id;
				}
			}
		}
		if ( $staged ) {
			$lines[] = '# END Site Internals - WordPress Asset Paths';
		}
		$entries = $state['plugin_paths'];
		if ( $named ) {
			$entries += $state['plugin_path_drafts'] ?? array();
		}
		if ( $named && $entries ) {
			ksort( $entries, SORT_STRING );
			$lines[] = '# BEGIN Site Internals - Plugin Asset Paths';}
		foreach ( $entries as $folder => $entry ) {
			$active = isset( $state['plugin_paths'][ $folder ] );
			if ( $named ) {
				$lines[] = '# BEGIN Site Internals - ' . $folder;
				$lines[] = '# /' . $entry['path'] . '/ - ' . ( $active ? 'Active' : 'Inactive' );
			}
			$prefix  = $active ? '' : '# ';
			$source  = Policy::source( 'plugins' ) . '/' . $folder;
			$segment = '[A-Za-z0-9_-]+(?:\.[A-Za-z0-9_-]+)*';
			$safe    = '(?!(?:.*\.)?(?:php[0-9]*|phtml|phar|cgi|pl|asp[x]?)(?:[./]|$))(?:(?:' . $segment . ')/)*' . $segment . '\.(?:css|js|mjs|png|jpe?g|gif|webp|avif|ico|woff2?|ttf|otf|svg|pdf|mp4|webm|mp3|ogg|wav)';
			$lines[] = $prefix . 'RewriteCond %{REQUEST_FILENAME} !-f';
			$lines[] = $prefix . 'RewriteCond %{REQUEST_FILENAME} !-d';
			$lines[] = $prefix . 'RewriteCond %{DOCUMENT_ROOT}/' . $source . '/$1 -f';
			$lines[] = $prefix . 'RewriteCond %{DOCUMENT_ROOT}/' . $source . '/$1 !-l';
			$lines[] = $prefix . 'RewriteRule ^' . $entry['path'] . '/(' . $safe . ')$ /' . $source . '/$1 [L,NC]';
			if ( $named ) {
				$lines[] = '# END Site Internals - ' . $folder;
			}
		}
		if ( $named && $entries ) {
			$lines[] = '# END Site Internals - Plugin Asset Paths';
		}
		$lines[] = self::END;
		return implode( "\n", $lines ) . "\n";
	}
	/**
	 * Locate only our single complete marker, wherever other writers leave it.
	 * Preserve every byte outside it; never adopt a nested foreign marker.
	 *
	 * @param string $raw Raw.
	 * @return array|null
	 */
	private static function region( string $raw ): ?array {
		$count = preg_match_all( '~^[ \t]*#[ \t]*(BEGIN|END)[ \t]+Site Internals Security[ \t]*(?:\r?\n|\z)~m', $raw, $markers, PREG_SET_ORDER | PREG_OFFSET_CAPTURE );
		// Also detect malformed marker-like lines so we do not create a
		// second owner or silently absorb a partial section.
		$candidates = preg_match_all( '~^[ \t]*#[ \t]*(?:BEGIN|END)[ \t]+Site Internals Security\b~m', $raw );
		if ( false === $count || $candidates !== $count ) {
			return null;
		}
		if ( 0 === $count ) {
			if ( strpos( $raw, self::BEGIN ) !== false || strpos( $raw, self::END ) !== false ||
				preg_match( '~^[ \t]*#[ \t]*(?:BEGIN|END)[ \t]+Site Internals - ~m', $raw ) ) {
				return null;
			}
			return array(
				'before' => '',
				'block'  => '',
				'after'  => $raw,
			);
		}
		if ( 2 !== $count || 'BEGIN' !== $markers[0][1][0] || 'END' !== $markers[1][1][0] ) {
			return null;
		}
		$start  = $markers[0][0][1];
		$end    = $markers[1][0][1] + strlen( $markers[1][0][0] );
		$before = substr( $raw, 0, $start );
		// Do not mistake a continuation of an external directive for a marker.
		if ( '' !== $before && substr( rtrim( substr( $before, 0, -1 ), "\r \t" ), -1 ) === '\\' ) {
			return null;
		}
		$block = substr( $raw, $start, $end - $start );
		// A foreign # BEGIN/# END inside our section is ambiguous ownership.
		// Our named global and individual plugin subsections are comments.
		$inside = substr( $raw, $start + strlen( $markers[0][0][0] ), $markers[1][0][1] - $start - strlen( $markers[0][0][0] ) );
		if ( preg_match_all( '~^[ \t]*#[ \t]*(?:BEGIN|END)[ \t]+([^\r\n]+)[ \t]*(?:\r?\n|\z)~m', $inside, $nested ) === false ) {
			return null;
		}
		foreach ( $nested[1] as $name ) {
			if ( strpos( trim( $name ), 'Site Internals - ' ) !== 0 ) {
				return null;
			}
		}
		return array(
			'before' => $before,
			'block'  => $block,
			'after'  => substr( $raw, $end ),
		);
	}
	/**
	 * Evidence comparison, not write permission. Ignore formatting and
	 * explanatory comments, but never treat changed active directives as verified.
	 *
	 * @param string $block Block.
	 * @param bool   $drafts Drafts.
	 * @return array|null
	 */
	private static function directives( string $block, bool $drafts ): ?array {
		$out = array();
		foreach ( explode( "\n", $block ) as $line ) {
			$line = trim( $line, " \t\r" );
			if ( '' === $line ) {
				continue;
			}
			// Apache line continuations can change the meaning of following lines.
			if ( substr( $line, -1 ) === '\\' ) {
				return null;
			}
			if ( '#' === $line[0] ) {
				if ( ! $drafts || ! preg_match( '~^#[ \t]*Rewrite(?:Cond|Rule)[ \t]+~', $line ) ) {
					continue;
				}
				$line = '# ' . ltrim( substr( $line, 1 ), " \t" );
			}
			$out[] = preg_replace( '~[ \t]+~', ' ', $line );
		}
		return $out;
	}
	/**
	 * Confirmed.
	 *
	 * @param string $raw Raw.
	 * @param array  $state State.
	 * @param bool   $drafts Drafts.
	 * @return bool
	 */
	private static function confirmed( string $raw, array $state, bool $drafts ): bool {
		$region = self::region( $raw );
		if ( null === $region ) {
			return false;
		}
		$block = self::block( $state );
		if ( '' === $region['block'] || '' === $block ) {
			return $region['block'] === $block;
		}
		if ( $region['block'] === $block ) {
			return true;
		}
		$actual = self::directives( $region['block'], $drafts );
		if ( null === $actual ) {
			return false;
		}
		return self::directives( $block, $drafts ) === $actual
			|| ( in_array( 'upload_execution', $state['managed'], true ) && self::directives( self::block( $state, true ), $drafts ) === $actual );
	}
	/**
	 * Plugin source.
	 *
	 * @param string $file File.
	 * @param array  $plugins Plugins.
	 * @return bool
	 */
	public static function plugin_source( string $file, array $plugins ): bool {
		$folder = Policy::plugin_folder( $file );
		if ( '' === $folder || ! isset( $plugins[ $file ] ) ) {
			return false;
		}
		foreach ( $plugins as $other => $unused ) {
			if ( $other !== $file && strpos( $other, $folder . '/' ) === 0 ) {
				return false;
			}
		}
		$base = rtrim( (string) get_option( 'home' ), '/' );
		if ( ! ContentLayout::matches( $base ) || ! defined( 'WP_PLUGIN_DIR' ) ) {
			return false;
		}
		$plugins = realpath( WP_PLUGIN_DIR );
		$dir     = $plugins . '/' . $folder;
		return realpath( $dir ) === $dir && ! is_link( $dir ) && realpath( $plugins . '/' . $file ) === $plugins . '/' . $file;
	}
	/**
	 * Standard.
	 *
	 * @param string $id Id.
	 * @param array  $state State.
	 * @return bool
	 */
	public static function standard( string $id, array $state ): bool {
		$base = rtrim( (string) get_option( 'home' ), '/' );
		if ( ! ContentLayout::matches( $base ) ) {
			return false;
		}
		if ( strpos( $id, 'plugin:' ) === 0 ) {
			$folder = substr( $id, 7 );
			$entry  = $state['plugin_paths'][ $folder ] ?? null;
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
			return $entry && self::plugin_source( $entry['file'], get_plugins() ) && Policy::plugin_path_eligible( $folder, $entry['path'], $state );
		}
		if ( 'uploads' === $id || 'upload_execution' === $id ) {
			$u   = wp_upload_dir( null, false );
			$dir = ContentLayout::directory() . '/uploads';
			if ( ! empty( $u['error'] ) || ! is_string( $u['baseurl'] ?? null ) || ! is_string( $u['basedir'] ?? null )
				|| rtrim( $u['baseurl'], '/' ) !== $base . '/' . Policy::source( 'uploads' )
				|| ! is_dir( $dir ) || is_link( $dir ) || realpath( $dir ) !== $dir || realpath( $u['basedir'] ) !== $dir ) {
				return false;
			}
		}
		if ( isset( self::SLUGS[ $id ] ) ) {
			$root = realpath( ABSPATH );
			$r    = $root . '/' . Policy::source( $id );
			if ( ! is_dir( $r ) || realpath( $r ) !== $r || is_link( $r ) ) {
				return false;
			}
			if ( ! Policy::path_eligible( $id, $state['paths'][ $id ], $state ) ) {
				return false;
			}
		}
		return true;
	}
	/**
	 * No network or filesystem writes: a specific reason for an unavailable control.
	 *
	 * @param string $id Id.
	 * @param array  $state State.
	 * @return string
	 */
	public static function status( string $id, array $state ): string {
		if ( ! in_array( $id, self::ids(), true ) || Policy::bypass() ) {
			return 'restricted';
		}
		if ( isset( self::SLUGS[ $id ] ) && ! Policy::path_eligible( $id, $state['paths'][ $id ], $state ) ) {
			return 'path_conflict';
		}
		require_once __DIR__ . '/class-routedintegration.php';
		if ( RoutedIntegration::supported() ) {
			if ( ! in_array( $id, Policy::HOST, true ) && 'nginx' !== ServerDetection::current() ) {
				return 'host_layout';
			}
			if ( Policy::has_server_block( $state ) && ServerDetection::current() !== ( $state['provider'] ?? '' ) && ( $state['managed'] || $state['plugin_paths'] ) ) {
				return 'drift';
			}
			return self::standard( $id, $state ) ? 'available' : 'asset_layout';
		}
		if ( isset( $state['provider'] ) || self::root() === null ) {
			return 'host_layout';
		}
		$path = self::path();
		if ( null === $path ) {
			return 'host_file';
		}
		if ( ! self::standard( $id, $state ) ) {
			return 'asset_layout';
		}
		$raw = self::read( $path );
		if ( null === $raw ) {
			return 'host_file';
		}
		return self::region( $raw ) !== null ? 'available' : 'drift';
	}
	/**
	 * Supports.
	 *
	 * @param string $id Id.
	 * @param array  $state State.
	 * @return bool
	 */
	public static function supports( string $id, array $state ): bool {
		return self::status( $id, $state ) === 'available';
	}
	/**
	 * Inspect the complete managed section, including commented drafts.
	 * Missing, modified and ambiguous sections require distinct handling.
	 *
	 * @param array $state Expected policy.
	 * @return string
	 */
	public static function ownership( array $state ): string {
		require_once __DIR__ . '/interface-serverintegration.php';
		$path = self::path();
		$raw  = null === $path ? null : self::read( $path );
		if ( null === $raw ) {
			return ServerIntegration::UNAVAILABLE;
		}
		$region = self::region( $raw );
		if ( null === $region ) {
			return ServerIntegration::AMBIGUOUS;
		}
		if ( '' === $region['block'] ) {
			return ServerIntegration::ABSENT;
		}
		return self::confirmed( $raw, $state, true ) ? ServerIntegration::MATCHED : ServerIntegration::CHANGED;
	}

	/**
	 * Matches.
	 *
	 * @param array $state State.
	 * @param bool  $drafts Drafts.
	 * @return bool
	 */
	public static function matches( array $state, bool $drafts = true ): bool {
		if ( isset( $state['provider'] ) ) {
			return self::present( $state, $drafts );
		}
		if ( ! Policy::has_server_block( $state ) ) {
			return true;
		}
		$path = self::path();
		if ( null === $path ) {
			return false;
		}
		$raw = self::read( $path );
		return null !== $raw && self::confirmed( $raw, $state, $drafts );
	}
	/**
	 * Present.
	 *
	 * @param array $state State.
	 * @param bool  $drafts Drafts.
	 * @return bool
	 */
	public static function present( array $state, bool $drafts = true ): bool {
		if ( isset( $state['provider'] ) ) {
			require_once __DIR__ . '/class-routedintegration.php';
			return ServerDetection::current() === $state['provider'] && RoutedIntegration::supported() && Policy::has_server_block( $state );
		}
		if ( ! Policy::has_server_block( $state ) ) {
			return false;
		}
		$root = realpath( ABSPATH );
		if ( false === $root ) {
			return false;
		}
		$raw = self::read( $root . '/.htaccess' );
		return null !== $raw && self::confirmed( $raw, $state, $drafts );
	}
	/**
	 * Replace.
	 *
	 * @param string $path Path.
	 * @param string $before Before.
	 * @param string $after After.
	 * @return bool
	 */
	private static function replace( string $path, string $before, string $after ): bool {
		if ( strlen( $after ) > self::MAX || self::read( $path ) !== $before ) {
			return false;
		}
		// Atomic same-directory replacement, exact original ownership and mode.
		// Never create a persistent or web-readable backup of host configuration.
		$mode  = fileperms( $path );
		$owner = fileowner( $path );
		$group = filegroup( $path );
		if ( ! is_int( $mode ) || ! is_int( $owner ) || ! is_int( $group ) ) {
			return false;
		}
		$temp = dirname( $path ) . '/.htaccess.wpi-' . bin2hex( random_bytes( 16 ) );
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen, WordPress.PHP.NoSilencedErrors.Discouraged -- Exclusive creation of a random same-directory temporary file; WP_Filesystem::put_contents opens for truncation and cannot reserve a new path exclusively. Open the verified native path/descriptor; failure is handled by the existing restricted/unavailable path, not emitted as a host-path warning.
		$fp = @fopen( $temp, 'xb' );
		if ( false === $fp ) {
			return false;
		}
		self::$temps[] = $temp;
		$ok            = false;
		try {
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_chmod, WordPress.PHP.NoSilencedErrors.Discouraged -- Make the exclusively opened temporary file private before writing any host configuration; do not chmod the host file. Set the required permissions on the verified temporary rule file; failure aborts the guarded operation without exposing paths.
			if ( ! @chmod( $temp, 0600 ) || fileowner( $temp ) !== $owner || filegroup( $temp ) !== $group ) {
				return false;
			}
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Write only to the same exclusively opened descriptor and require complete byte count and flush before replacement.
			if ( fwrite( $fp, $after ) !== strlen( $after ) || ! fflush( $fp ) ) {
				return false;
			}
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close the exclusive, flushed local stream before atomic replacement.
			fclose( $fp );
			$fp = null;
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_chmod, WordPress.PHP.NoSilencedErrors.Discouraged -- Restore the exact existing host file mode on the new temporary file only, immediately before atomic replacement. Set the required permissions on the verified temporary rule file; failure aborts the guarded operation without exposing paths.
			if ( self::read( $path ) !== $before || ! @chmod( $temp, $mode & 0777 ) ) {
				return false;
			}
            // phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename, WordPress.PHP.NoSilencedErrors.Discouraged -- Same-directory atomic replacement is required; WP_Filesystem_Direct::move(overwrite=true) deletes the original first and can fall back to copy. Atomic replacement of the verified server-rule file; boolean failure is checked and recovery remains in effect without exposing paths.
			$ok = @rename( $temp, $path );
			return $ok && self::read( $path ) === $after;
		} finally {
			if ( is_resource( $fp ) ) {
                // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close the exclusive stream even on failure.
				fclose( $fp );
			}
			if ( ! $ok && is_file( $temp ) && ! is_link( $temp ) ) {
                // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink, WordPress.PHP.NoSilencedErrors.Discouraged -- Clean only our exact temporary file; wp_delete_file applies a filter that can redirect the deletion to another path. Remove only the verified disposable/owned file; failure is checked where required for correctness, or cleanup is best-effort, without exposing paths.
				@unlink( $temp );
			}
		}
	}
	/**
	 * Request.
	 *
	 * @param string $relative Relative.
	 * @return array|null
	 */
	private static function request( string $relative ): ?array {
		if ( '' !== self::$preview ) {
			$relative = RoutedIntegration::preview( $relative, self::$preview );
		}
		$url = home_url( '/' . $relative );
		$r   = wp_safe_remote_get(
			$url,
			array(
				'timeout'             => 4,
				'redirection'         => 0,
				'sslverify'           => true,
				'limit_response_size' => 65536,
				'headers'             => array(
					'Cache-Control' => 'no-cache, no-store',
					'Pragma'        => 'no-cache',
				),
				'cookies'             => array(),
			)
		);
		if ( is_wp_error( $r ) ) {
			return null;
		}
		return array(
			'guard' => wp_remote_retrieve_header( $r, 'x-site-internals-guard' ),
			'code'  => (int) wp_remote_retrieve_response_code( $r ),
			'body'  => wp_remote_retrieve_body( $r ),
			'type'  => strtolower( (string) wp_remote_retrieve_header( $r, 'content-type' ) ),
		);
	}
	/**
	 * Write probe.
	 *
	 * @param string $relative Relative.
	 * @param string $body Body.
	 * @return bool
	 */
	private static function write_probe( string $relative, string $body ): bool {
		$root = realpath( ABSPATH );
		$file = $root . DIRECTORY_SEPARATOR . str_replace( '/', DIRECTORY_SEPARATOR, $relative );
		if ( realpath( dirname( $file ) ) !== dirname( $file ) || file_exists( $file ) || is_link( $file ) ) {
			return false;
		}
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen, WordPress.PHP.NoSilencedErrors.Discouraged -- Disposable site-route probe must exclusively create a previously nonexistent file, never overwrite a site asset. Open the verified native path/descriptor; failure is handled by the existing restricted/unavailable path, not emitted as a host-path warning.
		$fp = @fopen( $file, 'xb' );
		if ( false === $fp ) {
			return false;
		}
		self::$temps[] = $file;
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite, PluginCheck.CodeAnalysis.WriteFile.ABSPATHDetected -- Explicit, bounded, inert disposable probe at the exact public server route being verified; never user data, core files or persistent storage.
		$ok = fwrite( $fp, $body ) === strlen( $body );
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close the same exclusive probe stream before HTTP verification.
		fclose( $fp );
		return $ok;
	}
	/**
	 * Cleanup.
	 */
	private static function cleanup(): void {
		foreach ( array_reverse( self::$temps ) as $p ) {
			if ( is_link( $p ) ) {
				continue;
			}
			if ( is_file( $p ) ) {
                // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink, WordPress.PHP.NoSilencedErrors.Discouraged -- Delete only the exact disposable file created by this request, without a path-changing deletion filter. Remove only the verified disposable/owned file; failure is checked where required for correctness, or cleanup is best-effort, without exposing paths.
				@unlink( $p );
			} elseif ( is_dir( $p ) ) {
                // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir, WordPress.PHP.NoSilencedErrors.Discouraged -- Remove only our empty probe directory; never recursive deletion. Remove only the verified owned empty directory; failure follows the existing cleanup/recovery policy without exposing host paths.
				@rmdir( $p );
			}
		}
		self::$temps = array();
	}
	/**
	 * Good.
	 *
	 * @param array|null $r R.
	 * @param string     $body Body.
	 * @return bool
	 */
	private static function good( ?array $r, string $body ): bool {
		return null !== $r && 200 === $r['code'] && hash_equals( $body, $r['body'] );}
	/**
	 * Denied.
	 *
	 * @param array|null $r R.
	 * @return bool
	 */
	private static function denied( ?array $r ): bool {
		return null !== $r && in_array( $r['code'], array( 403, 404 ), true );}

	/**
	 * Both the original URL and its alias must retain the expected bytes and type.
	 *
	 * @param array|null $response Public response.
	 * @param string     $body     Expected static resource.
	 * @param array      $types    Allowed MIME types.
	 * @return bool
	 */
	private static function asset_matches( ?array $response, string $body, array $types ): bool {
		return self::good( $response, $body ) && in_array( trim( explode( ';', $response['type'] )[0] ), $types, true );
	}

	/**
	 * A missing probe or an error page showing the sample cannot prove denial.
	 *
	 * @param array|null $response Directory or synthetic backup response.
	 * @param array      $plan     Inert probe and expected marker.
	 * @return bool
	 */
	private static function verified_denial( ?array $response, array $plan ): bool {
		if ( ! self::denied( $response ) || false !== strpos( $response['body'], $plan['body'] ) ) {
			return false;
		}
		$listing = '' !== $plan['sibling'];
		$file    = explode( '?', $listing ? $plan['sibling'] : $plan['test'] )[0];
		if ( $listing && false !== strpos( $response['body'], basename( $file ) ) ) {
			return false;
		}
		return self::read( realpath( ABSPATH ) . DIRECTORY_SEPARATOR . str_replace( '/', DIRECTORY_SEPARATOR, $file ) ) === $plan['body'];
	}

	/**
	 * Verify the uploads rule on a fresh filename after each delayed retry.
	 * A cache may reuse a previous path even when the query string changes.
	 *
	 * @param array $plan Inert probe and two known-good public controls.
	 * @return string Result code only. Never return response contents or paths.
	 */
	private static function verify_uploads( array $plan ): string {
		// Try PHP only in the authorized upload transaction. Use a fresh directory
		// first so a cached negative per-directory lookup cannot establish success.
		$ini = false;
		if ( in_array( PHP_SAPI, array( 'fpm-fcgi', 'cgi-fcgi', 'litespeed' ), true ) ) {
			require_once __DIR__ . '/class-uploadini.php';
			require_once dirname( __DIR__ ) . '/Support/class-serverdetection.php';
			if ( in_array( ServerDetection::current(), array( 'nginx', 'litespeed', 'openlitespeed' ), true ) && UploadIni::stage() ) {
				$dir  = Policy::source( 'uploads' ) . '/wpi-probe-' . bin2hex( random_bytes( 12 ) );
				$path = realpath( ABSPATH ) . '/' . $dir;
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_mkdir -- A fresh probe directory must fail on collision. wp_mkdir_p also succeeds for pre-existing directories.
				if ( @mkdir( $path, 0755 ) ) {
					self::$temps[] = $path;
					$child         = $dir . '/' . bin2hex( random_bytes( 12 ) ) . '.php';
					if ( self::write_probe( $child, $plan['body'] ) ) {
						$response = self::request( $child );
						$ini      = $response && 403 === $response['code'] && hash( 'sha256', basename( $child ) ) === $response['guard']
							&& false === strpos( $response['body'], $plan['body'] ) && self::read( realpath( ABSPATH ) . '/' . $child ) === $plan['body'];
					}
				}
				if ( ! $ini && ! UploadIni::rollback() ) {
					return 'recovery';
				}
			}
		}
		$failure  = 'upload_network';
		$deadline = microtime( true ) + 12;
		$root     = realpath( ABSPATH ) . '/';
		$waits    = array( 0, 700000, 1400000, 2400000 );
		// A fresh child proves the handler. Recheck the root only after every
		// worker has had a full cache lifetime, without sleeping in an admin POST.
		if ( $ini && (int) ini_get( 'user_ini.cache_ttl' ) > 0 ) {
			foreach ( array( 'control', 'sibling' ) as $key ) {
				if ( ! self::good( self::request( $plan[ $key ] ), $plan['body'] ) ) {
					return 'control_unverified';
				}
			}
			return 'saved';
		}
		foreach ( $waits as $attempt => $delay ) {
			// Leave room for one full HTTP timeout. Never retry a settings write.
			if ( microtime( true ) + $delay / 1000000 + 4 > $deadline ) {
				break;
			}
			while ( $delay > 0 ) {
				$chunk = min( $delay, 800000 );
				usleep( $chunk );
				$delay -= $chunk;
			}
			$token = bin2hex( random_bytes( 12 ) );
			$file  = Policy::source( 'uploads' ) . '/wpi-probe-' . $token . '.php';
			if ( ! self::write_probe( $file, $plan['body'] ) ) {
				return 'upload_probe';
			}
			$test = self::request( $file . '?wpi_probe=' . $token );
			// A missing or replaced file can also produce a misleading 404.
			if ( self::read( str_replace( '/', DIRECTORY_SEPARATOR, $root . $file ) ) !== $plan['body'] ) {
				return 'upload_probe';
			}
			if ( null === $test || $test['code'] < 100 || $test['code'] > 599 ) {
				$failure = 'upload_network';
			} elseif ( false !== strpos( $test['body'], $plan['body'] ) ) {
				$failure = 'upload_served';
			} elseif ( $ini && ( 403 !== $test['code'] || hash( 'sha256', basename( $file ) ) !== $test['guard'] ) ) {
				$failure = 'upload_check_error';
			} elseif ( ! self::denied( $test ) ) {
				$failure = 'upload_http_' . $test['code'];
			} else {
				$failure = 'control_unverified';
				$suffix  = '&wpi_retry=' . $attempt;
				foreach ( array( 'control', 'sibling' ) as $key ) {
					if ( microtime( true ) + 4 > $deadline || ! self::good( self::request( $plan[ $key ] . $suffix ), $plan['body'] ) ) {
						continue 2;
					}
				}
				return 'saved';
			}
		}
		return $failure;
	}

	/**
	 * Confirm both the PHP guard and normal static delivery without a signed preview.
	 *
	 * @param array $state Current security policy.
	 */
	public static function confirm_upload_ini( array $state ): bool {
		if ( ! self::standard( 'upload_execution', $state ) || ! Policy::root_layout() || ! Policy::https() ) {
			return false;
		}
		register_shutdown_function( array( self::class, 'recover' ) );
		try {
			$plan = self::plan( 'upload_execution', $state );
			if ( ! $plan || isset( $plan['error'] ) ) {
				return false;
			}
			for ( $i = 0; $i < 2; ++$i ) {
				$file = Policy::source( 'uploads' ) . '/wpi-probe-' . bin2hex( random_bytes( 12 ) ) . '.php';
				if ( ! self::write_probe( $file, $plan['body'] ) ) {
					return false;
				}
				$test = self::request( $file );
				if ( ! $test || 403 !== $test['code'] || hash( 'sha256', basename( $file ) ) !== $test['guard']
					|| false !== strpos( $test['body'], $plan['body'] ) || self::read( realpath( ABSPATH ) . '/' . $file ) !== $plan['body'] ) {
					return false;
				}
			}
			return self::good( self::request( $plan['sibling'] ), $plan['body'] );
		} finally {
			self::cleanup();
		}
	}

	/** A disposable probe validates a specific route, not every server path.
	 * Only the explicit toggle triggers requests. No credentials or real
	 * sensitive file content are requested. */
	/**
	 * Prefer static asset directories before large libraries or vendor trees.
	 * Bounded local inventory only; never traverse symlinks or write plugin files.
	 *
	 * @param string $dir Dir.
	 * @return array
	 */
	private static function plugin_candidates( string $dir ): array {
		$queue = array();
		foreach ( array( 'assets/css', 'assets/js', 'assets/client/blocks', 'assets/client', 'assets', 'css', 'js', 'build', 'dist', 'public', 'static' ) as $name ) {
			$path = $dir . '/' . $name;
			if ( is_dir( $path ) && realpath( $path ) === $path && ! is_link( $path ) ) {
				$queue[] = $path;
			}
		}
		$queue[] = $dir;
		$seen    = array();
		$files   = array();
		$groups  = array();
		$visited = 0;
		while ( $queue && $visited < 1600 ) {
			if ( count( $files ) >= 32 ) {
				break;}
			$path = array_shift( $queue );
			if ( isset( $seen[ $path ] ) || realpath( $path ) !== $path || is_link( $path ) ) {
				continue;
			}
			$seen[ $path ] = true;
			$in_directory  = 0;
			$found_here    = 0;
			try {
				$iterator = new \FilesystemIterator( $path, \FilesystemIterator::SKIP_DOTS );
				foreach ( $iterator as $item ) {
					if ( ++$visited > 1600 || ++$in_directory > 256 || count( $files ) >= 32 ) {
						break;
					}
					if ( $item->isLink() ) {
						continue;
					}
					$full     = $item->getPathname();
					$relative = substr( $full, strlen( $dir ) + 1 );
					if ( ! preg_match( '~\A(?:[A-Za-z0-9_-]+(?:\.[A-Za-z0-9_-]+)*/)*[A-Za-z0-9_-]+(?:\.[A-Za-z0-9_-]+)*\z~D', $relative ) || preg_match( '~\.(?:php[0-9]*|phtml|phar|cgi|pl|asp[x]?)(?:[./]|$)~i', $relative ) ) {
						continue;
					}
					if ( $item->isDir() ) {
						if ( substr_count( $relative, '/' ) < 7 && count( $queue ) < 160 && ! isset( $seen[ $full ] ) ) {
							$queue[] = $full;
						}
						continue;
					}
					if ( ! $item->isFile() || realpath( $full ) !== $full || $item->getSize() < 1 || $item->getSize() >= 65536 || ! preg_match( '/\.(css|js|mjs)$/i', $relative, $m ) ) {
						continue;
					}
					if ( $found_here >= 8 || isset( $files[ $relative ] ) ) {
						continue;
					}
					++$found_here;
					$files[ $relative ] = strtolower( $m[1] ) === 'css' ? array( 'text/css' ) : array( 'text/javascript', 'application/javascript', 'application/x-javascript' );
					$groups[ $path ][]  = $relative;
				}
			} catch ( \UnexpectedValueException $error ) {
				continue;}
		}
		// Give each discovered asset directory a chance within the HTTP budget.
		$ordered = array();
		for ( $index = 0;$index < 8;$index++ ) {
			foreach ( $groups as $group ) {
				if ( isset( $group[ $index ] ) ) {
					$ordered[ $group[ $index ] ] = $files[ $group[ $index ] ];
				}
			}
		}
		return $ordered;
	}
	/**
	 * Verify one bounded, already-public stylesheet or script.
	 *
	 * @param string $folder Folder.
	 * @param array  $next Next.
	 * @return array|null
	 */
	private static function plugin_plan( string $folder, array $next ): ?array {
		$entry = $next['plugin_paths'][ $folder ] ?? null;
		if ( ! $entry ) {
			return null;
		}
		$source = Policy::source( 'plugins' ) . '/' . $folder;
		$dir    = realpath( ABSPATH ) . '/' . $source;
		$token  = bin2hex( random_bytes( 12 ) );
		$files  = self::plugin_candidates( $dir );
		if ( ! $files ) {
			return array( 'error' => 'asset_discovery' );
		}
		$requests = 0;
		foreach ( $files as $relative => $types ) {
			if ( ++$requests > 6 ) {
				break;
			}
			$original = self::request( $source . '/' . $relative . '?wpi_probe=before-' . $token );
			if ( ! $original || 200 !== $original['code'] || '' === $original['body'] || strlen( $original['body'] ) >= 65536 || ! in_array( trim( explode( ';', $original['type'] )[0] ), $types, true ) ) {
				continue;
			}
			// Do not take over a URL already serving content or a denied route.
			$before = self::request( $entry['path'] . '/' . $relative . '?wpi_probe=before-' . $token );
			if ( ! $before ) {
				return array( 'error' => 'alias_preflight_network' );
			}
			if ( 404 !== $before['code'] ) {
				return array( 'error' => 'alias_preflight_claimed' );
			}
			return array(
				'control' => $source . '/' . $relative . '?wpi_probe=after-' . $token,
				'body'    => $original['body'],
				'test'    => $entry['path'] . '/' . $relative . '?wpi_probe=' . $token,
				'expect'  => 'match',
				'compare' => $original['body'],
				'sibling' => '',
				'types'   => $types,
			);
		}
		return array( 'error' => 'asset_original_unverified' );
	}
	/**
	 * Plan.
	 *
	 * @param string $id Id.
	 * @param array  $next Next.
	 * @return array|null
	 */
	private static function plan( string $id, array $next ): ?array {
		if ( strpos( $id, 'plugin:' ) === 0 ) {
			return self::plugin_plan( substr( $id, 7 ), $next );
		}
		$token   = bin2hex( random_bytes( 12 ) );
		$body    = '.wpi-probe-' . $token . '{color:inherit}';
		$control = 'wpi-probe-' . $token . '.css';
		$test    = '';
		$expect  = 'deny';
		$compare = $body;
		$sibling = '';
		if ( ! self::write_probe( $control, $body ) ) {
			return null;
		}
		{
		if ( isset( self::SLUGS[ $id ] ) ) {
			$source = Policy::source( $id );
			if ( 'includes' === $id || 'plugins' === $id ) {
				// Use real, small, already-public CSS. No write to core or
				// the plugin directory, no truncated dashicons comparison.
				$relative = 'includes' === $id ? 'css/buttons.min.css' : basename( dirname( __DIR__, 2 ) ) . '/assets/css/uibms-custom.css';
				$original = self::request( $source . '/' . $relative . '?wpi_probe=' . $token );
				if ( ! $original || 200 !== $original['code'] || '' === $original['body'] || strlen( $original['body'] ) >= 65536 || strpos( $original['type'], 'text/css' ) !== 0 ) {
					return null;
				}
				$compare = $original['body'];
			} else {
				$relative = 'wpi-probe-' . $token . '.css';
				if ( ! self::write_probe( $source . '/' . $relative, $body ) || ! self::good( self::request( $source . '/' . $relative . '?wpi_probe=' . $token ), $body ) ) {
					return null;
				}
			}
			// Like individual plugin mappings, never claim a route already serving
			// content. Use a distinct query from the post-activation request.
			$before = self::request( $next['paths'][ $id ] . '/' . $relative . '?wpi_probe=before-' . $token );
			if ( ! $before ) {
				return array( 'error' => 'alias_preflight_network' );
			}
			if ( 404 !== $before['code'] ) {
				return array( 'error' => 'alias_preflight_claimed' );
			}
			// Confirm that the original still works once the new route is live.
			$sibling = $source . '/' . $relative;
			$test    = $next['paths'][ $id ] . '/' . $relative . '?wpi_probe=' . $token;
			$expect  = 'match';
		} elseif ( 'directory_listing' === $id ) {
			$dir  = 'wpi-probe-' . $token;
			$path = realpath( ABSPATH ) . '/' . $dir;
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_mkdir, WordPress.PHP.NoSilencedErrors.Discouraged -- Exclusive unique probe directory: wp_mkdir_p returns success for an existing directory, which must not be claimed for cleanup. Create the guarded private/owned directory; failure is checked against the required directory state without exposing paths.
			if ( ! @mkdir( $path, 0755 ) ) {
				return null;
			}
			self::$temps[] = $path;
			if ( ! self::write_probe( $dir . '/marker.css', $body ) || ! self::good( self::request( $dir . '/marker.css' ), $body ) ) {
				return null;
			}
			$test    = $dir . '/';
			$sibling = $dir . '/marker.css';
		} elseif ( 'upload_execution' === $id ) {
			// Only create a PHP-shaped file once the deny rule is in place.
			$sibling = Policy::source( 'uploads' ) . '/wpi-probe-' . $token . '.css';
			if ( ! self::write_probe( $sibling, $body ) || ! self::good( self::request( $sibling ), $body ) ) {
				return null;
			}
		} elseif ( 'sensitive_files' === $id ) {
			// Synthetic non-secret backup-shaped filename only.
			$test = 'wp-config.wpi-' . $token . '.bak';
			if ( ! self::write_probe( $test, $body ) ) {
				return null;
			}
		}
		}
		if ( ! self::good( self::request( $control . '?wpi_probe=before-' . $token ), $body ) ) {
			return null;
		}
		if ( '' !== $test && strpos( $test, '?' ) === false ) {
			$test .= '?wpi_probe=' . $token;
		}
		return array(
			'control' => $control . '?wpi_probe=after-' . $token,
			'body'    => $body,
			'test'    => $test,
			'expect'  => $expect,
			'compare' => $compare,
			'sibling' => $sibling ? $sibling . '?wpi_probe=after-' . $token : '',
		);
	}
	/**
	 * Verify the same resources as the file writer before publishing a route.
	 *
	 * @param string   $id   Rule or plugin.
	 * @param array    $next Candidate state.
	 * @param int|null $owner Filesystem owner if independent permission checks pass.
	 * @return string
	 */
	public static function verify_routed( string $id, array $next, ?int &$owner = null ): string {
		if ( ! self::standard( $id, $next ) ) {
			return 'asset_layout';
		}
		register_shutdown_function( array( self::class, 'recover' ) );
		try {
			$plan = self::plan( $id, $next );
			if ( ! $plan || isset( $plan['error'] ) ) {
				return $plan['error'] ?? 'probe_preflight';
			}
			self::$preview = $id;
			if ( 'upload_execution' === $id ) {
				$result = self::verify_uploads( $plan );
				return 'upload_served' === $result && 'nginx' === ServerDetection::current() ? 'nginx_upload_served' : $result;
			}
			$test = self::request( $plan['test'] );
			if ( 'match' === $plan['expect'] ) {
				$types    = $plan['types'] ?? array( 'text/css' );
				$original = $plan['sibling'] ? $plan['sibling'] : $plan['control'];
				if ( ! self::asset_matches( self::request( $original ), $plan['compare'], $types ) ) {
					return 'control_unverified';
				}
				return self::asset_matches( $test, $plan['compare'], $types ) ? 'saved' : 'alias_unverified';
			}
			if ( ! self::good( self::request( $plan['control'] ), $plan['body'] )
				|| ( $plan['sibling'] && ! self::good( self::request( $plan['sibling'] ), $plan['body'] ) ) ) {
				return 'control_unverified';
			}
			if ( 'sensitive_files' === $id && 'nginx' === ServerDetection::current() && null !== $test && false !== strpos( $test['body'], $plan['body'] ) ) {
				// Prove access changes with no signed WordPress preview. The exact
				// disposable backup must be public, denied, then public again.
				self::$preview = '';
				$file          = realpath( ABSPATH ) . '/' . explode( '?', $plan['test'] )[0];
				$stat          = @lstat( $file );
				if ( ! $stat || 0100000 !== ( $stat['mode'] & 0170000 ) || 1 !== $stat['nlink']
					|| ! function_exists( 'chmod' ) || self::read( $file ) !== $plan['body']
					|| ! self::good( self::request( $plan['test'] . '&phase=public' ), $plan['body'] )
					// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_chmod -- Test local owner-only access on the verified disposable sample, independent of the WordPress filesystem transport.
					|| ! @chmod( $file, 0600 ) ) {
					return 'nginx_backup_served';
				}
				$denied = self::request( $plan['test'] . '&phase=private' );
				clearstatcache( true, $file );
				$now = @lstat( $file );
				if ( ! $now || $now['ino'] !== $stat['ino'] || $now['dev'] !== $stat['dev']
					|| 1 !== $now['nlink'] || 0100600 !== $now['mode'] || ! self::verified_denial( $denied, $plan )
					|| ! self::good( self::request( $plan['control'] . '&phase=private' ), $plan['body'] )
					// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_chmod -- Restore the verified local probe mode for the final public control request.
					|| self::read( $file ) !== $plan['body'] || ! @chmod( $file, $stat['mode'] & 0777 )
					|| ! self::good( self::request( $plan['test'] . '&phase=restored' ), $plan['body'] ) ) {
					return 'nginx_backup_served';
				}
				$owner = $stat['uid'];
				return 'saved';
			}
			return self::verified_denial( $test, $plan ) ? 'saved' : 'verification_failed';
		} finally {
			self::$preview = '';
			self::cleanup();
		}
	}

	/**
	 * Change.
	 *
	 * @param array  $old Old.
	 * @param array  $next Next.
	 * @param string $id Id.
	 * @param bool   $enable Enable.
	 * @return string
	 */
	public static function change( array $old, array $next, string $id, bool $enable ): string {
		$path = self::path();
		if ( null === $path ) {
			return 'restricted';
		}
		$raw = self::read( $path );
		if ( null === $raw ) {
			return 'restricted';
		}
		$region = self::region( $raw );
		if ( null === $region ) {
			return 'drift';
		}
		// The submitted settings are authoritative for our marker alone.
		// An absent complete marker can be rebuilt on an explicit save;
		// never modify or reorder any unmarked or third-party directives.
		require_once dirname( __DIR__ ) . '/Support/class-serverdetection.php';
		$block = self::block( $next, 'litespeed' === ServerDetection::current() );
		if ( '' === $region['block'] && ! Policy::has_server_block( $old ) && '' === $block ) {
			return 'saved';
		}
		$updated = $region['before'] . $block . $region['after'];
		if ( $updated === $raw && ! $enable ) {
			return 'saved';
		}
		if ( ( '' !== $block && ! ContentLayout::matches( rtrim( (string) get_option( 'home' ), '/' ) ) ) || ( $enable && ! self::standard( $id, $next ) ) ) {
			return 'asset_layout';
		}
		register_shutdown_function( array( self::class, 'recover' ) );
		try {
			$plan = $enable ? self::plan( $id, $next ) : null;
			if ( $enable && ! $plan ) {
				return 'probe_preflight';
			}
			if ( $enable && isset( $plan['error'] ) ) {
				return $plan['error'];
			}
			if ( $updated !== $raw ) {
				self::$pending = array( $path, $raw, $updated );
				if ( ! self::replace( $path, $raw, $updated ) ) {
					return self::rollback() ? 'rule_write' : 'recovery';
				}
			} elseif ( self::read( $path ) !== $raw ) {
				return 'rule_write';
			}
			// Staging comments or removing active rules requires no HTTP.
			if ( ! $enable ) {
				return 'saved';
			}
			if ( 'upload_execution' === $id ) {
				$result = self::verify_uploads( $plan );
				if ( 'saved' === $result && self::read( $path ) !== $updated ) {
					$result = 'rule_write';
				}
				if ( 'saved' !== $result && ! self::rollback() ) {
					return 'recovery';
				}
				return $result;
			}
			// LiteSpeed/Apache may observe a rewritten .htaccess after a short
			// delay. Only retry bounded, anonymous GET verification, never the
			// settings mutation; unique queries avoid stale intermediary caches.
			$ok      = false;
			$failure = 'control_unverified';
			for ( $attempt = 0;$attempt < 2;$attempt++ ) {
				if ( $attempt ) {
					usleep( 700000 );
				}
				$suffix  = '&wpi_retry=' . $attempt;
				$control = self::request( $plan['control'] . $suffix );
				$ok      = self::good( $control, $plan['body'] );
				$mapping = 'match' === $plan['expect'];
				$types   = $plan['types'] ?? array( 'text/css' );
				if ( $ok && '' !== $plan['sibling'] ) {
					$original = self::request( $plan['sibling'] . $suffix );
					$ok       = $mapping ? self::asset_matches( $original, $plan['compare'], $types ) : self::good( $original, $plan['body'] );
				} elseif ( $ok && $mapping ) {
					// An individual plugin uses its original asset as the control.
					$ok = self::asset_matches( $control, $plan['compare'], $types );
				}
				if ( ! $ok ) {
					$failure = 'control_unverified';
					continue;}
				$test = self::request( $plan['test'] . $suffix );
				$ok   = $mapping ? self::asset_matches( $test, $plan['compare'], $types ) : self::verified_denial( $test, $plan );
				if ( $ok ) {
					break;
				}
				$failure = 'match' === $plan['expect'] ? ( null === $test ? 'alias_network' : ( 404 === $test['code'] ? 'alias_not_found' : ( 403 === $test['code'] ? 'alias_denied' : 'alias_unverified' ) ) ) : 'verification_failed';
			}
			if ( ! $ok ) {
				return self::rollback() ? $failure : 'recovery';
			}
			// Keep the exact preimage until Policy confirms its DB option write.
			return 'saved';
		} catch ( \Throwable $error ) {
			$failure = 'upload_execution' === $id && $enable ? 'upload_check_error' : 'verification_failed';
			return self::rollback() ? $failure : 'recovery';} finally {
			self::cleanup();}
	}
	/**
	 * Commit.
	 */
	public static function commit(): void {
		self::$pending = null;}
	/**
	 * Rollback.
	 *
	 * @return bool
	 */
	public static function rollback(): bool {
		if ( null === self::$pending ) {
			return true;
		}
		list($path, $before, $after) = self::$pending;
		$raw                         = self::read( $path );
		if ( $raw === $before ) {
			self::$pending = null;
			return true;}
		if ( $raw === $after && self::replace( $path, $after, $before ) ) {
			self::$pending = null;
			return true;}
		// A different plugin may have written outside our marker after the
		// replacement. Restore our exact preimage without reverting its work.
		if ( null !== $raw ) {
			$current = self::region( $raw );
			$prior   = self::region( $before );
			$written = self::region( $after );
			if ( null !== $current && null !== $prior && null !== $written ) {
				if ( $current['block'] === $prior['block'] ) {
					self::$pending = null;
					return true;}
				if ( '' !== $written['block'] && $current['block'] === $written['block'] ) {
					$restored = $current['before'] . $prior['block'] . $current['after'];
					if ( self::replace( $path, $raw, $restored ) ) {
						self::$pending = null;
						return true;}
				}
			}
		}
		return false;
	}
	/**
	 * Recover.
	 */
	public static function recover(): void {
		try {
			self::rollback();
			self::cleanup();
		} catch ( \Throwable $error ) {
			/* Non-fatal fallback; keep caller resilient. */ unset( $error ); }}
	/**
	 * Check the actual local rules before the separate module is turned off.
	 *
	 * @return bool Whether no active owned directives were found.
	 */
	public static function module_can_stop(): bool {
		$root = realpath( ABSPATH );
		if ( false === $root || ! is_readable( $root ) ) {
			return false;
		}
		$path = $root . '/.htaccess';
		if ( ! file_exists( $path ) && ! is_link( $path ) ) {
			return true;
		}
		$raw    = self::read( $path );
		$region = null === $raw ? null : self::region( $raw );
		return null !== $region && array() === self::directives( $region['block'], false );
	}

	/**
	 * Lifecycle removal is local only, no live probes or resetting third-party rules.
	 *
	 * @param array $state State.
	 * @return bool
	 */
	public static function deactivate( array $state ): bool {
		$permissions = null;
		if ( isset( $state['sensitive_modes'] ) ) {
			require_once __DIR__ . '/class-sensitivepermissions.php';
			$permissions = new SensitivePermissions();
			if ( ! $permissions->restore( $state['sensitive_modes'] ) ) {
				$permissions->rollback();
				return false;
			}
		}
		if ( isset( $state['upload_ini'] ) ) {
			require_once __DIR__ . '/class-uploadini.php';
			$empty = array();
			if ( ! UploadIni::prepare( $state, $empty ) ) {
				if ( $permissions ) {
					$permissions->rollback();
				}
				return false;
			}
		}
		if ( ! isset( $state['provider'] ) && Policy::has_server_block( $state ) && ! self::remove_marker() ) {
			if ( isset( $state['upload_ini'] ) ) {
				UploadIni::rollback();
			}
			if ( $permissions ) {
				$permissions->rollback();
			}
			return false;
		}
		if ( isset( $state['upload_ini'] ) ) {
			UploadIni::commit();
		}
		if ( $permissions ) {
			$permissions->commit();
		}
		return true;
	}

	/**
	 * Remove the temporary verification marker.
	 */
	private static function remove_marker(): bool {
		// Lifecycle can be CLI/non-HTTPS. Remove only the uniquely marked
		// section, leaving WordPress and other writers' bytes untouched.
		$root = realpath( ABSPATH );
		if ( false === $root ) {
			return false;
		}
		$path = $root . '/.htaccess';
		$raw  = self::read( $path );
		if ( null === $raw ) {
			return false;
		}
		$region = self::region( $raw );
		if ( null === $region ) {
			return false;
		}
		if ( '' === $region['block'] ) {
			return true;
		}
		return self::replace( $path, $raw, $region['before'] . $region['after'] );
	}
}
