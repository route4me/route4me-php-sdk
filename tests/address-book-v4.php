<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Enum\Endpoint;
use Route4Me\Exception\ApiError;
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

// No request leaves this process.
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
$listCases = [
    'omitted parameters' => [[], ''],
    'empty array' => [[[]], ''],
    'null parameters' => [[null], ''],
    'array parameters' => [[['limit' => 5, 'offset' => 0, 'address_id' => 123]], '?limit=5&offset=0&address_id=123'],
    'object parameters' => [[(object)['limit' => 0, 'offset' => 10]], '?limit=0&offset=10'],
];
$response = ['results' => [['address_id' => 123, 'address_1' => 'Offline address']], 'total' => 1];
$responseCode = 200;
$responseBody = json_encode($response);
foreach ($listCases as $name => [$arguments, $query]) {
    $requestCount = 0;
    $result = call_user_func_array([AddressBookLocation::class, 'getAddressBookLocations'], $arguments);
    if ($result !== $response || $requestCount !== 1
        || ($requestOptions[CURLOPT_URL] ?? null) !== 'https://configured.invalid' . Endpoint::ADDRESS_BOOK_V4 . $query
        || !in_array('Authorization: Bearer offline-key', $requestOptions[CURLOPT_HTTPHEADER], true)
        || isset($requestOptions[CURLOPT_POST]) || isset($requestOptions[CURLOPT_POSTFIELDS])
    ) {
        throw new RuntimeException('Contact listing changed for ' . $name);
    }
}

$optimizationId = 'temporary/"quoted-id';
$saveCases = [
    'accepted' => ['{"success":true}', true],
    'rejected' => ['{"success":false}', false],
    'unrelated status' => ['{"status":true}', false],
    'missing success' => ['{}', false],
    'null response' => ['null', false],
];
foreach ($saveCases as $name => [$responseBody, $expected]) {
    $requestCount = 0;
    $result = AddressBookLocation::saveGeocodedAddressesToDatabase($optimizationId);
    if ($result !== $expected || $requestCount !== 1
        || ($requestOptions[CURLOPT_URL] ?? null) !== 'https://configured.invalid' . Endpoint::SAVE_GEOCODED_ADDRESSES
        || !in_array('Authorization: Bearer offline-key', $requestOptions[CURLOPT_HTTPHEADER], true)
        || ($requestOptions[CURLOPT_POST] ?? null) !== 1
        || json_decode($requestOptions[CURLOPT_POSTFIELDS] ?? '', true) !== ['optimization_problem_id' => $optimizationId]
        || !in_array('Content-Type: application/json', $requestOptions[CURLOPT_HTTPHEADER], true)
    ) {
        throw new RuntimeException('Incorrect geocoded save request or result for ' . $name);
    }
}
if (Route4Me::getBaseUrl() !== 'https://configured.invalid') {
    throw new RuntimeException('The configured API host changed');
}

foreach (['getAddressBookLocations' => [], 'saveGeocodedAddressesToDatabase' => [$optimizationId]] as $method => $arguments) {
    $responseCode = 422;
    $responseBody = '{"error":"Request rejected"}';

    try {
        call_user_func_array([AddressBookLocation::class, $method], $arguments);
    } catch (ApiError $error) {
        if ($error->getCode() !== 422 || $error->getMessage() !== 'Request rejected' || $error->getSource() !== $responseBody) {
            throw new RuntimeException('API error details changed for ' . $method, 0, $error);
        }
        continue;
    }

    throw new RuntimeException('API error was suppressed for ' . $method);
}

restore_error_handler();
