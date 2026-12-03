<?php

use Route4Me\Address;
use Route4Me\Route4Me;

function addressFixture(int $count) : array
{
    $rows = [];
    for ($i = 0; $i < $count; ++$i) {
        $bucket = ($i * 37 + 17) % 97;
        $row = [
            'route_destination_id' => $bucket + 1,
            'alias' => 'Stop ' . $bucket,
            'lat' => ($bucket - 48) / 100,
            'lng' => (48 - $bucket) / 100,
            'is_depot' => $i % 25 === 0,
            'priority' => $i % 5,
            'custom_fields' => $i % 17 === 0 ? ['group' => $bucket, 'labels' => ['north', 'west']] : [],
            'tags' => $i % 9 === 0 ? ['fragile'] : [],
            'fixture_only' => 'ignored',
        ];
        if ($i % 7 === 0) {
            unset($row['alias']);
        }
        if ($i % 11 === 0) {
            $row['priority'] = null;
        }
        $rows[] = $row;
    }

    return $rows;
}

function digestRows(array $rows) : string
{
    $hash = hash_init('sha256');
    foreach ($rows as $row) {
        $fields = $row instanceof Address ? $row->toArray() : $row;
        hash_update($hash, json_encode($fields, JSON_THROW_ON_ERROR) . "\n");
    }

    return hash_final($hash);
}

function processCpuMicroseconds() : int
{
    $usage = getrusage();

    return 1000000 * ($usage['ru_utime.tv_sec'] + $usage['ru_stime.tv_sec'])
        + $usage['ru_utime.tv_usec'] + $usage['ru_stime.tv_usec'];
}

$stage = $argv[1] ?? '';
$count = filter_var($argv[2] ?? null, FILTER_VALIDATE_INT);
if (!in_array($stage, ['hydrate', 'prepare-request'], true) || !in_array($count, [1, 10, 100, 1000, 10000], true)) {
    fwrite(STDERR, 'Choose hydrate or prepare-request and a batch size of 1, 10, 100, 1000 or 10000. An SDK Composer autoloader path is optional.' . PHP_EOL);
    exit(2);
}

$autoload = $argv[3] ?? __DIR__ . '/../vendor/autoload.php';
require $autoload;

$input = addressFixture($count);
$inputDigest = digestRows($input);
$fields = ['route_destination_id', 'alias', 'lat', 'lng', 'is_depot', 'priority', 'custom_fields', 'tags'];
// Load classes before sampling. This workload measures warm SDK operations.
Address::fromArray($input[0]);
Route4Me::generateRequestParameters($fields, $input[0]);

$output = [];
$startGc = gc_status();
$startCpu = processCpuMicroseconds();
$startMemory = memory_get_usage();
if (function_exists('memory_reset_peak_usage')) {
    memory_reset_peak_usage();
}
$start = hrtime(true);
if ($stage === 'hydrate') {
    foreach ($input as $row) {
        $output[] = Address::fromArray($row);
    }
} else {
    foreach ($input as $row) {
        $output[] = Route4Me::generateRequestParameters($fields, $row);
    }
}
$elapsed = hrtime(true) - $start;
$endMemory = memory_get_usage();
$peakMemory = memory_get_peak_usage();
$endCpu = processCpuMicroseconds();
$endGc = gc_status();

$outputDigest = digestRows($output);
$gcRuns = $endGc['runs'] - $startGc['runs'];
$gcCollected = $endGc['collected'] - $startGc['collected'];
unset($endGc);
unset($row, $output);
$afterRelease = memory_get_usage();
if (digestRows($input) !== $inputDigest) {
    throw new RuntimeException('SDK operation modified the fixture input');
}

echo json_encode([
    'fixture_version' => 1,
    'stage' => $stage,
    'records' => $count,
    'input_sha256' => $inputDigest,
    'output_sha256' => $outputDigest,
    'php_version' => PHP_VERSION,
    'php_int_size' => PHP_INT_SIZE,
    'memory_limit' => ini_get('memory_limit'),
    'opcache_cli' => ini_get('opcache.enable_cli'),
    'jit' => ini_get('opcache.jit'),
    'serialize_precision' => ini_get('serialize_precision'),
    'elapsed_ns' => $elapsed,
    'cpu_us' => $endCpu - $startCpu,
    'memory_before_bytes' => $startMemory,
    'memory_after_bytes' => $endMemory,
    'memory_after_release_bytes' => $afterRelease,
    'peak_bytes' => $peakMemory,
    'peak_scope' => function_exists('memory_reset_peak_usage') ? 'measured_stage' : 'whole_process',
    'gc_runs' => $gcRuns,
    'gc_collected' => $gcCollected,
], JSON_THROW_ON_ERROR) . PHP_EOL;
