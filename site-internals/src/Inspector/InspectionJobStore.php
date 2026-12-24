<?php
namespace UIBMS\WPInternals\Inspector;

if ( ! defined( 'ABSPATH' )) {
exit;
}
require_once dirname( __DIR__ ) . '/Diagnostics/CoreReportStore.php';

/** Single installation-scoped private claim; no findings/history persistence. */
interface InspectionJobStore
{
	/** Run under a nonblocking exclusive claim. Returns busy/restricted or callback state. */
	public function exclusive( callable $work ): string;
	public function read(): ?array;
	public function write( array $job ): void;
}

require_once __DIR__ . '/NativeInspectionJobStore.php';
