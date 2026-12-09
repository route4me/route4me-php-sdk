<?php

namespace Route4Me;

use ErrorException;
use InvalidArgumentException;
use Route4Me\Depot\DepotApi;
use Route4Me\Exception\ApiError;
use RuntimeException;

spl_autoload_register(static function ($class) {
    if (strpos($class, 'Route4Me\\') === 0) {
        require_once __DIR__ . '/../src/' . str_replace('\\', '/', $class) . '.php';
    }
});

function curl_init()
{
    return (object)[];
}

function curl_setopt_array($handle, $options)
{
    $GLOBALS['jobOptions'] = $options;

    return true;
}

function curl_setopt($handle, $option, $value)
{
    $GLOBALS['jobOptions'][$option] = $value;

    return true;
}

function curl_exec($handle)
{
    ++$GLOBALS['jobCalls'];

    return $GLOBALS['jobResponse'];
}

function curl_getinfo($handle, $option)
{
    if ($option !== CURLINFO_HTTP_CODE) {
        throw new RuntimeException('Unexpected job info option');
    }

    return $GLOBALS['jobCode'];
}

function curl_error($handle)
{
    return 'Synthetic download failure';
}

function curl_close($handle)
{
}

function checkDepotJob($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function inspectDepotJob($method, $id)
{
    $options = $GLOBALS['jobOptions'];
    $path = $method === 'DELETE' ? '/jobs/' : '/job/download/';
    $query = $method === 'DELETE' ? '?api_key=synthetic%20%2B%2F%26%3F' : '';
    checkDepotJob($options[CURLOPT_URL] === 'https://apps.route4me.com/depots/api/v0.1' . $path . rawurlencode($id) . $query, 'Job path or credential scope changed');
    checkDepotJob(($options[CURLOPT_CUSTOMREQUEST] ?? 'GET') === $method
        && !isset($options[CURLOPT_POST]) && !isset($options[CURLOPT_POSTFIELDS]), 'Job method or body changed');
    checkDepotJob($options[CURLOPT_HTTPHEADER] === ['User-Agent: Route4Me php-sdk'], 'Job added account authentication headers');
    checkDepotJob(Route4Me::getBaseUrl() === 'https://caller.invalid' && Route4Me::getApiKey() === 'synthetic +/&?', 'Job changed shared configuration');
}

set_error_handler(static function ($severity, $message, $file, $line) {
    if (error_reporting() & $severity) {
        throw new ErrorException($message, 0, $severity, $file, $line);
    }

    return false;
}, E_WARNING | E_NOTICE | E_DEPRECATED);
Route4Me::setApiKey('synthetic +/&?');
Route4Me::setBaseUrl('https://caller.invalid');
$jobCalls = 0;
$jobOptions = [];
$jobCode = 204;
$jobResponse = '';
$id = 'job/a b?#';
checkDepotJob(DepotApi::deleteJob($id) === true && $jobCalls === 1, 'Documented no-content deletion changed');
inspectDepotJob('DELETE', $id);

$jobCode = 200;
$syntheticBytes = "PK\x03\x04\0synthetic\xff<?xml retained bytes\n";
foreach ([$syntheticBytes, '', '[]', '{"synthetic":0}'] as $jobResponse) {
    $jobCalls = 0;
    checkDepotJob(DepotApi::downloadJob($id) === $jobResponse && $jobCalls === 1, 'Downloaded bytes were decoded or changed');
    inspectDepotJob('GET', $id);
}
foreach (['deleteJob' => 'DELETE', 'downloadJob' => 'GET'] as $operation => $method) {
    $jobCode = 403;
    $jobResponse = '{"error":"synthetic rejection"}';
    $caught = null;

    try {
        DepotApi::$operation($id);
    } catch (ApiError $error) {
        $caught = $error;
    }
    checkDepotJob($caught !== null && $caught->getCode() === 403 && $caught->getMessage() === 'synthetic rejection'
        && $caught->getSource() === $jobResponse, 'Job API error changed');
    inspectDepotJob($method, $id);
    foreach (['', ' ', '.', '..'] as $invalid) {
        $before = $jobCalls;
        $caught = false;

        try {
            DepotApi::$operation($invalid);
        } catch (InvalidArgumentException $error) {
            $caught = true;
        }
        checkDepotJob($caught && $jobCalls === $before, 'Invalid job ID sent a request');
    }
}
foreach ([[0, false, 'Synthetic download failure'], [200, '{"errors":["synthetic API error"]}', 'synthetic API error']] as [$jobCode, $jobResponse, $message]) {
    $caught = null;

    try {
        DepotApi::downloadJob($id);
    } catch (ApiError $error) {
        $caught = $error;
    }
    checkDepotJob($caught !== null && $caught->getCode() === $jobCode && $caught->getMessage() === $message, 'Raw download swallowed an error');
}

// Ordinary requests still decode JSON; raw mode is explicitly opt-in.
$jobCode = 200;
$jobResponse = '{"channel":"synthetic"}';
checkDepotJob(DepotApi::getChannel() === ['channel' => 'synthetic'], 'Normal reader JSON behavior changed');

require_once __DIR__ . '/../examples/Depot/ManageDepotJob.php';
$outputFile = tempnam(sys_get_temp_dir(), 'r4m-job-output-');
$oldEnvironmentKey = getenv('ROUTE4ME_API_KEY');
putenv('ROUTE4ME_API_KEY');

try {
    $jobCalls = 0;
    checkDepotJob(\runDepotJobExample(['ManageDepotJob.php', 'download', $id, $outputFile]) === 1
        && $jobCalls === 0, 'Download overwrote an existing file or sent a request first');
    unlink($outputFile);
    $jobResponse = $syntheticBytes;
    ob_start();
    $status = \runDepotJobExample(['ManageDepotJob.php', 'download', $id, $outputFile]);
    $printed = ob_get_clean();
    checkDepotJob($status === 0 && file_get_contents($outputFile) === $syntheticBytes
        && $printed === 'Depot job download saved.' . PHP_EOL, 'CLI did not preserve download bytes safely');
    inspectDepotJob('GET', $id);
    unlink($outputFile);
    $jobCode = 403;
    $jobResponse = '{"error":"synthetic private details"}';
    checkDepotJob(\runDepotJobExample(['ManageDepotJob.php', 'download', $id, $outputFile]) === 1
        && !file_exists($outputFile), 'Failed download left a result file');
    putenv('ROUTE4ME_API_KEY=synthetic +/&?');
    $jobCode = 204;
    $jobResponse = '';
    ob_start();
    $status = \runDepotJobExample(['ManageDepotJob.php', 'delete', $id]);
    $printed = ob_get_clean();
    checkDepotJob($status === 0 && $printed === 'Depot job deletion response received.' . PHP_EOL, 'Explicit job deletion example failed');
    inspectDepotJob('DELETE', $id);
} finally {
    if (file_exists($outputFile)) {
        unlink($outputFile);
    }
    putenv($oldEnvironmentKey === false ? 'ROUTE4ME_API_KEY' : 'ROUTE4ME_API_KEY=' . $oldEnvironmentKey);
    restore_error_handler();
}

echo 'Depot job operation checks passed.' . PHP_EOL;
