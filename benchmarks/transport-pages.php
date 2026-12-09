<?php

namespace Route4Me;

use ErrorException;
use RuntimeException;

require __DIR__ . '/transport-pages-fixture.php';

$mode = $argv[1] ?? '';
$lifetime = $argv[2] ?? '';
$recordsPerPage = filter_var($argv[3] ?? null, FILTER_VALIDATE_INT);
$pages = filter_var($argv[4] ?? null, FILTER_VALIDATE_INT);
$scenario = $argv[5] ?? '';
if (!in_array($mode, ['verify', 'count-work', 'sample'], true) || !in_array($lifetime, ['fresh', 'reused'], true)
    || !in_array($recordsPerPage, [10, 100, 1000], true) || !in_array($pages, [1, 10, 100], true)
    || !in_array($scenario, ['complete', 'cancel'], true)) {
    fwrite(STDERR, 'Choose verify/count-work/sample, fresh/reused, 10/100/1000 records, 1/10/100 pages, complete/cancel and optional SDK autoloader.' . PHP_EOL);
    exit(2);
}
$autoload = $argv[6] ?? __DIR__ . '/../vendor/autoload.php';
require $autoload;
set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);

// The terminal empty body belongs to this synthetic protocol, not a provider API.
$pageResponses = pageFixture($recordsPerPage, $pages);
$urls = array_keys($pageResponses);
$readPages = $scenario === 'complete' ? $pages : max(1, intdiv($pages + 1, 2));
$expectedRequests = $readPages + ($scenario === 'complete' ? 1 : 0);
$expectedHash = hash_init('sha256');
$expectedBodyBytes = 0;
$expectedWireBytes = 0;
foreach (array_slice($urls, 0, $expectedRequests) as $url) {
    $body = $pageResponses[$url]['body'];
    hash_update($expectedHash, strlen($body) . ':' . $body);
    $expectedBodyBytes += strlen($body);
    $expectedWireBytes += strlen($pageResponses[$url]['wire']);
}
$expectedDigest = hash_final($expectedHash);
unset($body);

// Warm the same SDK path with a separate fake client, before counters or timers.
$pageCountWork = false;
$warm = new CurlHttpClient();
$warm->setUserAgent('offline-page-fixture');
$warm->fetchUrl($urls[0]);
$warm->close();
unset($warm);
$pageCountWork = $mode !== 'sample';
$pageStats = ['handles_created' => 0, 'handles_live' => 0, 'handles_peak' => 0, 'handles_released' => 0,
    'requests' => [], 'response_body_bytes' => 0, 'response_wire_bytes' => 0];
$outputHash = hash_init('sha256');
$client = null;
$completedPages = 0;
$completedRequests = 0;
$firstPageNs = null;
$callNs = 0;
$callCpuUs = 0;
if ($mode === 'sample') {
    if (function_exists('memory_reset_peak_usage')) {
        memory_reset_peak_usage();
    }
    $beforeBytes = memory_get_usage();
}

try {
    foreach ($urls as $url) {
        if ($scenario === 'cancel' && $completedPages === $readPages) {
            break;
        }
        if ($mode === 'sample') {
            $cpu = pageCpuMicroseconds();
            $start = hrtime(true);
        }
        if ($client === null) {
            $client = new CurlHttpClient();
            $client->setUserAgent('offline-page-fixture');
        }
        $body = $client->fetchUrl($url);
        if ($lifetime === 'fresh') {
            $client->close();
            $client = null;
        }
        if ($mode === 'sample') {
            $elapsed = hrtime(true) - $start;
            $callCpuUs += pageCpuMicroseconds() - $cpu;
            $callNs += $elapsed;
            if ($firstPageNs === null) {
                $firstPageNs = $elapsed;
            }
        }
        // Consume and discard one returned page; hashes and checks are not timed.
        if (!is_string($body) || $body !== $pageResponses[$url]['body']) {
            throw new RuntimeException('Page bytes or return type changed');
        }
        hash_update($outputHash, strlen($body) . ':' . $body);
        ++$completedRequests;
        if ($body === '') {
            unset($body);
            break;
        }
        ++$completedPages;
        unset($body);
    }
} finally {
    if ($client !== null) {
        $client->close();
        $client = null;
    }
}
if ($mode === 'sample') {
    $afterBytes = memory_get_usage();
    $peakBytes = memory_get_peak_usage();
}
$outputDigest = hash_final($outputHash);
if ($outputDigest !== $expectedDigest || $completedPages !== $readPages || $completedRequests !== $expectedRequests) {
    throw new RuntimeException('Page order, terminal condition or cancellation changed');
}
if ($pageCountWork) {
    $expectedHandles = $lifetime === 'fresh' ? $expectedRequests : 1;
    if (array_column($pageStats['requests'], 'url') !== array_slice($urls, 0, $expectedRequests)
        || count(array_unique(array_column($pageStats['requests'], 'handle'))) !== $expectedHandles
        || $pageStats['handles_created'] !== $expectedHandles || $pageStats['handles_released'] !== $expectedHandles
        || $pageStats['handles_live'] !== 0 || $pageStats['handles_peak'] !== 1
        || $pageStats['response_body_bytes'] !== $expectedBodyBytes || $pageStats['response_wire_bytes'] !== $expectedWireBytes) {
        throw new RuntimeException('Offline request, byte or fake-handle accounting changed');
    }
}
$record = [
    'fixture_version' => 1, 'lifetime' => $lifetime, 'scenario' => $scenario,
    'records_per_page' => $recordsPerPage, 'available_pages' => $pages, 'consumed_pages' => $completedPages,
    'requests' => $completedRequests, 'body_bytes' => $expectedBodyBytes, 'fixture_wire_bytes' => $expectedWireBytes,
    'input_sha256' => $expectedDigest, 'output_sha256' => $outputDigest, 'php_version' => PHP_VERSION,
];
if ($pageCountWork) {
    $record += ['fake_handles_created' => $pageStats['handles_created'], 'fake_handles_released' => $pageStats['handles_released'],
        'fake_handles_peak' => $pageStats['handles_peak'], 'fake_handles_remaining' => $pageStats['handles_live']];
} else {
    $record += ['sdk_calls_elapsed_ns' => $callNs, 'sdk_calls_cpu_us' => $callCpuUs, 'first_page_call_ns' => $firstPageNs,
        'before_bytes' => $beforeBytes, 'after_bytes' => $afterBytes, 'peak_bytes' => $peakBytes,
        'peak_scope' => function_exists('memory_reset_peak_usage') ? 'driver_and_calls' : 'whole_process'];
}
restore_error_handler();
echo json_encode($record, JSON_THROW_ON_ERROR) . PHP_EOL;
