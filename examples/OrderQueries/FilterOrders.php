<?php

namespace Route4Me;

require_once __DIR__ . '/cli.php';

// Criteria shape: {"limit":10,"offset":0,"filter":{"display":"unrouted"}}.
runOrderQueryExample('FilterOrders.php CRITERIA_JSON', 1, 1, static function ($args) {
    return Order::filterOrders(readOrderQueryParameters($args[0]));
});
