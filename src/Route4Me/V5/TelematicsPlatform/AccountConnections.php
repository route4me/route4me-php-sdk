<?php

namespace Route4Me\V5\TelematicsPlatform;

use Route4Me\Exception\BadParam;
use Route4Me\Route4Me;
use Route4Me\V5\Enum\Endpoint;

class AccountConnections
{
    /**
     * List connections through the V5 account API, preserving the decoded response.
     * Optional filters are connection_token (string), page (integer >= 1), and
     * per_page (integer from 1 to 100). Omitted filters have no SDK defaults.
     * @param array|object|null $params
     * @throws BadParam
     * @throws \Route4Me\Exception\ApiError
     */
    public function getConnections($params = null)
    {
        if ($params !== null && !is_array($params) && !is_object($params)) {
            throw new BadParam('Connection filters must be an array or object.');
        }
        $query = Route4Me::generateRequestParameters(['connection_token', 'page', 'per_page'], $params);
        if (isset($query['connection_token']) && !is_string($query['connection_token'])) {
            throw new BadParam('connection_token must be a string.');
        }
        foreach (['page', 'per_page'] as $field) {
            if (isset($query[$field]) && (!is_int($query[$field]) || $query[$field] < 1
                || ($field === 'per_page' && $query[$field] > 100))) {
                throw new BadParam('page must be a positive integer and per_page must be between 1 and 100.');
            }
        }

        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::TELEMATICS_ACCOUNT_CONNECTIONS,
            'method' => 'GET',
            'query' => $query,
            'HTTPHEADER' => 'Accept: application/json',
        ]);
    }
}
