<?php

namespace Route4Me\V5\Routes;

use Route4Me\Exception\BadParam;
use Route4Me\Route4Me;
use Route4Me\V5\Enum\Endpoint;

class Exporter
{
    /**
     * Export a route, preserving the complete response bytes.
     *
     * @param int|string $routeId Route identifier.
     * @param array|object|null $params format (default csv), all_custom_fields
     *     (boolean, default true), and columns (an array of column names).
     * @return string Successful export bytes, including an empty response.
     * @throws BadParam
     * @throws \Route4Me\Exception\ApiError
     */
    public function exportRoute($routeId, $params = null)
    {
        if ((!is_string($routeId) && !is_int($routeId)) || trim((string)$routeId) === ''
            || $routeId === '.' || $routeId === '..') {
            throw new BadParam('A nonempty route ID is required.');
        }
        $fields = Route4Me::generateRequestParameters(['format', 'all_custom_fields', 'columns'], $params);
        $format = $fields['format'] ?? 'csv';
        $allCustomFields = $fields['all_custom_fields'] ?? true;
        $columns = $fields['columns'] ?? [];
        if (!is_string($format) || trim($format) === '') {
            throw new BadParam('The export format must be a nonempty string.');
        }
        if (!is_bool($allCustomFields)) {
            throw new BadParam('all_custom_fields must be a boolean.');
        }
        if (!is_array($columns)) {
            throw new BadParam('columns must be an array of column names.');
        }

        // Match the Python exporter's form encoding, including repeated keys
        // and the capitalized boolean values sent by requests.post(data=...).
        $body = 'all_custom_fields=' . ($allCustomFields ? 'True' : 'False')
            . '&format=' . $this->formValue($format);
        foreach ($columns as $column) {
            if (!is_string($column)) {
                throw new BadParam('Each export column must be a string.');
            }
            $body .= '&columns=' . $this->formValue($column);
        }

        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::ROUTE_EXPORT . '/' . Route4Me::pathSegment($routeId) . '/export',
            'method' => 'POST',
            'HTTPHEADER' => 'Content-Type: application/x-www-form-urlencoded',
            'body' => $body,
            'body_raw' => true,
            'return_raw' => true,
        ]);
    }

    private function formValue($value)
    {
        return str_replace('%20', '+', rawurlencode($value));
    }
}
