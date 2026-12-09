<?php

namespace Route4Me\OA;

use Route4Me\Enum\Endpoint;
use Route4Me\Exception\BadParam;
use Route4Me\Route4Me;

/**
 * OA user-vendor accounts, distinct from the OA vendor catalogue.
 */
class UserVendors
{
    /**
     * @param array|object $params password, email, vendor_id, phone_number,
     *     last_name, website, company_name and first_name.
     */
    public function createVendor($params)
    {
        $fields = ['password', 'email', 'vendor_id', 'phone_number', 'last_name', 'website', 'company_name', 'first_name'];
        $body = (object)Route4Me::generateRequestParameters($fields, $params);

        return $this->request('', 'POST', $body, false);
    }

    public function setVendorActive($vendorUserId, $active)
    {
        if (!is_bool($active)) {
            throw new BadParam('The vendor active state must be a boolean.');
        }

        return $this->request($this->vendorPath($vendorUserId), 'PATCH', ['is_active' => $active], false);
    }

    public function getVendors()
    {
        return $this->request('', 'GET');
    }

    public function getActiveVendors()
    {
        return $this->request('/active', 'GET');
    }

    public function getVendor($vendorUserId)
    {
        return $this->request($this->vendorPath($vendorUserId), 'GET');
    }

    /**
     * @param array|object $params is_active, vendor_id, phone_number, last_name,
     *     website, company_name and first_name.
     * @return mixed Complete decoded response, including data.
     */
    public function updateVendor($vendorUserId, $params)
    {
        $fields = ['is_active', 'vendor_id', 'phone_number', 'last_name', 'website', 'company_name', 'first_name'];
        $body = (object)Route4Me::generateRequestParameters($fields, $params);

        return $this->request($this->vendorPath($vendorUserId), 'PUT', $body);
    }

    private function vendorPath($id)
    {
        if ((!is_string($id) && !is_int($id)) || trim((string)$id) === '' || $id === '.' || $id === '..') {
            throw new BadParam('A nonempty vendor user ID is required.');
        }

        return '/' . Route4Me::pathSegment($id);
    }

    private function request($path, $method, $body = null, $followRedirects = true)
    {
        $options = [
            'baseUrl' => '',
            'url' => Endpoint::OA_USER_VENDORS . $path,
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
