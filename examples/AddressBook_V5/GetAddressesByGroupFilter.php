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
    'limit' => 100,
    'offset' => 0,
    'display' => 'all',
    'bounding_box' => null,
]);
Route4Me::simplePrint($addresses);
