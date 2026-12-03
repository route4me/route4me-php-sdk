<?php

namespace Route4Me;

use Route4Me\Exception\ApiError;
use Route4Me\OA\Analysis;

$apiKey = getenv('R4M_API_KEY');
if ($argc !== 3 || $apiKey === false || $apiKey === '' || $argv[1] === '' || !ctype_digit($argv[1]) || !ctype_digit($argv[2])) {
    fwrite(STDERR, 'Usage: php examples/OA/Analysis/GetMonitoring.php FROM_TS TO_TS' . PHP_EOL);
    fwrite(STDERR, 'Set R4M_API_KEY in the environment before running this example.' . PHP_EOL);
    exit(2);
}

require_once __DIR__ . '/../../../vendor/autoload.php';

Route4Me::setApiKey($apiKey);
$analysis = new Analysis();

try {
    $response = $analysis->getMonitoring([
        'start' => 0,
        'length' => 10,
        'ts_from' => (int)$argv[1],
        'ts_to' => (int)$argv[2],
    ]);
} catch (ApiError $error) {
    fwrite(STDERR, 'Analysis request failed with HTTP status ' . $error->getCode() . PHP_EOL);
    exit(1);
}

echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
