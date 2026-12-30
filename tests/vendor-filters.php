<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Exception\ApiError;
use Route4Me\TelematicsGateway\TelematicsVendor as GatewayVendor;
use Route4Me\TelematicsGateway\TelematicsVendorParameters;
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

// All requests stay in-process; no provider calls are made.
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
$responseCode = 200;
$response = [
    'data' => [['id' => '17', 'size' => 'global'], ['id' => '23', 'size' => 'local']],
    'total' => 2,
    'page' => 1,
];
$responseBody = json_encode($response);

function assertVendorRequest(array $expectedQuery, string $name)
{
    $options = $GLOBALS['requestOptions'];
    $actualUrl = $options[CURLOPT_URL] ?? '';
    $queryString = parse_url($actualUrl, PHP_URL_QUERY) ?? '';
    parse_str($queryString, $actualQuery);
    if (strtok($actualUrl, '?') !== 'https://wh.route4me.com/modules/api/v5.0/telematics/vendors/all'
        || $actualQuery != $expectedQuery
        || !in_array('Authorization: Bearer offline-key', $options[CURLOPT_HTTPHEADER], true)
        || isset($options[CURLOPT_POST])
        || isset($options[CURLOPT_CUSTOMREQUEST])
        || isset($options[CURLOPT_POSTFIELDS])
    ) {
        throw new RuntimeException('Incorrect vendor request for ' . $name);
    }
    // The API accepts repeated vendors[] entries, not a comma-separated value.
    if (isset($expectedQuery['vendors'])
        && substr_count(rawurldecode($queryString), 'vendors[]=') !== count($expectedQuery['vendors'])
    ) {
        throw new RuntimeException('Vendor IDs were not sent as repeated array entries for ' . $name);
    }
    if (Route4Me::getBaseUrl() !== 'https://configured.invalid' || Route4Me::getApiKey() !== 'offline-key') {
        throw new RuntimeException('Global configuration changed for ' . $name);
    }
}

// Input, expected wire query, and whether the single-vendor result is requested.
$cases = [
    'all vendors' => [[], [], false],
    'specific vendor' => [['vendor_id' => '17'], ['vendors' => ['17']], true],
    'feature' => [['feature' => 'gps'], ['feature' => 'gps'], false],
    'size and pagination' => [
        ['size' => 'global', 'page' => 1, 'per_page' => 10],
        ['size' => 'global', 'page' => '1', 'per_page' => '10'],
        false,
    ],
    'legacy comparison' => [['vendors' => '17, 23'], ['vendors' => ['17', '23']], false],
    'array comparison' => [['vendors' => [17, 23]], ['vendors' => ['17', '23']], false],
    'comparison with filters' => [
        ['vendors' => [17, 23], 'search' => 'A & B', 'is_integrated' => 0],
        ['vendors' => ['17', '23'], 'search' => 'A & B', 'is_integrated' => '0'],
        false,
    ],
    'encoded vendor ID' => [['vendor_id' => '17&country=GB'], ['vendors' => ['17&country=GB']], true],
    'integrated' => [['is_integrated' => 1], ['is_integrated' => '1'], false],
    'not integrated' => [['is_integrated' => 0], ['is_integrated' => '0'], false],
    'country' => [['country' => 'US'], ['country' => 'US'], false],
    'obsolete token ignored' => [['api_token' => 'offline-token'], [], false],
    'existing search' => [['search' => 'A & B'], ['search' => 'A & B'], false],
];

foreach ([TelematicsVendor::class, GatewayVendor::class] as $vendorClass) {
    foreach ($cases as $name => [$parameters, $expectedQuery, $singleVendor]) {
        $inputs = [
            $parameters + ['unrelated' => 'excluded'],
            TelematicsVendorParameters::fromArray($parameters),
        ];
        foreach ($inputs as $input) {
            $original = is_object($input) ? clone $input : $input;
            $requestCount = 0;
            $result = $vendorClass::GetTelematicsVendors($input);
            $expectedResult = $singleVendor ? $response['data'][0] : $response;
            if ($result !== $expectedResult || $requestCount !== 1) {
                throw new RuntimeException('Vendor response changed for ' . $name);
            }
            assertVendorRequest($expectedQuery, $name);
            if ($input != $original) {
                throw new RuntimeException('Caller state changed for ' . $name);
            }
        }
    }
    $requestCount = 0;
    if ($vendorClass::GetTelematicsVendors(null) !== $response || $requestCount !== 1) {
        throw new RuntimeException('Null parameters did not return the complete vendor list');
    }
    assertVendorRequest([], 'null parameters');
}

