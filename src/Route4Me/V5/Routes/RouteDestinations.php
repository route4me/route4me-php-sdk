<?php

namespace Route4Me\V5\Routes;

use Route4Me\Exception\BadParam;
use Route4Me\Route4Me;
use Route4Me\V5\Enum\Endpoint;

class RouteDestinations
{
    /**
     * Update one destination's visited state using the published V5 request.
     *
     * @param array|object $params route_id, route_destination_id, is_visited
     *     (boolean), lat and lng (numbers). All five fields are required.
     * @return mixed Complete decoded destination response.
     * @throws BadParam
     * @throws \Route4Me\Exception\ApiError
     */
    public function updateVisitedStatus($params)
    {
        $fields = ['route_id', 'route_destination_id', 'is_visited', 'lat', 'lng'];
        $body = Route4Me::generateRequestParameters($fields, $params);
        if (count($body) !== count($fields)) {
            throw new BadParam('Supply route_id, route_destination_id, is_visited, lat and lng.');
        }
        $body['route_id'] = $this->identifier($body['route_id']);
        $body['route_destination_id'] = $this->identifier($body['route_destination_id']);
        if (!is_bool($body['is_visited'])) {
            throw new BadParam('is_visited must be a boolean.');
        }
        foreach (['lat', 'lng'] as $coordinate) {
            $value = $body[$coordinate];
            if ((!is_int($value) && !is_float($value)) || !is_finite((float)$value)) {
                throw new BadParam('lat and lng must be finite numbers.');
            }
        }

        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::ROUTE_DESTINATIONS,
            'method' => 'PUT',
            'HTTPHEADER' => 'Content-Type: application/json',
            'body' => $body,
        ]);
    }

    /**
     * Delete one destination by its ID, retaining the complete response.
     *
     * @param int|string $destinationId Route destination identifier.
     * @return mixed Complete decoded destination response or no-content result.
     * @throws BadParam
     * @throws \Route4Me\Exception\ApiError
     */
    public function delete($destinationId)
    {
        $destinationId = $this->identifier($destinationId);

        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::ROUTE_DESTINATIONS . '/' . rawurlencode((string)$destinationId),
            'method' => 'DELETE',
        ]);
    }

    private function identifier($value)
    {
        if ((!is_string($value) && !is_int($value)) || trim((string)$value) === ''
            || $value === '.' || $value === '..') {
            throw new BadParam('A nonempty route or destination identifier is required.');
        }

        return $value;
    }
}
