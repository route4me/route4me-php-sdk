<?php

namespace Route4Me;

use RuntimeException;

require_once __DIR__ . '/../vendor/autoload.php';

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

    return '{"api_capabilities":{"example":false},"api_preferences":{"units":"mi","limit":0}}';
}

function curl_getinfo($handle, $option)
{
    return 200;
}

putenv('ROUTE4ME_API_KEY=offline');
Route4Me::setBaseUrl('https://example.invalid');
$transfers = 0;
ob_start();
require __DIR__ . '/../examples/Members/GetAuthHistoryApiConfig.php';
$output = ob_get_clean();

if ($transfers !== 1 || $options[CURLOPT_URL] !== 'https://wh.route4me.com/modules/api/v5.0/auth-history/apiconf'
    || !in_array('Authorization: Bearer offline', $options[CURLOPT_HTTPHEADER], true)
    || isset($options[CURLOPT_CUSTOMREQUEST]) || isset($options[CURLOPT_POST]) || isset($options[CURLOPT_POSTFIELDS])
    || $config !== ['api_capabilities' => ['example' => false], 'api_preferences' => ['units' => 'mi', 'limit' => 0]]
    || $output !== 'API capabilities: 1' . PHP_EOL . 'API preferences: 2' . PHP_EOL
    || Route4Me::getBaseUrl() !== 'https://example.invalid'
) {
    throw new RuntimeException('Incorrect auth-history configuration request, response, or example output');
}
