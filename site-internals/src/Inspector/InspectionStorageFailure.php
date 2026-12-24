<?php
namespace UIBMS\WPInternals\Inspector;

if ( ! defined( 'ABSPATH' )) {
exit;
}
require_once __DIR__ . '/InspectionReportFailure.php';

/** Stable administrator-facing fault categories; raw database errors never leave PHP. */
final class InspectionStorageFailure extends \RuntimeException
{
	private $reason;
	public function __construct( string $reason )
	{
		$this->reason = in_array( $reason,array('storage_retry','storage_database','storage_schema','storage_session','storage_report','storage_report_path','storage_report_lost','storage_report_io','storage_report_data','storage_rating','storage_permission','storage_cursor'),true ) ? $reason : 'storage_database';
		parent::__construct( 'Inspection ' . $this->reason );
	}
	public function reason(): string{
return $this->reason;}
	public static function report( \Throwable $e ): self
	{
return new self( $e instanceof InspectionReportFailure ? $e->reason() : 'storage_report' );}
	public static function database( string $message, int $number = 0 ): self
	{
        // Recognize only known transient MySQL/MariaDB conditions; never retry
        // access denial, unsupported SQL, missing tables or data-integrity errors.
        $temporary = in_array( $number,array(1205,1213,1927,2006,2013,2055),true ) ||
			preg_match( '/lock wait timeout exceeded|deadlock found|mysql server has gone away|lost connection to (?:mysql|mariadb) server|connection (?:was )?killed/i',$message ) === 1;
		return new self( $temporary ? 'storage_retry' : 'storage_database' );
	}
}
