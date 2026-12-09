<?php

namespace Route4Me;

use Route4Me\V5\Enum\Endpoint;
use RuntimeException;

function curl_setopt_array($handle, $options)
{
    $GLOBALS['options'] = $options;

    return true;
}

function curl_exec($handle)
{
    $requests = &$GLOBALS['requests'];
    $options = $GLOBALS['options'];
    $expected = array_shift($requests);
    if (!$expected || $options[CURLOPT_URL] !== Endpoint::POD_WORKFLOW . '?' . http_build_query($expected[0])
        || !in_array('Authorization: Bearer offline', $options[CURLOPT_HTTPHEADER], true)
        || isset($options[CURLOPT_CUSTOMREQUEST]) || isset($options[CURLOPT_POST]) || isset($options[CURLOPT_POSTFIELDS])
    ) {
        throw new RuntimeException('Unexpected workflow listing request');
    }

    return json_encode($expected[1]);
}

function curl_getinfo($handle, $option)
{
    return 200;
}

putenv('ROUTE4ME_API_KEY=offline');
$requests = [
    [['per_page' => 50], [
        'data' => [['workflow_guid' => 'w1', 'title' => 'First']],
        'next_page_cursor' => 'a+b/c',
    ]],
    [['per_page' => 50, 'cursor' => 'a+b/c'], [
        'data' => [['workflow_guid' => 'w2', 'title' => 'Second']],
        'next_page_cursor' => null,
    ]],
];
ob_start();
require __DIR__ . '/../examples/PodWorkflows/ListPodWorkflows.php';
$output = ob_get_clean();
if ($requests || $output !== "w1\tFirst" . PHP_EOL . "w2\tSecond" . PHP_EOL) {
    throw new RuntimeException('The example did not list every workflow');
}
