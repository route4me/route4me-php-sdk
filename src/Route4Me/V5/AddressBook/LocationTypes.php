<?php

namespace Route4Me\V5\AddressBook;

use InvalidArgumentException;
use Route4Me\Route4Me;
use Route4Me\V5\Enum\Endpoint;

class LocationTypes
{
    /**
     * Create a location type with a name and explicit parent/child boolean flags.
     * An omitted description stays absent; an explicit null is retained.
     * The API enforces its 128-character name limit, including Unicode names.
     *
     * @see https://integrate.route4me.com/reference/create-location-type
     * @return mixed The complete decoded response.
     * @throws InvalidArgumentException
     * @throws \Route4Me\Exception\ApiError
     */
    public function createLocationType(array $params)
    {
        if (!isset($params['name']) || !is_string($params['name']) || trim($params['name']) === '') {
            throw new InvalidArgumentException('A location type name is required.');
        }
        foreach (['is_parent_type', 'is_child_type'] as $field) {
            if (!isset($params[$field]) || !is_bool($params[$field])) {
                throw new InvalidArgumentException('Location type parent and child flags must be booleans.');
            }
        }
        $body = Route4Me::generateRequestParameters(['name', 'is_parent_type', 'is_child_type'], $params);
        if (array_key_exists('description', $params)) {
            if ($params['description'] !== null && !is_string($params['description'])) {
                throw new InvalidArgumentException('Location type description must be a string or null.');
            }
            $body['description'] = $params['description'];
        }

        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::LOCATION_TYPES,
            'method' => 'POST',
            'body' => (object)$body,
            'HTTPHEADER' => 'Content-Type: application/json',
        ]);
    }

    /**
     * Retrieve location types, preserving collection metadata and links.
     * @return array
     * @throws \Route4Me\Exception\ApiError
     */
    public function getLocationTypes()
    {
        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::LOCATION_TYPES,
            'method' => 'GET',
        ]);
    }

    /**
     * Retrieve a location type by ID.
     * @return array
     * @throws \Route4Me\Exception\ApiError
     */
    public function getLocationTypeById(string $locationTypeId)
    {
        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => $this->typeUrl($locationTypeId),
            'method' => 'GET',
        ]);
    }

    /**
     * Replace name, description, is_parent_type and is_child_type fields.
     * Supply all four fields to preserve their values; omitted description is cleared.
     * Both parent and child flags must be explicit booleans.
     * @return array
     * @throws \Route4Me\Exception\ApiError
     */
    public function updateLocationType(string $locationTypeId, array $params)
    {
        $url = $this->typeUrl($locationTypeId);
        if (!isset($params['name']) || !is_string($params['name']) || trim($params['name']) === '') {
            throw new InvalidArgumentException('A location type name is required.');
        }
        foreach (['is_parent_type', 'is_child_type'] as $field) {
            if (!isset($params[$field]) || !is_bool($params[$field])) {
                throw new InvalidArgumentException('Location type parent and child flags must be booleans.');
            }
        }

        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => $url,
            'method' => 'PUT',
            'body' => (object)Route4Me::generateRequestParameters(['name', 'description', 'is_parent_type', 'is_child_type'], $params),
            'HTTPHEADER' => 'Content-Type: application/json',
        ]);
    }

    /**
     * Delete a location type by ID.
     * @return array|bool
     * @throws \Route4Me\Exception\ApiError
     */
    public function deleteLocationType(string $locationTypeId)
    {
        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => $this->typeUrl($locationTypeId),
            'method' => 'DELETE',
        ]);
    }

    private function typeUrl(string $locationTypeId)
    {
        if (trim($locationTypeId) === '') {
            throw new InvalidArgumentException('A location type ID is required.');
        }

        return Endpoint::LOCATION_TYPES . '/' . rawurlencode($locationTypeId);
    }
}
