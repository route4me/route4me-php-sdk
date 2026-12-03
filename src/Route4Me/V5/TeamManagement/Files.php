<?php

namespace Route4Me\V5\TeamManagement;

use CURLFile;
use Route4Me\Exception\BadParam;
use Route4Me\Route4Me;
use Route4Me\V5\Enum\Endpoint;

class Files
{
    /**
     * Upload a team file using the published Excel upload operation.
     * @param string $path Readable local file path.
     * @param string $tags Tags form field, passed through without reinterpretation.
     * @return mixed Complete decoded file response.
     * @throws BadParam
     */
    public function upload($path, $tags)
    {
        if (!is_string($path) || trim($path) === '' || strpos($path, "\0") !== false || !is_string($tags)) {
            throw new BadParam('A readable file path and a tags string are required.');
        }
        $resolved = realpath($path);
        if ($resolved === false || !is_file($resolved) || !is_readable($resolved)) {
            throw new BadParam('The team upload file must be readable.');
        }

        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::TEAM_FILES,
            'method' => 'POST',
            'HTTPHEADERS' => ['Accept: application/json'],
            'HTTPHEADER' => 'Content-Type: multipart/form-data',
            'body' => ['upload_file' => new CURLFile($resolved), 'tags' => $tags],
        ]);
    }
}
