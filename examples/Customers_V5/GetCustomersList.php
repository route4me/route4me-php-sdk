<?php

namespace Route4Me;

use Route4Me\V5\Customers\Customers;

$root = realpath(dirname(__FILE__) . '/../../');
require $root . '/vendor/autoload.php';

Route4Me::setApiKey(Constants::API_KEY);

$customers = (new Customers())->getCustomersList([
    'filters' => ['search_query' => 'Example customer', 'status' => [1]],
    'page' => 1,
    'per_page' => 20,
    'fields' => ['customer_id', 'name', 'status'],
]);
Route4Me::simplePrint($customers);
