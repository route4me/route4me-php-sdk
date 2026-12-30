<?php

use Route4Me\FileUpload;
use Route4Me\Route4Me;

require_once __DIR__ . '/../../vendor/autoload.php';

$key = getenv('ROUTE4ME_API_KEY');
if (!$key) {
    fwrite(STDERR, "Set ROUTE4ME_API_KEY before running the example.\n");
    exit(1);
}
Route4Me::setApiKey($key);

switch ($argv[1] ?? '') {
    case 'upload':
        if ($argc === 3) {
            print_r(FileUpload::uploadFile($argv[2]));
            break;
        }
        exit("Usage: upload FILE\n");
    case 'preview':
        if ($argc === 3) {
            print_r(FileUpload::getFilePreview($argv[2]));
            break;
        }
        exit("Usage: preview UPLOAD_ID\n");
    case 'geocode-file':
        if ($argc === 4) {
            print_r(FileUpload::geocodeFile($argv[2], $argv[3]));
            break;
        }
        exit("Usage: geocode-file UPLOAD_ID FILE\n");
    case 'geocode-uploaded':
        if ($argc !== 4 || trim($argv[2]) === '' || !is_file($argv[3]) || !is_readable($argv[3])) {
            fwrite(STDERR, "Usage: geocode-uploaded UPLOAD_ID READABLE_MAPPING_JSON_FILE\n");
            exit(1);
        }
        $mapping = json_decode(file_get_contents($argv[3]), false, 512, JSON_THROW_ON_ERROR);
        if (!($mapping instanceof stdClass)) {
            fwrite(STDERR, "Expected a JSON column-mapping object.\n");
            exit(1);
        }
        $result = FileUpload::geocodeUploadedFile($argv[2], (array)$mapping);
        // Use the decoded result in your application without printing account data.
        echo 'Uploaded-file geocoding response received.' . PHP_EOL;
        break;
    case 'geocode-addresses':
        $addresses = [['address' => '350 Fifth Avenue, New York, NY']];
        if ($argc > 3 || ($argc === 3 && (!is_file($argv[2]) || !is_readable($argv[2])))) {
            fwrite(STDERR, "Usage: geocode-addresses [READABLE_JSON_FILE]\n");
            exit(1);
        }
        if ($argc === 3) {
            $addresses = json_decode(file_get_contents($argv[2]), false, 512, JSON_THROW_ON_ERROR);
            if (!is_array($addresses) || !$addresses) {
                fwrite(STDERR, "Expected a JSON array of address objects.\n");
                exit(1);
            }
            foreach ($addresses as $row) {
                if (!($row instanceof stdClass)) {
                    fwrite(STDERR, "Each address must be a JSON object.\n");
                    exit(1);
                }
            }
        }
        print_r(FileUpload::geocodeAddresses($addresses));
        break;
    default:
        fwrite(STDERR, "Choose upload, preview, geocode-file, geocode-uploaded, or geocode-addresses.\n");
        exit(1);
}
