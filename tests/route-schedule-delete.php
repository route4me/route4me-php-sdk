<?php

// Offline checks that removing the schedule of a route sends DELETE only to
// /route-schedules/{route_id}. DELETE /route-schedules/{route_id}/items also
// deletes the route, so the SDK must not send it.
//
// The cURL stubs below are declared in the SDK namespace, so PHP resolves the
// calls of Route4Me::makeRequst() to them instead of the real extension. They
// record every request and answer it with the next queued response.

namespace Route4Me;

use ErrorException;
use Route4Me\Exception\ApiError;
use Route4Me\V5\RecurringRoutes\RouteSchedule;
use Route4Me\V5\RecurringRoutes\Schedules;
use RuntimeException;

function curl_setopt_array($handle, $options)
{
    $GLOBALS['requests'][] = 'GET ' . $options[CURLOPT_URL];

    return true;
}

function curl_setopt($handle, $option, $value)
{
    if ($option === CURLOPT_CUSTOMREQUEST) {
        $url = explode(' ', array_pop($GLOBALS['requests']), 2)[1];
        $GLOBALS['requests'][] = $value . ' ' . $url;
    }

    return true;
}

function curl_exec($handle)
{
    if ($GLOBALS['responses'] === []) {
        throw new RuntimeException('Unexpected request: ' . implode(', ', $GLOBALS['requests']));
    }

    [$GLOBALS['responseCode'], $body] = array_shift($GLOBALS['responses']);

    return $body;
}

function curl_getinfo($handle, $option)
{
    return $GLOBALS['responseCode'];
}

// PSR-4 loader for the SDK sources, the same mapping as composer.json.
spl_autoload_register(static function ($class) {
    $prefix = 'Route4Me\\';
    if (strpos($class, $prefix) !== 0) {
        return;
    }

    $file = __DIR__ . '/../src/Route4Me/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE);

Route4Me::setApiKey('11111111111111111111111111111111');

$routeId = 'A1B2C3D4E5F60718293A4B5C6D7E8F90';
$url = 'https://wh.route4me.com/modules/api/v5.0/recurring-routes/route-schedules/' . $routeId;
$fields = [
    'route_id' => $routeId,
    'schedule_uid' => '0F9E8D7C6B5A49382716051423324150',
    'member_id' => 1,
    'vehicle_id' => null,
];

$found = [200, json_encode(['data' => [$fields]])];
$notFound = [404, '{"error":"Not found"}'];
$noData = [200, '{"data":[]}'];
$deleted = [200, '{"status":true}'];
$notDeleted = [200, '{"status":false}'];

$read = 'GET ' . $url;
$delete = 'DELETE ' . $url;

// case => [method, responses, expected requests, expected result or ApiError::class].
$cases = [
    'schedule removed' => ['deleteRouteSchedules', [$deleted], [$delete], true],
    'schedule not removed' => ['deleteRouteSchedules', [$notDeleted], [$delete], false],
    'schedule read and removed' => ['deleteRouteSchedule', [$found, $deleted], [$read, $delete], new RouteSchedule($fields)],
    'schedule read but not removed' => ['deleteRouteSchedule', [$found, $notDeleted], [$read, $delete], ApiError::class],
    'schedule read, delete request failed' => ['deleteRouteSchedule', [$found, $notFound], [$read, $delete], ApiError::class],
    'route not found' => ['deleteRouteSchedule', [$notFound], [$read], ApiError::class],
    'route without a schedule' => ['deleteRouteSchedule', [$noData], [$read], ApiError::class],
];

$schedules = new Schedules();
$failures = [];

foreach ($cases as $name => [$method, $responses, $expectedRequests, $expected]) {
    $GLOBALS['requests'] = [];
    $GLOBALS['responses'] = $responses;

    try {
        $actual = $schedules->$method($routeId);
    } catch (ApiError $error) {
        $actual = ApiError::class;
    }

    if ($GLOBALS['requests'] !== $expectedRequests) {
        $failures[] = $method . ', ' . $name . ': unexpected requests: ' . implode(', ', $GLOBALS['requests']);
    }

    // Loose comparison only for objects: it compares the class and all properties.
    if (is_object($expected) ? $actual != $expected : $actual !== $expected) {
        $failures[] = $method . ', ' . $name . ': unexpected result: ' . var_export($actual, true);
    }
}

restore_error_handler();

if ($failures !== []) {
    throw new RuntimeException(implode(PHP_EOL, $failures));
}
