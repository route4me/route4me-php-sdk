<?php

namespace Route4Me;

use Route4Me\Exception\ApiError;
use Route4Me\OA\Audit;

require_once __DIR__ . '/../../vendor/autoload.php';

Route4Me::setApiKey(Constants::API_KEY);
$audit = new Audit();

// Replace with your OA member and internal detected-route identifiers.
$memberId = '12345';
$internalRouteId = '67890';
$filters = ['timestamp_from' => 1704067200, 'timestamp_to' => 1704153600];

try {
    $route = $audit->getDetectedRoute($memberId, $internalRouteId, $filters);
    Route4Me::simplePrint($route, true);
} catch (ApiError $error) {
    echo 'Detected-route request failed with HTTP status ' . $error->getCode() . PHP_EOL;
}
