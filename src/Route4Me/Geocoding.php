<?php

namespace Route4Me;

use Route4Me\Enum\Endpoint;

class Geocoding extends Common
{
    public $strExportFormat;
    public $format;
    public $addresses;
    public $pk;
    public $offset;
    public $limit;
    public $housenumber;
    public $zipcode;

    /**
     * Retrieve address suggestions with both include flags sent explicitly.
     * The address is forwarded unchanged, including empty input and whitespace.
     * @return mixed Decoded response using the existing PHP transport.
     * @throws Exception\ApiError
     */
    public static function autocompleteAddress(string $address, bool $includeAddressBook, bool $includeOrders)
    {
        return Route4Me::makeRequst([
            'url' => Endpoint::AUTOCOMPLETE,
            'method' => 'GET',
            'query' => [
                'address' => $address,
                'include_ab' => $includeAddressBook ? 'true' : 'false',
                'include_orders' => $includeOrders ? 'true' : 'false',
            ],
            'HTTPHEADER' => 'Accept: application/json',
        ]);
    }

    public static function forwardGeocoding($params)
    {
        $allBodyFields = ['strExportFormat', 'addresses'];

        $fgCoding = Route4Me::makeRequst([
            'url' => Endpoint::GEOCODER,
            'method' => 'POST',
            'body' => Route4Me::generateRequestParameters($allBodyFields, $params),
            'HTTPHEADER' => 'Content-Type: multipart/form-data',
        ]);

        return $fgCoding;
    }

    public static function reverseGeocoding($params)
    {
        $allQueryFields = ['format', 'addresses', 'detailed'];

        $fgcoding = Route4Me::makeRequst([
            'url' => Endpoint::GEOCODER,
            'method' => 'POST',
            'query' => Route4Me::generateRequestParameters($allQueryFields, $params),
        ]);

        return $fgcoding;
    }

    public static function getStreetData($params)
    {
        $allPathFields = ['pk', 'offset', 'limit'];

        $url_query = Route4Me::generateUrlPath($allPathFields, $params);

        $query = [];

        $response = Route4Me::makeRequst([
            'baseUrl' => Endpoint::STREET_DATA,
            'url' => $url_query,
            'method' => 'GET',
            'query' => $query,
        ]);

        return $response;
    }

    public static function getZipCode($params)
    {
        $allPathFields = ['zipcode', 'offset', 'limit'];

        $url_query = Route4Me::generateUrlPath($allPathFields, $params);

        $query = [];

        $response = Route4Me::makeRequst([
            'baseUrl' => Endpoint::STREET_DATA_ZIPCODE,
            'url' => $url_query,
            'method' => 'GET',
            'query' => $query,
        ]);

        return $response;
    }

    public static function getService($params)
    {
        $allPathFields = ['zipcode', 'housenumber', 'offset', 'limit'];

        $url_query = Route4Me::generateUrlPath($allPathFields, $params);

        $query = [];

        $response = Route4Me::makeRequst([
            'baseUrl' => Endpoint::STREET_DATA_SERVICE,
            'url' => $url_query,
            'method' => 'GET',
            'query' => $query,
        ]);

        return $response;
    }
}
