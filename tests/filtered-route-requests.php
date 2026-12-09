<?php

namespace Route4Me;

use Route4Me\Exception\ApiError;
use Route4Me\V5\Routes\AddonRoutesApi\Route;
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
    return $GLOBALS['response'];
}

function curl_getinfo($handle, $option)
{
    return $GLOBALS['status'];
}

function expectRouteRequest($result, string $expectedUrl, $expectedBody)
{
    $options = $GLOBALS['options'];
    if ($options[CURLOPT_URL] !== $expectedUrl || ($options[CURLOPT_POST] ?? null) !== 1
        || !in_array('Content-Type: application/json', $options[CURLOPT_HTTPHEADER], true)
        || !in_array('Authorization: Bearer offline', $options[CURLOPT_HTTPHEADER], true)
        || $options[CURLOPT_POSTFIELDS] !== json_encode($expectedBody, JSON_THROW_ON_ERROR)
        || $result !== json_decode($GLOBALS['response'], true)
        || Route4Me::getBaseUrl() !== 'https://example.invalid'
    ) {
        throw new RuntimeException('Incorrect route filter request, response or host');
    }
}

Route4Me::setApiKey('offline');
Route4Me::setBaseUrl('https://example.invalid');
$status = 200;
$response = '{"data":[{"route_id":"example"}],"links":{"next":"page2"},"meta":{"total":2}}';
$listUrl = 'https://wh.route4me.com/modules/api/v5.0/routes/list';
$searchUrl = 'https://wh.route4me.com/modules/api/v5.1/routes';
$filters = ['route_id' => 'first,second'];
expectRouteRequest(
    Route::getRoutesList($filters, ['page' => 2, 'per_page' => 10]),
    $listUrl . '?page=2&per_page=10',
    ['filters' => $filters]
);
expectRouteRequest(Route::getRoutesList([]), $listUrl, ['filters' => (object)[]]);
$criteria = ['search_query' => 'West', 'filters' => ['member_id' => 0], 'page' => 2, 'order_by' => [['route_alias', 'asc']]];
expectRouteRequest(Route::getRoutesByFilter($criteria), $searchUrl, $criteria);
expectRouteRequest(Route::getRoutesByFilter([]), $searchUrl, (object)[]);
$dates = ['2026-01-01', '2026-01-03'];
$expected = [
    'filters' => ['query' => '', 'schedule_date' => $dates],
    'order_by' => [['route_created_unix', 'desc']],
    'timezone' => 'America/New_York',
    'page' => 1,
    'per_page' => 30,
];
expectRouteRequest(Route::getRoutesByDateTimeZone($dates[0], $dates[1], 'America/New_York'), $searchUrl, $expected);
$response = '{"data":[],"links":{},"meta":{"total":0}}';
$expected['page'] = 3;
$expected['per_page'] = 5;
expectRouteRequest(Route::getRoutesByDateTimeZone($dates[0], $dates[1], 'America/New_York', 3, 5), $searchUrl, $expected);

$response = '{"status":true}';
foreach ([true, false] as $visited) {
    foreach (['route' => 'setVisitedViaRouteAction', 'address' => 'setVisitedViaAddressAction'] as $action => $method) {
        $result = Address::$method('R/1', '007', 12, $visited);
        $url = $action === 'route'
            ? 'https://api.route4me.com/api/route/mark_address_visited.php'
            : 'https://api.route4me.com/api/address/update_address_visited.php';
        $query = ['route_id' => 'R/1', 'address_id' => '007', 'member_id' => 12];
        if ($action === 'route') {
            $query['is_visited'] = $visited ? 'true' : 'false';
            $query['format'] = 'json';
        } else {
            $query['is_visited'] = (int)$visited;
        }
        if ($result !== ['status' => true] || $options[CURLOPT_URL] !== $url . '?' . http_build_query($query)
            || ($options[CURLOPT_CUSTOMREQUEST] ?? null) !== 'PUT' || isset($options[CURLOPT_POSTFIELDS])
            || !in_array('Authorization: Bearer offline', $options[CURLOPT_HTTPHEADER], true)
            || Route4Me::getBaseUrl() !== 'https://example.invalid'
        ) {
            throw new RuntimeException('Unexpected visit action request or result');
        }
    }
}

$query = ['route_id' => 'R/1', 'address_id' => 7, 'is_visited' => 1, 'member_id' => 12];
$legacyAddress = new Address();
Route4Me::setBaseUrl('https://example.invalid');
$legacyAddress->markAsVisited($query);
if ($options[CURLOPT_URL] !== 'https://example.invalid/actions/address/update_address_visited.php?' . http_build_query($query)
    || !in_array('Authorization: Bearer offline', $options[CURLOPT_HTTPHEADER], true)
    || ($options[CURLOPT_CUSTOMREQUEST] ?? null) !== 'PUT'
) {
    throw new RuntimeException('Legacy visited action changed');
}

$response = '{"error":"Invalid filter"}';
$status = 422;

try {
    Route::getRoutesByFilter(['filters' => ['schedule_date' => []]]);
} catch (ApiError $error) {
    if ($error->getCode() === 422 && $error->getMessage() === 'Invalid filter') {
        return;
    }
}

throw new RuntimeException('Expected filter validation error');
