<?php

use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\Route;
use Route4Me\Route4Me;

if (!class_exists(Route4Me::class)) {
    require_once __DIR__ . '/../../vendor/autoload.php';
}

// Set ROUTE4ME_API_KEY, then supply the explicit route ID and a JSON object
// containing the desired route parameters, as in the published recompute request.
// The file is the parameters object itself, not an enclosing request object.
// This updates the selected route; no route is chosen automatically.
// php RecomputeRouteDirections.php ROUTE_ID PARAMETERS_JSON_FILE
$apiKey = getenv('ROUTE4ME_API_KEY');
if ($apiKey === false || trim($apiKey) === '' || count($argv) !== 3 || trim($argv[1]) === '') {
    fwrite(STDERR, 'Set ROUTE4ME_API_KEY and supply ROUTE_ID PARAMETERS_JSON_FILE.' . PHP_EOL);
    exit(1);
}
Route4Me::setApiKey($apiKey);

try {
    if (!is_file($argv[2]) || !is_readable($argv[2])) {
        throw new BadParam('A readable route parameters JSON file is required.');
    }
    $parameters = json_decode(file_get_contents($argv[2]), false, 512, JSON_THROW_ON_ERROR);
    if (!is_object($parameters)) {
        throw new BadParam('Route parameters must be a JSON object.');
    }
    $route = new Route();
    $result = $route->updateRoute([
        'route_id' => $argv[1],
        'recompute_directions' => 1,
        'parameters' => $parameters,
    ]);
    // Inspect $result without logging private route or account data.
    echo 'Route directions recomputation response received.' . PHP_EOL;
} catch (ApiError $error) {
    fwrite(STDERR, 'Route directions recomputation failed (HTTP ' . $error->getCode() . ').' . PHP_EOL);
    exit(1);
} catch (BadParam | JsonException $error) {
    fwrite(STDERR, 'Supply an explicit route ID and readable route parameters JSON object.' . PHP_EOL);
    exit(1);
}
