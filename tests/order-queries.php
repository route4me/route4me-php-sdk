<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Exception\ApiError;
use Route4Me\V5\Orders\CustomField;
use Route4Me\V5\Orders\CustomFields;
use Route4Me\V5\Orders\Orders;
use RuntimeException;

spl_autoload_register(static function ($class) {
    $path = __DIR__ . '/../src/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});

// No native cURL handle or connection is opened in this process.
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
    $GLOBALS['capturedRequest'] = $handle->options;

    return json_encode($GLOBALS['response']);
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

// Compare values strictly while ignoring JSON object property order.
function sameOrderValues($expected, $actual)
{
    if (!is_array($expected)) {
        return $expected === $actual;
    }
    if (!is_array($actual) || count($expected) !== count($actual)) {
        return false;
    }
    foreach ($expected as $key => $value) {
        if (!array_key_exists($key, $actual) || !sameOrderValues($value, $actual[$key])) {
            return false;
        }
    }

    return true;
}

function checkOrderQueryRequest($url, $method, array $query, $body = null)
{
    $request = $GLOBALS['capturedRequest'];
    $parts = parse_url($request[CURLOPT_URL]);
    parse_str($parts['query'] ?? '', $actualQuery);
    if ($url !== $parts['scheme'] . '://' . $parts['host'] . $parts['path']
        || !sameOrderValues($query, $actualQuery)
        || !in_array('Authorization: Bearer offline-key', $request[CURLOPT_HTTPHEADER], true)
        || $request[CURLOPT_SSL_VERIFYPEER] !== true || $request[CURLOPT_SSL_VERIFYHOST] !== 2
    ) {
        throw new RuntimeException('Order request URL, query or TLS options changed');
    }
    if ($method === 'POST') {
        if (($request[CURLOPT_POST] ?? null) !== 1 || isset($request[CURLOPT_CUSTOMREQUEST])
            || !sameOrderValues($body, json_decode($request[CURLOPT_POSTFIELDS], true))
            || !in_array('Content-Type: application/json', $request[CURLOPT_HTTPHEADER], true)) {
            throw new RuntimeException('Order POST body or method changed');
        }
    } elseif (isset($request[CURLOPT_POST]) || isset($request[CURLOPT_POSTFIELDS])
        || ($method === 'GET' ? isset($request[CURLOPT_CUSTOMREQUEST]) : ($request[CURLOPT_CUSTOMREQUEST] ?? null) !== $method)) {
        throw new RuntimeException('Order reader or deletion method changed');
    }
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);

$orders = new Orders();
$customFields = new CustomFields();
Route4Me::setBaseUrl('https://offline.invalid/custom');
Route4Me::setApiKey('offline-key');
$GLOBALS['responseCode'] = 200;
$filter = [
    'query' => '', 'display' => 'all', 'scheduled_for_YYMMDD' => ['2026-01-01', '2026-01-02'],
    'tracking_numbers' => ['offline-tracking'], 'created_timestamp_start' => 0, 'created_timestamp_end' => 60,
    'terms' => ['offline_tag' => '0'], 'statuses' => [0, 1],
];
$cases = [
    [[Order::class, 'filterOrders'], ['limit' => 0, 'offset' => 0, 'filter' => $filter + ['unsupported' => 'ignored']],
        'https://offline.invalid/custom/api.v4/order.php', 'POST', ['limit' => '0', 'offset' => '0'],
        ['filter' => $filter], ['filter' => []], ['results' => [['order_id' => 1]], 'total' => 1]],
    [[Order::class, 'getOrdersUpdates'], ['last_known_ts' => 0],
        'https://offline.invalid/custom/api.v4/orders/changes.php', 'GET', ['last_known_ts' => '0'],
        null, null, ['data' => [['order_id' => 1, 'updated_timestamp' => '0']]]],
    [[$orders, 'getArchivedOrders'], ['cursor' => '', 'per_page' => 0, 'filters' => ['day_added' => ['2026-01-01'], 'unsupported' => 'ignored']],
        'https://wh.route4me.com/modules/api/v5.0/orders/archive', 'POST', [],
        ['cursor' => '', 'per_page' => 0, 'filters' => ['day_added' => ['2026-01-01']]], [],
        ['next_page_cursor' => 'offline-next', 'items' => []]],
    [[$orders, 'getOrderHistory'], ['order_id' => 0, 'tracking_number' => '0007 /?&+'],
        'https://wh.route4me.com/modules/api/v5.0/orders/history', 'GET', ['order_id' => '0', 'tracking_number' => '0007 /?&+'],
        null, null, ['next_page_cursor' => 'offline-next', 'results' => []]],
    [[$orders, 'getOrderGroups'], ['filters' => ['scheduled_for_range' => ['2026-01-01', '2026-01-02'], 'statuses' => [0, 1], 'unsupported' => 'ignored']],
        'https://wh.route4me.com/modules/api/v5.0/orders/aggregation/combined', 'POST', [],
        ['filters' => ['scheduled_for_range' => ['2026-01-01', '2026-01-02'], 'statuses' => [0, 1]]], ['filters' => []],
        ['data' => ['items' => [['id' => 'offline-group']]]]],
];

foreach ($cases as [$call, $params, $url, $method, $query, $body, $emptyBody, $responseShape]) {
    $params['api_key'] = 'ignored';
    $params['unsupported'] = 'ignored';
    foreach ([$params, json_decode(json_encode($params)), null] as $input) {
        $originalInput = serialize($input);
        foreach ([[], $responseShape, ['extra' => ['enabled' => false, 'value' => 0]]] as $response) {
            $GLOBALS['response'] = $response;
            if (call_user_func($call, $input) !== $response || serialize($input) !== $originalInput) {
                throw new RuntimeException('Order query response or caller input changed');
            }
            checkOrderQueryRequest($url, $method, $input === null ? [] : $query, $input === null ? $emptyBody : $body);
            if (Route4Me::getBaseUrl() !== 'https://offline.invalid/custom' || Route4Me::getApiKey() !== 'offline-key') {
                throw new RuntimeException('Order query changed shared configuration');
            }
        }
        if ($input === null && $method === 'POST') {
            $expectedJson = $call[1] === 'filterOrders' ? '{"filter":{}}'
                : ($call[1] === 'getOrderGroups' ? '{"filters":{}}' : '{}');
            if ($GLOBALS['capturedRequest'][CURLOPT_POSTFIELDS] !== $expectedJson) {
                throw new RuntimeException('Empty order criteria must remain JSON objects');
            }
        }
    }
}

$standaloneField = ['order_custom_field_id' => 1, 'order_custom_field_name' => 'offline', 'root_owner_member_id' => 2];
foreach ([[], ['data' => []], ['data' => [$standaloneField]]] as $response) {
    $GLOBALS['response'] = $response;
    if ($customFields->get() !== $response) {
        throw new RuntimeException('Standalone custom-field IDs or envelope were lost');
    }
    checkOrderQueryRequest('https://wh.route4me.com/modules/api/v5.0/order-custom-user-fields', 'GET', []);
}

$errorCases = [
    [422, ['error' => 'Offline invalid criteria'], 'Offline invalid criteria'],
    [403, ['errors' => ['Offline denied']], 'Offline denied'],
    [200, ['errors' => ['Offline API error']], 'Offline API error'],
];
$calls = array_column($cases, 0);
$calls[] = [$customFields, 'get'];
foreach ($calls as $call) {
    foreach ($errorCases as [$code, $response, $message]) {
        $GLOBALS['responseCode'] = $code;
        $GLOBALS['response'] = $response;

        try {
            call_user_func($call);
            throw new RuntimeException('Missing order query API error');
        } catch (ApiError $error) {
            if ($error->getCode() !== $code || $error->getMessage() !== $message) {
                throw new RuntimeException('Order query API error changed', 0, $error);
            }
        }
    }
}

// Existing platform custom fields keep their endpoint and UUID-based model.
Route4Me::setBaseUrl('');
$GLOBALS['responseCode'] = 200;
$platformField = ['order_custom_field_uuid' => 'offline-uuid', 'order_custom_field_name' => 'offline'];
$GLOBALS['response'] = ['data' => [$platformField]];
$fields = $orders->getOrderCustomFields();
if (count($fields) !== 1 || !($fields[0] instanceof CustomField) || $fields[0]->order_custom_field_uuid !== 'offline-uuid') {
    throw new RuntimeException('Existing platform field model changed');
}
checkOrderQueryRequest('https://wh.route4me.com/modules/api/v5.0/orders-platform/order-custom-user-fields', 'GET', []);
$GLOBALS['response'] = ['data' => $platformField];
$field = $orders->deleteOrderCustomField('offline-uuid');
if (!($field instanceof CustomField) || $field->order_custom_field_uuid !== 'offline-uuid') {
    throw new RuntimeException('Existing platform field deletion result changed');
}
checkOrderQueryRequest('https://wh.route4me.com/modules/api/v5.0/orders-platform/order-custom-user-fields/offline-uuid', 'DELETE', []);

Route4Me::setBaseUrl('https://offline.invalid/custom');
$GLOBALS['response'] = ['results' => []];
if (Order::getOrders(['offset' => 0, 'limit' => 2]) !== ['results' => []]) {
    throw new RuntimeException('Existing V4 order reader changed');
}
checkOrderQueryRequest('https://offline.invalid/custom/api.v4/order.php', 'GET', ['offset' => '0', 'limit' => '2']);

restore_error_handler();
