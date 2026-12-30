<?php

namespace Route4Me;

use Route4Me\V5\Orders\Orders;

require_once __DIR__ . '/cli.php';

// Criteria shape: {"filters":{"scheduled_for_range":["2026-01-01","2026-01-02"],"statuses":[2,15,19]},"page":1,"per_page":20}.
runOrderQueryExample('GetOrderGroups.php CRITERIA_JSON', 1, 1, static function ($args) {
    $orders = new Orders();

    return $orders->getOrderGroups(readOrderQueryParameters($args[0]));
});
