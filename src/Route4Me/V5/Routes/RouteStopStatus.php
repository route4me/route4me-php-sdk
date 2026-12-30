<?php

namespace Route4Me\V5\Routes;

use Route4Me\Exception\BadParam;
use Route4Me\Route4Me;
use Route4Me\V5\Enum\Endpoint;

class RouteStopStatus
{
    /**
     * Set the status on one or more route destination IDs.
     */
    public static function update(array $destinationIds, string $status)
    {
        if (!$destinationIds || !in_array($status, ['Skipped', 'Completed', 'Failed', 'Empty'], true)) {
            throw new BadParam('Supply destination IDs and a supported stop status.');
        }
        foreach ($destinationIds as $destinationId) {
            if (!is_int($destinationId) || $destinationId < 1) {
                throw new BadParam('Destination IDs must be positive integers.');
            }
        }

        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::ROUTE_STOP_STATUS,
            'method' => 'POST',
            'HTTPHEADER' => 'Content-Type: application/json',
            'body' => ['destination_ids' => array_values($destinationIds), 'status' => $status],
        ]);
    }
}
