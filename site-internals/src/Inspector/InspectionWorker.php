<?php
namespace UIBMS\WPInternals\Inspector;

if (!defined('ABSPATH')) exit;

/**
 * Internal trusted worker boundary, not a WordPress extension point.
 *
 * A real implementation must enforce the supplied ceilings independently,
 * prove a read-only sandbox, use a no-follow immutable private snapshot (no
 * target configuration, code execution, writes or network), and verify the
 * source manifest again after inspection. Neither the controller nor PHP
 * pathname checks can substitute for that isolation. Never accept a command,
 * executable, arbitrary path or worker from the HTTP request.
 */
interface InspectionWorker
{
    public function available(): bool;

    /** Return digest, files, bytes of a complete bounded source manifest. */
    public function snapshot(array $target, array $limits): array;

    /**
     * Inspect only the exact expected manifest, recheck it after processing.
     * Return digest, after_digest, files, bytes, findings, not_evaluated,
     * truncated, complete and php_files; findings may name both official
     * profiles when an identical diagnostic occurs in both. Findings are transient until PCI-06.
     */
    public function inspect(array $target, string $profile, array $manifest, array $limits): array;
}

/** Fail-closed sentinel for unavailable workers; no unsafe fallback. */
final class UnavailableWorker implements InspectionWorker
{
    public function available(): bool { return false; }
    public function snapshot(array $target, array $limits): array
    { throw new \RuntimeException('Inspection worker unavailable'); }
    public function inspect(array $target, string $profile, array $manifest, array $limits): array
    { throw new \RuntimeException('Inspection worker unavailable'); }
}
