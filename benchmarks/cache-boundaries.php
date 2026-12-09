<?php

namespace Route4Me;

use Route4Me\V5\Routes\AddonRoutesApi\RouteParametersQuery;
use Route4Me\V5\Routes\RouteParameters;
use RuntimeException;

// Capture the SDK's prepared GET without passing the URL to the transport.
function curl_setopt_array($handle, $options)
{
    $GLOBALS['fixtureUrl'] = $options[CURLOPT_URL];
    $GLOBALS['fixtureHeaders'] = $options[CURLOPT_HTTPHEADER];

    return true;
}

function curl_exec($handle)
{
    return '{"ok":true}';
}

function curl_getinfo($handle, $option)
{
    if ($option !== CURLINFO_HTTP_CODE) {
        throw new RuntimeException('Unexpected cURL info option');
    }

    return 200;
}

function verifyCacheRequest(int $client, array $projection, array $expected) : void
{
    $host = 'https://client-' . $client . '.invalid';
    $marker = 'fixture-' . $client;
    // The legacy API key is process-wide. Set it explicitly for each serial call.
    Route4Me::setApiKey($marker);
    $GLOBALS['fixtureUrl'] = null;
    $response = Route4Me::makeRequst(['baseUrl' => $host, 'url' => '/fixture', 'query' => $projection]);
    $expectedUrl = $host . '/fixture' . ($expected ? '?' . http_build_query($expected) : '');
    if ($projection !== $expected || $GLOBALS['fixtureUrl'] !== $expectedUrl || $response !== ['ok' => true]
        || !in_array('Authorization: Bearer ' . $marker, $GLOBALS['fixtureHeaders'], true)
        || Route4Me::getBaseUrl() !== 'https://default.invalid') {
        throw new RuntimeException('Request fields, host or response changed between clients');
    }
}

$mode = $argv[1] ?? '';
$strategy = $argv[2] ?? '';
$workload = $argv[3] ?? '';
$count = filter_var($argv[4] ?? null, FILTER_VALIDATE_INT);
if (!in_array($mode, ['verify', 'sample'], true) || !in_array($strategy, ['uncached', 'bounded'], true)
    || !in_array($workload, ['cold', 'warm', 'churn'], true) || !in_array($count, [1, 100, 1000, 10000], true)) {
    fwrite(STDERR, 'Choose verify|sample, uncached|bounded, cold|warm|churn and 1|100|1000|10000 requests. An autoloader path is optional.' . PHP_EOL);
    exit(2);
}
require $argv[5] ?? __DIR__ . '/../vendor/autoload.php';

$classes = [RouteParametersQuery::class, RouteParameters::class];
foreach ($classes as $class) {
    class_exists($class);
}
class_exists(Route4Me::class);
$verify = $mode === 'verify';
$bounded = $strategy === 'bounded';
$slots = [[], []];
$hits = 0;
$peakEntries = 0;
if ($verify) {
    Route4Me::setBaseUrl('https://default.invalid');
} else {
    $memoryBefore = memory_get_usage();
    if (function_exists('memory_reset_peak_usage')) {
        memory_reset_peak_usage();
    }
    $start = hrtime(true);
}
for ($i = 0; $i < $count; ++$i) {
    $client = $i % 2;
    $class = $classes[$workload === 'churn' ? intdiv($i, 2) % 2 : $client];
    if ($bounded && $workload === 'cold') {
        $slots[$client] = [];
    }
    if (isset($slots[$client][$class])) {
        ++$hits;
        $fields = $slots[$client][$class];
    } else {
        $fields = $class::getAllProperties();
        if ($bounded) {
            $slots[$client] = [$class => $fields];
            $peakEntries = max($peakEntries, count($slots[0]) + count($slots[1]));
        }
    }
    $input = ['route_id' => 'route-' . $i, 'limit' => 0, 'route_name' => 'name-' . $i];
    $projection = Route4Me::generateRequestParameters($fields, $input);
    if ($verify) {
        $expected = $class === RouteParametersQuery::class
            ? ['route_id' => 'route-' . $i, 'limit' => 0]
            : ['route_name' => 'name-' . $i];
        verifyCacheRequest($client, $projection, $expected);
    }
}
$metrics = [];
if (!$verify) {
    $elapsed = hrtime(true) - $start;
    $memoryAfter = memory_get_usage();
    $peakMemory = memory_get_peak_usage();
    unset($slots, $fields, $input, $projection);
    $metrics = [
        'elapsed_ns' => $elapsed,
        'memory_before_bytes' => $memoryBefore,
        'memory_after_bytes' => $memoryAfter,
        'memory_after_release_bytes' => memory_get_usage(),
        'peak_bytes' => $peakMemory,
        'peak_scope' => function_exists('memory_reset_peak_usage') ? 'workload' : 'process',
    ];
}
$expectedHits = $bounded && $workload === 'warm' ? max(0, $count - 2) : 0;
if ($hits !== $expectedHits || $peakEntries !== ($bounded ? min($count, 2) : 0)) {
    throw new RuntimeException('Unexpected cache hits or entry bound');
}
echo json_encode([
    'mode' => $mode,
    'strategy' => $strategy,
    'workload' => $workload,
    'requests' => $count,
    'hits' => $hits,
    'misses' => $count - $hits,
    'peak_entries' => $peakEntries,
    'php' => PHP_VERSION,
] + $metrics, JSON_THROW_ON_ERROR) . PHP_EOL;
