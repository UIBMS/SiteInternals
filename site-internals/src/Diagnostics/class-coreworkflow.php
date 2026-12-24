<?php
/**
 * Core workflow definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Diagnostics;

if (!defined( 'ABSPATH' )) {
exit; }
require_once __DIR__.'/class-coreaudit.php';
require_once __DIR__.'/class-coresecurityaudit.php';
require_once __DIR__.'/class-corereportstore.php';
require_once __DIR__.'/class-coreintegrityscan.php';
require_once __DIR__.'/class-corefilesystemsurvey.php';
require_once __DIR__.'/class-coreintelligence.php';
require_once __DIR__.'/class-storage.php';
require_once __DIR__.'/class-coreaccess.php';

/** One explicit, resumable site-local scan; each POST advances one bounded stage. */
final class CoreWorkflow
{
    const ACTIONS=array('core_audit_quick','core_audit_custom','core_audit_deep','core_audit_continue','core_audit_cancel','core_audit_refresh','core_audit_provider_probe','core_audit_cron_test_start','core_audit_cron_test_cancel','core_audit_function_tests','core_audit_cache_test','core_audit_media_test');
    const ACTIVE=array('quick_a','quick_b','security_audit','updates','manifest','hash','inventory','finalize','file_survey','file_finalize','vulnerabilities','vulnerability_nvd');
    /**
     * Reason.
     *
     * @var mixed
     */
    private static $reason='storage_unavailable';
    /**
     * Reason.
     *
     * @return string
     */
    public static function reason(): string {
 return self::$reason; }
    /**
     * Refused.
     *
     * @param string $reason Reason.
     * @return string
     */
    private static function refused(string $reason): string {
 self::$reason=$reason;
return 'restricted'; }
    /**
     * Active.
     *
     * @param array|null $session Session.
     * @return bool
     */
    public static function active(?array $session): bool
    {
 return null !== $session&&in_array( $session['phase']??'',self::ACTIVE,true ); }
    /**
     * Save finding.
     *
     * @param Finding $finding Finding.
     * @return string
     */
    private static function save_finding(Finding $finding): string
    {
        global $wpdb;
        return (new Storage( $wpdb ))->record(
            static function () use ($finding) {
            return array($finding);
            },
            'core.audit_version' === $finding->data()['check_id']?'core_official':'' 
        );
    }
    /**
     * Collect.
     *
     * @param array           $ids Ids.
     * @param CoreReportStore $reports Reports.
     * @param array|null      $stats Stats.
     * @return string
     */
    private static function collect(array $ids,CoreReportStore $reports,?array &$stats=null): string
    {
        global $wpdb;
        $registry=new Registry();
$checks=array();
$results=array();
        foreach ($ids as $id) {
$check=new CoreAudit( $id );
$registry->add( $check );
$checks[$id]=$check; }
        $out=(new Storage( $wpdb ))->record(
            static function () use ($registry,$ids,$wpdb,&$results) {
            $results=Runner::execute(
                $registry,
                $ids,
                static function () use ($wpdb) {
                return $wpdb->num_queries;
                } 
            );
            return $results;
            },
            'core_local'
        );
        if ('saved' === $out&&null !== $stats) {
            foreach ($results as $finding) {
                $row=$finding->data();
++$stats['recorded'];
                // Warning and coverage are independent: a sampled issue must
                // not hide an incomplete observation from scan accounting.
                $e=json_decode( $row['evidence'],true );
                $partial=('core.audit_cron' === $row['check_id']&&isset( $e['cron_sample_complete'] )&&!$e['cron_sample_complete'])
                    ||('core.audit_permissions' === $row['check_id']&&(($e['permission_unknown']??0)>0||($e['paths_unreadable']??0)>0));
                if ($partial||in_array( $row['status'],array('not_verified','restricted'),true )) {
++$stats['unavailable'];
                }
            }
        }
        if ('saved' === $out&&isset( $checks['core.audit_cron'] )) {
            $details=$checks['core.audit_cron']->cron_details();
            foreach ($results as $finding) {
                $d=$finding->data();
                if ('core.audit_cron' === $d['check_id']&&null !== $details&&strpos( $d['code'],'core_audit_cron_' )===0) {
                    $reports->put( 'cron',array('checked_at'=>$d['measured_at'],'metrics'=>json_decode( $d['evidence'],true ),'events'=>$details,'execution_context'=>$checks['core.audit_cron']->cron_observation()) );
break;
                }
            }
        }
        return $out;
    }
    /**
     * Commit session.
     *
     * @param CoreReportStore $reports Reports.
     * @param array           $session Session.
     * @param string          $phase Phase.
     * @return string
     */
    private static function commit_session(CoreReportStore $reports,array $session,string $phase): string
    {
        $session['phase']=$phase;
$session['updated_at']=gmdate( 'Y-m-d H:i:s' );
        if (!in_array( $phase,array('cancelled','invalidated'),true )) {
$session['saved_steps']=(int) ($session['saved_steps']??0)+1;
        }
        $reports->put( 'session',$session );
return 'saved';
    }
    /**
     * Continuation delay.
     *
     * @param array|null $session Session.
     * @return int
     */
    public static function continuation_delay(?array $session): int
    {
        if (($session['phase']??'')!=='vulnerability_nvd') {
return 0;
        }
        return max( 0,min( CoreIntelligence::NVD_PAGE_INTERVAL,(int) ($session['nvd_next_at']??0)-time() ) );
    }
    /**
     * New session.
     *
     * @param string $mode Mode.
     * @param string $phase Phase.
     * @return array
     */
    private static function new_session(string $mode,string $phase): array
    {
        return array('scan_id'=>bin2hex( random_bytes( 16 ) ),'mode'=>$mode,'phase'=>$phase,
            'version'=>CoreIntegrityScan::version(),'locale'=>CoreIntegrityScan::locale(),'started_at'=>gmdate( 'Y-m-d H:i:s' ),
            'updated_at'=>gmdate( 'Y-m-d H:i:s' ),'saved_steps'=>0,'completed_stages'=>0,'expected'=>0,'processed'=>0,'inventory_entries'=>0,'unavailable_stages'=>0,);
    }
    /**
     * Next after integrity.
     *
     * @return string
     */
    private static function next_after_integrity(): string
    {
 return 'file_survey'; }
    /**
     * Unavailable integrity.
     *
     * @return Finding
     */
    private static function unavailable_integrity(): Finding
    {
 return new Finding( 'core.audit_integrity','not_verified','core_audit_integrity_unavailable','wordpress_checksums','site','unknown',array() ); }

