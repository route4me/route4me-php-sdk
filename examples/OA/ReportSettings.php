<?php

use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\OA\ReportSettings;
use Route4Me\Route4Me;

if (!class_exists(Route4Me::class)) {
    require_once __DIR__ . '/../../vendor/autoload.php';
}

// Set ROUTE4ME_API_KEY in the environment, then supply an explicit user ID:
// php ReportSettings.php get USER_ID
// php ReportSettings.php delete USER_ID
// php ReportSettings.php create USER_ID SETTINGS_JSON_FILE [DESCRIPTION]
// The create input file contains only the settings object. Supported fields:
// cost_per_accident, accidents_per_million_miles, resource_base_pay,
// service_time_per_hour, miles_per_gallon, drive_time_per_hour,
// metric_tons_of_co2_per_mile, member_id, stop_cost, operating_cost_mile,
// gallon_fuel_cost. Set member_id explicitly when needed; it is independent
// of USER_ID. Creating or deleting settings changes the specified user's data.
$apiKey = getenv('ROUTE4ME_API_KEY');
$operation = $argv[1] ?? '';
$arguments = array_slice($argv, 2);
if ($apiKey === false || trim($apiKey) === ''
    || !in_array($operation, ['get', 'create', 'delete'], true)
    || ($operation === 'create' ? !in_array(count($arguments), [2, 3], true) : count($arguments) !== 1)
) {
    fwrite(STDERR, 'Set ROUTE4ME_API_KEY and supply a command and its arguments as documented above.' . PHP_EOL);
    exit(1);
}
Route4Me::setApiKey($apiKey);
$reportSettings = new ReportSettings();

try {
    switch ($operation) {
        case 'get':
            $result = $reportSettings->getReportSettings($arguments[0]);
            break;
        case 'delete':
            $result = $reportSettings->deleteReportSettings($arguments[0]);
            break;
        case 'create':
            if (!is_file($arguments[1]) || !is_readable($arguments[1])) {
                throw new BadParam('The settings JSON file must be readable.');
            }
            $settings = json_decode(file_get_contents($arguments[1]), false, 512, JSON_THROW_ON_ERROR);
            if (!is_object($settings)) {
                throw new BadParam('The settings JSON file must contain an object.');
            }
            $params = ['user_id' => $arguments[0], 'settings' => $settings];
            if (isset($arguments[2])) {
                $params['description'] = $arguments[2];
            }
            $result = $reportSettings->createReportSettings($params);
            break;
    }
    // Use $result in your application; avoid logging account settings or keys.
    echo 'Report settings operation completed.' . PHP_EOL;
} catch (ApiError $error) {
    fwrite(STDERR, 'Report settings request failed (HTTP ' . $error->getCode() . ').' . PHP_EOL);
    exit(1);
} catch (BadParam | JsonException $error) {
    fwrite(STDERR, 'Invalid report settings input.' . PHP_EOL);
    exit(1);
}
