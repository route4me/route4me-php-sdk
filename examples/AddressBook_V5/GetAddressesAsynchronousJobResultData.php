<?php

namespace Route4Me;

use Route4Me\Exception\ApiError;
use Route4Me\V5\AddressBook\AddressBook;

$root = realpath(dirname(__FILE__) . '/../../');
require $root . '/vendor/autoload.php';

Route4Me::setApiKey(Constants::API_KEY);

try {
    $addressBook = new AddressBook();
    $jobId = 'YOUR_JOB_ID';

    // Preserve the complete decoded response, including any fields beside status.
    $result = $addressBook->getAddressesAsynchronousJobResultData($jobId);
    print_r($result);
} catch (ApiError $error) {
    echo $error->getCode() . PHP_EOL;
    echo $error->getMessage() . PHP_EOL;
}
