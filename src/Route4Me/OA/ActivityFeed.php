<?php

namespace Route4Me\OA;

use Route4Me\Exception\BadParam;
use Route4Me\Route4Me;

class ActivityFeed
{
    private const BASE_URL = 'https://oa.route4me.com/api/v1/feed';

    /**
     * Read OA events using an explicit Route4Me-user key in x-original-api-key.
     * @param string $originalApiKey Route4Me API key for this OA call only.
     * @param array $params Optional from_ts, trim_ts, offset, limit, type and hidden filters.
     * @return mixed Complete decoded response, including data and metadata.
     * @throws BadParam
     * @throws \Route4Me\Exception\ApiError
     */
    public function getActivityFeed(string $originalApiKey, array $params = [])
    {
        $query = Route4Me::generateRequestParameters(['from_ts', 'trim_ts', 'offset', 'limit', 'type', 'hidden'], $params);
        foreach (['from_ts', 'trim_ts', 'offset', 'limit'] as $field) {
            if (isset($query[$field]) && !is_int($query[$field])) {
                throw new BadParam('OA timestamps and pagination filters must be integers.');
            }
        }
        if (isset($query['type']) && !is_string($query['type'])) {
            throw new BadParam('The OA activity type must be a string.');
        }
        if (isset($query['hidden']) && !is_bool($query['hidden'])) {
            throw new BadParam('The hidden filter must be a boolean.');
        }

        return $this->request('/all', $originalApiKey, $query);
    }

    /**
     * Read one OA event. This does not hide or unhide the event.
     * @param string $originalApiKey Route4Me API key for this OA call only.
     * @param string $eventId Event identifier, encoded as one path segment.
     * @return mixed Complete decoded response, including data and metadata.
     * @throws BadParam
     * @throws \Route4Me\Exception\ApiError
     */
    public function getActivityEvent(string $originalApiKey, string $eventId)
    {
        if (trim($eventId) === '') {
            throw new BadParam('An OA activity event ID is required.');
        }

        return $this->request('/event/' . Route4Me::pathSegment($eventId), $originalApiKey);
    }

    private function request(string $path, string $originalApiKey, array $query = [])
    {
        if ($originalApiKey === '' || preg_match('/[\x00-\x20\x7F]/', $originalApiKey)) {
            throw new BadParam('A valid Route4Me API key for OA is required.');
        }

        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => self::BASE_URL . $path,
            'method' => 'GET',
            'query' => $query,
            'include_api_key' => false,
            'follow_redirects' => false,
            'HTTPHEADERS' => ['Accept: application/json', 'x-original-api-key: ' . $originalApiKey],
        ]);
    }
}
