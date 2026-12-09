<?php

namespace Route4Me\Examples;

use Route4Me\Exception\ApiError;
use Route4Me\Route4Me;

if (!class_exists(Route4Me::class)) {
    require_once __DIR__ . '/../../vendor/autoload.php';
}

final class RouteExample
{
    public static function arguments(string $usage, int $minimum, int $maximum)
    {
        $apiKey = getenv('ROUTE4ME_API_KEY');
        $arguments = array_slice($GLOBALS['argv'], 1);
        if ($apiKey === false || $apiKey === '' || count($arguments) < $minimum
            || count($arguments) > $maximum || in_array('', $arguments, true)
        ) {
            fwrite(STDERR, 'Set ROUTE4ME_API_KEY and run: php ' . $usage . PHP_EOL);
            exit(1);
        }
        Route4Me::setApiKey($apiKey);

        return $arguments;
    }

    public static function integer(string $value, int $minimum)
    {
        $number = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => $minimum]]);
        if ($number === false) {
            fwrite(STDERR, 'Expected an integer of at least ' . $minimum . '.' . PHP_EOL);
            exit(1);
        }

        return $number;
    }

    public static function complete()
    {
        // Keep account keys, contact details and response pagination URLs out of output.
        echo 'Route operation completed.' . PHP_EOL;
    }

    public static function failed(ApiError $error)
    {
        fwrite(STDERR, 'Route request failed (HTTP ' . $error->getCode() . ').' . PHP_EOL);
        exit(1);
    }
}
