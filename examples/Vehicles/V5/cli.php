<?php

use Route4Me\Exception\ApiError;
use Route4Me\Route4Me;

require_once __DIR__ . '/../../../vendor/autoload.php';

function runVehicleExample(string $usage, int $required, callable $request, bool $allowExtra = false) : void
{
    global $argv;
    $arguments = array_slice($argv, 1);
    if (count($arguments) < $required || (!$allowExtra && count($arguments) > $required)) {
        fwrite(STDERR, 'Usage: php ' . $argv[0] . ' ' . $usage . PHP_EOL);
        exit(1);
    }
    $key = getenv('ROUTE4ME_API_KEY');
    if ($key === false || $key === '') {
        fwrite(STDERR, 'Set ROUTE4ME_API_KEY before running this example.' . PHP_EOL);
        exit(1);
    }
    Route4Me::setApiKey($key);

    try {
        $result = $request(...$arguments);
        echo json_encode($result, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . PHP_EOL;
    } catch (InvalidArgumentException $error) {
        fwrite(STDERR, $error->getMessage() . PHP_EOL);
        exit(1);
    } catch (ApiError $error) {
        fwrite(STDERR, 'Vehicle request failed (code ' . $error->getCode() . ').' . PHP_EOL);
        exit(1);
    }
}
