<?php

namespace Route4Me;

use ErrorException;
use RuntimeException;

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../benchmarks/address-workload.php';

function curl_init()
{
    throw new RuntimeException('Address batch stages must not open a connection');
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);

// Sparse input keys and a repeated row must retain encounter order and duplicates.
$input = [
    4 => [
        'route_destination_id' => 7,
        'alias' => 'Synthetic first',
        'lat' => 0,
        'lng' => 0,
        'is_depot' => false,
        'priority' => 0,
        'custom_fields' => ['group' => 0, 'labels' => ['north', 'west']],
        'tags' => [],
        'fixture_only' => 'ignored',
    ],
    12 => [
        'route_destination_id' => 7,
        'alias' => null,
        'lat' => null,
        'lng' => -0.5,
        'is_depot' => true,
        'priority' => null,
        'custom_fields' => [],
        'tags' => ['fragile'],
    ],
    18 => [
        'route_destination_id' => 0,
        'alias' => '',
        'lat' => -0.25,
        'lng' => 0.25,
        'is_depot' => null,
        'priority' => false,
        'custom_fields' => null,
        'tags' => null,
        'fixture_only' => 'ignored',
    ],
    24 => [],
];
$input[31] = $input[4];
$before = serialize($input);
$fields = ['route_destination_id', 'alias', 'lat', 'lng', 'is_depot', 'priority', 'custom_fields', 'tags'];

// Hydrated serialization uses declared model order and omits null/empty arrays.
$expectedHydrated = [
    [
        'route_destination_id' => 7,
        'alias' => 'Synthetic first',
        'is_depot' => false,
        'lat' => 0,
        'lng' => 0,
        'custom_fields' => ['group' => 0, 'labels' => ['north', 'west']],
        'priority' => 0,
    ],
    ['route_destination_id' => 7, 'is_depot' => true, 'lng' => -0.5, 'tags' => ['fragile']],
    ['route_destination_id' => 0, 'alias' => '', 'lat' => -0.25, 'lng' => 0.25, 'priority' => false],
    ['is_depot' => false],
];
$expectedHydrated[] = $expectedHydrated[0];
$hydrated = runAddressBatchStage('hydrate', $input, $fields);
if (array_keys($hydrated) !== [0, 1, 2, 3, 4] || serialize($input) !== $before) {
    throw new RuntimeException('Hydration changed row order, duplicates or caller input');
}
foreach ($hydrated as $index => $address) {
    if (!($address instanceof Address) || $address->toArray() !== $expectedHydrated[$index]
        || property_exists($address, 'fixture_only')) {
        throw new RuntimeException('Unexpected hydrated address fields');
    }
}
if ($hydrated[0] === $hydrated[4] || $hydrated[1]->alias !== null
    || $hydrated[2]->custom_fields !== null || $hydrated[2]->is_depot !== null
    || $hydrated[3]->custom_fields !== [] || $hydrated[3]->tags !== []) {
    throw new RuntimeException('Hydration lost distinct objects or explicit null/default values');
}

// Request preparation uses the allowlist order, omits null, and retains empty arrays.
$expectedPrepared = [
    [
        'route_destination_id' => 7,
        'alias' => 'Synthetic first',
        'lat' => 0,
        'lng' => 0,
        'is_depot' => false,
        'priority' => 0,
        'custom_fields' => ['group' => 0, 'labels' => ['north', 'west']],
        'tags' => [],
    ],
    ['route_destination_id' => 7, 'lng' => -0.5, 'is_depot' => true, 'custom_fields' => [], 'tags' => ['fragile']],
    ['route_destination_id' => 0, 'alias' => '', 'lat' => -0.25, 'lng' => 0.25, 'priority' => false],
    [],
];
$expectedPrepared[] = $expectedPrepared[0];
$prepared = runAddressBatchStage('prepare-request', $input, $fields);
if ($prepared !== $expectedPrepared || serialize($input) !== $before) {
    throw new RuntimeException('Request preparation changed fields, row order or caller input');
}

// Nested output edits must not mutate the fixture or another duplicate's output.
$hydrated[0]->custom_fields['labels'][0] = 'changed';
$prepared[0]['custom_fields']['labels'][0] = 'changed';
if (serialize($input) !== $before || $hydrated[4]->toArray() !== $expectedHydrated[4]
    || $prepared[4] !== $expectedPrepared[4]) {
    throw new RuntimeException('Address batch output unexpectedly aliases its input or duplicate');
}
foreach (['hydrate', 'prepare-request'] as $stage) {
    if (runAddressBatchStage($stage, [], $fields) !== []) {
        throw new RuntimeException('An empty address batch produced output');
    }
}

restore_error_handler();
