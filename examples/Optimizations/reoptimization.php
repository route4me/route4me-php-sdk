<?php

namespace Route4Me;

$root = realpath(dirname(__FILE__) . '/../../');
require $root . '/vendor/autoload.php';

// Run php examples/Optimizations/reoptimization.php OPTIMIZATION_PROBLEM_ID.
$optimizationProblemId = $argv[1] ?? '';
if ($optimizationProblemId === '') {
    fwrite(STDERR, 'Supply the ID of the optimization problem to reoptimize.' . PHP_EOL);
    exit(1);
}
Route4Me::setApiKey(getenv('ROUTE4ME_API_KEY') ?: Constants::API_KEY);

// Reoptimize an optimization
$problemParams = [
    'optimization_problem_id' => $optimizationProblemId,
    'reoptimize' => 1,
];

$problem = OptimizationProblem::update($problemParams);

Route4Me::simplePrint($problem);
