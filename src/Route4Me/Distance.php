<?php

namespace Route4Me;

use Route4Me\Enum\Endpoint;
use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;

class Distance
{
    /**
     * Send the supplied start and end strings and return the original response body.
     * The service can return a validation message with HTTP 200.
     *
     * @throws BadParam
     * @throws ApiError
     */
    public function calculate(string $start, string $end): string
    {
        if ($start === '' || $end === '') {
            throw new BadParam('Both start and end must be nonempty strings.');
        }

        return Route4Me::makeRequst([
            'url' => Endpoint::DISTANCE,
            'method' => 'GET',
            'query' => ['start' => $start, 'end' => $end],
            'return_raw' => true,
        ]);
    }
}
