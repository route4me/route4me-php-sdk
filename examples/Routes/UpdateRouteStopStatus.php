<?php

use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\Route4Me;
use Route4Me\V5\Routes\RouteStopStatus;

require_once __DIR__ . '/../../vendor/autoload.php';

$key = getenv('ROUTE4ME_API_KEY');
if (!$key || count($argv) < 3) {
    fwrite(STDERR, 'Set ROUTE4ME_API_KEY and pass a status followed by one or more destination IDs.' . PHP_EOL);
    exit(1);
}
Route4Me::setApiKey($key);
$ids = [];
foreach (array_slice($argv, 2) as $value) {
    $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false) {
        fwrite(STDERR, 'Supply positive integer destination IDs.' . PHP_EOL);
        exit(1);
    }
    $ids[] = $id;
}

try {
    $result = RouteStopStatus::update($ids, $argv[1]);
    echo json_encode($result, JSON_THROW_ON_ERROR) . PHP_EOL;
} catch (BadParam $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
} catch (ApiError $error) {
    fwrite(STDERR, 'Route stop update failed (code ' . $error->getCode() . ').' . PHP_EOL);
    exit(1);
}
