<?php

namespace Route4Me\V5\AddressBarcodes;

use Route4Me\Route4Me;
use Route4Me\V5\Enum\Endpoint;

class AddressBarcodes
{
    /**
     * Get a page of barcode scans using route_id, route_destination_id, limit, or cursor.
     */
    public static function getAddressBarcodes(array $params = [])
    {
        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::ADDRESS_BARCODES,
            'method' => 'GET',
            'query' => Route4Me::generateRequestParameters(['route_id', 'route_destination_id', 'limit', 'cursor'], $params),
        ]);
    }

    /**
     * Save barcode scans for one route destination and return the API response.
     */
    public static function saveAddressBarcodes(string $routeId, int $routeDestinationId, array $barcodes)
    {
        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::ADDRESS_BARCODES,
            'method' => 'POST',
            'HTTPHEADER' => 'Content-Type: application/json',
            'body' => [
                'route_id' => $routeId,
                'route_destination_id' => $routeDestinationId,
                'barcodes' => array_values($barcodes),
            ],
        ]);
    }
}
