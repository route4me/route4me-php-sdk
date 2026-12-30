<?php

namespace Route4Me;

$root = realpath(dirname(__FILE__) . '/../../');
require $root . '/vendor/autoload.php';

Route4Me::setApiKey(Constants::API_KEY);

// Replace with the ID returned when your addresses were geocoded into temporary storage.
$optimizationProblemId = 'TEMPORARY_OPTIMIZATION_PROBLEM_ID';
// A true result accepts the asynchronous request; only geocoded addresses are saved.
$accepted = AddressBookLocation::saveGeocodedAddressesToDatabase($optimizationProblemId);
var_dump($accepted);