    /**
     * Separate latest/last-complete slots, even if a later Quick check writes
     * a smaller category summary. No heavy inspection from a GET.
     *
     * @param CoreReportStore $reports Reports.
     * @param array|null      $result Result.
     * @return string
     */
    private static function security(CoreReportStore $reports,?array &$result=null): string
    {
        if (!CoreSecurityAudit::allowed()) {
return self::refused( 'capability' );
        }
        global $wpdb;
        $result=CoreSecurityAudit::inspect( $wpdb );
        if (null === $result) {
return self::refused( 'capability' );
        }
        $findings=CoreSecurityAudit::findings( $result );
        $reports->put( 'security_latest',$result );
        if ($result['complete']) {
$reports->put( 'security_usable',$result );
        }
        return (new Storage( $wpdb ))->record(
            static function () use ($findings) {
            return $findings;
            } 
        );
    }
    /**
     * Advance.
     *
     * @param CoreReportStore $reports Reports.
     * @param array           $session Session.
     * @return string
     */
    private static function advance(CoreReportStore $reports,array $session): string
    {
        if (!self::active( $session )||!CoreAudit::network_access()) {
return 'restricted';
        }
        // Never combine results from a core version/locale change midway through a scan.
        if (CoreIntegrityScan::version() !== $session['version']||CoreIntegrityScan::locale() !== $session['locale']) {
return self::commit_session( $reports,$session,'invalidated' );
        }
        $version=$session['version'];
$locale=$session['locale'];
$id=$session['scan_id'];
        switch ($session['phase']) {
            case 'quick_a':
            case 'quick_b':
                $first='quick_a' === $session['phase'];
                $stats=array('recorded'=>0,'unavailable'=>0);
                $out=self::collect( $first?CoreAudit::QUICK_A:CoreAudit::QUICK_B,$reports,$stats );
                if ('saved' !== $out) {
return $out;
                }
                ++$session['completed_stages'];
if ($stats['unavailable']>0) {
++$session['unavailable_stages'];
                }
                return self::commit_session( $reports,$session,$first?'quick_b':(!empty( $session['security_plan'] )?'security_audit':'updates') );
            case 'security_audit':
                if (!CoreSecurityAudit::allowed()) {
++$session['completed_stages'];
++$session['unavailable_stages'];
return self::commit_session( $reports,$session,'updates' ); }
                $result=null;
$out=self::security( $reports,$result );
                if ('saved' !== $out) {
return $out;
                }
                ++$session['completed_stages'];
if (empty( $result['complete'] )) {
++$session['unavailable_stages'];
                }
                return self::commit_session( $reports,$session,'updates' );
            case 'updates':
                $result=null !== $version&&null !== $locale?CoreIntelligence::updates( $version,$locale,$id ):null;
                if (null !== $result) {
$reports->put( 'updates',$result );
                }
                $out=self::save_finding( CoreIntelligence::update_finding( $result,$version ) );
                if ('saved' !== $out) {
return $out;
                }
                ++$session['completed_stages'];
if (null === $result) {
++$session['unavailable_stages'];
                }
                return self::commit_session( $reports,$session,'deep' === $session['mode']?'manifest':'complete' );
            case 'manifest':
                $manifest=null !== $version&&null !== $locale?CoreIntegrityScan::manifest( $version,$locale ):null;
                if (null === $manifest) {
                    $out=self::save_finding( self::unavailable_integrity() );
                    if ('saved' !== $out) {
return $out;
                    }
                    ++$session['unavailable_stages'];
++$session['completed_stages'];
                    return self::commit_session( $reports,$session,self::next_after_integrity() );
                }
                $work=CoreIntegrityScan::start( $id,$version,$locale,$manifest );
                $reports->put( 'working',$work );
                $session['expected']=count( $manifest['expected'] );
                return self::commit_session( $reports,$session,'hash' );
            case 'hash':
            case 'inventory':
                $work=$reports->get( 'working' );
                if (null === $work||($work['scan_id']??null)!==$id||($work['version']??null)!==$version||($work['locale']??null)!==$locale) {
return self::refused( 'working_state_missing' );
                }
                // A failed session metadata write after a successful working-state write is recoverable.
                if (in_array( $work['phase']??'',array('hash','inventory'),true )) {
                    $next=CoreIntegrityScan::slice( $work );
                    if ($next===$work) {
return self::refused( 'no_progress' );
                    }
                    $work=$next;
                }
                $reports->put( 'working',$work );
                $session['processed']=$work['cursor'];
$session['expected']=count( $work['expected'] );
$session['inventory_entries']=$work['inventory_count'];
$session['checksum_bytes']=$work['bytes'];
                return self::commit_session( $reports,$session,in_array( $work['phase'],array('hash','inventory'),true )?$work['phase']:'finalize' );
            case 'finalize':
                $work=$reports->get( 'working' );
                if (null === $work||($work['scan_id']??null)!==$id||!in_array( $work['phase']??'',array('complete','unavailable'),true )) {
return 'restricted';
                }
                $result=CoreIntegrityScan::report( $work );
                $reports->rotate( 'integrity',$result );
                $finding=CoreIntegrityScan::finding( $result );
                $out=self::save_finding( $finding );
                if ('saved' !== $out) {
return $out;
                }
                ++$session['completed_stages'];
if (!CoreIntegrityScan::complete( $result )) {
++$session['unavailable_stages'];
                }
                return self::commit_session( $reports,$session,self::next_after_integrity() );
            case 'file_survey':
                $work=$reports->get( 'file_work' );
                if (!is_array( $work )||($work['scan_id']??null)!==$id) {
$work=CoreFilesystemSurvey::start( $id,$version,$locale );
                }
                if (($work['format']??null)!==CoreFilesystemSurvey::FORMAT||($work['version']??null)!==$version||($work['locale']??null)!==$locale) {
return 'restricted';
                }
                if ('survey' === $work['phase']) {
                    $next=CoreFilesystemSurvey::slice( $work );
                    if ($next===$work) {
return self::refused( 'no_progress' );
                    }
                    $work=$next;
                }
                $reports->put( 'file_work',$work );
                $session['file_entries']=$work['visited'];
$session['file_bytes']=$work['bytes'];
$session['file_dirs_done']=$work['dir_index'];
                return self::commit_session( $reports,$session,'complete' === $work['phase']?'file_finalize':'file_survey' );
            case 'file_finalize':
                $work=$reports->get( 'file_work' );
                if (!is_array( $work )||($work['scan_id']??null)!==$id||($work['phase']??null)!=='complete') {
return self::refused( 'working_state_missing' );
                }
                $result=$reports->get( 'file_latest' );
                if (!is_array( $result )||($result['scan_id']??null)!==$id) {
                    $result=CoreFilesystemSurvey::summarize( $work,$reports->get( 'file_baseline' ) );
                    $sample=(new CoreAudit( 'core.audit_permissions' ))->run()->data();
                    $result['fixed_path_sample']=json_decode( $sample['evidence'],true );
                    $reports->put( 'file_latest',$result );
                }
                if ($result['complete']) {
                    $reports->put( 'file_usable',$result );
                    $reports->put( 'file_baseline',CoreFilesystemSurvey::baseline( $work,$result ) );
                }
                $out=self::save_finding( CoreFilesystemSurvey::finding( $result ) );
                if ('saved' !== $out) {
return $out;
                }
                ++$session['completed_stages'];
if (!$result['complete']) {
++$session['unavailable_stages'];
                }
                return self::commit_session( $reports,$session,'deep' === $session['mode']?'vulnerabilities':'complete' );
            case 'vulnerabilities':
                list($attempt,$result)=CoreIntelligence::query_provider( 'wpvulnerability',$version,$id );
                $reports->put( 'probe_wpvulnerability',$attempt );
                if (CoreIntelligence::usable( $result )) {
$reports->put( 'vulnerabilities_wpv',$result );
                }
                $reports->put( 'advisory_work',array('scan_id'=>$id,'version'=>$version,'wpv'=>$result,'attempt'=>$attempt) );
                ++$session['completed_stages'];
if (!CoreIntelligence::usable( $result )) {
++$session['unavailable_stages'];
                }
                return self::commit_session( $reports,$session,'vulnerability_nvd' );
            case 'vulnerability_nvd':
                $work=$reports->get( 'advisory_work' );
                if (!is_array( $work )||($work['scan_id']??null)!==$id||($work['version']??null)!==$version) {
return 'restricted';
                }
                // The existing work slot is version/scan scoped; old v0.0.26 work is
                // compatible. Persist each page before requesting another one.
                $nvd=$work['nvd']??null;
                if (empty( $work['nvd_done'] )) {
                    $not_before=(int) ($work['nvd_next_at']??0);
                    if ($not_before>time()) {
                        if ((int) ($session['nvd_next_at']??0)!==$not_before) {
                            $session['nvd_next_at']=$not_before;
$session['nvd_pages']=$nvd['pages']??0;
$session['nvd_received']=$nvd['received']??0;
$session['nvd_total']=$nvd['provider_total']??0;
                            return self::commit_session( $reports,$session,'vulnerability_nvd' );
                        }
                        return 'saved';
                    }
                    $offset=is_array( $nvd )?(int) $nvd['next_index']:0;
                    list($attempt,$page)=CoreIntelligence::query_provider( 'nvd',$version,$id,$offset );
                    if (null !== $page) {
$nvd=CoreIntelligence::append_nvd( $nvd,$page );
                    } elseif (is_array( $nvd )) {
                        $nvd['partial']=true;
$nvd['pagination_state']='page_failed';
                        $attempt['last_page_state']=$attempt['state'];
                        $attempt['state']='partial';
$attempt['reason']='page_failed';
                    }
                    if (is_array( $nvd )) {
                        $attempt['matches']=count( $nvd['advisories'] );
                        $attempt['received']=$nvd['received'];
$attempt['total']=$nvd['provider_total'];
$attempt['pages']=$nvd['pages'];
                        if (null !== $page) {
                            $attempt['state']=CoreIntelligence::usable( $nvd )?'parsed':(!empty( $nvd['fresh'] )?'partial':'stale');
                            $attempt['reason']=$nvd['pagination_state'];
                        }
                    }
                    $more=is_array( $nvd )&&'more_pages' === $nvd['pagination_state'];
                    $work['nvd']=$nvd;
$work['nvd_attempt']=$attempt;
$work['nvd_done']=!$more;
                    $work['nvd_next_at']=$more?time()+CoreIntelligence::NVD_PAGE_INTERVAL:0;
                    // Bound the entire persisted normalized work, including older WPV results.
                    if (strlen( (string) wp_json_encode( $work,JSON_UNESCAPED_SLASHES|JSON_PRESERVE_ZERO_FRACTION ) )>CoreReportStore::MAX_BYTES) {
                        if (!is_array( $nvd )) {
return 'restricted';
                        }
                        $nvd['partial']=true;
$nvd['pagination_state']='storage_limit';
                        $nvd['seen_ids']=array();
                        while ($nvd['advisories']) {
                            $encoded=(string) wp_json_encode( array_merge( $work,array('nvd'=>$nvd) ),JSON_UNESCAPED_SLASHES|JSON_PRESERVE_ZERO_FRACTION );
                            if (strlen( $encoded )<=CoreReportStore::MAX_BYTES) {
break;}
                            array_pop( $nvd['advisories'] );
                        }
                        $nvd['counts']=array('critical'=>0,'high'=>0,'medium'=>0,'low'=>0,'unscored'=>0);
                        foreach ($nvd['advisories'] as $row) {
$s=$row['score']??null;
++$nvd['counts'][null === $s?'unscored':($s>=9?'critical':($s>=7?'high':($s>=4?'medium':'low')))];}
                        $attempt['state']='partial';
$attempt['reason']='storage_limit';
$attempt['matches']=count( $nvd['advisories'] );
                        $work['nvd']=$nvd;
$work['nvd_attempt']=$attempt;
$work['nvd_done']=true;
$work['nvd_next_at']=0;
$more=false;
                    }
                    $reports->put( 'advisory_work',$work );
                    $reports->put( 'probe_nvd',$attempt );
                    $session['nvd_pages']=$nvd['pages']??0;
$session['nvd_received']=$nvd['received']??0;
$session['nvd_total']=$nvd['provider_total']??0;
                    $session['nvd_next_at']=$work['nvd_next_at'];
                    if ($more) {
return self::commit_session( $reports,$session,'vulnerability_nvd' );
                    }
                } else {
                    $attempt=$work['nvd_attempt']??null;
                    if (!is_array( $attempt )) {
return 'restricted';
                    }
                    $reports->put( 'probe_nvd',$attempt );
                }
                $session['nvd_pages']=$nvd['pages']??0;
$session['nvd_received']=$nvd['received']??0;
$session['nvd_total']=$nvd['provider_total']??0;
$session['nvd_next_at']=0;
                if (CoreIntelligence::usable( $nvd )) {
$reports->put( 'vulnerabilities_nvd',$nvd );
                }
                $result=null !== $version?CoreIntelligence::combine( $work['wpv']??null,$nvd,array($work['attempt'],$attempt),$version,$id ):null;
                if (null !== $result) {
$reports->rotate( 'vulnerabilities',$result );
                }
                $finding=CoreIntelligence::vulnerability_finding( $result );
                $out=self::save_finding( $finding );
                if ('saved' !== $out) {
return $out;
                }
                ++$session['completed_stages'];
if (!CoreIntelligence::usable( $nvd )) {
++$session['unavailable_stages'];
                }
                return self::commit_session( $reports,$session,'complete' );
        }
        return 'restricted';
    }

