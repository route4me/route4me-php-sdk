<?php

namespace Route4Me;

use Error;
use ErrorException;
use Exception;
use Route4Me\Members\Member;
use RuntimeException;
use Throwable;
use TypeError;

require_once __DIR__ . '/../src/Route4Me/Common.php';
require_once __DIR__ . '/../src/Route4Me/Enum/Endpoint.php';
require_once __DIR__ . '/../src/Route4Me/Exception/ApiError.php';
require_once __DIR__ . '/../src/Route4Me/Route4Me.php';
require_once __DIR__ . '/../src/Route4Me/Members/Member.php';

// Intercept transfers in the SDK namespace; no HTTP request is made.
function curl_exec($handle)
{
    ++$GLOBALS['requestCount'];
    if ($GLOBALS['transferFailure'] !== null) {
        throw $GLOBALS['transferFailure'];
    }

    return '{"success":true,"member_id":42}';
}

function curl_getinfo($handle, $option)
{
    if ($option !== CURLINFO_HTTP_CODE) {
        throw new RuntimeException('Unexpected cURL option');
    }

    return 200;
}

function callMemberMethod($method, $params, &$errorText)
{
    if ($method === 'webinarRegistration') {
        return Member::webinarRegistration($params);
    }

    return Member::$method($params, $errorText);
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE);

$methods = [
    'deleteMember' => [
        'params' => (object)['member_id' => 42],
        'errorPrefix' => '',
    ],
    'newAccountRegistration' => [
        'params' => ['strEmail' => 'offline@example.invalid'],
        'errorPrefix' => 'Cannot registrate new account <br> ',
    ],
    'webinarRegistration' => [
        'params' => ['email_address' => 'offline@example.invalid'],
        'errorPrefix' => null,
    ],
];

foreach ($methods as $method => $case) {
    $requestCount = 0;
    $transferFailure = null;
    $errorText = 'unchanged';
    $result = callMemberMethod($method, $case['params'], $errorText);
    if ($requestCount !== 1 || $result !== ['success' => true, 'member_id' => 42] || $errorText !== 'unchanged') {
        throw new RuntimeException('Successful response changed for ' . $method);
    }

    $requestCount = 0;
    $transferFailure = new Exception('Handled request failure');
    $errorText = 'unchanged';
    $result = callMemberMethod($method, $case['params'], $errorText);
    $expectedErrorText = $case['errorPrefix'] === null ? 'unchanged' : $case['errorPrefix'] . $transferFailure->getMessage();
    if ($requestCount !== 1 || $result !== null || $errorText !== $expectedErrorText) {
        throw new RuntimeException('Exception handling changed for ' . $method);
    }

    foreach ([new Error('Unexpected request error'), new TypeError('Unexpected request type')] as $failure) {
        $requestCount = 0;
        $transferFailure = $failure;
        $errorText = 'unchanged';
        $propagated = false;

        try {
            callMemberMethod($method, $case['params'], $errorText);
        } catch (Throwable $actualError) {
            if ($actualError !== $failure || $errorText !== 'unchanged') {
                throw new RuntimeException('Error was changed by ' . $method, 0, $actualError);
            }
            $propagated = true;
        }

        if ($requestCount !== 1 || !$propagated) {
            throw new RuntimeException('Error was suppressed by ' . $method);
        }
    }
}

restore_error_handler();
