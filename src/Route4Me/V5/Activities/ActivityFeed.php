<?php

namespace Route4Me\V5\Activities;

use Route4Me\Exception\BadParam;
use Route4Me\Route4Me;
use Route4Me\V5\Enum\Endpoint;

class ActivityFeed
{
    /**
     * Retrieve the V5 activity feed with optional pagination and filters.
     * @param array $options Pass the previous response's next_page_cursor as start_cursor.
     *                       Other query fields are limit, activity_type, member_id, start and end.
     *                       A route_id selects the route-specific feed by path.
     * @return array
     * @throws BadParam
     * @throws \Route4Me\Exception\ApiError
     */
    public function getActivityFeed(array $options = [])
    {
        $fields = ['start_cursor', 'limit', 'activity_type', 'member_id', 'start', 'end'];
        $url = Endpoint::ACTIVITY_FEED;
        if (isset($options['route_id'])) {
            if (!is_string($options['route_id']) || trim($options['route_id']) === '') {
                throw new BadParam('A route ID must be a non-empty string.');
            }
            $url .= '/' . Route4Me::pathSegment($options['route_id']);
        }

        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => $url,
            'method' => 'GET',
            'query' => Route4Me::generateRequestParameters($fields, $options),
        ]);
    }
}
