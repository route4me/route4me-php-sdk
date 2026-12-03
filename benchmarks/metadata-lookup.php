<?php

use Route4Me\Route4Me;
use function Route4MeBenchmark\metadataDigest;
use function Route4MeBenchmark\metadataExclusions;
use function Route4MeBenchmark\metadataFixture;
use function Route4MeBenchmark\metadataIndexedLookups;
use function Route4MeBenchmark\metadataLookups;

function metadataCpuMicroseconds() : int
{
    $usage = getrusage();

    return 1000000 * ($usage['ru_utime.tv_sec'] + $usage['ru_stime.tv_sec'])
        + $usage['ru_utime.tv_usec'] + $usage['ru_stime.tv_usec'];
}

$mode = $argv[1] ?? '';
$count = filter_var($argv[2] ?? null, FILTER_VALIDATE_INT);
$pattern = $argv[3] ?? '';
$layout = $argv[4] ?? '';
if (!in_array($mode, ['sample', 'sample-index', 'count-work'], true) || !in_array($count, [1, 10, 100, 1000, 10000], true)
    || !in_array($pattern, ['single', 'repeated'], true) || !in_array($layout, ['dense', 'sparse', 'mixed'], true)
    || count($argv) < 5 || count($argv) > 6) {
    fwrite(STDERR, 'Use sample|sample-index|count-work 1|10|100|1000|10000 single|repeated dense|sparse|mixed [SDK_AUTOLOADER].' . PHP_EOL);
    exit(2);
}
$autoload = $argv[5] ?? __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/metadata-offline.php';
if ($mode === 'count-work') {
    $metadata_work_counts = ['property_exists_calls' => 0, 'array_search_calls' => 0];
    require __DIR__ . '/metadata-counters.php';
}
require $autoload;
require __DIR__ . '/metadata-fixture.php';

$rows = metadataFixture($count, $layout);
$exclusions = metadataExclusions($layout, $pattern);
$inputDigest = metadataDigest($rows);
$exclusionsDigest = metadataDigest($exclusions);
// Autoload and one warm-up lookup are outside both timing and work counts.
Route4Me::getObjectProperties(reset($rows), $exclusions[0]);
$metrics = [];
if ($mode === 'count-work') {
    $metadata_work_counts = ['property_exists_calls' => 0, 'array_search_calls' => 0];
    $output = metadataLookups($rows, $exclusions);
    $metrics = $metadata_work_counts;
} else {
    $startGc = gc_status();
    $startCpu = metadataCpuMicroseconds();
    $startMemory = memory_get_usage();
    if (function_exists('memory_reset_peak_usage')) {
        memory_reset_peak_usage();
    }
    $start = hrtime(true);
    $output = $mode === 'sample-index' ? metadataIndexedLookups($rows, $exclusions) : metadataLookups($rows, $exclusions);
    $elapsed = hrtime(true) - $start;
    $endMemory = memory_get_usage();
    $peakMemory = memory_get_peak_usage();
    $endCpu = metadataCpuMicroseconds();
    $endGc = gc_status();
    $metrics = [
        'elapsed_ns' => $elapsed,
        'cpu_us' => $endCpu - $startCpu,
        'memory_before_bytes' => $startMemory,
        'memory_after_bytes' => $endMemory,
        'peak_bytes' => $peakMemory,
        'peak_scope' => function_exists('memory_reset_peak_usage') ? 'measured_stage' : 'whole_process',
        'gc_runs' => $endGc['runs'] - $startGc['runs'],
        'gc_collected' => $endGc['collected'] - $startGc['collected'],
    ];
}
$outputDigest = metadataDigest($output);
if (metadataDigest($rows) !== $inputDigest || metadataDigest($exclusions) !== $exclusionsDigest) {
    throw new RuntimeException('Metadata lookup changed caller-owned input');
}
unset($output);
if ($mode !== 'count-work') {
    $metrics['memory_after_release_bytes'] = memory_get_usage();
}
if ($mode !== 'sample-index') {
    $metrics['sdk_calls'] = $count * count($exclusions);
}
echo json_encode([
    'fixture_version' => 1,
    'workload' => 'metadata-lookup',
    'mode' => $mode,
    'records' => $count,
    'pattern' => $pattern,
    'layout' => $layout,
    'field_selections' => $count * count($exclusions),
    'input_sha256' => $inputDigest,
    'exclusions_sha256' => $exclusionsDigest,
    'output_sha256' => $outputDigest,
    'php_version' => PHP_VERSION,
    'php_int_size' => PHP_INT_SIZE,
    'memory_limit' => ini_get('memory_limit'),
    'opcache_cli' => ini_get('opcache.enable_cli'),
    'jit' => ini_get('opcache.jit'),
    'serialize_precision' => ini_get('serialize_precision'),
] + $metrics, JSON_THROW_ON_ERROR) . PHP_EOL;
