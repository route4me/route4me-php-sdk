<?php

namespace Route4Me;

use InvalidArgumentException;
use Route4Me\V5\Orders\Orders;

require_once __DIR__ . '/cli.php';

// Pass '-' as the order ID to search by tracking number alone.
runOrderQueryExample('GetOrderHistory.php ORDER_ID_OR_DASH [TRACKING_NUMBER]', 1, 2, static function ($args) {
    $params = ['order_id' => $args[0] === '-' ? null : $args[0], 'tracking_number' => $args[1] ?? null];
    if (($params['order_id'] === null || $params['order_id'] === '')
        && ($params['tracking_number'] === null || $params['tracking_number'] === '')) {
        throw new InvalidArgumentException('Supply an order ID or tracking number.');
    }
    $orders = new Orders();

    return $orders->getOrderHistory($params);
});
