<?php

namespace Route4Me\V5\Routes;

use Route4Me\Exception\BadParam;
use Route4Me\Route4Me;
use Route4Me\V5\Enum\Endpoint;

class RouteBreaks
{
    /**
     * Insert break definitions containing type, duration and params for the supplied routes.
     */
    public static function insert(array $routeIds, array $breaks, bool $replaceExisting = false)
    {
        if (!$routeIds || !$breaks) {
            throw new BadParam('Supply at least one route ID and one break.');
        }
        foreach ($routeIds as $id) {
            if (!is_string($id) || trim($id) === '') {
                throw new BadParam('Route IDs must be nonempty strings.');
            }
        }

        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::ROUTE_BREAKS,
            'method' => 'POST',
            'HTTPHEADER' => 'Content-Type: application/json',
            'body' => [
                'route_id' => array_values($routeIds),
                'breaks' => array_values($breaks),
                'replace_existing_breaks' => $replaceExisting,
            ],
        ]);
    }
}
