<?php

namespace Route4Me;

use RuntimeException;

require_once __DIR__ . '/../vendor/autoload.php';

function curl_setopt_array($handle, $options)
{
    $GLOBALS['request'] = $options;

    return true;
}

function curl_setopt($handle, $option, $value)
{
    $GLOBALS['request'][$option] = $value;

    return true;
}

function curl_exec($handle)
{
    ++$GLOBALS['transfers'];

    return json_encode($GLOBALS['fixture']);
}

function curl_getinfo($handle, $option)
{
    return 200;
}

putenv('ROUTE4ME_API_KEY=offline');
Route4Me::setBaseUrl('https://example.invalid');
$transfers = 0;
$row = ['config_key' => 'example_option', 'config_value' => 'sample', 'is_hidden_value' => true];
foreach ([[], [$row]] as $rows) {
    $fixture = ['result' => 'OK', 'data' => $rows];
    $before = $transfers;
    ob_start();
    require __DIR__ . '/../examples/MemberConfiguration/ListSettingsV5.php';
    $display = ob_get_clean();
    if ($transfers !== $before + 1 || $settings !== $fixture || $display !== ($rows ? 'example_option' . PHP_EOL : '')
        || $request[CURLOPT_URL] !== 'https://wh.route4me.com/modules/api/v5.0/member-configuration-settings'
        || !in_array('Authorization: Bearer offline', $request[CURLOPT_HTTPHEADER], true)
        || isset($request[CURLOPT_POST]) || isset($request[CURLOPT_CUSTOMREQUEST]) || isset($request[CURLOPT_POSTFIELDS])
        || Route4Me::getBaseUrl() !== 'https://example.invalid'
    ) {
        throw new RuntimeException('Incorrect V5 settings request, response, or example output');
    }
}
