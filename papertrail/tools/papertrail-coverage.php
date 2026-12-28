<?php

require 'vendor/autoload.php';
$files = array_map('realpath', ['app/Services/PoChecklist.php', 'app/Services/PaperSerial.php']);
foreach ($files as $f) {
    require_once $f;
}
phpdbg_start_oplog();
$result = (new PHPUnit\TextUI\Application)->run($argv);
$log = phpdbg_end_oplog(['files' => $files]);
$all = phpdbg_get_executable(['files' => $files]);
$csv = "class,executable_lines,covered_lines,percent\n";
foreach ($files as $f) {
    $lines = $all[$f] ?? [];
    $hit = array_intersect_key($lines, $log[$f] ?? []);
    $csv .= basename($f).','.count($lines).','.count($hit).','.round(count($hit) * 100 / max(1, count($lines)), 2)."\n";
}
file_put_contents('docs/SUMACOT_APPENDIX_P_EVIDENCE/Suggestion_10/Coverage.csv', $csv);
exit($result);
