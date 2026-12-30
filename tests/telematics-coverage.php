<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Exception\ApiError;
use Route4Me\V5\Vehicles\DataTypes\Vehicle;
use RuntimeException;

spl_autoload_register(static function ($class) {
    $path = __DIR__ . '/../src/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});

// Intercept the synchronization requests, including the CLI example.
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

function checkTelematicsRequest($url, $method, $body, $expectedBaseUrl)
{
    if (count($GLOBALS['requests']) !== 1) {
        throw new RuntimeException('Expected exactly one telematics request');
    }
    $request = $GLOBALS['requests'][0];
    $actualMethod = isset($request[CURLOPT_POST]) ? 'POST' : ($request[CURLOPT_CUSTOMREQUEST] ?? 'GET');
    if ($request[CURLOPT_URL] !== $url
        || !in_array('Authorization: Bearer offline-key', $request[CURLOPT_HTTPHEADER], true)
        || $actualMethod !== $method || ($request[CURLOPT_POSTFIELDS] ?? null) !== $body
        || isset($request[CURLOPT_CUSTOMREQUEST])
        || $request[CURLOPT_SSL_VERIFYHOST] !== 2 || $request[CURLOPT_SSL_VERIFYPEER] !== true
    ) {
        throw new RuntimeException('Incorrect telematics request or credential scope');
    }
    if ($body !== null && (!in_array('Content-Type: application/json', $request[CURLOPT_HTTPHEADER], true)
        || !in_array('Accept: application/json', $request[CURLOPT_HTTPHEADER], true))) {
        throw new RuntimeException('Missing vehicle synchronization JSON headers');
    }
    if (Route4Me::getBaseUrl() !== $expectedBaseUrl || Route4Me::getApiKey() !== 'offline-key') {
        throw new RuntimeException('Telematics method changed caller configuration');
    }
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);

$vehicle = new Vehicle();
// The existing constructor's global host reset is handled separately by #160.
Route4Me::setBaseUrl('https://configured.invalid');
Route4Me::setApiKey('offline-key');
$syncUrl = 'https://wh.route4me.com/modules/api/v5.0/vehicles/sync/pending';
$sync = [
    'vehicle_id' => 'offline-vehicle',
    'vehicle_alias' => 'An "escaped" alias',
    'vehicle_cost_new' => 0,
    'purchased_new' => false,
    'is_operational' => false,
    'facility_ids' => [],
    'member_id' => 0,
    'external_telematics_vehicle_id' => 'external-17',
    'mpg_city' => 12.5,
    'r4m_telematics_gateway_connection_id' => 7,
    'r4m_telematics_gateway_vehicle_id' => 8,
    'vehicle_capacity_profile_id' => 11,
    'client_reference_id' => 'fleet-123',
    'color_id' => 5,
    'fuel_tank_capacity' => 44.5,
    'fuel_tank_capacity_unit' => 'l',
    'labels' => ['east', 'van'],
    'metadata' => ['active' => false, 'priority' => 0],
];
$input = $sync + ['api_key' => 'ignored', 'api_token' => 'ignored', 'external_telematics_vehicle_ids' => 'ignored', 'unknown' => 'ignored'];
$cases = [
    [$input, json_encode($sync), $sync],
    [(object)$input, json_encode($sync), $sync],
    [[], '{}', []],
];
foreach ($cases as [$params, $body, $result]) {
    $original = serialize($params);
    $responseCode = 201;
    foreach ([$result, [], null] as $response) {
        $responseBody = json_encode($response);
        $requests = [];
        if ($vehicle->syncPendingTelematicsData($params) !== $response || serialize($params) !== $original) {
            throw new RuntimeException('Telematics response or caller input changed');
        }
        checkTelematicsRequest($syncUrl, 'POST', $body, 'https://configured.invalid');
    }
    $responseCode = 403;
    $responseBody = '{"error":"Offline denied"}';
    $requests = [];

    try {
        $vehicle->syncPendingTelematicsData($params);
        throw new RuntimeException('Telematics API error was suppressed');
    } catch (ApiError $error) {
        if ($error->getCode() !== 403 || $error->getMessage() !== 'Offline denied' || $error->getSource() !== $responseBody) {
            throw new RuntimeException('Telematics API error details changed', 0, $error);
        }
    }
    checkTelematicsRequest($syncUrl, 'POST', $body, 'https://configured.invalid');
}
$responseCode = 204;
$responseBody = '';
$requests = [];
if ($vehicle->syncPendingTelematicsData($sync) !== true) {
    throw new RuntimeException('No-content synchronization response changed');
}
checkTelematicsRequest($syncUrl, 'POST', json_encode($sync), 'https://configured.invalid');

// Exercise the CLI with synthetic environment values and vehicle data.
$previousKey = getenv('ROUTE4ME_API_KEY');
putenv('ROUTE4ME_API_KEY=offline-key');
$inputFile = tempnam(sys_get_temp_dir(), 'telematics-offline-');

try {
    file_put_contents($inputFile, json_encode($input));
    Route4Me::setBaseUrl('');
    $responseCode = 200;
    $responseBody = '{"status":true}';
    $requests = [];
    ob_start();

    try {
        (static function ($inputFile) {
            $argv = ['SyncPendingTelematicsData.php', '7', '8', $inputFile];
            require __DIR__ . '/../examples/Vehicles_V5/SyncPendingTelematicsData.php';
        })($inputFile);
        $output = ob_get_contents();
    } finally {
        ob_end_clean();
    }
    if ($output !== 'Vehicle telematics synchronization response received.' . PHP_EOL) {
        throw new RuntimeException('Telematics example emitted private data or unexpected output');
    }
    checkTelematicsRequest($syncUrl, 'POST', json_encode($sync), '');
} finally {
    unlink($inputFile);
    putenv($previousKey === false ? 'ROUTE4ME_API_KEY' : 'ROUTE4ME_API_KEY=' . $previousKey);
}
Route4Me::setBaseUrl('https://configured.invalid');
$responseBody = '[]';
$requests = [];
$vehicle->syncPendingTelematicsData($sync);
checkTelematicsRequest($syncUrl, 'POST', json_encode($sync), 'https://configured.invalid');
$requests = [];
Route4Me::makeRequst(['url' => '/subsequent', 'method' => 'GET']);
checkTelematicsRequest('https://configured.invalid/subsequent', 'GET', null, 'https://configured.invalid');
restore_error_handler();