$requestCount = 0;
if (GatewayVendor::getVendorById('17') !== $response['data'][0] || $requestCount !== 1) {
    throw new RuntimeException('Vendor ID helper dropped its argument');
}
assertVendorRequest(['vendors' => ['17']], 'vendor ID helper');
$requestCount = 0;
if (GatewayVendor::getVendorById(null) !== null || $requestCount !== 0) {
    throw new RuntimeException('Null vendor ID behavior changed');
}

$responseBody = '{"data":[],"total":0}';
foreach ([TelematicsVendor::class, GatewayVendor::class] as $vendorClass) {
    foreach ([['vendor_id' => '17'], TelematicsVendorParameters::fromArray(['vendor_id' => '17'])] as $input) {
        $requestCount = 0;
        if ($vendorClass::GetTelematicsVendors($input) !== null || $requestCount !== 1) {
            throw new RuntimeException('Missing vendor did not return null');
        }
        assertVendorRequest(['vendors' => ['17']], 'missing vendor');
    }
}
$requestCount = 0;
if (GatewayVendor::getVendorById('17') !== null || $requestCount !== 1) {
    throw new RuntimeException('Missing vendor ID helper did not return null');
}
assertVendorRequest(['vendors' => ['17']], 'missing vendor ID helper');

foreach ([TelematicsVendor::class, GatewayVendor::class] as $vendorClass) {
    $responseBody = '{"data":[{"id":"17"}],"total":1}';
    $requestCount = 0;
    if ($vendorClass::GetRandomVendorID(0, 100) !== '17' || $requestCount !== 1) {
        throw new RuntimeException('Random vendor did not use the singleton data list');
    }
    assertVendorRequest([], 'random singleton');

    $responseBody = json_encode($response);
    $requestCount = 0;
    if ($vendorClass::GetRandomVendorID(1, 100) !== '23' || $requestCount !== 1) {
        throw new RuntimeException('Random vendor upper bound was not clamped to the final index');
    }
    assertVendorRequest([], 'random final item');

    foreach ([[2, 100], [1, 0], [-1, 1]] as [$offset, $limit]) {
        $requestCount = 0;
        if ($vendorClass::GetRandomVendorID($offset, $limit) !== null) {
            throw new RuntimeException('Invalid random vendor range did not return null');
        }
    }
    $responseBody = '{"data":[],"total":0}';
    $requestCount = 0;
    if ($vendorClass::GetRandomVendorID(0, 5) !== null || $requestCount !== 1) {
        throw new RuntimeException('Empty random vendor list did not return null');
    }
    assertVendorRequest([], 'random empty list');

    $responseBody = '{"data":"invalid"}';
    $requestCount = 0;
    if ($vendorClass::GetRandomVendorID(0, 5) !== null || $requestCount !== 1) {
        throw new RuntimeException('Invalid vendor data should return null');
    }
    assertVendorRequest([], 'random invalid list');

    $responseBody = '{"data":{"2":{"id":"17"},"4":{"id":"23"}}}';
    $requestCount = 0;
    if ($vendorClass::GetRandomVendorID(1, 1) !== '23' || $requestCount !== 1) {
        throw new RuntimeException('Sparse vendor data changed the requested range');
    }
    assertVendorRequest([], 'random sparse list');
}

$responseCode = 403;
$responseBody = '{"error":"Access denied"}';
$errorCalls = [
    static function () {
        TelematicsVendor::GetTelematicsVendors(['size' => 'global']);
    },
    static function () {
        GatewayVendor::GetTelematicsVendors(['size' => 'global']);
    },
    static function () {
        TelematicsVendor::GetTelematicsVendors(['vendor_id' => '17']);
    },
    static function () {
        GatewayVendor::getVendorById('17');
    },
    static function () {
        TelematicsVendor::GetRandomVendorID(0, 5);
    },
    static function () {
        GatewayVendor::GetRandomVendorID(0, 5);
    },
];
foreach ($errorCalls as $call) {
    $errorThrown = false;
    $requestCount = 0;

    try {
        $call();
    } catch (ApiError $error) {
        $errorThrown = true;
        if ($error->getCode() !== 403 || $error->getMessage() !== 'Access denied' || $error->getSource() !== $responseBody) {
            throw new RuntimeException('API error details changed', 0, $error);
        }
    }
    if (!$errorThrown || $requestCount !== 1) {
        throw new RuntimeException('API error was suppressed');
    }
}

restore_error_handler();
