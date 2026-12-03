<?php

use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\Route4Me;
use Route4Me\V5\Routes\Exporter;

// Set R4M_API_KEY in the environment. Successful bytes go directly to stdout:
// php examples/Routes/ExportRoute.php ROUTE_ID [FORMAT] [true|false] [COLUMN ...]
// php examples/Routes/ExportRoute.php ROUTE_ID csv true > route.csv
// The boolean controls all_custom_fields and defaults to true. FORMAT defaults
// to csv. Pass column names as separate arguments; quote names containing spaces.
$apiKey = getenv('R4M_API_KEY');
if ($apiKey === false || trim($apiKey) === '' || count($argv) < 2) {
    fwrite(STDERR, 'Set R4M_API_KEY and supply ROUTE_ID [FORMAT] [true|false] [COLUMN ...].' . PHP_EOL);
    exit(2);
}
if (!class_exists(Route4Me::class)) {
    require_once __DIR__ . '/../../vendor/autoload.php';
}
Route4Me::setApiKey($apiKey);

try {
    $flag = strtolower($argv[3] ?? 'true');
    if (!in_array($flag, ['true', 'false'], true)) {
        throw new BadParam('The all_custom_fields argument must be true or false.');
    }
    $exporter = new Exporter();
    echo $exporter->exportRoute($argv[1], [
        'format' => $argv[2] ?? 'csv',
        'all_custom_fields' => $flag === 'true',
        'columns' => array_slice($argv, 4),
    ]);
} catch (ApiError $error) {
    fwrite(STDERR, 'Route export failed with HTTP status ' . $error->getCode() . PHP_EOL);
    exit(1);
} catch (BadParam $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(2);
}
