<?php

use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\Route4Me;
use Route4Me\V5\TeamManagement\AccountSettings;

// Only the account owner or an admin can change geofences for the entire team.
// Check-in speed is always in miles per hour, including for metric accounts.
$apiKey = getenv('R4M_API_KEY');
$numbers = filter_var(array_slice($argv, 3), FILTER_VALIDATE_INT, [
    'flags' => FILTER_REQUIRE_ARRAY,
    'options' => ['min_range' => 0],
]);
if ($apiKey === false || trim($apiKey) === '' || count($argv) !== 6 || $argv[1] !== '--update-team'
    || in_array(false, $numbers, true)) {
    fwrite(STDERR, 'Set R4M_API_KEY and supply --update-team circle|rect SIZE_METRES TIME_SECONDS CURRENT_SPEED_MPH.' . PHP_EOL);
    exit(2);
}
if (!class_exists(Route4Me::class)) {
    require_once __DIR__ . '/../../vendor/autoload.php';
}
Route4Me::setApiKey($apiKey);

try {
    (new AccountSettings())->updateGeofence($argv[2], ...$numbers);
    echo 'Team geofence settings confirmed.' . PHP_EOL;
} catch (ApiError $error) {
    fwrite(STDERR, 'Team settings were not confirmed. Check owner or administrator permissions.' . PHP_EOL);
    exit(1);
} catch (BadParam $error) {
    fwrite(STDERR, 'Check the polygon type, size, time on site and current check-in speed.' . PHP_EOL);
    exit(2);
}
