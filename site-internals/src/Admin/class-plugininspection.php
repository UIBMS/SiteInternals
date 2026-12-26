<?php
/**
 * Plugin inspection definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

if (!defined( 'ABSPATH' )) {
exit;
}
require_once __DIR__.'/class-pluginquality.php';
require_once dirname( __DIR__ ).'/Support/class-requestinput.php';
require_once dirname( __DIR__ ).'/Diagnostics/class-componentaccess.php';
require_once dirname( __DIR__ ).'/Inspector/class-inspectioncontroller.php';
require_once dirname( __DIR__ ).'/Inspector/class-progressiveinspectioncontroller.php';

use UIBMS\WPInternals\Diagnostics\ComponentAccess;
use UIBMS\WPInternals\Support\RequestInput;
use UIBMS\WPInternals\Support\InspectionPagination;
use UIBMS\WPInternals\Inspector\InspectionController;
use UIBMS\WPInternals\Inspector\InspectionTarget;
use UIBMS\WPInternals\Inspector\ProgressiveInspectionController;
use UIBMS\WPInternals\Inspector\ProgressivePortableWorker;
use UIBMS\WPInternals\Inspector\ParallelInspectionStore;
use UIBMS\WPInternals\Inspector\InspectionStorageFailure;
require_once dirname( __DIR__ ).'/Inspector/class-parallelinspectionstore.php';

/** Separate JSON endpoint; no maintenance mutation, page redesign or UI injection. */
final class PluginInspection
{
    /**
     * Nonce.
     *
     * @param string $op Op.
     * @param string $file File.
     * @param string $version Version.
     * @param string $profile Profile.
     * @param string $token Token.
     * @return string
     */
    public static function nonce(string $op,string $file,string $version,string $profile,string $token=''): string
    {
return 'wpi_plugin_inspect_'.hash( 'sha256',implode( "\n",array($op,$file,$version,$profile,$token) ) );}

