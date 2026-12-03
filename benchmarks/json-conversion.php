<?php

namespace Route4Me;

use RuntimeException;

// Capture the SDK's request body and supply a synthetic response before any network I/O.
function curl_setopt_array($handle, $options)
{
    return true;
}

function curl_setopt($handle, $option, $value)
{
    if ($option === CURLOPT_POSTFIELDS) {
        $GLOBALS['sentBody'] = $value;
    }

    return true;
}

function curl_exec($handle)
{
    return $GLOBALS['reply'];
}

function curl_getinfo($handle, $option)
{
    return 200;
}

function jsonWorkload(int $targetBytes) : array
{
    $document = ['addresses' => [], 'padding' => ''];
    $bytes = strlen(json_encode($document, JSON_THROW_ON_ERROR));
    for ($index = 0; $bytes < $targetBytes; ++$index) {
        $row = [
            'id' => str_pad((string)$index, 9, '0', STR_PAD_LEFT),
            'alias' => $index % 5 === 0 ? null : 'Québec / 東京',
            'priority' => $index % 4,
            'visited' => $index % 3 === 0,
            'custom_fields' => ['external_id' => '18446744073709551615', 'labels' => ['A&B', 'west']],
            'empty_list' => [],
            'empty_object' => (object)[],
        ];
        $rowBytes = strlen(json_encode($row, JSON_THROW_ON_ERROR)) + ($index === 0 ? 0 : 1);
        if ($bytes + $rowBytes > $targetBytes) {
            break;
        }
        $document['addresses'][] = $row;
        $bytes += $rowBytes;
    }
    $document['padding'] = str_repeat('x', $targetBytes - $bytes);

    return $document;
}

function jsonCpuMicroseconds() : int
{
    $usage = getrusage();

    return 1000000 * ($usage['ru_utime.tv_sec'] + $usage['ru_stime.tv_sec'])
        + $usage['ru_utime.tv_usec'] + $usage['ru_stime.tv_usec'];
}

$mode = $argv[1] ?? '';
$stage = $argv[2] ?? '';
$size = filter_var($argv[3] ?? null, FILTER_VALIDATE_INT);
if (!in_array($mode, ['verify', 'sample'], true) || !in_array($stage, ['encode', 'decode'], true)
    || !in_array($size, [1000, 100000, 10000000], true)
) {
    fwrite(STDERR, 'Choose verify or sample, encode or decode, and 1000, 100000 or 10000000 bytes.' . PHP_EOL);
    exit(2);
}
$autoload = $argv[4] ?? __DIR__ . '/../vendor/autoload.php';
require $autoload;

$document = jsonWorkload($size);
$wire = json_encode($document, JSON_THROW_ON_ERROR);
if (strlen($wire) !== $size) {
    throw new RuntimeException('Unexpected fixture byte size');
}
$records = count($document['addresses']);
$wireHash = hash('sha256', $wire);
Route4Me::setApiKey('offline');
$options = ['baseUrl' => 'https://example.invalid', 'url' => '/offline'];
$reply = '{}';
Route4Me::makeRequst($options);
if ($stage === 'encode') {
    $options['method'] = 'POST';
    $options['HTTPHEADER'] = 'Content-Type: application/json';
    $options['body'] = $document;
} else {
    $reply = $wire;
}
unset($document, $wire);
$sentBody = null;
if ($mode === 'sample') {
    if (function_exists('memory_reset_peak_usage')) {
        memory_reset_peak_usage();
    }
    $before = memory_get_usage();
    $cpu = jsonCpuMicroseconds();
    $start = hrtime(true);
}
$result = Route4Me::makeRequst($options);
if ($mode === 'sample') {
    $elapsed = hrtime(true) - $start;
    $cpu = jsonCpuMicroseconds() - $cpu;
    $after = memory_get_usage();
    $peak = memory_get_peak_usage();
}
if ($stage === 'encode') {
    if (!is_string($sentBody) || hash('sha256', $sentBody) !== $wireHash || $result !== []) {
        throw new RuntimeException('Encoded JSON bytes or response changed');
    }
    $resultHash = $wireHash;
} else {
    if ($sentBody !== null || $result !== json_decode($reply, true, 512, JSON_THROW_ON_ERROR)) {
        throw new RuntimeException('Decoded response types or values changed');
    }
    $resultHash = hash('sha256', json_encode($result, JSON_THROW_ON_ERROR));
}
$record = [
    'fixture_version' => 1, 'stage' => $stage, 'records' => $records, 'bytes' => $size,
    'wire_sha256' => $wireHash, 'result_sha256' => $resultHash, 'php_version' => PHP_VERSION,
];
if ($mode === 'sample') {
    $record += [
        'elapsed_ns' => $elapsed, 'cpu_us' => $cpu, 'before_bytes' => $before,
        'after_bytes' => $after, 'peak_bytes' => $peak,
        'peak_scope' => function_exists('memory_reset_peak_usage') ? 'stage' : 'whole_process',
    ];
}
echo json_encode($record, JSON_THROW_ON_ERROR) . PHP_EOL;
