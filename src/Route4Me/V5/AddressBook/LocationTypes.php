<?php

namespace Route4Me\V5\AddressBook;

use InvalidArgumentException;
use Route4Me\Route4Me;
use Route4Me\V5\Enum\Endpoint;

class LocationTypes
{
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
     * Update name, description, is_parent_type and is_child_type fields.
     * @return array
     * @throws \Route4Me\Exception\ApiError
     */
    public function updateLocationType(string $locationTypeId, array $params)
    {
        $url = $this->typeUrl($locationTypeId);
        if (!isset($params['name']) || !is_string($params['name']) || trim($params['name']) === '') {
            throw new InvalidArgumentException('A location type name is required.');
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
