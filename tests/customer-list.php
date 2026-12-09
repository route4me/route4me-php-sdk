<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Exception\ApiError;
use Route4Me\V5\Customers\Customers;
use Route4Me\V5\Enum\Endpoint;
use RuntimeException;

spl_autoload_register(static function ($class) {
    $path = __DIR__ . '/../src/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});

function curl_setopt_array($handle, $options)
{
    $GLOBALS['requestOptions'] = $options;

    return true;
}

function curl_setopt($handle, $option, $value)
{
    $GLOBALS['requestOptions'][$option] = $value;

    return true;
}

// No provider calls are made by this regression.
function curl_exec($handle)
{
    ++$GLOBALS['requestCount'];

    return $GLOBALS['responseBody'];
}

function curl_getinfo($handle, $option)
{
    if ($option !== CURLINFO_HTTP_CODE) {
        throw new RuntimeException('Unexpected cURL info option');
    }

    return $GLOBALS['responseCode'];
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);

Route4Me::setApiKey('offline-key');
Route4Me::setBaseUrl('https://configured.invalid');
$customers = new Customers();
$options = [
    'filters' => ['search_query' => 'A "quoted" customer', 'status' => [0, 1], 'customer_location_count' => [0]],
    'order_by' => ['name', 'asc'],
    'page' => 1,
    'per_page' => 20,
    'fields' => ['customer_id', 'name', 'status'],
];
$cases = [
    'no options' => [[], '{}', ['items' => []]],
    'empty options' => [[[]], '{}', ['items' => []]],
    'empty filter object' => [[['filters' => []]], '{"filters":{}}', ['items' => []]],
    'filtered page' => [
        [$options + ['unrelated' => 'excluded']],
        json_encode($options),
        ['items' => [['customer_id' => 'offline-customer', 'name' => 'A "quoted" customer', 'status' => 1]]],
    ],
];
$responseCode = 200;
foreach ($cases as $name => [$arguments, $expectedBody, $response]) {
    $originalArguments = $arguments;
    $responseBody = json_encode($response);
    $requestCount = 0;
    $result = call_user_func_array([$customers, 'getCustomersList'], $arguments);
    if ($result !== $response || $requestCount !== 1) {
        throw new RuntimeException('Customer response changed for ' . $name);
    }
    if (($requestOptions[CURLOPT_URL] ?? null) !== Endpoint::CUSTOMERS_LIST
        || !in_array('Authorization: Bearer offline-key', $requestOptions[CURLOPT_HTTPHEADER], true)
        || ($requestOptions[CURLOPT_POST] ?? null) !== 1
        || ($requestOptions[CURLOPT_POSTFIELDS] ?? null) !== $expectedBody
        || !in_array('Content-Type: application/json', $requestOptions[CURLOPT_HTTPHEADER], true)
    ) {
        throw new RuntimeException('Incorrect customer-list request for ' . $name);
    }
    if ($arguments !== $originalArguments || Route4Me::getBaseUrl() !== 'https://configured.invalid') {
        throw new RuntimeException('Caller input or configuration changed for ' . $name);
    }
}

$responseCode = 403;
$responseBody = '{"error":"Access denied"}';
$errorThrown = false;

try {
    $customers->getCustomersList($options);
} catch (ApiError $error) {
    $errorThrown = true;
    if ($error->getCode() !== 403 || $error->getMessage() !== 'Access denied' || $error->getSource() !== $responseBody) {
        throw new RuntimeException('API error details changed', 0, $error);
    }
}
if (!$errorThrown) {
    throw new RuntimeException('API error was suppressed');
}

restore_error_handler();
