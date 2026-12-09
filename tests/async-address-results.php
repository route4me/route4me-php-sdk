<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\V5\AddressBook\AddressBook;
use Route4Me\V5\Enum\Endpoint;
use RuntimeException;

require_once __DIR__ . '/../src/Route4Me/Common.php';
require_once __DIR__ . '/../src/Route4Me/Enum/Endpoint.php';
require_once __DIR__ . '/../src/Route4Me/V5/Enum/Endpoint.php';
require_once __DIR__ . '/../src/Route4Me/Exception/ApiError.php';
require_once __DIR__ . '/../src/Route4Me/Exception/BadParam.php';
require_once __DIR__ . '/../src/Route4Me/Route4Me.php';
require_once __DIR__ . '/../src/Route4Me/V5/AddressBook/AddressBook.php';

// Intercept request options and transfers; these synthetic payloads require no API calls.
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
    if ($GLOBALS['transferFailure'] !== null) {
        throw $GLOBALS['transferFailure'];
    }

    return $GLOBALS['responseBody'];
}

function curl_getinfo($handle, $option)
{
    if ($option !== CURLINFO_HTTP_CODE) {
        throw new RuntimeException('Unexpected cURL option');
    }

    return $GLOBALS['responseCode'];
}

function checkAsyncRequest($case, $expectedSegment = 'offline-job')
{
    $options = $GLOBALS['requestOptions'];
    $expectedUrl = Endpoint::ADDRESSES_JOB_TRACKER_RESULT . '/' . $expectedSegment;
    if ($GLOBALS['requestCount'] !== 1 || ($options[CURLOPT_URL] ?? null) !== $expectedUrl) {
        throw new RuntimeException('Incorrect request count or URL for ' . $case);
    }
    if (($options[CURLOPT_CUSTOMREQUEST] ?? 'GET') !== 'GET'
        || !empty($options[CURLOPT_POST]) || isset($options[CURLOPT_POSTFIELDS])) {
        throw new RuntimeException('Expected a GET without a body for ' . $case);
    }
    if (!in_array('Authorization: Bearer offline-test-key', $options[CURLOPT_HTTPHEADER] ?? [], true)) {
        throw new RuntimeException('Missing Bearer authorization for ' . $case);
    }
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE);

Route4Me::setApiKey('offline-test-key');
$addressBook = new AddressBook();
$responseCode = 200;
$transferFailure = null;
$statusCases = [
    'true' => [true, true],
    'positive integer' => [1, true],
    'positive float' => [1.5, true],
    'nonempty string' => ['completed', true],
    'legacy string truthiness' => ['failed', true],
    'false' => [false, false],
    'zero' => [0, false],
    'zero string' => ['0', false],
    'empty string' => ['', false],
    'null' => [null, false],
    'empty array' => [[], false],
    'nonempty array' => [[1], false],
    'structured status' => [['phase' => 'completed'], false],
];
$cases = [];
foreach ($statusCases as $name => [$status, $expectedBool]) {
    $cases[$name] = [[
        'status' => $status,
        'result' => ['items' => [['address_id' => 42]], 'count' => 0],
        'metadata' => ['ready' => false, 'next' => null],
    ], $expectedBool];
}
foreach ([[], ['result' => ['address_id' => 42]], null, false, true, 0, '', 'completed'] as $index => $payload) {
    $cases['payload without status ' . $index] = [$payload, false];
}

foreach ($cases as $name => [$payload, $expectedBool]) {
    $responseBody = json_encode($payload);
    foreach (['getAddressesAsynchronousJobResultData' => $payload, 'getAddressesAsynchronousJobResult' => $expectedBool] as $method => $expected) {
        $requestCount = 0;
        $requestOptions = [];
        $result = $addressBook->$method('offline-job');
        checkAsyncRequest($name . ' ' . $method);
        if ($result !== $expected) {
            throw new RuntimeException('Unexpected result for ' . $name . ' ' . $method);
        }
    }
}

foreach (['getAddressesAsynchronousJobResultData', 'getAddressesAsynchronousJobResult'] as $method) {
    $responseCode = 200;
    $responseBody = '{"status":true}';
    $requestCount = 0;
    $requestOptions = [];
    $addressBook->$method('offline job');
    checkAsyncRequest($method . ' encoded ID', 'offline%20job');

    foreach (['', '.', '..', 'offline/job'] as $jobId) {
        $requestCount = 0;
        $requestOptions = [];
        $caughtError = null;

        try {
            $addressBook->$method($jobId);
        } catch (BadParam $error) {
            $caughtError = $error;
        }
        if ($caughtError === null || $requestCount !== 0 || $requestOptions !== []) {
            throw new RuntimeException('Invalid job ID reached the request layer for ' . $method);
        }
    }

    $responseCode = 404;
    $responseBody = '{"error":"Job not found"}';
    $requestCount = 0;
    $requestOptions = [];
    $caughtError = null;

    try {
        $addressBook->$method('offline-job');
    } catch (ApiError $error) {
        $caughtError = $error;
    }
    checkAsyncRequest($method);
    if ($caughtError === null || $caughtError->getCode() !== 404 || $caughtError->getMessage() !== 'Job not found'
        || $caughtError->getSource() !== $responseBody) {
        throw new RuntimeException('API failure was changed by ' . $method);
    }

    $transferFailure = new ApiError('Intercepted failure', 503, 'fixture');
    $requestCount = 0;
    $requestOptions = [];
    $caughtError = null;

    try {
        $addressBook->$method('offline-job');
    } catch (ApiError $error) {
        $caughtError = $error;
    }
    checkAsyncRequest($method);
    if ($caughtError !== $transferFailure) {
        throw new RuntimeException('Request-layer exception was changed by ' . $method);
    }
    $transferFailure = null;
}

restore_error_handler();
