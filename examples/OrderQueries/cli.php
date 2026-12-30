<?php

namespace Route4Me;

use InvalidArgumentException;
use JsonException;
use Route4Me\Exception\ApiError;

function readOrderQueryParameters($path)
{
    $contents = @file_get_contents($path);
    if ($contents === false) {
        throw new InvalidArgumentException('Cannot read the criteria file.');
    }
    $params = json_decode($contents, false, 512, JSON_THROW_ON_ERROR);
    if (!is_object($params)) {
        throw new InvalidArgumentException('The criteria file must contain a JSON object.');
    }

    return $params;
}

function runOrderQueryExample($usage, $minimumArgs, $maximumArgs, callable $request)
{
    global $argc, $argv;
    $apiKey = getenv('R4M_API_KEY');
    if ($argc - 1 < $minimumArgs || $argc - 1 > $maximumArgs || $apiKey === false || $apiKey === '') {
        fwrite(STDERR, 'Usage: php examples/OrderQueries/' . $usage . PHP_EOL);
        fwrite(STDERR, 'Set R4M_API_KEY in the environment. Output is JSON.' . PHP_EOL);
        exit(2);
    }

    require_once __DIR__ . '/../../vendor/autoload.php';
    Route4Me::setApiKey($apiKey);

    try {
        $response = $request(array_slice($argv, 1));
        echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . PHP_EOL;
    } catch (ApiError $error) {
        fwrite(STDERR, 'Order request failed with HTTP status ' . $error->getCode() . PHP_EOL);
        exit(1);
    } catch (InvalidArgumentException | JsonException $error) {
        fwrite(STDERR, 'Invalid input: ' . $error->getMessage() . PHP_EOL);
        exit(2);
    }
}
