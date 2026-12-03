<?php

use Route4Me\Exception\ApiError;
use Route4Me\OA\VehicleInfo;
use Route4Me\Route4Me;

require_once __DIR__ . '/../../vendor/autoload.php';

$key = getenv('ROUTE4ME_API_KEY');
$limit = filter_var($argv[1] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$key || $limit === false) {
    fwrite(STDERR, 'Set ROUTE4ME_API_KEY and pass a positive result limit.' . PHP_EOL);
    exit(1);
}

Route4Me::setApiKey($key);

try {
    $page = VehicleInfo::getAll($limit);
    echo json_encode($page, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . PHP_EOL;
} catch (ApiError $error) {
    fwrite(STDERR, 'Vehicle information request failed (code ' . $error->getCode() . ').' . PHP_EOL);
    exit(1);
}
