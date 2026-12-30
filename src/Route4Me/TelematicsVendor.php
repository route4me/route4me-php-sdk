<?php

namespace Route4Me;

use Route4Me\TelematicsGateway\TelematicsVendor as GatewayVendor;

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
    public $vendors; // Vendor ID array; comma-delimited strings remain accepted.

    public static function GetTelematicsVendors($params)
    {
        return GatewayVendor::GetTelematicsVendors($params);
    }

    public static function GetRandomVendorID($offset, $limit)
    {
        return GatewayVendor::GetRandomVendorID($offset, $limit);
    }
}
