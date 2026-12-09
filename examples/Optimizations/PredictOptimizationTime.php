<?php

namespace Route4Me;

require_once __DIR__ . '/../../vendor/autoload.php';

Route4Me::setApiKey('YOUR_API_KEY');

$params = OptimizationProblemParams::fromArray([
    'addresses' => [
        ['address' => 'Depot', 'lat' => 38.141598, 'lng' => -85.793846, 'is_depot' => true],
        ['address' => 'Delivery', 'lat' => 38.202496, 'lng' => -85.786514, 'time' => 300],
    ],
    'parameters' => [
        'algorithm_type' => 1,
        'store_route' => false,
        'route_name' => 'Optimization time prediction',
        'optimize' => 'Distance',
        'distance_unit' => 'mi',
        'device_type' => 'web',
    ],
]);

$prediction = OptimizationProblem::predictOptimizationTime($params);
Route4Me::simplePrint($prediction, true);
