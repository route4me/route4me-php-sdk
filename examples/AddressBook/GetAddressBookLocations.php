<?php

namespace Route4Me;

$root = realpath(dirname(__FILE__) . '/../../');
require $root . '/vendor/autoload.php';

Route4Me::setApiKey(Constants::API_KEY);

$contacts = AddressBookLocation::getAddressBookLocations();
Route4Me::simplePrint($contacts);
