<?php
/**
 * Inspection job store definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Inspector;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
require_once dirname( __DIR__ ) . '/Diagnostics/class-corereportstore.php';

/** Single installation-scoped private claim; no findings/history persistence. */
interface InspectionJobStore {

	/**
	 * Run under a nonblocking exclusive claim. Returns busy/restricted or callback state.
	 *
	 * @param callable $work Work.
	 * @return string
	 */
	public function exclusive( callable $work ): string;
	/**
	 * Read.
	 *
	 * @return array|null
	 */
	public function read(): ?array;
	/**
	 * Write.
	 *
	 * @param array $job Job.
	 */
	public function write( array $job ): void;
}

require_once __DIR__ . '/class-nativeinspectionjobstore.php';
