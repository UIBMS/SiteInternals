<?php
namespace UIBMS\WPInternals\Inspector {
    class NativeStandards {const ARCHIVE_SHA256='fixture';}
}
namespace {
    define('ABSPATH',__DIR__);
    require dirname(__DIR__,2).'/site-internals/src/Inspector/QualityScore.php';
    use UIBMS\WPInternals\Inspector\QualityScore;
    use UIBMS\WPInternals\Inspector\FindingAssessment;
    function check($ok,$msg){if(!$ok)throw new \RuntimeException($msg);}
    check(QualityScore::MODEL==='3.2'&&array_values(QualityScore::WEIGHTS)===[30,30,10,10,10,10]&&array_sum(QualityScore::WEIGHTS)===100,'weights');
    $job=['file'=>'new/new.php','version'=>'1.0','skipped'=>0,'unsafe'=>0,'php_files'=>1];
    $zero=array_fill_keys(array_keys(QualityScore::WEIGHTS),0);
    $job['quality']=['points'=>$zero,'review_units'=>$zero,'syntax'=>0,'critical_review'=>false,'cap'=>100,'review'=>false];
    $job['quality']['points']['security']=20;
    $job['quality']['points']['wordpress']=40;
    $r=QualityScore::finish($job,100);
    check($r['score']===80&&$r['grade']==='B'&&$r['marks']['compatibility']===null,'available-category normalization');
    $job['quality']['review_units']['wordpress']=1;
    $r=QualityScore::finish($job,100);
    check($r['score']===79&&$r['marks']['wordpress']===59,'exact half-point weighting');
    $job['quality']['points']['compatibility']=10;
    $r=QualityScore::finish($job,100);
    check($r['score']===80&&$r['marks']['compatibility']===90,'all-category weighting');
    $job['quality']['cap']=69;
    check(QualityScore::finish($job,100)['score']===69,'security cap');
    $job['quality']['critical_review']=true;
    check(QualityScore::finish($job,100)['score']===null,'critical review');
    $old=['file'=>'old/old.php','model'=>'3.1','score'=>77,'time'=>3,'counts'=>FindingAssessment::counts(),'report_ref'=>['token'=>'example']];
    $key=hash('sha256',$old['file']);
    $index=QualityScore::remember([$key=>[$old]],$r);
    check($index[$key][0]===$old,'historical 3.1 report and assessment remain intact when another plugin is inspected');
    echo "PASS: model 3.2, exact scoring, N/A normalization, security protections and 3.1 retention\n";
}

