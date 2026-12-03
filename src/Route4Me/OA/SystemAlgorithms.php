<?php

namespace Route4Me\OA;

use Route4Me\Enum\Endpoint;
use Route4Me\Route4Me;

class SystemAlgorithms
{
    /**
     * Retrieve system algorithms, preserving the API response envelope.
     * @return array
     * @throws \Route4Me\Exception\ApiError
     */
    public function getSystemAlgorithms()
    {
        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::OA_SYSTEM_ALGOS,
            'method' => 'GET',
            'HTTPHEADER' => 'Accept: application/json',
        ]);
    }
}
