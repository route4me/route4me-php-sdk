<?php

namespace Route4Me;

use Route4Me\Exception\ApiError;
use Route4Me\V5\Routes\AddonRoutesApi\Route;

require_once __DIR__ . '/../../vendor/autoload.php';

Route4Me::setApiKey(Constants::API_KEY);

try {
    $keys = Route::getRouteCustomDataKeys();
    Route4Me::simplePrint($keys, true);
} catch (ApiError $error) {
    echo $error->getMessage() . PHP_EOL;
}
