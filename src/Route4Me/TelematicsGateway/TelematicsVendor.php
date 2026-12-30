<?php

namespace Route4Me\TelematicsGateway;

use Route4Me\Common as Common;
use Route4Me\Enum\Endpoint;
use Route4Me\Route4Me as Route4Me;

/**
 * Telematics vendor's data structure.
 */
class TelematicsVendor extends Common
{
    /**
     * Unique ID of a telematics vendor.
     * @var string
     */
    public $id;

    /**
     * Vendor name.
     * @var string
     */
    public $name;

    /**
     * Vendor slug.
     * @var string
     */
    public $slug;

    /**
     * Vendor description.
     * @var string
     */
    public $description;

    /**
     * URL to the telematics vendor's logo.
     * @var string
     */
    public $logo_url;

    /**
     * Website URL of a telematics vendor.
     * @var string
     */
    public $website_url;

    /**
     * API URL of a telematics vendor.
     * @var string
     */
    public $api_docs_url;

    /**
     * If 1, the vendor is integrated in Route4Me.
     * @var string
     */
    public $is_integrated;

    /**
     * Vendors size.
     * <para>Accepted values:</para>
     * <para>global, regional, local. </para>.
     * @var string
     */
    public $size;

    /**
     * An array of the countries, the vendor is operating.
     * @var Country[]
     */
    public $countries = [];

    /**
     * An array the vendor features.
     * @var TelematicsVendorFeature[]
     */
    public $features = [];

    /**
     * Get vendor(s), search for vendors, compare vendors.
     * @param TelematicsVendorParameters $params
     * @return TelematicsVendorResponse or TelematicsVendorsResponse.
     */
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

    /**
     * Register telematics member.
     * @param TelematicsVendorParameters $params contains:
     * @param int member_id : member ID
     * @param string api_key    : API key
     * @return array from a TelematicsRegisterMemberResponse type object
     * @throws \Route4Me\Exception\ApiError
     */
    public static function RegisterTelematicsMember($params)
    {
        Route4Me::setBaseUrl(Endpoint::BASE_URL);

        $allQueryFields = ['member_id', 'api_key'];

        $vendors = Route4Me::makeRequst([
            'url' => Endpoint::TELEMATICS_REGISTER_MEMBER,
            'method' => 'GET',
            'query' => Route4Me::generateRequestParameters($allQueryFields, $params),
        ]);

        return $vendors;
    }

    /**
     * Get a vendor by ID.
     * @param string $vendorId
     * @return TelematicsVendor type object
     */
    public static function getVendorById($vendorId)
    {
        if ($vendorId != null) {
            return self::GetTelematicsVendors($vendorId);
        } else {
            return null;
        }
    }
}
