<?php

namespace Route4Me\V5\Activities;

use Route4Me\Route4Me;
use Route4Me\V5\Enum\Endpoint;

class ActivityFeed
{
    /**
     * Retrieve the V5 activity feed with optional pagination and filters.
     * @param array $options Supports offset, limit, query (activity message search),
     *                       route_id, activity_type, member_id, team, start and end.
     * @return array
     * @throws \Route4Me\Exception\ApiError
     */
    public function getActivityFeed(array $options = [])
    {
        $fields = ['offset', 'limit', 'query', 'route_id', 'activity_type', 'member_id', 'team', 'start', 'end'];
        $query = Route4Me::generateRequestParameters($fields, $options);
        if (is_bool($query['team'] ?? null)) {
            $query['team'] = $query['team'] ? 'true' : 'false';
        }

        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::ACTIVITY_FEED,
            'method' => 'GET',
            'query' => $query,
        ]);
    }
}
