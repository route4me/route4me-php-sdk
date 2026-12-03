<?php

namespace Route4Me\V5\Activities;

use Route4Me\Route4Me;
use Route4Me\V5\Enum\Endpoint;

class ActivityFeed
{
    /**
     * Retrieve the V5 activity feed with optional offset and limit.
     * @param array $options
     * @return array
     * @throws \Route4Me\Exception\ApiError
     */
    public function getActivityFeed(array $options = [])
    {
        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::ACTIVITY_FEED,
            'method' => 'GET',
            'query' => Route4Me::generateRequestParameters(['offset', 'limit'], $options),
        ]);
    }
}
