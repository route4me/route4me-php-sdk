<?php

use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\Route4Me;
use Route4Me\V5\TelematicsPlatform\AccountConnections;

if (!class_exists(Route4Me::class)) {
    require_once __DIR__ . '/../../vendor/autoload.php';
}

// Set ROUTE4ME_API_KEY and optionally ROUTE4ME_CONNECTION_TOKEN in the environment.
// php examples/TelematicsGateway/ListAccountConnections.php [PAGE [PER_PAGE]]
$apiKey = getenv('ROUTE4ME_API_KEY');
if ($apiKey === false || trim($apiKey) === '' || count($argv) > 3) {
    fwrite(STDERR, 'Set ROUTE4ME_API_KEY. Usage: php ListAccountConnections.php [PAGE [PER_PAGE]]' . PHP_EOL);
    exit(1);
}
$params = [];
$connectionToken = getenv('ROUTE4ME_CONNECTION_TOKEN');
if ($connectionToken !== false) {
    $params['connection_token'] = $connectionToken;
}
foreach ([1 => 'page', 2 => 'per_page'] as $index => $field) {
    if (isset($argv[$index])) {
        $value = filter_var($argv[$index], FILTER_VALIDATE_INT);
        if ($value === false || $value < 1 || ($field === 'per_page' && $value > 100)) {
            fwrite(STDERR, 'PAGE must be a positive integer; PER_PAGE must be between 1 and 100.' . PHP_EOL);
            exit(1);
        }
        $params[$field] = $value;
    }
}
$previousKey = Route4Me::getApiKey();
$exitCode = 0;

try {
    Route4Me::setApiKey($apiKey);
    $connections = (new AccountConnections())->getConnections($params);
    // Use $connections in your application; connection records can contain credentials.
    echo 'Telematics connections received.' . PHP_EOL;
} catch (ApiError $error) {
    fwrite(STDERR, 'Connection request failed (HTTP ' . $error->getCode() . ').' . PHP_EOL);
    $exitCode = 1;
} catch (BadParam $error) {
    fwrite(STDERR, 'Invalid connection filters or account key.' . PHP_EOL);
    $exitCode = 1;
} finally {
    Route4Me::setApiKey($previousKey);
}
if ($exitCode !== 0) {
    exit($exitCode);
}
