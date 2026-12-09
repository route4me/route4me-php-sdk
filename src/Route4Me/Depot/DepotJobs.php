<?php

namespace Route4Me\Depot;

use Route4Me\Enum\Endpoint;
use Route4Me\Exception\BadParam;
use Route4Me\Route4Me;

class DepotJobs
{
    public static function getJobs()
    {
        return Route4Me::makeRequst([
            'baseUrl' => Endpoint::DEPOT_API,
            'url' => '/jobs',
        ]);
    }

    public static function getJob(string $jobId)
    {
        return Route4Me::makeRequst([
            'baseUrl' => Endpoint::DEPOT_API . '/job/view/' . self::encodeId($jobId),
            'include_api_key' => false,
        ]);
    }

    public static function updateJob(string $id, array $params) : bool
    {
        $fields = Route4Me::generateRequestParameters(['fuel_cost_per_gallon', 'annual_inflation', 'miles_per_gallon'], $params);
        if (!$fields) {
            throw new BadParam('Supply job settings to update.');
        }

        return self::update('/job/' . self::encodeId($id), $fields);
    }

    public static function updateDepot(string $id, array $params) : bool
    {
        $fields = Route4Me::generateRequestParameters(['name', 'cost_per_driver_per_hour', 'cost_per_vehicle_per_hour', 'onetime_fee', 'recurring_fee'], $params);
        if (!isset($fields['name']) || !is_string($fields['name']) || trim($fields['name']) === '') {
            throw new BadParam('Supply a depot name.');
        }

        return self::update('/depot/' . self::encodeId($id), $fields);
    }

    private static function encodeId(string $id) : string
    {
        if (in_array(trim($id), ['', '.', '..'], true)) {
            throw new BadParam('Supply a depot or job identifier.');
        }

        return rawurlencode($id);
    }

    private static function update(string $path, array $fields) : bool
    {
        foreach ($fields as $value) {
            if (!is_scalar($value)) {
                throw new BadParam('Depot and job settings must contain scalar values.');
            }
        }
        $fields['api_key'] = Route4Me::getApiKey();
        Route4Me::makeRequst([
            'baseUrl' => Endpoint::DEPOT_API . $path,
            'include_api_key' => false,
            'method' => 'PUT',
            'multipart_put' => true,
            'body' => $fields,
        ]);

        return true;
    }
}
