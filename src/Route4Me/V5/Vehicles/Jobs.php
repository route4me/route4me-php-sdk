<?php

namespace Route4Me\V5\Vehicles;

use Route4Me\Exception\BadParam;
use Route4Me\Route4Me;
use Route4Me\V5\Enum\Endpoint;

/**
 * Read an existing vehicle job without starting or polling a bulk operation.
 */
class Jobs
{
    /**
     * @return mixed Complete decoded vehicle job result.
     */
    public function getVehicleJobResult($jobId)
    {
        return $this->read(Endpoint::VehicleJobResult, $jobId);
    }

    /**
     * Once the job finishes, the API redirects to the result endpoint.
     * @return mixed Complete decoded job status or the finished job result.
     */
    public function getVehicleJobStatus($jobId)
    {
        return $this->read(Endpoint::VehicleJobStatus, $jobId);
    }

    private function read($endpoint, $jobId)
    {
        if (!is_string($jobId) || trim($jobId) === '' || $jobId === '.' || $jobId === '..') {
            throw new BadParam('A vehicle job ID is required.');
        }

        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => $endpoint . '/' . Route4Me::pathSegment($jobId),
            'method' => 'GET',
            'HTTPHEADERS' => ['Accept: application/json'],
        ]);
    }
}
