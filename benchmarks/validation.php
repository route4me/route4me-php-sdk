<?php

use Route4Me\Enum\DeviceType;
use Route4Me\Enum\Format;
use Route4Me\Exception\BadParam;
use Route4Me\Order;
use Route4Me\Tracking\TrackSetParams;

function validationCpuMicroseconds() : int
{
    $usage = getrusage();

    return 1000000 * ($usage['ru_utime.tv_sec'] + $usage['ru_stime.tv_sec'])
        + $usage['ru_utime.tv_usec'] + $usage['ru_stime.tv_usec'];
}

$mode = $argv[1] ?? '';
$stage = $argv[2] ?? '';
$iterations = filter_var($argv[3] ?? null, FILTER_VALIDATE_INT);
$stages = ['tracking-valid', 'tracking-early-error', 'tracking-late-error', 'order-valid', 'order-invalid'];
if (!in_array($mode, ['verify', 'sample'], true) || !in_array($stage, $stages, true)
    || !in_array($iterations, [1, 100, 1000, 10000], true)
) {
    fwrite(STDERR, 'Choose verify or sample, a tracking or order stage, and 1, 100, 1000 or 10000 iterations.' . PHP_EOL);
    exit(2);
}
$autoload = $argv[4] ?? __DIR__ . '/../vendor/autoload.php';
require $autoload;

$tracking = [
    'format' => Format::JSON, 'device_type' => DeviceType::IPHONE, 'device_guid' => 'fixture',
    'route_id' => 'fixture-route', 'member_id' => '007', 'lat' => 0, 'lng' => '0.0',
    'speed' => 0, 'course' => 0, 'fixture_only' => ['ignored' => true],
];
$late = $tracking;
unset($late['device_guid']);
$longString = str_repeat('x', 4096);
$fixtures = [
    'tracking-valid' => [$tracking, $tracking + ['device_timestamp' => '2024-01-02 03:04:05', 'app_version' => $longString]],
    'tracking-early-error' => [[], ['format' => $longString]],
    'tracking-late-error' => [$late, $tracking + ['device_timestamp' => $longString]],
    'order-valid' => [['cached_lat' => 90], ['cached_lng' => '-180'], ['curbside_lat' => 0], ['curbside_lng' => 180]],
    'order-invalid' => [['cached_lat' => 90.5], ['cached_lng' => '-181'], ['curbside_lat' => $longString], ['curbside_lng' => []]],
];
$expectedErrors = [
    'tracking-early-error' => ['format must be provided.', 'format is invalid.'],
    'tracking-late-error' => ['device_guid must be provided.', 'device_timestamp is invalid.'],
];
$cases = $fixtures[$stage];
$isOrder = strpos($stage, 'order-') === 0;
$beforeInput = serialize($cases);

// Check each distinct case once outside the measured loop and warm the classes.
foreach ($cases as $index => $case) {
    if ($isOrder) {
        if (Order::validateCoordinate($case) !== ($stage === 'order-valid')) {
            throw new RuntimeException('Coordinate boundary or type behavior changed');
        }
        continue;
    }

    try {
        $model = TrackSetParams::fromArray($case);
    } catch (BadParam $error) {
        if ($error->getMessage() !== ($expectedErrors[$stage][$index] ?? null)) {
            throw new RuntimeException('Tracking error type, order or message changed', 0, $error);
        }
        continue;
    }
    if ($stage !== 'tracking-valid' || $model->member_id !== '007' || $model->speed !== 0 || $model->lng !== '0.0'
        || $model->device_timestamp !== ($case['device_timestamp'] ?? null) || property_exists($model, 'fixture_only')
    ) {
        throw new RuntimeException('Tracking model values or optional field behavior changed');
    }
}
unset($model, $error);
$accepted = 0;
$rejected = 0;
if ($mode === 'sample') {
    if (function_exists('memory_reset_peak_usage')) {
        memory_reset_peak_usage();
    }
    $memory = memory_get_usage();
    $cpuBefore = validationCpuMicroseconds();
    $start = hrtime(true);
}
for ($i = 0; $i < $iterations; ++$i) {
    foreach ($cases as $case) {
        if ($isOrder) {
            if (Order::validateCoordinate($case)) {
                ++$accepted;
            } else {
                ++$rejected;
            }
        } else {
            try {
                TrackSetParams::fromArray($case);
                ++$accepted;
            } catch (BadParam $error) {
                ++$rejected;
            }
        }
    }
}
if ($mode === 'sample') {
    $elapsed = hrtime(true) - $start;
    $cpu = validationCpuMicroseconds() - $cpuBefore;
    $memoryDelta = memory_get_usage() - $memory;
    $peak = memory_get_peak_usage();
}
$attempts = $iterations * count($cases);
$valid = $stage === 'tracking-valid' || $stage === 'order-valid';
if ($accepted !== ($valid ? $attempts : 0) || $rejected !== ($valid ? 0 : $attempts) || serialize($cases) !== $beforeInput) {
    throw new RuntimeException('Unexpected validation outcome or input mutation');
}
$result = ['fixture_version' => 1, 'php_version' => PHP_VERSION, 'stage' => $stage, 'accepted' => $accepted, 'rejected' => $rejected];
if ($mode === 'sample') {
    $result += [
        'elapsed_ns' => $elapsed,
        'cpu_us' => $cpu,
        'memory_delta_bytes' => $memoryDelta, 'peak_bytes' => $peak,
        'peak_scope' => function_exists('memory_reset_peak_usage') ? 'stage' : 'whole_process',
    ];
}
echo json_encode($result, JSON_THROW_ON_ERROR) . PHP_EOL;
