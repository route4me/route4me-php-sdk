<?php

namespace Route4Me\V5\TeamManagement;

use CURLFile;
use Route4Me\Exception\BadParam;
use Route4Me\Route4Me;
use Route4Me\V5\Enum\Endpoint;

class Files
{
    /**
     * Upload one file with optional tags.
     * @param string $path Readable local file path.
     * @param string|null $tags Omit the tags field when null.
     * @return mixed Complete decoded file response.
     * @throws BadParam
     */
    public function upload($path, $tags = null)
    {
        if (!is_string($path) || trim($path) === '' || strpos($path, "\0") !== false
            || ($tags !== null && !is_string($tags))) {
            throw new BadParam('Supply a readable file path and optional tags as a string.');
        }
        $resolved = realpath($path);
        if ($resolved === false || !is_file($resolved) || !is_readable($resolved)) {
            throw new BadParam('The team upload file must be readable.');
        }

        $body = ['upload_file' => new CURLFile($resolved)];
        if ($tags !== null) {
            $body['tags'] = $tags;
        }

        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::FILES,
            'method' => 'POST',
            'HTTPHEADERS' => ['Accept: application/json'],
            'HTTPHEADER' => 'Content-Type: multipart/form-data',
            'body' => $body,
        ]);
    }
}
