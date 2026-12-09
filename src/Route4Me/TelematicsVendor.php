<?php

namespace Route4Me;

use Route4Me\Enum\Endpoint;

class TelematicsVendor extends Common
{
    public $id; // Telematics Vendor id
    public $name; // Vendor name
    public $slug; // Vendor slug
    public $description; // Vendor description
    public $logo_url; // Vendor's logo URL
    public $website_url; // Vendor's website URL
    public $api_docs_url; // API documentation URL
    public $is_integrated; // If 1, the vendor is integrated in Route4Me
    public $size; // Vendor size
    public $page; // starting page
    public $per_page; // Vendors per page in a response
    public $countries = []; // Country Alpha 2 code
    public $features = []; // Vendor's feature
    public $search; // Searched text
    public $vendors; // Comma-delimited list of the vendors IDs.

    public static function GetTelematicsVendors($params)
    {
        $allQueryFields = ['vendor_id', 'is_integrated', 'page', 'per_page', 'country', 'feature', 'search', 'vendors'];

        $vendors = Route4Me::makeRequst([
            'baseUrl' => Endpoint::TELEMATICS_VENDORS,
            'url' => '',
            'method' => 'GET',
            'query' => Route4Me::generateRequestParameters($allQueryFields, $params),
        ]);

        return $vendors;
    }

    /**
     * Select a vendor ID between the inclusive indexes in the returned vendor list.
     * @param int $offset First index to select from.
     * @param int $limit Last index to select from.
     * @return mixed Vendor ID or null if no vendor is available in the interval.
     */
    public static function GetRandomVendorID($offset, $limit)
    {
        $allVendors = self::GetTelematicsVendors(null);
        if (!is_array($allVendors) || !isset($allVendors['vendors']) || !is_array($allVendors['vendors'])) {
            return null;
        }

        $vendors = array_values($allVendors['vendors']);
        $offset = (int)$offset;
        $limit = min((int)$limit, count($vendors) - 1);
        if ($offset < 0 || $offset > $limit) {
            return null;
        }

        $vendors = array_slice($vendors, $offset, $limit - $offset + 1);
        $vendor = $vendors[array_rand($vendors)];

        return is_array($vendor) ? ($vendor['id'] ?? null) : null;
    }

    /*
    public static function GetTelematicsVendor($params) {
        Route4Me::setBaseUrl(Endpoint::TELEMATICS_VENDORS);

        $allQueryFields = array('vendor_id', 'is_integrated', 'page', 'per_page', 'country', 'feature', 'search', 'vendors');

        $query = Route4Me::generateRequestParameters($allQueryFields, $params);

        $vendors = Route4Me::makeRequst(array(
            'url'    => "",
            'method' => 'GET',
            'query'  => Route4Me::generateRequestParameters($allQueryFields, $params)
        ));

        return $vendors;
    }
    */
}
