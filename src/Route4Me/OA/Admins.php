<?php

namespace Route4Me\OA;

use Route4Me\Enum\Endpoint;
use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\Route4Me;

class Admins
{
    /**
     * @param array|object $params company_name, first_name, password, last_name,
     *     website, email and phone_number.
     */
    public function createAdmin($params)
    {
        $fields = ['company_name', 'first_name', 'password', 'last_name', 'website', 'email', 'phone_number'];
        $body = (object)Route4Me::generateRequestParameters($fields, $params);

        return $this->request('', 'POST', $body, false);
    }

    public function setAdminActive($adminId, $active)
    {
        if (!is_bool($active)) {
            throw new BadParam('The administrator active state must be a boolean.');
        }

        return $this->request($this->adminPath($adminId), 'PATCH', ['is_active' => $active], false);
    }

    /**
     * List OA user administrators.
     * @return mixed Complete decoded response, including data.
     * @throws ApiError
     */
    public function getAdmins()
    {
        return $this->request('', 'GET');
    }

    /**
     * List active OA user administrators.
     * @return mixed Complete decoded response, including data.
     * @throws ApiError
     */
    public function getActiveAdmins()
    {
        return $this->request('/active', 'GET');
    }

    /**
     * Retrieve one OA user administrator by ID.
     * @param int|string $adminId Administrator user identifier.
     * @return mixed Complete decoded response, including data.
     * @throws BadParam
     * @throws ApiError
     */
    public function getAdmin($adminId)
    {
        return $this->request($this->adminPath($adminId), 'GET');
    }

    /**
     * Update the published OA administrator fields.
     * @param int|string $adminId Administrator user identifier.
     * @param array|object $params website, last_name, password, is_active,
     *     phone_number, first_name, locale, timezone and company_name.
     * @return mixed Complete decoded response, including data.
     * @throws BadParam
     * @throws ApiError
     */
    public function updateAdmin($adminId, $params)
    {
        $fields = ['website', 'last_name', 'password', 'is_active', 'phone_number', 'first_name', 'locale', 'timezone', 'company_name'];
        $body = (object)Route4Me::generateRequestParameters($fields, $params);

        return $this->request($this->adminPath($adminId), 'PUT', $body);
    }

    private function adminPath($adminId)
    {
        if ((!is_string($adminId) && !is_int($adminId)) || trim((string)$adminId) === ''
            || $adminId === '.' || $adminId === '..') {
            throw new BadParam('A nonempty administrator user ID is required.');
        }

        return '/' . Route4Me::pathSegment($adminId);
    }

    private function request($path, $method, $body = null, $followRedirects = true)
    {
        $options = [
            'baseUrl' => '',
            'url' => Endpoint::OA_ADMINS . $path,
            'method' => $method,
            'follow_redirects' => $followRedirects,
            'HTTPHEADERS' => ['Accept: application/json'],
        ];
        if ($body !== null) {
            $options['HTTPHEADER'] = 'Content-Type: application/json';
            $options['body'] = $body;
        }

        return Route4Me::makeRequst($options);
    }
}
