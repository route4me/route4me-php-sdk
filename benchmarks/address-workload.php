<?php

use Route4Me\Address;
use Route4Me\Route4Me;

// Shared stage loops only: loading this file never collects a performance sample.
function runAddressBatchStage(string $stage, array $input, array $fields) : array
{
    $output = [];
    if ($stage === 'hydrate') {
        foreach ($input as $row) {
            $output[] = Address::fromArray($row);
        }
    } else {
        foreach ($input as $row) {
            $output[] = Route4Me::generateRequestParameters($fields, $row);
        }
    }

    return $output;
}
