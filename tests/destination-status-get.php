<?php

namespace Route4Me;

use ErrorException;
use InvalidArgumentException;
use Route4Me\Exception\ApiError;
use RuntimeException;

spl_autoload_register(static function ($class) {
    $prefix = 'Route4Me\\';
    if (strpos($class, $prefix) === 0) {
        require_once __DIR__ . '/../src/Route4Me/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    }
});

function curl_init()
{
    return (object)[];
}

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
    if ($option !== CURLINFO_HTTP_CODE) {
        throw new RuntimeException('Unexpected cURL info option');
    }

    return $GLOBALS['responseCode'];
}

function curl_error($handle)
{
    return '';
}

function curl_close($handle)
{
}

function checkStatusGet(bool $condition, string $message) : void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function inspectStatusGet(string $path, array $query) : void
{
    $options = $GLOBALS['options'];
    $url = 'https://api.route4me.com' . $path . '?' . http_build_query($query);
    checkStatusGet($options[CURLOPT_URL] === $url, 'Wrong legacy GET URL or query');
    checkStatusGet(in_array('Authorization: Bearer offline-key', $options[CURLOPT_HTTPHEADER], true), 'Missing legacy GET Bearer authorization');
    checkStatusGet(!isset($options[CURLOPT_CUSTOMREQUEST]) && !isset($options[CURLOPT_POSTFIELDS])
        && empty($options[CURLOPT_POST]), 'Legacy GET unexpectedly uses a body or other method');
    checkStatusGet(Route4Me::getBaseUrl() === 'https://example.invalid' && Route4Me::getApiKey() === 'offline-key', 'Global settings changed');
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE);
$address = new Address();
Route4Me::setApiKey('offline-key');
Route4Me::setBaseUrl('https://example.invalid');
$options = [];
$calls = 0;
$responseCode = 200;
$actions = [
    ['setVisitedViaGet', '/actions/address/update_address_visited.php', 'is_visited', [1, 0, '1', '0']],
    ['setDepartedViaGet', '/api/route/mark_address_departed.php', 'is_departed', [
        ['status' => true, 'error' => '', 'extra' => ['count' => 0]],
        ['status' => false, 'error' => 'synthetic status message'],
    ]],
];

foreach ($actions as [$method, $path, $field, $replies]) {
    foreach ([true, false] as $flag) {
        foreach ([null, 7] as $memberId) {
            $query = ['route_id' => 'synthetic route&/id', 'address_id' => 9, $field => (int)$flag];
            if ($memberId !== null) {
                $query['member_id'] = $memberId;
            }
            foreach ($replies as $reply) {
                $response = json_encode($reply);
                $calls = 0;
                checkStatusGet(Address::$method('synthetic route&/id', 9, $flag, $memberId) === $reply, 'Decoded response changed');
                checkStatusGet($calls === 1, 'Unexpected request count');
                inspectStatusGet($path, $query);
            }
        }
    }
    $responseCode = 403;
    $response = '{"error":"synthetic rejection"}';
    $caught = null;

    try {
        Address::$method('route', 9, false);
    } catch (ApiError $error) {
        $caught = $error;
    }
    checkStatusGet($caught !== null && $caught->getCode() === 403
        && $caught->getMessage() === 'synthetic rejection' && $caught->getSource() === $response, 'API error changed');
    inspectStatusGet($path, ['route_id' => 'route', 'address_id' => 9, $field => 0]);
    $responseCode = 200;

    foreach ([['', 9], ['route', ''], ['route', []]] as [$routeId, $addressId]) {
        $before = $calls;
        $caught = false;

        try {
            Address::$method($routeId, $addressId, true);
        } catch (InvalidArgumentException $error) {
            $caught = true;
        }
        checkStatusGet($caught && $calls === $before, 'Invalid identifier sent a request');
    }
}

// Existing instance methods keep PUT with the same query-only requests.
Route4Me::setBaseUrl('https://api.route4me.com');
$response = '{"status":true}';
foreach ([['markAsVisited', $actions[0][1], 'is_visited'], ['markAsDeparted', $actions[1][1], 'is_departed']] as [$method, $path, $field]) {
    $query = ['route_id' => 'route', 'address_id' => 9, $field => false, 'member_id' => 7];
    checkStatusGet($address->$method($query) === ['status' => true], 'Existing PUT result changed');
    checkStatusGet($options[CURLOPT_URL] === 'https://api.route4me.com' . $path . '?' . http_build_query($query)
        && in_array('Authorization: Bearer offline-key', $options[CURLOPT_HTTPHEADER], true)
        && $options[CURLOPT_CUSTOMREQUEST] === 'PUT' && !isset($options[CURLOPT_POSTFIELDS]), 'Existing PUT request changed');
}
Address::setVisitedViaRouteAction('route', 9, 7, false);
checkStatusGet($options[CURLOPT_CUSTOMREQUEST] === 'PUT' && strpos($options[CURLOPT_URL], 'is_visited=false') !== false, 'Route-action PUT changed');
Address::setVisitedViaAddressAction('route', 9, 7, false);
checkStatusGet($options[CURLOPT_CUSTOMREQUEST] === 'PUT' && strpos($options[CURLOPT_URL], 'is_visited=0') !== false, 'Address-action PUT changed');
Route4Me::setBaseUrl('https://example.invalid');

$runExample = static function (array $argv) {
    ob_start();
    include __DIR__ . '/../examples/Addresses/SetStatusViaGet.php';

    return ob_get_clean();
};
$oldKey = getenv('R4M_API_KEY');
putenv('R4M_API_KEY=offline-key');

try {
    foreach (['visited' => $actions[0][1], 'departed' => $actions[1][1]] as $command => $path) {
        $response = $command === 'visited' ? '"1"' : '{"status":true,"error":""}';
        foreach (['true', 'false'] as $flag) {
            foreach ([null, 7] as $memberId) {
                $args = ['SetStatusViaGet.php', $command, 'route', '9', $flag];
                $query = ['route_id' => 'route', 'address_id' => 9, 'is_' . $command => $flag === 'true' ? 1 : 0];
                if ($memberId !== null) {
                    $args[] = (string)$memberId;
                    $query['member_id'] = $memberId;
                }
                $calls = 0;
                checkStatusGet($runExample($args) === 'Destination status response received.' . PHP_EOL && $calls === 1, 'CLI call or output changed');
                inspectStatusGet($path, $query);
            }
        }
    }
} finally {
    putenv($oldKey === false ? 'R4M_API_KEY' : 'R4M_API_KEY=' . $oldKey);
}

restore_error_handler();
echo 'Legacy destination GET checks passed.' . PHP_EOL;
