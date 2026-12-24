<?php
/**
 * Inspection worker definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Inspector;

if ( ! defined( 'ABSPATH' )) {
exit;
}

/**
 * Internal trusted worker boundary, not a WordPress extension point.
 *
 * Every implementation enforces independent ceilings and rechecks the manifest.
 * The original executable PHPCS engine requires its proven OS sandbox. The
 * separately named portable lexical worker never loads upstream engine or
 * target code/configuration; read-only PHP path/stat checks are not atomic
 * openat isolation. Neither mode may run target code, writes or network. Never accept a command,
 * executable, arbitrary path or worker from the HTTP request.
 */
interface InspectionWorker
{
	/**
	 * Available.
	 *
	 * @return bool
	 */
	public function available(): bool;

    /**
     * Return digest, files, bytes of a complete bounded source manifest.
     *
     * @param array $target Target.
     * @param array $limits Limits.
     * @return array
     */
    public function snapshot( array $target, array $limits ): array;

    /**
     * Inspect only the exact expected manifest, recheck it after processing.
     * Return digest, after_digest, files, bytes, findings, not_evaluated,
     * truncated, complete and php_files; findings may name both official
     * profiles when an identical diagnostic occurs in both. Findings are transient until PCI-06.
     *
     * @param array  $target Target.
     * @param string $profile Profile.
     * @param array  $manifest Manifest.
     * @param array  $limits Limits.
     * @return array
     */
    public function inspect( array $target, string $profile, array $manifest, array $limits ): array;
}

require_once __DIR__ . '/class-inspectionworkerfailure.php';
require_once __DIR__ . '/class-unavailableworker.php';
