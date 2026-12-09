<?php

namespace Route4Me;

use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use RuntimeException;

spl_autoload_register(static function ($class) {
    $path = __DIR__ . '/../src/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});

// The SDK resolves these cURL functions in its own namespace.
function curl_init()
{
    return (object)['options' => []];
}

function curl_setopt_array($handle, $options)
{
    $handle->options = array_replace($handle->options, $options);

    return true;
}

function curl_setopt($handle, $option, $value)
{
    $handle->options[$option] = $value;

    return true;
}

function curl_exec($handle)
{
    $GLOBALS['distanceRequests'][] = $handle->options;

    return $GLOBALS['distanceBody'];
}

function curl_getinfo($handle, $option)
{
    if ($option !== CURLINFO_HTTP_CODE) {
        throw new RuntimeException('Unexpected cURL info option');
    }

    return $GLOBALS['distanceStatus'];
}

function curl_error($handle)
{
    return '';
}

function curl_close($handle)
{
}

$distanceRequests = [];
$distanceBody = '';
$distanceStatus = 200;
$start = 'A & B + Unit 2';
$end = 'C/D?building=4#north';
$key = 'offline+key';
Route4Me::setApiKey($key);
Route4Me::setBaseUrl('https://distance.invalid/configured');
$distance = new Distance();

foreach ([['', $end], [$start, '']] as [$from, $to]) {
    try {
        $distance->calculate($from, $to);
        throw new RuntimeException('Expected BadParam for an empty distance endpoint');
    } catch (BadParam $error) {
        if ($distanceRequests !== []) {
            throw new RuntimeException('Empty input reached the transport');
        }
    }
}

$bodies = ['0', '12.50', "{\"distance\": 12.50}\n", 'Missing or invalid start and end address.'];
foreach ($bodies as $distanceBody) {
    if ($distance->calculate($start, $end) !== $distanceBody) {
        throw new RuntimeException('Distance response did not preserve the raw body');
    }
}

$distanceStatus = 422;
$distanceBody = '{"error":"Distance unavailable"}';

try {
    $distance->calculate($start, $end);
    throw new RuntimeException('Expected ApiError for an HTTP error');
} catch (ApiError $error) {
    if ($error->getCode() !== 422 || $error->getMessage() !== 'Distance unavailable' || $error->getSource() !== $distanceBody) {
        throw new RuntimeException('Distance HTTP error lost its status, message, or body', 0, $error);
    }
}

if (count($distanceRequests) !== count($bodies) + 1) {
    throw new RuntimeException('Unexpected number of distance requests');
}
foreach ($distanceRequests as $request) {
    $url = parse_url($request[CURLOPT_URL]);
    parse_str($url['query'], $query);
    ksort($query);
    if ($url['scheme'] !== 'https' || $url['host'] !== 'distance.invalid'
        || $url['path'] !== '/configured/api/distance.php' || isset($url['fragment'])
        || $query !== ['end' => $end, 'start' => $start]
        || !in_array('Authorization: Bearer ' . $key, $request[CURLOPT_HTTPHEADER], true)
        || ($request[CURLOPT_CUSTOMREQUEST] ?? 'GET') !== 'GET'
        || !empty($request[CURLOPT_POST]) || isset($request[CURLOPT_POSTFIELDS])
    ) {
        throw new RuntimeException('Unexpected distance request URL, query, method, or body');
    }
}
