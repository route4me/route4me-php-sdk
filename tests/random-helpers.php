<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Enum\Endpoint;
use Route4Me\TelematicsGateway\TelematicsVendor as GatewayVendor;
use Route4Me\Vehicles\Vehicle;
use RuntimeException;

spl_autoload_register(static function ($class) {
    if (strpos($class, 'Route4Me\\') !== 0) {
        return;
    }
    $path = __DIR__ . '/../src/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});

// Capture real SDK requests and replace transfers with synthetic responses.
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
    if ($GLOBALS['requestCount'] > 1) {
        throw new RuntimeException('A random helper repeated its request');
    }

    return $GLOBALS['responseBody'];
}

function curl_getinfo($handle, $option)
{
    if ($option !== CURLINFO_HTTP_CODE) {
        throw new RuntimeException('Unexpected cURL option');
    }

    return 200;
}

function requestFixture($payload, $callback, $endpoint, array $expectedQuery = [], $expectedRequests = 1)
{
    $GLOBALS['responseBody'] = json_encode($payload);
    $GLOBALS['requestCount'] = 0;
    $GLOBALS['requestOptions'] = [];
    Route4Me::setBaseUrl(Endpoint::BASE_URL);
    $result = $callback();
    if ($GLOBALS['requestCount'] !== $expectedRequests) {
        throw new RuntimeException('Unexpected helper request count');
    }
    if ($expectedRequests === 0) {
        return $result;
    }

    $options = $GLOBALS['requestOptions'];
    $url = $options[CURLOPT_URL] ?? '';
    if (explode('?', $url, 2)[0] !== $endpoint || ($options[CURLOPT_CUSTOMREQUEST] ?? 'GET') !== 'GET'
        || !empty($options[CURLOPT_POST]) || isset($options[CURLOPT_POSTFIELDS])) {
        throw new RuntimeException('Unexpected helper endpoint or method');
    }
    $query = [];
    parse_str(parse_url($url, PHP_URL_QUERY) ?? '', $query);
    $authorization = array_values(array_filter($options[CURLOPT_HTTPHEADER] ?? [], static function ($header) {
        return stripos($header, 'authorization:') === 0;
    }));
    if (array_key_exists('api_key', $query) || $authorization !== ['Authorization: Bearer offline-test-key']) {
        throw new RuntimeException('Unexpected helper authentication');
    }
    foreach ($expectedQuery as $key => $value) {
        if (($query[$key] ?? null) !== (string)$value) {
            throw new RuntimeException('Pagination or identifier changed: ' . $key);
        }
    }

    return $result;
}

function expectSame($expected, $actual, $case)
{
    if ($actual !== $expected) {
        throw new RuntimeException('Unexpected result for ' . $case);
    }
}

function expectAddress($actual, $id, $case)
{
    if (!($actual instanceof Address) || $actual->route_destination_id !== $id || $actual->address !== 'Example address') {
        throw new RuntimeException('Address result changed for ' . $case);
    }
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE);
Route4Me::setApiKey('offline-test-key');

foreach ([TelematicsVendor::class, GatewayVendor::class] as $vendorClass) {
    $vendors = [['id' => 'first'], ['id' => 'second', 'vendor_id' => 'wrong-key'], ['id' => 'third']];
    $cases = [
        'empty' => [['vendors' => []], 0, 10, null],
        'missing list' => [[], 0, 10, null],
        'null response' => [null, 0, 10, null],
        'invalid list' => [['vendors' => 'invalid'], 0, 10, null],
        'one vendor' => [['vendors' => [$vendors[0]]], 0, 10, 'first'],
        'exact index and id key' => [['vendors' => $vendors], 1, 1, 'second'],
        'offset equals count' => [['vendors' => $vendors], 3, 10, null],
        'offset exceeds count' => [['vendors' => $vendors], 4, 10, null],
        'negative offset' => [['vendors' => $vendors], -1, 10, null],
        'reversed interval' => [['vendors' => $vendors], 2, 1, null],
        'last available vendor' => [['vendors' => $vendors], 2, 50, 'third'],
        'missing id' => [['vendors' => [[]]], 0, 10, null],
    ];
    foreach ($cases as $name => [$payload, $offset, $limit, $expected]) {
        $actual = requestFixture($payload, static function () use ($vendorClass, $offset, $limit) {
            return $vendorClass::GetRandomVendorID($offset, $limit);
        }, Endpoint::TELEMATICS_VENDORS);
        expectSame($expected, $actual, $vendorClass . ' ' . $name);
    }
    $actual = requestFixture(['vendors' => $vendors], static function () use ($vendorClass) {
        return $vendorClass::GetRandomVendorID(1, 2);
    }, Endpoint::TELEMATICS_VENDORS);
    if (!in_array($actual, ['second', 'third'], true)) {
        throw new RuntimeException('Vendor selection escaped the requested interval');
    }
}

// These overrides model applications written against the existing SDK declarations.
$vehicle = new class extends Vehicle {
    public function getRandomVehicleId($page, $perPage)
    {
        return parent::getRandomVehicleId($page, $perPage);
    }
};
$vehicleEndpoint = Endpoint::WH_BASE_URL . Endpoint::VEHICLE_V4;
foreach ([null, [], ['data' => []], ['data' => 'invalid']] as $payload) {
    $actual = requestFixture($payload, static function () use ($vehicle) {
        return $vehicle->getRandomVehicleId(1, 10);
    }, $vehicleEndpoint, ['page' => 1, 'perPage' => 10, 'with_pagination' => 1]);
    expectSame(null, $actual, 'empty vehicle list');
}
foreach ([[1, 10], [4, 3], [null, null]] as $arguments) {
    $actual = requestFixture(['data' => [7 => ['vehicle_id' => 'vehicle-7']]], static function () use ($vehicle, $arguments) {
        return $vehicle->getRandomVehicleId(...$arguments);
    }, $vehicleEndpoint, ['page' => $arguments[0] ?? 1, 'perPage' => $arguments[1] ?? 10]);
    expectSame('vehicle-7', $actual, 'vehicle defaults and explicit pagination');
}

$order = new class extends Order {
    public function getRandomOrderId($offset, $limit)
    {
        return parent::getRandomOrderId($offset, $limit);
    }

    public function getRandomOrder($offset, $limit)
    {
        return parent::getRandomOrder($offset, $limit);
    }
};
$orderData = ['order_id' => 42, 'address_1' => 'Example address'];
$orderEndpoint = Endpoint::BASE_URL . Endpoint::ORDER_V4;
foreach (['getRandomOrder' => $orderData, 'getRandomOrderId' => 42] as $method => $expected) {
    foreach ([null, [], ['results' => []], ['results' => 'invalid']] as $payload) {
        $actual = requestFixture($payload, static function () use ($order, $method) {
            return $order->$method(0, 10);
        }, $orderEndpoint, ['offset' => 0, 'limit' => 10]);
        expectSame(null, $actual, $method . ' empty list');
    }
    foreach ([[0, 10], [5, 2]] as $arguments) {
        $actual = requestFixture(['results' => [8 => $orderData]], static function () use ($order, $method, $arguments) {
            return $order->$method(...$arguments);
        }, $orderEndpoint, ['offset' => $arguments[0], 'limit' => $arguments[1]]);
        expectSame($expected, $actual, $method . ' preserved result');
    }
}

$group = ['group_id' => 9, 'group_name' => 'Only group'];
foreach ([[[], null], [null, null], [[$group], $group], [[6 => $group], $group]] as [$payload, $expected]) {
    $actual = requestFixture($payload, static function () {
        return AddressBookGroup::getRandomAddressBookGroup(['offset' => 3, 'limit' => 2]);
    }, Endpoint::BASE_URL . Endpoint::ADDRESS_BOOK_GROUP, ['offset' => 3, 'limit' => 2]);
    expectSame($expected, $actual, 'address book groups');
}
$groups = [$group, ['group_id' => 12, 'group_name' => 'Another group']];
$actual = requestFixture($groups, static function () {
    return AddressBookGroup::getRandomAddressBookGroup([]);
}, Endpoint::BASE_URL . Endpoint::ADDRESS_BOOK_GROUP);
if (!in_array($actual, $groups, true)) {
    throw new RuntimeException('Expected a complete group from the address book group list');
}

$optimization = new OptimizationProblem();
$optimizationEndpoint = Endpoint::BASE_URL . Endpoint::OPTIMIZATION_PROBLEM;
$missingIds = array_fill(0, 12, []);
$optimizationCases = [
    'empty list' => [['optimizations' => []], null],
    'empty model' => [[], null],
    'single model' => [['optimization_problem_id' => 'single'], 'single'],
    'single-item list' => [['optimizations' => [['optimization_problem_id' => 'single']]], 'single'],
    'all ids missing' => [['optimizations' => $missingIds], null],
    'one valid id among missing ids' => [['optimizations' => array_merge($missingIds, [['optimization_problem_id' => 'valid']])], 'valid'],
];
foreach ($optimizationCases as $name => [$payload, $expected]) {
    $actual = requestFixture($payload, static function () use ($optimization) {
        return $optimization->getRandomOptimizationId(7, 20);
    }, $optimizationEndpoint, ['offset' => 7, 'limit' => 20]);
    expectSame($expected, $actual, 'optimization ' . $name);
}

$addressData = ['route_destination_id' => 23, 'address' => 'Example address'];
foreach ([[], ['addresses' => []], ['optimizations' => []]] as $payload) {
    $actual = requestFixture($payload, static function () use ($optimization) {
        return $optimization->getRandomAddressFromOptimization('optimization-id');
    }, $optimizationEndpoint, ['optimization_problem_id' => 'optimization-id']);
    expectSame(null, $actual, 'empty optimization addresses');
}
$actual = requestFixture(['addresses' => [$addressData]], static function () use ($optimization) {
    return $optimization->getRandomAddressFromOptimization('optimization-id');
}, $optimizationEndpoint, ['optimization_problem_id' => 'optimization-id']);
expectAddress($actual, 23, 'optimization');
$actual = requestFixture([], static function () use ($optimization) {
    return $optimization->getRandomAddressFromOptimization(null);
}, $optimizationEndpoint, [], 0);
expectSame(null, $actual, 'missing optimization id');

$route = new Route();
$routeId = str_repeat('a', 32);
$routeEndpoint = Endpoint::BASE_URL . Endpoint::ROUTE_V4;
foreach ([[], ['addresses' => []]] as $payload) {
    $actual = requestFixture($payload, static function () use ($route, $routeId) {
        return $route->GetRandomAddressFromRoute($routeId);
    }, $routeEndpoint, ['route_id' => $routeId]);
    expectSame(null, $actual, 'empty route addresses');
}
$actual = requestFixture(['route_id' => $routeId, 'addresses' => [$addressData]], static function () use ($route, $routeId) {
    return $route->GetRandomAddressFromRoute($routeId);
}, $routeEndpoint, ['route_id' => $routeId]);
expectAddress($actual, 23, 'route');
$actual = requestFixture(['addresses' => [5 => $addressData]], static function () use ($route) {
    return $route->GetRandomAddressFromRoute('short-route-id');
}, $routeEndpoint, ['route_id' => 'short-route-id']);
expectSame($addressData, $actual, 'raw route address result');

restore_error_handler();
