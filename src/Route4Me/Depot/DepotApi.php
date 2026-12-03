<?php

namespace Route4Me\Depot;

use InvalidArgumentException;
use Route4Me\Route4Me;

/**
 * Readers for the published Depot simulation service.
 */
class DepotApi
{
    /**
     * Read the channel response without account credentials.
     */
    public static function getChannel()
    {
        return self::get('/depots/api/v0.1/channel/');
    }

    /**
     * Read the API documentation response without account credentials.
     */
    public static function getDocumentation()
    {
        return self::get('/depots/docs/');
    }

    /**
     * Read the routes response for one depot using the configured API key.
     */
    public static function getRoutes(string $depotId)
    {
        if (in_array(trim($depotId), ['', '.', '..'], true)) {
            throw new InvalidArgumentException('A depot identifier is required.');
        }

        return self::get('/depots/api/v0.1/routes/' . rawurlencode($depotId), [
            'api_key' => Route4Me::getApiKey(),
        ]);
    }

    private static function get(string $path, array $query = [])
    {
        $encodedQuery = http_build_query($query, '', '&', PHP_QUERY_RFC3986);

        // A complete per-call URL also keeps the two unauthenticated readers
        // independent of an API key configured for unrelated SDK operations.
        return Route4Me::makeRequst([
            'baseUrl' => 'https://apps.route4me.com' . $path . ($encodedQuery === '' ? '' : '?' . $encodedQuery),
            'method' => 'GET',
        ]);
    }
}
