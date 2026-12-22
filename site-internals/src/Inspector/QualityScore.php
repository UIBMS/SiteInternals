<?php
namespace UIBMS\WPInternals\Inspector;

if (!defined('ABSPATH')) exit;
require_once __DIR__.'/QualityRules.php';

/** Bounded, per-job counters. A mark is a density index, never a percentage of checks passed. */
final class QualityScore
{
    const MODEL='2.0';
    const WEIGHTS=['security'=>40,'wordpress'=>30,'performance'=>15,'maintainability'=>15];

    public static function category(string $code): string
    {
        if ($code==='UIBMS.PHP.Syntax') return 'php_validation';
        if (preg_match('/Security|Nonce|Sanitiz|EscapeOutput|PreparedSQL|Unescaped|ValidatedInput|Unsafe|Unserializ|RestrictedFunction|ForbiddenFunctions|DisallowRequest/i',$code)) return 'security';
        if (preg_match('/Performance|CronInterval|Cache|DirectDatabaseQuery|SlowDB|PostsPerPage|NoPaging|RemoteRequest/i',$code)) return 'performance';
        if (preg_match('/^UIBMS\.PHP\.|^PHPCompatibility|Deprecated|Undefined|VariableAnalysis|DuplicateArrayKey|Unreachable|Invalid.*(Type|Return)|SyntaxError/i',$code)) return 'maintainability';
        if (preg_match('/Maintainability|Commenting|Documentation|Complexity|Nesting|LineLength|FunctionLength|NamingConventions|DeadCode|Mixed.*Key/i',$code)) return 'maintainability';
        return 'wordpress';
    }

    public static function collect(array &$job,array $facts,array &$rows,string $path,string $digest): void
    {
        if (!isset($job['quality'])) {
            $zero=array_fill_keys(array_keys(self::WEIGHTS),0);
            $job['quality']=['lines'=>$zero,'points'=>$zero,'unknown'=>0,
                'syntax'=>0,'review'=>false,'fingerprint'=>hash('sha256','UIBMS-PHP-1')];
        }
        $q=&$job['quality'];
        $q['fingerprint']=hash('sha256',$q['fingerprint']."\0".$path."\0".$digest);
        $q['unknown']+=$facts['unknown'];
        $q['syntax']+=(int)$facts['syntax'];
        $applicable=['wordpress'=>!$facts['syntax'],'maintainability'=>!$facts['syntax'],
            'performance'=>$facts['performance'],'security'=>$facts['security']];
        $seen=[];
        foreach ($rows as &$row) {
            $code=$row['code'];
            $category=self::category($code);
            $row['category']=$category;
            if ($category==='php_validation') continue;
            $applicable[$category]=true;
            $severity=max(1,min(10,(int)$row['severity']));
            $weight=($row['type']==='error'?2:1)*$severity/5;
            // Naming/filename conventions matter, but carry less practical risk than functional findings.
            if ($category!=='security' && preg_match('/FileName|NamingConventions|LineLength/i',$code)) $weight*=0.25;
            if ($category==='security' && $row['type']==='error') $q['review']=true;
            $seen[$code]=1+($seen[$code]??0);
            // Within one file the nth instance contributes the increment in sqrt(n).
            $q['points'][$category]+=$weight*(sqrt($seen[$code])-sqrt($seen[$code]-1));
        }
        unset($row);
        foreach ($applicable as $key=>$applies) {
            if ($applies && $facts['lines']) $q['lines'][$key]+=$facts['lines'];
        }
    }

    public static function finish(array $job,int $now): array
    {
        $q=$job['quality']??null;
        $partial=!$q || $job['skipped'] || $job['unsafe'] || !$job['php_files'];
        $sum=$weights=0; $marks=[];
        foreach (self::WEIGHTS as $key=>$weight) {
            $lines=$q['lines'][$key]??0;
            $marks[$key]=null;
            if (!$lines || $partial) continue;
            $points=$q['points'][$key];
            $mark=(int)round(100/(1+$points*4/max(40,$lines)));
            if ($points>0) $mark=min(99,$mark);
            $marks[$key]=$mark;
            $sum+=$mark*$weight; $weights+=$weight;
        }
        $score=$weights && !$q['syntax']?(int)round($sum/$weights):null;
        if ($score!==null && $q['review']) $score=min(79,$score);
        $grade=$score===null?'':($score>=90?'A':($score>=80?'B':($score>=70?'C':($score>=50?'D':'F'))));
        return ['model'=>self::MODEL,'bundle'=>NativeStandards::ARCHIVE_SHA256,'php'=>PHP_MAJOR_VERSION.'.'.PHP_MINOR_VERSION,
            'file'=>$job['file'],'version'=>$job['version'],'time'=>$now,'files'=>$job['php_files'],
            'skipped'=>$job['skipped'],'unsafe'=>$job['unsafe'],'partial'=>(bool)$partial,
            'fingerprint'=>$q['fingerprint']??'','unknown'=>$q['unknown']??0,'syntax'=>$q['syntax']??0,
            'review'=>$q['review']??false,
            'marks'=>$marks,'score'=>$score,'grade'=>$grade];
    }

    /** Keep the newest three records per plugin. No finding text, absolute paths or source. */
    public static function remember(array $index,array $record): array
    {
        // Keep only grading/coverage metadata from legacy summaries; no per-rule totals or line counters.
        foreach($index as &$records){if(!is_array($records))continue;foreach($records as &$prior)if(is_array($prior))unset($prior['counts'],$prior['lines']);unset($prior);}
        unset($records,$prior);
        $key=hash('sha256',$record['file']);
        $history=array_slice($index[$key]??[],0,2);
        array_unshift($history,$record);
        unset($index[$key]);
        $index=[$key=>$history]+$index;
        return array_slice($index,0,256,true);
    }
}
