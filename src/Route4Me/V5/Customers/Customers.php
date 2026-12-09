<?php

namespace Route4Me\V5\Customers;

use Route4Me\Exception\BadParam;
use Route4Me\Route4Me;
use Route4Me\V5\Enum\Endpoint;

/**
 * Customer API.
 */
class Customers
{
    private const CUSTOMER_FIELDS = [
        'name', 'external_id', 'contacts', 'accountable_person_id', 'addresses',
        'currency', 'tax_id', 'status', 'contracts', 'facility_ids',
    ];

    /**
     * Get one customer by its identifier.
     * @param int|string $customerId Customer identifier.
     * @return mixed Decoded customer response.
     */
    public function getCustomerById($customerId)
    {
        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => self::customerUrl($customerId),
            'method' => 'GET',
        ]);
    }

    /**
     * Create a customer.
     * @param array $params name, external_id, contacts, accountable_person_id,
     *                      addresses, currency, tax_id, status, contracts and facility_ids.
     * @return mixed Decoded customer response.
     */
    public function createCustomer(array $params)
    {
        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::CUSTOMERS,
            'method' => 'POST',
            'HTTPHEADER' => 'Content-Type: application/json',
            'body' => (object)Route4Me::generateRequestParameters(self::CUSTOMER_FIELDS, $params),
        ]);
    }

    /**
     * Update a customer using the same fields as createCustomer().
     * @param int|string $customerId Customer identifier.
     * @param array $params Customer fields to update.
     * @return mixed Decoded customer response.
     */
    public function updateCustomer($customerId, array $params)
    {
        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => self::customerUrl($customerId),
            'method' => 'PUT',
            'query' => ['customer_id' => $customerId],
            'HTTPHEADER' => 'Content-Type: application/json',
            'body' => (object)Route4Me::generateRequestParameters(self::CUSTOMER_FIELDS, $params),
        ]);
    }

    /**
     * Delete a customer.
     * @param int|string $customerId Customer identifier.
     * @return mixed Decoded response, or true for HTTP 204 No Content.
     */
    public function deleteCustomer($customerId)
    {
        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => self::customerUrl($customerId),
            'method' => 'DELETE',
            'HTTPHEADER' => 'Content-Type: application/json',
            'body' => (object)[],
        ]);
    }

    private static function customerUrl($customerId)
    {
        if ((!is_string($customerId) && !is_int($customerId))
            || $customerId === '' || $customerId === '.' || $customerId === '..') {
            throw new BadParam('A customer identifier must be a nonempty string or integer, not a dot path segment.');
        }

        return Endpoint::CUSTOMERS . '/' . Route4Me::pathSegment($customerId);
    }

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
