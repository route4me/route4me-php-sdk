<?php

namespace Route4Me\OA;

use Route4Me\Enum\Endpoint;
use Route4Me\Exception\BadParam;
use Route4Me\Route4Me;

/**
 * OA participant operations returning complete decoded response envelopes.
 */
class Participants
{
    public function getParticipants()
    {
        return $this->request(Endpoint::OA_PARTICIPANTS . '/plain', 'GET');
    }

    public function getInactiveParticipants()
    {
        return $this->request(Endpoint::OA_PARTICIPANTS . '/non-active', 'GET');
    }

    public function getParticipant($participantId)
    {
        return $this->request($this->participantUrl($participantId), 'GET');
    }

    /**
     * @param array|object|null $params Optional limit and offset query parameters.
     */
    public function getTelematicsConnections($params = null)
    {
        $query = Route4Me::generateRequestParameters(['limit', 'offset'], $params);

        return $this->request(Endpoint::OA_USER_TELEMATICS_CONNECTIONS, 'GET', $query);
    }

    public function getTelematicsConnection($participantId, $connectionId)
    {
        return $this->request($this->connectionUrl($participantId, $connectionId), 'GET');
    }

    /**
     * @param array|object $params password, affiliate_user_id, email, phone_number,
     *     last_name, website, company_name, origin_r4m_member_id and first_name.
     */
    public function registerParticipant($params)
    {
        $fields = ['password', 'affiliate_user_id', 'email', 'phone_number', 'last_name', 'website', 'company_name', 'origin_r4m_member_id', 'first_name'];
        $body = (object)Route4Me::generateRequestParameters($fields, $params);

        return $this->request(Endpoint::OA_PARTICIPANTS . '/register', 'POST', [], $body);
    }

    /**
     * @param array|object $params is_active, affiliate_user_id, phone_number,
     *     last_name, first_name, company_name and website.
     */
    public function updateParticipant($participantId, $params)
    {
        $fields = ['is_active', 'affiliate_user_id', 'phone_number', 'last_name', 'first_name', 'company_name', 'website'];
        $body = (object)Route4Me::generateRequestParameters($fields, $params);

        return $this->request($this->participantUrl($participantId), 'PUT', [], $body);
    }

    public function renameTelematicsConnection($participantId, $connectionId, $name)
    {
        if (!is_string($name)) {
            throw new BadParam('The telematics connection name must be a string.');
        }

        return $this->request($this->connectionUrl($participantId, $connectionId), 'PUT', [], ['name' => $name]);
    }

    private function segment($id)
    {
        if ((!is_string($id) && !is_int($id)) || trim((string)$id) === '' || $id === '.' || $id === '..') {
            throw new BadParam('A nonempty participant or telematics connection ID is required.');
        }

        return Route4Me::pathSegment($id);
    }

    private function participantUrl($participantId)
    {
        return Endpoint::OA_PARTICIPANTS . '/' . $this->segment($participantId);
    }

    private function connectionUrl($participantId, $connectionId)
    {
        return $this->participantUrl($participantId) . '/telematics-connection/' . $this->segment($connectionId);
    }

    private function request($url, $method, array $query = [], $body = null)
    {
        $options = [
            'baseUrl' => '',
            'url' => $url,
            'method' => $method,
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
