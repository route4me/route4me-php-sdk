<?php

use Route4Me\Route4Me;
use Route4Me\V5\AddressBarcodes\AddressBarcodes;

require __DIR__ . '/../../vendor/autoload.php';

// Set ROUTE4ME_API_KEY and run php examples/AddressBarcodes/GetAddressBarcodes.php ROUTE_ID [CURSOR].
$key = getenv('ROUTE4ME_API_KEY');
if (!$key || empty($argv[1])) {
    fwrite(STDERR, 'Set ROUTE4ME_API_KEY and supply a route ID, followed by an optional cursor.' . PHP_EOL);
    exit(1);
}
Route4Me::setApiKey($key);
$page = AddressBarcodes::getAddressBarcodes(['route_id' => $argv[1], 'limit' => 50, 'cursor' => $argv[2] ?? null]);
echo json_encode($page, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . PHP_EOL;
