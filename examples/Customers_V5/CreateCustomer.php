<?php

namespace Route4Me;

use Route4Me\V5\Customers\Customers;

require_once __DIR__ . '/../../vendor/autoload.php';

Route4Me::setApiKey(Constants::API_KEY);
// Replace with the accountable person's member ID from your account (required).
$accountablePersonId = 123456;
$customer = (new Customers())->createCustomer([
    'name' => 'Example customer',
    'accountable_person_id' => $accountablePersonId,
    'external_id' => 'example-customer',
    'status' => 1,
]);
Route4Me::simplePrint($customer, true);
