<?php

namespace Route4Me\V5\Routes;

use Route4Me\Exception\BadParam;
use Route4Me\Route4Me;
use Route4Me\V5\Enum\Endpoint;

class RouteDestinations
{
    /**
     * Retrieve the complete destination response for one ID.
     */
    public function getDestination($destinationId)
    {
        return $this->request('GET', '/' . rawurlencode((string)$this->identifier($destinationId)));
    }

    /**
     * Look up a destination by its label code.
     */
    public function getDestinationByLabelCode($labelCode)
    {
        return $this->request('GET', '/sorting', ['label_code' => $this->text($labelCode, 'label_code')]);
    }

    /**
     * Retrieve available columns and their configured order.
     */
    public function getDestinationColumns($configuratorKey)
    {
        return $this->request('GET', '/columns', ['columns_configurator_key' => $this->text($configuratorKey, 'columns_configurator_key')]);
    }

    /**
     * Retrieve the available destination list fields.
     */
    public function getDestinationFields()
    {
        return $this->request('GET', '/list/fields');
    }

    /**
     * Retrieve destinations associated with one order UUID.
     */
    public function getDestinationsByOrder($orderUuid)
    {
        return $this->request('GET', '/order/' . rawurlencode((string)$this->identifier($orderUuid)));
    }

    /**
     * List destinations with optional filtering, ordering, paging and field selection.
     *
     * @param array|object $params Accepts filters, not_filters, order_by, page,
     *     per_page, group_by, timezone, fields and route.
     */
    public function getDestinationsList($params)
    {
        if (!is_array($params) && !is_object($params)) {
            throw new BadParam('Supply destination list parameters as an array or object.');
        }
        $fields = ['filters', 'not_filters', 'order_by', 'page', 'per_page', 'group_by', 'timezone', 'fields', 'route'];
        $body = Route4Me::generateRequestParameters($fields, $params);

        return $this->request('POST', '/list', [], (object)$body);
    }

    /**
     * Request the optimized sequence for an ordered list of coordinate pairs.
     */
    public function getDestinationSequence(array $coordinates)
    {
        $points = [];
        foreach ($coordinates as $coordinate) {
            $point = Route4Me::generateRequestParameters(['lat', 'lng'], $coordinate);
            foreach (['lat', 'lng'] as $axis) {
                $value = $point[$axis] ?? null;
                if ((!is_int($value) && !is_float($value)) || !is_finite($value)) {
                    throw new BadParam('Supply finite numeric lat and lng values for each coordinate.');
                }
            }
            $points[] = $point;
        }

        return $this->request('POST', '/sequence', [], ['coordinates' => $points]);
    }

    /**
     * Set the column order for the supplied configurator key.
     */
    public function editDestinationColumns($configuratorKey, array $order)
    {
        foreach ($order as $column) {
            if (!is_string($column)) {
                throw new BadParam('Supply destination column IDs as strings.');
            }
        }

        return $this->request('PUT', '/columns', [], [
            'columns_configurator_key' => $this->text($configuratorKey, 'columns_configurator_key'),
            'order' => array_values($order),
        ]);
    }

    private function request($method, $path, array $query = [], $body = null)
    {
        $options = ['baseUrl' => '', 'url' => Endpoint::ROUTE_DESTINATIONS . $path, 'method' => $method, 'query' => $query];
        if ($body !== null) {
            $options['HTTPHEADER'] = 'Content-Type: application/json';
            $options['body'] = $body;
        }

        return Route4Me::makeRequst($options);
    }

    private function text($value, $field)
    {
        if (!is_string($value) || trim($value) === '') {
            throw new BadParam('Supply a nonempty ' . $field . '.');
        }

        return $value;
    }

    private function identifier($value)
    {
        if ((!is_string($value) && !is_int($value)) || trim((string)$value) === ''
            || $value === '.' || $value === '..') {
            throw new BadParam('A nonempty route or destination identifier is required.');
        }

        return $value;
    }
}
