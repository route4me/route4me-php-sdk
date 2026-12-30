<?php

use Route4Me\Exception\ApiError;
use Route4Me\Route4Me;
use Route4Me\V5\Members\MemberConfiguration;

require __DIR__ . '/../../vendor/autoload.php';

// Set ROUTE4ME_API_KEY and run php examples/MemberConfiguration/ListSettingsV5.php.
$key = getenv('ROUTE4ME_API_KEY');
if ($key === false || $key === '') {
    fwrite(STDERR, 'Set ROUTE4ME_API_KEY before listing member settings.' . PHP_EOL);
    exit(1);
}
Route4Me::setApiKey($key);

try {
    $settings = MemberConfiguration::getSettings();
    foreach ($settings['data'] as $setting) {
        echo $setting['config_key'] . PHP_EOL;
    }
} catch (ApiError $error) {
    fwrite(STDERR, 'Could not read member settings (code ' . $error->getCode() . ').' . PHP_EOL);
    exit(1);
}
