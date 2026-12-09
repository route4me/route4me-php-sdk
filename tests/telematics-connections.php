<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Exception\ApiError;
use Route4Me\V5\Enum\Endpoint;
use Route4Me\V5\TelematicsPlatform\Connections;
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

// Every request stays in-process, including the resynchronization operation.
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
$connections = new Connections();
$apiToken = 'offline token&value';
$connectionToken = 'offline+connection ?#';
$encodedConnection = '/offline%2Bconnection%20%3F%23/vehicles';
$cases = [
    'getTelematicsConnections' => [[$apiToken], '', [['id' => 1, 'name' => 'offline connection']]],
    'getTelematicsConnectionVehicles' => [[$apiToken, $connectionToken], $encodedConnection, [['vehicle_id' => 'offline-vehicle', 'vehicle_location' => null]]],
    'getTelematicsVehicleLocations' => [[$apiToken, $connectionToken], $encodedConnection . '/locations', [['vehicle_id' => 'offline-vehicle', 'Latitude' => 0, 'Longitude' => 0]]],
    'resyncTelematicsVehicles' => [[$apiToken, $connectionToken], $encodedConnection . '/resync', ['status' => 'OK']],
];

foreach ($cases as $method => [$arguments, $path, $response]) {
    foreach ([$response, []] as $expectedResponse) {
        $originalArguments = $arguments;
        $responseCode = 200;
        $responseBody = json_encode($expectedResponse);
        $requestCount = 0;
        if (call_user_func_array([$connections, $method], $arguments) !== $expectedResponse || $requestCount !== 1) {
            throw new RuntimeException('Telematics response changed for ' . $method);
        }
        $expectedUrl = Endpoint::TELEMATICS_PRODUCTION_CONNECTIONS . $path
            . '?api_token=offline%20token%26value';
        if (($requestOptions[CURLOPT_URL] ?? null) !== $expectedUrl
            || isset($requestOptions[CURLOPT_POST])
            || isset($requestOptions[CURLOPT_CUSTOMREQUEST])
            || isset($requestOptions[CURLOPT_POSTFIELDS])
            || in_array('Authorization: Bearer offline-key', $requestOptions[CURLOPT_HTTPHEADER], true)
            || !in_array('Accept: text/html', $requestOptions[CURLOPT_HTTPHEADER], true)
        ) {
            throw new RuntimeException('Incorrect telematics request for ' . $method);
        }
        if ($arguments !== $originalArguments || Route4Me::getBaseUrl() !== 'https://configured.invalid'
            || Route4Me::getApiKey() !== 'offline-key'
        ) {
            throw new RuntimeException('Caller state changed for ' . $method);
        }
    }

    $responseCode = 403;
    $responseBody = '{"error":"Access denied"}';
    $errorThrown = false;

    try {
        call_user_func_array([$connections, $method], $arguments);
    } catch (ApiError $error) {
        $errorThrown = true;
        if ($error->getCode() !== 403 || $error->getMessage() !== 'Access denied' || $error->getSource() !== $responseBody) {
            throw new RuntimeException('API error details changed', 0, $error);
        }
    }
    if (!$errorThrown) {
        throw new RuntimeException('API error was suppressed for ' . $method);
    }
}

$responseCode = 200;
$responseBody = '[]';
$requestCount = 0;
Route4Me::setApiKey(null);
$connections->getTelematicsConnections($apiToken);
if ($requestCount !== 1 || $requestOptions[CURLOPT_URL] !== Endpoint::TELEMATICS_PRODUCTION_CONNECTIONS . '?api_token=offline%20token%26value') {
    throw new RuntimeException('API token authentication unexpectedly requires an SDK API key');
}

Route4Me::setApiKey('offline-key');
$requestCount = 0;
Route4Me::makeRequst(['url' => '/subsequent', 'method' => 'GET']);
if ($requestCount !== 1 || $requestOptions[CURLOPT_URL] !== 'https://configured.invalid/subsequent'
    || !in_array('Authorization: Bearer offline-key', $requestOptions[CURLOPT_HTTPHEADER], true)) {
    throw new RuntimeException('Telematics request leaked its host or token to a later request');
}

restore_error_handler();
