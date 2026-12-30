<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Enum\Endpoint;
use Route4Me\Exception\ApiError;
use Route4Me\TelematicsGateway\TelematicsConnection;
use Route4Me\V5\AddressBook\AddressBook;
use Route4Me\V5\Addresses\Address as AddressV5;
use Route4Me\V5\Enum\Endpoint as EndpointV5;
use Route4Me\V5\OptimizationProblem as OptimizationProblemV5;
use Route4Me\V5\Orders\Orders;
use Route4Me\V5\PodWorkflows\PodWorkflows;
use Route4Me\V5\RecurringRoutes\Schedules;
use Route4Me\V5\Routes\AddonRoutesApi\Route as RouteV5;
use Route4Me\V5\TeamManagement\TeamManagement;
use Route4Me\V5\Vehicles\DataTypes\Vehicle;
use Route4Me\V5\Vehicles\DataTypes\VehicleProfile;
use RuntimeException;

spl_autoload_register(static function ($class) {
    $path = __DIR__ . '/../src/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});

// Every transfer is intercepted; no endpoint in this test is contacted.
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
    $GLOBALS['capturedOptions'] = $handle->options;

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

function assertTargetAndBaseUrl($expectedUrl, $baseUrl, $name)
{
    $actualUrl = $GLOBALS['capturedOptions'][CURLOPT_URL] ?? '';
    if (explode('?', $actualUrl, 2)[0] !== $expectedUrl) {
        throw new RuntimeException('Unexpected request target for ' . $name);
    }

    if (Route4Me::getBaseUrl() !== $baseUrl) {
        throw new RuntimeException('Shared base URL changed after ' . $name);
    }
}

function assertRequestMethodAndQuery($expectedMethod, array $expectedQuery, $name)
{
    $options = $GLOBALS['capturedOptions'];
    $actualMethod = $options[CURLOPT_CUSTOMREQUEST]
        ?? (!empty($options[CURLOPT_POST]) || isset($options[CURLOPT_POSTFIELDS]) ? 'POST' : 'GET');
    parse_str(parse_url($options[CURLOPT_URL], PHP_URL_QUERY) ?? '', $actualQuery);
    ksort($actualQuery);
    ksort($expectedQuery);
    $authorization = array_values(array_filter($options[CURLOPT_HTTPHEADER] ?? [], static function ($header) {
        return stripos($header, 'authorization:') === 0;
    }));

    if ($actualMethod !== $expectedMethod || $actualQuery !== $expectedQuery
        || $authorization !== ['Authorization: Bearer offline-key']) {
        throw new RuntimeException('Unexpected request method, query or authorization for ' . $name);
    }
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE);

// Create the legacy service before configuring a caller's custom default.
$legacyRoute = new Route();
Route4Me::setApiKey('offline-key');
$classes = [
    PodWorkflows::class,
    TeamManagement::class,
    AddressBook::class,
    Vehicle::class,
    VehicleProfile::class,
    RouteV5::class,
    Schedules::class,
    Orders::class,
    AddressV5::class,
    OptimizationProblemV5::class,
];

foreach ([Endpoint::BASE_URL, 'https://custom.invalid/proxy'] as $baseUrl) {
    Route4Me::setBaseUrl($baseUrl);
    $services = [];
    foreach ($classes as $class) {
        $services[$class] = new $class();
        if (Route4Me::getBaseUrl() !== $baseUrl) {
            throw new RuntimeException('Constructor changed shared base URL: ' . $class);
        }
    }

    // Hydration must not reset the host through nested vehicles or addresses.
    RouteV5::fromArray([
        'route_id' => 'offline-route',
        'parameters' => ['route_name' => 'Offline route'],
        'vehicle' => ['vehicle_id' => 'offline-vehicle'],
        'addresses' => [['alias' => 'Offline address']],
    ]);
    if (Route4Me::getBaseUrl() !== $baseUrl) {
        throw new RuntimeException('Route hydration changed shared base URL');
    }

    $telematics = new TelematicsConnection();
    $cases = [
        ['POD workflows', static function () use ($services) {
            return $services[PodWorkflows::class]->getAllPodWorkflows();
        }, EndpointV5::POD_WORKFLOW, '{"data":[]}'],
        ['team users', static function () use ($services) {
            return $services[TeamManagement::class]->getUsers();
        }, EndpointV5::TEAM_USERS, '[]'],
        ['address book', static function () use ($services) {
            return $services[AddressBook::class]->getAddressesDepots();
        }, EndpointV5::ADDRESSES_DEPOTS, '[]'],
        ['vehicle creation', static function () use ($services) {
            return $services[Vehicle::class]->createVehicle(['vehicle_alias' => 'Offline vehicle']);
        }, EndpointV5::Vehicles, '[]'],
        ['vehicle profile creation', static function () use ($services) {
            return $services[VehicleProfile::class]->createVehicleProfile([]);
        }, EndpointV5::VehicleProfiles, '[]'],
        ['static route listing', static function () {
            return RouteV5::getRoutes();
        }, EndpointV5::Routes, '[]'],
        ['route V4 operation', static function () use ($services) {
            return $services[RouteV5::class]->updateRoute(['route_id' => 'offline-route']);
        }, Endpoint::BASE_URL . Endpoint::ROUTE_V4, '[]'],
        ['schedule listing', static function () use ($services) {
            return $services[Schedules::class]->getAllSchedules();
        }, EndpointV5::RECURRING_ROUTES_SCHEDULES, '{"data":[{"schedule_uid":"offline-schedule"}]}'],
        ['order custom fields', static function () use ($services) {
            return $services[Orders::class]->getOrderCustomFields();
        }, EndpointV5::ORDER_CUSTOM_FIELDS, '{"data":[]}'],
        ['V5 address lookup', static function () {
            return AddressV5::getAddress('offline-route', 123);
        }, $baseUrl . Endpoint::ADDRESS_V4, '{"route_destination_id":123}'],
        ['V5 optimization lookup', static function () {
            return OptimizationProblemV5::get(['optimization_problem_id' => 'offline-optimization']);
        }, $baseUrl . Endpoint::OPTIMIZATION_PROBLEM, '{"optimizations":[]}'],
        ['telematics create', static function () use ($telematics) {
            return $telematics->createTelematicsConnection('offline-token', ['name' => 'Offline connection']);
        }, $baseUrl . Endpoint::TELEMATICS_CONNECTION, '[]'],
        ['telematics delete', static function () use ($telematics) {
            return $telematics->deleteTelematicsConnection('offline-token', 'offline-connection');
        }, $baseUrl . Endpoint::TELEMATICS_CONNECTION, '[]'],
        ['telematics list', static function () use ($telematics) {
            return $telematics->getTelematicsConnections('offline-token');
        }, $baseUrl . Endpoint::TELEMATICS_CONNECTION, '[]'],
        ['telematics get', static function () use ($telematics) {
            return $telematics->getTelematicsConnection('offline-token', 'offline-connection');
        }, $baseUrl . Endpoint::TELEMATICS_CONNECTION, '[]'],
        ['telematics update keeps configured routing', static function () use ($telematics) {
            return $telematics->updateTelematicsConnection('offline-token', 'offline-connection', ['name' => 'Updated']);
        }, $baseUrl . Endpoint::TELEMATICS_CONNECTION, '[]'],
    ];

    foreach ($cases as [$name, $call, $expectedUrl, $responseBody]) {
        foreach ([200, 422] as $responseCode) {
            $GLOBALS['responseCode'] = $responseCode;
            $GLOBALS['responseBody'] = $responseCode === 200 ? $responseBody : '{"error":"offline failure"}';
            $GLOBALS['capturedOptions'] = [];
            $caught = false;

            try {
                $call();
            } catch (ApiError $error) {
                if ($responseCode !== 422 || $error->getMessage() !== 'offline failure') {
                    throw $error;
                }
                $caught = true;
            }

            if ($responseCode === 422 && !$caught) {
                throw new RuntimeException('Missing API error for ' . $name);
            }
            assertTargetAndBaseUrl($expectedUrl, $baseUrl, $name);

            // A subsequent relative legacy request must still use the caller's host.
            $GLOBALS['responseCode'] = 200;
            $GLOBALS['responseBody'] = '[]';
            $legacyRoute->updateRoute(['route_id' => 'offline-route']);
            assertTargetAndBaseUrl($baseUrl . Endpoint::ROUTE_V4, $baseUrl, 'legacy request after ' . $name);
        }
    }

    // Check the complete public request across a V5 call and a distinct legacy call.
    $GLOBALS['responseCode'] = 200;
    $GLOBALS['responseBody'] = '[]';
    RouteV5::getRoutes(['route_id' => 'first-route', 'limit' => 2, 'offset' => 0]);
    assertTargetAndBaseUrl(EndpointV5::Routes, $baseUrl, 'first route query');
    assertRequestMethodAndQuery('GET', [
        'route_id' => 'first-route', 'limit' => '2', 'offset' => '0',
    ], 'first route query');

    $legacyRoute->updateRoute(['route_id' => 'second-route']);
    assertTargetAndBaseUrl($baseUrl . Endpoint::ROUTE_V4, $baseUrl, 'second route query');
    assertRequestMethodAndQuery('PUT', [
        'route_id' => 'second-route',
    ], 'second route query without first-call pagination');
}

Route4Me::setBaseUrl(Endpoint::BASE_URL);
restore_error_handler();
