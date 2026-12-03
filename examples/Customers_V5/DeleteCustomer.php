<?php

namespace Route4Me;

use Route4Me\V5\Customers\Customers;

require_once __DIR__ . '/../../vendor/autoload.php';

Route4Me::setApiKey(Constants::API_KEY);
// Replace with the customer identifier you intend to delete.
$result = (new Customers())->deleteCustomer('YOUR_CUSTOMER_ID');
if ($result === true) {
    echo 'Customer deleted.' . PHP_EOL;
} else {
    Route4Me::simplePrint($result, true);
}
