<?php

namespace Route4Me\V5\Vehicles;

use Route4Me\Exception\BadParam;
use Route4Me\Route4Me;
use Route4Me\V5\Enum\Endpoint;

/**
 * Vehicle capacity profiles, including complete pagination and response envelopes.
 */
class CapacityProfiles
{
    /**
     * @param array|object $params page, per_page, order_by and filters query fields.
     *     Array and object filters such as ['search_query' => 'van'] are sent as one JSON string.
     *     Use nested field/direction pairs for order_by.
     * @return mixed Complete decoded response.
     */
    public function getCapacityProfiles($params = [])
    {
        $query = Route4Me::generateRequestParameters(
            ['page', 'per_page', 'order_by', 'filters'],
            $params
        );
        if (isset($query['filters']) && (is_array($query['filters']) || is_object($query['filters']))) {
            $query['filters'] = json_encode($query['filters'], JSON_THROW_ON_ERROR);
        }

        return $this->request('', 'GET', $query);
    }

    public function getCapacityProfile($profileId)
    {
        return $this->request('/' . $this->profileId($profileId), 'GET');
    }

    /**
     * @param array|object $params Capacity profile fields.
     */
    public function createCapacityProfile($params)
    {
        return $this->request('', 'POST', [], $this->body($params));
    }

    /**
     * @param array|object $params Capacity profile fields to update.
     */
    public function updateCapacityProfile($profileId, $params)
    {
        return $this->request('/' . $this->profileId($profileId), 'PATCH', [], $this->body($params));
    }

    public function deleteCapacityProfile($profileId)
    {
        return $this->request('/' . $this->profileId($profileId), 'DELETE');
    }

    private function profileId($profileId)
    {
        if ((!is_int($profileId) && !is_string($profileId)) || !preg_match('/^[1-9][0-9]*$/D', (string)$profileId)) {
            throw new BadParam('A positive vehicle capacity profile ID is required.');
        }

        return Route4Me::pathSegment($profileId);
    }

    private function body($params)
    {
        if (!is_array($params) && !is_object($params)) {
            throw new BadParam('Capacity profile fields must be an array or object.');
        }
        $fields = [
            'vehicle_capacity_profile_id', 'root_member_id', 'name', 'max_volume',
            'max_weight', 'max_items_number', 'max_revenue', 'deleted_at', 'created_at',
            'updated_at', 'max_volume_unit', 'max_weight_unit',
        ];

        return (object)array_intersect_key((array)$params, array_flip($fields));
    }

    private function request($path, $method, array $query = [], $body = null)
    {
        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::VehicleCapacityProfiles . $path,
            'method' => $method,
            'query' => $query,
            'body' => $body,
            'HTTPHEADERS' => ['Content-Type: application/json', 'Accept: application/json'],
        ]);
    }
}
