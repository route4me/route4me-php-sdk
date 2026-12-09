<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Enum\Endpoint;
use Route4Me\Exception\ApiError;
use Route4Me\V5\Addresses\Address as AddressV5;
use RuntimeException;

require_once __DIR__ . '/../src/Route4Me/Common.php';
require_once __DIR__ . '/../src/Route4Me/Enum/Endpoint.php';
require_once __DIR__ . '/../src/Route4Me/Exception/ApiError.php';
require_once __DIR__ . '/../src/Route4Me/Route4Me.php';
require_once __DIR__ . '/../src/Route4Me/Address.php';
require_once __DIR__ . '/../src/Route4Me/V5/Addresses/Address.php';

// Capture the request and replace the transfer in this process; no HTTP is sent.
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
}, E_WARNING | E_NOTICE);

Route4Me::setApiKey('offline-key');
$expectedUrl = 'https://offline.invalid' . Endpoint::ADDRESS_V4
    . '?route_id=offline-route&route_destination_id=123';
$cases = [
    'true flag' => ['{"deleted":true}', true],
    'false flag' => ['{"deleted":false}', false],
    'positive count' => ['{"deleted":2}', true],
    'zero count' => ['{"deleted":0}', false],
    'numeric string' => ['{"deleted":"1"}', true],
    'zero string' => ['{"deleted":"0"}', false],
    'null flag' => ['{"deleted":null}', false],
    'missing flag' => ['{"status":false}', false],
    'empty object' => ['{}', false],
    'empty array' => ['[]', false],
    'null response' => ['null', false],
    'boolean response' => ['true', false],
    'number response' => ['1', false],
    'string response' => ['"unexpected"', false],
    'empty response' => ['', false],
    'invalid JSON' => ['not-json', false],
];

foreach ([Address::class, AddressV5::class] as $addressClass) {
    $address = new $addressClass();
    Route4Me::setBaseUrl('https://offline.invalid');
    $address->route_id = 'offline-route';
    $address->route_destination_id = 123;
    $responseCode = 200;

    foreach ($cases as $name => [$responseBody, $expected]) {
        $requestOptions = [];
        $requestCount = 0;
        $result = $address->deleteAddress();
        if ($result !== $expected || $requestCount !== 1) {
            throw new RuntimeException('Unexpected deletion result for ' . $addressClass . ': ' . $name);
        }
        if (($requestOptions[CURLOPT_URL] ?? null) !== $expectedUrl
            || ($requestOptions[CURLOPT_CUSTOMREQUEST] ?? null) !== 'DELETE'
            || isset($requestOptions[CURLOPT_POSTFIELDS])
            || !in_array('Authorization: Bearer offline-key', $requestOptions[CURLOPT_HTTPHEADER] ?? [], true)
        ) {
            throw new RuntimeException('Deletion request changed for ' . $addressClass . ': ' . $name);
        }
    }

    $responseCode = 422;
    $responseBody = '{"error":"Deletion rejected"}';

    try {
        $address->deleteAddress();
    } catch (ApiError $error) {
        if ($error->getMessage() !== 'Deletion rejected' || $error->getCode() !== 422
            || $error->getSource() !== $responseBody
        ) {
            throw new RuntimeException('API error changed for ' . $addressClass, 0, $error);
        }
        continue;
    }

    throw new RuntimeException('Missing API error for ' . $addressClass);
}

restore_error_handler();
