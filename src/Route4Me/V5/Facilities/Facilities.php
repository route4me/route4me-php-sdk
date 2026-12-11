<?php

namespace Route4Me\V5\Facilities;

use Route4Me\Exception\BadParam;
use Route4Me\Route4Me;
use Route4Me\V5\Enum\Endpoint;

class Facilities
{
    /**
     * List facilities by page, per_page, status, facility_type_id or search_query.
     */
    public static function getFacilities(array $params = [])
    {
        $query = Route4Me::generateRequestParameters(['page', 'per_page', 'status', 'facility_type_id', 'search_query'], $params);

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
        $body = array_intersect_key($params, array_flip(array_merge($required, ['status', 'custom_data'])));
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
     * Update the facility identified in the path using its writable API fields.
     */
    public static function updateFacility(string $facilityId, array $params)
    {
        $body = Route4Me::generateRequestParameters(['facility_alias', 'address', 'coordinates', 'facility_types', 'status'], $params);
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
