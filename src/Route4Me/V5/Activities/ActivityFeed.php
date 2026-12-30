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
     *                       Supply start and end together. The API ignores either one on its own.
     *                       A route_id selects the route-specific feed, which cannot filter by
     *                       member_id, start or end.
     * @return array
     * @throws BadParam For an invalid route ID or a route with member or date filters.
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
            if (isset($options['member_id']) || isset($options['start']) || isset($options['end'])) {
                throw new BadParam('The route activity feed does not support member_id, start or end.');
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
