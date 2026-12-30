<?php

namespace Route4Me\V5\AvoidanceZones;

use Route4Me\Route4Me;
use Route4Me\V5\Enum\Endpoint;

class AvoidanceZones
{
    /**
     * Retrieve the account's avoidance zones, including the results list.
     */
    public static function getAvoidanceZones()
    {
        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::AVOIDANCE_ZONES,
            'method' => 'GET',
        ]);
    }
}
