<?php

namespace Route4Me\Depot;

use CURLFile;
use InvalidArgumentException;
use Route4Me\Route4Me;

/**
 * Published Depot simulation service operations.
 */
class DepotApi
{
    /**
     * Read the channel response without account credentials.
     */
    public static function getChannel()
    {
        return self::request('/depots/api/v0.1/channel/');
    }

    /**
     * Read the API documentation response without account credentials.
     */
    public static function getDocumentation()
    {
        return self::request('/depots/docs/');
    }

    /**
     * Read the routes response for one depot using the configured API key.
     */
    public static function getRoutes(string $depotId)
    {
        return self::request('/depots/api/v0.1/routes/' . self::encodeId($depotId), [
            'api_key' => Route4Me::getApiKey(),
        ]);
    }

    /**
     * Delete a job. The documented empty HTTP 204 response returns true.
     */
    public static function deleteJob(string $jobId)
    {
        return self::request(
            '/depots/api/v0.1/jobs/' . self::encodeId($jobId),
            ['api_key' => Route4Me::getApiKey()],
            'DELETE'
        );
    }

    /**
     * Return downloaded workbook bytes without adding account credentials.
     */
    public static function downloadJob(string $jobId) : string
    {
        return self::request('/depots/api/v0.1/job/download/' . self::encodeId($jobId), [], 'GET', true);
    }

    /**
     * Submit a simulation with two local CSV files and optional string settings.
     *
     * @param array $fields Published, unprefixed simulation setting names and string values.
     * @return mixed Complete decoded JSON, or unchanged bytes for a non-JSON response.
     */
    public static function createSimulation(string $depotsCsv, string $locationsCsv, array $fields = [])
    {
        $apiKey = Route4Me::getApiKey();
        if (!is_string($apiKey) || $apiKey === '') {
            throw new InvalidArgumentException('A configured API key is required for the simulation.');
        }
        $allowedFields = [
            'fuel', 'miles', 'work_days', 'cost_per_vehicle_per_hour', 'cost_per_driver_per_hour',
            'labor_peak_season', 'hours', 'drivers', 'avg_time', 'peak_season_start', 'peak_season_stop',
            'vehicle_cost_per_time_period', 'departure_day', 'departure_time', 'name',
        ];
        $body = ['simulation.api_key' => $apiKey];
        foreach ($fields as $field => $value) {
            if (!in_array($field, $allowedFields, true) || !is_string($value)) {
                throw new InvalidArgumentException('Simulation settings must use documented names and string values.');
            }
            $body['simulation.' . $field] = $value;
        }
        // Both local files are checked before a request can be started.
        $body['simulation.depots'] = self::simulationFile($depotsCsv);
        $body['simulation.locations'] = self::simulationFile($locationsCsv);
        $response = Route4Me::makeRequst([
            'baseUrl' => 'https://apps.route4me.com/depots/api/v0.1/optimization/',
            'include_api_key' => false,
            'follow_redirects' => false,
            'method' => 'POST',
            'HTTPHEADER' => 'Content-Type: multipart/form-data',
            'HTTPHEADERS' => ['Accept: application/json'],
            'body' => $body,
            'return_raw' => true,
        ]);
        $decoded = json_decode($response, true);

        return json_last_error() === JSON_ERROR_NONE ? $decoded : $response;
    }

    private static function simulationFile(string $path) : CURLFile
    {
        if ($path === '' || strpos($path, "\0") !== false || strpos($path, '://') !== false) {
            throw new InvalidArgumentException('Simulation inputs must be local files.');
        }
        $filename = basename(str_replace('\\', '/', $path));
        $resolved = realpath($path);
        if ($resolved === false || !is_file($resolved) || !is_readable($resolved)
            || in_array($filename, ['', '.', '..'], true) || preg_match('/[\x00-\x1F\x7F]/', $filename)) {
            throw new InvalidArgumentException('Both simulation inputs must be readable files with valid filenames.');
        }

        return new CURLFile($resolved, 'application/octet-stream', $filename);
    }

    private static function encodeId(string $id) : string
    {
        if (in_array(trim($id), ['', '.', '..'], true)) {
            throw new InvalidArgumentException('A depot or job identifier is required.');
        }

        return rawurlencode($id);
    }

    private static function request(string $path, array $query = [], string $method = 'GET', bool $returnRaw = false)
    {
        $encodedQuery = http_build_query($query, '', '&', PHP_QUERY_RFC3986);

        // A complete per-call URL also keeps unauthenticated operations
        // independent of an API key configured for unrelated SDK operations.
        return Route4Me::makeRequst([
            'baseUrl' => 'https://apps.route4me.com' . $path . ($encodedQuery === '' ? '' : '?' . $encodedQuery),
            'include_api_key' => false,
            'method' => $method,
            'return_raw' => $returnRaw,
        ]);
    }
}
