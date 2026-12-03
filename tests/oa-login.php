<?php

namespace Route4Me;

use Route4Me\Exception\ApiError;
use Route4Me\OA\Authentication;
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
    return $GLOBALS['response'];
}

function curl_getinfo($handle, $option)
{
    return $GLOBALS['status'];
}

Route4Me::setApiKey('offline');
Route4Me::setBaseUrl('https://example.invalid');
$email = 'fixture@example.invalid';
$password = str_repeat('x', 8) . '&+';
$status = 200;
$fixture = ['user' => ['id' => 7, 'active' => false], 'token' => str_repeat('z', 8), 'extra' => []];
$response = json_encode($fixture, JSON_THROW_ON_ERROR);
$actual = Authentication::login($email, $password);
if ($actual !== $fixture || $options[CURLOPT_URL] !== 'https://oa.route4me.com/api/v1/user/login'
    || ($options[CURLOPT_POST] ?? null) !== 1 || $options[CURLOPT_FOLLOWLOCATION] !== false
    || isset($options[CURLOPT_POSTREDIR])
    || json_decode($options[CURLOPT_POSTFIELDS], true) !== ['email' => $email, 'password' => $password]
    || $options[CURLOPT_HTTPHEADER] !== ['User-Agent: Route4Me php-sdk', 'Content-Type: application/json', 'Accept: application/json']
    || Route4Me::getApiKey() !== 'offline' || Route4Me::getBaseUrl() !== 'https://example.invalid'
) {
    throw new RuntimeException('Unexpected OA login request, response or caller configuration');
}

$status = 401;
$response = '{"error":"Invalid login"}';

try {
    Authentication::login($email, $password);
} catch (ApiError $error) {
    if ($error->getCode() === 401 && $error->getMessage() === 'Invalid login') {
        return;
    }
}

throw new RuntimeException('Expected an OA login error');
