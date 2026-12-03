<?php

namespace Route4Me\V5\Members;

use Route4Me\Route4Me;
use Route4Me\V5\Enum\Endpoint;

class AuthHistory
{
    /**
     * Get the authenticated member's API capabilities and preferences.
     */
    public static function getApiConfig()
    {
        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::AUTH_HISTORY_API_CONFIG,
            'method' => 'GET',
        ]);
    }
}
