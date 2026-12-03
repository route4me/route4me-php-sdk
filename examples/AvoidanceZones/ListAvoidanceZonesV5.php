<?php

use Route4Me\Exception\ApiError;
use Route4Me\Route4Me;
use Route4Me\V5\AvoidanceZones\AvoidanceZones;

require __DIR__ . '/../../vendor/autoload.php';

// Set ROUTE4ME_API_KEY and run php examples/AvoidanceZones/ListAvoidanceZonesV5.php.
$key = getenv('ROUTE4ME_API_KEY');
if ($key === false || $key === '') {
    fwrite(STDERR, 'Set ROUTE4ME_API_KEY before listing avoidance zones.' . PHP_EOL);
    exit(1);
}
Route4Me::setApiKey($key);

try {
    $page = AvoidanceZones::getAvoidanceZones();
    echo json_encode($page['results'], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . PHP_EOL;
} catch (ApiError $error) {
    fwrite(STDERR, 'Could not list avoidance zones (code ' . $error->getCode() . ').' . PHP_EOL);
    exit(1);
}
