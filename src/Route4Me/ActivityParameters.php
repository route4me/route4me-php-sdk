<?php

namespace Route4Me;

use Route4Me\Enum\Endpoint;

class ActivityParameters extends Common
{
    public $route_id;
    public $device_id;
    public $member_id;
    public $team;
    public $limit;
    public $offset;
    public $start;
    public $end;
    public $activity_type;
    public $activity_message;

    public $activity_id;
    public $activity_timestamp;
    public $route_destination_id;
    public $note_id;
    public $member;
    public $note_type;
    public $note_contents;
    public $route_name;
    public $note_file;
    public $destination_name;
    public $destination_alias;

    public function __construct()
    {
        Route4Me::setBaseUrl(Endpoint::BASE_URL);
    }

    /*
     * Get all the activities limited by query parameters.
     */
    public static function getActivities($params)
    {
        $allQueryFields = ['route_id', 'team', 'limit', 'offset', 'start', 'member_id'];

        $activity = Route4Me::makeRequst([
            'url' => Endpoint::GET_ACTIVITIES,
            'method' => 'GET',
            'query' => Route4Me::generateRequestParameters($allQueryFields, $params),
        ]);

        return $activity;
    }

    /*
     * Returns the activity feed.
     */
    public static function searchActivities($params)
    {
        $allQueryFields = ['route_id', 'limit', 'offset', 'activity_type'];

        $activity = Route4Me::makeRequst([
            'url' => Endpoint::GET_ACTIVITIES,
            'method' => 'GET',
            'query' => Route4Me::generateRequestParameters($allQueryFields, $params),
        ]);

        return $activity;
    }

    /**
     * Retrieve the V4 activity feed, optionally filtered by route and activity type.
     *
     * @param array|object|null $params Query fields: route_id, activity_type, limit, offset.
     * @return mixed Decoded API response.
     * @throws Exception\ApiError
     */
    public static function getActivityFeed($params = null)
    {
        $allQueryFields = ['route_id', 'activity_type', 'limit', 'offset'];

        return Route4Me::makeRequst([
            'url' => Endpoint::ACTIVITY_FEED,
            'method' => 'GET',
            'query' => Route4Me::generateRequestParameters($allQueryFields, $params),
        ]);
    }

    /*
     * Creates a user's activity by sending a custom message to the activity stream.
     */
    public static function sendUserMessage($params)
    {
        $allBodyFields = ['activity_type', 'activity_message', 'route_id'];

        $result = Route4Me::makeRequst([
            'url' => Endpoint::ACTIVITY_FEED,
            'method' => 'POST',
            'body' => Route4Me::generateRequestParameters($allBodyFields, $params),
        ]);

        return $result;
    }
}
