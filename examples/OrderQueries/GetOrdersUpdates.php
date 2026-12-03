<?php

namespace Route4Me;

use InvalidArgumentException;

require_once __DIR__ . '/cli.php';

runOrderQueryExample('GetOrdersUpdates.php LAST_KNOWN_TIMESTAMP', 1, 1, static function ($args) {
    if (!ctype_digit($args[0])) {
        throw new InvalidArgumentException('The timestamp must contain nonnegative Unix seconds.');
    }

    return Order::getOrdersUpdates(['last_known_ts' => $args[0]]);
});
