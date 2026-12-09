<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\V5\Routes\DynamicInsert;
use RuntimeException;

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

function checkDestinationLookup(array $body)
{
    if (count($GLOBALS['requests']) !== 1) {
        throw new RuntimeException('Expected one destination lookup request');
    }
    $request = $GLOBALS['requests'][0];
    $url = 'https://wh.route4me.com/modules/api/v5.0/routes/lookup-for-new-destination';
    if ($request[CURLOPT_URL] !== $url
        || !in_array('Authorization: Bearer offline-key', $request[CURLOPT_HTTPHEADER], true)
        || ($request[CURLOPT_POST] ?? null) !== 1 || isset($request[CURLOPT_CUSTOMREQUEST])
        || $request[CURLOPT_POSTFIELDS] !== json_encode($body)
        || !in_array('Content-Type: application/json', $request[CURLOPT_HTTPHEADER], true)
        || !in_array('Accept: application/json', $request[CURLOPT_HTTPHEADER], true)
        || $request[CURLOPT_SSL_VERIFYHOST] !== 2 || $request[CURLOPT_SSL_VERIFYPEER] !== true) {
        throw new RuntimeException('Incorrect destination lookup request');
    }
    if (Route4Me::getBaseUrl() !== 'https://configured.invalid' || Route4Me::getApiKey() !== 'offline-key') {
        throw new RuntimeException('Destination lookup changed caller configuration');
    }
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);

Route4Me::setBaseUrl('https://configured.invalid');
Route4Me::setApiKey('offline-key');
$lookup = new DynamicInsert();
$criteria = [
    'scheduled_for' => '2030-01-01', 'lat' => 0, 'lng' => 0, 'insert_mode' => 'beginning_of_route',
    'recommend_by' => 'duration', 'lookup_results_limit' => 0, 'max_increase_percent_allowed' => 0,
    'route_ids' => ['offline-first', 'offline-second', 'offline-first'],
];
$input = $criteria + ['api_key' => 'ignored', 'unknown' => 'ignored', 'route_info_server' => 'ignored'];
$expected = ['route_info_server' => 'v5'] + $criteria;
$record = [
    'route_id' => 'offline-first', 'route_name' => 'Offline route', 'recommended_insertion_stop_number' => 0,
    'old_distance' => 0, 'new_distance' => 1.5, 'old_time' => 0, 'new_time' => 1.5,
    'percentage_distance_increase' => 0, 'percentage_time_increase' => 0, 'time_violation' => 0,
    'future_field' => false,
];
$cases = [
    [$input, $expected],
    [(object)$input, $expected],
    [['lat' => 0, 'lng' => 0, 'scheduled_for' => null, 'route_ids' => []],
        ['route_info_server' => 'v5', 'lat' => 0, 'lng' => 0, 'route_ids' => []]],
    [[], ['route_info_server' => 'v5']],
];
foreach ($cases as [$params, $body]) {
    $original = serialize($params);
    foreach ([[$record], [], null] as $result) {
        $responseCode = 200;
        $responseBody = json_encode($result);
        $requests = [];
        if ($lookup->lookForNewDestination($params) !== $result || serialize($params) !== $original) {
            throw new RuntimeException('Lookup response or caller criteria changed');
        }
        checkDestinationLookup($body);
    }
    $responseCode = 422;
    $responseBody = '{"error":"Offline invalid criteria"}';
    $requests = [];

    try {
        $lookup->lookForNewDestination($params);
        throw new RuntimeException('Destination lookup error was suppressed');
    } catch (ApiError $error) {
        if ($error->getCode() !== 422 || $error->getMessage() !== 'Offline invalid criteria' || $error->getSource() !== $responseBody) {
            throw new RuntimeException('Destination lookup error details changed', 0, $error);
        }
    }
    checkDestinationLookup($body);
}
foreach ([null, false, 7, 'invalid'] as $invalid) {
    $requests = [];

    try {
        $lookup->lookForNewDestination($invalid);
        throw new RuntimeException('Invalid lookup criteria were accepted');
    } catch (BadParam $error) {
        if ($requests !== []) {
            throw new RuntimeException('Invalid lookup criteria reached transport');
        }
    }
}
$previousKey = getenv('ROUTE4ME_API_KEY');
putenv('ROUTE4ME_API_KEY=offline-key');
$inputFile = tempnam(sys_get_temp_dir(), 'lookup-offline-');

try {
    file_put_contents($inputFile, json_encode($input));
    $responseCode = 200;
    $responseBody = json_encode([$record]);
    $requests = [];
    ob_start();

    try {
        (static function ($inputFile) {
            $argv = ['LookupForNewDestination.php', $inputFile];
            require __DIR__ . '/../examples/Routes/LookupForNewDestination.php';
        })($inputFile);
        $output = ob_get_contents();
    } finally {
        ob_end_clean();
    }
    if ($output !== 'Destination lookup response received.' . PHP_EOL) {
        throw new RuntimeException('Destination lookup example emitted unexpected output');
    }
    checkDestinationLookup($expected);
} finally {
    unlink($inputFile);
    putenv($previousKey === false ? 'ROUTE4ME_API_KEY' : 'ROUTE4ME_API_KEY=' . $previousKey);
}
$requests = [];
Route4Me::makeRequst(['url' => '/subsequent', 'method' => 'GET']);
if ($requests[0][CURLOPT_URL] !== 'https://configured.invalid/subsequent'
    || !in_array('Authorization: Bearer offline-key', $requests[0][CURLOPT_HTTPHEADER], true)) {
    throw new RuntimeException('Destination lookup affected a subsequent request');
}
restore_error_handler();
