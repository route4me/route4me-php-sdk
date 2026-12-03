<?php

use Composer\Autoload\ClassLoader;
use Route4Me\Route4Me;
use Route4Me\V5\TeamManagement\TeamManagement;

$mode = $argv[1] ?? '';
$autoloadMode = $argv[2] ?? '';
$repeat = filter_var($argv[3] ?? null, FILTER_VALIDATE_INT);
if (!in_array($mode, ['verify', 'sample'], true) || !in_array($autoloadMode, ['default', 'optimized', 'authoritative'], true)
    || !in_array($repeat, [1, 100, 1000], true)
) {
    fwrite(STDERR, 'Choose verify or sample, a Composer mode, and 1, 100 or 1000 warm iterations.' . PHP_EOL);
    exit(2);
}
$autoload = $argv[4] ?? __DIR__ . '/../vendor/autoload.php';
$fields = ['member_id', 'query', 'drivers_only', 'limit', 'offset'];
$input = ['member_id' => '007', 'query' => 'north', 'drivers_only' => false, 'limit' => 0, 'offset' => null, 'extra' => 1];
$expected = ['member_id' => '007', 'query' => 'north', 'drivers_only' => false, 'limit' => 0];
if (class_exists(TeamManagement::class, false) || class_exists(Route4Me::class, false)) {
    throw new RuntimeException('Use a fresh PHP process with no preloaded SDK classes');
}

$beforeFiles = count(get_included_files());
if ($mode === 'sample') {
    if (function_exists('memory_reset_peak_usage')) {
        memory_reset_peak_usage();
    }
    $beforeMemory = memory_get_usage();
    $start = hrtime(true);
}
$loader = require $autoload;
if ($mode === 'sample') {
    $afterAutoload = hrtime(true);
}
$firstClient = new TeamManagement();
if ($mode === 'sample') {
    $afterClient = hrtime(true);
}
$firstRequest = Route4Me::generateRequestParameters($fields, $input);
if ($mode === 'sample') {
    $afterRequest = hrtime(true);
}
for ($i = 0; $i < $repeat; ++$i) {
    $client = new TeamManagement();
    $request = Route4Me::generateRequestParameters($fields, $input);
}
if ($mode === 'sample') {
    $end = hrtime(true);
    $afterMemory = memory_get_usage();
    $peak = memory_get_peak_usage();
}
$newFiles = count(get_included_files()) - $beforeFiles;

if (!$loader instanceof ClassLoader || $firstRequest !== $expected || $request !== $expected || $firstClient === $client) {
    throw new RuntimeException('Unexpected Composer loader, client or prepared fields');
}
$classMap = $loader->getClassMap();
$mapped = isset($classMap[TeamManagement::class]);
if ($mapped !== ($autoloadMode !== 'default') || $loader->isClassMapAuthoritative() !== ($autoloadMode === 'authoritative')) {
    throw new RuntimeException('Generated Composer autoloader differs from the requested mode');
}
$record = [
    'fixture_version' => 1,
    'php_version' => PHP_VERSION,
    'autoload_mode' => $autoloadMode,
    'opcache_cli' => ini_get('opcache.enable_cli'),
    'jit' => ini_get('opcache.jit'),
    'warm_iterations' => $repeat,
    'included_files' => $newFiles,
    'classmap_entries' => count($classMap),
    'request_sha256' => hash('sha256', json_encode($request, JSON_THROW_ON_ERROR)),
];
if ($mode === 'sample') {
    $record += [
        'autoload_ns' => $afterAutoload - $start,
        'first_client_ns' => $afterClient - $afterAutoload,
        'first_request_preparation_ns' => $afterRequest - $afterClient,
        'warm_construction_and_preparation_ns' => $end - $afterRequest,
        'before_bytes' => $beforeMemory,
        'after_bytes' => $afterMemory,
        'peak_bytes' => $peak,
        'peak_scope' => function_exists('memory_reset_peak_usage') ? 'workload' : 'whole_process',
    ];
}
echo json_encode($record, JSON_THROW_ON_ERROR) . PHP_EOL;
