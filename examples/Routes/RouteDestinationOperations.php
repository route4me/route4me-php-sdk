<?php

use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\Route4Me;
use Route4Me\V5\Routes\RouteDestinations;

if (!class_exists(Route4Me::class)) {
    require_once __DIR__ . '/../../vendor/autoload.php';
}
$apiKey = getenv('R4M_API_KEY');
if ($apiKey === false || trim($apiKey) === '') {
    fwrite(STDERR, 'Set R4M_API_KEY before running the example.' . PHP_EOL);
    exit(2);
}

// Each command supplies only the identifier or request described in RouteDestinationOperations.md.
$actions = [
    'get' => ['getDestination', 1],
    'label' => ['getDestinationByLabelCode', 1],
    'columns' => ['getDestinationColumns', 1],
    'fields' => ['getDestinationFields', 0],
    'order' => ['getDestinationsByOrder', 1],
    'list' => ['getDestinationsList', 1],
    'sequence' => ['getDestinationSequence', 1],
    'edit-columns' => ['editDestinationColumns', 2],
];
$action = $argv[1] ?? '';
if (!isset($actions[$action]) || count($argv) !== 2 + $actions[$action][1]) {
    fwrite(STDERR, 'Choose get, label, columns, fields, order, list, sequence or edit-columns and supply its documented inputs.' . PHP_EOL);
    exit(2);
}
$args = array_slice($argv, 2);
if (in_array($action, ['list', 'sequence', 'edit-columns'], true)) {
    $index = count($args) - 1;
    $file = $args[$index];
    if (!is_file($file) || !is_readable($file)) {
        fwrite(STDERR, 'Supply a readable JSON file.' . PHP_EOL);
        exit(2);
    }

    try {
        $args[$index] = json_decode(file_get_contents($file), false, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $error) {
        fwrite(STDERR, 'Supply valid JSON.' . PHP_EOL);
        exit(2);
    }
    if ($action === 'list' ? !is_object($args[$index]) : !is_array($args[$index])) {
        fwrite(STDERR, 'Supply the JSON shape documented for the selected action.' . PHP_EOL);
        exit(2);
    }
}
$previousKey = Route4Me::getApiKey();
Route4Me::setApiKey($apiKey);
$status = 0;

try {
    $resource = new RouteDestinations();
    $method = $actions[$action][0];
    $result = $resource->$method(...$args);
    echo 'Destination request completed.' . PHP_EOL;
} catch (BadParam $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    $status = 2;
} catch (ApiError $error) {
    fwrite(STDERR, 'Destination request failed with HTTP status ' . $error->getCode() . PHP_EOL);
    $status = 1;
} finally {
    Route4Me::setApiKey($previousKey);
}
if ($status !== 0) {
    exit($status);
}
