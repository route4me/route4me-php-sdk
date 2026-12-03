<?php

namespace Route4Me;

use ErrorException;
use Route4Me\V5\Addresses\Address as AddressV5;
use Route4Me\V5\OptimizationProblemParams as OptimizationProblemParamsV5;
use RuntimeException;

spl_autoload_register(static function ($class) {
    $path = __DIR__ . '/../src/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});

// Constructing optimization parameters must never open a provider connection.
function curl_init()
{
    throw new RuntimeException('Depot regression attempted an HTTP request');
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);

$versions = [
    'V4' => [OptimizationProblemParams::class, Address::class],
    'V5' => [OptimizationProblemParamsV5::class, AddressV5::class],
];
foreach ($versions as $version => [$paramsClass, $addressClass]) {
    $arrayStop = ['address' => 'Offline array stop', 'is_depot' => false];
    $objectStop = $addressClass::fromArray(['address' => 'Offline object stop', 'is_depot' => false]);
    $arrayDepot = ['address' => 'Offline array depot', 'is_depot' => true];
    $objectDepot = $addressClass::fromArray(['address' => 'Offline object depot', 'is_depot' => true]);
    foreach ([[$arrayStop, $objectStop], []] as $stops) {
        foreach ([[$arrayDepot], [$objectDepot], [$arrayDepot, $objectDepot]] as $depots) {
            $input = ['parameters' => [], 'addresses' => $stops, 'depots' => $depots];
            $original = serialize($input);
            $params = $paramsClass::fromArray($input);
            if (serialize($input) !== $original || count($params->addresses) !== count($stops)
                || count($params->depots) !== count($depots)) {
                throw new RuntimeException($version . ' depot and address collections changed');
            }
            foreach (['addresses' => $stops, 'depots' => $depots] as $field => $expected) {
                $serialized = $field === 'addresses' ? $params->getAddressesArray() : $params->getDepotsArray();
                if (count($serialized) !== count($expected)) {
                    throw new RuntimeException($version . ' serialized collection count changed');
                }
                foreach ($expected as $index => $item) {
                    $actual = $params->{$field}[$index];
                    $values = is_array($item) ? $item : $item->toArray();
                    if (!($actual instanceof $addressClass)
                        || (is_object($item) && $actual !== $item)
                        || $serialized[$index]['address'] !== $values['address']
                        || $serialized[$index]['is_depot'] !== $values['is_depot']) {
                        throw new RuntimeException($version . ' depot or address values changed');
                    }
                }
            }
        }
    }
    $withoutDepots = $paramsClass::fromArray(['parameters' => [], 'addresses' => [$objectStop]]);
    if ($withoutDepots->addresses !== [$objectStop] || $withoutDepots->depots !== []
        || $withoutDepots->getDepotsArray() !== []) {
        throw new RuntimeException($version . ' absent depot collection changed');
    }
    echo $version . ': array, prebuilt, mixed and depot-only collections passed.' . PHP_EOL;
}
restore_error_handler();
