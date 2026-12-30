<?php

namespace Route4Me;

use Route4Me\V5\Customers\Customers;

require_once __DIR__ . '/../../vendor/autoload.php';

Route4Me::setApiKey(Constants::API_KEY);
// Replace with a customer identifier from your account.
// Replace this list with every facility currently linked to that customer.
// An omitted or empty facility_ids list removes all of its facility links.
$currentFacilityIds = ['YOUR_CURRENT_FACILITY_ID'];
$customer = (new Customers())->updateCustomer('YOUR_CUSTOMER_ID', [
    'name' => 'Updated example customer',
    'status' => 0,
    'facility_ids' => $currentFacilityIds,
]);
Route4Me::simplePrint($customer, true);
