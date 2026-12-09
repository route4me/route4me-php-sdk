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
     * Each member's tracking list contains only positions with the exact route ID.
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
                if (($position['route_id'] ?? null) === $routeId) {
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

    /**
     * Find a route by asset query and return the original response body.
     *
     * @throws BadParam
     * @throws Route4Me\Exception\ApiError
     */
    public static function findAssetRoute(string $query): string
    {
        if ($query === '') {
            throw new BadParam('An asset query is required.');
        }

        return Route4Me\Route4Me::makeRequst([
            'url' => Endpoint::ASSET_FIND_ROUTE,
            'method' => 'GET',
            'query' => ['query' => $query],
            'return_raw' => true,
        ]);
    }
}
