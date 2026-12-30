<?php

use Route4Me\Route4Me;
use Route4Me\V5\AddressBarcodes\AddressBarcodes;

require __DIR__ . '/../../vendor/autoload.php';

// Supply a JSON file containing an array of scans, for example [{"barcode":"BOX-1","scan_type":"QR-code"}].
$key = getenv('ROUTE4ME_API_KEY');
if (!$key || count($argv) !== 4 || !ctype_digit($argv[2]) || !is_file($argv[3]) || !is_readable($argv[3])) {
    fwrite(STDERR, 'Set ROUTE4ME_API_KEY and supply a route ID, numeric destination ID, and scans JSON file.' . PHP_EOL);
    exit(1);
}
$scans = json_decode(file_get_contents($argv[3]), false, 512, JSON_THROW_ON_ERROR);
if (!is_array($scans) || !$scans) {
    fwrite(STDERR, 'Supply a nonempty JSON array of barcode scans.' . PHP_EOL);
    exit(1);
}
Route4Me::setApiKey($key);
$status = AddressBarcodes::saveAddressBarcodes($argv[1], (int)$argv[2], $scans);
echo json_encode($status, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . PHP_EOL;
