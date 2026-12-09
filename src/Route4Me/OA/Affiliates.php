<?php

namespace Route4Me\OA;

use Route4Me\Enum\Endpoint;
use Route4Me\Exception\BadParam;
use Route4Me\Route4Me;

class Affiliates
{
    /**
     * @param array|object $params password, last_name, phone_number, email,
     *     first_name, company_name and website.
     */
    public function createAffiliate($params)
    {
        $fields = ['password', 'last_name', 'phone_number', 'email', 'first_name', 'company_name', 'website'];
        $body = (object)Route4Me::generateRequestParameters($fields, $params);

        return $this->request('', 'POST', [], $body, false);
    }

    /**
     * Set the explicit active state using the published PATCH operation.
     */
    public function setAffiliateActive($affiliateId, $active)
    {
        if (!is_bool($active)) {
            throw new BadParam('The affiliate active state must be a boolean.');
        }

        return $this->request($this->affiliatePath($affiliateId), 'PATCH', [], ['is_active' => $active], false);
    }

    /**
     * List OA user affiliates with the optional published limit parameter.
     * @param array|object|null $params Optional limit query parameter.
     * @return mixed Complete decoded response, including data.
     * @throws \Route4Me\Exception\ApiError
     */
    public function getAffiliates($params = null)
    {
        return $this->request('', 'GET', Route4Me::generateRequestParameters(['limit'], $params));
    }

    /**
     * List active OA user affiliates.
     * @return mixed Complete decoded response, including data.
     * @throws \Route4Me\Exception\ApiError
     */
    public function getActiveAffiliates()
    {
        return $this->request('/active', 'GET');
    }

    /**
     * Retrieve one OA user affiliate by ID.
     * @param int|string $affiliateId Affiliate user identifier.
     * @return mixed Complete decoded response, including data.
     * @throws BadParam
     * @throws \Route4Me\Exception\ApiError
     */
    public function getAffiliate($affiliateId)
    {
        return $this->request($this->affiliatePath($affiliateId), 'GET');
    }

    /**
     * Update the published OA affiliate fields.
     * @param int|string $affiliateId Affiliate user identifier.
     * @param array|object $params is_active, company_name, first_name,
     *     phone_number, email, website and last_name.
     * @return mixed Complete decoded response, including data.
     * @throws BadParam
     * @throws \Route4Me\Exception\ApiError
     */
    public function updateAffiliate($affiliateId, $params)
    {
        $fields = ['is_active', 'company_name', 'first_name', 'phone_number', 'email', 'website', 'last_name'];
        $body = (object)Route4Me::generateRequestParameters($fields, $params);

        return $this->request($this->affiliatePath($affiliateId), 'PUT', [], $body);
    }

    private function affiliatePath($affiliateId)
    {
        if ((!is_string($affiliateId) && !is_int($affiliateId)) || trim((string)$affiliateId) === ''
            || $affiliateId === '.' || $affiliateId === '..') {
            throw new BadParam('A nonempty affiliate user ID is required.');
        }

        return '/' . Route4Me::pathSegment($affiliateId);
    }

    private function request($path, $method, array $query = [], $body = null, $followRedirects = true)
    {
        $options = [
            'baseUrl' => '',
            'url' => Endpoint::OA_AFFILIATES . $path,
            'method' => $method,
            'follow_redirects' => $followRedirects,
            'query' => $query,
            'HTTPHEADERS' => ['Accept: application/json'],
        ];
        if ($body !== null) {
            $options['HTTPHEADER'] = 'Content-Type: application/json';
            $options['body'] = $body;
        }

        return Route4Me::makeRequst($options);
    }
}
