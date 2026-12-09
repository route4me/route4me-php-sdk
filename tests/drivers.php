<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Exception\ApiError;
use Route4Me\Members\Member;
use RuntimeException;

spl_autoload_register(static function ($class) {
    $path = __DIR__ . '/../src/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});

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

// No network connection is opened by this fixture.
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

function checkDriversRequest()
{
    $options = end($GLOBALS['requests']);
    if (count($GLOBALS['requests']) !== 1
        || $options[CURLOPT_URL] !== 'https://api.route4me.com/api/drivers/view_drivers.php'
        || !in_array('Authorization: Bearer offline-key', $options[CURLOPT_HTTPHEADER], true)
        || isset($options[CURLOPT_POST]) || isset($options[CURLOPT_CUSTOMREQUEST]) || isset($options[CURLOPT_POSTFIELDS])
        || Route4Me::getBaseUrl() !== 'https://configured.invalid' || Route4Me::getApiKey() !== 'offline-key') {
        throw new RuntimeException('Unexpected driver GET request or changed shared configuration');
    }
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);
Route4Me::setApiKey('offline-key');
Route4Me::setBaseUrl('https://configured.invalid');
$responseCode = 200;

foreach ([[], [['member_id' => 42]], ['results' => [['member_id' => 42]], 'count' => 0, 'complete' => false]] as $fixture) {
    $requests = [];
    $responseBody = json_encode($fixture);
    if (Member::getDrivers() !== $fixture) {
        throw new RuntimeException('Driver response changed');
    }
    checkDriversRequest();
}

$requests = [];
$responseCode = 403;
$responseBody = '{"error":"Fixture driver request rejected"}';
$caught = null;

try {
    Member::getDrivers();
} catch (ApiError $error) {
    $caught = $error;
}
if ($caught === null || $caught->getCode() !== 403 || $caught->getSource() !== $responseBody
    || $caught->getMessage() !== 'Fixture driver request rejected') {
    throw new RuntimeException('Driver API error changed');
}
checkDriversRequest();

// The new reader does not replace or redirect the existing V4 user reader.
$requests = [];
$responseCode = 200;
$responseBody = '[]';
Route4Me::setBaseUrl('https://api.route4me.com');
Member::getUsers();
if (count($requests) !== 1 || $requests[0][CURLOPT_URL] !== 'https://api.route4me.com/api.v4/user.php'
    || !in_array('Authorization: Bearer offline-key', $requests[0][CURLOPT_HTTPHEADER], true)) {
    throw new RuntimeException('Existing user reader changed');
}
restore_error_handler();
