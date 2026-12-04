<?php

namespace Route4Me\V5\TelematicsPlatform;

use Route4Me\Exception\BadParam;
use Route4Me\Route4Me;
use Route4Me\V5\Enum\Endpoint;

class Registration
{
    /**
     * Register a virtual vendor account and return its registration response.
     */
    public static function registerVirtualAccount(int $memberId)
    {
        if ($memberId < 1) {
            throw new BadParam('Supply a positive member ID.');
        }

        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::TELEMATICS_REGISTER_VENDOR,
            'query' => ['member_id' => $memberId, 'is_virtual' => 'true'],
            'HTTPHEADER' => 'Accept: text/html',
        ]);
    }
}
