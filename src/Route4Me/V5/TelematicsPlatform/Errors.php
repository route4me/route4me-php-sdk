<?php

namespace Route4Me\V5\TelematicsPlatform;

use Route4Me\Route4Me;
use Route4Me\V5\Enum\Endpoint;

class Errors
{
    /**
     * Get production telematics errors using a separate API token.
     * @param string $apiToken Telematics API token.
     * @param array|object|null $params Optional page and limit query parameters.
     * @return mixed Decoded response, preserving pagination and error records.
     */
    public function getTelematicsErrors(string $apiToken, $params = null)
    {
        $query = array_merge(
            ['api_token' => $apiToken],
            Route4Me::generateRequestParameters(['page', 'limit'], $params)
        );

        // A complete per-request URL keeps token authentication separate from the account API key.
        return Route4Me::makeRequst([
            'baseUrl' => Endpoint::TELEMATICS_PRODUCTION_ERRORS . '?'
                . http_build_query($query, '', '&', PHP_QUERY_RFC3986),
            'include_api_key' => false,
            'method' => 'GET',
            'HTTPHEADER' => 'Accept: text/html',
        ]);
    }
}
