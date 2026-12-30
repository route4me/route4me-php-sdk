<?php

namespace Route4Me;

use Route4Me\V5\AddressBarcodes\AddressBarcodes;
use RuntimeException;

require_once __DIR__ . '/../src/Route4Me/Enum/Endpoint.php';
require_once __DIR__ . '/../src/Route4Me/V5/Enum/Endpoint.php';
require_once __DIR__ . '/../src/Route4Me/Route4Me.php';
require_once __DIR__ . '/../src/Route4Me/V5/AddressBarcodes/AddressBarcodes.php';

function curl_setopt_array($handle, $options)
{
    $GLOBALS['request'] = $options;

    return true;
}

function curl_setopt($handle, $option, $value)
{
    $GLOBALS['request'][$option] = $value;

    return true;
}

function curl_exec($handle)
{
    return $GLOBALS['response'];
}

function curl_getinfo($handle, $option)
{
    return 200;
}

Route4Me::setApiKey('offline');
Route4Me::setBaseUrl('https://example.invalid');
$url = 'https://wh.route4me.com/modules/api/v5.0/address-barcodes';
$response = '{"data":[],"next_page_cursor":"another-page"}';
$query = ['route_id' => 'R+1', 'route_destination_id' => 42, 'limit' => 5, 'cursor' => 'a+b/c'];
$page = AddressBarcodes::getAddressBarcodes($query);
if ($page !== ['data' => [], 'next_page_cursor' => 'another-page'] || isset($request[CURLOPT_POSTFIELDS])
    || isset($request[CURLOPT_POST]) || $request[CURLOPT_URL] !== $url . '?' . http_build_query($query)
    || !in_array('Authorization: Bearer offline', $request[CURLOPT_HTTPHEADER], true)
) {
    throw new RuntimeException('Incorrect barcode page request or response');
}
AddressBarcodes::getAddressBarcodes();
if ($request[CURLOPT_URL] !== $url
    || !in_array('Authorization: Bearer offline', $request[CURLOPT_HTTPHEADER], true)) {
    throw new RuntimeException('Unexpected filters in the first page request');
}

$scans = [3 => ['barcode' => 'BOX-1', 'lat' => 0, 'lng' => 0, 'scan_type' => 'QR-code']];
$response = '{"status":false}';
$status = AddressBarcodes::saveAddressBarcodes('R+1', 42, $scans);
$expected = ['route_id' => 'R+1', 'route_destination_id' => 42, 'barcodes' => array_values($scans)];
if ($request[CURLOPT_URL] !== $url
    || !in_array('Authorization: Bearer offline', $request[CURLOPT_HTTPHEADER], true) || empty($request[CURLOPT_POST])
    || !in_array('Content-Type: application/json', $request[CURLOPT_HTTPHEADER], true)
    || json_decode($request[CURLOPT_POSTFIELDS], true) !== $expected || $status !== ['status' => false]
    || Route4Me::getBaseUrl() !== 'https://example.invalid'
) {
    throw new RuntimeException('Incorrect barcode save request, response, or shared base URL');
}
