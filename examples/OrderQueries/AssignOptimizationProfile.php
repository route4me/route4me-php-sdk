<?php

namespace Route4Me;

use Route4Me\V5\Orders\Orders;

require_once __DIR__ . '/cli.php';

// This changes the profile assigned to the explicitly supplied order group.
runOrderQueryExample('AssignOptimizationProfile.php PROFILE_ID GROUP_ID', 2, 2, static function ($args) {
    $orders = new Orders();

    return $orders->assignOptimizationProfile($args[0], $args[1]);
});
