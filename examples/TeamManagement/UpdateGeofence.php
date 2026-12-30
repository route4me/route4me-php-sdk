<?php

use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\Route4Me;
use Route4Me\V5\TeamManagement\AccountSettings;

// Only the account owner or an admin can change geofences for the entire team.
// Look up the team's current check-in speed before running this example.
$apiKey = getenv('R4M_API_KEY');
if ($apiKey === false || trim($apiKey) === '' || count($argv) !== 6 || $argv[1] !== '--update-team'
    || !is_numeric($argv[3]) || !is_numeric($argv[4]) || !is_numeric($argv[5])) {
    fwrite(STDERR, 'Set R4M_API_KEY and supply --update-team circle|rect SIZE_METRES TIME_ON_SITE CURRENT_CHECKIN_SPEED.' . PHP_EOL);
    exit(2);
}
if (!class_exists(Route4Me::class)) {
    require_once __DIR__ . '/../../vendor/autoload.php';
}
Route4Me::setApiKey($apiKey);

try {
    (new AccountSettings())->updateGeofence($argv[2], (float)$argv[3], (float)$argv[4], (float)$argv[5]);
    echo 'Team geofence settings updated.' . PHP_EOL;
} catch (ApiError $error) {
    fwrite(STDERR, 'Update failed with HTTP status ' . $error->getCode() . PHP_EOL);
    exit(1);
} catch (BadParam $error) {
    fwrite(STDERR, 'Check the polygon type, size, time on site and current check-in speed.' . PHP_EOL);
    exit(2);
}
