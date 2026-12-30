<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\V5\Customers\Customers;
use RuntimeException;

spl_autoload_register(static function ($class) {
    $path = __DIR__ . '/../src/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});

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

// All transfers remain in this process.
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

function checkCustomerRequest($suffix, $method, $body, array $expectedQuery)
{
    $options = end($GLOBALS['requests']);
    $url = parse_url($options[CURLOPT_URL]);
    parse_str($url['query'] ?? '', $query);
    ksort($query);
    ksort($expectedQuery);
    if ($url['scheme'] !== 'https' || $url['host'] !== 'wh.route4me.com'
        || $url['path'] !== '/modules/api/v5.0/customers' . $suffix || $query !== $expectedQuery
        || !in_array('Authorization: Bearer offline-key', $options[CURLOPT_HTTPHEADER], true)
        || Route4Me::getBaseUrl() !== 'https://configured.invalid' || Route4Me::getApiKey() !== 'offline-key') {
        throw new RuntimeException('Unexpected customer URL or changed shared configuration');
    }
    $actualMethod = $options[CURLOPT_CUSTOMREQUEST] ?? (!empty($options[CURLOPT_POST]) ? 'POST' : 'GET');
    if ($actualMethod !== $method || ($options[CURLOPT_POSTFIELDS] ?? null) !== $body
        || ($body !== null && !in_array('Content-Type: application/json', $options[CURLOPT_HTTPHEADER], true))) {
        throw new RuntimeException('Unexpected customer method or JSON body');
    }
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);
Route4Me::setApiKey('offline-key');
Route4Me::setBaseUrl('https://configured.invalid');
$customers = new Customers();
$requests = [];
$payload = [
    'name' => 'Fixture customer', 'external_id' => '00042', 'contacts' => [],
    'accountable_person_id' => 0, 'addresses' => [], 'currency' => 'USD',
    'tax_id' => '', 'status' => 0, 'facility_ids' => ['fixture-facility', 'second-facility'],
    'custom_data' => (object)['reference' => '00042', 'enabled' => false, 'count' => 0],
    'asset_ids' => [], 'creation_date' => '2026-01-01', 'billing_type' => 0,
    'payment_term_id' => 0, 'priority_id' => 0,
];
$input = $payload + ['contracts' => [['start_date' => '2026-01-01']], 'ignored' => 'omitted', 'api_key' => 'unused', 'customer_id' => 'ignored'];
$id = 'customer ?#%';
$suffix = '/customer%20%3F%23%25';
$cases = [
    ['createCustomer', [$input], '', 'POST', json_encode($payload), []],
    ['createCustomer', [[]], '', 'POST', '{}', []],
    ['getCustomerById', [$id], $suffix, 'GET', null, []],
    ['getCustomerById', ['00042'], '/00042', 'GET', null, []],
    ['getCustomerById', [42], '/42', 'GET', null, []],
    ['updateCustomer', [$id, $input], $suffix, 'PUT', json_encode($payload), ['customer_id' => $id]],
    ['updateCustomer', [$id, ['facility_ids' => []]], $suffix, 'PUT', '{"facility_ids":[]}', ['customer_id' => $id]],
    ['updateCustomer', ['9007199254740993', []], '/9007199254740993', 'PUT', '{}', ['customer_id' => '9007199254740993']],
    ['deleteCustomer', [$id], $suffix, 'DELETE', '{}', []],
];
foreach ($cases as [$method, $args, $path, $verb, $body, $query]) {
    $originalArgs = $args;
    foreach ([['data' => ['customer_id' => 'fixture-id'], 'meta' => ['count' => 0]], []] as $fixture) {
        $requests = [];
        $responseCode = $method === 'createCustomer' ? 201 : 200;
        $responseBody = json_encode($fixture);
        if (call_user_func_array([$customers, $method], $args) !== $fixture || count($requests) !== 1 || $args !== $originalArgs) {
            throw new RuntimeException('Customer response, input or request count changed');
        }
        checkCustomerRequest($path, $verb, $body, $query);
    }
    $requests = [];
    $responseCode = 403;
    $responseBody = '{"error":"Fixture customer request rejected"}';
    $caught = null;

    try {
        call_user_func_array([$customers, $method], $args);
    } catch (ApiError $error) {
        $caught = $error;
    }
    if ($caught === null || $caught->getCode() !== 403 || $caught->getSource() !== $responseBody
        || $caught->getMessage() !== 'Fixture customer request rejected' || count($requests) !== 1) {
        throw new RuntimeException('Customer API error changed');
    }
    checkCustomerRequest($path, $verb, $body, $query);
}

$requests = [];
$responseCode = 204;
$responseBody = '';
if ($customers->deleteCustomer('fixture-id') !== true) {
    throw new RuntimeException('Customer deletion did not preserve HTTP 204 success');
}
checkCustomerRequest('/fixture-id', 'DELETE', '{}', []);

foreach (['getCustomerById', 'updateCustomer', 'deleteCustomer'] as $method) {
    foreach (['', '.', '..', 'customer/id', null, false, 1.5, [], (object)[]] as $invalidId) {
        $requests = [];
        $caught = null;

        try {
            $args = $method === 'updateCustomer' ? [$invalidId, []] : [$invalidId];
            call_user_func_array([$customers, $method], $args);
        } catch (BadParam $error) {
            $caught = $error;
        }
        if ($caught === null || $requests !== []) {
            throw new RuntimeException('Invalid customer identifier was not rejected before transfer');
        }
    }
}
restore_error_handler();
