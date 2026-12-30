<?php

namespace Route4Me\V5\Notes;

use Route4Me\Exception\BadParam;
use Route4Me\Route4Me;
use Route4Me\V5\Enum\Endpoint;

/**
 * V5 note operations. Responses retain the API's resource or collection envelope.
 */
class Notes
{
    private const NOTE_FIELDS = [
        'route_id', 'strNoteContents', 'address_id', 'destination_uuid', 'strUpdateType',
        'dev_lat', 'dev_lng', 'remote_speed', 'remote_altitude', 'device_type',
        'custom_note_type', 'utc_time', 'workflow_id', 'workflow_action_id',
    ];

    /**
     * Create a route or destination note from its JSON fields.
     * Required fields are route_id and strNoteContents. Supply workflow_id and
     * workflow_action_id to associate the note with a workflow action.
     * @param array $params
     * @return mixed
     * @throws \Route4Me\Exception\ApiError
     */
    public function createNote(array $params)
    {
        $fields = array_merge(self::NOTE_FIELDS, ['upload_type']);

        return $this->request('', 'POST', [], Route4Me::generateRequestParameters($fields, $params));
    }

    /**
     * Create multiple notes with notes and optional device_type JSON fields.
     * Each item supports the note fields and an optional upload_id.
     * @param array $params
     * @return mixed
     * @throws BadParam
     * @throws \Route4Me\Exception\ApiError
     */
    public function bulkCreateNotes(array $params)
    {
        $body = Route4Me::generateRequestParameters(['notes', 'device_type'], $params);
        if (isset($body['notes'])) {
            if (!is_array($body['notes'])) {
                throw new BadParam('notes must be an array');
            }
            $fields = array_merge(self::NOTE_FIELDS, ['upload_id']);
            foreach ($body['notes'] as $index => $note) {
                if (!is_array($note)) {
                    throw new BadParam('Each note must be an array of fields');
                }
                $body['notes'][$index] = Route4Me::generateRequestParameters($fields, $note);
            }
        }

        return $this->request('/bulk-create', 'POST', [], $body);
    }

    /**
     * Retrieve a note by its integer or string identifier.
     * @param int|string $noteId
     * @return mixed
     * @throws BadParam
     * @throws \Route4Me\Exception\ApiError
     */
    public function getNote($noteId)
    {
        return $this->request('/' . $this->encodeIdentifier($noteId), 'GET');
    }

    /**
     * Update a note using POST and the supplied JSON fields.
     * The API requires strNoteContents and clears strUpdateType and device_type
     * when omitted. Pass their current values to keep them unchanged.
     * Optional fields include workflow_id and workflow_action_id.
     * @param int|string $noteId
     * @param array $params
     * @return mixed
     * @throws BadParam
     * @throws \Route4Me\Exception\ApiError
     */
    public function updateNote($noteId, array $params)
    {
        if (!isset($params['strNoteContents'])) {
            throw new BadParam('strNoteContents is required to update a note.');
        }
        $fields = ['strNoteContents', 'strUpdateType', 'device_type', 'custom_note_type', 'workflow_id', 'workflow_action_id'];

        return $this->request('/' . $this->encodeIdentifier($noteId), 'POST', [], Route4Me::generateRequestParameters($fields, $params));
    }

    /**
     * Delete the explicitly selected note.
     * @param int|string $noteId
     * @return mixed
     * @throws BadParam
     * @throws \Route4Me\Exception\ApiError
     */
    public function deleteNote($noteId)
    {
        return $this->request('/' . $this->encodeIdentifier($noteId), 'DELETE', [], []);
    }

    /**
     * Retrieve a route's notes with optional page and per_page query fields.
     * @param string $routeId
     * @param array $params
     * @return mixed
     * @throws BadParam
     * @throws \Route4Me\Exception\ApiError
     */
    public function getNotesByRoute($routeId, array $params = [])
    {
        $query = Route4Me::generateRequestParameters(['page', 'per_page'], $params);

        return $this->request('/route/' . $this->encodeIdentifier($routeId), 'GET', $query);
    }

    /**
     * Retrieve destination notes with optional page and per_page query fields.
     * @param int|string $routeDestinationId
     * @param array $params
     * @return mixed
     * @throws BadParam
     * @throws \Route4Me\Exception\ApiError
     */
    public function getNotesByDestination($routeDestinationId, array $params = [])
    {
        $query = Route4Me::generateRequestParameters(['page', 'per_page'], $params);

        return $this->request('/destination/' . $this->encodeIdentifier($routeDestinationId), 'GET', $query);
    }

    /**
     * List custom types exposed by the Notes resource.
     * @return mixed
     * @throws \Route4Me\Exception\ApiError
     */
    public function getNoteCustomTypes()
    {
        return $this->request('/custom-types', 'GET');
    }

    /**
     * Create a Notes custom type from note_custom_type, note_custom_type_values
     * and optional note_custom_field_type JSON fields.
     * @param array $params
     * @return mixed
     * @throws \Route4Me\Exception\ApiError
     */
    public function createNoteCustomType(array $params)
    {
        $fields = ['note_custom_type', 'note_custom_type_values', 'note_custom_field_type'];

        return $this->request('/custom-types', 'POST', [], Route4Me::generateRequestParameters($fields, $params));
    }

    private function encodeIdentifier($identifier)
    {
        if ((!is_string($identifier) && !is_int($identifier)) || trim((string)$identifier) === ''
            || $identifier === '.' || $identifier === '..') {
            throw new BadParam('A nonempty integer or string identifier is required');
        }

        return rawurlencode((string)$identifier);
    }

    private function request($path, $method, array $query = [], $body = null)
    {
        $options = [
            'baseUrl' => '',
            'url' => Endpoint::NOTES . $path,
            'method' => $method,
            'query' => $query,
        ];
        if ($body !== null) {
            $options['body'] = (object)$body;
            $options['HTTPHEADER'] = 'Content-Type: application/json';
        }

        return Route4Me::makeRequst($options);
    }
}
