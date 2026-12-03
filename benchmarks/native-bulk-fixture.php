<?php

namespace Route4Me\Benchmarks\NativeBulk;

use InvalidArgumentException;
use Route4Me\V5\AddressBook\AddressBook;

const SIZES = [1, 10, 100, 1000, 10000];

function fieldMask() : array
{
    // Match the field order of both public AddressBook creation methods.
    return array_fill_keys([
        'address_1', 'cached_lat', 'cached_lng', 'address_stop_type', 'created_timestamp',
        'address_2', 'member_id', 'address_zip', 'address_group', 'address_alias', 'address_city',
        'address_state_id', 'address_country_id', 'first_name', 'last_name', 'address_email',
        'address_phone_number', 'curbside_lat', 'curbside_lng', 'address_custom_data',
        'local_time_window_start', 'local_time_window_end', 'local_time_window_start_2',
        'local_time_window_end_2', 'local_timezone_string', 'service_time', 'color', 'address_icon',
        'schedule', 'schedule_blacklist', 'address_cube', 'address_pieces', 'address_reference_no',
        'address_revenue', 'address_weight', 'address_priority', 'address_customer_po', 'eligible_pickup',
        'eligible_depot', 'assigned_to',
    ], null);
}

function fixture(int $count) : array
{
    if (!in_array($count, SIZES, true)) {
        throw new InvalidArgumentException('Unsupported fixture size');
    }

    $rows = [];
    for ($i = 0; $i < $count; ++$i) {
        // Adjacent records are exact duplicates, including their nested values.
        $bucket = intdiv($i, 2) % 97;
        $row = [
            'fixture_only' => 'omit',
            'eligible_pickup' => $bucket % 3 === 0,
            'address_reference_no' => (string)$bucket,
            'address_custom_data' => $bucket % 11 === 0
                ? ['labels' => ['synthetic', 'repeat'], 'padding' => str_repeat('x', 2048)] : [],
            'address_alias' => $bucket % 5 === 0 ? null : '',
            'address_1' => 'Synthetic location ' . $bucket,
            'cached_lat' => ($bucket - 48) / 100,
            'cached_lng' => (48 - $bucket) / 100,
            'address_stop_type' => 'DELIVERY',
            'address_priority' => $bucket % 5,
            'schedule_blacklist' => [],
        ];
        if ($bucket % 7 !== 0) {
            $row['address_pieces'] = 0;
        }
        $key = $i % 3 === 0 ? 'row-' . $i : ($i % 3 === 1 ? -$i : $i * 3);
        $rows[$key] = $row;
    }

    return $rows;
}

function selectFields(array $rows, array $mask, string $mode) : array
{
    if (!in_array($mode, ['loop', 'native'], true)) {
        throw new InvalidArgumentException('Unknown selection mode');
    }

    $output = [];
    foreach ($rows as $key => $row) {
        if ($mode === 'native') {
            // Intersection removes unknown keys; replacement restores whitelist order.
            // A null-only filter preserves false, zero, empty strings and empty arrays.
            $output[$key] = array_filter(array_replace($mask, array_intersect_key($row, $mask)), static function ($value) {
                return $value !== null;
            });
        } else {
            $selected = [];
            foreach ($mask as $field => $unused) {
                if (isset($row[$field])) {
                    $selected[$field] = $row[$field];
                }
            }
            $output[$key] = $selected;
        }
    }

    return $output;
}

function createAddresses(AddressBook $book, array $rows, string $mode, int $chunkSize, ?callable $firstResult = null) : array
{
    if (!in_array($mode, ['scalar', 'chunked'], true) || $chunkSize < 1) {
        throw new InvalidArgumentException('Invalid request workload');
    }

    $output = [];
    if ($mode === 'scalar') {
        foreach ($rows as $key => $row) {
            $output[$key] = $book->addAddress($row);
            if ($firstResult !== null) {
                $firstResult();
                $firstResult = null;
            }
        }
    } else {
        foreach (array_chunk($rows, $chunkSize, true) as $chunk) {
            $output[] = ['keys' => array_keys($chunk), 'result' => $book->addMultipleAddresses($chunk)];
            if ($firstResult !== null) {
                $firstResult();
                $firstResult = null;
            }
        }
    }

    return $output;
}

function fingerprint($value) : string
{
    // Serialization retains numeric/string keys, scalar types and object classes.
    return hash('sha256', serialize($value));
}
