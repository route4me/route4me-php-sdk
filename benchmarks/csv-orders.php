<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Exception\ApiError;
use RuntimeException;

require __DIR__ . '/csv-orders-fixture.php';

$mode = $argv[1] ?? '';
$records = filter_var($argv[2] ?? null, FILTER_VALIDATE_INT);
if (!in_array($mode, ['verify', 'count-work', 'sample'], true)
    || !in_array($records, [10, 100, 1000, 10000], true)) {
    fwrite(STDERR, 'Choose verify/count-work/sample and 10/100/1000/10000 records, followed by an optional SDK src directory.' . PHP_EOL);
    exit(2);
}
$sdkSource = realpath($argv[3] ?? __DIR__ . '/../src');
if ($sdkSource === false || !is_file($sdkSource . '/Route4Me/Order.php')) {
    throw new RuntimeException('The SDK source directory must contain Route4Me/Order.php');
}
spl_autoload_register(static function ($class) use ($sdkSource) {
    if (strpos($class, 'Route4Me\\') !== 0) {
        return;
    }
    $path = $sdkSource . '/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});
set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);

$previousKey = Route4Me::getApiKey();
$previousHost = Route4Me::getBaseUrl();
Route4Me::setApiKey('offline-csv-key');
$fixture = csvOrderFixture($records);
$valid = count($fixture['bodies']);
$inputHash = hash('sha256', $fixture['csv']);
$requestHash = hash_init('sha256');
$requestBytes = 0;
foreach ($fixture['bodies'] as $body) {
    hash_update($requestHash, strlen($body) . ':' . $body);
    $requestBytes += strlen($body);
}
unset($body);
$requestDigest = hash_final($requestHash);

try {
    // Full-size, clock-free preflight warms the actual SDK path and proves the
    // wire contract before sampling. No measured request capture is retained.
    $checked = csvOrderRun($fixture, true);
    if ($checked['error'] !== null || $checked['result'] !== $fixture['results'] || $checked['output'] !== $fixture['output']) {
        throw new RuntimeException('CSV success/failure order or quoted field parsing changed');
    }
    csvOrderCheckRequests($fixture, $valid);
    unset($checked);
    $GLOBALS['csvOrderRequests'] = [];

    if ($mode === 'sample') {
        $sampled = csvOrderRun($fixture, false, true);
        if ($sampled['error'] !== null || $sampled['result'] !== $fixture['results'] || $sampled['output'] !== $fixture['output']
            || $GLOBALS['csvOrderNextResponse'] !== $valid) {
            throw new RuntimeException('Sampled import differs from the verified import');
        }
        $metrics = $sampled['metrics'];
        unset($sampled);
    } else {
        $metrics = ['fake_requests' => $valid, 'fake_handles_created' => $GLOBALS['csvOrderHandles']];
        // A rejected valid row must propagate the real ApiError immediately;
        // later valid and invalid rows must not be processed after that error.
        $failureFixture = csvOrderFixture(10);
        $failed = csvOrderRun($failureFixture, true, false, 3);
        $error = $failed['error'];
        if (!$error instanceof ApiError || $error->getCode() !== 422
            || $error->getMessage() !== 'Synthetic order rejection'
            || $error->getSource() !== '{"error":"Synthetic order rejection"}'
            || $failed['result'] !== null
            || $failed['output'] !== '1 --> 5, 261203<br>3 --> 5, 261203<br>5 --> 5, 261203<br>') {
            throw new RuntimeException('CSV API failure propagation or fail-fast order changed');
        }
        csvOrderCheckRequests($failureFixture, 3);
        unset($failureFixture, $failed, $error);
    }
    $record = [
        'fixture_version' => 1,
        'fixture_seed' => 'fixed-ten-row-cycle',
        'mode' => $mode,
        'records' => $records,
        'valid_records' => $valid,
        'invalid_records' => count($fixture['results']['fail']),
        'csv_bytes' => strlen($fixture['csv']),
        'request_body_bytes' => $requestBytes,
        'input_sha256' => $inputHash,
        'request_sha256' => $requestDigest,
        'result_sha256' => hash('sha256', json_encode($fixture['results'], JSON_THROW_ON_ERROR)),
        'progress_sha256' => hash('sha256', $fixture['output']),
        'driver_sha256' => hash_file('sha256', __FILE__),
        'fixture_sha256' => hash_file('sha256', __DIR__ . '/csv-orders-fixture.php'),
        'php_version' => PHP_VERSION,
        'php_int_size' => PHP_INT_SIZE,
        'sdk_source' => $sdkSource,
        'autoload_mode' => 'fixture-source-loader',
        'serialize_precision' => ini_get('serialize_precision'),
        'memory_limit' => ini_get('memory_limit'),
        'opcache_enable_cli' => ini_get('opcache.enable_cli'),
        'opcache_jit' => ini_get('opcache.jit'),
    ] + $metrics;
} finally {
    Route4Me::setApiKey($previousKey);
    Route4Me::setBaseUrl($previousHost);
    restore_error_handler();
}

echo json_encode($record, JSON_THROW_ON_ERROR) . PHP_EOL;
