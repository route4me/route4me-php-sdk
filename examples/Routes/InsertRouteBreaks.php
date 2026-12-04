<?php

use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\Route4Me;
use Route4Me\V5\Routes\RouteBreaks;

require_once __DIR__ . '/../../vendor/autoload.php';

$key = getenv('ROUTE4ME_API_KEY');
$ids = array_slice($argv, 1);
if ($key === false || $key === '' || !$ids) {
    fwrite(STDERR, 'Set ROUTE4ME_API_KEY and pass one or more route IDs.' . PHP_EOL);
    exit(1);
}
Route4Me::setApiKey($key);

// Insert a fifteen-minute break after seven locations on each supplied route.
$break = [
    'type' => 'certain_number_of_locations',
    'duration' => 900,
    'params' => array_fill(0, count($ids), 7),
];

try {
    $result = RouteBreaks::insert($ids, [$break]);
    echo json_encode($result, JSON_THROW_ON_ERROR) . PHP_EOL;
} catch (BadParam | ApiError $error) {
    fwrite(STDERR, 'Could not insert route breaks (code ' . $error->getCode() . ').' . PHP_EOL);
    exit(1);
}
