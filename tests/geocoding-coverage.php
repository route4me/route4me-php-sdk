<?php

namespace Route4Me;

use ErrorException;
use RuntimeException;

spl_autoload_register(static function ($class) {
    $path = __DIR__ . '/../src/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});

// Inspect the existing public methods without opening any network connection.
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
    $GLOBALS['capturedRequest'] = $handle->options;

    return json_encode($GLOBALS['response']);
}

function curl_getinfo($handle, $option)
{
    if ($option !== CURLINFO_HTTP_CODE) {
        throw new RuntimeException('Unexpected cURL info option');
    }

    return 200;
}

function curl_error($handle)
{
    return '';
}

function curl_close($handle)
{
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);

Route4Me::setBaseUrl('https://offline.invalid');
Route4Me::setApiKey('offline-key');

$streetCases = [
    ['single address', 'getStreetData', ['pk' => 4], 'street_data/4/'],
    ['all addresses', 'getStreetData', [], 'street_data/'],
    ['limited addresses', 'getStreetData', ['offset' => 0, 'limit' => 5], 'street_data/0/5/'],
    ['zipcode addresses', 'getZipCode', ['zipcode' => '00601'], 'street_data/zipcode/00601/'],
    ['limited zipcode addresses', 'getZipCode', ['zipcode' => '00601', 'offset' => 0, 'limit' => 5], 'street_data/zipcode/00601/0/5/'],
    ['zipcode and house addresses', 'getService', ['zipcode' => '00601', 'housenumber' => 17], 'street_data/service/00601/17/'],
    ['limited zipcode and house addresses', 'getService', ['zipcode' => '00601', 'housenumber' => 17, 'offset' => 0, 'limit' => 5], 'street_data/service/00601/17/0/5/'],
];
$streetResponses = [[], [['zipcode' => '00601', 'street_name' => 'Offline Street']], ['zipcode' => '00601', 'street_name' => 'Offline Street']];

foreach ($streetCases as [$name, $method, $params, $expectedPath]) {
    foreach ([$params, (object)$params, Geocoding::fromArray($params)] as $input) {
        foreach ($streetResponses as $response) {
            $GLOBALS['response'] = $response;
            $originalInput = serialize($input);
            $result = Geocoding::$method($input);
            $request = $GLOBALS['capturedRequest'];
            if ($request[CURLOPT_URL] !== 'https://rapid.route4me.com/' . $expectedPath . '?api_key=offline-key'
                || in_array('Authorization: Bearer offline-key', $request[CURLOPT_HTTPHEADER], true)
                || isset($request[CURLOPT_POSTFIELDS]) || !empty($request[CURLOPT_POST])
                || ($request[CURLOPT_CUSTOMREQUEST] ?? 'GET') !== 'GET'
            ) {
                throw new RuntimeException('Unexpected rapid street-data request for ' . $name);
            }

            if ($result !== $response || serialize($input) !== $originalInput
                || Route4Me::getBaseUrl() !== 'https://offline.invalid'
            ) {
                throw new RuntimeException('Street-data response or caller state changed for ' . $name);
            }
        }
    }
}

$forwardParams = ['strExportFormat' => 'json', 'addresses' => 'Offline Street, Example City'];
$reverseParams = ['format' => 'json', 'addresses' => '40.25,-73.75', 'detailed' => 1];
foreach ([$forwardParams, (object)$forwardParams, Geocoding::fromArray($forwardParams)] as $input) {
    $GLOBALS['response'] = [['lat' => 40.25, 'lng' => -73.75]];
    $result = Geocoding::forwardGeocoding($input);
    $request = $GLOBALS['capturedRequest'];
    if ($request[CURLOPT_URL] !== 'https://offline.invalid/api/geocoder.php'
        || !in_array('Authorization: Bearer offline-key', $request[CURLOPT_HTTPHEADER], true)
        || empty($request[CURLOPT_POST]) || ($request[CURLOPT_POSTFIELDS] ?? null) !== $forwardParams
        || $result !== $GLOBALS['response']
    ) {
        throw new RuntimeException('Unexpected forward geocoding request or response');
    }
}

foreach ([$reverseParams, (object)$reverseParams] as $input) {
    $GLOBALS['response'] = ['destination' => ['address' => 'Offline Street']];
    $result = Geocoding::reverseGeocoding($input);
    $request = $GLOBALS['capturedRequest'];
    $url = parse_url($request[CURLOPT_URL]);
    parse_str($url['query'] ?? '', $query);
    if ($url['host'] !== 'offline.invalid' || $url['path'] !== '/api/geocoder.php'
        || $query !== ['format' => 'json', 'addresses' => '40.25,-73.75', 'detailed' => '1']
        || !in_array('Authorization: Bearer offline-key', $request[CURLOPT_HTTPHEADER], true)
        || $result !== $GLOBALS['response']
    ) {
        throw new RuntimeException('Unexpected reverse geocoding request or response');
    }
}

restore_error_handler();
