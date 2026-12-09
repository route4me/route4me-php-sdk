<?php

namespace Route4MeBenchmark;

use Route4Me\Common;
use Route4Me\Route4Me;

class MetadataRecord extends Common
{
    public $route_destination_id;
    public $alias;
    public $is_depot;
    public $priority;
    public $custom_fields;
    public $tags;
    public static $magicCalls = 0;
    protected $protectedField = 'not public';
    private $privateField = 'not public';

    public function __isset($name)
    {
        ++self::$magicCalls;

        return true;
    }

    public function __get($name)
    {
        ++self::$magicCalls;

        return 'not a public field';
    }
}

class ExtendedMetadataRecord extends MetadataRecord
{
    public $additional_status = false;
}

function metadataFixture(int $count, string $layout) : array
{
    $rows = [];
    $shared = ['group' => 0, 'labels' => ['offline', 'nested']];
    for ($i = 0; $i < $count; ++$i) {
        $row = $i % 2 === 0 ? new MetadataRecord() : new ExtendedMetadataRecord();
        $row->route_destination_id = ($i * 37 + 17) % 97;
        $row->alias = $i % 7 === 0 ? null : 'Offline ' . $i;
        $row->is_depot = $i % 25 === 0;
        $row->priority = $i % 5;
        $row->custom_fields = &$shared;
        $row->tags = $i % 9 === 0 ? ['offline'] : [];
        $key = $layout === 'dense' ? $i : ($layout === 'sparse' ? $i * 3 + 7 : 'row_' . $i);
        $rows[$key] = $row;
    }

    return $rows;
}

function metadataExclusions(string $layout, string $pattern) : array
{
    $layouts = [
        'dense' => ['alias', 'missing', 'priority', 'alias'],
        'sparse' => [7 => 'alias', 31 => 'missing', 90 => 'priority', 155 => 'alias'],
        'mixed' => ['first' => 'alias', '007' => 'priority', 42 => 'missing', 'other' => 'alias'],
    ];
    $first = $layouts[$layout];

    return $pattern === 'single' ? [$first] : [$first, [], ['missing'], ['tags', 'tags'], $first];
}

function metadataLookups(array $rows, array $exclusions) : array
{
    $output = [];
    foreach ($rows as $key => $row) {
        $output[$key] = [];
        foreach ($exclusions as $exclude) {
            $output[$key][] = Route4Me::getObjectProperties($row, $exclude);
        }
    }

    return $output;
}

function metadataDigest(array $rows) : string
{
    // serialize retains PHP key types/order and shared-reference topology.
    return hash('sha256', serialize($rows));
}

function metadataIndexedLookups(array $rows, array $exclusions) : array
{
    // For these fixtures the legacy search excludes a field only when its first
    // matching value has a numeric key. Store false matches as well as true ones.
    $indexes = [];
    foreach ($exclusions as $position => $exclude) {
        $index = [];
        foreach ($exclude as $key => $value) {
            if (!is_string($value) || is_numeric($value)) {
                $index = null;
                break;
            }
            if (!isset($index[$value])) {
                $index[$value] = is_numeric($key);
            }
        }
        $indexes[$position] = $index;
    }

    $output = [];
    foreach ($rows as $key => $row) {
        $output[$key] = [];
        foreach ($exclusions as $position => $exclude) {
            $index = $indexes[$position];
            if ($index === null || !$row instanceof MetadataRecord) {
                $output[$key][] = Route4Me::getObjectProperties($row, $exclude);
                continue;
            }
            $fields = [];
            foreach (get_object_vars($row) as $name => $value) {
                if (!is_string($name)) {
                    $fields = Route4Me::getObjectProperties($row, $exclude);
                    break;
                }
                if (property_exists($row, $name) && !($index[$name] ?? false)) {
                    $fields[] = $name;
                }
            }
            $output[$key][] = $fields;
        }
    }

    return $output;
}
