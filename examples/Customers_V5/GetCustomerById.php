<?php

namespace Route4Me;

use Route4Me\V5\Customers\Customers;

require_once __DIR__ . '/../../vendor/autoload.php';

Route4Me::setApiKey(Constants::API_KEY);
// Replace with a customer identifier from your account.
$customer = (new Customers())->getCustomerById('YOUR_CUSTOMER_ID');
Route4Me::simplePrint($customer, true);
