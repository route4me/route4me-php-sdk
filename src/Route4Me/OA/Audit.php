<?php

namespace Route4Me\OA;

use Route4Me\Enum\Endpoint;
use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\Route4Me;

class Audit
{
    /**
     * Get detected routes for an OA member.
     *
     * @param int|string $memberId Member identifier.
     * @param array $params Optional timestamp_from and timestamp_to query filters.
     * @return mixed Decoded audit response.
     * @throws ApiError
     * @throws BadParam
     */
    public function getDetectedRoutes($memberId, array $params = [])
    {
        $url = str_replace('{member_id}', self::encodeIdentifier($memberId), Endpoint::OA_DETECTED_ROUTES);

        return self::request($url, $params);
    }

    /**
     * Get one detected route for an OA member.
     *
     * @param int|string $memberId Member identifier.
     * @param int|string $internalRouteId Internal detected-route identifier.
     * @param array $params Optional timestamp_from and timestamp_to query filters.
     * @return mixed Decoded audit response.
     * @throws ApiError
     * @throws BadParam
     */
    public function getDetectedRoute($memberId, $internalRouteId, array $params = [])
    {
        $url = str_replace('{member_id}', self::encodeIdentifier($memberId), Endpoint::OA_DETECTED_ROUTES);
        $url .= '/' . self::encodeIdentifier($internalRouteId);

        return self::request($url, $params);
    }

    private static function encodeIdentifier($identifier)
    {
        if ((!is_string($identifier) && !is_int($identifier))
            || $identifier === '' || $identifier === '.' || $identifier === '..') {
            throw new BadParam('An audit identifier must be a nonempty string or integer, not a dot path segment.');
        }

        return Route4Me::pathSegment($identifier);
    }

    private static function request($url, array $params)
    {
        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => $url,
            'method' => 'GET',
            'query' => Route4Me::generateRequestParameters(['timestamp_from', 'timestamp_to'], $params),
            'HTTPHEADER' => 'Accept: application/json',
        ]);
    }
}
