<?php

use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\Route4Me;
use Route4Me\V5\RecurringRoutes\Schedules;

if (!class_exists(Route4Me::class)) {
    require_once __DIR__ . '/../../vendor/autoload.php';
}

// Set ROUTE4ME_API_KEY and explicitly name the route whose schedule items
// should be deleted: php DeleteRouteScheduleItems.php ROUTE_ID
$apiKey = getenv('ROUTE4ME_API_KEY');
if ($apiKey === false || trim($apiKey) === '' || count($argv) !== 2) {
    fwrite(STDERR, 'Set ROUTE4ME_API_KEY and supply the route ID whose schedule items should be deleted.' . PHP_EOL);
    exit(1);
}
Route4Me::setApiKey($apiKey);
$schedules = new Schedules();

try {
    $result = $schedules->deleteRouteScheduleItems($argv[1]);
    if ($result !== true && (!is_array($result) || ($result['status'] ?? null) !== true)) {
        fwrite(STDERR, 'The API did not confirm deletion of the route schedule items.' . PHP_EOL);
        exit(1);
    }
    echo 'Route schedule items deleted.' . PHP_EOL;
} catch (ApiError $error) {
    fwrite(STDERR, 'Schedule item deletion failed (HTTP ' . $error->getCode() . ').' . PHP_EOL);
    exit(1);
} catch (BadParam $error) {
    fwrite(STDERR, 'A valid route ID is required.' . PHP_EOL);
    exit(1);
}