    /**
     * Authenticated attachment, never a public filesystem URL.
     *
     * @param string $file File.
     * @param string $version Version.
     * @param string $token Token.
     */
    private static function download(string $file,string $version,string $token,string $format): void
    {
        global $wpdb;
        $stream=null;
        $meta = array();
        try {
            $store=new ParallelInspectionStore( $wpdb,$file );
            $result=$store->exclusive(
                function () use ($store,$file,$version,$token,&$stream,&$meta) {
                $job=$store->saved_report( $file,$version,(int) get_current_blog_id(),$token );
                if (!$job||!is_array( InspectionTarget::resolve( $file,$version ) )) {
                return 'expired';
                }
                $stream=$store->download_report( $job );
                $meta = array(
                    'plugin' => $file, 'version' => $version, 'profile' => 'native',
                    'complete' => false, 'truncated' => false,
                    'report_partial' => ! empty( $job['report_partial'] ),
                    'report_fault' => $job['report_fault'] ?? '',
                    'observed_total' => $job['observed_total'], 'php_files' => $job['php_files'],
                    'errors' => $job['errors'], 'warnings' => $job['warnings'],
                    'skipped' => $job['skipped'], 'unsafe' => $job['unsafe'], 'assessment' => $job['assessment'],
                );
                $meta['not_evaluated'] = array_merge( ProgressivePortableWorker::OMITTED, \UIBMS\WPInternals\Inspector\NativeStandards::EXCLUDED, \UIBMS\WPInternals\Inspector\NativeStandards::COSMETIC );
                if ( $job['skipped'] ) { $meta['not_evaluated'][] = 'PHP.files_not_evaluated_due_to_host_or_rule_limits'; }
                if ( $job['unsafe'] ) { $meta['not_evaluated'][] = 'Filesystem.unsupported_entries'; }
                // Preserve the established export summary fields alongside the full assessment.
                $a = $job['assessment'];
                $fields = array( 'quality_model'=>'model', 'php_version'=>'php', 'php_runtime'=>'php_runtime', 'rated_category_weight'=>'rated_weight', 'source_fingerprint'=>'fingerprint', 'standards_bundle'=>'bundle', 'grade'=>'grade', 'score'=>'score', 'security_review'=>'review', 'unresolved'=>'unknown', 'parser_rejections'=>'syntax', 'provisional'=>'provisional', 'score_is_upper_bound'=>'score_is_upper_bound', 'critical_security_review'=>'critical_review', 'review_deductions'=>'review_deductions', 'publishable'=>'publishable', 'inspection_coverage'=>'coverage', 'file_coverage'=>'file_coverage', 'coverage_families'=>'families', 'evaluated_families'=>'evaluated_families', 'raw_profile_observations'=>'raw_findings', 'duplicates_consolidated'=>'duplicates', 'documented_observations'=>'documented', 'rating_cap'=>'cap', 'finding_counts'=>'counts', 'limited_families'=>'limited_families', 'file_omissions'=>'omissions', 'declared_php_minimum'=>'php_minimum', 'selected_php_maximum'=>'php_maximum', 'declared_wordpress_minimum'=>'wp_minimum' );
                foreach ( $fields as $key => $field ) { $meta[$key] = $a[$field] ?? ''; }
                $meta['assessed_at'] = gmdate( 'Y-m-d\TH:i:s\Z', $a['time'] );
                foreach ( $a['marks'] as $key => $value ) { $meta['quality_' . $key] = $value ?? ''; }
                return 'ready';
                }
            );
            if ('ready' !== $result||!is_array( $stream )) {
wp_send_json_error( array('code'=>$result),409 );
return;}
        } catch (\Throwable $e) {
            if (is_resource( $stream['handle']??null )) {
                // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close the verified native stream.
                fclose( $stream['handle'] );
            }
            wp_send_json_error( array('code'=>$e instanceof InspectionStorageFailure?$e->reason():'inspection_internal'),503 );
return;
        }
        // Fixed safe filename; the plugin identity/version are validated by the request and do not enter headers.
        $formats = \UIBMS\WPInternals\Inspector\InspectionExport::FORMATS;
        $extension = 'markdown' === $format ? 'md' : $format;
        header( 'Content-Type: ' . $formats[$format] . '; charset=UTF-8' );
        header( 'Content-Disposition: attachment; filename="' . ( ! empty( $stream['partial'] ) ? 'plugin-inspection-partial.' : 'plugin-inspection.' ) . $extension . '"' );
        header( 'X-Content-Type-Options: nosniff' );
        if ( 'jsonl' === $format ) { header( 'Content-Length: '.(string) $stream['bytes'] ); }
        $left=$stream['bytes'];
$handle=$stream['handle'];
        try {
            if ( 'jsonl' !== $format ) {
                \UIBMS\WPInternals\Inspector\InspectionExport::stream( $handle, $left, $format, $meta, static function ( $chunk ) {
                    if ( connection_aborted() ) { throw new \RuntimeException( 'Export interrupted' ); }
                    // Attachment data was encoded for its exact output format.
                    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                    echo $chunk;
                } );
            } else {
            while ($left>0&&!connection_aborted()) {
                // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread -- Bounded reads of the verified private descriptor.
                $chunk=@fread( $handle,min( $left,65536 ) );
                if (!is_string( $chunk )||'' === $chunk) {
break;
                }$left-=strlen( $chunk );
                // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Raw JSONL attachment with fixed media type and no HTML execution.
                echo $chunk;
            }
            }
        } catch ( \Throwable $e ) {
            // No success marker on an interrupted converted export.
        } finally {
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close the verified stream.
            fclose( $handle );
        }
        exit;
    }

