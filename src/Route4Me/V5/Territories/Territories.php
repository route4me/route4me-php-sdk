<?php

namespace Route4Me\V5\Territories;

use Route4Me\Exception\BadParam;
use Route4Me\Route4Me;
use Route4Me\V5\Enum\Endpoint;

class Territories
{
    public static function getTerritories(bool $includeAddresses = true)
    {
        return self::request(Endpoint::TERRITORIES, [
            'query' => ['addresses' => $includeAddresses ? 'true' : 'false'],
        ]);
    }

    public static function createJob(array $addresses, int $mode = 0, array $params = [])
    {
        if (!$addresses) {
            throw new BadParam('Supply addresses for the territory job.');
        }

        return self::request(Endpoint::AUTOMATIC_TERRITORIES, [
            'method' => 'POST',
            'HTTPHEADER' => 'Content-Type: application/json',
            'body' => ['addresses' => array_values($addresses), 'mode' => $mode, 'params' => $params],
        ]);
    }

    /**
     * A running job returns status "processing". On completion the SDK follows
     * the redirect and returns the result itself without a status field.
     *
     * @throws \Route4Me\Exception\ApiError If the job fails.
     */
    public static function getJobStatus(string $jobId)
    {
        return self::jobRequest('status', $jobId);
    }

    public static function getJobResult(string $jobId)
    {
        return self::jobRequest('result', $jobId);
    }

    private static function jobRequest(string $view, string $jobId)
    {
        if (in_array(trim($jobId), ['', '.', '..'], true)) {
            throw new BadParam('Supply a territory job ID.');
        }

        return self::request(Endpoint::AUTOMATIC_TERRITORIES . '/job-tracker/' . $view . '/' . rawurlencode($jobId));
    }

    private static function request(string $url, array $options = [])
    {
        return Route4Me::makeRequst(['baseUrl' => '', 'url' => $url] + $options);
    }
}
