<?php

namespace Route4Me\Members;

use InvalidArgumentException;
use JsonException;
use Route4Me\Route4Me;
use stdClass;

/**
 * Legacy member mutations on the published www.route4me.com endpoint.
 */
class LegacyMembers
{
    private const PATH = '/api/member/view_users.php';

    /**
     * Update a member using a caller-supplied JSON object with member_id.
     *
     * @param array|stdClass $payload Member ID and fields to update.
     * @return string Successful response bytes; no response schema is assumed.
     */
    public static function update($payload) : string
    {
        return self::request('PUT', $payload);
    }

    /**
     * Delete a member using a caller-supplied JSON object with member_id.
     *
     * @param array|stdClass $payload Member deletion payload.
     * @return string Successful response bytes; no response schema is assumed.
     */
    public static function delete($payload) : string
    {
        return self::request('DELETE', $payload);
    }

    private static function request(string $method, $payload) : string
    {
        if (!is_array($payload) && !$payload instanceof stdClass) {
            throw new InvalidArgumentException('A member JSON object is required.');
        }
        $fields = (array)$payload;
        $id = $fields['member_id'] ?? null;
        if ((!is_int($id) || $id < 1) && (!is_string($id) || !preg_match('/^[0-9]+$/D', $id) || trim($id, '0') === '')) {
            throw new InvalidArgumentException('A positive member_id is required.');
        }

        try {
            json_encode($payload, JSON_THROW_ON_ERROR);
        } catch (JsonException $error) {
            throw new InvalidArgumentException('The member payload must be JSON-serializable.', 0, $error);
        }

        return Route4Me::makeRequst([
            'baseUrl' => 'https://www.route4me.com',
            'url' => self::PATH,
            'method' => $method,
            'HTTPHEADERS' => ['Accept: application/json', 'Content-Type: application/json'],
            'body' => $payload,
            'return_raw' => true,
            'follow_redirects' => false,
        ]);
    }
}
