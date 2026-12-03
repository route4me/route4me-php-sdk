<?php

use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\OA\Stops;
use Route4Me\Route4Me;

require_once __DIR__ . '/../../vendor/autoload.php';

$key = getenv('ROUTE4ME_API_KEY');
$file = $argv[1] ?? '';
if (!$key || !is_file($file) || !is_readable($file)) {
    fwrite(STDERR, 'Set ROUTE4ME_API_KEY and pass a readable OA stop detection request JSON file.' . PHP_EOL);
    exit(1);
}
Route4Me::setApiKey($key);
try {
    $input = json_decode(file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
    if (!isset($input['trace'], $input['max_distance'], $input['vehicle_median_int'])
        || !is_array($input['trace']) || !is_numeric($input['max_distance']) || !is_numeric($input['vehicle_median_int'])
    ) {
        throw new BadParam('Supply trace, max_distance and vehicle_median_int in the request file.');
    }
    $result = Stops::detect($input['trace'], (float) $input['max_distance'], (float) $input['vehicle_median_int']);
    echo json_encode($result, JSON_THROW_ON_ERROR) . PHP_EOL;
} catch (JsonException | BadParam $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
} catch (ApiError $error) {
    fwrite(STDERR, 'Stop detection failed (code ' . $error->getCode() . ').' . PHP_EOL);
    exit(1);
}
