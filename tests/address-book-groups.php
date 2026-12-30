<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Exception\ApiError;
use Route4Me\V5\AddressBook\AddressBookGroup;
use Route4Me\V5\Enum\Endpoint;
use RuntimeException;

spl_autoload_register(static function ($class) {
    $path = __DIR__ . '/../src/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});

// Inspect requests and replace transfers in process; no provider is contacted.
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
$groups = new AddressBookGroup();
$filter = [
    'rules' => [
        'condition' => 'AND',
        'rules' => [
            [
                'id' => 'address_1',
                'field' => 'address_1',
                'type' => 'string',
                'input' => 'text',
                'operator' => 'contains',
                'value' => 'Louisville',
            ],
        ],
        'valid' => true,
    ],
    'fields' => ['address_id', 'address_alias', 'first_name'],
    'limit' => 100,
    'offset' => 10000,
    'display' => 'all',
    'bounding_box' => ['top' => 39, 'left' => -86, 'bottom' => 38, 'right' => -85],
];
$params = $filter + ['unrelated_field' => 'not part of this request'];
$cases = [
    'groups' => [
        'getAddressBookGroups',
        [],
        Endpoint::ADDRESS_BOOK_GROUPS,
        null,
        ['results' => [['group_id' => 'offline-group', 'group_name' => 'Test group']]],
    ],
    'empty groups' => ['getAddressBookGroups', [], Endpoint::ADDRESS_BOOK_GROUPS, null, ['results' => []]],
    'filtered addresses' => [
        'getAddressesByGroupFilter',
        [$params],
        Endpoint::ADDRESS_BOOK_GROUPS_FILTER_ALL,
        $filter,
        ['fields' => ['address_id'], 'results' => [['address_id' => 123]], 'total' => 1],
    ],
    'empty filtered addresses' => [
        'getAddressesByGroupFilter',
        [array_replace($params, ['offset' => 0])],
        Endpoint::ADDRESS_BOOK_GROUPS_FILTER_ALL,
        array_replace($filter, ['offset' => 0]),
        ['fields' => [], 'results' => [], 'total' => 0],
    ],
];

foreach ($cases as $name => [$method, $arguments, $endpoint, $body, $response]) {
    $responseCode = 200;
    $responseBody = json_encode($response);
    $requestCount = 0;
    $result = call_user_func_array([$groups, $method], $arguments);
    if ($result !== $response || $requestCount !== 1) {
        throw new RuntimeException('Response envelope changed for ' . $name);
    }
    if (($requestOptions[CURLOPT_URL] ?? null) !== $endpoint
        || !in_array('Authorization: Bearer offline-key', $requestOptions[CURLOPT_HTTPHEADER], true)
    ) {
        throw new RuntimeException('Incorrect endpoint or query for ' . $name);
    }
    if ($body !== null) {
        if (($requestOptions[CURLOPT_POST] ?? null) !== 1
            || json_decode($requestOptions[CURLOPT_POSTFIELDS] ?? '', true) !== $body
            || !in_array('Content-Type: application/json', $requestOptions[CURLOPT_HTTPHEADER], true)
        ) {
            throw new RuntimeException('Incorrect filter request for ' . $name);
        }
    } elseif (isset($requestOptions[CURLOPT_POST]) || isset($requestOptions[CURLOPT_POSTFIELDS])) {
        throw new RuntimeException('Group listing must use GET without a body');
    }
    if (Route4Me::getBaseUrl() !== 'https://configured.invalid' || $params !== $filter + ['unrelated_field' => 'not part of this request']) {
        throw new RuntimeException('Caller configuration changed for ' . $name);
    }
}

foreach (['getAddressBookGroups' => [], 'getAddressesByGroupFilter' => [$filter]] as $method => $arguments) {
    $responseCode = 403;
    $responseBody = '{"error":"Access denied"}';

    try {
        call_user_func_array([$groups, $method], $arguments);
    } catch (ApiError $error) {
        if ($error->getCode() !== 403 || $error->getMessage() !== 'Access denied' || $error->getSource() !== $responseBody) {
            throw new RuntimeException('API error details changed for ' . $method, 0, $error);
        }
        continue;
    }

    throw new RuntimeException('API error was suppressed for ' . $method);
}

restore_error_handler();
