<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Exception\ApiError;
use RuntimeException;

require_once __DIR__ . '/../vendor/autoload.php';

// Capture the SDK request before any network transfer.
function curl_init()
{
    return (object)['options' => []];
}

function curl_setopt_array($handle, $options)
{
    $handle->options = $options;

    return true;
}

function curl_setopt($handle, $option, $value)
{
    $handle->options[$option] = $value;

    return true;
}

function curl_exec($handle)
{
    $options = $handle->options;
    $url = parse_url($options[CURLOPT_URL]);
    parse_str($url['query'] ?? '', $query);
    $expected = array_shift($GLOBALS['expectedQueries']);
    if ($expected === null || $url['scheme'] !== 'https' || $url['host'] !== 'offline.invalid'
        || $url['path'] !== '/api.v4/route.php' || $query !== $expected
        || isset($options[CURLOPT_POST]) || isset($options[CURLOPT_CUSTOMREQUEST]) || isset($options[CURLOPT_POSTFIELDS])
        || !in_array('Authorization: Bearer offline-key', $options[CURLOPT_HTTPHEADER], true)) {
        throw new RuntimeException('Unexpected compressed route request');
    }

    return array_shift($GLOBALS['responses']);
}

function curl_getinfo($handle, $option)
{
    if ($option !== CURLINFO_HTTP_CODE) {
        throw new RuntimeException('Unexpected transfer info option');
    }

    return $GLOBALS['responseCode'];
}

function curl_error($handle)
{
    return '';
}

function curl_close($handle)
{
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);

Route4Me::setBaseUrl('https://offline.invalid');
putenv('ROUTE4ME_API_KEY=offline-key');
$example = __DIR__ . '/../examples/Routes/GetRoutePathPointsCompressed.php';
$id = 'sample &/route';
$pointsQuery = ['route_id' => $id, 'route_path_output' => 'Points', 'compress_path_points' => '1'];
$responseCode = 200;
foreach ([true, false] as $explicitId) {
    $argv = [$example];
    $expectedQueries = [];
    $responses = [];
    if ($explicitId) {
        $argv[] = $id;
    } else {
        $expectedQueries[] = ['limit' => '10', 'offset' => '0'];
        $responses[] = json_encode([['route_id' => $id]]);
    }
    $expectedQueries[] = $pointsQuery;
    $responses[] = json_encode(['addresses' => [
        ['route_destination_id' => 0, 'path_to_next' => 'firstPath'],
        ['path_to_next' => 'nextPath'],
        ['route_destination_id' => 23],
    ]]);
    ob_start();
    require $example;
    $output = ob_get_clean();
    $expectedOutput = 'route_destination_id=0<br>path_to_next:<br>0 --> firstPath<br><br>'
        . 'path_to_next:<br>0 --> nextPath<br><br>route_destination_id=23<br><br>';
    if ($output !== $expectedOutput || $expectedQueries !== [] || $responses !== []) {
        throw new RuntimeException('Destination IDs and compressed paths must stay in route order');
    }
}

$argv = [$example, $id];
$expectedQueries = [$pointsQuery];
$responseCode = 422;
$responses = ['{"error":"Invalid route"}'];

try {
    require $example;
    throw new RuntimeException('Expected the SDK to propagate the route error');
} catch (ApiError $error) {
    if ($error->getCode() !== 422 || $error->getMessage() !== 'Invalid route' || $expectedQueries !== [] || $responses !== []) {
        throw new RuntimeException('Unexpected route error or request count', 0, $error);
    }
}

restore_error_handler();
