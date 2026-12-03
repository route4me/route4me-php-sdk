<?php

namespace Route4Me\OA;

use Route4Me\Enum\Endpoint;
use Route4Me\Route4Me;

class Vendors
{
    /**
     * Retrieve the OA vendor list, preserving the API response envelope.
     * @return array
     * @throws \Route4Me\Exception\ApiError
     */
    public function getVendors()
    {
        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::OA_VENDORS,
            'method' => 'GET',
            'HTTPHEADER' => 'Accept: application/json',
        ]);
    }
}
