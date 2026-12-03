<?php

namespace Route4Me;

use Route4Me\V5\Orders\Orders;

require_once __DIR__ . '/cli.php';

// This reads the archive. Criteria shape: {"cursor":"","per_page":10}.
runOrderQueryExample('GetArchivedOrders.php CRITERIA_JSON', 1, 1, static function ($args) {
    $orders = new Orders();

    return $orders->getArchivedOrders(readOrderQueryParameters($args[0]));
});
