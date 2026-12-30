<?php

namespace Route4Me\V5\Vehicles;

use InvalidArgumentException;
use Route4Me\Route4Me;
use Route4Me\V5\Enum\Endpoint;

class Fleet
{
    public static function bulkActivate(array $vehicleIds)
    {
        return self::postVehicleIds('activate', $vehicleIds);
    }

    public static function bulkDeactivate(array $vehicleIds)
    {
        return self::postVehicleIds('deactivate', $vehicleIds);
    }

    public static function bulkRestore(array $vehicleIds)
    {
        return self::postVehicleIds('restore', $vehicleIds);
    }

    public static function bulkDelete(array $vehicleIds)
    {
        return self::postVehicleIds('delete', $vehicleIds);
    }

    private static function postVehicleIds(string $operation, array $vehicleIds)
    {
        if ($vehicleIds === []) {
            throw new InvalidArgumentException('Supply at least one vehicle ID.');
        }
        foreach ($vehicleIds as $id) {
            if (!is_string($id) || trim($id) === '') {
                throw new InvalidArgumentException('Each vehicle ID must be a nonempty string.');
            }
        }

        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::Vehicles . '/bulk/' . $operation,
            'method' => 'POST',
            'HTTPHEADER' => 'Content-Type: application/json',
            'body' => ['vehicle_ids' => array_values($vehicleIds)],
        ]);
    }

    /**
     * Send vehicle update records, preserving caller-provided fields and values.
     */
    public static function bulkUpdate(array $vehicles)
    {
        if ($vehicles === []) {
            throw new InvalidArgumentException('Supply at least one vehicle update.');
        }

        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::Vehicles . '/bulk/update',
            'method' => 'POST',
            'HTTPHEADER' => 'Content-Type: application/json',
            'body' => ['vehicles' => array_values($vehicles)],
        ]);
    }

    /**
     * Read the vehicle collection for a state such as active, pending, deleted or all.
     */
    public static function getByState(string $state)
    {
        if (trim($state) === '') {
            throw new InvalidArgumentException('Supply a vehicle state.');
        }

        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::Vehicles,
            'method' => 'GET',
            'query' => ['show' => $state],
        ]);
    }

    /**
     * Fetch one page with optional sorting, state and search filters.
     */
    public static function getPage(array $options = [])
    {
        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::Vehicles . '/paginate',
            'method' => 'GET',
            'query' => Route4Me::generateRequestParameters(['page', 'per_page', 'order_by', 'show', 'search_query'], $options),
        ]);
    }
}
