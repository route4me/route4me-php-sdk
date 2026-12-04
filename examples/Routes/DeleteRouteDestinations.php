<?php

require_once __DIR__ . '/RouteExample.php';

use Route4Me\Address;
use Route4Me\Enum\Endpoint;
use Route4Me\Examples\RouteExample;
use Route4Me\Exception\ApiError;
use Route4Me\Route4Me;

$arguments = RouteExample::arguments('DeleteRouteDestinations.php DESTINATION_ID [DESTINATION_ID ...]', 1, PHP_INT_MAX);
$destinationIds = [];
foreach ($arguments as $argument) {
    $destinationIds[] = RouteExample::integer($argument, 1);
}
$address = new Address();
Route4Me::setBaseUrl(Endpoint::BASE_URL);

try {
    $result = $address->deleteRouteDestinations($destinationIds);
    RouteExample::complete();
} catch (ApiError $error) {
    RouteExample::failed($error);
}
