<?php

namespace Route4Me;

use ErrorException;
use RuntimeException;

require_once __DIR__ . '/../../vendor/autoload.php';

// Loaded only by the hosted example regression. No real cURL handle is opened.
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
    $GLOBALS['exampleRequests'][] = $handle->options;

    return (string)getenv('R4M_EXAMPLE_FIXTURE_BODY');
}

function curl_getinfo($handle, $option)
{
    if ($option !== CURLINFO_HTTP_CODE) {
        throw new RuntimeException('Unexpected cURL info option');
    }

    return (int)getenv('R4M_EXAMPLE_FIXTURE_STATUS');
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

$GLOBALS['exampleRequests'] = [];
Route4Me::setApiKey('unrelated-fixture-key');
Route4Me::setBaseUrl('https://unrelated.invalid');
register_shutdown_function(static function () {
    $record = getenv('R4M_EXAMPLE_FIXTURE_RECORD');
    if ($record === false) {
        return;
    }
    file_put_contents($record, json_encode([
        'requests' => $GLOBALS['exampleRequests'],
        'api_key' => Route4Me::getApiKey(),
        'base_url' => Route4Me::getBaseUrl(),
    ]));
});