    /**
     * Handle.
     */
    public static function handle(): void
    {
        nocache_headers();
        if (!ComponentAccess::allowed( 'components.plugins' )||is_multisite()||get_current_user_id()<1) {
            wp_send_json_error( array('code'=>'storage_permission'),403 );
return;
        }
        if (RequestInput::server( 'REQUEST_METHOD','' )!=='POST') {
            wp_send_json_error( array('code'=>'method'),405 );
return;
        }
        $op=RequestInput::post( 'wpi_inspect_operation','' );
        $file=RequestInput::post( 'wpi_plugin_file','' );
        $version=RequestInput::post( 'wpi_plugin_version','' );
        $profile=RequestInput::post( 'wpi_inspect_profile','' );
        $token=RequestInput::post( 'wpi_inspect_token','' );
        $nonce=RequestInput::post( 'wpi_inspect_nonce','' );
        foreach (array($op,$file,$version,$profile,$token,$nonce) as $value) {
            if (!is_string( $value )) {
wp_send_json_error( array('code'=>'invalid'),400 );
return;}
        }
        if ('native' !== $profile||!InspectionController::valid_request( $op,$file,$version,$profile,$token )) {
            wp_send_json_error( array('code'=>'invalid'),400 );
return;
        }
        // Verify the exact operation, plugin, version, profile and token using POST only.
        if ('' === $nonce||!wp_verify_nonce( $nonce,self::nonce( $op,$file,$version,$profile,$token ) )) {
            wp_send_json_error( array('code'=>'nonce'),403 );
return;
        }
        if ('download' === $op) {
require_once dirname( __DIR__ ) . '/Inspector/class-inspectionexport.php';
            $format = RequestInput::post( 'wpi_inspect_format', 'jsonl' );
            if ( ! is_string( $format ) || ! isset( \UIBMS\WPInternals\Inspector\InspectionExport::FORMATS[$format] ) ) {
                wp_send_json_error( array( 'code' => 'invalid' ), 400 );
                return;
            }
            self::download( $file,$version,$token,$format );
return;}
        // Unsupported hosting fails closed before storage or source resolution.
        $worker=new ProgressivePortableWorker();
        if (!in_array( $op,array('saved','page'),true )&&!$worker->available()) {
wp_send_json_error( array('code'=>'unavailable'),503 );
return;}
        global $wpdb;
        try {
            $generation=RequestInput::post( 'wpi_inspect_generation','0' );
$page=RequestInput::post( 'wpi_inspect_page','1' );
            $size=RequestInput::post( 'wpi_inspect_size',(string) InspectionPagination::DEFAULT_SIZE );
$filter=RequestInput::post( 'wpi_inspect_filter','all' );
            foreach (array($generation,$page,$size) as $number) {
if (!is_string( $number )||!preg_match( '/\A[0-9]{1,14}\z/D',$number )||((string) (int) $number!==$number)) {
wp_send_json_error( array('code'=>'invalid'),400 );
return;}
            }
            $cursor=RequestInput::post( 'wpi_inspect_cursor','' );
            if (!is_string( $filter )||!is_string( $cursor )||strlen( $cursor )>100) {
wp_send_json_error( array('code'=>'invalid'),400 );
return;}
            $controller=new ProgressiveInspectionController( new ParallelInspectionStore( $wpdb,$file ),$worker,array(InspectionTarget::class,'resolve') );
            $result=$controller->dispatch( (int) get_current_user_id(),(int) get_current_blog_id(),$op,$file,$version,$token,(int) $generation,$filter,(int) $page,(int) $size,$cursor );
        } catch (InspectionStorageFailure $e) {
$result=array('code'=>$e->reason());} catch (\Throwable $e) {
$result=array('code'=>'inspection_internal');}
        $code=$result['code'];
        if (isset( $result['report']['assessment'] )) {
            $result['report']['display']=PluginQuality::fields( $result['report']['assessment'],$version );
        }
        // The random lease token is server-created, so subsequent nonces must be issued here.
        if (('ready' === $code||'incomplete' === $code)&&is_string( $result['job']['token']??null )) {
            $job_token=$result['job']['token'];
            foreach (array('advance','status','cancel','page','download') as $next) {
                $result['nonces'][$next]=wp_create_nonce( self::nonce( $next,$file,$version,$profile,$job_token ) );
            }
        }
        if (in_array( $code,array('ready','complete','incomplete','cancelled','preparing','running'),true )) {
wp_send_json_success( $result );
return;}
        $status=in_array( $code,array('busy','stale','storage_session'),true )?409:(in_array( $code,array('unavailable','storage_retry','storage_report_io'),true )?503:('expired' === $code?410:('failed' === $code?422:(in_array( $code,array('restricted','storage_permission'),true )?403:500))));
        wp_send_json_error( $result,$status );
    }
}
