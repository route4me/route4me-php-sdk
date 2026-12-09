<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\TelematicsGateway\TelematicsVendor;
use Route4Me\V5\Vehicles\DataTypes\Vehicle;
use RuntimeException;

spl_autoload_register(static function ($class) {
    $path = __DIR__ . '/../src/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});

// Neither vendor reads nor vehicle synchronization opens a provider connection.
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

function checkTelematicsRequest($url, $method, array $query, $body, $expectedBaseUrl)
{
    if (count($GLOBALS['requests']) !== 1) {
        throw new RuntimeException('Expected exactly one telematics request');
    }
    $request = $GLOBALS['requests'][0];
    $expectedUrl = $url . ($query === [] ? '' : '?' . http_build_query($query));
    $actualMethod = isset($request[CURLOPT_POST]) ? 'POST' : ($request[CURLOPT_CUSTOMREQUEST] ?? 'GET');
    if ($request[CURLOPT_URL] !== $expectedUrl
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
$apiToken = 'offline token &+?#';
$vendorUrl = 'https://api.route4me.com/api.v4/telematics/vendors.php';
$syncUrl = 'https://wh.route4me.com/modules/api/v5.0/vehicles/sync/pending';
$sync = [
    'vehicle_id' => 'offline-vehicle',
    'vehicle_alias' => 'An "escaped" alias',
    'vehicle_cost_new' => 0,
    'purchased_new' => false,
    'is_operational' => false,
    'facility_ids' => [],
    'member_id' => 0,
    'external_telematics_vehicle_ids' => 17,
    'mpg_city' => 12.5,
    'r4m_telematics_gateway_connection_id' => 7,
    'r4m_telematics_gateway_vehicle_id' => 8,
];
$input = $sync + ['api_key' => 'ignored', 'api_token' => 'ignored', 'external_telematics_vehicle_id' => 'ignored', 'unknown' => 'ignored'];
$cases = [
    [[TelematicsVendor::class, 'getTelematicsVendorsInfo'], [$apiToken], $vendorUrl, 'GET',
        ['api_token' => $apiToken], null, [['id' => 7, 'name' => 'Offline vendor']]],
    [[$vehicle, 'syncPendingTelematicsData'], [$input], $syncUrl, 'POST', [], json_encode($sync), $sync],
    [[$vehicle, 'syncPendingTelematicsData'], [(object)$input], $syncUrl, 'POST', [], json_encode($sync), $sync],
    [[$vehicle, 'syncPendingTelematicsData'], [[]], $syncUrl, 'POST', [], '{}', []],
];
foreach ($cases as [$call, $arguments, $url, $verb, $query, $body, $result]) {
    $originalArguments = serialize($arguments);
    $responseCode = $verb === 'POST' ? 201 : 200;
    foreach ([$result, [], null] as $response) {
        $responseBody = json_encode($response);
        $requests = [];
        if (call_user_func_array($call, $arguments) !== $response || serialize($arguments) !== $originalArguments) {
            throw new RuntimeException('Telematics response or caller input changed');
        }
        checkTelematicsRequest($url, $verb, $query, $body, 'https://configured.invalid');
    }
    $responseCode = 403;
    $responseBody = '{"error":"Offline denied"}';
    $requests = [];

    try {
        call_user_func_array($call, $arguments);
        throw new RuntimeException('Telematics API error was suppressed');
    } catch (ApiError $error) {
        if ($error->getCode() !== 403 || $error->getMessage() !== 'Offline denied' || $error->getSource() !== $responseBody) {
            throw new RuntimeException('Telematics API error details changed', 0, $error);
        }
    }
    checkTelematicsRequest($url, $verb, $query, $body, 'https://configured.invalid');
}
foreach (['', ' '] as $invalidToken) {
    $requests = [];

    try {
        TelematicsVendor::getTelematicsVendorsInfo($invalidToken);
        throw new RuntimeException('Empty telematics token was accepted');
    } catch (BadParam $error) {
        if ($requests !== []) {
            throw new RuntimeException('Empty telematics token reached the transport');
        }
    }
}
$responseCode = 204;
$responseBody = '';
$requests = [];
if ($vehicle->syncPendingTelematicsData($sync) !== true) {
    throw new RuntimeException('No-content synchronization response changed');
}
checkTelematicsRequest($syncUrl, 'POST', [], json_encode($sync), 'https://configured.invalid');

// The public vendor catalog remains a separate existing resource.
$responseCode = 200;
$responseBody = '{"vendors":[]}';
$requests = [];
if (TelematicsVendor::GetTelematicsVendors(['vendors' => '7,8']) !== ['vendors' => []]) {
    throw new RuntimeException('Existing vendor comparison response changed');
}
checkTelematicsRequest('https://telematics.route4me.com/api/vendors.php', 'GET', ['vendors' => '7,8'], null, 'https://configured.invalid');

// Exercise both CLI files with synthetic environment values and vehicle data.
$previousKey = getenv('ROUTE4ME_API_KEY');
$previousToken = getenv('ROUTE4ME_TELEMATICS_API_TOKEN');
putenv('ROUTE4ME_API_KEY=offline-key');
putenv('ROUTE4ME_TELEMATICS_API_TOKEN=' . $apiToken);
$inputFile = tempnam(sys_get_temp_dir(), 'telematics-offline-');
$examples = [
    ['TelematicsGateway/GetVendorsInfo.php', [], $vendorUrl, 'GET', ['api_token' => $apiToken], null,
        'Telematics vendor information received.'],
    ['Vehicles_V5/SyncPendingTelematicsData.php', ['7', '8', $inputFile], $syncUrl, 'POST', [], json_encode($sync),
        'Vehicle telematics synchronization response received.'],
];

try {
    file_put_contents($inputFile, json_encode($input));
    foreach ($examples as [$filename, $arguments, $url, $verb, $query, $body, $message]) {
        // Use an explicit default so this check also works after #160 removes
        // the Vehicle constructor's existing host reset.
        Route4Me::setBaseUrl('');
        $responseBody = '{"status":true}';
        $requests = [];
        ob_start();

        try {
            (static function ($filename, $arguments) {
                $argv = array_merge([$filename], $arguments);
                require __DIR__ . '/../examples/' . $filename;
            })($filename, $arguments);
            $output = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        if ($output !== $message . PHP_EOL) {
            throw new RuntimeException('Telematics example emitted private data or unexpected output');
        }
        checkTelematicsRequest($url, $verb, $query, $body, '');
    }
} finally {
    unlink($inputFile);
    putenv($previousKey === false ? 'ROUTE4ME_API_KEY' : 'ROUTE4ME_API_KEY=' . $previousKey);
    putenv($previousToken === false ? 'ROUTE4ME_TELEMATICS_API_TOKEN' : 'ROUTE4ME_TELEMATICS_API_TOKEN=' . $previousToken);
}
Route4Me::setBaseUrl('https://configured.invalid');
$responseBody = '[]';
$requests = [];
$vehicle->syncPendingTelematicsData($sync);
TelematicsVendor::getTelematicsVendorsInfo($apiToken);
$requests = [];
Route4Me::makeRequst(['url' => '/subsequent', 'method' => 'GET']);
checkTelematicsRequest('https://configured.invalid/subsequent', 'GET', [], null, 'https://configured.invalid');
restore_error_handler();
