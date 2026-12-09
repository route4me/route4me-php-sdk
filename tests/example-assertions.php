<?php

namespace Route4Me;

use AssertionError;
use ErrorException;
use RuntimeException;

// The example resolves this fixture instead of the sample configuration.
class ExampleAssertionConfig
{
    public const API_KEY = '';
}

class_alias(ExampleAssertionConfig::class, __NAMESPACE__ . '\\Constants');

function curl_exec($handle)
{
    if ($GLOBALS['responses'] === []) {
        throw new RuntimeException('Unexpected example request');
    }

    return array_shift($GLOBALS['responses']);
}

function curl_getinfo($handle, $option)
{
    if ($option !== CURLINFO_HTTP_CODE) {
        throw new RuntimeException('Unexpected example transfer option');
    }

    return 200;
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);

// Older PHP installations can report assertion failures as warnings.
if (PHP_VERSION_ID < 80000) {
    ini_set('assert.exception', '1');
}

$example = __DIR__ . '/../examples/Activities/GetRouteTeamActivities.php';
$responses = ['[{"route_id":"fixture-route"}]', '{"results":[]}'];
require $example;
if ($responses !== []) {
    throw new RuntimeException('The example did not reach the activity lookup');
}

$responses = ['[]'];
ob_start();

try {
    require $example;
    throw new RuntimeException('The example skipped its missing-route assertion');
} catch (AssertionError $error) {
    if ($error->getMessage() !== "Can't retrieve random route_id" || $responses !== []) {
        throw new RuntimeException('Unexpected example assertion', 0, $error);
    }
} finally {
    ob_end_clean();
    restore_error_handler();
}
