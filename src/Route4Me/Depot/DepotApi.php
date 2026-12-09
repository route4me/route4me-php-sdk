<?php

namespace Route4Me\Depot;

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