    /**
     * Run.
     *
     * @param string $action Action.
     * @param string $choice Choice.
     * @param string $scan_id Scan id.
     * @return string
     */
    public static function run(string $action,string $choice='',string $scan_id=''): string
    {
        self::$reason='storage_unavailable';
        if (!current_user_can( 'manage_options' )||!in_array( $action,self::ACTIONS,true )) {
return self::refused( 'capability' );
        }
        if ('core_audit_custom' === $action&&!in_array( $choice,CoreAudit::CATEGORIES,true )) {
return 'restricted';
        }
        if (in_array( $action,array('core_audit_function_tests','core_audit_cache_test','core_audit_media_test'),true )) {
            require_once __DIR__.'/class-corefunctiontests.php';
            if (!CoreFunctionTests::allowed()) {
return self::refused( 'capability' );
            }
            return CoreFunctionTests::run( $action );
        }
        if (in_array( $action,array('core_audit_cron_test_start','core_audit_cron_test_cancel'),true )) {
            require_once __DIR__.'/class-corecronprobe.php';
            if (!CoreCronProbe::allowed()) {
return self::refused( 'capability' );
            }
            return 'core_audit_cron_test_start' === $action?CoreCronProbe::start():CoreCronProbe::cancel( $choice );
        }
        if (!CoreAccess::network() && (in_array( $action,array('core_audit_deep','core_audit_continue','core_audit_cancel','core_audit_refresh','core_audit_provider_probe'),true ) || ('core_audit_custom' === $action && in_array( $choice,CoreAccess::NETWORK_CHECKS,true )))) {
return self::refused( 'capability' );
        }
        try {
            global $wpdb;
            return (new CoreReportStore( $wpdb ))->exclusive(
                static function (CoreReportStore $reports) use ($action,$choice,$scan_id) {
                $session=$reports->get( 'session' );
                // Independent explicit provider test: no scan advancement, findings or report replacement.
                if ('core_audit_provider_probe' === $action) {
                    if (!CoreAudit::network_access()||!in_array( $choice,CoreIntelligence::PROVIDERS,true )) {
                return 'restricted';
                    }
                    list($attempt,)=CoreIntelligence::query_provider( $choice,CoreIntegrityScan::version(),bin2hex( random_bytes( 16 ) ) );
                    $reports->put( 'probe_'.$choice,$attempt );
                    return 'saved';
                }
                if (in_array( $action,array('core_audit_continue','core_audit_cancel'),true )) {
                    if (!CoreAudit::network_access()) {
                return self::refused( 'capability' );
                    }
                    if (!self::active( $session )||!preg_match( '/\A[a-f0-9]{32}\z/D',$scan_id )||($session['scan_id']??null)!==$scan_id) {
                return self::refused( 'session_changed' );
                    }
                    if ('core_audit_cancel' === $action) {
                return self::commit_session( $reports,$session,'cancelled' );
                    }
                    return self::advance( $reports,$session );
                }
                // The same request lock serializes quick and deep work. A quick
                // check never replaces the long-scan session.
                if ('core_audit_quick' === $action) {
                    $quick=array('scan_id'=>bin2hex( random_bytes( 16 ) ),'started_at'=>gmdate( 'Y-m-d H:i:s' ),'updated_at'=>gmdate( 'Y-m-d H:i:s' ),'state'=>'running','recorded'=>0,'unavailable'=>0,'intended'=>count( CoreAudit::QUICK_A )+count( CoreAudit::QUICK_B ));
                    $reports->put( 'quick_latest',$quick );
                    $out=self::collect( CoreAudit::QUICK_A,$reports,$quick );
                    if ('saved' === $out) {
                $out=self::collect( CoreAudit::QUICK_B,$reports,$quick );
                    }
                    $quick['updated_at']=gmdate( 'Y-m-d H:i:s' );
                    $quick['state']='saved' !== $out?'incomplete':($quick['unavailable']>0||$quick['recorded']!==$quick['intended']?'partial':'complete');
                    $reports->put( 'quick_latest',$quick );
                    return $out;
                }
                if (CoreAccess::network() && self::active( $session )) {
                return 'busy';
                }
                if ('core_audit_custom' === $action&&in_array( $choice,array('core.audit_security','core.audit_roles'),true )&&CoreSecurityAudit::allowed()) {
                return self::security( $reports );
                }
                if ('core_audit_custom' === $action&&!in_array( $choice,array('core.audit_integrity','core.audit_permissions','core.audit_vulnerabilities'),true )) {
                return self::collect( array($choice),$reports );
                }
                if (!CoreAudit::network_access()) {
                return 'restricted';
                }
                if ('core_audit_deep' === $action) {
                $session=self::new_session( 'deep','quick_a' );
                $session['security_plan']=true;
                } elseif ('core_audit_refresh' === $action) {
                $session=self::new_session( 'updates','updates' );
                } elseif ('core.audit_permissions' === $choice) {
                $session=self::new_session( 'permissions','file_survey' );
                } elseif ('core.audit_integrity' === $choice) {
                $session=self::new_session( 'integrity','manifest' );
                } elseif ('core.audit_vulnerabilities' === $choice) {
                $session=self::new_session( 'vulnerabilities','vulnerabilities' );
                } else {
                return 'restricted';
                }
                $reports->put( 'session',$session );
                return self::advance( $reports,$session );
                }
            );
        } catch (\Throwable $e) {
return 'restricted'; }
    }

