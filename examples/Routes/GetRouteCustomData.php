<?php

namespace Route4Me;

use Route4Me\Exception\ApiError;
use Route4Me\V5\Routes\AddonRoutesApi\Route;

require_once __DIR__ . '/../../vendor/autoload.php';

Route4Me::setApiKey(Constants::API_KEY);

// Replace with an existing route ID from your account.
$routeId = '00000000000000000000000000000000';

try {
    $customData = Route::getRouteCustomData($routeId);
    Route4Me::simplePrint($customData, true);
} catch (ApiError $error) {
    echo $error->getMessage() . PHP_EOL;
}
