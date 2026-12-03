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
    case 'geocode-addresses':
        print_r(FileUpload::geocodeAddresses([['address' => '350 Fifth Avenue, New York, NY']]));
        break;
    default:
        fwrite(STDERR, "Choose upload, preview, geocode-file, or geocode-addresses.\n");
        exit(1);
}
