<?php

require 'vendor/autoload.php';
use PhpParser\Node;

$parser = (new PhpParser\ParserFactory)->createForNewestSupportedVersion();
$finder = new PhpParser\NodeFinder;
$csv = "file,method,line,cyclomatic_complexity\n";
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator('app')) as $file) {
    if ($file->getExtension() !== 'php') {
        continue;
    }
    $nodes = $parser->parse(file_get_contents($file));
    foreach ($finder->findInstanceOf($nodes, Node\Stmt\ClassMethod::class) as $method) {
        if ($method->stmts === null) {
            continue;
        }
        $decisions = $finder->find($method->stmts, fn ($n) => in_array($n->getType(), ['Stmt_If', 'Stmt_ElseIf', 'Stmt_For', 'Stmt_Foreach', 'Stmt_While', 'Stmt_Do', 'Stmt_Catch', 'Expr_Ternary', 'Expr_BinaryOp_BooleanAnd', 'Expr_BinaryOp_BooleanOr', 'Expr_BinaryOp_LogicalAnd', 'Expr_BinaryOp_LogicalOr', 'Expr_BinaryOp_Coalesce']) || ($n instanceof Node\Stmt\Case_ && $n->cond !== null) || ($n instanceof Node\MatchArm && $n->conds !== null));
        $csv .= $file->getPathname().','.$method->name.','.$method->getStartLine().','.(1 + count($decisions))."\n";
    }
}
file_put_contents('docs/SUMACOT_APPENDIX_P_EVIDENCE/Suggestion_10/Complexity.csv', $csv);
