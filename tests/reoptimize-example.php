<?php

namespace Route4Me;

use RuntimeException;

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
    ++$GLOBALS['requests'];

    return '{"optimization_problem_id":"example-id","state":4}';
}

function curl_getinfo($handle, $option)
{
    return 200;
}

$requests = 0;
$argv = ['reoptimization.php', 'example-id'];
putenv('ROUTE4ME_API_KEY=offline');
ob_start();
require __DIR__ . '/../examples/Optimizations/reoptimization.php';
ob_end_clean();
parse_str(parse_url($request[CURLOPT_URL], PHP_URL_QUERY), $query);
if ($requests !== 1 || $request[CURLOPT_CUSTOMREQUEST] !== 'PUT'
    || parse_url($request[CURLOPT_URL], PHP_URL_PATH) !== '/api.v4/optimization_problem.php'
    || $query !== ['optimization_problem_id' => 'example-id', 'reoptimize' => '1']
    || !in_array('Authorization: Bearer offline', $request[CURLOPT_HTTPHEADER], true)
    || isset($request[CURLOPT_POSTFIELDS]) || $problem !== ['optimization_problem_id' => 'example-id', 'state' => 4]
) {
    throw new RuntimeException('The example did not reoptimize the requested problem');
}
