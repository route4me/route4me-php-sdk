<?php

namespace Route4Me\OA;

use Route4Me\Enum\Endpoint;
use Route4Me\Exception\BadParam;
use Route4Me\Route4Me;

class ReportSettings
{
    /**
     * Retrieve OA report settings for an explicit user ID.
     * @param int|string $userId User identifier, sent as user_id in the query.
     * @return mixed Complete decoded settings response.
     * @throws BadParam
     */
    public function getReportSettings($userId)
    {
        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::OA_REPORT_SETTINGS,
            'method' => 'GET',
            'query' => ['user_id' => $this->userId($userId)],
            'HTTPHEADER' => 'Accept: application/json',
        ]);
    }

    /**
     * Create report settings using user_id, description and a settings object.
     * settings.member_id is independent of the top-level user_id; it is never
     * inferred or copied from that field. All numeric settings retain their values.
     * @return mixed Complete decoded creation response.
     * @throws BadParam
     */
    public function createReportSettings(array $params)
    {
        $body = ['user_id' => $this->userId($params['user_id'] ?? null)];
        if (isset($params['description'])) {
            $body['description'] = $params['description'];
        }
        if (isset($params['settings'])) {
            if (!is_array($params['settings']) && !is_object($params['settings'])) {
                throw new BadParam('Report settings must be an array or object.');
            }
            $fields = [
                'cost_per_accident', 'accidents_per_million_miles', 'resource_base_pay',
                'service_time_per_hour', 'miles_per_gallon', 'drive_time_per_hour',
                'metric_tons_of_co2_per_mile', 'member_id', 'stop_cost',
                'operating_cost_mile', 'gallon_fuel_cost',
            ];
            $body['settings'] = (object)Route4Me::generateRequestParameters($fields, $params['settings']);
        }

        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::OA_REPORT_SETTINGS,
            'method' => 'POST',
            'body' => $body,
            'HTTPHEADER' => 'Content-Type: application/json',
            'HTTPHEADERS' => ['Accept: application/json'],
        ]);
    }

    /**
     * Delete report settings for an explicit user ID.
     * @param int|string $userId User identifier, sent as user_id in the query.
     * @return mixed Complete decoded deletion response or the no-content result.
     * @throws BadParam
     */
    public function deleteReportSettings($userId)
    {
        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::OA_REPORT_SETTINGS,
            'method' => 'DELETE',
            'query' => ['user_id' => $this->userId($userId)],
            'HTTPHEADER' => 'Accept: application/json',
        ]);
    }

    private function userId($userId)
    {
        if ((!is_string($userId) && !is_int($userId)) || trim((string)$userId) === '') {
            throw new BadParam('An OA user ID must be a nonempty string or integer.');
        }

        return $userId;
    }
}
