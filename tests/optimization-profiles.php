<?php

namespace Route4Me;

use ErrorException;
use InvalidArgumentException;
use Route4Me\Exception\ApiError;
use Route4Me\V5\OptimizationProfiles\OptimizationProfiles;
use RuntimeException;

spl_autoload_register(static function ($class) {
    $path = __DIR__ . '/../src/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});

// Every cURL operation is intercepted, including mutating requests.
function curl_init()
{
    return (object)['options' => []];
}

function curl_setopt_array($handle, $options)
{
    $handle->options = $options;

    return true;
}

function curl_setopt($handle, $option, $value)
{
    $handle->options[$option] = $value;

    return true;
}

function curl_exec($handle)
{
    $GLOBALS['requests'][] = $handle->options;

    return $GLOBALS['responseBody'];
}

function curl_getinfo($handle, $option)
{
    if ($option !== CURLINFO_HTTP_CODE) {
        throw new RuntimeException('Unexpected cURL info option');
    }

    return $GLOBALS['responseCode'];
}

function curl_error($handle)
{
    return '';
}

function curl_close($handle)
{
}

function checkProfileRequest($path, $method, $body)
{
    if (count($GLOBALS['requests']) !== 1) {
        throw new RuntimeException('Expected exactly one optimization profile request');
    }
    $request = $GLOBALS['requests'][0];
    $expectedUrl = 'https://wh.route4me.com/modules/api/v5.0/optimization-profiles' . $path;
    $actualMethod = isset($request[CURLOPT_POST]) ? 'POST' : ($request[CURLOPT_CUSTOMREQUEST] ?? 'GET');
    if ($request[CURLOPT_URL] !== $expectedUrl || $actualMethod !== $method
        || ($request[CURLOPT_POSTFIELDS] ?? null) !== $body
        || !in_array('Accept: application/json', $request[CURLOPT_HTTPHEADER], true)
        || !in_array('Authorization: Bearer offline-key&+', $request[CURLOPT_HTTPHEADER], true)
        || $request[CURLOPT_SSL_VERIFYHOST] !== 2 || $request[CURLOPT_SSL_VERIFYPEER] !== true
    ) {
        throw new RuntimeException('Incorrect optimization profile request');
    }
    if ($body !== null && !in_array('Content-Type: application/json', $request[CURLOPT_HTTPHEADER], true)) {
        throw new RuntimeException('Missing optimization profile JSON content type');
    }
    if (Route4Me::getBaseUrl() !== 'https://configured.invalid' || Route4Me::getApiKey() !== 'offline-key&+') {
        throw new RuntimeException('Optimization profile request changed shared configuration');
    }
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);

Route4Me::setApiKey('offline-key&+');
Route4Me::setBaseUrl('https://configured.invalid');
$profiles = new OptimizationProfiles();
$profileId = 'offline/profile ?#';
$encodedId = '/offline%2Fprofile%20%3F%23';
$update = [
    'profile_name' => 'An "escaped" profile',
    'is_default' => false,
    'avoid_highways' => false,
    'break_profile_id' => 'offline-break',
    'depot_latitude' => 0,
    'depot_longitude' => -0.5,
    'max_stops_count' => 0,
    'mixed_fleet_vehicles_ids' => ['offline-vehicle'],
    'speed_cap' => 12.5,
];
$create = [
    'profile_name' => 'Weekday routes',
    'is_default' => false,
    'driver_id' => null,
    'max_stops_count' => 0,
    'depots' => [['id' => null, 'title' => 'Depot A', 'extra' => ['lat' => 0, 'lng' => -0.5]]],
];
$settings = [
    'routing_profile_id' => 'offline-routing', 'equipment_types' => ['lift'],
    'facility_equipment_types' => ['dock'], 'extra_service_time_start' => 0,
    'extra_service_time_end' => 60, 'max_pickup_to_dropoff_time' => 300,
    'max_time_between_stops' => 600, 'mixed_fleet_capacity_profiles' => [],
];
$update += $settings + ['depots' => $create['depots']];
$create += ['break_profile_id' => 'offline-break'] + $settings;
$unsupported = ['breaks_enabled' => true, 'breaks_mode' => 1, 'breaks_mode_params' => [],
    'breaks_repeats_number' => 2, 'breaks_duration' => 60, 'unrelated' => 'excluded'];
$created = ['optimization_profile_id' => 'offline-created', 'profile_name' => 'Weekday routes', 'is_default' => false];
$savedItems = [
    [
        'guid' => 'offline-profile-guid',
        'id' => 'offline-profile-id',
        'parts' => [
            [
                'guid' => 'offline-part-guid',
                'data' => (object)['enabled' => false, 'limit' => 0, 'value' => 12.5],
                'config' => (object)[],
            ],
        ],
    ],
    ['guid' => 'offline-second-guid', 'parts' => []],
];
$saveBody = ['items' => $savedItems];
$deleteBody = ['items' => [['id' => 'offline-first'], ['id' => 'offline-second']]];
$cases = [
    ['createOptimizationProfile', [$create + $unsupported], '', 'POST', json_encode($create), $created],
    ['createOptimizationProfile', [['profile_name' => '0']], '', 'POST', '{"profile_name":"0"}', ['profile_name' => '0']],
    ['getOptimizationProfiles', [], '/data-list', 'GET', null, ['items' => []]],
    ['getOptimizationProfiles', [], '/data-list', 'GET', null, ['items' => [$update + ['optimization_profile_id' => 'offline-id']]]],
    ['getOptimizationProfileById', [$profileId], $encodedId, 'GET', null, ['data' => $update]],
    ['getOptimizationProfileById', ['0'], '/0', 'GET', null, ['data' => null]],
    ['saveEntities', [$saveBody + ['unrelated' => 'excluded']], '/save-entities', 'POST', json_encode($saveBody), $saveBody],
    ['saveEntities', [['items' => [8 => $savedItems[0], 12 => $savedItems[1]]]], '/save-entities', 'POST', json_encode($saveBody), ['items' => []]],
    ['deleteEntities', [$deleteBody + ['unrelated' => 'excluded']], '/delete-entities', 'POST', json_encode($deleteBody), ['items' => []]],
    ['updateOptimizationProfile', [$profileId, $update + $unsupported], $encodedId, 'PUT', json_encode($update), ['data' => $update]],
    ['updateOptimizationProfile', [$profileId, []], $encodedId, 'PUT', '{}', ['data' => []]],
    ['updateOptimizationProfile', [$profileId, ['profile_name' => 'N', 'driver_id' => null, 'unrelated' => null]],
        $encodedId, 'PUT', '{"profile_name":"N","driver_id":null}', ['data' => ['profile_name' => 'N', 'driver_id' => null]]],
    ['deleteOptimizationProfile', [$profileId], $encodedId, 'DELETE', null, ['status' => true]],
    ['deleteOptimizationProfile', [$profileId], $encodedId, 'DELETE', null, ['status' => false]],
];
foreach ($cases as [$method, $arguments, $path, $verb, $body, $response]) {
    $originalArguments = serialize($arguments);
    $responseCode = 200;
    $responseBody = json_encode($response);
    $requests = [];
    if (call_user_func_array([$profiles, $method], $arguments) !== json_decode($responseBody, true)) {
        throw new RuntimeException('Optimization profile response envelope changed');
    }
    checkProfileRequest($path, $verb, $body);
    if (serialize($arguments) !== $originalArguments) {
        throw new RuntimeException('Optimization profile caller input changed');
    }

    // Decoding an empty object or null must not create a typed model error.
    foreach (['{}', 'null'] as $emptyResponse) {
        $responseBody = $emptyResponse;
        $requests = [];
        if (call_user_func_array([$profiles, $method], $arguments) !== json_decode($emptyResponse, true)) {
            throw new RuntimeException('Empty optimization profile response changed');
        }
        checkProfileRequest($path, $verb, $body);
    }
    $responseCode = 403;
    $responseBody = '{"error":"Access denied"}';
    $requests = [];
    $errorThrown = false;

    try {
        call_user_func_array([$profiles, $method], $arguments);
    } catch (ApiError $error) {
        $errorThrown = true;
        if ($error->getCode() !== 403 || $error->getMessage() !== 'Access denied' || $error->getSource() !== $responseBody) {
            throw new RuntimeException('Optimization profile error details changed', 0, $error);
        }
    }
    if (!$errorThrown) {
        throw new RuntimeException('Optimization profile API error was suppressed');
    }
    checkProfileRequest($path, $verb, $body);
}
$responseCode = 406;
$responseBody = '{"messages":{"profile_name":["Name already used"]}}';
$requests = [];

try {
    $profiles->createOptimizationProfile($create);
    throw new RuntimeException('Profile creation validation error was suppressed');
} catch (ApiError $error) {
    if ($error->getCode() !== 406 || $error->getMessage() !== 'profile_name: Name already used'
        || $error->getSource() !== $responseBody
    ) {
        throw new RuntimeException('Profile creation lost the validation error details', 0, $error);
    }
}
checkProfileRequest('', 'POST', json_encode($create));

$responseCode = 204;
$responseBody = '';
$requests = [];
if ($profiles->deleteOptimizationProfile($profileId) !== true) {
    throw new RuntimeException('No-content deletion response changed');
}
checkProfileRequest($encodedId, 'DELETE', null);
$invalidCalls = [
    ['createOptimizationProfile', [[]]],
    ['createOptimizationProfile', [['profile_name' => null]]],
    ['createOptimizationProfile', [['profile_name' => ' ']]],
    ['createOptimizationProfile', [['profile_name' => false]]],
    ['getOptimizationProfileById', ['']],
    ['deleteOptimizationProfile', [' ']],
    ['updateOptimizationProfile', ['', $update]],
    ['saveEntities', [[]]],
    ['saveEntities', [['items' => []]]],
    ['saveEntities', [['items' => (object)['id' => 'offline-id']]]],
    ['deleteEntities', [['items' => null]]],
    ['deleteEntities', [['items' => []]]],
    ['deleteEntities', [['items' => 'offline-id']]],
];
foreach ($invalidCalls as [$method, $arguments]) {
    $requests = [];
    $errorThrown = false;

    try {
        call_user_func_array([$profiles, $method], $arguments);
    } catch (InvalidArgumentException $error) {
        $errorThrown = true;
    }
    if (!$errorThrown || $requests !== []) {
        throw new RuntimeException('Missing optimization profile input reached the transport');
    }
}

// Exercise each runnable example command with temporary, synthetic input only.
$inputFile = tempnam(sys_get_temp_dir(), 'profile-offline-');
$previousApiKey = getenv('ROUTE4ME_API_KEY');
putenv('ROUTE4ME_API_KEY=offline-key&+');
$exampleCases = [
    [['create', $inputFile], $create, '', 'POST', json_encode($create)],
    [['list'], null, '/data-list', 'GET', null],
    [['get', $profileId], null, $encodedId, 'GET', null],
    [['update', $profileId, $inputFile], $update, $encodedId, 'PUT', json_encode($update)],
    [['delete', $profileId], null, $encodedId, 'DELETE', null],
    [['save-entities', $inputFile], $saveBody, '/save-entities', 'POST', json_encode($saveBody)],
    [['delete-entities', $inputFile], $deleteBody, '/delete-entities', 'POST', json_encode($deleteBody)],
];

try {
    foreach ($exampleCases as [$arguments, $input, $path, $verb, $body]) {
        file_put_contents($inputFile, json_encode($input));
        $responseCode = 200;
        $responseBody = '{"status":true}';
        $requests = [];
        ob_start();

        try {
            (static function ($arguments) {
                $argv = array_merge(['OptimizationProfiles.php'], $arguments);
                require __DIR__ . '/../examples/OptimizationProfiles/OptimizationProfiles.php';
            })($arguments);
            $output = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        if ($output !== 'Optimization profile operation completed.' . PHP_EOL) {
            throw new RuntimeException('Example emitted unexpected response or credential data');
        }
        checkProfileRequest($path, $verb, $body);
    }
} finally {
    unlink($inputFile);
    putenv($previousApiKey === false ? 'ROUTE4ME_API_KEY' : 'ROUTE4ME_API_KEY=' . $previousApiKey);
}
$responseCode = 200;
$responseBody = '[]';
$requests = [];
Route4Me::makeRequst(['url' => '/subsequent', 'method' => 'GET']);
if ($requests[0][CURLOPT_URL] !== 'https://configured.invalid/subsequent'
    || !in_array('Authorization: Bearer offline-key&+', $requests[0][CURLOPT_HTTPHEADER], true)
) {
    throw new RuntimeException('Optimization profile requests changed a later request');
}
restore_error_handler();
