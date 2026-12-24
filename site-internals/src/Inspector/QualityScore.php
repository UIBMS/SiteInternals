<?php
namespace UIBMS\WPInternals\Inspector;

if (!defined('ABSPATH')) exit;
require_once __DIR__.'/QualityRules.php';
require_once __DIR__.'/FindingAssessment.php';
require_once __DIR__ . '/class-php-compatibility.php';

/** Bounded, per-job quality counters. No finding text or source in the saved index. */
final class QualityScore
{
    const MODEL='3.3';
    // Half-point units avoid accumulating floating-point uncertainty.
    const REVIEW_UNITS=['critical'=>20,'high'=>10,'moderate'=>4,'low'=>1,'informational'=>0];
    const REVIEW_LIMIT=30;
    const HIGH_REVIEW_CAP=79;
    const WEIGHTS=['security'=>30,'wordpress'=>30,'performance'=>10,'maintainability'=>10,'conventions'=>10,'compatibility'=>10];
    const DEDUCTIONS=['critical'=>40,'high'=>20,'moderate'=>8,'low'=>2,'informational'=>0];
    const FAMILIES=['php_parser','wpcs_static','plugin_check_static','local_static','plugin_check_runtime','advanced_dataflow','cross_version_compatibility'];
    const EVALUATED=['php_parser','wpcs_static','plugin_check_static','local_static'];

    public static function category(string $code): string
    {return FindingAssessment::category($code);}

    public static function collect(array &$job,array $facts,array $rows,string $path,string $digest): void
    {
        if (!isset($job['quality'])) {
            $zero=array_fill_keys(array_keys(self::WEIGHTS),0);
            $job['quality']=['points'=>$zero,'review_units'=>$zero,'critical_review'=>false,'unknown'=>0,'syntax'=>0,'review'=>false,'cap'=>100,'duplicates'=>0,
                'raw'=>0,'documented'=>0,'context_files'=>0,'compatibility_files'=>0,'fingerprint'=>hash('sha256','UIBMS-PHP-1')];
        }
        if(!isset($job['filter_counts']))$job['filter_counts']=FindingAssessment::counts();
        $q=&$job['quality'];
        $q['fingerprint']=hash('sha256',$q['fingerprint']."\0".$path."\0".$digest);
        $q['unknown']+=$facts['unknown'];$q['syntax']+=(int)$facts['syntax'];
        $q['context_files']+=(int)($facts['context_checked']??false);
        $q['compatibility_files']+=(int)($facts['compatibility_checked']??false);
        foreach ($rows as $row) {
            $category=$row['category'];$status=$row['status'];$level=$row['level'];
            foreach(array_slice(FindingAssessment::rowFilters($row),2) as $filter)++$job['filter_counts'][$filter];
            $observations=0;
            foreach($row['evidence'] as $entry)$observations+=count($entry['profiles']);
            $q['raw']+=$observations;$q['duplicates']+=max(0,$observations-1);
            if($row['documented'])++$q['documented'];
            if($status==='review'){
                if($category==='security'){
                    $q['review']=true;
                    if($level==='critical')$q['critical_review']=true;
                    elseif($level==='high')$q['cap']=min(self::HIGH_REVIEW_CAP,$q['cap']);
                }
                if(isset(self::WEIGHTS[$category]))$q['review_units'][$category]=min(2*self::REVIEW_LIMIT,$q['review_units'][$category]+self::REVIEW_UNITS[$level]);
                continue;
            }
            if($status!=='confirmed'||!isset(self::WEIGHTS[$category]))continue;
            $q['points'][$category]=min(100,$q['points'][$category]+self::DEDUCTIONS[$level]);
            // Confirmed security findings impose stricter caps than unresolved observations.
            if($category==='security'){
                if($level==='critical')$q['cap']=min(39,$q['cap']);
                elseif($level==='high')$q['cap']=min(69,$q['cap']);
            }
        }
    }

