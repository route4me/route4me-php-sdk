<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Exception\ApiError;
use Route4Me\V5\Orders\Orders;
use Route4Me\V5\Orders\ResponseOrder;
use Route4Me\V5\Orders\ResponseSearch;
use Route4Me\V5\RecurringRoutes\RouteSchedule;
use Route4Me\V5\RecurringRoutes\Schedule;
use Route4Me\V5\RecurringRoutes\Schedules;
use RuntimeException;

spl_autoload_register(static function ($class) {
    $prefix = 'Route4Me\\';
    if (strpos($class, $prefix) === 0) {
        require __DIR__ . '/../src/Route4Me/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    }
});
require_once __DIR__ . '/../src/Route4Me/CurlHttpClient.php';

// The real SDK initializes cURL handles. No transfer leaves this process.
function curl_exec($handle)
{
    return $GLOBALS['responseBody'];
}

function curl_getinfo($handle, $option)
{
    if ($option !== CURLINFO_HTTP_CODE) {
        throw new RuntimeException('Unexpected cURL option');
    }

    return $GLOBALS['responseCode'];
}

function curl_error($handle)
{
    return $GLOBALS['responseBody'] === false ? 'Transfer interrupted' : '';
}

function curl_errno($handle)
{
    return $GLOBALS['responseBody'] === false ? CURLE_RECV_ERROR : CURLE_OK;
}

function checkResult($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE);

$responseBody = false;
foreach ([0, 200] as $responseCode) {
    try {
        Route4Me::makeRequst(['baseUrl' => 'file:///unused']);
        throw new RuntimeException('Missing cURL failure');
    } catch (ApiError $e) {
        checkResult($e->getCode() === $responseCode && $e->getMessage() === 'Transfer interrupted' && $e->getSource() === '', 'cURL failure lost its details');
    }
}

$handle = curl_init();
// The first successful transfer must still run after reaching the redirect limit in failures.
for ($i = 0; $i < 20; ++$i) {
    checkResult(curlExecRedir($handle) === false, 'Redirect helper did not propagate the failed transfer');
}
$responseBody = "HTTP/1.1 200 OK\r\n\r\nready";
checkResult(curlExecRedir($handle) === 'ready', 'Failed transfers exhausted the next request');
if (PHP_VERSION_ID < 80000) {
    curl_close($handle);
}

$client = new CurlHttpClient();
$responseCode = 0;
$responseBody = false;
checkResult($client->fetchUrl('file:///unused') === false, 'fetchUrl did not return false after a transport error');
$responseCode = 200;
$responseBody = "HTTP/1.1 200 OK\r\nContent-Type: text/plain\r\n\r\nready";
checkResult($client->fetchUrl('file:///unused') === 'ready', 'fetchUrl did not return the body on the next request');
$client->close();

$responseBody = '{"count":0,"active":false}';
$result = Route4Me::makeRequst(['baseUrl' => 'file:///unused']);
checkResult($result === ['count' => 0, 'active' => false], 'makeRequst did not return the decoded response');

$schedules = new Schedules();
$orders = new Orders();
foreach (['null', '{}'] as $responseBody) {
    foreach (['getAllSchedules', 'getSchedules', 'getAllRouteSchedules', 'getRouteSchedules'] as $method) {
        checkResult($schedules->{$method}() === [], $method . ' returned the wrong empty result');
    }
    checkResult($orders->search() instanceof ResponseSearch, 'Missing typed order search response');
}
$responseBody = '{"data":[]}';
checkResult($schedules->getAllSchedules() === [] && $schedules->getAllRouteSchedules() === [], 'Unexpected list contents');
checkResult($schedules->getSchedules()['schedules'] === [], 'Expected an empty schedule page');
checkResult($schedules->getRouteSchedules()['route_schedules'] === [], 'Expected an empty route schedule page');
$responseBody = '{"data":[{"schedule_uid":"s1"}],"meta":{"total":1}}';
checkResult($schedules->getAllSchedules()[0] instanceof Schedule, 'Missing schedule');
checkResult($schedules->getAllRouteSchedules()[0] instanceof RouteSchedule, 'Missing route schedule');
$page = $schedules->getSchedules();
checkResult($page['schedules'][0]->schedule_uid === 's1' && $page['page_info']->total_items === 1, 'Schedule page lost data');
$page = $schedules->getRouteSchedules();
checkResult($page['route_schedules'][0]->schedule_uid === 's1' && $page['page_info']->total_items === 1, 'Route schedule page lost data');

$responseBody = '{"total":1,"results":[{"order_id":"o1"}]}';
$found = $orders->search();
checkResult($found->total === 1 && $found->results[0] instanceof ResponseOrder && $found->results[0]->order_id === 'o1', 'Order search lost data');
restore_error_handler();
