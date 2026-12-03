<?php

namespace Route4Me;

use Route4Me\V5\Customers\Customers;

require_once __DIR__ . '/../../vendor/autoload.php';

Route4Me::setApiKey(Constants::API_KEY);
// Replace with a customer identifier from your account.
$customer = (new Customers())->updateCustomer('YOUR_CUSTOMER_ID', [
    'name' => 'Updated example customer',
    'status' => 0,
]);
Route4Me::simplePrint($customer, true);
