<?php

namespace Route4Me;

use Route4Me\V5\Customers\Customers;

require_once __DIR__ . '/../../vendor/autoload.php';

Route4Me::setApiKey(Constants::API_KEY);
$customer = (new Customers())->createCustomer([
    'name' => 'Example customer',
    'external_id' => 'example-customer',
    'status' => 1,
]);
Route4Me::simplePrint($customer, true);
