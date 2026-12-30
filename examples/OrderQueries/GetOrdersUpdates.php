<?php

namespace Route4Me;

use InvalidArgumentException;

require_once __DIR__ . '/cli.php';

runOrderQueryExample('GetOrdersUpdates.php LAST_KNOWN_TIMESTAMP [CURSOR [LIMIT]]', 1, 3, static function ($args) {
    if (!ctype_digit($args[0])) {
        throw new InvalidArgumentException('The timestamp must contain nonnegative Unix seconds.');
    }

    $params = ['last_known_ts' => $args[0]];
    if (isset($args[1])) {
        $params['cursor'] = $args[1];
    }
    if (isset($args[2])) {
        if (!ctype_digit($args[2])) {
            throw new InvalidArgumentException('The limit must be a nonnegative integer.');
        }
        $params['limit'] = (int)$args[2];
    }

    return Order::getOrdersUpdates($params);
});