    /**
     * Security slots.
     *
     * @return array
     */
    private static function security_slots(): array {
 return CoreReportStore::SECURITY_KEYS; }
    /**
     * Read.
     *
     * @param string $detail Detail.
     * @param string $history History.
     * @return array
     */
    public static function read(string $detail='',string $history=''): array
    {
        if (!current_user_can( 'manage_options' )) {
return array();
        }
        try {
            global $wpdb;
            $out=array();
            $reports=new CoreReportStore( $wpdb );
            $out['quick']=$reports->get( 'quick_latest' );
            if (CoreAudit::network_access()) {
                $out['session']=$reports->get( 'session' );
                $out['providers']=array();
                foreach (CoreIntelligence::PROVIDERS as $provider) {
$out['providers'][$provider]=$reports->get( 'probe_'.$provider );
                }
                if (in_array( $detail,array('integrity','integrity_previous','vulnerabilities','vulnerabilities_previous','vulnerabilities_wpv','vulnerabilities_nvd','cron','updates','file_latest','file_usable'),true )) {
                    $out['detail_key']=$detail;
$out['detail']=$reports->get( $detail );
                }
            } elseif ('cron' === $detail) {
$out['detail_key']='cron';
$out['detail']=$reports->get( 'cron' ); }
            if ('functions' === $detail&&CoreAudit::network_access()) {
                require_once __DIR__.'/class-corefunctiontests.php';
                if (CoreFunctionTests::allowed()) {
                    $out['detail_key']='functions';
$out['function_reports']=CoreFunctionTests::read();
                    $out['function_related']=array();
                    $saved=(new Storage( $wpdb ))->recent();
                    foreach ($saved['findings']??array() as $row) {
                        $id=$row['check_id']??'';
                        if (in_array( $id,array('database.connection','health.rest_availability','health.loopback_requests','health.dotorg_communication'),true )) {
$out['function_related'][$id]=$row;
                        }
                    }
                }
            }
            if ('cron' === $detail&&CoreAudit::network_access()) {
                require_once __DIR__.'/class-corecronprobe.php';
$out['cron_probe']=CoreCronProbe::read();
            }
            if (CoreSecurityAudit::allowed()&&in_array( $detail,self::security_slots(),true )) {
$out['detail_key']=$detail;
$out['detail']=$reports->get( $detail ); }
            if (in_array( $history,CoreAudit::CATEGORIES,true )) {
$out['history_key']=$history;
$out['history']=(new Storage( $wpdb ))->history( $history );
$out['history']=array_values( array_filter( $out['history'],array(CoreAccess::class,'visible') ) ); }
            return $out;
        } catch (\Throwable $e) {
return array(); }
    }
}
