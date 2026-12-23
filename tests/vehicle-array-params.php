<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Enum\Endpoint;
use Route4Me\Vehicles\Vehicle;
use Route4Me\Vehicles\VehicleV4;
use RuntimeException;

require_once __DIR__ . '/../src/Route4Me/Common.php';
require_once __DIR__ . '/../src/Route4Me/Enum/Endpoint.php';
require_once __DIR__ . '/../src/Route4Me/Exception/ApiError.php';
require_once __DIR__ . '/../src/Route4Me/Route4Me.php';
require_once __DIR__ . '/../src/Route4Me/Vehicles/Vehicle.php';
require_once __DIR__ . '/../src/Route4Me/Vehicles/VehicleV4.php';

// Intercept request options and transfers in this process; no HTTP request is made.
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

    return '{"vehicle_id":"vehicle-array-test","vehicle_alias":"Updated alias","is_operational":false}';
}

function curl_getinfo($handle, $option)
{
    if ($option !== CURLINFO_HTTP_CODE) {
        throw new RuntimeException('Unexpected cURL option');
    }

    return 200;
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE);

Route4Me::setApiKey('offline-test-key');
$fields = [
    'vehicle_id' => 'vehicle-array-test',
    'vehicle_alias' => 'Updated alias',
    'is_operational' => false,
];
$expectedBody = [
    'vehicle_alias' => 'Updated alias',
    'is_operational' => false,
];
$expectedUrl = Endpoint::WH_BASE_URL . Endpoint::VEHICLE_V4 . '/vehicle-array-test';

foreach ([Vehicle::class, VehicleV4::class] as $vehicleClass) {
    $vehicle = new $vehicleClass();
    $cases = [
        'array' => $fields,
        'object' => (object)$fields,
        'vehicle model' => $vehicleClass::fromArray($fields),
    ];

    foreach ($cases as $inputType => $params) {
        foreach (['updateVehicle' => 'PUT', 'removeVehicle' => 'DELETE'] as $method => $httpMethod) {
            $requestOptions = [];
            $requestCount = 0;
            $result = $vehicle->$method($params);
            $case = $vehicleClass . '::' . $method . ' with ' . $inputType;

            if ($requestCount !== 1 || $result !== $fields) {
                throw new RuntimeException('Unexpected request count or response for ' . $case);
            }
            if (($requestOptions[CURLOPT_URL] ?? null) !== $expectedUrl) {
                throw new RuntimeException('Incorrect vehicle URL for ' . $case);
            }
            if (($requestOptions[CURLOPT_CUSTOMREQUEST] ?? null) !== $httpMethod) {
                throw new RuntimeException('Incorrect HTTP method for ' . $case);
            }
            if (!in_array('Content-Type: application/json', $requestOptions[CURLOPT_HTTPHEADER], true)) {
                throw new RuntimeException('Missing JSON content type for ' . $case);
            }
            if (!in_array('Authorization: Bearer offline-test-key', $requestOptions[CURLOPT_HTTPHEADER], true)) {
                throw new RuntimeException('Missing Bearer authorization for ' . $case);
            }
            if ($httpMethod === 'PUT') {
                $body = json_decode($requestOptions[CURLOPT_POSTFIELDS] ?? '', true);
                if ($body !== $expectedBody) {
                    throw new RuntimeException('Incorrect update body for ' . $case);
                }
            } elseif (isset($requestOptions[CURLOPT_POSTFIELDS])) {
                throw new RuntimeException('Unexpected delete body for ' . $case);
            }
        }
    }
}

restore_error_handler();
