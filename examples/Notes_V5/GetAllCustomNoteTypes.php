<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use Route4Me\Exception\ApiError;
use Route4Me\Route4Me;
use Route4Me\V5\Notes\CustomNoteTypes;

$apiKey = getenv('ROUTE4ME_API_KEY');
if (!$apiKey) {
    fwrite(STDERR, "Set ROUTE4ME_API_KEY before running this example.\n");
    exit(1);
}
Route4Me::setApiKey($apiKey);

try {
    $noteTypes = new CustomNoteTypes();
    echo json_encode($noteTypes->getAllCustomNoteTypes(), JSON_PRETTY_PRINT) . PHP_EOL;
} catch (ApiError $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
