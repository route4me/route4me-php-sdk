<?php

namespace Route4Me\V5\Routes;

use Route4Me\Route4Me;
use Route4Me\V5\Enum\Endpoint;

class RouteStatus
{
    /**
     * Retrieve the current operational status of a route.
     * @return array
     * @throws \Route4Me\Exception\ApiError
     */
    public function getRouteStatus(string $routeId)
    {
        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::ROUTE_STATUS . '/' . Route4Me::pathSegment($routeId),
            'method' => 'GET',
        ]);
    }

    /**
     * Retrieve status history with optional order_by, start and end filters.
     * @return array
     * @throws \Route4Me\Exception\ApiError
     */
    public function getRouteStatusHistory(string $routeId, array $options = [])
    {
        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::ROUTE_STATUS . '/' . Route4Me::pathSegment($routeId) . '/history',
            'method' => 'GET',
            'query' => Route4Me::generateRequestParameters(['order_by', 'start', 'end'], $options),
        ]);
    }

    /**
     * Request a rollback to the route's previous status when permitted by the API.
     * @return array
     * @throws \Route4Me\Exception\ApiError
     */
    public function rollbackRouteStatus(string $routeId)
    {
        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::ROUTE_STATUS . '/' . Route4Me::pathSegment($routeId) . '/rollback',
            'method' => 'GET',
        ]);
    }

    /**
     * Update a route using status, lat, lng and event_timestamp fields.
     * For status canceled, supply exactly one of reason or reason_code.
     * These cancellation fields must not be supplied for other statuses.
     * @return array
     * @throws \Route4Me\Exception\ApiError
     */
    public function updateRouteStatus(string $routeId, array $params)
    {
        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::ROUTE_STATUS . '/' . Route4Me::pathSegment($routeId),
            'method' => 'POST',
            'body' => (object)Route4Me::generateRequestParameters(['status', 'lat', 'lng', 'event_timestamp', 'reason', 'reason_code'], $params),
            'HTTPHEADER' => 'Content-Type: application/json',
        ]);
    }

    /**
     * Store a planned status for the specified route IDs.
     * @return array
     * @throws \Route4Me\Exception\ApiError
     */
    public function setPlannedRouteStatus(array $routeIds)
    {
        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::ROUTE_STATUS . '/planned',
            'method' => 'POST',
            'body' => ['route_ids' => array_values($routeIds)],
            'HTTPHEADER' => 'Content-Type: application/json',
        ]);
    }
}
