<?php
/**
 * Native inspection job store definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Inspector;

if ( ! defined( 'ABSPATH' )) {
exit;
}
require_once dirname( __DIR__ ) . '/Diagnostics/class-corereportstore.php';

/**
 * Native inspection job store class.
 */
final class NativeInspectionJobStore implements InspectionJobStore
{
    /**
     * Store.
     *
     * @var mixed
     */
    private $store;
    /**
     * Initialize the instance.
     *
     * @param mixed $db Db.
     */
    public function __construct( $db )
    {
 $this->store = new \UIBMS\WPInternals\Diagnostics\CoreReportStore( $db,false,false,false,false,true ); }
    /**
     * Exclusive.
     *
     * @param callable $work Work.
     * @return string
     */
    public function exclusive( callable $work ): string
    {
return $this->store->exclusive(
    function () use ( $work ) {
    return $work( $this );
    } 
); }
    /**
     * Read.
     *
     * @return array|null
     */
    public function read(): ?array {
 return $this->store->get( 'inspection_job' ); }
    /**
     * Begin reset.
     */
    public function begin_reset(): void {
        $this->store->put(
            'inspection_job',
            array(
            'schema' => 8,
            'state' => 'reset_pending',
             )
        );
        $this->store->put( 'quality_index',array() );
    }
    /**
     * Finish reset.
     */
    public function finish_reset(): void {
 $this->store->clear_inspection(); }
    /**
     * Write.
     *
     * @param array $job Job.
     */
    public function write( array $job ): void {
        if ( isset( $job['assessment'] ) && 'incomplete' === $job['state'] ) {
            $prior = $this->store->get( 'inspection_job' );
            if ( ($prior['token'] ?? '') !== $job['token'] || ($prior['state'] ?? '') === 'ready' ) {
                $file = $job['assessment']['file'];
                $key = QualityScore::storage_key( $file );
                $history = $this->store->get( $key );
                if ( null === $history ) {
                    $index = $this->store->get( 'quality_index' ) ?? array();
                    $history = $index[hash( 'sha256', $file )] ?? array();
                }
                $this->store->put( $key, QualityScore::remember_history( $history, $job['assessment'] ) );
            }
        }
        $this->store->put( 'inspection_job',$job );
    }
}
