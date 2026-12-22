<?php
namespace UIBMS\WPInternals\Inspector;

if (!defined('ABSPATH')) exit;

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

/** Consistent bounded-progress failure codes; no diagnostic paths or source. */
final class InspectionWorkerFailure extends \RuntimeException
{
    private $reason;
    public function __construct(string $reason)
    {
        $this->reason=in_array($reason,array('unavailable','limited','unsupported','stale','failed'),true)?$reason:'failed';
        parent::__construct('Inspection worker '.$this->reason);
    }
    public function reason(): string{return $this->reason;}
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

