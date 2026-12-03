<?php

namespace Route4Me;

use Route4Me\Exception\ApiError;
use Route4Me\OA\Analysis;

$apiKey = getenv('R4M_API_KEY');
if ($argc !== 4 || $apiKey === false || $apiKey === '' || $argv[1] === '' || !ctype_digit($argv[2]) || !ctype_digit($argv[3])) {
    fwrite(STDERR, 'Usage: php examples/OA/Analysis/DownloadReport.php MEMBER_ID FROM_TS TRIM_TS' . PHP_EOL);
    fwrite(STDERR, 'Set R4M_API_KEY in the environment before running this example.' . PHP_EOL);
    fwrite(STDERR, 'Optional output: append > report.xls to save the downloaded bytes.' . PHP_EOL);
    exit(2);
}

require_once __DIR__ . '/../../../vendor/autoload.php';

Route4Me::setApiKey($apiKey);
$analysis = new Analysis();

try {
    $response = $analysis->downloadReport([
        'member_id' => $argv[1],
        'from_ts' => (int)$argv[2],
        'trim_ts' => (int)$argv[3],
        'format' => 'xls',
    ]);
} catch (ApiError $error) {
    fwrite(STDERR, 'Analysis request failed with HTTP status ' . $error->getCode() . PHP_EOL);
    exit(1);
}

// Only report bytes go to stdout; failures and usage go to stderr.
if (@fwrite(STDOUT, $response) !== strlen($response)) {
    fwrite(STDERR, 'Could not write the complete report to stdout.' . PHP_EOL);
    exit(1);
}
