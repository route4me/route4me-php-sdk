<?php

namespace Route4Me\V5\Routes;

use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\Route4Me;
use Route4Me\V5\Enum\Endpoint;

class DynamicInsert
{
    /**
     * Look up candidate routes for a new destination using the V5 route information server.
     * @param array|object $params scheduled_for, lat, lng, insert_mode, recommend_by,
     *     lookup_results_limit, max_increase_percent_allowed and route_ids.
     * @return mixed Complete decoded candidate-route response.
     * @throws BadParam
     * @throws ApiError
     */
    public function lookForNewDestination($params)
    {
        if (!is_array($params) && !is_object($params)) {
            throw new BadParam('Destination lookup criteria must be an array or object.');
        }
        $fields = [
            'scheduled_for', 'lat', 'lng', 'insert_mode', 'recommend_by',
            'lookup_results_limit', 'max_increase_percent_allowed', 'route_ids',
        ];
        $body = ['route_info_server' => 'v5'] + Route4Me::generateRequestParameters($fields, $params);

        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::RoutesLookupForNewDestination,
            'method' => 'POST',
            'body' => $body,
            'HTTPHEADERS' => ['Content-Type: application/json', 'Accept: application/json'],
        ]);
    }
}
