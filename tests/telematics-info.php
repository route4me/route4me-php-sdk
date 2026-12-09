<?php

namespace Route4Me;

use ErrorException;
use InvalidArgumentException;
use Route4Me\Exception\ApiError;
use Route4Me\V5\Enum\Endpoint;
use Route4Me\V5\TelematicsPlatform\Info;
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

function curl_exec($handle)
{
    ++$GLOBALS['requestCount'];

    return $GLOBALS['responseBody'];
}

function curl_getinfo($handle, $option)
{
    return $GLOBALS['responseCode'];
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);

Route4Me::setApiKey('offline-account-key');
Route4Me::setBaseUrl('https://configured.invalid');
$info = new Info();
$apiToken = 'offline token&value';
$vehicleId = 'offline/vehicle ?#';
$vehiclePath = '/vehicle/offline%2Fvehicle%20%3F%23';
$cases = [
    'getTelematicsVehicle' => [[$apiToken, $vehicleId], $vehiclePath, ['vehicle_id' => 'offline-vehicle', 'custom_data' => []]],
    'getTelematicsVehicleTracking' => [[$apiToken, $vehicleId], $vehiclePath . '/track', [['vehicle_id' => 'offline-vehicle', 'Latitude' => 0, 'Longitude' => 0]]],
    'getTelematicsVehicles' => [[$apiToken], '/vehicles', [['vehicle_id' => 'offline-vehicle']]],
];
foreach ($cases as $method => [$arguments, $path, $response]) {
    foreach ([$response, []] as $expected) {
        $originalArguments = $arguments;
        $responseCode = 200;
        $responseBody = json_encode($expected);
        $requestCount = 0;
        if (call_user_func_array([$info, $method], $arguments) !== $expected || $requestCount !== 1) {
            throw new RuntimeException('Telematics info response changed');
        }
        if (($requestOptions[CURLOPT_URL] ?? null) !== Endpoint::TELEMATICS_PRODUCTION_INFO . $path . '?api_token=offline%20token%26value'
            || isset($requestOptions[CURLOPT_POST]) || isset($requestOptions[CURLOPT_CUSTOMREQUEST])
            || isset($requestOptions[CURLOPT_POSTFIELDS])
            || !in_array('Accept: text/html', $requestOptions[CURLOPT_HTTPHEADER], true)
            || in_array('Authorization: Bearer offline-account-key', $requestOptions[CURLOPT_HTTPHEADER], true)
        ) {
            throw new RuntimeException('Incorrect telematics info request');
        }
        if ($arguments !== $originalArguments || Route4Me::getBaseUrl() !== 'https://configured.invalid'
            || Route4Me::getApiKey() !== 'offline-account-key'
        ) {
            throw new RuntimeException('Caller configuration changed');
        }
    }
    $responseCode = 403;
    $responseBody = '{"error":"Access denied"}';
    $errorThrown = false;

    try {
        call_user_func_array([$info, $method], $arguments);
    } catch (ApiError $error) {
        $errorThrown = true;
        if ($error->getCode() !== 403 || $error->getMessage() !== 'Access denied' || $error->getSource() !== $responseBody) {
            throw new RuntimeException('API error details changed', 0, $error);
        }
    }
    if (!$errorThrown) {
        throw new RuntimeException('API error was suppressed');
    }
}

$invalidCalls = [
    ['getTelematicsVehicles', ['']],
    ['getTelematicsVehicle', [' ', 'vehicle']],
    ['getTelematicsVehicle', [$apiToken, '']],
    ['getTelematicsVehicleTracking', [$apiToken, ' ']],
];
foreach ($invalidCalls as [$method, $arguments]) {
    $requestCount = 0;
    $errorThrown = false;

    try {
        call_user_func_array([$info, $method], $arguments);
    } catch (InvalidArgumentException $error) {
        $errorThrown = true;
    }
    if (!$errorThrown || $requestCount !== 0) {
        throw new RuntimeException('Empty token or vehicle ID reached the transport');
    }
}
$responseCode = 200;
$responseBody = '[]';
Route4Me::makeRequst(['url' => '/subsequent', 'method' => 'GET']);
if ($requestOptions[CURLOPT_URL] !== 'https://configured.invalid/subsequent'
    || !in_array('Authorization: Bearer offline-account-key', $requestOptions[CURLOPT_HTTPHEADER], true)
) {
    throw new RuntimeException('Telematics info request changed a later request');
}
restore_error_handler();
