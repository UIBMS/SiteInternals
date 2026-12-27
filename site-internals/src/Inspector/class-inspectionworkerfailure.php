<?php
/**
 * Inspection worker failure definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Inspector;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Consistent bounded-progress failure codes; no diagnostic paths or source. */
final class InspectionWorkerFailure extends \RuntimeException {

	/**
	 * Reason.
	 *
	 * @var mixed
	 */
	private $reason;
	/**
	 * Initialize the instance.
	 *
	 * @param string $reason Reason.
	 */
	public function __construct( string $reason ) {
		$this->reason = in_array( $reason, array( 'unavailable', 'limited', 'unsupported', 'stale', 'failed' ), true ) ? $reason : 'failed';
		parent::__construct( 'Inspection worker ' . $this->reason );
	}
	/**
	 * Reason.
	 *
	 * @return string
	 */
	public function reason(): string {
		return $this->reason;}
}
