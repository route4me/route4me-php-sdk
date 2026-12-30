<?php

namespace Route4Me\V5\Orders;

use Route4Me\Route4Me;
use Route4Me\V5\Enum\Endpoint;

/**
 * V5 order custom fields with the complete response envelope.
 */
class CustomFields
{
    /**
     * Retrieve order custom fields from the orders/custom-fields resource.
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
