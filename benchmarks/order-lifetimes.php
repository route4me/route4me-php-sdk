<?php

use Route4Me\Order;

$mode = $argv[1] ?? '';
$size = filter_var($argv[2] ?? null, FILTER_VALIDATE_INT);
$batches = filter_var($argv[3] ?? null, FILTER_VALIDATE_INT);
if (!in_array($mode, ['verify', 'memory'], true) || !in_array($size, [1, 100, 10000], true)
    || !in_array($batches, [1, 10], true)
) {
    fwrite(STDERR, 'Choose verify or memory, a batch size of 1, 100 or 10000, and 1 or 10 batches.' . PHP_EOL);
    exit(2);
}

$autoload = $argv[4] ?? __DIR__ . '/../vendor/autoload.php';
require $autoload;

// PHP arrays copy on write. These rows also contain an explicit caller-owned reference.
$tag = 'shared';
$stops = [['label' => 'first', 'tags' => ['north', 'west']]];
$rows = [];
for ($i = 0; $i < $size; ++$i) {
    $rows[] = [
        'order_id' => str_pad((string) $i, 8, '0', STR_PAD_LEFT),
        'addresses' => $stops,
        'custom_user_fields' => ['tag' => &$tag],
        'is_pending' => false,
        'service_time' => 0,
        'address_2' => null,
    ];
}

$first = Order::fromArray($rows[0]);
$second = Order::fromArray($rows[0]);
$first->addresses[0]['label'] = 'changed';
$tag = 'updated';
$serialized = $second->toArray();
if ($first === $second || $rows[0]['addresses'] !== $stops || $second->addresses !== $stops
    || $serialized['addresses'] !== $stops || $serialized['custom_user_fields']['tag'] !== 'updated'
    || $serialized['order_id'] !== '00000000' || $serialized['service_time'] !== 0
    || $serialized['is_pending'] !== false || array_key_exists('address_2', $serialized)
) {
    throw new RuntimeException('Order hydration or serialization changed caller-visible values');
}
$tag = 'shared';
unset($first, $second, $serialized);

for ($batch = 1; $batch <= $batches; ++$batch) {
    $models = [];
    $payloads = [];
    if ($mode === 'memory') {
        $beforeGc = gc_status();
        $before = memory_get_usage();
        if (function_exists('memory_reset_peak_usage')) {
            memory_reset_peak_usage();
        }
    }
    foreach ($rows as $row) {
        $models[] = Order::fromArray($row);
    }
    unset($row);
    if ($mode === 'memory') {
        $hydrated = memory_get_usage();
    }
    foreach ($models as $model) {
        $payloads[] = $model->toArray();
    }
    unset($model);
    if ($mode === 'memory') {
        $converted = memory_get_usage();
        $peak = memory_get_peak_usage();
    }
    if ($mode === 'verify') {
        foreach ($payloads as $index => $payload) {
            if ($payload['order_id'] !== $rows[$index]['order_id'] || $payload['addresses'] !== $stops
                || $payload['custom_user_fields']['tag'] !== 'shared'
            ) {
                throw new RuntimeException('Unexpected order payload or row ordering');
            }
        }
        unset($payload);
        $lastModel = WeakReference::create($models[$size - 1]);
    }
    unset($models);
    if ($mode === 'memory') {
        $withoutModels = memory_get_usage();
    }
    unset($payloads);
    if ($mode === 'verify') {
        if ($lastModel->get() !== null) {
            throw new RuntimeException('Order object retained after the batch');
        }
        continue;
    }
    $released = memory_get_usage();
    $afterGc = gc_status();
    echo json_encode([
        'fixture_version' => 1,
        'php_version' => PHP_VERSION,
        'size' => $size,
        'batch' => $batch,
        'batches' => $batches,
        'before_bytes' => $before,
        'hydrated_bytes' => $hydrated,
        'models_and_arrays_bytes' => $converted,
        'arrays_only_bytes' => $withoutModels,
        'after_release_bytes' => $released,
        'peak_bytes' => $peak,
        'peak_scope' => function_exists('memory_reset_peak_usage') ? 'batch' : 'whole_process',
        'gc_runs' => $afterGc['runs'] - $beforeGc['runs'],
        'gc_collected' => $afterGc['collected'] - $beforeGc['collected'],
    ], JSON_THROW_ON_ERROR) . PHP_EOL;
    unset($beforeGc, $afterGc);
}
