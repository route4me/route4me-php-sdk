<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\V5\Vehicles\Jobs;
use RuntimeException;
use stdClass;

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

function checkVehicleJobRequest($operation, $jobId)
{
    if (count($GLOBALS['requests']) !== 1) {
        throw new RuntimeException('Expected one vehicle job request');
    }
    $request = $GLOBALS['requests'][0];
    $url = 'https://wh.route4me.com/modules/api/v5.0/vehicles/job-tracker/' . $operation . '/' . rawurlencode($jobId);
    if ($request[CURLOPT_URL] !== $url
        || !in_array('Authorization: Bearer offline-key&+', $request[CURLOPT_HTTPHEADER], true)
        || isset($request[CURLOPT_POST]) || isset($request[CURLOPT_CUSTOMREQUEST]) || isset($request[CURLOPT_POSTFIELDS])
        || !in_array('Accept: application/json', $request[CURLOPT_HTTPHEADER], true)
        || $request[CURLOPT_SSL_VERIFYHOST] !== 2 || $request[CURLOPT_SSL_VERIFYPEER] !== true) {
        throw new RuntimeException('Incorrect vehicle job method, path, query or body');
    }
    if (Route4Me::getBaseUrl() !== 'https://configured.invalid' || Route4Me::getApiKey() !== 'offline-key&+') {
        throw new RuntimeException('Vehicle job reader changed caller configuration');
    }
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);

Route4Me::setBaseUrl('https://configured.invalid');
Route4Me::setApiKey('offline-key&+');
$jobs = new Jobs();
$jobId = 'offline job+with?reserved=&#+';
$methods = ['result' => 'getVehicleJobResult', 'status' => 'getVehicleJobStatus'];
foreach ($methods as $operation => $method) {
    foreach ([
        ['status' => false, 'status_code' => 0, 'is_success_status_code' => false],
        ['status' => true, 'data' => []],
        ['status' => 'processing'],
        ['status' => true, 'result' => ['vehicles' => [41, 42]], 'errors' => []],
        [],
        null,
    ] as $response) {
        $responseCode = ($response['status'] ?? null) === 'processing' ? 202 : 200;
        $responseBody = json_encode($response);
        $requests = [];
        if ($response !== $jobs->{$method}($jobId)) {
            throw new RuntimeException('Vehicle job response envelope changed');
        }
        checkVehicleJobRequest($operation, $jobId);
    }
    $responseCode = 200;
    $responseBody = '{"status":false,"errors":["Job failed"]}';
    $requests = [];

    try {
        $jobs->{$method}($jobId);
        throw new RuntimeException('Job errors were suppressed');
    } catch (ApiError $error) {
        if ($error->getMessage() !== 'Job failed' || $error->getCode() !== 200) {
            throw new RuntimeException('Job errors changed', 0, $error);
        }
    }
    checkVehicleJobRequest($operation, $jobId);

    $responseCode = 403;
    $responseBody = '{"error":"Offline denied"}';
    $requests = [];

    try {
        $jobs->{$method}($jobId);
        throw new RuntimeException('Vehicle job API error was suppressed');
    } catch (ApiError $error) {
        if ($error->getCode() !== 403 || $error->getMessage() !== 'Offline denied' || $error->getSource() !== $responseBody) {
            throw new RuntimeException('Vehicle job API error details changed', 0, $error);
        }
    }
    checkVehicleJobRequest($operation, $jobId);
    foreach ([null, '', ' ', '.', '..', 'job/other', false, 7, [], new stdClass()] as $invalidId) {
        $requests = [];

        try {
            $jobs->{$method}($invalidId);
            throw new RuntimeException('Invalid vehicle job ID was accepted');
        } catch (BadParam $error) {
            if ($requests !== []) {
                throw new RuntimeException('Invalid job ID reached the transport');
            }
        }
    }
}

$previousKey = getenv('ROUTE4ME_API_KEY');
putenv('ROUTE4ME_API_KEY=offline-key&+');

try {
    foreach (array_keys($methods) as $operation) {
        $responseCode = 200;
        $responseBody = '{"status":false}';
        $requests = [];
        ob_start();

        try {
            (static function ($operation, $jobId) {
                $argv = ['VehicleJobs.php', $operation, $jobId];
                require __DIR__ . '/../examples/Vehicles_V5/VehicleJobs.php';
            })($operation, $jobId);
            $output = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        if ($output !== 'Vehicle job response received.' . PHP_EOL) {
            throw new RuntimeException('Vehicle job example emitted unexpected output');
        }
        checkVehicleJobRequest($operation, $jobId);
    }
} finally {
    putenv($previousKey === false ? 'ROUTE4ME_API_KEY' : 'ROUTE4ME_API_KEY=' . $previousKey);
}
$requests = [];
Route4Me::makeRequst(['url' => '/subsequent', 'method' => 'GET']);
if ($requests[0][CURLOPT_URL] !== 'https://configured.invalid/subsequent'
    || !in_array('Authorization: Bearer offline-key&+', $requests[0][CURLOPT_HTTPHEADER], true)) {
    throw new RuntimeException('Vehicle job reader affected a subsequent request');
}
restore_error_handler();
