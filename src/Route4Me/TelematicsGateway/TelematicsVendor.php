<?php

namespace Route4Me\TelematicsGateway;

use Route4Me\Common as Common;
use Route4Me\Enum\Endpoint;
use Route4Me\Exception\BadParam;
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
     * Retrieve gateway vendor information for a telematics API token.
     * This uses the V4 gateway resource, separate from the public vendor catalog.
     * @return mixed Complete decoded gateway vendor response.
     * @throws BadParam
     */
    public static function getTelematicsVendorsInfo(string $apiToken)
    {
        if (trim($apiToken) === '') {
            throw new BadParam('A telematics API token is required.');
        }

        return Route4Me::makeRequst([
            'baseUrl' => Endpoint::BASE_URL,
            'url' => Endpoint::TELEMATICS_VENDORS_INFO,
            'method' => 'GET',
            'query' => ['api_token' => $apiToken],
        ]);
    }

    /**
     * Returns a random telematics vendor (for tests).
     * @param $offset integer
     * @param $limit integer
     * @return Telematics vendor
     */
    public static function GetRandomVendorID($offset, $limit)
    {
        $allVendors = self::GetTelematicsVendors(null);
        $vendorsNumber = sizeof($allVendors['vendors']);

        if ($vendorsNumber < $limit) {
            if ($vendorsNumber > $offset) {
                $limit = $vendorsNumber;
            } else {
                if ($vendorsNumber == $offset) {
                    return $allVendors['vendors'][$offset]->{'vendor_id'};
                } else {
                    echo 'The vendors numbers are less than offset';

                    return null;
                }
            }
        }

        $randNumber = rand($offset, $limit);

        return $allVendors['vendors'][$randNumber]['id'];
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
