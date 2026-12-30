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
     * @param TelematicsVendorParameters|array|null $params
     * @return array|null Complete list envelope, or the first data item for vendor_id.
     */
    public static function GetTelematicsVendors($params)
    {
        $allQueryFields = ['vendor_id', 'is_integrated', 'page', 'per_page', 'country', 'feature', 'search', 'vendors', 'size'];
        $query = Route4Me::generateRequestParameters($allQueryFields, $params);
        $singleVendor = isset($query['vendor_id']);
        $vendorIds = $singleVendor ? [$query['vendor_id']] : ($query['vendors'] ?? []);
        unset($query['vendor_id'], $query['vendors']);

        // Preserve comma-separated comparison inputs while sending the V5 array format.
        if (is_string($vendorIds)) {
            $vendorIds = array_filter(array_map('trim', explode(',', $vendorIds)), static function ($id) {
                return $id !== '';
            });
        }
        $queryString = http_build_query($query);
        foreach ((array)$vendorIds as $vendorId) {
            $queryString .= ($queryString === '' ? '' : '&') . 'vendors%5B%5D=' . rawurlencode((string)$vendorId);
        }

        $vendors = Route4Me::makeRequst([
            'baseUrl' => Endpoint::TELEMATICS_VENDORS,
            'url' => $queryString === '' ? '' : '?' . $queryString,
            'method' => 'GET',
        ]);

        return $singleVendor ? ($vendors['data'][0] ?? null) : $vendors;
    }

    /**
     * Returns a random telematics vendor (for tests).
     * @param $offset integer
     * @param $limit integer
     * @return string|int|null Vendor ID, or null when the requested range is empty.
     */
    public static function GetRandomVendorID($offset, $limit)
    {
        $allVendors = self::GetTelematicsVendors(null);
        $vendors = $allVendors['data'] ?? null;
        if (!is_array($vendors)) {
            return null;
        }
        $vendors = array_values($vendors);
        $offset = (int)$offset;
        $limit = min((int)$limit, count($vendors) - 1);
        if ($offset < 0 || $offset > $limit) {
            return null;
        }

        $randNumber = rand($offset, $limit);

        return $vendors[$randNumber]['id'] ?? null;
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
     * @return array|null First vendor data item, or null when no vendor was found.
     */
    public static function getVendorById($vendorId)
    {
        if ($vendorId != null) {
            return self::GetTelematicsVendors(['vendor_id' => $vendorId]);
        } else {
            return null;
        }
    }
}
