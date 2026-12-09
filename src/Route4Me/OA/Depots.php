<?php

namespace Route4Me\OA;

use Route4Me\Enum\Endpoint;
use Route4Me\Exception\BadParam;
use Route4Me\Route4Me;

class Depots
{
    /**
     * Get the OA depot list with optional algorithm and member filters.
     * @param array|object|null $params algo_id and member_id query parameters.
     * @return mixed Decoded depot-list response.
     */
    public function getDepots($params = null)
    {
        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::OA_DEPOTS,
            'method' => 'GET',
            'query' => Route4Me::generateRequestParameters(['algo_id', 'member_id'], $params),
            'HTTPHEADER' => 'Accept: application/json',
        ]);
    }

    /**
     * Get one OA depot by its identifier.
     * @param int|string $depotId Depot identifier.
     * @return mixed Decoded depot response.
     * @throws BadParam
     */
    public function getDepot($depotId)
    {
        if ((!is_string($depotId) && !is_int($depotId))
            || $depotId === '' || $depotId === '.' || $depotId === '..') {
            throw new BadParam('A depot identifier must be a nonempty string or integer, not a dot path segment.');
        }

        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::OA_DEPOTS . Route4Me::pathSegment($depotId),
            'method' => 'GET',
            'HTTPHEADER' => 'Accept: application/json',
        ]);
    }
}
