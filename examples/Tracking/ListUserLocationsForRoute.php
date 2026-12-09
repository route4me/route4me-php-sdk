<?php

namespace Route4Me;

use Route4Me\Exception\ApiError;
use Route4Me\Tracking\Track;

$apiKey = getenv('R4M_API_KEY');
if ($argc !== 2 || $argv[1] === '' || $apiKey === false || $apiKey === '') {
    fwrite(STDERR, 'Usage: R4M_API_KEY=... php examples/Tracking/ListUserLocationsForRoute.php ROUTE_ID' . PHP_EOL);
    exit(2);
}

require_once __DIR__ . '/../../vendor/autoload.php';
Route4Me::setApiKey($apiKey);

try {
    $members = Track::getUserLocationsForRoute($argv[1]);
    echo 'Members with a position on this route: ' . count($members) . PHP_EOL;
} catch (ApiError $error) {
    fwrite(STDERR, 'User-location request failed with HTTP status ' . $error->getCode() . PHP_EOL);
    exit(1);
}
