<?php

namespace Route4Me\Benchmarks\NativeBulk;

use Route4Me\Route4Me;
use Route4Me\V5\AddressBook\AddressBook;
use RuntimeException;

require_once __DIR__ . '/native-bulk-fixture.php';
require_once __DIR__ . '/native-bulk-offline.php';

function cpuMicroseconds() : int
{
    $usage = getrusage();

    return 1000000 * ($usage['ru_utime.tv_sec'] + $usage['ru_stime.tv_sec'])
        + $usage['ru_utime.tv_usec'] + $usage['ru_stime.tv_usec'];
}

$mode = $argv[1] ?? '';
$count = filter_var($argv[2] ?? null, FILTER_VALIDATE_INT);
$chunkSize = filter_var($argv[3] ?? null, FILTER_VALIDATE_INT);
if (!in_array($mode, ['loop', 'native', 'scalar', 'chunked'], true)
    || !in_array($count, SIZES, true) || !in_array($chunkSize, SIZES, true)
    || ($mode !== 'chunked' && $chunkSize !== 1)
) {
    fwrite(STDERR, 'Usage: php benchmarks/native-bulk.php loop|native|scalar|chunked ROWS CHUNK_SIZE [SDK_AUTOLOADER]' . PHP_EOL);
    fwrite(STDERR, 'ROWS and CHUNK_SIZE: 1, 10, 100, 1000, 10000; use CHUNK_SIZE=1 except for chunked.' . PHP_EOL);
    exit(2);
}

require $argv[4] ?? __DIR__ . '/../vendor/autoload.php';
$input = fixture($count);
$inputDigest = fingerprint($input);
$mask = fieldMask();
$book = new AddressBook();
Route4Me::setApiKey('offline-placeholder');
$isTransport = in_array($mode, ['scalar', 'chunked'], true);

// Class loading, fixture preparation and one warm call are outside the sample.
$warm = array_slice($input, 0, 1, true);
selectFields($warm, $mask, 'loop');
selectFields($warm, $mask, 'native');
createAddresses($book, $warm, 'scalar', 1);
createAddresses($book, $warm, 'chunked', 1);
Transport::reset();
unset($warm);

$firstResultNs = null;
$onFirstResult = static function () use (&$firstResultNs) {
    $firstResultNs = hrtime(true);
};
$startGc = gc_status();
$startCpu = cpuMicroseconds();
$startMemory = memory_get_usage();
if (function_exists('memory_reset_peak_usage')) {
    memory_reset_peak_usage();
}
$start = hrtime(true);
$output = $isTransport
    ? createAddresses($book, $input, $mode, $chunkSize, $onFirstResult)
    : selectFields($input, $mask, $mode);
$elapsed = hrtime(true) - $start;
$endMemory = memory_get_usage();
$peakMemory = memory_get_peak_usage();
$endCpu = cpuMicroseconds();
$endGc = gc_status();

// Digests and equivalence checks are deliberately outside the timed stage.
$outputDigest = fingerprint($output);
$expected = selectFields($input, $mask, 'loop');
if ($isTransport) {
    $expectedWire = json_decode(json_encode(array_values($expected), JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
    if (Transport::records() !== $expectedWire) {
        throw new RuntimeException('Request sequence differs from the field-selection fixture');
    }
    $wireDigest = fingerprint($expectedWire);
} else {
    if ($output !== $expected) {
        throw new RuntimeException('Field-selection outputs differ');
    }
    $wireDigest = null;
}
if (fingerprint($input) !== $inputDigest) {
    throw new RuntimeException('Workload changed its input');
}
$requestCount = count(Transport::$requests);
$payloadBytes = Transport::$payloadBytes;
$gcRuns = $endGc['runs'] - $startGc['runs'];
$gcCollected = $endGc['collected'] - $startGc['collected'];
unset($output, $expected, $expectedWire, $endGc);
Transport::reset();
$afterRelease = memory_get_usage();

echo json_encode([
    'fixture_version' => 1,
    'workload' => $isTransport ? 'sdk-address-book-offline' : 'array-field-selection',
    'mode' => $mode,
    'records' => $count,
    'chunk_size' => $mode === 'chunked' ? $chunkSize : null,
    'input_sha256' => $inputDigest,
    'output_sha256' => $outputDigest,
    'wire_records_sha256' => $wireDigest,
    'php_version' => PHP_VERSION,
    'php_int_size' => PHP_INT_SIZE,
    'memory_limit' => ini_get('memory_limit'),
    'opcache_cli' => ini_get('opcache.enable_cli'),
    'jit' => ini_get('opcache.jit'),
    'serialize_precision' => ini_get('serialize_precision'),
    'elapsed_ns' => $elapsed,
    'cpu_us' => $endCpu - $startCpu,
    'records_per_second' => $elapsed > 0 ? $count * 1000000000 / $elapsed : null,
    'cpu_us_per_record' => ($endCpu - $startCpu) / $count,
    'first_result_ns' => $firstResultNs === null ? null : $firstResultNs - $start,
    'request_count' => $requestCount,
    'request_body_bytes' => $payloadBytes,
    'memory_before_bytes' => $startMemory,
    'memory_after_bytes' => $endMemory,
    'memory_after_release_bytes' => $afterRelease,
    'peak_bytes' => $peakMemory,
    'peak_scope' => function_exists('memory_reset_peak_usage') ? 'measured_stage' : 'whole_process',
    'gc_runs' => $gcRuns,
    'gc_collected' => $gcCollected,
], JSON_THROW_ON_ERROR) . PHP_EOL;
