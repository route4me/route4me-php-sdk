<?php

if (($argv[1] ?? null) === 'direct-include') {
    require_once __DIR__ . '/../src/Route4Me/Common.php';
    require_once __DIR__ . '/../src/Route4Me/V5/Addresses/GeoPoint.php';
    $point = Route4Me\V5\GeoPoint::fromArray(['lat' => 0.0, 'lng' => -1.0]);
    if (get_class($point) !== Route4Me\V5\GeoPoint::class || $point->toArray() !== ['lat' => 0.0, 'lng' => -1.0]) {
        throw new RuntimeException('Loading the old file path changed the legacy GeoPoint model');
    }

    return;
}

require_once __DIR__ . '/../vendor/autoload.php';

// Load each public name through Composer, rather than including model files.
// Run in both orders to catch aliases or redeclarations that depend on load order.
$classes = [
    Route4Me\V5\Addresses\GeoPoint::class,
    Route4Me\V5\GeoPoint::class,
];
if (isset($argv[1]) && $argv[1] === 'legacy-first') {
    $classes = array_reverse($classes);
}

foreach ($classes as $class) {
    $point = new $class();
    if (!($point instanceof Route4Me\Common) || $point->toArray() !== []) {
        throw new RuntimeException('Unexpected empty GeoPoint for ' . $class);
    }

    $coordinates = ['lat' => 0.0, 'lng' => -73.9857];
    $point = $class::fromArray($coordinates + ['ignored' => true]);
    if (get_class($point) !== $class || $point->toArray() !== $coordinates) {
        throw new RuntimeException('GeoPoint hydration changed for ' . $class);
    }
}

// The V4 point remains a separate public model with the same coordinates.
$point = Route4Me\GeoPoint::fromArray(['lat' => 40.7484, 'lng' => 0.0]);
if ($point->toArray() !== ['lat' => 40.7484, 'lng' => 0.0]) {
    throw new RuntimeException('Existing GeoPoint coordinates changed');
}
