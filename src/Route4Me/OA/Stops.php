<?php

namespace Route4Me\OA;

use Route4Me\Enum\Endpoint;
use Route4Me\Exception\BadParam;
use Route4Me\Route4Me;

class Stops
{
    /**
     * Detect stops from an ordered OA trace and the supplied detection settings.
     */
    public static function detect(array $trace, float $maxDistance, float $vehicleMedianInt)
    {
        if (!$trace) {
            throw new BadParam('Supply a trace for stop detection.');
        }

        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::OA_DETECT_STOPS,
            'method' => 'POST',
            'HTTPHEADER' => 'Content-Type: application/json',
            'HTTPHEADERS' => ['Accept: application/json'],
            'body' => [
                'trace' => array_values($trace),
                'max_distance' => $maxDistance,
                'vehicle_median_int' => $vehicleMedianInt,
            ],
        ]);
    }
}
