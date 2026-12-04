<?php

use Route4Me\Exception\ApiError;
use Route4Me\Route4Me;
use Route4Me\V5\Orders\Orders;

require_once __DIR__ . '/../../../vendor/autoload.php';

function runOrderBatch(string $usage, array $ids, callable $submit) : void
{
    if (!$ids || in_array('', $ids, true)) {
        fwrite(STDERR, 'Usage: php ' . $usage . PHP_EOL);
        exit(1);
    }
    $key = getenv('ROUTE4ME_API_KEY');
    if ($key === false || $key === '') {
        fwrite(STDERR, 'Set ROUTE4ME_API_KEY before submitting the batch.' . PHP_EOL);
        exit(1);
    }
    Route4Me::setApiKey($key);

    try {
        $result = $submit(new Orders(), $ids);
    } catch (ApiError $error) {
        fwrite(STDERR, 'Order request failed (code ' . $error->getCode() . ').' . PHP_EOL);
        exit(1);
    }
    if ($result === false) {
        fwrite(STDERR, 'The API did not accept the batch.' . PHP_EOL);
        exit(1);
    }
    echo is_array($result) ? 'Updated ' . count($result) . ' orders.' : 'Batch accepted.';
    echo PHP_EOL;
}
