<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use Route4Me\Exception\ApiError;
use Route4Me\Route4Me;
use Route4Me\V5\Notes\CustomNoteTypes;

$apiKey = getenv('ROUTE4ME_API_KEY');
if (!$apiKey || $argc < 3) {
    fwrite(STDERR, "Set ROUTE4ME_API_KEY and pass a type followed by its values.\n");
    exit(1);
}
Route4Me::setApiKey($apiKey);

try {
    $noteTypes = new CustomNoteTypes();
    $result = $noteTypes->createCustomNoteType([
        'type' => $argv[1],
        'values' => array_slice($argv, 2),
    ]);
    echo json_encode($result, JSON_PRETTY_PRINT) . PHP_EOL;
} catch (ApiError $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
