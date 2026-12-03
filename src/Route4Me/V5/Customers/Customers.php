<?php

namespace Route4Me\V5\Customers;

use Route4Me\Route4Me;
use Route4Me\V5\Enum\Endpoint;

/**
 * Customer API.
 */
class Customers
{
    /**
     * Retrieve customers using optional filters, ordering and pagination.
     *
     * @param array $options filters, order_by, page, per_page and fields.
     * @return array The complete customer-list response envelope.
     */
    public function getCustomersList(array $options = [])
    {
        $body = Route4Me::generateRequestParameters(['filters', 'order_by', 'page', 'per_page', 'fields'], $options);
        if (isset($body['filters']) && is_array($body['filters'])) {
            $body['filters'] = (object)$body['filters'];
        }

        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::CUSTOMERS_LIST,
            'method' => 'POST',
            'HTTPHEADER' => 'Content-Type: application/json',
            'body' => (object)$body,
        ]);
    }
}
