<?php

use Route4Me\Depot\DepotApi;
use Route4Me\Route4Me;

require_once __DIR__ . '/../../vendor/autoload.php';

function runDepotSimulationExample(array $arguments) : int
{
    $apiKey = getenv('ROUTE4ME_API_KEY');
    if (count($arguments) < 3 || count($arguments) > 4 || $apiKey === false || $apiKey === '') {
        fwrite(STDERR, 'Usage: php examples/Depot/CreateSimulation.php DEPOTS.csv LOCATIONS.csv [SETTINGS.json]' . PHP_EOL);
        fwrite(STDERR, 'Set ROUTE4ME_API_KEY in the environment. This submits a simulation job.' . PHP_EOL);

        return 2;
    }
    $previousKey = Route4Me::getApiKey();

    try {
        $fields = [];
        if (isset($arguments[3])) {
            $path = $arguments[3];
            if (strpos($path, '://') !== false || !is_file($path) || !is_readable($path)) {
                throw new InvalidArgumentException('A readable local settings file is required.');
            }
            $contents = file_get_contents($path);
            $settings = json_decode($contents === false ? '' : $contents);
            if (!($settings instanceof stdClass)) {
                throw new InvalidArgumentException('Settings must be a JSON object.');
            }
            $fields = (array)$settings;
        }
        Route4Me::setApiKey($apiKey);
        $response = DepotApi::createSimulation($arguments[1], $arguments[2], $fields);
        // Use the complete response in your application without printing account or job data.
        echo 'Depot simulation response received.' . PHP_EOL;

        return 0;
    } catch (Throwable $error) {
        fwrite(STDERR, 'Depot simulation input or request failed.' . PHP_EOL);

        return 1;
    } finally {
        Route4Me::setApiKey($previousKey);
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    exit(runDepotSimulationExample($argv));
}
