<?php

namespace Route4Me\Tracking;

use Route4Me;
use Route4Me\Enum\Endpoint;

class Track extends Route4Me\Common
{
    public function __construct()
    {
        Route4Me\Route4Me::setBaseUrl(Endpoint::BASE_URL);
    }

    public static function set(TrackSetParams $params)
    {
        $allQueryFields = Route4Me\Route4Me::getObjectProperties(new TrackSetParams(), ['tx_id']);

        $json = Route4Me\Route4Me::makeRequst([
            'url' => Endpoint::TRACK_SET,
            'method' => 'GET',
            'query' => Route4Me\Route4Me::generateRequestParameters($allQueryFields, $params),
        ]);

        return $json;
    }

    public static function getUserLocations($query = null)
    {
        $json = Route4Me\Route4Me::makeRequst([
            'url' => Endpoint::USER_LOCATION,
            'method' => 'GET',
            'query' => isset($query) ? ['query' => $query] : null,
        ]);

        return $json;
    }

    /**
     * Record a GPS track point with a POST request and query parameters.
     * @param array $params Fields: member_id, route_id, course, speed, lat, lng,
     *                      device_type and device_guid.
     * @return mixed Decoded tracking response.
     * @throws \Route4Me\Exception\ApiError
     */
    public static function createRouteTracking(array $params)
    {
        $allQueryFields = ['member_id', 'route_id', 'course', 'speed', 'lat', 'lng', 'device_type', 'device_guid'];
        $query = Route4Me\Route4Me::generateRequestParameters($allQueryFields, $params);
        $query['frm'] = 'JSON';

        return Route4Me\Route4Me::makeRequst([
            'baseUrl' => Endpoint::BASE_URL,
            'url' => Endpoint::TRACK_SET,
            'method' => 'POST',
            'query' => $query,
        ]);
    }
}
