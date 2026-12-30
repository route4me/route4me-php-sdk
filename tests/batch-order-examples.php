<?php

namespace Route4Me;

use RuntimeException;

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
    ++$GLOBALS['transfers'];

    return json_encode($GLOBALS['fixture']);
}

function curl_getinfo($handle, $option)
{
    return 200;
}

putenv('ROUTE4ME_API_KEY=offline');
$transfers = 0;
$ids = ['order-a', 'order-b'];
$changes = ['address_alias' => 'Warehouse pickup'];
$updateArgs = array_merge(['Warehouse pickup'], $ids);
$cases = [
    ['DeleteOrders', $ids, 'POST', '/batch-delete', ['order_ids' => $ids], ['status' => true], 'Batch accepted.'],
    ['UpdateOrders', $updateArgs, 'POST', '/batch-update', ['order_ids' => $ids, 'data' => $changes],
        [['order_uuid' => $ids[0]], ['order_uuid' => $ids[1]]], 'Updated 2 orders.'],
    ['UpdateOrdersByFilter', $updateArgs, 'PUT', '/batch-update/filter', ['data' => $changes, 'filters' => ['order_ids' => $ids]],
        ['success' => 1], 'Batch accepted.'],
];
foreach ($cases as [$name, $arguments, $method, $path, $body, $fixture, $message]) {
    $argv = array_merge([$name . '.php'], $arguments);
    $before = $transfers;
    ob_start();
    require __DIR__ . '/../examples/Order_V5/Batch/' . $name . '.php';
    $output = ob_get_clean();

    $actualMethod = $request[CURLOPT_CUSTOMREQUEST] ?? (empty($request[CURLOPT_POST]) ? 'GET' : 'POST');
    if ($transfers !== $before + 1 || $actualMethod !== $method || $output !== $message . PHP_EOL
        || $request[CURLOPT_URL] !== 'https://wh.route4me.com/modules/api/v5.0/orders-platform' . $path
        || !in_array('Authorization: Bearer offline', $request[CURLOPT_HTTPHEADER], true)
        || json_decode($request[CURLOPT_POSTFIELDS], true) !== $body
        || !in_array('Content-Type: application/json', $request[CURLOPT_HTTPHEADER], true)
    ) {
        throw new RuntimeException('Incorrect batch request or output for ' . $name);
    }
}
