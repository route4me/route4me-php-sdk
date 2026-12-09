<?php

namespace Route4Me;

use RuntimeException;

function curl_setopt_array($handle, $options)
{
    $GLOBALS['options'] = $options;

    return true;
}

function curl_setopt($handle, $option, $value)
{
    $GLOBALS['options'][$option] = $value;

    return true;
}

function curl_exec($handle)
{
    ++$GLOBALS['transfers'];

    return '{"ok":true}';
}

function curl_getinfo($handle, $option)
{
    return 200;
}

putenv('ROUTE4ME_API_KEY=offline');
$transfers = 0;
$ids = ['vehicle-a', 'vehicle-b'];
$cases = [
    ['GetVehicleLocations', $ids, 'GET', '/vehicles/location', ['ids' => $ids], null],
    ['GetVehicleTrack', [$ids[0]], 'GET', '/vehicles/vehicle-a/track', [], null],
    ['SearchVehicles', $ids, 'POST', '/vehicles/search', [], ['vehicle_ids' => $ids]],
    ['GetVehicleByLicensePlate', ['A B+1'], 'GET', '/vehicles/license', ['vehicle_license_plate' => 'A B+1'], null],
    ['CreateTemporaryVehicle', [$ids[0], 'PLATE', '123'], 'POST', '/vehicles/assign', [], [
        'vehicle_id' => $ids[0], 'vehicle_license_plate' => 'PLATE', 'assigned_member_id' => '123', 'force_assignment' => false,
    ]],
    ['ExecuteVehicleOrder', [$ids[0], '38.25', '-85.75'], 'POST', '/vehicles/execute', [], [
        'vehicle_id' => $ids[0], 'lat' => 38.25, 'lng' => -85.75,
    ]],
    ['GetVehicleProfiles', [], 'GET', '/vehicle-profiles', ['with_pagination' => '1', 'page' => '1', 'perPage' => '20'], null],
    ['GetVehicleProfileById', ['42'], 'GET', '/vehicle-profiles/42', [], null],
    ['DeleteVehicleProfile', ['42'], 'DELETE', '/vehicle-profiles/42', [], null],
    ['UpdateVehicleProfile', ['42', 'New name'], 'PATCH', '/vehicle-profiles/42', [], ['name' => 'New name']],
    ['CreateVehicleProfile', ['Freight'], 'POST', '/vehicle-profiles', [], [
        'name' => 'Freight', 'height' => 3.5, 'width' => 2.5, 'length' => 16, 'height_units' => 'm',
        'width_units' => 'm', 'length_units' => 'm', 'is_predefined' => false, 'is_default' => false,
    ]],
];
foreach ($cases as [$name, $arguments, $method, $path, $query, $expectedBody]) {
    $argv = array_merge([$name . '.php'], $arguments);
    $before = $transfers;
    $started = time();
    ob_start();
    require __DIR__ . '/../examples/Vehicles/V5/' . $name . '.php';
    $output = ob_get_clean();

    $url = parse_url($options[CURLOPT_URL]);
    parse_str($url['query'] ?? '', $actualQuery);
    $actualMethod = $options[CURLOPT_CUSTOMREQUEST] ?? (empty($options[CURLOPT_POST]) ? 'GET' : 'POST');
    if ($transfers !== $before + 1 || json_decode($output, true) !== ['ok' => true]
        || $url['scheme'] !== 'https' || $url['host'] !== 'wh.route4me.com'
        || $url['path'] !== '/modules/api/v5.0' . $path || $actualMethod !== $method
        || $actualQuery !== $query
        || !in_array('Authorization: Bearer offline', $options[CURLOPT_HTTPHEADER], true)
    ) {
        throw new RuntimeException('Incorrect request or output for ' . $name);
    }
    $body = isset($options[CURLOPT_POSTFIELDS]) ? json_decode($options[CURLOPT_POSTFIELDS], true, 512, JSON_THROW_ON_ERROR) : null;
    if ($name === 'CreateTemporaryVehicle') {
        $expires = $body['expires_at'] ?? 0;
        if ($expires < $started + 3600 || $expires > time() + 3600) {
            throw new RuntimeException('Temporary assignment must last an hour');
        }
        unset($body['expires_at']);
    }
    if (is_array($expectedBody)) {
        if (!is_array($body)) {
            throw new RuntimeException('Missing JSON body for ' . $name);
        }
        ksort($expectedBody);
        ksort($body);
    }
    if ($body !== $expectedBody) {
        throw new RuntimeException('Incorrect request body for ' . $name);
    }
}
