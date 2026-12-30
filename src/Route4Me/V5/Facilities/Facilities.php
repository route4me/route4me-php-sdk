<?php

namespace Route4Me\V5\Facilities;

use Route4Me\Exception\BadParam;
use Route4Me\Route4Me;
use Route4Me\V5\Enum\Endpoint;

class Facilities
{
    /**
     * List facilities by page, per_page, status, facility_type_id or search_query.
     * The legacy status and facility_type_id arguments map to nested API filters.
     */
    public static function getFacilities(array $params = [])
    {
        $query = Route4Me::generateRequestParameters(['page', 'per_page', 'search_query'], $params);
        foreach (['status' => 'status', 'facility_type_id' => 'types'] as $field => $filter) {
            if (isset($params[$field])) {
                $query['filters'][$filter] = is_array($params[$field]) ? array_values($params[$field]) : [$params[$field]];
            }
        }

        return self::request('', ['query' => $query]);
    }

    public static function getFacility(string $facilityId)
    {
        return self::request(self::facilityPath($facilityId));
    }

    /**
     * Create a facility with its address, coordinates and facility type assignments.
     * @see https://integrate.route4me.com/reference/create-facility
     */
    public static function createFacility(array $params)
    {
        $required = ['facility_alias', 'address', 'coordinates', 'facility_types'];
        foreach ($required as $field) {
            if (!isset($params[$field])) {
                throw new BadParam('Supply the required facility field ' . $field . '.');
            }
        }
        $body = array_intersect_key($params, array_flip(array_merge($required, ['status', 'custom_data', 'accountable_person_id'])));
        if (isset($body['custom_data']) && is_array($body['custom_data'])) {
            $body['custom_data'] = (object)$body['custom_data'];
        }

        return self::request('', [
            'method' => 'POST',
            'HTTPHEADER' => 'Content-Type: application/json',
            'body' => $body,
        ]);
    }

    /**
     * Replace the facility using all required writable API fields.
     * Supply facility_alias, address, coordinates, facility_types and status.
     * Include accountable_person_id to preserve the assignment; omission clears it.
     * custom_data replaces all saved keys; send every key that must be retained.
     */
    public static function updateFacility(string $facilityId, array $params)
    {
        $body = Route4Me::generateRequestParameters(['facility_alias', 'address', 'coordinates', 'facility_types', 'status', 'accountable_person_id'], $params);
        if (array_key_exists('custom_data', $params)) {
            $body['custom_data'] = is_array($params['custom_data']) ? (object)$params['custom_data'] : $params['custom_data'];
        }
        if (!$body) {
            throw new BadParam('Supply facility fields to update.');
        }

        return self::request(self::facilityPath($facilityId), [
            'method' => 'PUT',
            'HTTPHEADER' => 'Content-Type: application/json',
            'body' => $body,
        ]);
    }

    public static function deleteFacility(string $facilityId)
    {
        return self::request(self::facilityPath($facilityId), ['method' => 'DELETE']);
    }

    public static function getFacilityTypes()
    {
        return self::request('/types');
    }

    public static function getFacilityType(int $typeId)
    {
        return self::request('/types/' . $typeId);
    }

    private static function facilityPath(string $facilityId) : string
    {
        if (in_array($facilityId, ['', '.', '..'], true)) {
            throw new BadParam('Supply a facility identifier.');
        }

        return '/' . rawurlencode($facilityId);
    }

    private static function request(string $path, array $options = [])
    {
        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::FACILITIES . $path,
            'HTTPHEADERS' => ['Accept: application/json'],
        ] + $options);
    }
}
