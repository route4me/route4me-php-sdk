<?php

namespace Route4Me\V5\OptimizationProfiles;

use InvalidArgumentException;
use Route4Me\Route4Me;
use Route4Me\V5\Enum\Endpoint;

/**
 * Optimization profile requests with complete decoded response envelopes.
 */
class OptimizationProfiles
{
    private const PROFILE_FIELDS = [
        'profile_name', 'is_default', 'append_date_to_route_name', 'driver_id', 'vehicle_id',
        'avoid_highways', 'avoid_tolls', 'avoidance_zones_enabled', 'avoidance_zones_ids',
        'break_profile_id',
        'bundling_settings_is_enabled', 'bundling_settings_mode', 'bundling_settings_mode_params',
        'bundling_settings_items_mode', 'bundling_settings_items_mode_params',
        'bundling_settings_first_item_mode', 'bundling_settings_first_item_mode_params',
        'bundling_settings_merge_mode', 'multidepot_enabled', 'depot_id', 'depot_title',
        'depot_latitude', 'depot_longitude', 'facility_id', 'ignore_time_windows',
        'max_distance', 'max_distance_between_destinations', 'max_pieces', 'max_revenue',
        'max_stops_count', 'max_volume', 'max_weight', 'mixed_fleet_is_enabled', 'mixed_fleet_vehicles_ids',
        'optimization_mode', 'balance_mode', 'balance_routes_number', 'routes_max_number',
        'prioritize_distance', 'prioritize_travel_time', 'prioritize_waiting_time', 'optimization_type',
        'route_duration', 'route_end_mode', 'route_name', 'enable_flexible_start_time', 'depot_local_time',
        'flexible_start_time_earliest_start', 'flexible_start_time_latest_start',
        'service_time_override_is_enabled', 'service_time_override_duration', 'service_time_slowdown',
        'travel_time_slowdown', 'turn_avoidance', 'use_depot_as_advanced_constraint',
        'resolve_drivers_by_skills', 'speed_cap', 'speed_cap_unit',
        'routing_profile_id', 'equipment_types', 'facility_equipment_types',
        'extra_service_time_start', 'extra_service_time_end', 'max_pickup_to_dropoff_time',
        'max_time_between_stops', 'mixed_fleet_capacity_profiles', 'depots',
    ];

    /**
     * List the authenticated account's optimization profiles.
     * @return array|null
     * @throws \Route4Me\Exception\ApiError
     */
    public function getOptimizationProfiles()
    {
        return $this->request(Endpoint::OPTIMIZATION_PROFILES_LIST, 'GET');
    }

    /**
     * Create a profile with a required name and optional profile settings.
     * @return array|null Decoded optimization profile resource.
     * @throws InvalidArgumentException
     * @throws \Route4Me\Exception\ApiError
     */
    public function createOptimizationProfile(array $params)
    {
        if (!is_string($params['profile_name'] ?? null) || trim($params['profile_name']) === '') {
            throw new InvalidArgumentException('A profile name is required.');
        }

        $body = array_intersect_key($params, array_flip(self::PROFILE_FIELDS));

        return $this->request(Endpoint::OPTIMIZATION_PROFILES, 'POST', (object)$body);
    }

    /**
     * Retrieve a profile by ID, including its data envelope.
     * @return array|null
     * @throws \Route4Me\Exception\ApiError
     */
    public function getOptimizationProfileById(string $optimizationProfileId)
    {
        return $this->request($this->profileUrl($optimizationProfileId), 'GET');
    }

    /**
     * Save entities supplied in a nonempty items array.
     * Each item can contain guid, id and parts; each part can contain guid,
     * data and config. Use objects for data/config to retain empty JSON objects.
     * @return array|null
     * @throws \Route4Me\Exception\ApiError
     */
    public function saveEntities(array $params)
    {
        return $this->request(Endpoint::OPTIMIZATION_PROFILES_SAVE_ENTITIES, 'POST', $this->entityBody($params));
    }

    /**
     * Delete entities supplied as items containing their explicit id values.
     * @return array|null
     * @throws \Route4Me\Exception\ApiError
     */
    public function deleteEntities(array $params)
    {
        return $this->request(Endpoint::OPTIMIZATION_PROFILES_DELETE_ENTITIES, 'POST', $this->entityBody($params));
    }

    /**
     * Update a profile using the published profile configuration fields.
     * The API requires profile_name. Pass null to clear an optional field
     * or omit it to keep the existing value.
     * @return array|null
     * @throws \Route4Me\Exception\ApiError
     */
    public function updateOptimizationProfile(string $optimizationProfileId, array $params)
    {
        return $this->request(
            $this->profileUrl($optimizationProfileId),
            'PUT',
            (object)array_intersect_key($params, array_flip(self::PROFILE_FIELDS))
        );
    }

    /**
     * Delete a profile by ID, preserving the returned status or no-content result.
     * @return array|bool|null
     * @throws \Route4Me\Exception\ApiError
     */
    public function deleteOptimizationProfile(string $optimizationProfileId)
    {
        return $this->request($this->profileUrl($optimizationProfileId), 'DELETE');
    }

    private function profileUrl(string $optimizationProfileId)
    {
        if (trim($optimizationProfileId) === '') {
            throw new InvalidArgumentException('An optimization profile ID is required.');
        }

        return Endpoint::OPTIMIZATION_PROFILES . '/' . rawurlencode($optimizationProfileId);
    }

    private function entityBody(array $params)
    {
        if (!isset($params['items']) || !is_array($params['items']) || $params['items'] === []) {
            throw new InvalidArgumentException('A nonempty items array is required.');
        }

        return ['items' => array_values($params['items'])];
    }

    private function request(string $url, string $method, $body = null)
    {
        $options = [
            'baseUrl' => '',
            'url' => $url,
            'method' => $method,
            'HTTPHEADERS' => ['Accept: application/json'],
        ];
        if ($body !== null) {
            $options['body'] = $body;
            $options['HTTPHEADER'] = 'Content-Type: application/json';
        }

        return Route4Me::makeRequst($options);
    }
}
