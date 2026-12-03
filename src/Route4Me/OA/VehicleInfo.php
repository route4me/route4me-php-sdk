<?php

namespace Route4Me\OA;

use Route4Me\Enum\Endpoint;
use Route4Me\Route4Me;

class VehicleInfo
{
    /**
     * Read an OA telematics vehicle page, including its metadata.
     */
    public static function getAll(int $limit)
    {
        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::OA_VEHICLE_INFO,
            'HTTPHEADER' => 'Accept: application/json',
            'query' => ['limit' => $limit],
        ]);
    }
}
