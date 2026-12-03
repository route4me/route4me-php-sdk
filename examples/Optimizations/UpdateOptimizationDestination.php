<?php

namespace Route4Me;

require_once __DIR__ . '/../../vendor/autoload.php';

Route4Me::setApiKey('YOUR_API_KEY');

// Replace the IDs with an optimization and a destination belonging to it.
$result = OptimizationProblem::updateDestination([
    'optimization_problem_id' => 'YOUR_OPTIMIZATION_PROBLEM_ID',
    'route_destination_id' => 123456,
    'first_name' => 'Updated first name',
    'last_name' => 'Updated last name',
]);

Route4Me::simplePrint($result, true);
