<?php
/** Isolated report-writer proof; no WordPress site or server connection. */
if(PHP_SAPI!=='cli')exit(1);
define('ABSPATH',dirname(__DIR__,2).'/site-internals/');
function wp_salt($scheme){return 'isolated-large-report-proof';}
require ABSPATH.'src/Inspector/FindingAssessment.php';
require ABSPATH.'src/Inspector/InspectionScratch.php';
require ABSPATH.'src/Inspector/InspectionJsonlReport.php';
use UIBMS\WPInternals\Inspector\{FindingAssessment,InspectionScratch,InspectionJsonlReport};
function proof($ok,$msg){if(!$ok)throw new RuntimeException($msg);}
$base=str_replace('\\','/',realpath(dirname(__DIR__,2)));
$root=InspectionScratch::directory($base.'/large-jsonl-'.bin2hex(random_bytes(6)));
$token=bin2hex(random_bytes(32));
$job=['token'=>$token,'report_bytes'=>0,'errors'=>0,'warnings'=>0,'filter_counts'=>FindingAssessment::counts()];
$path=$root.'/report-'.$token.'.jsonl';
$row=['type'=>'error','code'=>'Generic.PHP.Test','message'=>str_repeat('Detailed static observation & evidence. ',14),'file'=>'vendor/src/example.php','line'=>1,'column'=>2,'severity'=>5,'category'=>'wordpress','status'=>'review','level'=>'moderate','profiles'=>['wpcs'],'evidence'=>[['type'=>'error','severity'=>5,'column'=>2,'profiles'=>['wpcs']]],'documented'=>false,'basis'=>'context_required'];
try{
    $report=new InspectionJsonlReport($root,$job);$report->initialize();
    $total=420000;
    for($i=0;$i<$total;$i+=1000){
        $report=new InspectionJsonlReport($root,$job);
        $rows=[];for($j=0;$j<1000;$j++){$row['line']=$i+$j+1;$rows[]=$row;}
        $report->append($rows);$job['errors']+=1000;
        foreach(array_slice(FindingAssessment::rowFilters($row),2) as $f)$job['filter_counts'][$f]+=1000;
        $job['report_bytes']=$report->checkpoint($job['errors'],0,$job['filter_counts']);
        $report->close();
    }
    $report=new InspectionJsonlReport($root,$job);
    proof($report->slice('all',0,5)['rows'][0]['line']===1,'first row');
    proof($report->slice('status_review',$total-5,5)['rows'][4]['line']===$total,'last filtered row');
    $stream=$report->download();$bytes=0;$lines=0;
    while(!feof($stream['handle'])){$chunk=fread($stream['handle'],65536);$bytes+=strlen($chunk);$lines+=substr_count($chunk,"\n");}
    fclose($stream['handle']);proof($bytes===$job['report_bytes']&&$lines===$total,'streamed extent');
    echo "PASS: $total findings, $bytes bytes retained and exported; first and last filtered rows correct.\n";
    $report=new InspectionJsonlReport($root,$job);
    $bad=$row;$bad['message']="\xFF";
    try{$report->append([$row,$bad]);throw new RuntimeException('Invalid row was accepted');}catch(UIBMS\WPInternals\Inspector\InspectionReportFailure $e){proof($e->reason()==='storage_report_data','typed fault');}
    $report->close();
    $report=new InspectionJsonlReport($root,$job);$report->checkCommitted();$report->close();
    proof(filesize($path)===$job['report_bytes'],'committed extent changed on invalid row');
    echo "PASS: invalid row leaves all previously committed findings intact.\n";
}finally{
    if(isset($report))$report->close();
    if(is_file($path))unlink($path);
    rmdir($root);
}

