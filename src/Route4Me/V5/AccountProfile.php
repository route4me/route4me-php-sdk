<?php

namespace Route4Me\V5;

use Route4Me\Common as Common;
use Route4Me\Exception\ApiError;
use Route4Me\Route4Me;
use Route4Me\V5\Enum\Endpoint;

/**
 * Account profile.
 */
class AccountProfile extends Common
{
    /**
     * Account profile email.
     * @var type string
     */
    public $email;

    /**
     * Account member ID.
     * @var type integer
     */
    public $member_id;

    /**
     * Account API key.
     * @var type string
     */
    public $api_key;

    /**
     * Account root member ID.
     * @var type integer
     */
    public $root_member_id;

    /**
     * Preferred units of the account.
     * @var type string
     */
    public $preferred_units;

    /**
     * Get the account profile from the V5 profile API.
     *
     * @return mixed Decoded account profile response.
     * @throws ApiError
     */
    public static function getAccountProfile()
    {
        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::ACCOUNT_PROFILE,
            'method' => 'GET',
        ]);
    }
}
