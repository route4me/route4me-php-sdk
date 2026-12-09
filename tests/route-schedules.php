<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\V5\RecurringRoutes\RouteSchedule;
use Route4Me\V5\RecurringRoutes\Schedules;
use RuntimeException;

spl_autoload_register(static function ($class) {
    $path = __DIR__ . '/../src/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});

// All cURL operations are in-process, including schedule item deletion.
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

function checkScheduleRequest($url, $method, array $query, $expectedBaseUrl)
{
    if (count($GLOBALS['requests']) !== 1) {
        throw new RuntimeException('Expected exactly one schedule request');
    }
    $request = $GLOBALS['requests'][0];
    $expectedUrl = $url . ($query === [] ? '' : '?' . http_build_query($query));
    if ($request[CURLOPT_URL] !== $expectedUrl
        || !in_array('Authorization: Bearer offline-key', $request[CURLOPT_HTTPHEADER], true)
        || ($request[CURLOPT_CUSTOMREQUEST] ?? 'GET') !== $method
        || isset($request[CURLOPT_POST]) || isset($request[CURLOPT_POSTFIELDS])
        || $request[CURLOPT_SSL_VERIFYHOST] !== 2 || $request[CURLOPT_SSL_VERIFYPEER] !== true
    ) {
        throw new RuntimeException('Incorrect schedule request');
    }
    if (Route4Me::getBaseUrl() !== $expectedBaseUrl || Route4Me::getApiKey() !== 'offline-key') {
        throw new RuntimeException('Schedule method changed caller configuration');
    }
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);

Route4Me::setApiKey('offline-key');
$schedules = new Schedules();
Route4Me::setBaseUrl('');
$collectionUrl = 'https://wh.route4me.com/modules/api/v5.0/recurring-routes/route-schedules';
$routeId = 'offline/route ?#';
$itemsUrl = $collectionUrl . '/offline%2Froute%20%3F%23/items';
$responseCode = 200;
$scheduleData = [
    ['route_id' => 'offline-first', 'schedule_uid' => 'offline-schedule', 'member_id' => 0, 'vehicle_id' => null],
    ['route_id' => 'offline-second', 'schedule_uid' => 'offline-other', 'member_id' => 17, 'vehicle_id' => 'offline-vehicle'],
];
$responseBody = json_encode(['data' => $scheduleData]);
$requests = [];
$list = $schedules->getAllRouteSchedules();
if (count($list) !== 2) {
    throw new RuntimeException('Existing route schedule list lost entries');
}
foreach ($scheduleData as $index => $item) {
    if (!($list[$index] instanceof RouteSchedule) || get_object_vars($list[$index]) !== $item) {
        throw new RuntimeException('Existing route schedule list model changed');
    }
}
checkScheduleRequest($collectionUrl, 'GET', [], '');
// Empty list handling is addressed by the independent typed-results fix (#150).
// This fixture exercises the existing nonempty list contract on master.
$requests = [];
$legacyDeleted = $schedules->deleteRouteSchedule('offline-first');
if (!($legacyDeleted instanceof RouteSchedule) || $legacyDeleted->route_id !== 'offline-first') {
    throw new RuntimeException('Legacy deletion no longer returns a RouteSchedule');
}
checkScheduleRequest($collectionUrl . '/offline-first/items', 'DELETE', [], '');

// Preserve the existing unscoped calendar reader and its filter whitelist.
$calendar = new ScheduleCalendarParameters();
Route4Me::setBaseUrl('https://api.route4me.com');
$calendarUrl = 'https://api.route4me.com/api/schedule_calendar_data.php';
$calendarParams = [
    'date_from_string' => '2026-01-01', 'date_to_string' => '2026-01-02', 'member_id' => 0,
    'timezone_offset_minutes' => 0, 'orders' => false, 'ab' => true, 'routes_count' => false,
];
$calendarInput = $calendarParams + ['route_id' => 'unsupported', 'api_key' => 'ignored', 'unknown' => 'ignored'];
$calendarResponse = ['address_book' => ['2026-01-01' => 0], 'orders' => [], 'routes_count' => 0];
foreach ([$calendarInput, (object)$calendarInput, []] as $input) {
    $originalInput = serialize($input);
    foreach ([$calendarResponse, [], null] as $response) {
        $responseBody = json_encode($response);
        $requests = [];
        if ($calendar->getScheduleCalendar($input) !== $response || serialize($input) !== $originalInput) {
            throw new RuntimeException('Existing calendar response or input changed');
        }
        checkScheduleRequest($calendarUrl, 'GET', $input === [] ? [] : $calendarParams, 'https://api.route4me.com');
    }
}

// Existing constructors select a global host. Method-isolation checks start
// after construction; the separate V5 host fix (#160) addresses constructors.
Route4Me::setBaseUrl('https://configured.invalid');
$statusResponses = [
    ['status' => true, 'status_code' => 200, 'is_success_status_code' => true],
    ['status' => false, 'status_code' => 0, 'is_success_status_code' => false],
    [],
    null,
];
foreach ($statusResponses as $response) {
    $responseBody = json_encode($response);
    $requests = [];
    if ($schedules->deleteRouteScheduleItems($routeId) !== $response) {
        throw new RuntimeException('Schedule deletion status fields changed');
    }
    checkScheduleRequest($itemsUrl, 'DELETE', [], 'https://configured.invalid');
    if (!in_array('Accept: application/json', $requests[0][CURLOPT_HTTPHEADER], true)) {
        throw new RuntimeException('Missing JSON response header');
    }
}
$responseCode = 204;
$responseBody = '';
$requests = [];
if ($schedules->deleteRouteScheduleItems($routeId) !== true) {
    throw new RuntimeException('No-content schedule deletion result changed');
}
checkScheduleRequest($itemsUrl, 'DELETE', [], 'https://configured.invalid');

$errorCalls = [
    [[$schedules, 'getAllRouteSchedules'], [], $collectionUrl, 'GET', ''],
    [[$calendar, 'getScheduleCalendar'], [[]], $calendarUrl, 'GET', 'https://api.route4me.com'],
    [[$schedules, 'deleteRouteScheduleItems'], [$routeId], $itemsUrl, 'DELETE', 'https://configured.invalid'],
];
foreach ($errorCalls as [$call, $arguments, $url, $verb, $baseUrl]) {
    Route4Me::setBaseUrl($baseUrl);
    $responseCode = 403;
    $responseBody = '{"error":"Offline access denied"}';
    $requests = [];

    try {
        call_user_func_array($call, $arguments);
        throw new RuntimeException('Schedule API error was suppressed');
    } catch (ApiError $error) {
        if ($error->getCode() !== 403 || $error->getMessage() !== 'Offline access denied' || $error->getSource() !== $responseBody) {
            throw new RuntimeException('Schedule API error details changed', 0, $error);
        }
    }
    checkScheduleRequest($url, $verb, [], $baseUrl);
}
foreach (['', ' ', '.', '..'] as $invalidId) {
    $requests = [];

    try {
        $schedules->deleteRouteScheduleItems($invalidId);
        throw new RuntimeException('Invalid route ID was accepted');
    } catch (BadParam $error) {
        if ($requests !== []) {
            throw new RuntimeException('Invalid route ID reached the transport');
        }
    }
}

// The standalone example names one explicit route and prints no response data.
$previousKey = getenv('ROUTE4ME_API_KEY');
putenv('ROUTE4ME_API_KEY=offline-key');
Route4Me::setBaseUrl('');
$responseCode = 200;
$responseBody = '{"status":true,"status_code":200,"is_success_status_code":true}';
$requests = [];
ob_start();

try {
    (static function ($routeId) {
        $argv = ['DeleteRouteScheduleItems.php', $routeId];
        require __DIR__ . '/../examples/RecurringRoutes/DeleteRouteScheduleItems.php';
    })($routeId);
    $output = ob_get_contents();
} finally {
    ob_end_clean();
    putenv($previousKey === false ? 'ROUTE4ME_API_KEY' : 'ROUTE4ME_API_KEY=' . $previousKey);
}
if ($output !== 'Route schedule items deleted.' . PHP_EOL) {
    throw new RuntimeException('Example emitted unexpected output');
}
checkScheduleRequest($itemsUrl, 'DELETE', [], '');
Route4Me::setBaseUrl('https://configured.invalid');
$responseBody = '{"status":true}';
$requests = [];
$schedules->deleteRouteScheduleItems($routeId);
$responseBody = '[]';
$requests = [];
Route4Me::makeRequst(['url' => '/subsequent', 'method' => 'GET']);
checkScheduleRequest('https://configured.invalid/subsequent', 'GET', [], 'https://configured.invalid');
restore_error_handler();
