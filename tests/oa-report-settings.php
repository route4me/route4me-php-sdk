<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\OA\ReportSettings;
use RuntimeException;

spl_autoload_register(static function ($class) {
    $path = __DIR__ . '/../src/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});

// No native cURL handle or provider request is used by any operation.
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

function checkReportSettingsRequest($method, $userId, $body)
{
    if (count($GLOBALS['requests']) !== 1) {
        throw new RuntimeException('Expected exactly one OA report settings request');
    }
    $request = $GLOBALS['requests'][0];
    $url = parse_url($request[CURLOPT_URL]);
    parse_str($url['query'] ?? '', $query);
    $expectedQuery = $method === 'POST' ? [] : ['user_id' => (string)$userId];
    $actualMethod = isset($request[CURLOPT_POST]) ? 'POST' : ($request[CURLOPT_CUSTOMREQUEST] ?? 'GET');
    if ($url['scheme'] !== 'https' || $url['host'] !== 'oa.route4me.com'
        || $url['path'] !== '/api/v1/report/settings/' || $query !== $expectedQuery
        || $actualMethod !== $method || ($request[CURLOPT_POSTFIELDS] ?? null) !== $body
        || !in_array('Accept: application/json', $request[CURLOPT_HTTPHEADER], true)
        || !in_array('Authorization: Bearer offline-key', $request[CURLOPT_HTTPHEADER], true)
        || $request[CURLOPT_SSL_VERIFYHOST] !== 2 || $request[CURLOPT_SSL_VERIFYPEER] !== true
    ) {
        throw new RuntimeException('Incorrect OA report settings request');
    }
    if ($body !== null && !in_array('Content-Type: application/json', $request[CURLOPT_HTTPHEADER], true)) {
        throw new RuntimeException('Missing report settings JSON content type');
    }
    if (Route4Me::getBaseUrl() !== 'https://configured.invalid' || Route4Me::getApiKey() !== 'offline-key') {
        throw new RuntimeException('Report settings request changed shared configuration');
    }
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);

Route4Me::setApiKey('offline-key');
Route4Me::setBaseUrl('https://configured.invalid');
$reportSettings = new ReportSettings();
$userId = '0007 /?&+';
$settings = [
    'cost_per_accident' => 0,
    'accidents_per_million_miles' => 0.25,
    'resource_base_pay' => 12.5,
    'service_time_per_hour' => 0,
    'miles_per_gallon' => 7.5,
    'drive_time_per_hour' => 0,
    'metric_tons_of_co2_per_mile' => 0.0002,
    'member_id' => '0042',
    'stop_cost' => 0,
    'operating_cost_mile' => 1.5,
    'gallon_fuel_cost' => '2.50',
];
$createBody = ['user_id' => $userId, 'description' => '', 'settings' => (object)$settings];
$response = [
    'created_at' => 'offline-created',
    'description' => '',
    'report_settings' => ['ID' => 7],
    'settings' => $settings,
    'settings_id' => 7,
    'updated_at' => 'offline-updated',
    'user_id' => $userId,
];
$input = [
    'user_id' => $userId,
    'description' => '',
    'settings' => $settings + ['user_id' => 'excluded', 'api_key' => 'excluded'],
    'api_key' => 'excluded',
    'member_id' => 'excluded',
];
$objectInput = $input;
$objectInput['settings'] = (object)$input['settings'];
$cases = [
    ['getReportSettings', [$userId], 'GET', $userId, null, $response],
    ['getReportSettings', [17], 'GET', 17, null, []],
    ['getReportSettings', ['0'], 'GET', '0', null, []],
    ['createReportSettings', [$input], 'POST', null, json_encode($createBody), $response],
    ['createReportSettings', [$objectInput], 'POST', null, json_encode($createBody), $response],
    ['createReportSettings', [['user_id' => 17, 'settings' => ['stop_cost' => 0]]], 'POST', null,
        '{"user_id":17,"settings":{"stop_cost":0}}', $response],
    ['createReportSettings', [['user_id' => 17, 'settings' => []]], 'POST', null,
        '{"user_id":17,"settings":{}}', $response],
    ['createReportSettings', [['user_id' => 17]], 'POST', null, '{"user_id":17}', $response],
    ['deleteReportSettings', [$userId], 'DELETE', $userId, null, ['message' => 'Offline deletion result']],
];
foreach ($cases as [$method, $arguments, $verb, $queryUserId, $body, $result]) {
    $originalArguments = serialize($arguments);
    $responseCode = $verb === 'POST' ? 201 : 200;
    foreach ([$result, [], null] as $response) {
        $responseBody = json_encode($response);
        $requests = [];
        if (call_user_func_array([$reportSettings, $method], $arguments) !== $response) {
            throw new RuntimeException('Report settings response fields or envelope changed');
        }
        checkReportSettingsRequest($verb, $queryUserId, $body);
    }
    if (serialize($arguments) !== $originalArguments) {
        throw new RuntimeException('Report settings caller input changed');
    }
    $responseCode = 403;
    $responseBody = '{"error":"Offline access denied"}';
    $requests = [];
    $errorThrown = false;

    try {
        call_user_func_array([$reportSettings, $method], $arguments);
    } catch (ApiError $error) {
        $errorThrown = true;
        if ($error->getCode() !== 403 || $error->getMessage() !== 'Offline access denied' || $error->getSource() !== $responseBody) {
            throw new RuntimeException('Report settings API error details changed', 0, $error);
        }
    }
    if (!$errorThrown) {
        throw new RuntimeException('Report settings API error was suppressed');
    }
    checkReportSettingsRequest($verb, $queryUserId, $body);
}
$responseCode = 204;
$responseBody = '';
$requests = [];
if ($reportSettings->deleteReportSettings($userId) !== true) {
    throw new RuntimeException('No-content deletion result changed');
}
checkReportSettingsRequest('DELETE', $userId, null);
foreach ([null, '', ' ', false, 1.5, [], (object)[]] as $invalidId) {
    foreach ([['getReportSettings', [$invalidId]], ['deleteReportSettings', [$invalidId]],
        ['createReportSettings', [['user_id' => $invalidId]]]] as [$method, $arguments]) {
        $requests = [];
        $errorThrown = false;

        try {
            call_user_func_array([$reportSettings, $method], $arguments);
        } catch (BadParam $error) {
            $errorThrown = true;
        }
        if (!$errorThrown || $requests !== []) {
            throw new RuntimeException('Invalid OA user ID reached the transport');
        }
    }
}
$requests = [];

try {
    $reportSettings->createReportSettings(['user_id' => 17, 'settings' => 'invalid']);
    throw new RuntimeException('Invalid settings object was accepted');
} catch (BadParam $error) {
    if ($requests !== []) {
        throw new RuntimeException('Invalid settings object reached the transport');
    }
}

// Run each example command against the same in-process transport.
$inputFile = tempnam(sys_get_temp_dir(), 'report-settings-offline-');
$previousApiKey = getenv('ROUTE4ME_API_KEY');
putenv('ROUTE4ME_API_KEY=offline-key');
$exampleCases = [
    [['get', $userId], 'GET', $userId, null],
    [['delete', $userId], 'DELETE', $userId, null],
    [['create', $userId, $inputFile, ''], 'POST', null, json_encode($createBody)],
    [['create', $userId, $inputFile], 'POST', null, json_encode(['user_id' => $userId, 'settings' => (object)$settings])],
];

try {
    file_put_contents($inputFile, json_encode((object)$settings));
    foreach ($exampleCases as [$arguments, $verb, $queryUserId, $body]) {
        $responseCode = 200;
        $responseBody = '{"message":"Offline response"}';
        $requests = [];
        ob_start();

        try {
            (static function ($arguments) {
                $argv = array_merge(['ReportSettings.php'], $arguments);
                require __DIR__ . '/../examples/OA/ReportSettings.php';
            })($arguments);
            $output = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        if ($output !== 'Report settings operation completed.' . PHP_EOL) {
            throw new RuntimeException('Example emitted unexpected account settings or credential data');
        }
        checkReportSettingsRequest($verb, $queryUserId, $body);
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
    || !in_array('Authorization: Bearer offline-key', $requests[0][CURLOPT_HTTPHEADER], true)) {
    throw new RuntimeException('Report settings requests changed a later request');
}
restore_error_handler();
