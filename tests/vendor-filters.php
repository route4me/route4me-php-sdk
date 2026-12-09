<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Enum\Endpoint;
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
$response = ['vendors' => [['id' => '17', 'size' => 'global']], 'total' => 1];
$responseBody = json_encode($response);
$cases = [
    'all vendors' => [],
    'specific vendor' => ['vendor_id' => '17'],
    'feature' => ['feature' => 'gps'],
    'size' => ['size' => 'global', 'page' => 1, 'per_page' => 10],
    'comparison' => ['vendors' => '17,23'],
    'integrated' => ['is_integrated' => 1],
    'not integrated' => ['is_integrated' => 0],
    'country' => ['country' => 'US'],
    'token' => ['api_token' => 'offline-token'],
    'existing search' => ['search' => 'A & B'],
];

foreach ([TelematicsVendor::class, GatewayVendor::class] as $vendorClass) {
    foreach ($cases as $name => $parameters) {
        $inputs = [
            $parameters + ['unrelated' => 'excluded'],
            TelematicsVendorParameters::fromArray($parameters),
        ];
        foreach ($inputs as $input) {
            $original = is_object($input) ? clone $input : $input;
            $requestCount = 0;
            $result = $vendorClass::GetTelematicsVendors($input);
            if ($result !== $response || $requestCount !== 1) {
                throw new RuntimeException('Vendor response changed for ' . $name);
            }
            // Query ordering is not part of the public API contract.
            $actualUrl = $requestOptions[CURLOPT_URL] ?? '';
            parse_str(parse_url($actualUrl, PHP_URL_QUERY) ?? '', $actualQuery);
            parse_str(http_build_query($parameters), $expectedQuery);
            if (strtok($actualUrl, '?') !== Endpoint::TELEMATICS_VENDORS
                || $actualQuery != $expectedQuery
                || !in_array('Authorization: Bearer offline-key', $requestOptions[CURLOPT_HTTPHEADER], true)
                || isset($requestOptions[CURLOPT_POST])
                || isset($requestOptions[CURLOPT_CUSTOMREQUEST])
                || isset($requestOptions[CURLOPT_POSTFIELDS])
            ) {
                throw new RuntimeException('Incorrect vendor request for ' . $name);
            }
            if ($input != $original || Route4Me::getBaseUrl() !== 'https://configured.invalid') {
                throw new RuntimeException('Caller state changed for ' . $name);
            }
        }
    }
}

$requestCount = 0;
if (GatewayVendor::getVendorById('17') !== $response || $requestCount !== 1
    || $requestOptions[CURLOPT_URL] !== Endpoint::TELEMATICS_VENDORS . '?vendor_id=17'
    || !in_array('Authorization: Bearer offline-key', $requestOptions[CURLOPT_HTTPHEADER], true)
) {
    throw new RuntimeException('Vendor ID helper dropped its argument');
}
$requestCount = 0;
if (GatewayVendor::getVendorById(null) !== null || $requestCount !== 0) {
    throw new RuntimeException('Null vendor ID behavior changed');
}

$responseCode = 403;
$responseBody = '{"error":"Access denied"}';
foreach ([TelematicsVendor::class, GatewayVendor::class] as $vendorClass) {
    $errorThrown = false;

    try {
        $vendorClass::GetTelematicsVendors(['size' => 'global']);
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

restore_error_handler();
