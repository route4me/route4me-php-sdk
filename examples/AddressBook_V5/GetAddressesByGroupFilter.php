<?php

namespace Route4Me;

use Route4Me\V5\AddressBook\AddressBookGroup;

$root = realpath(dirname(__FILE__) . '/../../');
require $root . '/vendor/autoload.php';

Route4Me::setApiKey(Constants::API_KEY);

$addresses = (new AddressBookGroup())->getAddressesByGroupFilter([
    'rules' => [
        'condition' => 'AND',
        'rules' => [
            [
                'id' => 'address_1',
                'field' => 'address_1',
                'type' => 'string',
                'input' => 'text',
                'operator' => 'contains',
                'value' => 'Louisville',
            ],
        ],
        'valid' => true,
    ],
    'fields' => ['address_id', 'address_alias', 'first_name'],
    'order_by' => [['address_1', 'desc'], ['first_name', 'asc']],
]);
Route4Me::simplePrint($addresses);
