<?php

use Route4Me\Exception\ApiError;
use Route4Me\Route4Me;
use Route4Me\V5\PodWorkflows\PodWorkflows;

require_once __DIR__ . '/../../vendor/autoload.php';

// Set ROUTE4ME_API_KEY in your environment, then run php examples/PodWorkflows/ListPodWorkflows.php.
$apiKey = getenv('ROUTE4ME_API_KEY');
if ($apiKey === false || $apiKey === '') {
    fwrite(STDERR, 'Set ROUTE4ME_API_KEY before listing workflows.' . PHP_EOL);
    exit(1);
}
Route4Me::setApiKey($apiKey);

$workflows = new PodWorkflows();
$params = ['per_page' => 50];

try {
    do {
        $page = $workflows->getAllPodWorkflows($params);
        foreach ($page->data as $workflow) {
            echo $workflow->workflow_guid . "\t" . $workflow->title . PHP_EOL;
        }
        $params['cursor'] = $page->next_page_cursor;
    } while (count($page->data) >= $params['per_page'] && $params['cursor'] !== null && $params['cursor'] !== '');
} catch (ApiError $error) {
    fwrite(STDERR, 'Could not list workflows (code ' . $error->getCode() . ').' . PHP_EOL);
    exit(1);
}
