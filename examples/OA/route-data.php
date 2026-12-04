<?php

use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\OA\RouteData;
use Route4Me\Route4Me;

require_once __DIR__ . '/../../vendor/autoload.php';

$key = getenv('ROUTE4ME_API_KEY');
if (!$key || count($argv) !== 3) {
    fwrite(STDERR, 'Set ROUTE4ME_API_KEY and pass route with a route ID, or actual or combined with an analyzed route ID.' . PHP_EOL);
    exit(1);
}
Route4Me::setApiKey($key);

try {
    switch ($argv[1]) {
        case 'route':
            $data = RouteData::getRoute($argv[2]);
            break;
        case 'actual':
            $data = RouteData::getActualRoute($argv[2]);
            break;
        case 'combined':
            $data = RouteData::getCombinedRoute($argv[2]);
            break;
        default:
            throw new BadParam('Choose route, actual, or combined.');
    }
    echo json_encode($data, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . PHP_EOL;
} catch (BadParam $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
} catch (ApiError $error) {
    fwrite(STDERR, 'Route data request failed (code ' . $error->getCode() . ').' . PHP_EOL);
    exit(1);
}
