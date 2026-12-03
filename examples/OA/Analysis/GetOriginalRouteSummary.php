<?php

namespace Route4Me;

use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\OA\Analysis;

$apiKey = getenv('R4M_API_KEY');
if ($argc !== 2 || $apiKey === false || $apiKey === '' || $argv[1] === '') {
    fwrite(STDERR, 'Usage: php examples/OA/Analysis/GetOriginalRouteSummary.php ORIGINAL_ROUTE_ID' . PHP_EOL);
    fwrite(STDERR, 'Set R4M_API_KEY in the environment before running this example.' . PHP_EOL);
    exit(2);
}

require_once __DIR__ . '/../../../vendor/autoload.php';

Route4Me::setApiKey($apiKey);
$analysis = new Analysis();

try {
    $response = $analysis->getOriginalRouteSummary($argv[1], [
        'show_savings' => true,
        'show_business_summary' => true,
        'show_location_analysis_summary' => true,
        'show_location_analysis' => true,
        'show_detailed_routes_analysis' => true,
    ]);
} catch (ApiError $error) {
    fwrite(STDERR, 'Analysis request failed with HTTP status ' . $error->getCode() . PHP_EOL);
    exit(1);
} catch (BadParam $error) {
    fwrite(STDERR, 'The analysis identifier must be nonempty and cannot be a dot path segment.' . PHP_EOL);
    exit(2);
}

echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
