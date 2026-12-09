<?php

namespace Route4Me\OA;

use Route4Me\Enum\Endpoint;
use Route4Me\Exception\BadParam;
use Route4Me\Route4Me;

/**
 * OA API-key operations authenticated by an explicit x-auth-token header.
 */
class ApiKeys
{
    private $authToken;

    public function __construct($authToken)
    {
        if (!is_string($authToken) || trim($authToken) === '' || strpbrk($authToken, "\r\n\0") !== false) {
            throw new BadParam('A nonempty OA authentication token without line breaks or null bytes is required.');
        }
        $this->authToken = $authToken;
    }

    /**
     * @param array|object|null $params Optional offset and limit query fields.
     * @return mixed Complete decoded response, including data and metadata.
     */
    public function getApiKeys($params = null)
    {
        return $this->request('GET', Route4Me::generateRequestParameters(['offset', 'limit'], $params));
    }

    public function createApiKey($userId)
    {
        if ((!is_string($userId) && !is_int($userId)) || trim((string)$userId) === '') {
            throw new BadParam('A nonempty OA user ID is required.');
        }

        return $this->request('POST', [], ['user_id' => (string)$userId]);
    }

    private function request($method, array $query, $body = null)
    {
        $options = [
            'baseUrl' => '',
            'url' => Endpoint::OA_API_KEYS,
            'method' => $method,
            'include_api_key' => false,
            'follow_redirects' => false,
            'query' => $query,
            'HTTPHEADERS' => ['Accept: application/json', 'x-auth-token: ' . $this->authToken],
        ];
        if ($body !== null) {
            $options['HTTPHEADER'] = 'Content-Type: application/json';
            $options['body'] = $body;
        }

        return Route4Me::makeRequst($options);
    }
}
