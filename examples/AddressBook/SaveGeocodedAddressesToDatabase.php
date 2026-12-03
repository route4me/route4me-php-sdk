<?php

namespace Route4Me;

$root = realpath(dirname(__FILE__) . '/../../');
require $root . '/vendor/autoload.php';

Route4Me::setApiKey(Constants::API_KEY);

// Replace with the ID returned when your addresses were geocoded into temporary storage.
$optimizationProblemId = 'TEMPORARY_OPTIMIZATION_PROBLEM_ID';
$saved = AddressBookLocation::saveGeocodedAddressesToDatabase($optimizationProblemId);
var_dump($saved);
