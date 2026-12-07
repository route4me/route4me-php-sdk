<?php

namespace Route4Me\OA;

use Route4Me\Exception\BadParam;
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

    /**
     * Send the published bodyless OA logout request.
     *
     * The optional existing session cookie is sent only to this OA request.
     * No session, cookie name or token scheme is created or stored by the SDK.
     *
     * @param string|null $sessionCookie Complete Cookie header value, without control characters.
     * @return mixed Complete decoded response, using normal SDK error handling.
     * @throws BadParam
     * @throws \Route4Me\Exception\ApiError
     */
    public static function logout(?string $sessionCookie = null)
    {
        if ($sessionCookie !== null && preg_match('/[\x00-\x1F\x7F]/', $sessionCookie)) {
            throw new BadParam('The OA session cookie must not contain control characters.');
        }
        $headers = ['Accept: application/json'];
        if ($sessionCookie !== null && $sessionCookie !== '') {
            $headers[] = 'Cookie: ' . $sessionCookie;
        }

        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => 'https://oa.route4me.com/api/v1/user/logout',
            'method' => 'GET',
            'include_api_key' => false,
            'follow_redirects' => false,
            'HTTPHEADERS' => $headers,
        ]);
    }
}
