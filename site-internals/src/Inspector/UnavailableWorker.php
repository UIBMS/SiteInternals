<?php
namespace UIBMS\WPInternals\Inspector;

if ( ! defined( 'ABSPATH' )) {
exit;
}

/** Fail-closed sentinel for unavailable workers; no unsafe fallback. */
final class UnavailableWorker implements InspectionWorker
{
	public function available(): bool {
 return false; }
	public function snapshot( array $target, array $limits ): array
	{
 throw new \RuntimeException( 'Inspection worker unavailable' ); }
	public function inspect( array $target, string $profile, array $manifest, array $limits ): array
	{
 throw new \RuntimeException( 'Inspection worker unavailable' ); }
}
