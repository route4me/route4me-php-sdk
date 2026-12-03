<?php

namespace Route4Me;

use Route4Me\Members\Member;

$root = realpath(dirname(__FILE__) . '/../../');
require $root . '/vendor/autoload.php';

// Example refers to the process of getting of a member's capabilities.

// Set the api key in the Route4me class
Route4Me::setApiKey(Constants::API_KEY);

$member = new Member();

$memberCapabalities = Member::getMemberCapabilities();

Route4Me::simplePrint($memberCapabalities);
