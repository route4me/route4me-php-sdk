<?php

use Route4Me\Route4Me;
use Route4MeBenchmark\ExtendedMetadataRecord;
use function Route4MeBenchmark\metadataDigest;
use function Route4MeBenchmark\metadataExclusions;
use function Route4MeBenchmark\metadataFixture;
use function Route4MeBenchmark\metadataIndexedLookups;
use function Route4MeBenchmark\metadataLookups;
use Route4MeBenchmark\MetadataRecord;

spl_autoload_register(static function ($class) {
    $path = __DIR__ . '/../src/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});
require __DIR__ . '/../benchmarks/metadata-offline.php';
$metadata_work_counts = ['property_exists_calls' => 0, 'array_search_calls' => 0];
require __DIR__ . '/../benchmarks/metadata-counters.php';
require __DIR__ . '/../benchmarks/metadata-fixture.php';

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);

function checkMetadataLookups() : void
{
    foreach (['dense', 'sparse', 'mixed'] as $layout) {
        foreach (['single', 'repeated'] as $pattern) {
            $rows = metadataFixture(10, $layout);
            $exclusions = metadataExclusions($layout, $pattern);
            $inputDigest = metadataDigest($rows);
            $exclusionsDigest = metadataDigest($exclusions);
            $output = metadataLookups($rows, $exclusions);
            if (metadataIndexedLookups($rows, $exclusions) !== $output) {
                throw new RuntimeException('Indexed lookups changed the SDK results');
            }
            if (array_keys($output) !== array_keys($rows) || metadataDigest($rows) !== $inputDigest
                || metadataDigest($exclusions) !== $exclusionsDigest) {
                throw new RuntimeException('Lookup changed collection keys or caller-owned input');
            }
            foreach ($rows as $key => $row) {
                $publicFields = array_keys(get_object_vars($row));
                if (in_array('privateField', $publicFields, true) || in_array('protectedField', $publicFields, true)
                    || in_array('magicCalls', $publicFields, true)
                    || ($row instanceof ExtendedMetadataRecord && !in_array('additional_status', $publicFields, true))) {
                    throw new RuntimeException('Fixture does not represent public subclass fields');
                }
                foreach ($output[$key] as $pass => $actual) {
                    if ($pass === 1 || $pass === 2) {
                        $excludedNames = [];
                    } elseif ($pass === 3) {
                        $excludedNames = ['tags'];
                    } else {
                        $excludedNames = $layout === 'mixed' ? ['priority'] : ['alias', 'priority'];
                    }
                    $expected = array_values(array_filter($publicFields, static function ($name) use ($excludedNames) {
                        return !in_array($name, $excludedNames, true);
                    }));
                    if ($actual !== $expected) {
                        throw new RuntimeException('Field selection changed order, duplicates or exclusion-key semantics');
                    }
                }
            }
            $keys = array_keys($rows);
            $rows[$keys[0]]->custom_fields['group'] = 'caller change';
            if ($rows[$keys[1]]->custom_fields['group'] !== 'caller change') {
                throw new RuntimeException('Lookup separated caller-owned shared references');
            }
        }
    }
    $row = new ExtendedMetadataRecord();
    $publicFields = array_keys(get_object_vars($row));
    $withoutAlias = array_values(array_filter($publicFields, static function ($name) {
        return $name !== 'alias';
    }));
    foreach ([
        [['label' => 'alias', 7 => 'alias'], $publicFields],
        [['007' => 'alias'], $withoutAlias],
        [[-1 => 'alias'], $withoutAlias],
        [[false], $publicFields],
        [[true], []],
        [[0], PHP_VERSION_ID < 80000 ? [] : $publicFields],
    ] as [$exclude, $expected]) {
        if (Route4Me::getObjectProperties($row, $exclude) !== $expected) {
            throw new RuntimeException('Loose lookup comparison or first-match key behavior changed');
        }
    }
    if (MetadataRecord::$magicCalls !== 0) {
        throw new RuntimeException('Field discovery invoked subclass magic accessors');
    }
}

// Counters are loaded before the SDK's first lookup. No timings are collected.
checkMetadataLookups();
$baselineCounts = $metadata_work_counts;
$record = new ExtendedMetadataRecord();
$edgeCases = [['label' => 'alias', 7 => 'alias'], ['007' => 'priority'], ['2'], [false], [true], [0], [null]];
$records = ['fixture' => $record, 'other' => (object)['alias' => 'kept', 'priority' => 0]];
if (metadataIndexedLookups($records, $edgeCases) !== metadataLookups($records, $edgeCases)) {
    throw new RuntimeException('Indexed lookups changed first-match or loose-comparison behavior');
}
echo json_encode(['mode' => 'count-work', 'checks' => 'passed', 'calls' => $baselineCounts], JSON_THROW_ON_ERROR) . PHP_EOL;
restore_error_handler();
