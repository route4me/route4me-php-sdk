<?php

namespace Route4Me;

use Route4Me\Exception\ApiError;
use Route4Me\OA\Audit;

require_once __DIR__ . '/../../vendor/autoload.php';

Route4Me::setApiKey(Constants::API_KEY);
$audit = new Audit();

// Replace with your OA member ID and desired time range.
$memberId = '12345';
$filters = ['timestamp_from' => 1704067200, 'timestamp_to' => 1704153600];

try {
    $routes = $audit->getDetectedRoutes($memberId, $filters);
    Route4Me::simplePrint($routes, true);
} catch (ApiError $error) {
    echo 'Detected-route request failed with HTTP status ' . $error->getCode() . PHP_EOL;
}
