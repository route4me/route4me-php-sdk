<?php

namespace Route4Me;

use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\V5\TelematicsPlatform\Registration;
use RuntimeException;

require_once __DIR__ . '/../vendor/autoload.php';

function curl_setopt_array($handle, $options)
{
    $GLOBALS['options'] = $options;

    return true;
}

function curl_exec($handle)
{
    ++$GLOBALS['transfers'];

    return $GLOBALS['response'];
}

function curl_getinfo($handle, $option)
{
    return $GLOBALS['status'];
}

Route4Me::setApiKey('synthetic');
Route4Me::setBaseUrl('https://example.invalid');
$transfers = 0;
$response = '{"id":2,"api_token":"fixture-token"}';
$status = 200;
$result = Registration::registerVirtualAccount(37);
$expected = 'https://production-api-telematics.route4me.com/api?member_id=37&is_virtual=true';
if ($options[CURLOPT_URL] !== $expected || isset($options[CURLOPT_POSTFIELDS])
    || !in_array('Accept: text/html', $options[CURLOPT_HTTPHEADER], true)
    || !in_array('Authorization: Bearer synthetic', $options[CURLOPT_HTTPHEADER], true)
    || $result !== ['id' => 2, 'api_token' => 'fixture-token']
    || Route4Me::getBaseUrl() !== 'https://example.invalid'
) {
    throw new RuntimeException('Incorrect virtual account registration');
}

try {
    Registration::registerVirtualAccount(0);
    throw new RuntimeException('Expected an invalid member ID to fail');
} catch (BadParam $error) {
    if ($transfers !== 1) {
        throw new RuntimeException('An invalid registration reached the transport');
    }
}
$status = 403;
$response = '{"errors":["Access denied"]}';

try {
    Registration::registerVirtualAccount(37);
} catch (ApiError $error) {
    if ($error->getCode() === 403 && $error->getMessage() === 'Access denied') {
        return;
    }
}
throw new RuntimeException('Expected the standard registration error');
