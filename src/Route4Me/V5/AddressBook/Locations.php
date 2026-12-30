<?php

namespace Route4Me\V5\AddressBook;

use Route4Me\Route4Me;
use Route4Me\V5\Enum\Endpoint;

class Locations
{
    public static function getLocationsList(array $params = [])
    {
        return self::post('/list', $params);
    }

    public static function getLocationsCombined(array $params = [])
    {
        return self::post('/list/combined', $params);
    }

    public static function getLocationsClustering(array $params = [])
    {
        return self::post('/clustering', $params);
    }

    public static function getLocationsHeatmap(array $params = [])
    {
        return self::post('/heatmap', $params);
    }

    public static function getLocationsTerritories(array $params = [])
    {
        return self::post('/territories', $params);
    }

    public static function getLocationsExportColumns(array $params = [])
    {
        return self::post('/export/columns', $params);
    }

    /**
     * Start the export and include the job tracking headers in the result.
     */
    public static function exportLocations(array $params)
    {
        return self::post('/export', $params, ['location', 'x-job-id']);
    }

    private static function post(string $path, array $params, array $headers = [])
    {
        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::LOCATIONS . $path,
            'method' => 'POST',
            'HTTPHEADER' => 'Content-Type: application/json',
            'HTTPHEADERS' => ['Accept: application/json'],
            'body' => (object)$params,
            'return_headers' => $headers,
        ]);
    }
}
