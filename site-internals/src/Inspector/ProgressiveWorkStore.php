<?php
namespace UIBMS\WPInternals\Inspector;

if ( ! defined( 'ABSPATH' )) {
exit;
}
require_once __DIR__ . '/InspectionJobStore.php';

/** Private per-inspection work rows. No source bytes or retained report history. */
interface ProgressiveWorkStore extends InspectionJobStore
{
	public function cleanup( string $token ): bool;
	public function append( string $token, int $kind, array $rows ): void;
	public function next( string $token, bool $verify, int $after = 0 ): ?array;
	public function update( string $token, int $id, array $entry, bool $done ): void;
	public function findings( string $token, string $filter, int $offset, int $size ): array;
}
