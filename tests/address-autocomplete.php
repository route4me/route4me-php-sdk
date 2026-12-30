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

// Intercept every request, including the example and subsequent legacy calls.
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
    $GLOBALS['requests'][] = $handle->options;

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

function expectAutocompleteRequest(string $baseUrl, array $query, $requestKey = 'offline-key')
{
    if (count($GLOBALS['requests']) !== 1) {
        throw new RuntimeException('Expected one autocomplete request');
    }
    $request = $GLOBALS['requests'][0];
    if ($request[CURLOPT_URL] !== $baseUrl . '/autocomplete.php?' . http_build_query($query)
        || isset($request[CURLOPT_POST]) || isset($request[CURLOPT_CUSTOMREQUEST]) || isset($request[CURLOPT_POSTFIELDS])
        || !in_array('Authorization: Bearer ' . $requestKey, $request[CURLOPT_HTTPHEADER], true)
        || !in_array('Accept: application/json', $request[CURLOPT_HTTPHEADER], true)
        || $request[CURLOPT_SSL_VERIFYHOST] !== 2 || $request[CURLOPT_SSL_VERIFYPEER] !== true
        || Route4Me::getBaseUrl() !== $baseUrl || Route4Me::getApiKey() !== 'offline-key'
    ) {
        throw new RuntimeException('Autocomplete request, authentication or shared state changed');
    }
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);

Route4Me::setApiKey('offline-key');
$suggestions = [
    [
        'id' => 'large-number-as-text',
        'address' => 'Offline suggestion',
        'lat' => '0.125',
        'lng' => '-0.25',
        'bbox' => [0, 1, 2, 3],
        'member_id' => null,
        'extra' => ['enabled' => false],
    ],
    ['address' => 'Second offline suggestion', 'lat' => 0.5, 'lng' => -0.5, 'order_id' => 0],
];
$responseCode = 200;
foreach ([Endpoint::BASE_URL, 'https://configured.invalid/prefix'] as $baseUrl) {
    Route4Me::setBaseUrl($baseUrl);
    foreach ([
        [false, false, 'false', 'false'], [false, true, 'false', 'true'],
        [true, false, 'true', 'false'], [true, true, 'true', 'true'],
    ] as [$includeAddressBook, $includeOrders, $abWire, $ordersWire]) {
        foreach (['', '  ', 'Offline /+&?#= %2F café'] as $address) {
            foreach ([$suggestions, [], null] as $expected) {
                $requests = [];
                $responseBody = json_encode($expected);
                if (Geocoding::autocompleteAddress($address, $includeAddressBook, $includeOrders) !== $expected) {
                    throw new RuntimeException('Autocomplete response fields or ordering changed');
                }
                expectAutocompleteRequest($baseUrl, [
                    'address' => $address,
                    'include_ab' => $abWire,
                    'include_orders' => $ordersWire,
                ]);
            }
        }
    }
}

$query = ['address' => 'Offline input', 'include_ab' => 'true', 'include_orders' => 'false'];
foreach ([
    [422, '{"error":"Offline invalid input"}', 'Offline invalid input'],
    [200, '{"errors":["Offline failure"]}', 'Offline failure'],
] as [$responseCode, $responseBody, $message]) {
    $requests = [];

    try {
        Geocoding::autocompleteAddress('Offline input', true, false);
        throw new RuntimeException('Autocomplete API error was suppressed');
    } catch (ApiError $error) {
        if ($error->getCode() !== $responseCode || $error->getMessage() !== $message || $error->getSource() !== $responseBody) {
            throw new RuntimeException('Autocomplete API error details changed', 0, $error);
        }
    }
    expectAutocompleteRequest('https://configured.invalid/prefix', $query);
}

// Execute the real CLI with synthetic input; neither records nor request values are printed.
$previousEnvironmentKey = getenv('ROUTE4ME_API_KEY');
putenv('ROUTE4ME_API_KEY=offline-example-key');
$responseCode = 200;
$responseBody = json_encode($suggestions);
$requests = [];
ob_start();

try {
    $exampleSuggestions = (static function () {
        $argv = ['AutocompleteAddress.php', 'Offline input', 'true', 'false'];
        require __DIR__ . '/../examples/Geocoding/AutocompleteAddress.php';

        return $suggestions;
    })();
    $output = ob_get_contents();
} finally {
    ob_end_clean();
    putenv($previousEnvironmentKey === false ? 'ROUTE4ME_API_KEY' : 'ROUTE4ME_API_KEY=' . $previousEnvironmentKey);
}
if ($output !== 'Autocomplete response received.' . PHP_EOL || $exampleSuggestions !== $suggestions) {
    throw new RuntimeException('Autocomplete example output or result changed');
}
expectAutocompleteRequest('https://configured.invalid/prefix', $query, 'offline-example-key');

// Existing Rapid requests keep their separate host and query-key convention.
$requests = [];
$responseBody = '[]';
Geocoding::getStreetData(['pk' => 7]);
if (count($requests) !== 1 || $requests[0][CURLOPT_URL] !== 'https://rapid.route4me.com/street_data/7/?api_key=offline-key'
    || in_array('Authorization: Bearer offline-key', $requests[0][CURLOPT_HTTPHEADER], true)
    || Route4Me::getBaseUrl() !== 'https://configured.invalid/prefix') {
    throw new RuntimeException('Existing Rapid behavior or configured host changed');
}
$requests = [];
Geocoding::autocompleteAddress('', false, false);
expectAutocompleteRequest('https://configured.invalid/prefix', ['address' => '', 'include_ab' => 'false', 'include_orders' => 'false']);
restore_error_handler();
