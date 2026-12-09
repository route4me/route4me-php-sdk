<?php

namespace Route4Me\V5\Members;

use Route4Me\Route4Me;
use Route4Me\V5\Enum\Endpoint;

class MemberConfiguration
{
    /**
     * Retrieve configuration settings for the authenticated member.
     */
    public static function getSettings()
    {
        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::MEMBER_CONFIGURATION_SETTINGS,
            'method' => 'GET',
        ]);
    }
}
