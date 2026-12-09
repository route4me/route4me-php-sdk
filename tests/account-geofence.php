<?php

namespace Route4Me;

use InvalidArgumentException;
use Route4Me\Exception\ApiError;
use RuntimeException;

spl_autoload_register(static function ($class) {
    $path = __DIR__ . '/../src/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});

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
    ++$GLOBALS['calls'];

    return $GLOBALS['response'];
}

function curl_getinfo($handle, $option)
{
    return $GLOBALS['status'];
}

Route4Me::setApiKey('offline');
Route4Me::setBaseUrl('https://example.invalid');
$calls = 0;
$status = 200;
$settings = ['geofence_type' => 'circle', 'geofence_size' => 30, 'geofence_time_on_site' => 0, 'id' => 'ignored'];
$fields = ['geofence_type' => 'circle', 'geofence_size' => '30', 'geofence_time_on_site' => '0'];
foreach (["opaque\0reply\n", '{"success":true}', ''] as $response) {
    $reply = AccountSettings::updateGeofence($settings);
    if ($reply !== $response || $options[CURLOPT_URL] !== 'https://api.route4me.com/actions/myAccount_settings_action.php'
        || !in_array('Authorization: Bearer offline', $options[CURLOPT_HTTPHEADER], true)
        || ($options[CURLOPT_POST] ?? null) !== 1 || $options[CURLOPT_POSTFIELDS] !== $fields
        || !in_array('Content-Type: multipart/form-data', $options[CURLOPT_HTTPHEADER], true)
        || Route4Me::getBaseUrl() !== 'https://example.invalid' || $settings['geofence_size'] !== 30
    ) {
        throw new RuntimeException('Unexpected geofence form, reply bytes or shared settings');
    }
}

try {
    AccountSettings::updateGeofence(['geofence_type' => 'circle']);
    throw new RuntimeException('Incomplete settings were accepted');
} catch (InvalidArgumentException $error) {
    if ($calls !== 3) {
        throw new RuntimeException('Incomplete settings reached the transport');
    }
}

$status = 204;
$response = '';
if (AccountSettings::updateGeofence($settings) !== '') {
    throw new RuntimeException('Empty geofence reply changed');
}
$status = 403;
$response = '{"error":"Denied"}';

try {
    AccountSettings::updateGeofence($settings);
} catch (ApiError $error) {
    if ($error->getCode() === 403 && $error->getMessage() === 'Denied') {
        return;
    }
}

throw new RuntimeException('Expected the standard geofence API error');
