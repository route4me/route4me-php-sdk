<?php

use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\Route4Me;
use Route4Me\V5\TeamManagement\TeamManagement;

if (!class_exists(Route4Me::class)) {
    require_once __DIR__ . '/../../vendor/autoload.php';
}

// Set ROUTE4ME_API_KEY in the environment.
// php examples/TeamManagement/AddSkillsToDriver.php USER_ID SKILL [SKILL ...]
// Each skill is one argument. The request sends their comma-joined value in custom_data.
$apiKey = getenv('ROUTE4ME_API_KEY');
$userId = isset($argv[1]) ? filter_var($argv[1], FILTER_VALIDATE_INT) : false;
if ($apiKey === false || trim($apiKey) === '' || $userId === false || count($argv) < 3) {
    fwrite(STDERR, 'Set ROUTE4ME_API_KEY. Usage: php AddSkillsToDriver.php USER_ID SKILL [SKILL ...]' . PHP_EOL);
    exit(1);
}
$previousKey = Route4Me::getApiKey();
$previousBaseUrl = Route4Me::getBaseUrl();
$exitCode = 0;

try {
    Route4Me::setApiKey($apiKey);
    $team = new TeamManagement();
    $member = $team->addSkillsToDriver($userId, array_slice($argv, 2));
    // Use the returned member in your application without printing account data.
    echo 'Driver skills update response received.' . PHP_EOL;
} catch (ApiError $error) {
    fwrite(STDERR, 'Driver skills update failed (HTTP ' . $error->getCode() . ').' . PHP_EOL);
    $exitCode = 1;
} catch (BadParam $error) {
    fwrite(STDERR, 'Invalid driver skills or account key.' . PHP_EOL);
    $exitCode = 1;
} finally {
    Route4Me::setApiKey($previousKey);
    Route4Me::setBaseUrl($previousBaseUrl);
}
if ($exitCode !== 0) {
    exit($exitCode);
}
