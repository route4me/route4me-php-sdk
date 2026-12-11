<?php

use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\Route4Me;
use Route4Me\V5\Facilities\Facilities;

require __DIR__ . '/../../vendor/autoload.php';

$key = getenv('ROUTE4ME_API_KEY');
if ($key === false || $key === '') {
    fwrite(STDERR, 'Set ROUTE4ME_API_KEY before working with facilities.' . PHP_EOL);
    exit(1);
}
Route4Me::setApiKey($key);

try {
    switch ($argv[1] ?? '') {
        case 'list':
            $result = Facilities::getFacilities(['page' => 1, 'per_page' => 20]);
            break;
        case 'types':
            $result = Facilities::getFacilityTypes();
            break;
        case 'type':
            $typeId = filter_var($argv[2] ?? '', FILTER_VALIDATE_INT);
            if ($typeId === false) {
                throw new BadParam('Supply a numeric facility type ID.');
            }
            $result = Facilities::getFacilityType($typeId);
            break;
        case 'get':
            $result = Facilities::getFacility($argv[2] ?? '');
            break;
        case 'delete':
            $result = Facilities::deleteFacility($argv[2] ?? '');
            break;
        case 'create':
        case 'update':
            $create = $argv[1] === 'create';
            $file = $argv[$create ? 2 : 3] ?? '';
            if (!is_file($file) || !is_readable($file)) {
                throw new BadParam('Supply a readable facility JSON file.');
            }
            $data = json_decode(file_get_contents($file), false, 512, JSON_THROW_ON_ERROR);
            if (!($data instanceof stdClass)) {
                throw new BadParam('The facility file must contain a JSON object.');
            }
            $result = $create
                ? Facilities::createFacility(get_object_vars($data))
                : Facilities::updateFacility($argv[2] ?? '', get_object_vars($data));
            break;
        default:
            throw new BadParam('Choose list, get, types, type, create, update, or delete.');
    }
    echo json_encode($result, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . PHP_EOL;
} catch (BadParam | JsonException $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
} catch (ApiError $error) {
    fwrite(STDERR, 'Facility request failed (code ' . $error->getCode() . ').' . PHP_EOL);
    exit(1);
}
