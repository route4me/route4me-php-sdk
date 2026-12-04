<?php

use Route4Me\V5\Orders\Orders;

require_once __DIR__ . '/cli.php';

// Delete only the orders whose IDs were supplied on the command line.
runOrderBatch('DeleteOrders.php ORDER_ID [ORDER_ID ...]', array_slice($argv, 1), function (Orders $orders, array $ids) {
    return $orders->batchDelete($ids);
});
