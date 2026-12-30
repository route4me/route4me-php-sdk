<?php

namespace Route4Me\Tracking;

use Route4Me;
use Route4Me\Enum\Endpoint;
use Route4Me\Exception\BadParam;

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
     * List members with a position on the route, in response order.
     * Each member's tracking list contains only positions with the route ID, compared case-insensitively.
     *
     * @throws BadParam
     * @throws Route4Me\Exception\ApiError
     */
    public static function getUserLocationsForRoute(string $routeId): array
    {
        if ($routeId === '') {
            throw new BadParam('A route ID is required.');
        }

        $locations = self::getUserLocations();
        $matches = [];
        foreach ((array)$locations as $location) {
            $tracking = $location['tracking'] ?? null;
            if (!is_array($tracking) || $tracking === []) {
                continue;
            }
            // The service returns either one position object or an array of positions.
            $positions = array_key_exists(0, $tracking) ? $tracking : [$tracking];
            $onRoute = [];
            foreach ($positions as $position) {
                if (is_string($position['route_id'] ?? null) && strcasecmp($position['route_id'], $routeId) === 0) {
                    $onRoute[] = $position;
                }
            }
            if ($onRoute !== []) {
                $location['tracking'] = $onRoute;
                $matches[] = $location;
            }
        }

        return $matches;
    }

}
