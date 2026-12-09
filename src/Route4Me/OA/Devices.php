<?php

namespace Route4Me\OA;

use Route4Me\Enum\Endpoint;
use Route4Me\Exception\BadParam;
use Route4Me\Route4Me;

/**
 * OA member-device readers. Complete decoded responses retain their envelopes.
 */
class Devices
{
    public function getDevices()
    {
        return $this->request('/devices');
    }

    public function getMemberDevices($memberId)
    {
        return $this->request('/' . $this->segment($memberId) . '/devices');
    }

    public function getDevice($deviceId)
    {
        return $this->request('/devices/' . $this->segment($deviceId));
    }

    /**
     * @return mixed The published track response is a bare array of points.
     */
    public function getDeviceTrack($deviceId)
    {
        return $this->request('/devices/' . $this->segment($deviceId) . '/track');
    }

    /**
     * Retrieve a stop by its timestamp, not by a separate stop identifier.
     */
    public function getDeviceStop($deviceId, $timestamp)
    {
        return $this->request('/devices/' . $this->segment($deviceId) . '/stops/' . $this->segment($timestamp));
    }

    private function segment($value)
    {
        if ((!is_string($value) && !is_int($value)) || trim((string)$value) === '' || $value === '.' || $value === '..') {
            throw new BadParam('A nonempty member ID, device ID or stop timestamp is required.');
        }

        return Route4Me::pathSegment($value);
    }

    private function request($path)
    {
        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::OA_MEMBERS . $path,
            'method' => 'GET',
            'HTTPHEADERS' => ['Accept: application/json'],
        ]);
    }
}
