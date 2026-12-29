<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Exception\ApiError;
use Route4Me\V5\RecurringRoutes\PageInfo;
use Route4Me\V5\RecurringRoutes\RouteSchedule;
use Route4Me\V5\RecurringRoutes\Schedules;
use RuntimeException;

spl_autoload_register(static function ($class) {
    $path = __DIR__ . '/../src/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});

// Capture schedule reads in-process without sending any requests.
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

function checkScheduleRead($url, array $query, $expectedBaseUrl)
{
    if (count($GLOBALS['requests']) !== 1) {
        throw new RuntimeException('Expected exactly one schedule request');
    }
    $request = $GLOBALS['requests'][0];
    $expectedUrl = $url . ($query === [] ? '' : '?' . http_build_query($query));
    if ($request[CURLOPT_URL] !== $expectedUrl
        || !in_array('Authorization: Bearer offline-key', $request[CURLOPT_HTTPHEADER], true)
        || ($request[CURLOPT_CUSTOMREQUEST] ?? 'GET') !== 'GET'
        || isset($request[CURLOPT_POST]) || isset($request[CURLOPT_POSTFIELDS])
        || $request[CURLOPT_SSL_VERIFYHOST] !== 2 || $request[CURLOPT_SSL_VERIFYPEER] !== true
    ) {
        throw new RuntimeException('Incorrect schedule request');
    }
    if (Route4Me::getBaseUrl() !== $expectedBaseUrl || Route4Me::getApiKey() !== 'offline-key') {
        throw new RuntimeException('Schedule method changed caller configuration');
    }
}

function checkRouteScheduleModels(array $models, array $expected)
{
    if (count($models) !== count($expected)) {
        throw new RuntimeException('Unexpected route schedule count');
    }
    foreach ($expected as $index => $item) {
        if (!($models[$index] instanceof RouteSchedule) || get_object_vars($models[$index]) !== $item) {
            throw new RuntimeException('Unexpected route schedule model or order');
        }
    }
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);

Route4Me::setApiKey('offline-key');
$schedules = new Schedules();
Route4Me::setBaseUrl('');
$collectionUrl = 'https://wh.route4me.com/modules/api/v5.0/recurring-routes/route-schedules';
$pageUrl = $collectionUrl . '/pagination';
$pageQuery = ['with_pagination' => true, 'page' => 2, 'per_page' => 2];
$responseCode = 200;
$scheduleData = [
    ['route_id' => 'offline-first', 'schedule_uid' => 'offline-schedule', 'member_id' => 0, 'vehicle_id' => null],
    ['route_id' => 'offline-second', 'schedule_uid' => 'offline-other', 'member_id' => 17, 'vehicle_id' => 'offline-vehicle'],
];
$responseBody = json_encode(['data' => $scheduleData]);
$requests = [];
checkRouteScheduleModels($schedules->getAllRouteSchedules(), $scheduleData);
checkScheduleRead($collectionUrl, [], '');

// Both list methods must hydrate the same models in response order.
$previous = $pageUrl . '?page=1';
$responseBody = json_encode([
    'data' => $scheduleData,
    'links' => ['prev' => $previous, 'next' => null],
    'meta' => ['current_page' => 2, 'last_page' => 2, 'per_page' => 2, 'from' => 3, 'to' => 4, 'total' => 4],
]);
$requests = [];
$page = $schedules->getRouteSchedules(2, 2);
checkScheduleRead($pageUrl, $pageQuery, '');
checkRouteScheduleModels($page['route_schedules'], $scheduleData);
$info = $page['page_info'];
if (!($info instanceof PageInfo) || $info->number_of_current_page !== 2 || $info->number_of_last_page !== 2
    || $info->items_per_page !== 2 || $info->total_items !== 4 || $info->index_of_first !== 3 || $info->index_of_last !== 4
    || $info->url_of_previous_page !== $previous || $info->url_of_next_page !== null
) {
    throw new RuntimeException('Route schedule pagination metadata changed');
}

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
        checkScheduleRead($calendarUrl, $input === [] ? [] : $calendarParams, 'https://api.route4me.com');
    }
}

$errorCalls = [
    [[$schedules, 'getAllRouteSchedules'], [], $collectionUrl, [], ''],
    [[$schedules, 'getRouteSchedules'], [2, 2], $pageUrl, $pageQuery, ''],
    [[$calendar, 'getScheduleCalendar'], [[]], $calendarUrl, [], 'https://api.route4me.com'],
];
foreach ($errorCalls as [$call, $arguments, $url, $query, $baseUrl]) {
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
    checkScheduleRead($url, $query, $baseUrl);
}
restore_error_handler();
