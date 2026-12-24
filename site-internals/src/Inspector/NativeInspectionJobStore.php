<?php
namespace UIBMS\WPInternals\Inspector;

if ( ! defined( 'ABSPATH' )) {
exit;
}
require_once dirname( __DIR__ ) . '/Diagnostics/CoreReportStore.php';

final class NativeInspectionJobStore implements InspectionJobStore
{
    private $store;
    public function __construct( $db )
    {
 $this->store = new \UIBMS\WPInternals\Diagnostics\CoreReportStore( $db,false,false,false,false,true ); }
    public function exclusive( callable $work ): string
    {
return $this->store->exclusive(
    function () use ( $work ) {
    return $work( $this );
    } 
); }
    public function read(): ?array {
 return $this->store->get( 'inspection_job' ); }
    public function beginReset(): void {
        $this->store->put(
            'inspection_job',
            array(
            'schema' => 8,
            'state' => 'reset_pending',
             )
        );
        $this->store->put( 'quality_index',array() );
    }
    public function finishReset(): void {
 $this->store->clearInspection(); }
    public function write( array $job ): void {
        if ( isset( $job['assessment'] ) && 'incomplete' === $job['state'] ) {
            $prior = $this->store->get( 'inspection_job' );
            if ( ($prior['token'] ?? '') !== $job['token'] || ($prior['state'] ?? '') === 'ready' ) {
                $index = $this->store->get( 'quality_index' ) ?? array();
                $this->store->put( 'quality_index',QualityScore::remember( $index,$job['assessment'] ) );
            }
        }
        $this->store->put( 'inspection_job',$job );
    }
}
