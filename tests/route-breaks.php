<?php

namespace Route4Me;

use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\V5\Routes\RouteBreaks;
use RuntimeException;

require_once __DIR__ . '/../vendor/autoload.php';

function curl_setopt_array($handle, $options)
{
    $GLOBALS['options'] = $options;

    return true;
}

function curl_setopt($handle, $option, $value)
{
    $GLOBALS['options'][$option] = $value;

    return true;
}

function curl_exec($handle)
{
    ++$GLOBALS['calls'];

    return $GLOBALS['response'];
}

function curl_getinfo($handle, $option)
{
    return $GLOBALS['code'];
}

putenv('ROUTE4ME_API_KEY=offline');
Route4Me::setBaseUrl('https://example.invalid');
$calls = 0;
$code = 200;
$response = '{"status":true}';
$argv = ['InsertRouteBreaks.php', 'first', 'second'];
ob_start();
require __DIR__ . '/../examples/Routes/InsertRouteBreaks.php';
$result = ob_get_clean();
$ids = ['first', 'second'];
$rule = ['type' => 'certain_number_of_locations', 'duration' => 900, 'params' => [7, 7]];
$expected = ['route_id' => $ids, 'breaks' => [$rule], 'replace_existing_breaks' => false];
if (json_decode($result, true) !== ['status' => true] || $calls !== 1
    || $options[CURLOPT_URL] !== 'https://wh.route4me.com/modules/api/v5.0/route-breaks'
    || !in_array('Authorization: Bearer offline', $options[CURLOPT_HTTPHEADER], true)
    || empty($options[CURLOPT_POST]) || !in_array('Content-Type: application/json', $options[CURLOPT_HTTPHEADER], true)
    || json_decode($options[CURLOPT_POSTFIELDS], true) !== $expected
    || Route4Me::getBaseUrl() !== 'https://example.invalid'
) {
    throw new RuntimeException('Incorrect route break example request');
}
$breaks = [];
foreach (['certain_number_of_travel_time', 'certain_number_of_service_time', 'certain_number_of_total_elapsed_time'] as $type) {
    $breaks[] = ['type' => $type, 'duration' => 300, 'params' => [900, 1800]];
}
RouteBreaks::insert([3 => 'first', 9 => 'second'], $breaks, true);
if (json_decode($options[CURLOPT_POSTFIELDS], true) !== ['route_id' => $ids, 'breaks' => $breaks, 'replace_existing_breaks' => true]) {
    throw new RuntimeException('Incorrect multiple break policy request');
}
foreach ([[[], [$rule]], [[$ids[0]], []], [[''], [$rule]]] as [$routes, $rules]) {
    $before = $calls;

    try {
        RouteBreaks::insert($routes, $rules);
    } catch (BadParam $error) {
        if ($calls === $before) {
            continue;
        }
    }
    throw new RuntimeException('Invalid route break input reached the transport');
}
$code = 422;
$response = '{"error":"Invalid break rule"}';

try {
    RouteBreaks::insert($ids, [$rule]);
} catch (ApiError $error) {
    if ($error->getCode() === 422 && $error->getMessage() === 'Invalid break rule') {
        return;
    }
}
throw new RuntimeException('Expected a route break API error');
