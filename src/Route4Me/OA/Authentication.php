<?php

namespace Route4Me\OA;

use Route4Me\Route4Me;

class Authentication
{
    /**
     * Log in to OA and return the complete response containing the user and token.
     */
    public static function login(string $email, string $password)
    {
        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => 'https://oa.route4me.com/api/v1/user/login',
            'method' => 'POST',
            'include_api_key' => false,
            'follow_redirects' => false,
            'HTTPHEADERS' => ['Content-Type: application/json', 'Accept: application/json'],
            'body' => ['email' => $email, 'password' => $password],
        ]);
    }
}
