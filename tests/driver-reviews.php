<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Exception\ApiError;
use Route4Me\V5\Enum\Endpoint;
use Route4Me\V5\Members\DriverRatingApi\DriverReviews;
use RuntimeException;

spl_autoload_register(static function ($class) {
    $path = __DIR__ . '/../src/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});

function curl_setopt_array($handle, $options)
{
    $GLOBALS['requestOptions'] = $options;

    return true;
}

function curl_setopt($handle, $option, $value)
{
    $GLOBALS['requestOptions'][$option] = $value;

    return true;
}

// Every request is intercepted in-process, including writes.
function curl_exec($handle)
{
    ++$GLOBALS['requestCount'];

    return $GLOBALS['responseBody'];
}

function curl_getinfo($handle, $option)
{
    if ($option !== CURLINFO_HTTP_CODE) {
        throw new RuntimeException('Unexpected cURL info option');
    }

    return $GLOBALS['responseCode'];
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);

Route4Me::setApiKey('offline-key');
Route4Me::setBaseUrl('https://configured.invalid');
$reviews = new DriverReviews();
$ratingId = 'offline+review ?#';
$path = '/offline%2Breview%20%3F%23';
$payload = ['tracking_number' => 'offline-tracking', 'review' => 'An "escaped" review', 'rating' => 3.8];
$settings = [
    'question' => 'An "escaped" question',
    'logo_background_color' => '#000000',
    'logo_picture' => 'https://offline.invalid/logo.png',
];
$inlineLogo = ['logo_picture' => 'data:image/png;base64,iVBORw0KGgo='];
$reviewResponse = ['data' => $payload + ['rating_id' => $ratingId, 'added_at' => '2024-01-01']];
$filters = ['rating' => 3, 'member_id' => 17, 'start' => '2024-01-01', 'end' => '2024-01-31', 'page' => 1, 'per_page' => 20];
$cases = [
    'default list' => ['getDriverReviews', [], '', 'GET', '', null, ['data' => [], 'simple_pagination' => [], 'total' => []]],
    'filtered list' => [
        'getDriverReviews', [$filters + ['unrelated' => 'excluded']], '', 'GET', http_build_query($filters), null,
        ['data' => [$reviewResponse['data']], 'simple_pagination' => ['current_page' => 1, 'per_page' => 20], 'total' => [['type' => 3, 'quantity' => 1]]],
    ],
    'review by ID' => ['getDriverReview', [$ratingId], $path, 'GET', '', null, $reviewResponse],
    'create' => ['createDriverReview', [$payload + ['rating_id' => 'excluded', 'unrelated' => 'excluded']], '', 'POST', '', json_encode($payload), $reviewResponse],
    'patch' => ['updateDriverReview', [$ratingId, $payload + ['unrelated' => 'excluded']], $path, 'PATCH', '', json_encode($payload), $reviewResponse],
    'put' => ['replaceDriverReview', [$ratingId, $payload], $path, 'PUT', '', json_encode($payload), $reviewResponse],
    'empty patch object' => ['updateDriverReview', [$ratingId, []], $path, 'PATCH', '', '{}', $reviewResponse],
    'tracking settings' => ['getDriverReviewSettings', ['offline tracking&value'], '/settings/get', 'GET', 'tracking_number=offline+tracking%26value', null, ['data' => ['question' => 'Offline question']]],
    'member settings' => ['getDriverReviewSettingsByMember', [], '/settings/get-by-member', 'GET', '', null, ['data' => $settings]],
    'upload settings' => ['uploadDriverReviewSettings', [$settings + ['unrelated' => 'excluded']], '/settings/upload', 'POST', '', json_encode($settings), ['data' => $settings]],
    'inline logo' => ['uploadDriverReviewSettings', [$inlineLogo], '/settings/upload', 'POST', '', json_encode($inlineLogo), ['data' => $inlineLogo]],
    'empty settings object' => ['uploadDriverReviewSettings', [[]], '/settings/upload', 'POST', '', '{}', ['data' => []]],
];

foreach ($cases as $name => [$method, $arguments, $suffix, $httpMethod, $query, $body, $response]) {
    $originalArguments = $arguments;
    $responseCode = $httpMethod === 'POST' ? 201 : 200;
    $responseBody = json_encode($response);
    $requestCount = 0;
    if (call_user_func_array([$reviews, $method], $arguments) !== $response || $requestCount !== 1) {
        throw new RuntimeException('Driver review response changed for ' . $name);
    }
    if (($requestOptions[CURLOPT_URL] ?? null) !== Endpoint::DriverReview . $suffix . ($query !== '' ? '?' . $query : '')
        || !in_array('Authorization: Bearer offline-key', $requestOptions[CURLOPT_HTTPHEADER], true)) {
        throw new RuntimeException('Incorrect driver review endpoint or query for ' . $name);
    }
    if ($httpMethod === 'GET') {
        if (isset($requestOptions[CURLOPT_POST]) || isset($requestOptions[CURLOPT_CUSTOMREQUEST]) || isset($requestOptions[CURLOPT_POSTFIELDS])) {
            throw new RuntimeException('Expected GET without body for ' . $name);
        }
    } else {
        if (($requestOptions[CURLOPT_POSTFIELDS] ?? null) !== $body
            || !in_array('Content-Type: application/json', $requestOptions[CURLOPT_HTTPHEADER], true)
            || !in_array('Accept: application/json', $requestOptions[CURLOPT_HTTPHEADER], true)
        ) {
            throw new RuntimeException('Incorrect JSON body or headers for ' . $name);
        }
        if ($httpMethod === 'POST') {
            if (($requestOptions[CURLOPT_POST] ?? null) !== 1 || isset($requestOptions[CURLOPT_CUSTOMREQUEST])) {
                throw new RuntimeException('Expected POST for ' . $name);
            }
        } elseif (($requestOptions[CURLOPT_CUSTOMREQUEST] ?? null) !== $httpMethod || isset($requestOptions[CURLOPT_POST])) {
            throw new RuntimeException('Incorrect update verb for ' . $name);
        }
    }
    if ($arguments !== $originalArguments || Route4Me::getBaseUrl() !== 'https://configured.invalid'
        || Route4Me::getApiKey() !== 'offline-key'
    ) {
        throw new RuntimeException('Caller state changed for ' . $name);
    }

    $responseCode = 403;
    $responseBody = '{"error":"Access denied"}';
    $errorThrown = false;

    try {
        call_user_func_array([$reviews, $method], $arguments);
    } catch (ApiError $error) {
        $errorThrown = true;
        if ($error->getCode() !== 403 || $error->getMessage() !== 'Access denied' || $error->getSource() !== $responseBody) {
            throw new RuntimeException('API error details changed', 0, $error);
        }
    }
    if (!$errorThrown) {
        throw new RuntimeException('API error was suppressed for ' . $name);
    }
}

$responseCode = 200;
$responseBody = '[]';
Route4Me::makeRequst(['url' => '/subsequent', 'method' => 'GET']);
if ($requestOptions[CURLOPT_URL] !== 'https://configured.invalid/subsequent'
    || !in_array('Authorization: Bearer offline-key', $requestOptions[CURLOPT_HTTPHEADER], true)) {
    throw new RuntimeException('Driver review request changed a subsequent request host');
}

restore_error_handler();
