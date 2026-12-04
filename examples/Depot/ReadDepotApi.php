<?php

use Route4Me\Depot\DepotApi;
use Route4Me\Route4Me;

if (!class_exists(Route4Me::class)) {
    require_once __DIR__ . '/../../vendor/autoload.php';
}

function runDepotReaderExample(array $arguments) : int
{
    $command = $arguments[1] ?? '';
    $validCommand = in_array($command, ['channel', 'docs', 'routes'], true);
    $expectedArguments = $command === 'routes' ? 3 : 2;
    $apiKey = $command === 'routes' ? getenv('ROUTE4ME_API_KEY') : null;
    if (!$validCommand || count($arguments) !== $expectedArguments || ($command === 'routes' && !$apiKey)) {
        fwrite(STDERR, 'Usage: php examples/Depot/ReadDepotApi.php channel|docs' . PHP_EOL);
        fwrite(STDERR, 'Or: ROUTE4ME_API_KEY=... php examples/Depot/ReadDepotApi.php routes DEPOT_ID' . PHP_EOL);

        return 2;
    }
    $previousKey = Route4Me::getApiKey();

    try {
        if ($command === 'channel') {
            $response = DepotApi::getChannel();
        } elseif ($command === 'docs') {
            $response = DepotApi::getDocumentation();
        } else {
            Route4Me::setApiKey($apiKey);
            $response = DepotApi::getRoutes($arguments[2]);
        }
        // Use $response in your application; account and route values are not printed.
        echo 'Depot ' . $command . ' response received.' . PHP_EOL;

        return 0;
    } catch (Throwable $error) {
        fwrite(STDERR, 'Depot request failed.' . PHP_EOL);

        return 1;
    } finally {
        Route4Me::setApiKey($previousKey);
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    exit(runDepotReaderExample($argv));
}
