<?php

namespace Route4Me;

use ErrorException;
use RuntimeException;
use Throwable;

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

// Including the runnable examples never reaches a provider, including mutations.
function curl_exec($handle)
{
    ++$GLOBALS['requestCount'];

    return '[]';
}

function curl_getinfo($handle, $option)
{
    if ($option !== CURLINFO_HTTP_CODE) {
        throw new RuntimeException('Unexpected cURL info option');
    }

    return 200;
}

function executeRouteExample($file, array $input)
{
    $GLOBALS['argv'] = array_merge([$file], $input);
    ob_start();

    try {
        require __DIR__ . '/../examples/Routes/' . $file;

        return ob_get_clean();
    } catch (Throwable $error) {
        ob_end_clean();
        throw $error;
    }
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);

$originalApiKey = getenv('ROUTE4ME_API_KEY');
$originalArgv = $GLOBALS['argv'];
putenv('ROUTE4ME_API_KEY=offline-key');
$v5 = 'https://wh.route4me.com/modules/api/v5.0/routes';
$v4 = 'https://api.route4me.com';
$alias = 'An "escaped" alias & value';
$datatable = ['query' => 'offline query', 'directions' => false, 'notes' => false, 'page' => 2, 'per_page' => 10];
$cases = [
    ['GetRouteListWithoutElasticSearch.php', ['0', '25'], $v5 . '/fallback', 'GET', ['limit' => 25, 'offset' => 0], null, []],
    ['GetAllRoutesWithPagination.php', ['2', '10'], $v5 . '/paginate', 'GET', ['page' => 2, 'per_page' => 10], null, []],
    ['GetAllRoutesWithPagination.php', [], $v5 . '/paginate', 'GET', ['page' => 1, 'per_page' => 25], null, []],
    ['GetPaginatedRouteListWithoutElasticSearch.php', ['2', '10'], $v5 . '/fallback/paginate', 'GET', ['page' => 2, 'per_page' => 10], null, []],
    ['GetRouteDataTableWithElasticSearch.php', ['2', '10', 'offline query'], $v5 . '/datatable', 'POST', [], json_encode($datatable), []],
    ['GetRouteDataTableWithoutElasticSearch.php', ['2', '10', 'offline query'], $v5 . '/fallback/datatable', 'POST', [], json_encode($datatable), []],
    ['GetRouteDataTableConfig.php', [], $v5 . '/datatable/config', 'GET', [], null, []],
    ['GetRouteDataTableFallbackConfig.php', [], $v5 . '/fallback/datatable/config', 'GET', [], null, []],
    ['ReoptimizeRoute.php', ['offline-route', 'remaining'], $v4 . '/api.v4/route.php', 'PUT', ['route_id' => 'offline-route', 'reoptimize' => 1, 'remaining' => 1, 'device_type' => 'web'], null, []],
    ['ReoptimizeRoute.php', ['offline-route', 'all'], $v4 . '/api.v4/route.php', 'PUT', ['route_id' => 'offline-route', 'reoptimize' => 1, 'remaining' => 0, 'device_type' => 'web'], null, []],
    ['DeleteRouteDestinations.php', ['101', '202'], $v4 . '/actions/route/delete_route_destination.php', 'POST', ['format' => 'json'], ['route_destination_ids' => '101,202'], ['Content-Type: multipart/form-data', 'Accept: application/json']],
    [
        'UpdateRouteAddressWithAddressesArray.php', ['offline-route', '101', $alias], $v4 . '/api.v4/address.php', 'PUT',
        ['route_id' => 'offline-route', 'route_destination_id' => 101],
        json_encode(['parameters' => [], 'addresses' => [['route_destination_id' => 101, 'alias' => $alias]]]),
        ['Content-Type: application/json'],
    ],
];

try {
    foreach ($cases as [$file, $input, $endpoint, $method, $expectedQuery, $body, $headers]) {
        Route4Me::setBaseUrl('https://configured.invalid');
        $requestCount = 0;
        $output = executeRouteExample($file, $input);
        if ($requestCount !== 1 || $output !== 'Route operation completed.' . PHP_EOL) {
            throw new RuntimeException('Unexpected request count or output from ' . $file);
        }
        $actualUrl = $requestOptions[CURLOPT_URL] ?? '';
        parse_str(parse_url($actualUrl, PHP_URL_QUERY) ?? '', $actualQuery);
        if (strtok($actualUrl, '?') !== $endpoint || $actualQuery != $expectedQuery) {
            throw new RuntimeException('Incorrect endpoint or query from ' . $file);
        }
        if (!in_array('Authorization: Bearer offline-key', $requestOptions[CURLOPT_HTTPHEADER], true)) {
            throw new RuntimeException('Missing Bearer authorization from ' . $file);
        }
        if ($method === 'GET') {
            if (isset($requestOptions[CURLOPT_POST]) || isset($requestOptions[CURLOPT_CUSTOMREQUEST]) || isset($requestOptions[CURLOPT_POSTFIELDS])) {
                throw new RuntimeException('Expected GET without body from ' . $file);
            }
        } elseif ($method === 'POST') {
            if (($requestOptions[CURLOPT_POST] ?? null) !== 1 || isset($requestOptions[CURLOPT_CUSTOMREQUEST])) {
                throw new RuntimeException('Expected POST from ' . $file);
            }
        } elseif (($requestOptions[CURLOPT_CUSTOMREQUEST] ?? null) !== 'PUT' || isset($requestOptions[CURLOPT_POST])) {
            throw new RuntimeException('Expected PUT from ' . $file);
        }
        if (($requestOptions[CURLOPT_POSTFIELDS] ?? null) !== $body) {
            throw new RuntimeException('Incorrect request body from ' . $file);
        }
        foreach ($headers as $header) {
            if (!in_array($header, $requestOptions[CURLOPT_HTTPHEADER], true)) {
                throw new RuntimeException('Required header missing from ' . $file);
            }
        }
    }
} finally {
    putenv($originalApiKey === false ? 'ROUTE4ME_API_KEY' : 'ROUTE4ME_API_KEY=' . $originalApiKey);
    $GLOBALS['argv'] = $originalArgv;
    restore_error_handler();
}