    public static function finish(array $job,int $now): array
    {
        $q=$job['quality']??null;
        $partial=!$q || $job['skipped'] || $job['unsafe'] || !$job['php_files'];
        $sum=$weights=0; $marks=[];
        foreach (self::WEIGHTS as $key=>$weight) {
            $marks[$key]=null;
            // Do not assume compatibility across PHP/WordPress versions from a single host parser.
            // Static compatibility evidence can lower its mark if there is a confirmed observation.
            if(!$q||!$job['php_files']||($key==='compatibility'&&empty($q['compatibility_files'])&&!$q['points'][$key]&&!$q['review_units'][$key]))continue;
            $exact=max(0,100-$q['points'][$key]-$q['review_units'][$key]/2);
            $marks[$key]=(int)floor($exact);
            $sum+=$exact*$weight;$weights+=$weight;
        }
        $score=$weights&&!$q['syntax']&&!$q['critical_review']?(int)floor($sum/$weights):null;
        if ($score!==null) $score=min($q['cap'],$score);
        $grade=$score===null?'':($score>=95?'A+':($score>=90?'A':($score>=80?'B':($score>=70?'C':($score>=60?'D':($score>=40?'E':'F'))))));
        $files=$job['php_files'];$discovered=$job['php_discovered']??($files+$job['skipped']);
        $coverage=$discovered>0&&!$job['unsafe']?(int)round(100*($files+3*max(0,$files-($q['syntax']??0)))/(count(self::FAMILIES)*$discovered)):null;
        $fileCoverage=$discovered>0&&!$job['unsafe']?(int)round(100*$files/$discovered):null;
        return ['model'=>self::MODEL,'bundle'=>NativeStandards::ARCHIVE_SHA256,'php'=>PHP_MAJOR_VERSION.'.'.PHP_MINOR_VERSION,
            'file'=>$job['file'],'version'=>$job['version'],'time'=>$now,'files'=>$files,
            'skipped'=>$job['skipped'],'unsafe'=>$job['unsafe'],'partial'=>(bool)$partial,
            'fingerprint'=>$q['fingerprint']??'','unknown'=>$q['unknown']??0,'syntax'=>$q['syntax']??0,
            'review'=>$q['review']??false,'provisional'=>true,'score_is_upper_bound'=>false,'critical_review'=>$q['critical_review']??false,'review_deductions'=>array_map(static function($v){return $v/2;},$q['review_units']??array_fill_keys(array_keys(self::WEIGHTS),0)),'publishable'=>false,'cap'=>$q['cap']??100,'coverage'=>$coverage,'file_coverage'=>$fileCoverage,
            'discovered'=>$discovered,'families'=>self::FAMILIES,'evaluated_families'=>self::EVALUATED,
            'limited_families'=>array_filter(['advanced_dataflow'=>($q['context_files']??0),'cross_version_compatibility'=>($q['compatibility_files']??0)]),
            'php_minimum'=>$job['php_minimum']??null,'php_maximum'=>PHP_Compatibility::MAX_VERSION,'wp_minimum'=>$job['wp_minimum']??null,
            'counts'=>$job['filter_counts']??FindingAssessment::counts(),'raw_findings'=>$q['raw']??0,'duplicates'=>$q['duplicates']??0,
            'documented'=>$q['documented']??0,'marks'=>$marks,'score'=>$score,'grade'=>$grade];
    }

    /** Keep the newest three records per plugin. No finding text, absolute paths or source. */
    public static function remember(array $index,array $record): array
    {
        foreach($index as &$records){if(!is_array($records))continue;foreach($records as &$prior)if(is_array($prior)&&!in_array($prior['model']??'', ['3.1','3.2',self::MODEL],true))unset($prior['counts'],$prior['lines']);unset($prior);}
        unset($records,$prior);
        $key=hash('sha256',$record['file']);
        $history=array_slice($index[$key]??[],0,2);
        foreach($history as &$previous)if(is_array($previous))unset($previous['report_ref']);unset($previous);
        array_unshift($history,$record);
        unset($index[$key]);
        $index=[$key=>$history]+$index;
        return array_slice($index,0,256,true);
    }
}
