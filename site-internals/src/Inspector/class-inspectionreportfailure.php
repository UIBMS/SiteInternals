<?php
/**
 * Inspection report failure definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Inspector;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Fixed storage fault reasons; never expose filesystem paths or native warnings. */
final class InspectionReportFailure extends \RuntimeException {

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
		$this->reason = in_array( $reason, array( 'storage_report_path', 'storage_report_lost', 'storage_report_io', 'storage_report_data', 'storage_report_budget' ), true ) ? $reason : 'storage_report_data';
		parent::__construct( 'Inspection ' . $this->reason );
	}
	/**
	 * Reason.
	 *
	 * @return string
	 */
	public function reason(): string {
		return $this->reason;}
}
