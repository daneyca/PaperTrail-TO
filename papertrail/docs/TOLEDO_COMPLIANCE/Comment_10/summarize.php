<?php
chdir(__DIR__);
function csv($name,$header){$fp=fopen($name.'.csv','w');fputcsv($fp,explode('|',$header));return $fp;}
$out=csv('Functional_Test_Results','Test ID|Feature|Test Scenario|Expected Result|Actual Result|Pass/Fail|Evidence Reference');
$seen=[];$counts=[];
foreach(['../../SVP_TIMELINE_RESULTS.xml','../../security/2026-12-19-rfq-quotations/phpunit-results.xml','../../bidder-notices/2026-12-19/phpunit-results.xml','Functional.xml'] as $file){
$cases=simplexml_load_file($file)->xpath('//testcase');$ids=[];$a=0;
foreach($cases as $c){
$id=$c['class'].'::'.$c['name'];$ids[$id]=true;$a+=(int)$c['assertions'];
if($file!='Functional.xml')continue;
if(isset($seen[$id]))throw new Exception($id);
$seen[$id]=true;
$status=isset($c->failure)?'Fail':(isset($c->error)?'Error':(isset($c->skipped)?'Skipped':'Pass'));
$counts[$status]=($counts[$status]??0)+1;
$class=basename(str_replace('\\','/',$c['class']));
$scenario=str_replace('_',' ',preg_replace('/^test_/','',$c['name']));
$lines=preg_split('/\R/',trim((string)$c->failure.(string)$c->error.(string)$c->skipped));
$err=$status==='Skipped'?'Requires pdo_sqlite for isolated fixtures':trim(implode(' ',array_slice($lines,1,4)));
fputcsv($out,[sprintf('F%03d',count($seen)),preg_replace('/Test$/','',$class),$c['name'],ucfirst($scenario),$c['assertions'].' assertions recorded. '.($status=='Pass'?'All passed':substr($err,0,180)),$status,"tests/Feature/$class.php:".$c['line']." | Functional.xml $id"]);
}
echo "$file ".count($ids)." cases $a assertions\n";
foreach($groups??[] as $g=>$old)echo "$g intersection ".count(array_intersect_key($old,$ids))."\n";
$groups[$file]=$ids;
}
print_r($counts);
$t=csv('Response_Time_Results','Operation|Trial|Milliseconds|Succeeded|HTTP or layer');
foreach(file('times.txt',FILE_IGNORE_NEW_LINES) as $line){
$row=str_getcsv($line);fputcsv($t,$row);[$name,,$ms,$ok]=$row;$all[$name][]=$ms;if($ok)$good[$name][]=$ms;}
$s=csv('Timing_summary','Operation|Successful|Failed|Min_ms|Max_ms|Mean_ms|Median_ms');
foreach($all??[] as $k=>$v){$x=$good[$k]??[];sort($x,SORT_NUMERIC);$n=count($x);$stats=$n?array_map(fn($y)=>round($y,2),[min($x),max($x),array_sum($x)/$n,($x[intdiv($n,2)]+$x[intdiv($n-1,2)])/2]):['','','',''];$r=[$k,$n,count($v)-$n,...$stats];fputcsv($s,$r);echo implode(' ',$r)."\n";}
