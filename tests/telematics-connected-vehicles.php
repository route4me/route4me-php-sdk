<?php

namespace Route4Me;

use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\V5\TelematicsPlatform\ConnectedVehicles;
use RuntimeException;

spl_autoload_register(static function ($class) {
    $path = __DIR__ . '/../src/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});

// Intercept the SDK transport in this namespace, including calls made by the example.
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

function checkRequest($url, $key = 'offline-key')
{
    if (count($GLOBALS['requests']) !== 1) {
        throw new RuntimeException('Expected one GET request');
    }
    $request = array_pop($GLOBALS['requests']);
    if ($request[CURLOPT_URL] !== $url
        || isset($request[CURLOPT_POST]) || isset($request[CURLOPT_CUSTOMREQUEST]) || isset($request[CURLOPT_POSTFIELDS])
        || !in_array('Authorization: Bearer ' . $key, $request[CURLOPT_HTTPHEADER], true)
        || !in_array('Accept: application/json', $request[CURLOPT_HTTPHEADER], true)
        || $request[CURLOPT_SSL_VERIFYHOST] !== 2 || $request[CURLOPT_SSL_VERIFYPEER] !== true
        || Route4Me::getBaseUrl() !== 'https://configured.invalid' || Route4Me::getApiKey() !== 'offline-key'
    ) {
        throw new RuntimeException('Unexpected request or shared configuration');
    }
}

Route4Me::setBaseUrl('https://configured.invalid');
Route4Me::setApiKey('offline-key');
$client = new ConnectedVehicles();
$token = 'offline/+&=?#%';
$url = 'https://wh.route4me.com/modules/api/v5.0/telematics/connected-vehicles?connection_token=offline%2F%2B%26%3D%3F%23%25';
$requests = [];
$responseCode = 200;
$vehicles = [['id' => 12, 'position' => ['lat' => 0, 'lng' => -1.25]], ['id' => 13, 'position' => null]];
foreach ([$vehicles, ['data' => $vehicles, 'metadata' => ['more' => false]], []] as $expected) {
    $responseBody = json_encode($expected);
    if ($client->getVehicles($token) !== $expected) {
        throw new RuntimeException('Connected vehicle response changed');
    }
    checkRequest($url);
}

$responseCode = 403;
$responseBody = '{"error":"Connection denied"}';

try {
    $client->getVehicles($token);
    throw new RuntimeException('API error was suppressed');
} catch (ApiError $error) {
    if ($error->getCode() !== 403 || $error->getMessage() !== 'Connection denied' || $error->getSource() !== $responseBody) {
        throw new RuntimeException('API error details changed', 0, $error);
    }
}
checkRequest($url);

foreach ([null, false, 123, [], '', " \t\n"] as $invalid) {
    try {
        $client->getVehicles($invalid);
        throw new RuntimeException('Invalid connection token was accepted');
    } catch (BadParam $error) {
        if ($requests !== []) {
            throw new RuntimeException('Invalid token reached the transport');
        }
    }
}

$previousKey = getenv('ROUTE4ME_API_KEY');
$previousToken = getenv('ROUTE4ME_CONNECTION_TOKEN');
putenv('ROUTE4ME_API_KEY=offline-example-key');
putenv('ROUTE4ME_CONNECTION_TOKEN=' . $token);
$responseCode = 200;
$responseBody = json_encode($vehicles);
ob_start();

try {
    (static function () {
        require __DIR__ . '/../examples/TelematicsGateway/GetConnectedVehicles.php';
    })();
    if (ob_get_contents() !== 'Connected vehicles received.' . PHP_EOL) {
        throw new RuntimeException('The example should print only a confirmation');
    }
    checkRequest($url, 'offline-example-key');
} finally {
    ob_end_clean();
    putenv($previousKey === false ? 'ROUTE4ME_API_KEY' : 'ROUTE4ME_API_KEY=' . $previousKey);
    putenv($previousToken === false ? 'ROUTE4ME_CONNECTION_TOKEN' : 'ROUTE4ME_CONNECTION_TOKEN=' . $previousToken);
}

Route4Me::makeRequst(['url' => '/subsequent', 'HTTPHEADER' => 'Accept: application/json']);
checkRequest('https://configured.invalid/subsequent');
