<?php

use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\Route4Me;
use Route4Me\V5\TeamManagement\Files;

// Set R4M_API_KEY, then run:
// php examples/TeamManagement/UploadFile.php FILE_PATH TAGS
// This performs the published team-file upload; it does not import team users.
$apiKey = getenv('R4M_API_KEY');
if ($apiKey === false || trim($apiKey) === '' || count($argv) !== 3) {
    fwrite(STDERR, 'Set R4M_API_KEY and supply FILE_PATH TAGS.' . PHP_EOL);
    exit(2);
}
if (!class_exists(Route4Me::class)) {
    require_once __DIR__ . '/../../vendor/autoload.php';
}
Route4Me::setApiKey($apiKey);

try {
    $result = (new Files())->upload($argv[1], $argv[2]);
    // Use the returned file metadata without logging account or download details.
    echo 'Team file upload completed.' . PHP_EOL;
} catch (ApiError $error) {
    fwrite(STDERR, 'Team file upload failed with HTTP status ' . $error->getCode() . PHP_EOL);
    exit(1);
} catch (BadParam $error) {
    fwrite(STDERR, 'Supply a readable team file and a tags string.' . PHP_EOL);
    exit(2);
}
