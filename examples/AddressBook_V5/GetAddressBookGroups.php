<?php

namespace Route4Me;

use Route4Me\V5\AddressBook\AddressBookGroup;

$root = realpath(dirname(__FILE__) . '/../../');
require $root . '/vendor/autoload.php';

Route4Me::setApiKey(Constants::API_KEY);

$groups = (new AddressBookGroup())->getAddressBookGroups();
Route4Me::simplePrint($groups);
