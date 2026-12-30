<?php

use Route4Me\V5\Orders\Orders;

require_once __DIR__ . '/cli.php';

$alias = $argv[1] ?? '';
runOrderBatch('UpdateOrdersByFilter.php ADDRESS_ALIAS ORDER_ID [ORDER_ID ...]', array_slice($argv, 2), function (Orders $orders, array $ids) use ($alias) {
    return $orders->batchUpdateByFilters([
        'filters' => ['order_ids' => $ids],
        'data' => ['address_alias' => $alias],
    ]);
});
