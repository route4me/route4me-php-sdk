<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\OA\Audit;
use RuntimeException;

spl_autoload_register(static function ($class) {
    if (strpos($class, 'Route4Me\\') !== 0) {
        return;
    }
    $path = __DIR__ . '/../src/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});

// Intercept all transfers while exercising the public readers and transport.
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

function curl_exec($handle)
{
    ++$GLOBALS['requestCount'];

    return $GLOBALS['responseBody'];
}

function curl_getinfo($handle, $option)
{
    if ($option !== CURLINFO_HTTP_CODE) {
        throw new RuntimeException('Unexpected cURL option');
    }

    return $GLOBALS['responseCode'];
}

function inspectAuditRequest($path, array $filters)
{
    $options = $GLOBALS['requestOptions'];
    $url = $options[CURLOPT_URL] ?? '';
    if ($GLOBALS['requestCount'] !== 1
        || explode('?', $url, 2)[0] !== 'https://oa.route4me.com/api/v1/audit/members/' . $path
        || Route4Me::getBaseUrl() !== 'https://example.invalid'
        || !empty($options[CURLOPT_POST]) || isset($options[CURLOPT_POSTFIELDS]) || isset($options[CURLOPT_CUSTOMREQUEST])
        || !in_array('Authorization: Bearer offline-test-key', $options[CURLOPT_HTTPHEADER], true)
        || !in_array('Accept: application/json', $options[CURLOPT_HTTPHEADER], true)) {
        throw new RuntimeException('Wrong audit GET request or changed global base URL');
    }
    $query = [];
    parse_str(parse_url($url, PHP_URL_QUERY) ?? '', $query);
    $expected = $filters;
    foreach ($expected as $key => $value) {
        $expected[$key] = (string)$value;
    }
    ksort($query);
    ksort($expected);
    if ($query !== $expected) {
        throw new RuntimeException('Wrong audit query filters');
    }
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE);
Route4Me::setApiKey('offline-test-key');
Route4Me::setBaseUrl('https://example.invalid');
$audit = new Audit();
if (Route4Me::getBaseUrl() !== 'https://example.invalid') {
    throw new RuntimeException('Audit construction changed the shared base URL');
}

$filters = ['timestamp_from' => 0, 'timestamp_to' => '1704153600'];
$inputFilters = $filters + ['ignored' => 'omitted', 'api_key' => 'unused'];
$cases = [
    [static function () use ($audit) {
        return $audit->getDetectedRoutes(42);
    }, '42/detected-routes', []],
    [static function () use ($audit, $inputFilters) {
        return $audit->getDetectedRoutes('00042', $inputFilters);
    }, '00042/detected-routes', $filters],
    [static function () use ($audit) {
        return $audit->getDetectedRoute(42, 9);
    }, '42/detected-routes/9', []],
    [static function () use ($audit, $inputFilters) {
        return $audit->getDetectedRoute('00042', '9007199254740993', $inputFilters);
    }, '00042/detected-routes/9007199254740993', $filters],
    [static function () use ($audit) {
        return $audit->getDetectedRoute('member +?&', 'route+# ?');
    }, 'member%20%2B%3F%26/detected-routes/route%2B%23%20%3F', []],
    [static function () use ($audit) {
        return $audit->getDetectedRoutes(42, ['timestamp_from' => null, 'timestamp_to' => 0]);
    }, '42/detected-routes', ['timestamp_to' => 0]],
];

foreach ($cases as $case) {
    [$call, $path, $expectedFilters] = $case;
    foreach ([['data' => [['id' => 'fixture-route']], 'meta' => ['count' => 0, 'complete' => false]], []] as $fixture) {
        $requestCount = 0;
        $requestOptions = [];
        $responseCode = 200;
        $responseBody = json_encode($fixture);
        if ($call() !== $fixture) {
            throw new RuntimeException('Decoded audit response was changed');
        }
        inspectAuditRequest($path, $expectedFilters);
    }
}

foreach (['', '.', '..', 'member/other', null, false, 1.5, [], new \stdClass()] as $invalidId) {
    foreach ([
        static function () use ($audit, $invalidId) {
            return $audit->getDetectedRoutes($invalidId);
        },
        static function () use ($audit, $invalidId) {
            return $audit->getDetectedRoute($invalidId, 9);
        },
        static function () use ($audit, $invalidId) {
            return $audit->getDetectedRoute(42, $invalidId);
        },
    ] as $call) {
        $requestCount = 0;
        $requestOptions = [];
        $caughtError = null;

        try {
            $call();
        } catch (BadParam $error) {
            $caughtError = $error;
        }
        if ($caughtError === null || $requestCount !== 0 || $requestOptions !== []) {
            throw new RuntimeException('An invalid audit identifier was not rejected before the request');
        }
    }
}

foreach ([$cases[0], $cases[2]] as $case) {
    [$call, $path, $expectedFilters] = $case;
    $requestCount = 0;
    $requestOptions = [];
    $responseCode = 403;
    $responseBody = '{"error":"Fixture audit request rejected"}';
    $caughtError = null;

    try {
        $call();
    } catch (ApiError $error) {
        $caughtError = $error;
    }
    if ($caughtError === null || $caughtError->getCode() !== 403
        || $caughtError->getMessage() !== 'Fixture audit request rejected' || $caughtError->getSource() !== $responseBody) {
        throw new RuntimeException('Audit API error propagation changed');
    }
    inspectAuditRequest($path, $expectedFilters);
}

restore_error_handler();
