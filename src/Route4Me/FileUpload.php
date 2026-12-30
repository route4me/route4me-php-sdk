<?php

namespace Route4Me;

use InvalidArgumentException;
use Route4Me\Enum\Endpoint;

class FileUpload
{
    public static function uploadFile(string $path, string $format = 'json')
    {
        return Route4Me::makeRequst([
            'url' => Endpoint::FILE_UPLOAD,
            'method' => 'POST',
            'query' => ['format' => $format],
            'FILE' => self::readableFile($path),
        ]);
    }

    public static function getFilePreview(string $uploadId, string $format = 'json')
    {
        return Route4Me::makeRequst([
            'url' => Endpoint::FILE_UPLOAD_PREVIEW,
            'method' => 'GET',
            'query' => ['strUploadID' => $uploadId, 'format' => $format],
        ]);
    }

    public static function geocodeFile(string $uploadId, string $path)
    {
        return Route4Me::makeRequst([
            'url' => Endpoint::FILE_UPLOAD_GEOCODE,
            'method' => 'POST',
            'query' => ['strUploadID' => $uploadId],
            'FILE' => self::readableFile($path),
        ]);
    }

    public static function geocodeAddresses(array $addresses)
    {
        return Route4Me::makeRequst([
            'url' => Endpoint::JSON_GEOCODE,
            'method' => 'POST',
            'HTTPHEADER' => 'Content-Type: application/json',
            'body' => ['rows' => array_values($addresses)],
        ]);
    }

    /**
     * Geocode an existing upload using a JSON column-mapping object.
     *
     * Mapping keys and values are forwarded unchanged for server validation.
     * This request does not upload another file.
     *
     * @return mixed The normal decoded API response.
     * @throws InvalidArgumentException If the upload ID is empty.
     */
    public static function geocodeUploadedFile(string $uploadId, array $columnMapping)
    {
        if (trim($uploadId) === '') {
            throw new InvalidArgumentException('An upload ID is required for file geocoding.');
        }

        return Route4Me::makeRequst([
            'url' => Endpoint::FILE_UPLOAD_GEOCODE,
            'method' => 'POST',
            'query' => ['strUploadID' => $uploadId],
            'HTTPHEADER' => 'Content-Type: application/json',
            'body' => (object)$columnMapping,
        ]);
    }

    private static function readableFile(string $path) : string
    {
        $resolved = realpath($path);
        if ($resolved === false || !is_file($resolved) || !is_readable($resolved)) {
            throw new InvalidArgumentException('Expected a readable file to upload.');
        }

        return $resolved;
    }
}
