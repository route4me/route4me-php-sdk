<?php

namespace Route4Me;

use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\OA\RouteData;
use RuntimeException;

require_once __DIR__ . '/../vendor/autoload.php';

function curl_setopt_array($handle, $options)
{
    $GLOBALS['options'] = $options;

    return true;
}

function curl_exec($handle)
{
    ++$GLOBALS['transfers'];

    return $GLOBALS['response'];
}

function curl_getinfo($handle, $option)
{
    return $GLOBALS['code'];
}

putenv('ROUTE4ME_API_KEY=offline');
Route4Me::setBaseUrl('https://example.invalid');
$transfers = 0;
$code = 200;
foreach ([
    ['route', '', ['route_id' => 'example', 'addresses' => []]],
    ['actual', 'actual/', ['algorithm_type' => 'example', 'raw_track' => []]],
    ['combined', 'combined/', ['data' => [], 'metadata' => ['example' => true]]],
] as [$view, $path, $expected]) {
    $response = json_encode($expected);
    $argv = ['route-data.php', $view, 'route /1'];
    $before = $transfers;
    ob_start();
    require __DIR__ . '/../examples/OA/route-data.php';
    $actual = json_decode(ob_get_clean(), true, 512, JSON_THROW_ON_ERROR);
    if ($actual !== $expected || $transfers !== $before + 1
        || $options[CURLOPT_URL] !== 'https://oa.route4me.com/api/v1/route-data-proxy/' . $path . 'route%20%2F1'
        || !in_array('Authorization: Bearer offline', $options[CURLOPT_HTTPHEADER], true)
        || !in_array('Accept: application/json', $options[CURLOPT_HTTPHEADER], true)
        || Route4Me::getBaseUrl() !== 'https://example.invalid'
    ) {
        throw new RuntimeException('Unexpected OA route data request or result for ' . $view);
    }
}
$before = $transfers;
foreach (['', '.', '..'] as $id) {
    try {
        RouteData::getActualRoute($id);
    } catch (BadParam $error) {
        if ($before === $transfers) {
            continue;
        }
    }
    throw new RuntimeException('Expected an invalid route ID to fail before transfer');
}
$code = 404;
$response = '{"errors":["Unknown route"]}';

try {
    RouteData::getCombinedRoute('missing');
} catch (ApiError $error) {
    if ($error->getCode() === 404 && $error->getMessage() === 'Unknown route') {
        return;
    }
}
throw new RuntimeException('Expected a route data API error');
