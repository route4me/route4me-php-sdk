<?php

namespace Route4Me\V5\Orders;

use Route4Me\Route4Me;
use Route4Me\V5\Enum\Endpoint;

/**
 * Standalone V5 custom fields, distinct from orders-platform custom fields.
 */
class CustomFields
{
    /**
     * Retrieve standalone custom fields while retaining numeric field IDs.
     *
     * @return mixed The complete decoded response, including its data envelope.
     */
    public function get()
    {
        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::ORDER_CUSTOM_FIELDS_STANDALONE,
            'method' => 'GET',
        ]);
    }
}
