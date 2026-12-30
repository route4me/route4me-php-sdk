<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\V5\Vehicles\CapacityProfiles;
use RuntimeException;
use stdClass;

spl_autoload_register(static function ($class) {
    $path = __DIR__ . '/../src/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});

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

function checkCapacityRequest($path, $method, array $query, $body)
{
    if (count($GLOBALS['requests']) !== 1) {
        throw new RuntimeException('Expected one capacity profile request');
    }
    $request = $GLOBALS['requests'][0];
    $url = 'https://wh.route4me.com/modules/api/v5.0/vehicle-capacity-profiles' . $path;
    $actualMethod = isset($request[CURLOPT_POST]) ? 'POST' : ($request[CURLOPT_CUSTOMREQUEST] ?? 'GET');
    $actualBody = $request[CURLOPT_POSTFIELDS] ?? null;
    if ($request[CURLOPT_URL] !== $url . ($query ? '?' . http_build_query($query) : '')
        || !in_array('Authorization: Bearer offline-key&+', $request[CURLOPT_HTTPHEADER], true)
        || $actualMethod !== $method || ($body === null ? $actualBody !== null : $actualBody !== json_encode((object)$body))
        || !in_array('Content-Type: application/json', $request[CURLOPT_HTTPHEADER], true)
        || !in_array('Accept: application/json', $request[CURLOPT_HTTPHEADER], true)
        || $request[CURLOPT_SSL_VERIFYHOST] !== 2 || $request[CURLOPT_SSL_VERIFYPEER] !== true) {
        throw new RuntimeException('Incorrect capacity profile request');
    }
    if (Route4Me::getBaseUrl() !== 'https://configured.invalid' || Route4Me::getApiKey() !== 'offline-key&+') {
        throw new RuntimeException('Capacity profiles changed caller configuration');
    }
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);

Route4Me::setBaseUrl('https://configured.invalid');
Route4Me::setApiKey('offline-key&+');
$profiles = new CapacityProfiles();
$query = ['page' => 2, 'per_page' => 3, 'order_by' => [['max_volume', 'asc']], 'filters' => ['search_query' => 'offline &+']];
$encodedQuery = $query;
$encodedQuery['filters'] = '{"search_query":"offline &+"}';
$body = [
    'name' => 'Offline "capacity"', 'max_volume' => 0, 'max_weight' => 1.5, 'max_items_number' => 0,
    'max_revenue' => 0, 'max_weight_unit' => 'kg', 'max_volume_unit' => 'm3', 'deleted_at' => null,
];
$input = $body + ['api_key' => 'ignored', 'unknown' => 'ignored'];
$cases = [
    ['getCapacityProfiles', [], '', 'GET', [], null],
    ['getCapacityProfiles', [(object)($query + ['api_key' => 'ignored', 'unknown' => 'ignored'])], '', 'GET', $encodedQuery, null],
    ['getCapacityProfiles', [['filters' => (object)['search_query' => 'van']]], '', 'GET', ['filters' => '{"search_query":"van"}'], null],
    ['getCapacityProfiles', [$encodedQuery], '', 'GET', $encodedQuery, null],
    ['getCapacityProfile', [17], '/17', 'GET', [], null],
    ['createCapacityProfile', [$input], '', 'POST', [], $body],
    ['createCapacityProfile', [(object)$input], '', 'POST', [], $body],
    ['createCapacityProfile', [[]], '', 'POST', [], []],
    ['updateCapacityProfile', ['17', (object)$input], '/17', 'PATCH', [], $body],
    ['updateCapacityProfile', [17, []], '/17', 'PATCH', [], []],
    ['deleteCapacityProfile', ['17'], '/17', 'DELETE', [], null],
];
foreach ($cases as [$method, $arguments, $path, $verb, $expectedQuery, $expectedBody]) {
    $original = serialize($arguments);
    foreach ([['data' => ['vehicle_capacity_profile_id' => 17], 'meta' => ['total' => 1], 'links' => []], ['data' => []], [], null] as $response) {
        $responseCode = $verb === 'POST' ? 201 : 200;
        $responseBody = json_encode($response);
        $requests = [];
        if (call_user_func_array([$profiles, $method], $arguments) !== $response || serialize($arguments) !== $original) {
            throw new RuntimeException('Capacity profile response or caller input changed');
        }
        checkCapacityRequest($path, $verb, $expectedQuery, $expectedBody);
    }
    $responseCode = 403;
    $responseBody = '{"error":"Offline denied"}';
    $requests = [];

    try {
        call_user_func_array([$profiles, $method], $arguments);
        throw new RuntimeException('Capacity profile API error was suppressed');
    } catch (ApiError $error) {
        if ($error->getCode() !== 403 || $error->getMessage() !== 'Offline denied' || $error->getSource() !== $responseBody) {
            throw new RuntimeException('Capacity profile API error details changed', 0, $error);
        }
    }
    checkCapacityRequest($path, $verb, $expectedQuery, $expectedBody);
}
foreach ([null, '', ' ', '0', 0, -1, false, 1.5, '17/other', [], new stdClass()] as $invalidId) {
    foreach (['getCapacityProfile', 'updateCapacityProfile', 'deleteCapacityProfile'] as $method) {
        $requests = [];

        try {
            $arguments = $method === 'updateCapacityProfile' ? [$invalidId, $body] : [$invalidId];
            call_user_func_array([$profiles, $method], $arguments);
            throw new RuntimeException('Invalid capacity profile ID was accepted');
        } catch (BadParam $error) {
            if ($requests !== []) {
                throw new RuntimeException('Invalid profile ID reached the transport');
            }
        }
    }
}
foreach ([null, 'invalid', false, 7] as $invalidBody) {
    foreach (['createCapacityProfile', 'updateCapacityProfile'] as $method) {
        $requests = [];

        try {
            $arguments = $method === 'updateCapacityProfile' ? [17, $invalidBody] : [$invalidBody];
            call_user_func_array([$profiles, $method], $arguments);
            throw new RuntimeException('Invalid capacity profile body was accepted');
        } catch (BadParam $error) {
            if ($requests !== []) {
                throw new RuntimeException('Invalid profile body reached the transport');
            }
        }
    }
}
$responseCode = 204;
$responseBody = '';
$requests = [];
if ($profiles->deleteCapacityProfile(17) !== true) {
    throw new RuntimeException('No-content capacity profile response changed');
}
checkCapacityRequest('/17', 'DELETE', [], null);

$previousKey = getenv('ROUTE4ME_API_KEY');
putenv('ROUTE4ME_API_KEY=offline-key&+');
$inputFile = tempnam(sys_get_temp_dir(), 'capacity-offline-');

try {
    file_put_contents($inputFile, json_encode($input));
    $commands = [
        [['list'], '', 'GET', null],
        [['get', '17'], '/17', 'GET', null],
        [['create', $inputFile], '', 'POST', $body],
        [['update', '17', $inputFile], '/17', 'PATCH', $body],
        [['delete', '17'], '/17', 'DELETE', null],
    ];
    foreach ($commands as [$arguments, $path, $verb, $expectedBody]) {
        $responseCode = 200;
        $responseBody = '{"data":[]}';
        $requests = [];
        ob_start();

        try {
            (static function ($arguments) {
                $argv = array_merge(['CapacityProfiles.php'], $arguments);
                require __DIR__ . '/../examples/Vehicles_V5/CapacityProfiles.php';
            })($arguments);
            $output = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        if ($output !== 'Vehicle capacity profile response received.' . PHP_EOL) {
            throw new RuntimeException('Capacity profile example emitted unexpected output');
        }
        checkCapacityRequest($path, $verb, [], $expectedBody);
    }
} finally {
    unlink($inputFile);
    putenv($previousKey === false ? 'ROUTE4ME_API_KEY' : 'ROUTE4ME_API_KEY=' . $previousKey);
}
$requests = [];
Route4Me::makeRequst(['url' => '/subsequent', 'method' => 'GET']);
if ($requests[0][CURLOPT_URL] !== 'https://configured.invalid/subsequent'
    || !in_array('Authorization: Bearer offline-key&+', $requests[0][CURLOPT_HTTPHEADER], true)) {
    throw new RuntimeException('Capacity profile operation affected a subsequent request');
}
restore_error_handler();
