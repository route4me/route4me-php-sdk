<?php

namespace Route4Me;

use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\OA\Analysis;

$apiKey = getenv('R4M_API_KEY');
if ($argc !== 2 || $apiKey === false || $apiKey === '' || $argv[1] === '') {
    fwrite(STDERR, 'Usage: php examples/OA/Analysis/DownloadRoutesComparisonReport.php ANALYZED_ROUTE_ID' . PHP_EOL);
    fwrite(STDERR, 'Set R4M_API_KEY in the environment before running this example.' . PHP_EOL);
    fwrite(STDERR, 'Optional output: append > report.xls to save the downloaded bytes.' . PHP_EOL);
    exit(2);
}

require_once __DIR__ . '/../../../vendor/autoload.php';

Route4Me::setApiKey($apiKey);
$analysis = new Analysis();

try {
    $response = $analysis->downloadRoutesComparisonReport($argv[1], ['format' => 'xls']);
} catch (ApiError $error) {
    fwrite(STDERR, 'Analysis request failed with HTTP status ' . $error->getCode() . PHP_EOL);
    exit(1);
} catch (BadParam $error) {
    fwrite(STDERR, 'The analysis identifier must be nonempty and cannot be a dot path segment.' . PHP_EOL);
    exit(2);
}

// Only report bytes go to stdout; failures and usage go to stderr.
if (@fwrite(STDOUT, $response) !== strlen($response)) {
    fwrite(STDERR, 'Could not write the complete report to stdout.' . PHP_EOL);
    exit(1);
}
