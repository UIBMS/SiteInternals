<?php
namespace UIBMS\WPInternals\Inspector;

if ( ! defined( 'ABSPATH' )) {
exit;
}

/** Consistent bounded-progress failure codes; no diagnostic paths or source. */
final class InspectionWorkerFailure extends \RuntimeException
{
	private $reason;
	public function __construct( string $reason )
	{
		$this->reason = in_array( $reason,array('unavailable','limited','unsupported','stale','failed'),true ) ? $reason : 'failed';
		parent::__construct( 'Inspection worker ' . $this->reason );
	}
	public function reason(): string{
return $this->reason;}
}
