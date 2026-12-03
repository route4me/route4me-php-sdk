<?php

namespace Route4Me\V5\Notes;

use Route4Me\Route4Me;
use Route4Me\V5\Enum\Endpoint;

class CustomNoteTypes
{
    /**
     * Create a custom note type from its type and values fields.
     * @param array $params
     * @return array
     * @throws \Route4Me\Exception\ApiError
     */
    public function createCustomNoteType(array $params)
    {
        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::CUSTOM_NOTE_TYPE,
            'method' => 'POST',
            'body' => Route4Me::generateRequestParameters(['type', 'values'], $params),
            'HTTPHEADER' => 'Content-Type: application/json',
        ]);
    }

    /**
     * Retrieve all custom note types, preserving the API response.
     * @return array
     * @throws \Route4Me\Exception\ApiError
     */
    public function getAllCustomNoteTypes()
    {
        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::CUSTOM_NOTE_TYPE,
            'method' => 'GET',
        ]);
    }
}
